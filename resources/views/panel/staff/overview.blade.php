@extends('layouts.panel')
@section('title', 'Ringkasan Shift Staf — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Ringkasan shift &amp; tiket staf</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            {{ $user->name }} · {{ $user->shift_label ?: 'Shift operasional outlet' }} · {{ $outlet->name }}
        </p>
    </div>
    <div class="flex-gap">
        <a href="{{ route('panel.walkin') }}" class="neu-btn neu-btn-primary neu-btn-sm">+ Terima cucian</a>
        <a href="{{ route('panel.chat') }}" class="neu-btn neu-btn-slate neu-btn-sm">Chat pelanggan</a>
        <button type="button" class="neu-btn neu-btn-ochre neu-btn-sm" data-open-modal="modal-report-admin">Laporkan ke Admin</button>
        <a href="{{ route('panel.profile') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Profil &amp; shift</a>
    </div>
</div>

<div class="neu-grid-4 mb-4">
    <a href="{{ route('panel.handover') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Perlu ditimbang</div>
            <div class="font-mono text-ochre mt-1" style="font-size:1.4rem;font-weight:700;">{{ $needWeighCount }} tiket</div>
            <div class="text-secondary" style="font-size:0.78rem;">Cucian masuk / ditimbang</div>
        </div>
        <span class="neu-kpi-cta">Input timbang</span>
    </a>
    <a href="{{ route('panel.kanban') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Antrean aktif outlet</div>
            <div class="font-mono mt-1" style="font-size:1.4rem;font-weight:700;">{{ $activeQueueCount }} tiket</div>
            <div class="text-secondary" style="font-size:0.78rem;">Kelola papan tahap cuci</div>
        </div>
        <span class="neu-kpi-cta">Buka kanban</span>
    </a>
    <a href="{{ route('panel.handover') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Bayar &amp; serah terima</div>
            <div class="font-mono text-terracotta mt-1" style="font-size:1.4rem;font-weight:700;">{{ $pendingVerifyCount }} / {{ $unpaidCount }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Transfer pending / belum lunas</div>
        </div>
        <span class="neu-kpi-cta">Buka loket bayar</span>
    </a>
    <a href="{{ route('panel.cash-recap') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Kas terverifikasi hari ini</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.35rem;font-weight:700;">Rp{{ number_format($todayCashTotal, 0, ',', '.') }}</div>
            <div class="text-secondary" style="font-size:0.78rem;">Tunai, transfer, dan COD</div>
        </div>
        <span class="neu-kpi-cta">Lihat rekap kas</span>
    </a>
</div>

<form method="GET" action="{{ route('panel.staff.overview') }}" class="neu-filter-bar mb-3">
    <input type="text" name="q" value="{{ $q }}" class="neu-input neu-search-field" placeholder="Cari tiket, nama pelanggan, atau WhatsApp...">
    <select name="status" class="neu-select" style="width:auto;">
        <option value="">Semua status</option>
        @foreach(\App\Models\Order::STATUS_LABELS as $k => $lbl)
            <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
        @endforeach
    </select>
    <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Cari tiket</button>
    @if($q !== '' || $status !== '')
        <a href="{{ route('panel.staff.overview') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Reset</a>
    @endif
</form>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Tiket &amp; Pelanggan</th>
                <th>Layanan &amp; Tahap</th>
                <th>Catatan Staf / Penanganan</th>
                <th>Aksi cepat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $ord)
                <tr>
                    <td>
                        <strong class="font-mono">{{ $ord->ticket_code }}</strong>
                        <div style="font-weight:600;">{{ $ord->customer_name }}</div>
                        <div class="text-muted font-mono" style="font-size:0.76rem;">{{ $ord->customer_phone }}</div>
                    </td>
                    <td>
                        <div>{{ $ord->primaryItemSummary() }}</div>
                        <div class="flex-gap mt-1">
                            <span class="neu-badge neu-badge-slate">{{ $ord->statusLabel() }}</span>
                            <span class="neu-badge {{ $ord->payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">{{ $ord->paymentStatusLabel() }}</span>
                        </div>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('panel.staff.orders.note', $ord) }}" class="flex-gap" style="margin:0;">
                            @csrf
                            <input type="text" name="weighing_note" value="{{ $ord->weighing_note }}" class="neu-input" style="min-width:190px;flex:1;" placeholder="Tulis catatan timbangan / penanganan...">
                            <button type="submit" class="neu-btn neu-btn-primary neu-btn-xs">Simpan</button>
                        </form>
                    </td>
                    <td>
                        <div class="flex-gap">
                            <a href="{{ route('panel.label', $ord) }}" class="neu-btn neu-btn-ghost neu-btn-xs">Label QR</a>
                            <a href="{{ route('panel.handover') }}" class="neu-btn neu-btn-ghost neu-btn-xs">Serah terima</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-muted" style="text-align:center;">Tidak ada pesanan ditemukan untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@include('partials.report-admin-modal')
@endsection
