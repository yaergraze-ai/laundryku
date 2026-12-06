<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');
        $query = $user->orders()->with(['outlet', 'items'])->latest('id');

        if ($filter === 'active') {
            $query->whereNotIn('status', ['selesai', 'dibatalkan']);
        } elseif ($filter === 'done') {
            $query->whereIn('status', ['selesai', 'dibatalkan']);
        }

        $orders = $query->paginate(10)->withQueryString();
        $complaintsCount = $user->complaints()->count();
        $reviewsCount = $user->reviews()->count();

        return view('member.orders.index', compact('orders', 'filter', 'complaintsCount', 'reviewsCount'));
    }

    public function weightConfirm(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $order->load(['outlet', 'items', 'addons']);

        return view('member.orders.weight-confirm', compact('order'));
    }

    public function approveWeight(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $this->workflow->approveWeightDifference($order, $request->user());

        return redirect()->route('member.orders.show', $order)
            ->with('success', "Berat timbangan {$order->ticket_code} disetujui dan proses pencucian dilanjutkan.");
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);

        $order->load(['outlet', 'items', 'addons', 'statusHistories', 'payments', 'review', 'complaints', 'courierTasks.courier']);

        return view('member.orders.show', compact('order'));
    }

    public function reorder(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $firstItem = $order->items()->first();

        return redirect()->route('member.wizard', [
            'outlet_id' => $order->outlet_id,
            'service_id' => $firstItem?->service_id,
        ])->with('info', "Data layanan dari tiket {$order->ticket_code} dimuat untuk pesanan ulang.");
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->workflow->cancelOrder(
                $order,
                $request->user(),
                ! empty($validated['reason']) ? trim($validated['reason']) : 'Dibatalkan oleh member sebelum penjemputan kurir.'
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()->route('member.orders.show', $order)
            ->with('success', 'Pesanan dibatalkan. Poin, voucher, dan kuota slot telah dikembalikan.');
    }

    public function downloadPdf(Request $request, Order $order)
    {
        $this->authorizeOrder($request, $order);
        $order->load(['outlet', 'items', 'addons', 'payments']);

        $pdf = Pdf::loadView('pdf.struk', compact('order'))
            ->setPaper('a5', 'portrait');

        return $pdf->download("Struk-{$order->ticket_code}.pdf");
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }
    }
}
