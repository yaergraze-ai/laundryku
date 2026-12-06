<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrScannerController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $user = $request->user();

        $recentQuery = Order::where('outlet_id', $outletId)
            ->where('status', '!=', 'dibatalkan');

        if ($user->role === 'courier') {
            $recentQuery->where(function ($q) {
                $q->where('pickup_method', 'pickup_courier')
                    ->orWhere('return_method', 'delivery_courier')
                    ->orWhereHas('courierTasks');
            })->where('status', '!=', 'selesai');
        } else {
            $recentQuery->where('status', '!=', 'selesai');
        }

        $recentTickets = $recentQuery->latest('id')
            ->take(6)
            ->get(['id', 'ticket_code', 'customer_name', 'status']);

        if ($recentTickets->isEmpty()) {
            $recentTickets = Order::where('outlet_id', $outletId)
                ->latest('id')
                ->take(6)
                ->get(['id', 'ticket_code', 'customer_name', 'status']);
        }

        return view('panel.scan-qr', compact('outlet', 'recentTickets'));
    }

    public function lookup(Request $request, string $ticket): JsonResponse
    {
        $code = strtoupper(trim($ticket));
        $user = $request->user();

        $query = Order::with(['items', 'outlet', 'courierTasks' => fn ($q) => $q->with('courier')->latest('id')]);
        if ($user->role !== 'super_admin') {
            $query->where('outlet_id', $user->outlet_id);
        }

        $order = $query->where('ticket_code', $code)->first();

        if (! $order) {
            return response()->json([
                'found' => false,
                'message' => "Tiket {$code} tidak ditemukan di outlet Anda.",
            ], 404);
        }

        $kanbanKeys = array_keys(Order::KANBAN_STATUSES);
        $currentIdx = array_search($order->status, $kanbanKeys, true);
        $nextStatus = ($currentIdx !== false && isset($kanbanKeys[$currentIdx + 1]))
            ? $kanbanKeys[$currentIdx + 1]
            : null;
        $openTask = $order->courierTasks
            ->first(fn ($t) => in_array($t->status, ['pending', 'assigned', 'on_the_way'], true))
            ?? $order->courierTasks->first();

        $isStaffPlus = $user->hasRole(['staff', 'admin', 'super_admin']);
        $canAdvance = $nextStatus !== null && $isStaffPlus;
        $infoNote = null;

        if ($canAdvance && $order->status === 'siap_ambil') {
            if ($order->return_method === 'delivery_courier') {
                $canAdvance = false;
                $infoNote = 'Menunggu pengantaran kurir. Kurir akan menyelesaikan setelah diserahkan ke pelanggan.';
            } elseif ($order->return_method === 'self_pickup' && $order->payment_status !== 'paid') {
                $canAdvance = false;
                $infoNote = 'Pesanan belum lunas. Gunakan tombol Serah Terima untuk pelunasan tunai.';
            }
        }

        $canClaimTask = false;
        $claimUrl = null;
        $claimLabel = null;
        $courierTaskUrl = null;
        $courierTaskLabel = null;

        if ($user->role === 'courier') {
            $canAdvance = false;
            if ($openTask && $openTask->courier_id === null && $openTask->status === 'pending') {
                $canClaimTask = true;
                $claimUrl = route('panel.kurir.tugas.claim', $openTask);
                $claimLabel = "Ambil Orderan {$openTask->typeLabel()}";
            } elseif ($openTask && $openTask->courier_id === $user->id) {
                $courierTaskUrl = route('panel.kurir.tugas.show', $openTask);
                $courierTaskLabel = "Buka Tugas {$openTask->typeLabel()} Saya";
            } elseif ($openTask && $openTask->courier) {
                $infoNote = "Tugas {$openTask->typeLabel()} sedang ditangani kurir {$openTask->courier->name}.";
            } else {
                $infoNote = 'Pesanan ini tidak memiliki tugas kurir aktif saat ini.';
            }
        } elseif ($user->hasRole(['admin', 'super_admin']) && $openTask) {
            $courierTaskUrl = route('panel.kurir.tugas.show', $openTask);
            $courierTaskLabel = "Detail Tugas {$openTask->typeLabel()}";
        }

        return response()->json([
            'found' => true,
            'order' => [
                'id' => $order->id,
                'ticket_code' => $order->ticket_code,
                'outlet_name' => $order->outlet?->name ?? 'Outlet',
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'status' => $order->status,
                'status_label' => $order->statusLabel(),
                'next_status' => $nextStatus,
                'next_status_label' => $nextStatus ? (Order::KANBAN_STATUSES[$nextStatus] ?? $nextStatus) : null,
                'can_advance' => $canAdvance,
                'can_claim_task' => $canClaimTask,
                'claim_url' => $claimUrl,
                'claim_label' => $claimLabel,
                'info_note' => $infoNote,
                'payment_status' => $order->payment_status,
                'payment_label' => $order->paymentStatusLabel(),
                'total_amount' => $order->total_amount,
                'summary' => $order->primaryItemSummary(),
                'move_url' => $canAdvance ? route('panel.api.kanban.move', $order) : null,
                'label_url' => $isStaffPlus ? route('panel.label', $order) : null,
                'handover_url' => $isStaffPlus ? route('panel.handover') : null,
                'manage_order_url' => $user->hasRole(['admin', 'super_admin']) ? route('panel.orders', ['q' => $order->ticket_code]) : null,
                'courier_task_url' => $courierTaskUrl,
                'courier_task_label' => $courierTaskLabel,
            ],
        ]);
    }
}
