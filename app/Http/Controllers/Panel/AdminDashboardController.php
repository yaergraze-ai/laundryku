<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\CourierTask;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\Payment;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $today = now()->toDateString();

        $todayOrders = Order::where('outlet_id', $outletId)
            ->whereDate('created_at', $today)
            ->where('status', '!=', 'dibatalkan');

        $todayRevenue = (clone $todayOrders)->sum('total_amount');
        $todayOrderCount = (clone $todayOrders)->count();

        $activeOrdersCount = Order::where('outlet_id', $outletId)
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->count();

        $lateRiskCount = Order::where('outlet_id', $outletId)
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->where('estimated_finish_at', '<=', now()->addHours(4))
            ->count();

        $unassignedCourierCount = CourierTask::where('outlet_id', $outletId)
            ->whereIn('status', ['pending', 'failed'])
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan']))
            ->count();

        $pendingPaymentCount = Payment::where('outlet_id', $outletId)
            ->where('status', 'pending')
            ->count();

        $openComplaintsCount = Complaint::where('outlet_id', $outletId)
            ->whereIn('status', ['open', 'investigating'])
            ->count();

        $unrepliedReviewsCount = Review::where('outlet_id', $outletId)
            ->whereNull('admin_reply')
            ->count();

        $avgRating = round((float) (Review::where('outlet_id', $outletId)->avg('rating') ?? 0), 1);

        $pendingEscalationsCount = Complaint::where('escalation_status', 'pending')->count();

        $lowStockCount = InventoryItem::where('outlet_id', $outletId)
            ->whereColumn('stock_qty', '<=', 'min_stock_qty')
            ->count();

        $monthNetProfit = (int) Payment::where('outlet_id', $outletId)
            ->where('status', 'verified')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount')
            - (int) OutletExpense::where('outlet_id', $outletId)
                ->whereDate('expense_date', '>=', now()->startOfMonth()->toDateString())
                ->sum('amount');

        // 30-day revenue series
        $start = now()->subDays(29)->startOfDay();
        $dailyMap = Order::where('outlet_id', $outletId)
            ->where('created_at', '>=', $start)
            ->where('status', '!=', 'dibatalkan')
            ->get()
            ->groupBy(fn (Order $o) => $o->created_at->format('Y-m-d'))
            ->map(fn ($group) => $group->sum('total_amount'));

        $revenueLabels = [];
        $revenueValues = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = Carbon::now()->subDays($i);
            $revenueLabels[] = $d->format('d/m');
            $revenueValues[] = (int) ($dailyMap[$d->format('Y-m-d')] ?? 0);
        }

        // Top services (30 days)
        $topServices = OrderItem::whereHas('order', function ($q) use ($outletId, $start) {
            $q->where('outlet_id', $outletId)
                ->where('created_at', '>=', $start)
                ->where('status', '!=', 'dibatalkan');
        })
            ->selectRaw('service_name, COUNT(*) as qty')
            ->groupBy('service_name')
            ->orderByDesc('qty')
            ->take(5)
            ->get();

        $chartPayload = [
            'revenueLabels' => $revenueLabels,
            'revenueValues' => $revenueValues,
            'serviceLabels' => $topServices->pluck('service_name')->values()->all(),
            'serviceCounts' => $topServices->pluck('qty')->map(fn ($v) => (int) $v)->values()->all(),
        ];

        $recentOrders = Order::with('items')
            ->where('outlet_id', $outletId)
            ->latest('id')
            ->take(5)
            ->get();

        return view('panel.admin.dashboard', compact(
            'outlet',
            'todayRevenue',
            'todayOrderCount',
            'activeOrdersCount',
            'lateRiskCount',
            'unassignedCourierCount',
            'pendingPaymentCount',
            'openComplaintsCount',
            'unrepliedReviewsCount',
            'avgRating',
            'pendingEscalationsCount',
            'lowStockCount',
            'monthNetProfit',
            'chartPayload',
            'recentOrders'
        ));
    }
}
