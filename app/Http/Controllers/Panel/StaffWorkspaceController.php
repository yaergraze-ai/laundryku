<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Outlet;
use App\Models\Payment;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class StaffWorkspaceController extends Controller
{
    use ScopesPanelOutlet;

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {
    }

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $user = $request->user();

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $needWeighCount = Order::where('outlet_id', $outletId)
            ->whereIn('status', ['baru_masuk', 'ditimbang'])
            ->count();

        $activeQueueCount = Order::where('outlet_id', $outletId)
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->count();

        $pendingVerifyCount = Payment::where('outlet_id', $outletId)
            ->where('status', 'pending')
            ->count();

        $unpaidCount = Order::where('outlet_id', $outletId)
            ->where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'dibatalkan')
            ->count();

        $todayCashTotal = (int) Payment::where('outlet_id', $outletId)
            ->where('status', 'verified')
            ->whereDate('created_at', today())
            ->sum('amount');

        $query = Order::with(['items', 'courierTasks.courier'])
            ->where('outlet_id', $outletId)
            ->latest('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('ticket_code', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && array_key_exists($status, Order::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('panel.staff.overview', compact(
            'outlet',
            'user',
            'q',
            'status',
            'needWeighCount',
            'activeQueueCount',
            'pendingVerifyCount',
            'unpaidCount',
            'todayCashTotal',
            'orders'
        ));
    }

    public function updateNote(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'weighing_note' => ['nullable', 'string', 'max:400'],
        ]);

        $note = ! empty($validated['weighing_note']) ? trim($validated['weighing_note']) : null;
        $order->update(['weighing_note' => $note]);

        if ($note) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $order->status,
                'title' => 'Catatan operasional staf',
                'note' => $note,
                'changed_by_user_id' => $request->user()->id,
                'changed_by_name' => $request->user()->name,
            ]);
        }

        $this->auditLog->record(
            'staff_order_note_updated',
            'Order',
            $order->id,
            newValues: ['weighing_note' => $note],
            actor: $request->user(),
            outletId: $order->outlet_id,
            request: $request
        );

        return back()->with('success', "Catatan internal untuk tiket {$order->ticket_code} berhasil diperbarui.");
    }
}
