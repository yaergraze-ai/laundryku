<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierTask;
use App\Models\OrderStatusHistory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\OrderWorkflowService;
use App\Services\RealtimeBroadcaster;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourierTaskController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly SecureUploadService $uploader,
        private readonly OrderWorkflowService $workflow,
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notifier,
        private readonly RealtimeBroadcaster $realtime,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);

        $poolCount = CourierTask::where('outlet_id', $outletId)
            ->whereNull('courier_id')
            ->where('status', 'pending')
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan']))
            ->count();

        $allScoped = CourierTask::where('outlet_id', $outletId)
            ->when($user->role === 'courier', fn ($q) => $q->where('courier_id', $user->id));

        $activeCount = (clone $allScoped)->whereIn('status', ['assigned', 'on_the_way'])->count();
        $todayDoneCount = (clone $allScoped)->where('status', 'completed')->whereDate('completed_at', today())->count();
        $todayCodTotal = (int) (clone $allScoped)->where('status', 'completed')->whereDate('completed_at', today())->sum('cod_collected_amount');
        $failedCount = (clone $allScoped)->where('status', 'failed')->count();

        $tab = (string) $request->query('tab', '');
        if ($tab === '' || $tab === 'pending') {
            $tab = ($user->role === 'courier' && $activeCount === 0 && $poolCount > 0) ? 'pool' : 'active';
        }
        if (! in_array($tab, ['pool', 'active', 'on_the_way', 'history'], true)) {
            $tab = 'active';
        }

        $query = CourierTask::with(['order', 'courier'])
            ->where('outlet_id', $outletId);

        if ($tab === 'pool') {
            $query->whereNull('courier_id')
                ->where('status', 'pending')
                ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan']));
        } elseif ($tab === 'history') {
            if ($user->role === 'courier') {
                $query->where('courier_id', $user->id);
            }
            $query->whereIn('status', ['completed', 'failed']);
        } elseif ($tab === 'on_the_way') {
            if ($user->role === 'courier') {
                $query->where('courier_id', $user->id);
            }
            $query->where('status', 'on_the_way');
        } else {
            if ($user->role === 'courier') {
                $query->where('courier_id', $user->id);
            }
            $query->whereIn('status', ['assigned', 'on_the_way']);
        }

        $tasks = $query->orderByDesc('scheduled_date')->orderByDesc('id')->paginate(15)->withQueryString();
        $courierUser = $user;

        return view('panel.courier.tasks', compact(
            'outlet',
            'tasks',
            'tab',
            'poolCount',
            'activeCount',
            'todayDoneCount',
            'todayCodTotal',
            'failedCount',
            'courierUser'
        ));
    }

    public function apiTasks(Request $request): JsonResponse
    {
        $user = $request->user();
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);

        $query = CourierTask::with(['order.items', 'courier'])
            ->where('outlet_id', $outletId)
            ->orderByRaw("CASE status WHEN 'on_the_way' THEN 1 WHEN 'assigned' THEN 2 WHEN 'pending' THEN 3 WHEN 'failed' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id');

        if ($user->role === 'courier') {
            $query->where(function ($sub) use ($user) {
                $sub->where('courier_id', $user->id)
                    ->orWhere(function ($pool) {
                        $pool->whereNull('courier_id')
                            ->where('status', 'pending')
                            ->whereHas('order', fn ($oq) => $oq->whereNotIn('status', ['selesai', 'dibatalkan']));
                    });
            });
        }

        $tasks = $query->take(120)->get()->map(function (CourierTask $t) use ($user) {
            $order = $t->order;
            $waPhone = preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $order?->customer_phone));
            $codDue = ($t->task_type === 'delivery' && $order && $order->payment_status !== 'paid' && in_array($order->payment_method, ['cod', 'cash'], true))
                ? ($order->remainingAmount() ?: $order->total_amount)
                : 0;

            $isPool = $t->courier_id === null
                && $t->status === 'pending'
                && $order
                && ! in_array($order->status, ['selesai', 'dibatalkan'], true);
            $isMine = $t->courier_id === $user->id;
            $canManageTask = $isMine || $user->hasRole(['admin', 'super_admin']);

            return [
                'id' => $t->id,
                'ticket_code' => $order?->ticket_code,
                'customer_name' => $order?->customer_name,
                'customer_phone' => $order?->customer_phone,
                'address' => $order?->pickup_address ?: 'Alamat outlet',
                'pickup_note' => $order?->pickup_note,
                'lat' => $order?->pickup_lat,
                'lng' => $order?->pickup_lng,
                'distance_km' => (float) ($order?->distance_km ?? 0),
                'task_type' => $t->task_type,
                'type_label' => $t->typeLabel(),
                'status' => $t->status,
                'status_label' => $t->statusLabel(),
                'order_status' => $order?->status,
                'order_status_label' => $order?->statusLabel() ?? '-',
                'payment_status' => $order?->payment_status,
                'payment_status_label' => $order?->paymentStatusLabel() ?? '-',
                'is_pool' => $isPool,
                'is_mine' => $isMine,
                'courier_name' => $t->courier?->name ?? 'Belum diambil (Bursa)',
                'time_range' => $t->time_range,
                'scheduled_date' => $t->scheduled_date?->format('d/m/Y'),
                'cod_due' => (int) $codDue,
                'cod_collected' => (int) $t->cod_collected_amount,
                'claim_url' => ($isPool && $user->role === 'courier') ? route('panel.kurir.tugas.claim', $t) : null,
                'release_url' => ($canManageTask && $t->status === 'assigned') ? route('panel.kurir.tugas.release', $t) : null,
                'show_url' => $canManageTask ? route('panel.kurir.tugas.show', $t) : null,
                'start_url' => ($canManageTask && $t->status === 'assigned') ? route('panel.kurir.tugas.start', $t) : null,
                'wa_url' => $waPhone ? "https://wa.me/{$waPhone}" : '#',
                'map_url' => ($order?->pickup_lat && $order?->pickup_lng)
                    ? "https://www.openstreetmap.org/?mlat={$order->pickup_lat}&mlon={$order->pickup_lng}#map=16/{$order->pickup_lat}/{$order->pickup_lng}"
                    : null,
            ];
        });

        return response()->json([
            'outlet' => [
                'name' => $outlet->name,
                'lat' => (float) $outlet->latitude,
                'lng' => (float) $outlet->longitude,
            ],
            'courier' => [
                'name' => $user->name,
                'role' => $user->role,
                'available' => (bool) $user->courier_available,
                'can_claim' => $user->role === 'courier' && (bool) $user->courier_available,
                'vehicle_type' => $user->vehicle_type,
                'vehicle_plate' => $user->vehicle_plate,
            ],
            'tasks' => $tasks,
        ]);
    }

    public function claim(Request $request, CourierTask $task)
    {
        $this->authorizeOrderOutlet($request, $task->outlet_id);
        $user = $request->user();

        if ($user->role !== User::ROLE_COURIER) {
            $msg = 'Hanya akun kurir yang dapat mengambil orderan dari bursa.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 403)
                : back()->withErrors(['courier' => $msg]);
        }

        if (! $user->courier_available) {
            $msg = "Aktifkan status 'Siap Tugas' terlebih dahulu untuk mengambil orderan.";

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['courier' => $msg]);
        }

        $claimed = DB::transaction(function () use ($task, $user, $request) {
            $locked = CourierTask::with('order.user')->where('id', $task->id)->lockForUpdate()->firstOrFail();

            if (
                $locked->courier_id !== null
                || $locked->status !== 'pending'
                || ! $locked->order
                || in_array($locked->order->status, ['selesai', 'dibatalkan'], true)
            ) {
                return null;
            }

            $locked->update([
                'courier_id' => $user->id,
                'status' => 'assigned',
                'note' => "Diambil oleh kurir {$user->name} dari Bursa Orderan.",
            ]);

            OrderStatusHistory::create([
                'order_id' => $locked->order_id,
                'status' => $locked->order->status,
                'title' => "Orderan {$locked->typeLabel()} diambil kurir",
                'note' => "Kurir {$user->name}" . ($user->vehicle_plate ? " ({$user->vehicle_plate})" : '') . " mengambil tugas {$locked->typeLabel()}.",
                'changed_by_user_id' => $user->id,
                'changed_by_name' => $user->name,
            ]);

            $this->auditLog->record(
                'courier_task_claimed',
                'CourierTask',
                $locked->id,
                newValues: ['ticket' => $locked->order->ticket_code, 'task_type' => $locked->task_type],
                actor: $user,
                outletId: $locked->outlet_id,
                request: $request
            );

            return $locked->fresh(['order.user']);
        });

        if (! $claimed) {
            $msg = 'Orderan ini baru saja diambil oleh kurir lain atau sudah tidak tersedia.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 409)
                : back()->withErrors(['courier' => $msg]);
        }

        if ($claimed->order?->user) {
            $this->notifier->notify(
                user: $claimed->order->user,
                category: 'pesanan',
                title: "Kurir {$user->name} mengambil tugas {$claimed->order->ticket_code}",
                message: "Kurir kami ({$user->name}" . ($user->vehicle_plate ? " · {$user->vehicle_plate}" : '') . ") dijadwalkan untuk {$claimed->typeLabel()} cucian Anda.",
                linkUrl: route('member.orders.show', $claimed->order)
            );
        }

        $this->realtime->emit(
            'order:updated',
            ['ticket:' . $claimed->order->ticket_code, 'outlet:' . $claimed->outlet_id, ...($claimed->order->user_id ? ['user:' . $claimed->order->user_id] : [])],
            [
                'id' => $claimed->order->id,
                'ticket_code' => $claimed->order->ticket_code,
                'status' => $claimed->order->status,
                'status_label' => $claimed->order->statusLabel(),
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $claimed->id,
                'ticket_code' => $claimed->order->ticket_code,
                'status' => 'assigned',
                'status_label' => $claimed->statusLabel(),
                'show_url' => route('panel.kurir.tugas.show', $claimed),
                'start_url' => route('panel.kurir.tugas.start', $claimed),
                'release_url' => route('panel.kurir.tugas.release', $claimed),
            ]);
        }

        return redirect()->route('panel.kurir.tugas.show', $claimed)
            ->with('success', "Orderan {$claimed->order->ticket_code} berhasil Anda ambil dari Bursa Orderan.");
    }

    public function release(Request $request, CourierTask $task)
    {
        $this->authorizeTask($request, $task);

        if ($task->status !== 'assigned') {
            $msg = 'Hanya tugas berstatus Ditugaskan (sebelum berangkat) yang dapat dilepas kembali ke bursa.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['courier' => $msg]);
        }

        $user = $request->user();
        $released = DB::transaction(function () use ($task, $user, $request) {
            $locked = CourierTask::with('order')->where('id', $task->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'assigned') {
                return null;
            }

            $locked->update([
                'courier_id' => null,
                'status' => 'pending',
                'note' => 'Dikembalikan ke Bursa Kurir outlet.',
            ]);

            OrderStatusHistory::create([
                'order_id' => $locked->order_id,
                'status' => $locked->order->status,
                'title' => 'Orderan dikembalikan ke bursa kurir',
                'note' => "{$user->name} mengembalikan tugas {$locked->typeLabel()} ke Bursa Orderan.",
                'changed_by_user_id' => $user->id,
                'changed_by_name' => $user->name,
            ]);

            $this->auditLog->record(
                'courier_task_released',
                'CourierTask',
                $locked->id,
                newValues: ['ticket' => $locked->order?->ticket_code],
                actor: $user,
                outletId: $locked->outlet_id,
                request: $request
            );

            return $locked->fresh('order');
        });

        if (! $released) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'Tugas tidak dapat dilepas lagi.'], 422)
                : back()->withErrors(['courier' => 'Tugas tidak dapat dilepas lagi.']);
        }

        $this->notifier->notifyRoles(
            roles: User::ROLE_COURIER,
            outletId: $released->outlet_id,
            category: 'pesanan',
            title: "Orderan kembali ke bursa: {$released->order?->ticket_code}",
            message: "Tugas {$released->typeLabel()} {$released->order?->customer_name} kembali tersedia di Bursa Orderan.",
            linkUrl: route('panel.kurir.tugas', ['tab' => 'pool']),
            onlyAvailableCouriers: true
        );

        $this->realtime->emit(
            'order:updated',
            ['outlet:' . $released->outlet_id],
            ['id' => $released->order_id, 'ticket_code' => $released->order?->ticket_code]
        );

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $released->id]);
        }

        return redirect()->route('panel.kurir.tugas', ['tab' => 'pool'])
            ->with('info', "Orderan {$released->order?->ticket_code} dikembalikan ke Bursa Kurir.");
    }

    public function toggleAvailability(Request $request)
    {
        $user = $request->user();
        $next = ! (bool) $user->courier_available;
        $user->update(['courier_available' => $next]);

        $this->auditLog->record(
            'courier_availability_changed',
            'User',
            $user->id,
            newValues: ['courier_available' => $next],
            actor: $user,
            outletId: $user->outlet_id,
            request: $request
        );

        return back()->with('success', $next ? 'Status Anda diubah menjadi: Siap Tugas.' : 'Status Anda diubah menjadi: Istirahat Sementara.');
    }

    public function codRecap(Request $request)
    {
        $user = $request->user();
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $date = (string) $request->query('tanggal', now()->toDateString());

        $baseCompleted = CourierTask::with(['order', 'courier'])
            ->where('outlet_id', $outletId)
            ->where('status', 'completed')
            ->when($user->role === 'courier', fn ($q) => $q->where('courier_id', $user->id));

        $completedTasks = (clone $baseCompleted)
            ->whereDate('completed_at', $date)
            ->orderByDesc('completed_at')
            ->get();

        $todayCodTotal = (int) $completedTasks->sum('cod_collected_amount');
        $monthCodTotal = (int) (clone $baseCompleted)
            ->where('completed_at', '>=', now()->startOfMonth())
            ->sum('cod_collected_amount');

        $recentTotal = CourierTask::where('outlet_id', $outletId)
            ->when($user->role === 'courier', fn ($q) => $q->where('courier_id', $user->id))
            ->whereIn('status', ['completed', 'failed'])
            ->where('updated_at', '>=', now()->subDays(30))
            ->get();

        $onTimeRate = $recentTotal->count() > 0
            ? (int) round(($recentTotal->where('status', 'completed')->count() / $recentTotal->count()) * 100)
            : 100;

        return view('panel.courier.cod-recap', compact(
            'outlet',
            'user',
            'date',
            'completedTasks',
            'todayCodTotal',
            'monthCodTotal',
            'onTimeRate'
        ));
    }

    public function show(Request $request, CourierTask $task)
    {
        $this->authorizeTask($request, $task);
        $task->load(['order.items', 'outlet', 'courier']);

        $courierId = $task->courier_id ?: $request->user()->id;
        $todayCompletedTasks = CourierTask::with('order')
            ->where('outlet_id', $task->outlet_id)
            ->where('courier_id', $courierId)
            ->where('status', 'completed')
            ->whereDate('completed_at', today())
            ->latest('completed_at')
            ->get();
        $todayCodTotal = (int) $todayCompletedTasks->sum('cod_collected_amount');

        return view('panel.courier.task-detail', compact('task', 'todayCompletedTasks', 'todayCodTotal'));
    }

    public function start(Request $request, CourierTask $task)
    {
        $this->authorizeTask($request, $task);
        $task->loadMissing('order');

        if ($task->courier_id === null || $task->status !== 'assigned') {
            $msg = 'Tugas belum diambil atau tidak dalam status siap berangkat.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['courier' => $msg]);
        }

        if ($task->task_type === 'delivery' && $task->order && ! in_array($task->order->status, ['siap_ambil', 'diantar_kurir'], true)) {
            $msg = 'Cucian belum berstatus Siap Diambil / Diantar oleh staf outlet.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->withErrors(['courier' => $msg]);
        }

        $task->update([
            'status' => 'on_the_way',
            'started_at' => now(),
        ]);

        $targetOrderStatus = $task->task_type === 'pickup' ? 'dijemput_kurir' : 'diantar_kurir';
        $this->workflow->transitionStatus($task->order, $targetOrderStatus, $request->user(), 'Kurir sedang menuju lokasi pelanggan.');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $task->id,
                'status' => 'on_the_way',
                'status_label' => 'Dalam Perjalanan',
            ]);
        }

        return back()->with('success', 'Status tugas diperbarui: Kurir dalam perjalanan.');
    }

    public function complete(Request $request, CourierTask $task)
    {
        $this->authorizeTask($request, $task);

        if ($task->courier_id === null || ! in_array($task->status, ['assigned', 'on_the_way'], true)) {
            return back()->withErrors(['courier' => 'Tugas ini sudah selesai atau belum diambil oleh kurir.']);
        }

        $validated = $request->validate([
            'receiver_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
            'cod_collected_amount' => ['nullable', 'integer', 'min:0'],
            'proof_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $photoPath = $task->proof_photo_path;
        if ($request->hasFile('proof_photo')) {
            try {
                $photoPath = $this->uploader->storeSafeImage($request->file('proof_photo'), 'courier_proofs');
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['proof_photo' => $e->getMessage()]);
            }
        }

        $codAmount = (int) ($validated['cod_collected_amount'] ?? 0);
        $task->update([
            'status' => 'completed',
            'receiver_name' => trim($validated['receiver_name']),
            'note' => ! empty($validated['note']) ? trim($validated['note']) : $task->note,
            'cod_collected_amount' => $codAmount,
            'proof_photo_path' => $photoPath,
            'completed_at' => now(),
        ]);

        $order = $task->order;
        if ($codAmount > 0 && $order->payment_status !== 'paid') {
            Payment::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'method' => 'cod',
                'amount' => $codAmount,
                'status' => 'verified',
                'reference_code' => 'COD-' . Str::upper(Str::random(8)),
                'verified_by_user_id' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $newPaid = $order->paid_amount + $codAmount;
            $order->update([
                'paid_amount' => min($order->total_amount, $newPaid),
                'payment_status' => $newPaid >= $order->total_amount ? 'paid' : 'dp_paid',
            ]);
        }

        $nextOrderStatus = $task->task_type === 'pickup' ? 'baru_masuk' : 'selesai';
        $note = $task->task_type === 'pickup'
            ? "Cucian dijemput dari {$validated['receiver_name']} dan tiba di outlet."
            : "Cucian diterima oleh {$validated['receiver_name']}.";

        $this->workflow->transitionStatus($order, $nextOrderStatus, $request->user(), $note);

        if ($task->task_type === 'pickup') {
            $this->notifier->notifyRoles(
                roles: User::ROLE_STAFF,
                outletId: $task->outlet_id,
                category: 'pesanan',
                title: "Cucian {$order->ticket_code} tiba di outlet",
                message: "Kurir {$request->user()->name} telah menyerahkan cucian {$order->customer_name} ke outlet. Silakan lakukan penimbangan & cuci.",
                linkUrl: route('panel.kanban')
            );
        } elseif ($codAmount > 0) {
            $this->notifier->notifyRoles(
                roles: [User::ROLE_STAFF, User::ROLE_ADMIN],
                outletId: $task->outlet_id,
                category: 'pesanan',
                title: "Setoran COD {$order->ticket_code} diterima kurir",
                message: "Kurir {$request->user()->name} menerima COD Rp" . number_format($codAmount, 0, ',', '.') . " untuk pesanan {$order->customer_name}.",
                linkUrl: route('panel.cash-recap')
            );
        }

        $this->auditLog->record('courier_task_completed', 'CourierTask', $task->id, newValues: ['receiver' => $validated['receiver_name'], 'cod' => $codAmount], actor: $request->user(), outletId: $task->outlet_id, request: $request);

        return redirect()->route('panel.kurir.tugas.show', $task)
            ->with('success', 'Tugas kurir diselesaikan dan bukti serah terima tersimpan.');
    }

    public function fail(Request $request, CourierTask $task)
    {
        $this->authorizeTask($request, $task);

        if (! in_array($task->status, ['assigned', 'on_the_way'], true)) {
            return back()->withErrors(['courier' => 'Hanya tugas aktif yang dapat ditandai gagal.']);
        }

        $validated = $request->validate([
            'failure_reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $reason = trim($validated['failure_reason']);
        $task->update([
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);

        $task->loadMissing('order');
        if ($task->order) {
            if ($task->task_type === 'pickup' && $task->order->status === 'dijemput_kurir') {
                $this->workflow->transitionStatus(
                    $task->order,
                    'menunggu_jemput',
                    $request->user(),
                    "Penjemputan gagal: {$reason}. Menunggu penjadwalan ulang."
                );
            } elseif ($task->task_type === 'delivery' && $task->order->status === 'diantar_kurir') {
                $this->workflow->transitionStatus(
                    $task->order,
                    'siap_ambil',
                    $request->user(),
                    "Pengantaran gagal: {$reason}. Cucian kembali ke outlet menunggu reschedule."
                );
            }

            $this->notifier->notifyRoles(
                roles: User::ROLE_ADMIN,
                outletId: $task->outlet_id,
                category: 'pesanan',
                title: "Tugas kurir {$task->order->ticket_code} gagal — perlu reschedule",
                message: "Kurir {$request->user()->name} melaporkan kendala: {$reason}.",
                linkUrl: route('panel.orders', ['filter' => 'unassigned'])
            );
        }

        $this->auditLog->record('courier_task_failed', 'CourierTask', $task->id, newValues: ['reason' => $reason], actor: $request->user(), outletId: $task->outlet_id, request: $request);

        return back()->with('warning', 'Tugas ditandai gagal dan status pesanan disesuaikan menunggu penjadwalan ulang dari admin.');
    }

    private function authorizeTask(Request $request, CourierTask $task): void
    {
        $this->authorizeOrderOutlet($request, $task->outlet_id);
        $user = $request->user();
        if ($user->role === 'courier' && $task->courier_id !== $user->id) {
            abort(403, 'Tugas ini bukan milik akun kurir Anda.');
        }
    }
}
