@extends('layouts.panel')
@section('title', 'Setoran COD Kurir — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Setoran COD &amp; riwayat tugas kurir</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">Rekap uang tunai COD yang diterima kurir di {{ $outlet->name }} untuk disetorkan ke kasir outlet.</p>
    </div>
    <form method="GET" action="{{ route('panel.kurir.cod') }}" class="flex-gap" style="margin:0;">
        <input type="date" name="tanggal" value="{{ $date }}" class="neu-input" style="width:auto;">
        <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Filter tanggal</button>
        <a href="{{ route('panel.kurir.tugas') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Daftar tugas</a>
    </form>
</div>

<div class="neu-grid-3 mb-4">
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Setoran COD ({{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }})</div>
        <div class="font-mono text-terracotta mt-1" style="font-size:1.45rem;font-weight:700;">Rp{{ number_format($todayCodTotal, 0, ',', '.') }}</div>
        <div class="text-secondary" style="font-size:0.78rem;">{{ $completedTasks->count() }} tugas selesai pada tanggal ini</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Akumulasi COD bulan ini</div>
        <div class="font-mono text-sage mt-1" style="font-size:1.45rem;font-weight:700;">Rp{{ number_format($monthCodTotal, 0, ',', '.') }}</div>
        <div class="text-secondary" style="font-size:0.78rem;">Tercatat ke sistem kasir outlet</div>
    </div>
    <div class="neu-card-compact">
        <div class="text-muted" style="font-size:0.8rem;">Keberhasilan pengantaran (30 hari)</div>
        <div class="font-mono mt-1" style="font-size:1.45rem;font-weight:700;">{{ $onTimeRate }}%</div>
        <div class="text-secondary" style="font-size:0.78rem;">{{ $user->vehicle_type ?: 'Kendaraan belum diatur' }} {{ $user->vehicle_plate ? '· ' . $user->vehicle_plate : '' }}</div>
    </div>
</div>

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Waktu selesai</th>
                <th>Tiket</th>
                <th>Pelanggan &amp; Penerima</th>
                <th>Jenis tugas</th>
                <th>Setoran COD</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($completedTasks as $t)
                <tr>
                    <td class="font-mono">{{ $t->completed_at?->format('d/m H.i') }} WIB</td>
                    <td><strong class="font-mono">{{ $t->order?->ticket_code }}</strong></td>
                    <td>
                        <strong>{{ $t->order?->customer_name }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">Penerima: {{ $t->receiver_name ?? '-' }}</div>
                    </td>
                    <td>{{ $t->typeLabel() }}</td>
                    <td class="font-mono {{ $t->cod_collected_amount > 0 ? 'text-sage' : 'text-muted' }}" style="font-weight:700;">
                        Rp{{ number_format($t->cod_collected_amount, 0, ',', '.') }}
                    </td>
                    <td>
                        <a href="{{ route('panel.kurir.tugas.show', $t) }}" class="neu-btn neu-btn-ghost neu-btn-xs">Detail &amp; bukti</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-muted" style="text-align:center;">Belum ada tugas selesai pada tanggal ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
