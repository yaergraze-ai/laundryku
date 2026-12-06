@extends('layouts.panel')
@section('title', 'Label QR 58mm ' . $order->ticket_code . ' — LaundryKu')

@section('content')
<div class="flex-gap mb-4 no-print">
    <button type="button" class="neu-btn neu-btn-primary" data-print-page>Cetak label 58 mm</button>
    <a href="{{ route('panel.kanban') }}" class="neu-btn neu-btn-ghost">Kembali ke antrean</a>
</div>

<div class="neu-card thermal-label" style="width:260px;padding:18px;border:2px dashed var(--ink-muted);">
    <div style="font-weight:700;font-size:1.05rem;">{{ config('app.name', 'LaundryKu') }}</div>
    <div class="text-secondary" style="font-size:0.82rem;margin-bottom:8px;">{{ $order->outlet?->name }}</div>

    <div style="border-top:1px dashed var(--ink-muted);padding-top:8px;">
        <div class="font-mono" style="font-size:1.15rem;font-weight:700;">{{ $order->ticket_code }}</div>
        <div style="font-size:0.86rem;">{{ $order->customer_name }} ({{ $order->customer_phone }})</div>
        <div style="font-size:0.82rem;">{{ $order->primaryItemSummary() }}</div>
        <div style="font-size:0.8rem;">Est. selesai: {{ $order->estimated_finish_at?->translatedFormat('D, d M Y \p\u\k\u\l H.i') }}</div>
        <div class="mt-1" style="font-weight:700;">
            Total: Rp{{ number_format($order->total_amount, 0, ',', '.') }} ({{ $order->paymentStatusLabel() }})
        </div>
    </div>

    <div style="text-align:center;margin-top:12px;">
        <div style="display:inline-block;padding:6px;background:#FFFFFF;border-radius:8px;">
            {!! $qrSvg !!}
        </div>
        <div class="text-muted" style="font-size:0.74rem;margin-top:4px;">Pindai untuk cek status</div>
    </div>
</div>
@endsection
