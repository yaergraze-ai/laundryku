@extends('layouts.panel')
@section('title', 'Laporan Gabungan Seluruh Outlet — Superadmin LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Laporan gabungan seluruh outlet</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Perbandingan omzet dan jumlah pesanan antar outlet secara real-time.</p>
    </div>
    <form method="GET" action="{{ route('panel.superadmin.combined-reports') }}" class="flex-gap">
        <input type="date" name="dari" value="{{ $from }}" class="neu-input" style="width:auto;min-height:42px;">
        <span>s.d.</span>
        <input type="date" name="sampai" value="{{ $to }}" class="neu-input" style="width:auto;min-height:42px;">
        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Filter</button>
        <a href="{{ route('panel.superadmin.combined-reports.csv', ['dari' => $from, 'sampai' => $to]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Ekspor CSV</a>
        <a href="{{ route('panel.superadmin.combined-reports.pdf', ['dari' => $from, 'sampai' => $to]) }}" class="neu-btn neu-btn-primary neu-btn-sm">Unduh PDF gabungan</a>
    </form>
</div>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Outlet</th>
                <th style="text-align:right;">Total pesanan</th>
                <th style="text-align:right;">Selesai</th>
                <th style="text-align:right;">Omzet kotor</th>
                <th style="text-align:right;">Terbayar</th>
                <th style="text-align:right;">Pengeluaran</th>
                <th style="text-align:right;">Laba bersih</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr>
                    <td><strong>{{ $r['name'] }}</strong> <span class="text-muted font-mono">({{ $r['code'] }})</span></td>
                    <td class="font-mono" style="text-align:right;">{{ $r['total_orders'] }}</td>
                    <td class="font-mono" style="text-align:right;">{{ $r['completed_orders'] }}</td>
                    <td class="font-mono" style="text-align:right;"><strong>Rp{{ number_format($r['gross_revenue'], 0, ',', '.') }}</strong></td>
                    <td class="font-mono text-sage" style="text-align:right;"><strong>Rp{{ number_format($r['paid_revenue'], 0, ',', '.') }}</strong></td>
                    <td class="font-mono text-rust" style="text-align:right;">Rp{{ number_format($r['expenses'], 0, ',', '.') }}</td>
                    <td class="font-mono text-terracotta" style="text-align:right;"><strong>Rp{{ number_format($r['net_profit'], 0, ',', '.') }}</strong></td>
                    <td><a href="{{ route('panel.dashboard', ['outlet_id' => $r['id']]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Buka outlet</a></td>
                </tr>
            @endforeach
            <tr style="background:var(--bg-well);">
                <td><strong>Total Seluruh Outlet</strong></td>
                <td class="font-mono" style="text-align:right;"><strong>{{ $totals['total_orders'] }}</strong></td>
                <td class="font-mono" style="text-align:right;"><strong>{{ $totals['completed_orders'] }}</strong></td>
                <td class="font-mono" style="text-align:right;"><strong>Rp{{ number_format($totals['gross_revenue'], 0, ',', '.') }}</strong></td>
                <td class="font-mono text-sage" style="text-align:right;"><strong>Rp{{ number_format($totals['paid_revenue'], 0, ',', '.') }}</strong></td>
                <td class="font-mono text-rust" style="text-align:right;"><strong>Rp{{ number_format($totals['expenses'], 0, ',', '.') }}</strong></td>
                <td class="font-mono text-terracotta" style="text-align:right;"><strong>Rp{{ number_format($totals['net_profit'], 0, ',', '.') }}</strong></td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>
@endsection
