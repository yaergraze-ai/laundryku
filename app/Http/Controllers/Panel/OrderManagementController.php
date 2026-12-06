<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierTask;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Outlet;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\OrderWorkflowService;
use Illuminate\Http\Request;

class OrderManagementController extends Controller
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
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $filter = (string) $request->query('filter', '');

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

        if ($filter === 'today') {
            $query->whereDate('created_at', today())->where('status', '!=', 'dibatalkan');
        } elseif ($filter === 'active') {
            $query->whereNotIn('status', ['selesai', 'dibatalkan']);
        } elseif ($filter === 'late_risk') {
            $query->whereNotIn('status', ['selesai', 'dibatalkan'])
                ->where('estimated_finish_at', '<=', now()->addHours(4));
        } elseif ($filter === 'unassigned') {
            $query->whereNotIn('status', ['selesai', 'dibatalkan'])
                ->whereHas('courierTasks', fn ($t) => $t->whereIn('status', ['pending', 'failed']));
        } elseif ($filter === 'unpaid') {
            $query->where('payment_status', '!=', 'paid')->where('status', '!=', 'dibatalkan');
        }

        $orders = $query->paginate(15)->withQueryString();
        $couriers = User::where('role', User::ROLE_COURIER)
            ->where('outlet_id', $outletId)
            ->where('is_active', true)
            ->withCount(['courierTasks as active_tasks_count' => function ($q) {
                $q->whereIn('status', ['assigned', 'on_the_way']);
            }])
            ->orderBy('active_tasks_count')
            ->get()
            ->map(function (User $c, int $idx) {
                $c->eta_minutes = 10 + ($c->active_tasks_count * 7);
                $c->is_recommended = $idx === 0;

                return $c;
            });

        $pendingAssignmentTasks = CourierTask::with(['order', 'courier'])
            ->where('outlet_id', $outletId)
            ->whereIn('status', ['pending', 'failed'])
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan']))
            ->latest('id')
            ->get();

        $availableSlots = TimeSlot::where('outlet_id', $outletId)
            ->where('is_open', true)
            ->whereDate('slot_date', '>=', today())
            ->orderBy('slot_date')
            ->orderBy('time_range')
            ->take(14)
            ->get();

        return view('panel.admin.orders', compact(
            'outlet',
            'orders',
            'couriers',
            'q',
            'status',
            'filter',
            'pendingAssignmentTasks',
            'availableSlots'
        ));
    }

    public function rescheduleTask(Request $request, CourierTask $task)
    {
        $this->authorizeOrderOutlet($request, $task->outlet_id);

        $validated = $request->validate([
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'courier_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $slot = TimeSlot::where('outlet_id', $task->outlet_id)->findOrFail($validated['time_slot_id']);
        $courier = ! empty($validated['courier_id'])
            ? User::where('role', User::ROLE_COURIER)->where('outlet_id', $task->outlet_id)->findOrFail($validated['courier_id'])
            : ($task->courier ?: $this->workflow->findLeastLoadedCourier($task->outlet_id));

        $task->update([
            'courier_id' => $courier?->id,
            'scheduled_date' => $slot->slot_date->toDateString(),
            'time_range' => $slot->time_range,
            'status' => $courier ? 'assigned' : 'pending',
            'failure_reason' => null,
        ]);

        OrderStatusHistory::create([
            'order_id' => $task->order_id,
            'status' => $task->order->status,
            'title' => 'Jadwal ulang kurir',
            'note' => "Slot diubah ke {$slot->slot_date->format('d M Y')} ({$slot->time_range})" . ($courier ? " bersama {$courier->name}" : ''),
            'changed_by_user_id' => $request->user()->id,
            'changed_by_name' => $request->user()->name,
        ]);

        $this->auditLog->record('courier_task_rescheduled', 'CourierTask', $task->id, newValues: [
            'slot' => $slot->time_range,
            'courier' => $courier?->name,
        ], actor: $request->user(), outletId: $task->outlet_id, request: $request);

        $task->loadMissing('order.user');
        if ($courier) {
            $this->notifier->notify(
                user: $courier,
                category: 'pesanan',
                title: "Jadwal ulang tugas {$task->order->ticket_code}",
                message: "Anda ditugaskan untuk {$task->typeLabel()} pada {$slot->slot_date->format('d/m')} ({$slot->time_range}).",
                linkUrl: route('panel.kurir.tugas.show', $task)
            );
        }
        if ($task->order?->user) {
            $this->notifier->notify(
                user: $task->order->user,
                category: 'pesanan',
                title: "Jadwal kurir {$task->order->ticket_code} diperbarui",
                message: "Jadwal {$task->typeLabel()} baru: {$slot->slot_date->format('d/m/Y')} ({$slot->time_range})" . ($courier ? " bersama {$courier->name}" : '') . '.',
                linkUrl: route('member.orders.show', $task->order)
            );
        }

        return back()->with('success', "Tugas kurir untuk {$task->order->ticket_code} berhasil dijadwalkan ulang.");
    }

    public function assignCourier(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'task_type' => ['required', 'in:pickup,delivery'],
            'courier_id' => ['nullable', 'integer', 'exists:users,id'],
            'mode' => ['nullable', 'in:manual,auto'],
        ]);

        $courier = null;
        if (($validated['mode'] ?? 'manual') === 'auto' || empty($validated['courier_id'])) {
            $courier = $this->workflow->findLeastLoadedCourier($order->outlet_id);
        } else {
            $courier = User::where('role', User::ROLE_COURIER)
                ->where('outlet_id', $order->outlet_id)
                ->findOrFail($validated['courier_id']);
        }

        if (! $courier) {
            return back()->withErrors(['courier' => 'Tidak ada kurir aktif di outlet ini.']);
        }

        $task = CourierTask::where('order_id', $order->id)
            ->where('task_type', $validated['task_type'])
            ->latest('id')
            ->first();

        if ($task) {
            $task->update([
                'courier_id' => $courier->id,
                'status' => 'assigned',
                'failure_reason' => null,
            ]);
        } else {
            $task = CourierTask::create([
                'order_id' => $order->id,
                'outlet_id' => $order->outlet_id,
                'courier_id' => $courier->id,
                'task_type' => $validated['task_type'],
                'scheduled_date' => now()->toDateString(),
                'time_range' => '13.00 - 15.00',
                'status' => 'assigned',
            ]);
        }

        $this->notifier->notify(
            user: $courier,
            category: 'pesanan',
            title: "Tugas {$task->typeLabel()} baru: {$order->ticket_code}",
            message: "Anda ditugaskan admin untuk {$task->typeLabel()} pesanan {$order->customer_name}.",
            linkUrl: route('panel.kurir.tugas.show', $task)
        );
        if ($order->user) {
            $this->notifier->notify(
                user: $order->user,
                category: 'pesanan',
                title: "Kurir {$courier->name} ditugaskan ke {$order->ticket_code}",
                message: "Kurir kami ({$courier->name}" . ($courier->vehicle_plate ? " · {$courier->vehicle_plate}" : '') . ") menangani {$task->typeLabel()} pesanan Anda.",
                linkUrl: route('member.orders.show', $order)
            );
        }

        $this->auditLog->record('courier_assigned', 'Order', $order->id, newValues: ['courier' => $courier->name, 'task_type' => $validated['task_type']], actor: $request->user(), outletId: $order->outlet_id, request: $request);

        return back()->with('success', "Kurir {$courier->name} ditugaskan untuk {$order->ticket_code}.");
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->workflow->cancelOrder(
            $order,
            $request->user(),
            ! empty($validated['reason']) ? trim($validated['reason']) : 'Dibatalkan oleh admin outlet.'
        );

        return back()->with('success', "Pesanan {$order->ticket_code} dibatalkan dan poin/voucher dikembalikan.");
    }
}
