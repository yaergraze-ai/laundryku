@extends('layouts.panel')
@section('title', 'Dashboard Operasional — LaundryKu')

@push('vite')
@vite(['resources/js/dashboard-table.jsx'])
@endpush

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Dashboard operasional</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Ringkasan harian, laba bersih, dan metrik 30 hari terakhir untuk {{ $outlet->name }}.</p>
    </div>
    <div class="flex-gap">
        <a href="{{ route('panel.scan') }}" class="neu-btn neu-btn-slate neu-btn-sm">Scan QR</a>
        <a href="{{ route('panel.expenses') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Laba &amp; stok</a>
        <a href="{{ route('panel.reports') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Buka laporan lengkap</a>
    </div>
</div>

@if($lowStockCount > 0)
    <div class="neu-alert neu-alert-warning flex-between mb-3">
        <span>Terdapat <strong>{{ $lowStockCount }} bahan cucian</strong> dengan stok menipis di {{ $outlet->name }}.</span>
        <a href="{{ route('panel.expenses') }}" class="neu-btn neu-btn-ochre neu-btn-xs">Kelola stok</a>
    </div>
@endif

@if(auth()->user()->role === 'super_admin')
    <div class="neu-card-compact flex-between mb-3">
        <div>
            <strong>Kontrol Pusat Multi-Outlet</strong>
            <div class="text-secondary" style="font-size:0.84rem;">Kelola cabang, akun admin, pengaturan integrasi, dan rekap omzet gabungan.</div>
        </div>
        <div class="flex-gap">
            <a href="{{ route('panel.superadmin.outlets') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kelola outlet</a>
            <a href="{{ route('panel.superadmin.settings') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Pengaturan global</a>
            <a href="{{ route('panel.superadmin.combined-reports') }}" class="neu-btn neu-btn-primary neu-btn-sm">Laporan gabungan</a>
        </div>
    </div>
@endif

<div class="neu-grid-5 mb-4">
    <a href="{{ route('panel.cash-recap') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Omzet hari ini</div>
            <div class="font-mono mt-1" style="font-size:1.45rem;font-weight:700;">Rp{{ number_format($todayRevenue, 0, ',', '.') }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">{{ $todayOrderCount }} pesanan hari ini</div>
        </div>
        <span class="neu-kpi-cta">Lihat rekap kas</span>
    </a>
    <a href="{{ route('panel.kanban') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Pesanan aktif</div>
            <div class="font-mono mt-1" style="font-size:1.55rem;font-weight:700;">{{ $activeOrdersCount }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Sedang diproses di antrean</div>
        </div>
        <span class="neu-kpi-cta">Buka antrean kanban</span>
    </a>
    <a href="{{ route('panel.orders', ['filter' => 'late_risk']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Berisiko terlambat</div>
            <div class="font-mono text-rust mt-1" style="font-size:1.55rem;font-weight:700;">{{ $lateRiskCount }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Mendekati / lewat estimasi</div>
        </div>
        <span class="neu-kpi-cta">Pantau pesanan</span>
    </a>
    <a href="{{ route('panel.orders', ['filter' => 'unassigned']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Belum ada kurir</div>
            <div class="font-mono text-ochre mt-1" style="font-size:1.55rem;font-weight:700;">{{ $unassignedCourierCount }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Tugas jemput/antar menunggu</div>
        </div>
        <span class="neu-kpi-cta">Tugaskan kurir</span>
    </a>
    <a href="{{ route('panel.handover') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Verifikasi bayar</div>
            <div class="font-mono text-terracotta mt-1" style="font-size:1.55rem;font-weight:700;">{{ $pendingPaymentCount }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Bukti transfer menunggu</div>
        </div>
        <span class="neu-kpi-cta">Verifikasi bukti</span>
    </a>
</div>

<div class="neu-grid-4 mb-4">
    <a href="{{ route('panel.complaints') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Komplain aktif</div>
            <div class="font-mono text-ochre mt-1" style="font-size:1.35rem;font-weight:700;">{{ $openComplaintsCount }} laporan</div>
            <div class="text-secondary" style="font-size:0.78rem;">Menunggu / investigasi outlet</div>
        </div>
        <span class="neu-kpi-cta">Tindak lanjuti</span>
    </a>
    <a href="{{ route('panel.reviews') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Ulasan pelanggan</div>
            <div class="font-mono mt-1" style="font-size:1.35rem;font-weight:700;">{{ number_format($avgRating, 1, ',', '.') }} ★</div>
            <div class="text-secondary" style="font-size:0.78rem;">{{ $unrepliedReviewsCount }} belum dibalas</div>
        </div>
        <span class="neu-kpi-cta">Balas ulasan</span>
    </a>
    <a href="{{ route('panel.walkin') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Loket outlet</div>
            <div class="mt-1" style="font-size:1.15rem;font-weight:700;">Terima cucian</div>
            <div class="text-secondary" style="font-size:0.78rem;">Input order walk-in &amp; label</div>
        </div>
        <span class="neu-kpi-cta">Input cucian baru</span>
    </a>
    <a href="{{ auth()->user()->role === 'super_admin' ? route('panel.superadmin.complaints') : route('panel.kurir.tugas') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            @if(auth()->user()->role === 'super_admin')
                <div class="text-muted" style="font-size:0.8rem;">Eskalasi pusat</div>
                <div class="font-mono text-rust mt-1" style="font-size:1.35rem;font-weight:700;">{{ $pendingEscalationsCount }} klaim</div>
                <div class="text-secondary" style="font-size:0.78rem;">Nominal &ge; Rp100.000 seluruh cabang</div>
            @else
                <div class="text-muted" style="font-size:0.8rem;">Operasional lapangan</div>
                <div class="mt-1" style="font-size:1.15rem;font-weight:700;">Tugas kurir</div>
                <div class="text-secondary" style="font-size:0.78rem;">Penjemputan &amp; pengantaran</div>
            @endif
        </div>
        <span class="neu-kpi-cta">{{ auth()->user()->role === 'super_admin' ? 'Tinjau eskalasi' : 'Lihat penugasan' }}</span>
    </a>
</div>

<div class="neu-grid-2 mb-4">
    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.25rem;margin:0;">Omzet 30 hari terakhir</h2>
            <a href="{{ route('panel.reports') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Laporan outlet</a>
        </div>
        <div style="height:260px;"><canvas id="revenue30Chart"></canvas></div>
    </div>
    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.25rem;margin:0;">Layanan terlaris (30 hari)</h2>
            <a href="{{ route('panel.services') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kelola layanan</a>
        </div>
        <div style="height:260px;"><canvas id="topServicesChart"></canvas></div>
    </div>
</div>

<div id="orders-tanstack-root" data-api-url="{{ route('panel.api.orders') }}" data-orders-url="{{ route('panel.orders') }}" data-title="Pesanan Terbaru"></div>

<script id="admin-dashboard-chart-data" type="application/json">{!! json_encode($chartPayload) !!}</script>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-charts.js') }}"></script>
@endpush
