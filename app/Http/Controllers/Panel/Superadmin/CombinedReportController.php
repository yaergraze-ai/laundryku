<?php

namespace App\Http\Controllers\Panel\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\OutletExpense;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CombinedReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildData($request);

        return view('panel.superadmin.combined-reports', $data);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildData($request);
        $pdf = Pdf::loadView('pdf.laporan-gabungan', $data)->setPaper('a4', 'portrait');

        return $pdf->download("Laporan-Gabungan-{$data['from']}-sd-{$data['to']}.pdf");
    }

    public function exportCsv(Request $request)
    {
        $data = $this->buildData($request);
        $filename = "Laporan-Gabungan-{$data['from']}-sd-{$data['to']}.csv";

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Outlet', 'Total Pesanan', 'Selesai', 'Omzet Kotor', 'Terbayar']);
            foreach ($data['rows'] as $row) {
                fputcsv($out, [
                    $row['name'],
                    $row['total_orders'],
                    $row['completed_orders'],
                    $row['gross_revenue'],
                    $row['paid_revenue'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildData(Request $request): array
    {
        $from = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('sampai', now()->toDateString());

        $outlets = Outlet::orderBy('id')->get();
        $rows = $outlets->map(function (Outlet $outlet) use ($from, $to) {
            $orders = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->get();

            $paidRevenue = $orders->sum('paid_amount');
            $expenses = (int) OutletExpense::where('outlet_id', $outlet->id)
                ->whereDate('expense_date', '>=', $from)
                ->whereDate('expense_date', '<=', $to)
                ->sum('amount');

            return [
                'id' => $outlet->id,
                'name' => $outlet->name,
                'code' => $outlet->code,
                'total_orders' => $orders->count(),
                'completed_orders' => $orders->where('status', 'selesai')->count(),
                'gross_revenue' => $orders->sum('total_amount'),
                'paid_revenue' => $paidRevenue,
                'expenses' => $expenses,
                'net_profit' => $paidRevenue - $expenses,
            ];
        });

        $totals = [
            'total_orders' => $rows->sum('total_orders'),
            'completed_orders' => $rows->sum('completed_orders'),
            'gross_revenue' => $rows->sum('gross_revenue'),
            'paid_revenue' => $rows->sum('paid_revenue'),
            'expenses' => $rows->sum('expenses'),
            'net_profit' => $rows->sum('net_profit'),
        ];

        return compact('from', 'to', 'rows', 'totals');
    }
}
