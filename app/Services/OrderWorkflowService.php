<?php

namespace App\Services;

use App\Models\CourierTask;
use App\Models\MemberLevel;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PointTransaction;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderWorkflowService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly NotificationService $notifier,
        private readonly AuditLogService $auditLog,
        private readonly RealtimeBroadcaster $realtime,
    ) {
    }

    public function createOnlineOrder(User $member, array $data): Order
    {
        return DB::transaction(function () use ($member, $data) {
            $outlet = Outlet::where('is_active', true)->findOrFail($data['outlet_id']);
            $service = Service::where('outlet_id', $outlet->id)->where('is_active', true)->findOrFail($data['service_id']);

            $pickupMethod = $data['pickup_method'];
            $returnMethod = $data['return_method'];
            $distanceKm = 0.0;

            if ($pickupMethod === 'pickup_courier' || $returnMethod === 'delivery_courier') {
                $distanceKm = $this->pricing->calculateDistanceKm(
                    $outlet->latitude,
                    $outlet->longitude,
                    (float) $data['pickup_lat'],
                    (float) $data['pickup_lng']
                );
            }

            $pickupSlot = null;
            if ($pickupMethod === 'pickup_courier') {
                $pickupSlot = TimeSlot::where('id', $data['pickup_slot_id'])
                    ->where('outlet_id', $outlet->id)
                    ->where('slot_type', 'pickup')
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $pickupSlot->isAvailable()) {
                    throw new RuntimeException('Slot penjemputan yang dipilih sudah penuh atau ditutup.');
                }
            }

            $deliverySlot = null;
            if ($returnMethod === 'delivery_courier' && ! empty($data['delivery_slot_id'])) {
                $deliverySlot = TimeSlot::where('id', $data['delivery_slot_id'])
                    ->where('outlet_id', $outlet->id)
                    ->where('slot_type', 'delivery')
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $deliverySlot->isAvailable()) {
                    throw new RuntimeException('Slot pengantaran yang dipilih sudah penuh atau ditutup.');
                }
            }

            $lockedMember = User::with('memberLevel')->lockForUpdate()->findOrFail($member->id);

            $breakdown = $this->pricing->calculateBreakdown([
                'outlet' => $outlet,
                'service' => $service,
                'member' => $lockedMember,
                'qty' => (float) $data['estimated_qty'],
                'addon_ids' => $data['addon_ids'] ?? [],
                'pickup_method' => $pickupMethod,
                'return_method' => $returnMethod,
                'distance_km' => $distanceKm,
                'voucher_code' => $data['voucher_code'] ?? '',
                'points_to_redeem' => (int) ($data['points_to_redeem'] ?? 0),
            ]);

            if (($pickupMethod === 'pickup_courier' || $returnMethod === 'delivery_courier') && ! $breakdown['within_radius']) {
                throw new RuntimeException($breakdown['shipping_message']);
            }

            if (! empty($data['voucher_code']) && $breakdown['voucher_error']) {
                throw new RuntimeException($breakdown['voucher_error']);
            }

            $initialStatus = $pickupMethod === 'pickup_courier' ? 'menunggu_jemput' : 'baru_masuk';
            $ticketCode = $this->generateUniqueTicketCode();

            $order = Order::create([
                'ticket_code' => $ticketCode,
                'outlet_id' => $outlet->id,
                'user_id' => $lockedMember->id,
                'customer_name' => $data['customer_name'] ?? $lockedMember->name,
                'customer_phone' => $data['customer_phone'] ?? ($lockedMember->phone ?? '-'),
                'customer_email' => $lockedMember->email,
                'order_source' => 'online',
                'pickup_method' => $pickupMethod,
                'return_method' => $returnMethod,
                'pickup_address' => $data['pickup_address'] ?? null,
                'pickup_note' => $data['pickup_note'] ?? null,
                'pickup_lat' => $data['pickup_lat'] ?? null,
                'pickup_lng' => $data['pickup_lng'] ?? null,
                'distance_km' => $distanceKm,
                'pickup_slot_id' => $pickupSlot?->id,
                'delivery_slot_id' => $deliverySlot?->id,
                'status' => $initialStatus,
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'],
                'subtotal_services' => $breakdown['subtotal_services'],
                'subtotal_addons' => $breakdown['subtotal_addons'],
                'pickup_fee' => $breakdown['pickup_fee'],
                'delivery_fee' => $breakdown['delivery_fee'],
                'member_discount_amount' => $breakdown['member_discount_amount'],
                'auto_promo_amount' => $breakdown['auto_promo_amount'],
                'auto_promo_id' => $breakdown['auto_promo']?->id,
                'voucher_discount_amount' => $breakdown['voucher_discount_amount'],
                'voucher_id' => $breakdown['voucher']?->id,
                'points_redeemed' => $breakdown['points_redeemed'],
                'points_discount_amount' => $breakdown['points_discount_amount'],
                'total_amount' => $breakdown['total_amount'],
                'dp_required' => $breakdown['dp_required'],
                'estimated_finish_at' => now()->addHours($service->estimated_hours),
                'notes' => $data['notes'] ?? null,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'unit' => $service->unit,
                'unit_price' => $service->price,
                'estimated_qty' => $breakdown['billable_qty'],
                'line_total' => $breakdown['subtotal_services'],
            ]);

            foreach ($breakdown['addon_lines'] as $line) {
                OrderAddon::create([
                    'order_id' => $order->id,
                    'addon_id' => $line['addon']->id,
                    'addon_name' => $line['addon']->name,
                    'charge_type' => $line['addon']->charge_type,
                    'unit_price' => $line['addon']->price,
                    'line_total' => $line['line_total'],
                ]);
            }

            if ($pickupSlot) {
                $pickupSlot->increment('booked_count');

                CourierTask::create([
                    'order_id' => $order->id,
                    'outlet_id' => $outlet->id,
                    'courier_id' => null,
                    'task_type' => 'pickup',
                    'scheduled_date' => $pickupSlot->slot_date->toDateString(),
                    'time_range' => $pickupSlot->time_range,
                    'status' => 'pending',
                    'note' => 'Orderan jemput tersedia di Bursa Kurir outlet.',
                ]);
            }

            if ($deliverySlot) {
                $deliverySlot->increment('booked_count');
            }

            if ($breakdown['voucher']) {
                $this->consumeLockedVoucher(
                    $breakdown['voucher']->id,
                    $lockedMember,
                    $order,
                    $breakdown['voucher_discount_amount']
                );
            }

            if ($breakdown['points_redeemed'] > 0) {
                $lockedMember->decrement('points', $breakdown['points_redeemed']);
                PointTransaction::create([
                    'user_id' => $lockedMember->id,
                    'order_id' => $order->id,
                    'type' => 'redeem',
                    'points_delta' => -$breakdown['points_redeemed'],
                    'balance_after' => $lockedMember->fresh()->points,
                    'description' => "Penukaran {$breakdown['points_redeemed']} poin untuk tiket {$order->ticket_code}",
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $initialStatus,
                'title' => $pickupMethod === 'pickup_courier' ? 'Pesanan penjemputan dibuat' : 'Pesanan antar sendiri dibuat',
                'note' => 'Estimasi biaya Rp' . number_format($order->total_amount, 0, ',', '.'),
                'changed_by_user_id' => $lockedMember->id,
                'changed_by_name' => $lockedMember->name,
            ]);

            $this->notifier->notify(
                user: $lockedMember,
                category: 'pesanan',
                title: "Pesanan {$order->ticket_code} berhasil dibuat",
                message: $pickupMethod === 'pickup_courier'
                    ? 'Pesanan penjemputan telah masuk ke bursa kurir outlet. Anda akan mendapat kabar segera setelah kurir mengambil tugas.'
                    : 'Silakan antar cucian Anda ke ' . $outlet->name . ' dengan menyebutkan nomor tiket.',
                linkUrl: route('member.orders.show', $order)
            );

            if ($pickupSlot) {
                $this->notifier->notifyRoles(
                    roles: User::ROLE_COURIER,
                    outletId: $outlet->id,
                    category: 'pesanan',
                    title: "Orderan jemput baru: {$order->ticket_code}",
                    message: "Penjemputan {$order->customer_name} ({$pickupSlot->time_range}) tersedia di Bursa Orderan.",
                    linkUrl: route('panel.kurir.tugas', ['tab' => 'pool']),
                    onlyAvailableCouriers: true
                );
                $this->notifier->notifyRoles(
                    roles: User::ROLE_ADMIN,
                    outletId: $outlet->id,
                    category: 'pesanan',
                    title: "Pesanan jemput baru: {$order->ticket_code}",
                    message: "Pesanan {$order->customer_name} ({$pickupSlot->time_range}) masuk ke Bursa Kurir outlet.",
                    linkUrl: route('panel.orders', ['filter' => 'unassigned'])
                );
            } else {
                $this->notifier->notifyRoles(
                    roles: User::ROLE_STAFF,
                    outletId: $outlet->id,
                    category: 'pesanan',
                    title: "Pesanan antar-outlet baru: {$order->ticket_code}",
                    message: "Pelanggan {$order->customer_name} memilih antar sendiri ke outlet (Baru Masuk).",
                    linkUrl: route('panel.kanban')
                );
            }

            $this->realtime->emit(
                'order:created',
                ['outlet:' . $outlet->id, 'user:' . $lockedMember->id],
                [
                    'id' => $order->id,
                    'ticket_code' => $order->ticket_code,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                    'total_amount' => $order->total_amount,
                ]
            );

            return $order;
        });
    }

    public function createWalkInOrder(User $staff, Outlet $outlet, array $data): Order
    {
        return DB::transaction(function () use ($staff, $outlet, $data) {
            $service = Service::where('outlet_id', $outlet->id)->where('is_active', true)->findOrFail($data['service_id']);
            $member = ! empty($data['member_id'])
                ? User::with('memberLevel')->where('role', User::ROLE_MEMBER)->find($data['member_id'])
                : null;

            $manualDiscount = max(0, (int) ($data['manual_discount'] ?? 0));
            $returnMethod = ($data['return_method'] ?? 'self_pickup') === 'delivery_courier'
                ? 'delivery_courier'
                : 'self_pickup';
            $pickupAddress = $returnMethod === 'delivery_courier' && ! empty($data['pickup_address'])
                ? trim((string) $data['pickup_address'])
                : null;
            $pickupNote = $returnMethod === 'delivery_courier' && ! empty($data['pickup_note'])
                ? trim((string) $data['pickup_note'])
                : null;

            $breakdown = $this->pricing->calculateBreakdown([
                'outlet' => $outlet,
                'service' => $service,
                'member' => $member,
                'qty' => (float) $data['weight_qty'],
                'addon_ids' => $data['addon_ids'] ?? [],
                'pickup_method' => 'self_dropoff',
                'return_method' => $returnMethod,
                'distance_km' => 0,
                'voucher_code' => $data['voucher_code'] ?? '',
                'manual_discount' => $manualDiscount,
            ]);

            if (! empty($data['voucher_code']) && $breakdown['voucher_error']) {
                throw new RuntimeException($breakdown['voucher_error']);
            }

            $markPaid = (bool) ($data['mark_paid'] ?? false);
            $ticketCode = $this->generateUniqueTicketCode();

            $order = Order::create([
                'ticket_code' => $ticketCode,
                'outlet_id' => $outlet->id,
                'user_id' => $member?->id,
                'customer_name' => $member ? $member->name : $data['customer_name'],
                'customer_phone' => $member ? ($member->phone ?? $data['customer_phone']) : $data['customer_phone'],
                'customer_email' => $member?->email,
                'order_source' => 'walk_in',
                'pickup_method' => 'self_dropoff',
                'return_method' => $returnMethod,
                'pickup_address' => $pickupAddress,
                'pickup_note' => $pickupNote,
                'status' => 'ditimbang',
                'payment_status' => $markPaid ? 'paid' : 'unpaid',
                'payment_method' => (! $markPaid && $returnMethod === 'delivery_courier') ? 'cod' : 'cash',
                'subtotal_services' => $breakdown['subtotal_services'],
                'subtotal_addons' => $breakdown['subtotal_addons'],
                'delivery_fee' => $breakdown['delivery_fee'],
                'member_discount_amount' => $breakdown['member_discount_amount'],
                'auto_promo_amount' => $breakdown['auto_promo_amount'],
                'auto_promo_id' => $breakdown['auto_promo']?->id,
                'voucher_discount_amount' => $breakdown['voucher_discount_amount'],
                'voucher_id' => $breakdown['voucher']?->id,
                'manual_discount_amount' => $breakdown['manual_discount_amount'],
                'total_amount' => $breakdown['total_amount'],
                'paid_amount' => $markPaid ? $breakdown['total_amount'] : 0,
                'estimated_finish_at' => now()->addHours($service->estimated_hours),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'unit' => $service->unit,
                'unit_price' => $service->price,
                'estimated_qty' => $breakdown['billable_qty'],
                'final_qty' => $breakdown['billable_qty'],
                'line_total' => $breakdown['subtotal_services'],
            ]);

            foreach ($breakdown['addon_lines'] as $line) {
                OrderAddon::create([
                    'order_id' => $order->id,
                    'addon_id' => $line['addon']->id,
                    'addon_name' => $line['addon']->name,
                    'charge_type' => $line['addon']->charge_type,
                    'unit_price' => $line['addon']->price,
                    'line_total' => $line['line_total'],
                ]);
            }

            if ($breakdown['voucher']) {
                $this->consumeLockedVoucher(
                    $breakdown['voucher']->id,
                    $member,
                    $order,
                    $breakdown['voucher_discount_amount']
                );
            }

            if ($markPaid) {
                Payment::create([
                    'order_id' => $order->id,
                    'outlet_id' => $outlet->id,
                    'method' => 'cash',
                    'amount' => $order->total_amount,
                    'status' => 'verified',
                    'reference_code' => 'CASH-' . Str::upper(Str::random(8)),
                    'verified_by_user_id' => $staff->id,
                    'verified_at' => now(),
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'ditimbang',
                'title' => 'Walk-in diterima & ditimbang',
                'note' => "Berat final {$breakdown['billable_qty']} {$service->unit}",
                'changed_by_user_id' => $staff->id,
                'changed_by_name' => $staff->name,
            ]);

            if ($manualDiscount > 0) {
                $this->auditLog->record(
                    action: 'manual_discount',
                    targetType: 'Order',
                    targetId: $order->id,
                    oldValues: ['manual_discount' => 0],
                    newValues: ['manual_discount' => $manualDiscount, 'ticket' => $order->ticket_code],
                    actor: $staff,
                    outletId: $outlet->id
                );
            }

            return $order;
        });
    }

    public function updateWeightAndRecalculate(Order $order, float $finalQty, User $actor, ?string $weighingNote = null): Order
    {
        return DB::transaction(function () use ($order, $finalQty, $actor, $weighingNote) {
            $order = Order::with(['items.service', 'addons.addon', 'outlet', 'user.memberLevel'])->lockForUpdate()->findOrFail($order->id);
            $item = $order->items->firstOrFail();
            $service = $item->service;

            $rounded = $service ? $this->pricing->roundQty($finalQty, $service) : max(1, ceil($finalQty * 2) / 2);
            $estimatedQty = (float) $item->estimated_qty;
            $diffRatio = $estimatedQty > 0 ? abs($rounded - $estimatedQty) / $estimatedQty : 0;
            $hasAlert = $diffRatio > 0.20;

            $newSubtotalServices = (int) round($rounded * $item->unit_price);
            $newSubtotalAddons = 0;
            foreach ($order->addons as $oa) {
                $mult = $oa->charge_type === 'per_kg' ? $rounded : 1;
                $lineTotal = (int) round($oa->unit_price * $mult);
                $oa->update(['line_total' => $lineTotal]);
                $newSubtotalAddons += $lineTotal;
            }

            $item->update([
                'final_qty' => $rounded,
                'line_total' => $newSubtotalServices,
            ]);

            $gross = $newSubtotalServices + $newSubtotalAddons;
            $memberDiscount = 0;
            if ($order->user && $order->user->memberLevel) {
                $memberDiscount = (int) floor($gross * ($order->user->memberLevel->discount_percent / 100));
            }

            $newTotal = max(
                0,
                ($gross + $order->pickup_fee + $order->delivery_fee)
                - ($memberDiscount + $order->auto_promo_amount + $order->voucher_discount_amount + $order->manual_discount_amount + $order->points_discount_amount)
            );

            $oldTotal = $order->total_amount;
            $cleanNote = $weighingNote !== null && trim($weighingNote) !== '' ? trim($weighingNote) : $order->weighing_note;
            $syncedPaymentStatus = match (true) {
                $order->paid_amount >= $newTotal => 'paid',
                $order->paid_amount > 0 => 'dp_paid',
                $order->payment_status === 'pending_verification' => 'pending_verification',
                default => 'unpaid',
            };

            $order->update([
                'subtotal_services' => $newSubtotalServices,
                'subtotal_addons' => $newSubtotalAddons,
                'member_discount_amount' => $memberDiscount,
                'total_amount' => $newTotal,
                'payment_status' => $syncedPaymentStatus,
                'weight_diff_alert' => $hasAlert,
                'weight_confirmed_at' => $hasAlert ? null : now(),
                'weighing_note' => $cleanNote,
                'status' => 'ditimbang',
            ]);

            if ($syncedPaymentStatus === 'paid') {
                $this->tryAwardCompletionRewards($order->fresh(['user.memberLevel']));
            }

            $historyNote = $hasAlert
                ? "Selisih timbangan >20% dari perkiraan awal ({$estimatedQty} {$item->unit}). Total diperbarui menjadi Rp" . number_format($newTotal, 0, ',', '.')
                : 'Berat aktual tercatat di outlet.';
            if ($cleanNote) {
                $historyNote .= " Catatan: {$cleanNote}";
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'ditimbang',
                'title' => "Ditimbang final ({$rounded} {$item->unit})",
                'note' => $historyNote,
                'changed_by_user_id' => $actor->id,
                'changed_by_name' => $actor->name,
            ]);

            if ($order->user) {
                $this->notifier->notify(
                    user: $order->user,
                    category: 'pesanan',
                    title: $hasAlert ? "Perubahan berat >20% pada {$order->ticket_code}" : "Cucian {$order->ticket_code} selesai ditimbang",
                    message: "Berat final {$rounded} {$item->unit}. Total tagihan akhir Rp" . number_format($newTotal, 0, ',', '.') . '.',
                    linkUrl: $hasAlert ? route('member.orders.weight-confirm', $order) : route('member.orders.show', $order)
                );
            }

            $this->auditLog->record(
                action: 'order_weighed',
                targetType: 'Order',
                targetId: $order->id,
                oldValues: ['qty' => $estimatedQty, 'total' => $oldTotal],
                newValues: ['qty' => $rounded, 'total' => $newTotal, 'diff_alert' => $hasAlert],
                actor: $actor,
                outletId: $order->outlet_id
            );

            $fresh = $order->fresh();
            $this->realtime->emit(
                'order:weighed',
                ['ticket:' . $fresh->ticket_code, 'outlet:' . $fresh->outlet_id, ...($fresh->user_id ? ['user:' . $fresh->user_id] : [])],
                [
                    'id' => $fresh->id,
                    'ticket_code' => $fresh->ticket_code,
                    'status' => $fresh->status,
                    'status_label' => $fresh->statusLabel(),
                    'total_amount' => $fresh->total_amount,
                    'final_qty' => $rounded,
                ]
            );

            return $fresh;
        });
    }

    public function approveWeightDifference(Order $order, User $member): Order
    {
        return DB::transaction(function () use ($order, $member) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $nextStatus = $locked->status === 'ditimbang' ? 'dicuci' : $locked->status;

            $locked->update([
                'weight_confirmed_at' => now(),
                'status' => $nextStatus,
            ]);

            OrderStatusHistory::create([
                'order_id' => $locked->id,
                'status' => $nextStatus,
                'title' => 'Berat aktual disetujui pelanggan',
                'note' => 'Pelanggan menyetujui perubahan biaya sesuai hasil timbangan final dan proses pencucian dilanjutkan.',
                'changed_by_user_id' => $member->id,
                'changed_by_name' => $member->name,
            ]);

            $this->auditLog->record(
                action: 'weight_diff_approved',
                targetType: 'Order',
                targetId: $locked->id,
                newValues: ['total_amount' => $locked->total_amount, 'status' => $nextStatus],
                actor: $member,
                outletId: $locked->outlet_id
            );

            $this->notifier->notifyRoles(
                roles: User::ROLE_STAFF,
                outletId: $locked->outlet_id,
                category: 'pesanan',
                title: "Berat disetujui member: {$locked->ticket_code}",
                message: "{$member->name} menyetujui hasil timbangan akhir. Cucian siap dilanjutkan pada papan kanban.",
                linkUrl: route('panel.kanban')
            );

            $fresh = $locked->fresh();
            $this->realtime->emit(
                'order:updated',
                ['ticket:' . $fresh->ticket_code, 'outlet:' . $fresh->outlet_id, ...($fresh->user_id ? ['user:' . $fresh->user_id] : [])],
                [
                    'id' => $fresh->id,
                    'ticket_code' => $fresh->ticket_code,
                    'status' => $fresh->status,
                    'status_label' => $fresh->statusLabel(),
                    'progress_step' => $fresh->currentProgressStep(),
                    'payment_status' => $fresh->payment_status,
                ]
            );

            return $fresh;
        });
    }

    public function transitionStatus(Order $order, string $newStatus, User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actor, $note) {
            $order = Order::with(['user.memberLevel', 'deliverySlot'])->lockForUpdate()->findOrFail($order->id);
            $oldStatus = $order->status;

            if ($oldStatus === $newStatus) {
                return $order;
            }

            $updates = ['status' => $newStatus];
            if ($newStatus === 'selesai') {
                $updates['completed_at'] = now();
            }

            $order->update($updates);

            $label = Order::STATUS_LABELS[$newStatus] ?? ucfirst($newStatus);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $newStatus,
                'title' => $label,
                'note' => $note ?? "Diperbarui ke tahap {$label}",
                'changed_by_user_id' => $actor->id,
                'changed_by_name' => $actor->name,
            ]);

            // Auto-publish delivery task into Courier Pool when ready & customer chose courier delivery
            if ($newStatus === 'siap_ambil' && $order->return_method === 'delivery_courier') {
                $existingDeliveryTask = $order->courierTasks()
                    ->where('task_type', 'delivery')
                    ->where('status', '!=', 'failed')
                    ->exists();
                if (! $existingDeliveryTask) {
                    $taskTimeRange = $order->deliverySlot?->time_range ?? '13.00 - 15.00';
                    CourierTask::create([
                        'order_id' => $order->id,
                        'outlet_id' => $order->outlet_id,
                        'courier_id' => null,
                        'task_type' => 'delivery',
                        'scheduled_date' => $order->deliverySlot?->slot_date?->toDateString() ?? now()->toDateString(),
                        'time_range' => $taskTimeRange,
                        'status' => 'pending',
                        'note' => $order->payment_status !== 'paid'
                            ? 'Tagih sisa pembayaran Rp' . number_format($order->remainingAmount() ?: $order->total_amount, 0, ',', '.')
                            : 'Sudah lunas, siap serah terima',
                    ]);

                    $this->notifier->notifyRoles(
                        roles: User::ROLE_COURIER,
                        outletId: $order->outlet_id,
                        category: 'pesanan',
                        title: "Orderan antar siap: {$order->ticket_code}",
                        message: "Cucian {$order->customer_name} siap diantar ({$taskTimeRange}) dan tersedia di Bursa Orderan.",
                        linkUrl: route('panel.kurir.tugas', ['tab' => 'pool']),
                        onlyAvailableCouriers: true
                    );
                    $this->notifier->notifyRoles(
                        roles: User::ROLE_ADMIN,
                        outletId: $order->outlet_id,
                        category: 'pesanan',
                        title: "Tugas antar baru di bursa: {$order->ticket_code}",
                        message: "Pesanan {$order->customer_name} berstatus Siap Diantar dan masuk Bursa Kurir.",
                        linkUrl: route('panel.orders', ['filter' => 'unassigned'])
                    );
                }
            } elseif ($newStatus === 'siap_ambil' && $order->return_method === 'self_pickup') {
                $this->notifier->notifyRoles(
                    roles: User::ROLE_STAFF,
                    outletId: $order->outlet_id,
                    category: 'pesanan',
                    title: "Cucian siap diambil di outlet: {$order->ticket_code}",
                    message: "Pesanan {$order->customer_name} sudah siap untuk serah terima di loket outlet.",
                    linkUrl: route('panel.handover')
                );
            }

            $this->tryAwardCompletionRewards($order->fresh(['user.memberLevel']));

            if ($order->user) {
                $this->notifier->notify(
                    user: $order->user,
                    category: 'pesanan',
                    title: "{$order->ticket_code}: {$label}",
                    message: $note ?: "Status pesanan {$order->ticket_code} kini berada pada tahap {$label}.",
                    linkUrl: route('member.orders.show', $order)
                );
            }

            $fresh = $order->fresh();
            $this->realtime->emit(
                'order:updated',
                ['ticket:' . $fresh->ticket_code, 'outlet:' . $fresh->outlet_id, ...($fresh->user_id ? ['user:' . $fresh->user_id] : [])],
                [
                    'id' => $fresh->id,
                    'ticket_code' => $fresh->ticket_code,
                    'status' => $fresh->status,
                    'status_label' => $label,
                    'progress_step' => $fresh->currentProgressStep(),
                    'payment_status' => $fresh->payment_status,
                ]
            );

            return $fresh;
        });
    }

    public function tryAwardCompletionRewards(Order $order): void
    {
        if ($order->status !== 'selesai' || $order->payment_status !== 'paid' || $order->points_earned > 0 || ! $order->user) {
            return;
        }

        $member = User::with('memberLevel')->lockForUpdate()->find($order->user_id);
        if (! $member) {
            return;
        }

        $multiplier = (float) ($member->memberLevel?->point_multiplier ?? 1.0);
        $basePoints = (int) floor($order->total_amount / 1000);
        $earned = max(1, (int) round($basePoints * $multiplier));

        $order->update(['points_earned' => $earned]);
        $member->increment('points', $earned);
        $member->increment('cumulative_spend', $order->total_amount);
        $member->refresh();

        PointTransaction::create([
            'user_id' => $member->id,
            'order_id' => $order->id,
            'type' => 'earn',
            'points_delta' => $earned,
            'balance_after' => $member->points,
            'description' => "Bonus poin selesai cuci tiket {$order->ticket_code}",
        ]);

        // Auto upgrade member level if threshold crossed
        $qualifiedLevel = MemberLevel::where('min_cumulative_spend', '<=', $member->cumulative_spend)
            ->orderByDesc('min_cumulative_spend')
            ->first();

        if ($qualifiedLevel && $qualifiedLevel->id !== $member->member_level_id) {
            $member->update(['member_level_id' => $qualifiedLevel->id]);
            $this->notifier->notify(
                user: $member,
                category: 'promo',
                title: "Selamat! Level naik ke {$qualifiedLevel->name}",
                message: "Nikmati diskon otomatis {$qualifiedLevel->discount_percent}% dan pengali poin {$qualifiedLevel->point_multiplier}x.",
                linkUrl: route('member.points')
            );
        }

        // First completed order referral bonus (+50 pts both sides)
        if ($member->referred_by_user_id && ! $member->referral_bonus_awarded) {
            $referrer = User::lockForUpdate()->find($member->referred_by_user_id);
            $member->update(['referral_bonus_awarded' => true]);
            $member->increment('points', 50);
            PointTransaction::create([
                'user_id' => $member->id,
                'order_id' => $order->id,
                'type' => 'referral_bonus',
                'points_delta' => 50,
                'balance_after' => $member->fresh()->points,
                'description' => 'Bonus referral pesanan pertama selesai',
            ]);

            if ($referrer) {
                $referrer->increment('points', 50);
                PointTransaction::create([
                    'user_id' => $referrer->id,
                    'order_id' => $order->id,
                    'type' => 'referral_bonus',
                    'points_delta' => 50,
                    'balance_after' => $referrer->fresh()->points,
                    'description' => "Bonus referral dari {$member->name}",
                ]);
                $this->notifier->notify(
                    user: $referrer,
                    category: 'promo',
                    title: 'Bonus +50 poin referral masuk!',
                    message: "Teman yang Anda ajak ({$member->name}) telah menyelesaikan pesanan pertamanya.",
                    linkUrl: route('member.points')
                );
            }
        }
    }

    public function cancelOrder(Order $order, User $actor, string $reason): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason) {
            $order = Order::with(['user', 'pickupSlot', 'deliverySlot', 'voucher'])->lockForUpdate()->findOrFail($order->id);

            if ($order->status === 'dibatalkan') {
                return $order;
            }

            if ($actor->role === User::ROLE_MEMBER && ! $order->canBeCancelledByMember()) {
                throw new RuntimeException('Pesanan tidak dapat dibatalkan karena sudah dijemput atau sedang diproses.');
            }

            $oldStatus = $order->status;
            $order->update([
                'status' => 'dibatalkan',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            // Refund redeemed points
            if ($order->points_redeemed > 0 && $order->user) {
                $member = User::lockForUpdate()->find($order->user_id);
                if ($member) {
                    $member->increment('points', $order->points_redeemed);
                    PointTransaction::create([
                        'user_id' => $member->id,
                        'order_id' => $order->id,
                        'type' => 'refund',
                        'points_delta' => $order->points_redeemed,
                        'balance_after' => $member->fresh()->points,
                        'description' => "Pengembalian poin dari pembatalan {$order->ticket_code}",
                    ]);
                }
            }

            // Restore voucher quota
            if ($order->voucher_id) {
                $voucher = Voucher::lockForUpdate()->find($order->voucher_id);
                if ($voucher && $voucher->quota_used > 0) {
                    $voucher->decrement('quota_used');
                }
                VoucherUsage::where('order_id', $order->id)->delete();
            }

            // Release pickup & delivery slot quota
            if ($order->pickupSlot && $order->pickupSlot->booked_count > 0) {
                $order->pickupSlot->decrement('booked_count');
            }
            if ($order->deliverySlot && $order->deliverySlot->booked_count > 0) {
                $order->deliverySlot->decrement('booked_count');
            }

            CourierTask::where('order_id', $order->id)
                ->whereIn('status', ['pending', 'assigned'])
                ->update(['status' => 'failed', 'failure_reason' => 'Pesanan dibatalkan']);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'dibatalkan',
                'title' => 'Pesanan dibatalkan',
                'note' => $reason,
                'changed_by_user_id' => $actor->id,
                'changed_by_name' => $actor->name,
            ]);

            $this->auditLog->record(
                action: 'order_cancelled',
                targetType: 'Order',
                targetId: $order->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'dibatalkan', 'reason' => $reason],
                actor: $actor,
                outletId: $order->outlet_id
            );

            if ($order->user && $actor->id !== $order->user_id) {
                $this->notifier->notify(
                    user: $order->user,
                    category: 'pesanan',
                    title: "Pesanan {$order->ticket_code} dibatalkan",
                    message: "Alasan: {$reason}. Poin & voucher yang digunakan telah dikembalikan otomatis.",
                    linkUrl: route('member.orders.show', $order)
                );
            }

            return $order->fresh();
        });
    }

    public function findLeastLoadedCourier(int $outletId): ?User
    {
        return User::where('role', User::ROLE_COURIER)
            ->where('outlet_id', $outletId)
            ->where('is_active', true)
            ->withCount(['courierTasks as active_tasks_count' => function ($q) {
                $q->whereIn('status', ['assigned', 'on_the_way']);
            }])
            ->orderByDesc('courier_available')
            ->orderBy('active_tasks_count')
            ->first();
    }

    private function consumeLockedVoucher(int $voucherId, ?User $member, Order $order, int $discountAmount): void
    {
        $voucher = Voucher::lockForUpdate()->find($voucherId);
        if (! $voucher || ! $voucher->is_active || $voucher->quota_used >= $voucher->quota_total) {
            throw new RuntimeException('Kuota pemakaian voucher baru saja habis.');
        }

        if ($member) {
            $memberUsed = VoucherUsage::where('voucher_id', $voucher->id)
                ->where('user_id', $member->id)
                ->lockForUpdate()
                ->get(['id'])
                ->count();
            if ($memberUsed >= $voucher->per_member_limit) {
                throw new RuntimeException('Batas penggunaan voucher per member sudah tercapai.');
            }
        }

        $voucher->increment('quota_used');
        VoucherUsage::create([
            'voucher_id' => $voucher->id,
            'user_id' => $member?->id,
            'order_id' => $order->id,
            'discount_amount' => $discountAmount,
        ]);
    }

    private function generateUniqueTicketCode(): string
    {
        $prefix = 'LDR-' . now()->format('ymd') . '-';
        for ($i = 0; $i < 10; $i++) {
            $seq = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $candidate = $prefix . $seq;
            if (! Order::where('ticket_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix . Str::upper(Str::random(4));
    }
}
