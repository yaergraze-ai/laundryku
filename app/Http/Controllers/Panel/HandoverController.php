<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\OrderWorkflowService;
use App\Services\SecureUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HandoverController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notifier,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);

        $pendingPayments = Payment::with(['order.items'])
            ->where('outlet_id', $outletId)
            ->where('status', 'pending')
            ->latest('id')
            ->get();

        $readyForPickup = Order::with(['items', 'user'])
            ->where('outlet_id', $outletId)
            ->where('status', 'siap_ambil')
            ->where('return_method', 'self_pickup')
            ->latest('id')
            ->get();

        $unpaidOrders = Order::with(['items', 'user'])
            ->where('outlet_id', $outletId)
            ->whereNotIn('status', ['dibatalkan'])
            ->where('payment_status', '!=', 'paid')
            ->latest('id')
            ->get();

        $weighingCandidates = Order::with(['items', 'user'])
            ->where('outlet_id', $outletId)
            ->whereIn('status', ['baru_masuk', 'ditimbang'])
            ->latest('id')
            ->get();

        return view('panel.staff.handover', compact('outlet', 'pendingPayments', 'readyForPickup', 'unpaidOrders', 'weighingCandidates'));
    }

    public function verifyPayment(Request $request, Payment $payment)
    {
        $this->authorizeOrderOutlet($request, $payment->outlet_id);

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $actor = $request->user();
        $reason = ! empty($validated['rejection_reason'])
            ? trim($validated['rejection_reason'])
            : 'Bukti transfer tidak terbaca atau nominal tidak sesuai.';

        $outcome = DB::transaction(function () use ($payment, $validated, $actor, $reason) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);
            $order = Order::with('user.memberLevel')->lockForUpdate()->findOrFail($lockedPayment->order_id);

            if ($lockedPayment->status !== 'pending') {
                return ['status' => 'already_processed', 'order' => $order];
            }

            if ($validated['decision'] === 'approve') {
                if ($order->status === 'dibatalkan') {
                    return ['status' => 'cancelled', 'order' => $order];
                }

                $lockedPayment->update([
                    'status' => 'verified',
                    'verified_by_user_id' => $actor->id,
                    'verified_at' => now(),
                ]);

                $newPaid = $order->paid_amount + $lockedPayment->amount;
                $order->update([
                    'paid_amount' => min($order->total_amount, $newPaid),
                    'payment_status' => $newPaid >= $order->total_amount ? 'paid' : 'dp_paid',
                ]);

                $this->workflow->tryAwardCompletionRewards($order->fresh(['user.memberLevel']));

                return [
                    'status' => 'approved',
                    'order' => $order->fresh('user'),
                    'payment' => $lockedPayment->fresh(),
                ];
            }

            $lockedPayment->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'verified_by_user_id' => $actor->id,
                'verified_at' => now(),
            ]);

            $hasOtherPending = Payment::where('order_id', $order->id)
                ->where('id', '!=', $lockedPayment->id)
                ->where('status', 'pending')
                ->exists();
            if (! $hasOtherPending && $order->payment_status !== 'paid') {
                $order->update([
                    'payment_status' => $order->paid_amount > 0 ? 'dp_paid' : 'unpaid',
                ]);
            }

            return [
                'status' => 'rejected',
                'order' => $order->fresh('user'),
                'payment' => $lockedPayment->fresh(),
            ];
        });

        $order = $outcome['order'];
        if ($outcome['status'] === 'already_processed') {
            return back()->with('warning', "Pembayaran {$order->ticket_code} sudah diproses sebelumnya.");
        }

        if ($outcome['status'] === 'cancelled') {
            return back()->withErrors(['payment' => "Pesanan {$order->ticket_code} sudah dibatalkan sehingga bukti bayar tidak dapat disetujui."]);
        }

        $lockedPayment = $outcome['payment'];
        if ($outcome['status'] === 'approved') {
            if ($order->user) {
                $this->notifier->notify(
                    $order->user,
                    'pesanan',
                    "Pembayaran {$order->ticket_code} terverifikasi",
                    'Pembayaran Anda sebesar Rp' . number_format($lockedPayment->amount, 0, ',', '.') . ' telah diverifikasi lunas.',
                    route('member.orders.show', $order)
                );
            }

            $this->auditLog->record('payment_verified', 'Payment', $lockedPayment->id, newValues: ['order' => $order->ticket_code, 'amount' => $lockedPayment->amount], actor: $actor, outletId: $order->outlet_id, request: $request);

            return back()->with('success', "Pembayaran {$order->ticket_code} berhasil diverifikasi.");
        }

        if ($order->user) {
            $this->notifier->notify(
                $order->user,
                'pesanan',
                "Pembayaran {$order->ticket_code} ditolak",
                "Alasan: {$reason}. Silakan unggah ulang bukti pembayaran yang valid.",
                route('member.orders.pay', $order)
            );
        }

        $this->auditLog->record('payment_rejected', 'Payment', $lockedPayment->id, newValues: ['reason' => $reason], actor: $actor, outletId: $order->outlet_id, request: $request);

        return back()->with('warning', "Bukti pembayaran {$order->ticket_code} ditolak.");
    }

    public function settleCash(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);
        $result = $this->settleCashLocked($request, $order);

        if ($result['outcome'] === 'cancelled') {
            return back()->withErrors(['order' => "Pesanan {$order->ticket_code} sudah dibatalkan."]);
        }
        if ($result['outcome'] === 'already_paid') {
            return back()->with('info', "Pesanan {$order->ticket_code} sudah lunas.");
        }

        return back()->with('success', "Pelunasan tunai {$order->ticket_code} sebesar Rp" . number_format($result['amount'], 0, ',', '.') . ' tercatat.');
    }

    public function completeHandover(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        if ($order->status === 'dibatalkan') {
            return back()->withErrors(['order' => "Pesanan {$order->ticket_code} sudah dibatalkan."]);
        }

        if ($order->payment_status !== 'paid') {
            $this->settleCashLocked($request, $order, markZeroPaid: true);
        }

        $this->workflow->transitionStatus($order->fresh(), 'selesai', $request->user(), 'Diserahkan langsung kepada pelanggan di outlet.');

        return back()->with('success', "Serah terima {$order->ticket_code} selesai.");
    }

    private function settleCashLocked(Request $request, Order $order, bool $markZeroPaid = false): array
    {
        $actor = $request->user();
        $result = DB::transaction(function () use ($order, $actor, $markZeroPaid) {
            $locked = Order::with('user.memberLevel')->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === 'dibatalkan') {
                return ['outcome' => 'cancelled', 'amount' => 0];
            }

            $remaining = $locked->remainingAmount();
            if ($locked->payment_status === 'paid' || $remaining <= 0) {
                if ($markZeroPaid && $locked->payment_status !== 'paid' && $remaining <= 0) {
                    $locked->update(['payment_status' => 'paid']);
                    $this->workflow->tryAwardCompletionRewards($locked->fresh(['user.memberLevel']));
                }

                return ['outcome' => 'already_paid', 'amount' => 0];
            }

            Payment::create([
                'order_id' => $locked->id,
                'outlet_id' => $locked->outlet_id,
                'method' => 'cash',
                'amount' => $remaining,
                'status' => 'verified',
                'reference_code' => 'CASH-' . Str::upper(Str::random(8)),
                'verified_by_user_id' => $actor->id,
                'verified_at' => now(),
            ]);

            $locked->update([
                'paid_amount' => $locked->total_amount,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
            ]);

            $this->workflow->tryAwardCompletionRewards($locked->fresh(['user.memberLevel']));

            return ['outcome' => 'settled', 'amount' => $remaining, 'order' => $locked->fresh()];
        });

        if ($result['outcome'] === 'settled') {
            $this->auditLog->record('cash_settled', 'Order', $order->id, newValues: ['amount' => $result['amount']], actor: $actor, outletId: $order->outlet_id, request: $request);
        }

        return $result;
    }
}
