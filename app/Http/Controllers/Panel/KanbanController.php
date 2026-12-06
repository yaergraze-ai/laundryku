<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Outlet;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KanbanController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $columns = Order::KANBAN_STATUSES;

        $orders = Order::with(['items', 'user'])
            ->where('outlet_id', $outletId)
            ->whereIn('status', array_keys($columns))
            ->latest('updated_at')
            ->get()
            ->groupBy('status');

        return view('panel.staff.kanban', compact('outlet', 'columns', 'orders'));
    }

    public function transition(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Order::KANBAN_STATUSES))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['status'] === 'selesai') {
            if ($order->return_method === 'delivery_courier') {
                $msg = 'Pesanan antar kurir diselesaikan oleh kurir saat penyerahan di alamat pelanggan.';

                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => $msg], 422)
                    : back()->withErrors(['kanban' => $msg]);
            }
            if ($order->payment_status !== 'paid') {
                $msg = 'Pesanan belum lunas. Gunakan menu Serah Terima & Bayar untuk pelunasan tunai.';

                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => $msg], 422)
                    : back()->withErrors(['kanban' => $msg]);
            }
        }

        $updated = $this->workflow->transitionStatus(
            $order,
            $validated['status'],
            $request->user(),
            $validated['note'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $updated->status,
                'label' => $updated->statusLabel(),
            ]);
        }

        return back()->with('success', "Tiket {$order->ticket_code} dipindahkan ke tahap {$updated->statusLabel()}.");
    }

    public function weigh(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'final_qty' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'weighing_note' => ['nullable', 'string', 'max:400'],
        ]);

        $updated = $this->workflow->updateWeightAndRecalculate(
            $order,
            (float) $validated['final_qty'],
            $request->user(),
            $validated['weighing_note'] ?? null
        );

        $msg = "Berat final {$order->ticket_code} disimpan. Total tagihan: Rp" . number_format($updated->total_amount, 0, ',', '.');
        if ($updated->weight_diff_alert) {
            $msg .= ' (Peringatan: selisih >20% telah dinotifikasikan ke member).';
        }

        return back()->with('success', $msg);
    }
}
