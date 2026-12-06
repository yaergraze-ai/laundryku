<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierTask;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\Voucher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $data = $this->buildReportData($request);

        return view('panel.admin.reports', $data);
    }

    public function exportCsv(Request $request)
    {
        $data = $this->buildReportData($request);
        $filename = "Laporan-{$data['outlet']->code}-{$data['from']}-sd-{$data['to']}.csv";

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Tiket', 'Tanggal', 'Pelanggan', 'Status', 'Status Bayar', 'Diskon Total', 'Tagihan Total', 'Terbayar']);
            foreach ($data['orders'] as $order) {
                $totalDiscount = $order->member_discount_amount + $order->auto_promo_amount + $order->voucher_discount_amount + $order->points_discount_amount + $order->manual_discount_amount;
                fputcsv($out, [
                    $order->ticket_code,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->statusLabel(),
                    $order->paymentStatusLabel(),
                    $totalDiscount,
                    $order->total_amount,
                    $order->paid_amount,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);
        $pdf = Pdf::loadView('pdf.laporan-outlet', $data)->setPaper('a4', 'portrait');

        return $pdf->download("Laporan-{$data['outlet']->code}-{$data['from']}-sd-{$data['to']}.pdf");
    }

    private function buildReportData(Request $request): array
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $from = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('sampai', now()->toDateString());

        $orders = Order::with(['user.memberLevel', 'items'])
            ->where('outlet_id', $outletId)
            ->where('status', '!=', 'dibatalkan')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->latest('id')
            ->get();

        $orderCount = $orders->count();
        $grossRevenue = $orders->sum('total_amount');
        $paidRevenue = $orders->sum('paid_amount');
        $totalDiscount = $orders->sum(fn (Order $o) => $o->member_discount_amount + $o->auto_promo_amount + $o->voucher_discount_amount + $o->points_discount_amount + $o->manual_discount_amount);

        $totalExpenses = (int) OutletExpense::where('outlet_id', $outletId)
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount');
        $netProfit = $paidRevenue - $totalExpenses;

        $topServices = OrderItem::whereIn('order_id', $orders->pluck('id'))
            ->selectRaw('service_name, COUNT(*) as items_count, SUM(line_total) as revenue')
            ->groupBy('service_name')
            ->orderByDesc('revenue')
            ->get();

        $courierStats = CourierTask::with('courier')
            ->where('outlet_id', $outletId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->whereNotNull('courier_id')
            ->get()
            ->groupBy('courier_id')
            ->map(function ($group) {
                $done = $group->where('status', 'completed')->count();
                $failed = $group->where('status', 'failed')->count();
                $total = $done + $failed;

                return [
                    'name' => $group->first()->courier?->name ?? 'Kurir',
                    'completed' => $done,
                    'failed' => $failed,
                    'rate' => $total > 0 ? round(($done / $total) * 100) : 100,
                ];
            });

        $topCustomers = $orders->whereNotNull('user_id')
            ->groupBy('user_id')
            ->map(function ($group) {
                $u = $group->first()->user;

                return [
                    'name' => $u?->name ?? $group->first()->customer_name,
                    'level' => $u?->memberLevel?->name ?? 'Reguler',
                    'count' => $group->count(),
                    'spend' => $group->sum('total_amount'),
                ];
            })
            ->sortByDesc('spend')
            ->take(5);

        $vouchers = Voucher::all()->map(function (Voucher $v) use ($orders) {
            $used = $orders->where('voucher_id', $v->id);

            return [
                'code' => $v->code,
                'count' => $used->count(),
                'discount_total' => $used->sum('voucher_discount_amount'),
            ];
        });

        return compact(
            'outlet',
            'from',
            'to',
            'orders',
            'orderCount',
            'grossRevenue',
            'paidRevenue',
            'totalDiscount',
            'totalExpenses',
            'netProfit',
            'topServices',
            'courierStats',
            'topCustomers',
            'vouchers'
        );
    }
}
