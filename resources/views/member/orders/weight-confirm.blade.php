@extends('layouts.member')
@section('title', 'Konfirmasi Selisih Berat ' . $order->ticket_code . ' — LaundryKu')

@section('content')
@php
    $item = $order->items->first();
    $estQty = (float) ($item?->estimated_qty ?? 0);
    $finalQty = (float) ($item?->final_qty ?? $estQty);
    $estPrice = (int) round($estQty * ($item?->unit_price ?? 0));
    $diffPct = $estQty > 0 ? (int) round((($finalQty - $estQty) / $estQty) * 100) : 0;
@endphp

<div class="mb-3">
    <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke rincian pesanan</a>
    <h1 class="mt-2" style="font-size:clamp(1.65rem, 3vw, 2rem);">Konfirmasi selisih berat timbangan</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Berat aktual di {{ $order->outlet?->name }} berbeda lebih dari 20% dari estimasi awal. Mohon konfirmasi sebelum pencucian dilanjutkan.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-card">
        <div class="flex-between mb-3">
            <div>
                <strong class="font-mono" style="font-size:1.15rem;">{{ $order->ticket_code }}</strong>
                <div class="text-muted" style="font-size:0.82rem;">{{ $item?->service_name }} · {{ $order->outlet?->name }}</div>
            </div>
            <span class="neu-badge neu-badge-ochre">
                {{ $order->needsWeightConfirmation() ? 'Menunggu konfirmasi' : $order->statusLabel() }}
            </span>
        </div>

        <div class="neu-grid-2 mb-3">
            <div class="neu-well-sm">
                <div class="text-muted" style="font-size:0.78rem;">Estimasi awal Anda</div>
                <strong class="font-mono" style="font-size:1.45rem;">{{ number_format($estQty, 1, ',', '.') }} {{ $item?->unit }}</strong>
                <div class="text-secondary" style="font-size:0.82rem;">Subtotal awal: Rp{{ number_format($estPrice, 0, ',', '.') }}</div>
            </div>
            <div class="neu-well-sm" style="border:1.5px solid var(--accent-ochre);">
                <div class="text-ochre" style="font-size:0.78rem;font-weight:700;">Hasil timbangan ({{ $diffPct >= 0 ? '+' : '' }}{{ $diffPct }}%)</div>
                <strong class="font-mono text-terracotta" style="font-size:1.45rem;">{{ number_format($finalQty, 1, ',', '.') }} {{ $item?->unit }}</strong>
                <div class="text-primary" style="font-size:0.82rem;font-weight:700;">Total akhir: Rp{{ number_format($order->total_amount, 0, ',', '.') }}</div>
            </div>
        </div>

        @if($order->weighing_note)
            <div class="neu-well-sm mb-3">
                <strong style="font-size:0.84rem;display:block;margin-bottom:3px;">Catatan timbangan staf outlet:</strong>
                <span class="text-secondary" style="font-size:0.88rem;">"{{ $order->weighing_note }}"</span>
            </div>
        @endif

        @if($order->needsWeightConfirmation())
            <form method="POST" action="{{ route('member.orders.approve-weight', $order) }}">
                @csrf
                <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">
                    Setujui berat {{ number_format($finalQty, 1, ',', '.') }} {{ $item?->unit }} &amp; lanjutkan cuci
                </button>
            </form>
        @else
            <div class="neu-alert neu-alert-success" style="margin-bottom:0;">Berat aktual sudah dikonfirmasi dan pesanan diproses.</div>
        @endif
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:8px;">Pembatalan mandiri</h2>
        <p class="text-secondary mb-3" style="font-size:0.88rem;">Jika Anda tidak setuju dan pencucian belum dimulai, poin, voucher, dan kuota slot jemput dikembalikan otomatis.</p>

        @if($order->canBeCancelledByMember())
            <form method="POST" action="{{ route('member.orders.cancel', $order) }}" data-confirm="Yakin membatalkan pesanan {{ $order->ticket_code }}?">
                @csrf
                <div class="neu-field">
                    <span class="neu-label">Pilih alasan pembatalan</span>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        @foreach([
                            'Berat aktual melebihi perkiraan',
                            'Ingin ubah jenis layanan',
                            'Jadwal pengantaran tidak sesuai',
                        ] as $idx => $reason)
                            <label class="neu-radio-card" style="padding:10px 14px;">
                                <span class="flex-gap">
                                    <input type="radio" name="reason" value="{{ $reason }}" {{ $idx === 0 ? 'checked' : '' }}>
                                    <span style="font-size:0.88rem;font-weight:600;">{{ $reason }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="neu-btn neu-btn-danger" style="width:100%;">Batalkan pesanan</button>
            </form>
        @else
            <p class="text-muted" style="margin:0;font-size:0.86rem;">Pesanan sudah melewati tahap pembatalan mandiri.</p>
        @endif
    </div>
</div>
@endsection
