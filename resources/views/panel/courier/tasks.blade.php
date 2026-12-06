@extends('layouts.panel')
@section('title', 'Tugas & Rute Kurir — LaundryKu')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('vite')
@vite(['resources/js/courier-route-panel.jsx'])
@endpush

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Tugas &amp; rute kurir</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            {{ $outlet->name }} · {{ $courierUser->vehicle_type ?: 'Kendaraan belum diatur' }} {{ $courierUser->vehicle_plate ? '(' . $courierUser->vehicle_plate . ')' : '' }}
        </p>
    </div>
    <div class="flex-gap">
        <form method="POST" action="{{ route('panel.kurir.availability') }}" style="margin:0;">
            @csrf
            <button type="submit" class="neu-btn neu-btn-sm {{ $courierUser->courier_available ? 'neu-btn-sage' : 'neu-btn-ochre' }}">
                Status: {{ $courierUser->courier_available ? 'Siap Tugas' : 'Istirahat' }}
            </button>
        </form>
        <button type="button" class="neu-btn neu-btn-ochre neu-btn-sm" data-open-modal="modal-report-admin">Laporkan ke Admin</button>
        <a href="{{ route('panel.profile') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Profil &amp; kendaraan</a>
    </div>
</div>

<div class="neu-grid-4 mb-4">
    <a href="{{ route('panel.kurir.tugas', ['tab' => 'pool']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Orderan tersedia (Bursa)</div>
            <div class="font-mono text-ochre mt-1" style="font-size:1.4rem;font-weight:700;">{{ $poolCount }} order</div>
            <div class="text-secondary" style="font-size:0.78rem;">Siap diambil kurir outlet</div>
        </div>
        <span class="neu-kpi-cta">Buka bursa</span>
    </a>
    <a href="{{ route('panel.kurir.tugas', ['tab' => 'active']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Tugas saya aktif</div>
            <div class="font-mono text-terracotta mt-1" style="font-size:1.4rem;font-weight:700;">{{ $activeCount }} tugas</div>
            <div class="text-secondary" style="font-size:0.78rem;">Penjemputan &amp; pengantaran</div>
        </div>
        <span class="neu-kpi-cta">Lihat tugas saya</span>
    </a>
    <a href="{{ route('panel.kurir.tugas', ['tab' => 'history']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Selesai hari ini</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.4rem;font-weight:700;">{{ $todayDoneCount }} tugas</div>
            <div class="text-secondary" style="font-size:0.78rem;">Terkonfirmasi serah terima</div>
        </div>
        <span class="neu-kpi-cta">Buka riwayat</span>
    </a>
    <a href="{{ route('panel.kurir.cod') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Setoran COD hari ini</div>
            <div class="font-mono mt-1" style="font-size:1.35rem;font-weight:700;">Rp{{ number_format($todayCodTotal, 0, ',', '.') }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Kendala ({{ $failedCount }}) · rekap kasir</div>
        </div>
        <span class="neu-kpi-cta">Rekap setoran</span>
    </a>
</div>

<div
    id="courier-route-root"
    data-api-url="{{ route('panel.api.kurir.tugas') }}"
    data-initial-tab="{{ $tab }}"
></div>
@include('partials.report-admin-modal')
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
