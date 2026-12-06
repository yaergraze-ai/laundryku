@extends('layouts.panel')
@section('title', 'Rekap Kas Harian — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:2rem;">Rekap kas harian</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Ringkasan uang masuk tunai, transfer terverifikasi, dan setoran COD kurir.</p>
    </div>
    <form method="GET" action="{{ route('panel.cash-recap') }}" class="flex-gap">
        <input type="hidden" name="metode" value="{{ $method }}">
        <input type="date" name="tanggal" value="{{ $date }}" class="neu-input" style="width:auto;min-height:42px;">
        <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Filter</button>
    </form>
</div>

<div class="neu-grid-3 mb-3">
    <a href="{{ route('panel.cash-recap', ['tanggal' => $date, 'metode' => 'cash']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Tunai outlet</div>
            <div class="font-mono mt-1" style="font-size:1.38rem;font-weight:700;">Rp{{ number_format($totalCash, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">{{ $method === 'cash' ? 'Filter aktif' : 'Filter tunai' }}</span>
    </a>
    <a href="{{ route('panel.cash-recap', ['tanggal' => $date, 'metode' => 'transfer']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Transfer &amp; QRIS terverifikasi</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.38rem;font-weight:700;">Rp{{ number_format($totalTransfer, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">{{ $method === 'transfer' ? 'Filter aktif' : 'Filter transfer' }}</span>
    </a>
    <a href="{{ route('panel.cash-recap', ['tanggal' => $date, 'metode' => 'cod']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">COD kurir</div>
            <div class="font-mono mt-1" style="font-size:1.38rem;font-weight:700;">Rp{{ number_format($totalCod, 0, ',', '.') }}</div>
        </div>
        <span class="neu-kpi-cta">{{ $method === 'cod' ? 'Filter aktif' : 'Filter COD' }}</span>
    </a>
</div>

@if($method !== 'all')
    <div class="neu-alert neu-alert-info flex-between mb-3">
        <span>Menampilkan transaksi metode: <strong>{{ strtoupper($method) }}</strong> ({{ $payments->count() }} transaksi).</span>
        <a href="{{ route('panel.cash-recap', ['tanggal' => $date]) }}" class="neu-btn neu-btn-ghost neu-btn-xs">Tampilkan semua</a>
    </div>
@endif

<div class="neu-table-wrap">
    <table class="neu-table">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Tiket</th>
                <th>Metode</th>
                <th style="text-align:right;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $p)
                <tr>
                    <td class="font-mono">{{ $p->created_at->format('H.i') }} WIB</td>
                    <td>
                        @if($p->order)
                            <a href="{{ route('panel.label', $p->order) }}" class="neu-btn neu-btn-ghost neu-btn-sm font-mono">{{ $p->order->ticket_code }}</a>
                        @else
                            <strong class="font-mono">-</strong>
                        @endif
                    </td>
                    <td>{{ strtoupper(str_replace('_', ' ', $p->method)) }}</td>
                    <td class="font-mono" style="text-align:right;font-weight:700;">Rp{{ number_format($p->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-muted" style="text-align:center;">Tidak ada transaksi kas pada tanggal ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
