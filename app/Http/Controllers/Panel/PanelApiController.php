<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelApiController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {
    }

    public function orders(Request $request): JsonResponse
    {
        $outletId = $this->resolveOutletId($request);

        $orders = Order::with(['items', 'courierTasks.courier'])
            ->where('outlet_id', $outletId)
            ->latest('id')
            ->take(200)
            ->get()
            ->map(function (Order $o) {
                $courier = $o->courierTasks->last()?->courier?->name;

                return [
                    'id' => $o->id,
                    'ticket_code' => $o->ticket_code,
                    'customer_name' => $o->customer_name,
                    'customer_phone' => $o->customer_phone,
                    'service_summary' => $o->primaryItemSummary(),
                    'status' => $o->status,
                    'status_label' => $o->statusLabel(),
                    'payment_status' => $o->payment_status,
                    'payment_label' => $o->paymentStatusLabel(),
                    'payment_method' => $o->paymentMethodLabel(),
                    'total_amount' => $o->total_amount,
                    'courier_name' => $courier ?? 'Belum ditugaskan',
                    'created_at' => $o->created_at->format('d M Y H.i'),
                    'created_ts' => $o->created_at->timestamp,
                    'label_url' => route('panel.label', $o),
                    'manage_url' => route('panel.orders', ['q' => $o->ticket_code]),
                    'can_cancel' => ! in_array($o->status, ['selesai', 'dibatalkan'], true),
                    'cancel_url' => route('panel.orders.cancel', $o),
                ];
            });

        return response()->json([
            'outlet_id' => $outletId,
            'orders' => $orders,
        ]);
    }

    public function kanban(Request $request): JsonResponse
    {
        $outletId = $this->resolveOutletId($request);
        $columns = Order::KANBAN_STATUSES;

        $orders = Order::with(['items', 'courierTasks.courier'])
            ->where('outlet_id', $outletId)
            ->whereIn('status', array_keys($columns))
            ->latest('updated_at')
            ->get()
            ->map(function (Order $o) {
                $firstItem = $o->items->first();
                $deliveryTask = $o->courierTasks
                    ->where('task_type', 'delivery')
                    ->where('status', '!=', 'failed')
                    ->last();

                return [
                    'id' => $o->id,
                    'ticket_code' => $o->ticket_code,
                    'customer_name' => $o->customer_name,
                    'customer_phone' => $o->customer_phone,
                    'status' => $o->status,
                    'return_method' => $o->return_method,
                    'needs_weight_confirmation' => $o->needsWeightConfirmation(),
                    'delivery_courier_name' => $deliveryTask?->courier?->name,
                    'payment_status' => $o->payment_status,
                    'payment_label' => $o->payment_status === 'paid' ? 'Lunas' : 'Belum',
                    'summary' => $o->primaryItemSummary(),
                    'qty' => (float) ($firstItem?->final_qty ?? $firstItem?->estimated_qty ?? 3),
                    'total_amount' => $o->total_amount,
                    'label_url' => route('panel.label', $o),
                    'weigh_url' => route('panel.kanban.weigh', $o),
                    'handover_url' => route('panel.handover'),
                ];
            });

        return response()->json([
            'outlet_id' => $outletId,
            'columns' => collect($columns)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'orders' => $orders,
        ]);
    }

    public function moveKanban(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Order::KANBAN_STATUSES))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['status'] === 'selesai') {
            if ($order->return_method === 'delivery_courier') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Pesanan antar kurir diselesaikan oleh kurir saat penyerahan di alamat pelanggan.',
                ], 422);
            }
            if ($order->payment_status !== 'paid') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Pesanan belum lunas. Gunakan menu Serah Terima & Bayar untuk pelunasan tunai.',
                ], 422);
            }
        }

        $updated = $this->workflow->transitionStatus(
            $order,
            $validated['status'],
            $request->user(),
            $validated['note'] ?? null
        );

        return response()->json([
            'ok' => true,
            'id' => $updated->id,
            'ticket_code' => $updated->ticket_code,
            'status' => $updated->status,
            'status_label' => $updated->statusLabel(),
        ]);
    }
}
