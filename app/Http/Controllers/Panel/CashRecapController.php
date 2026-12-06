<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Payment;
use Illuminate\Http\Request;

class CashRecapController extends Controller
{
    use ScopesPanelOutlet;

    public function index(Request $request)
    {
        $outletId = $this->resolveOutletId($request);
        $outlet = Outlet::findOrFail($outletId);
        $date = (string) $request->query('tanggal', now()->toDateString());
        $method = (string) $request->query('metode', 'all');
        if (! in_array($method, ['all', 'cash', 'transfer', 'cod'], true)) {
            $method = 'all';
        }

        $allDayPayments = Payment::with('order')
            ->where('outlet_id', $outletId)
            ->where('status', 'verified')
            ->whereDate('created_at', $date)
            ->orderByDesc('created_at')
            ->get();

        $totalCash = $allDayPayments->where('method', 'cash')->sum('amount');
        $totalTransfer = $allDayPayments->whereIn('method', ['bank_transfer', 'qris', 'va_bca', 'ewallet'])->sum('amount');
        $totalCod = $allDayPayments->where('method', 'cod')->sum('amount');

        $payments = match ($method) {
            'cash' => $allDayPayments->where('method', 'cash')->values(),
            'transfer' => $allDayPayments->whereIn('method', ['bank_transfer', 'qris', 'va_bca', 'ewallet'])->values(),
            'cod' => $allDayPayments->where('method', 'cod')->values(),
            default => $allDayPayments,
        };

        return view('panel.staff.cash-recap', compact('outlet', 'date', 'method', 'payments', 'totalCash', 'totalTransfer', 'totalCod'));
    }
}
