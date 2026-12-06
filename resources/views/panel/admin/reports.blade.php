@extends('layouts.panel')
@section('title', 'Laporan Outlet — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Laporan outlet</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Omzet, layanan terlaris, kinerja kurir, pelanggan, dan efektivitas voucher.</p>
    </div>
    <form method="GET" action="{{ route('panel.reports') }}" class="flex-gap">
        <input type="date" name="dari" value="{{ $from }}" class="neu-input" style="width:auto;min-height:42px;">
        <span>s.d.</span>
        <input type="date" name="sampai" value="{{ $to }}" class="neu-input" style="width:auto;min-height:42px;">
        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Filter</button>
        <a href="{{ route('panel.reports.csv', ['dari' => $from, 'sampai' => $to]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Ekspor CSV</a>
        <a href="{{ route('panel.reports.pdf', ['dari' => $from, 'sampai' => $to]) }}" class="neu-btn neu-btn-primary neu-btn-sm">Ekspor PDF</a>
    </form>
</div>

<div class="neu-grid-4 mb-4">
    <a href="{{ route('panel.orders') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Jumlah pesanan</div>
            <div class="font-mono mt-1" style="font-size:1.75rem;font-weight:700;">{{ $orderCount }}</div>
        </div>
        <span class="neu-kpi-cta">Lihat pesanan</span>
    </a>
    <a href="{{ route('panel.orders') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Omzet kotor</div>
            <div class="font-mono mt-1" style="font-size:1.65rem;font-weight:700;">Rp{{ number_format($grossRevenue, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">Rincian transaksi</span>
    </a>
    <a href="{{ route('panel.cash-recap') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Pendapatan masuk</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.65rem;font-weight:700;">Rp{{ number_format($paidRevenue, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">Buka rekap kas</span>
    </a>
    <a href="{{ route('panel.vouchers') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Total diskon</div>
            <div class="font-mono mt-1" style="font-size:1.65rem;font-weight:700;">Rp{{ number_format($totalDiscount, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">Kelola voucher</span>
    </a>
</div>

<div class="neu-grid-2 mb-4">
    <a href="{{ route('panel.expenses') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Pengeluaran operasional (periode)</div>
            <div class="font-mono text-rust mt-1" style="font-size:1.45rem;font-weight:700;">Rp{{ number_format($totalExpenses, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">Catat pengeluaran &amp; stok</span>
    </a>
    <a href="{{ route('panel.expenses') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.82rem;">Laba bersih outlet (pendapatan - pengeluaran)</div>
            <div class="font-mono {{ $netProfit >= 0 ? 'text-sage' : 'text-rust' }} mt-1" style="font-size:1.45rem;font-weight:700;">
                Rp{{ number_format($netProfit, 0, ',', '.') }}
            </div>
        </div>
        <span class="neu-kpi-cta">Lihat rincian biaya</span>
    </a>
</div>

<div class="neu-grid-2">
    <div class="neu-card">
        <h2 style="font-size:1.25rem;margin-bottom:12px;">Layanan terlaris</h2>
        @forelse($topServices as $ts)
            <div class="neu-well-sm flex-between mb-2">
                <span>{{ $ts->service_name }} ({{ $ts->items_count }} item)</span>
                <strong class="font-mono">Rp{{ number_format($ts->revenue, 0, ',', '.') }}</strong>
            </div>
        @empty
            <p class="text-muted">Belum ada data.</p>
        @endforelse
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.25rem;margin-bottom:12px;">Kinerja kurir</h2>
        @forelse($courierStats as $cs)
            <div class="neu-well-sm flex-between mb-2">
                <span>{{ $cs['name'] }} ({{ $cs['completed'] }} selesai, {{ $cs['failed'] }} gagal)</span>
                <strong class="text-sage font-mono">{{ $cs['rate'] }}% tepat waktu</strong>
            </div>
        @empty
            <p class="text-muted">Belum ada tugas kurir.</p>
        @endforelse
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.25rem;margin-bottom:12px;">Pelanggan teratas</h2>
        @forelse($topCustomers as $tc)
            <div class="neu-well-sm flex-between mb-2">
                <span>{{ $tc['name'] }} ({{ $tc['level'] }} · {{ $tc['count'] }}x)</span>
                <strong class="font-mono">Rp{{ number_format($tc['spend'], 0, ',', '.') }}</strong>
            </div>
        @empty
            <p class="text-muted">Belum ada data member.</p>
        @endforelse
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.25rem;margin-bottom:12px;">Efektivitas voucher</h2>
        @foreach($vouchers as $vc)
            <div class="neu-well-sm flex-between mb-2">
                <strong class="font-mono">{{ $vc['code'] }}</strong>
                <span class="font-mono">{{ $vc['count'] }}x dipakai · Rp{{ number_format($vc['discount_total'], 0, ',', '.') }}</span>
            </div>
        @endforeach
    </div>
</div>
@endsection
