@extends('layouts.member')
@section('title', 'Riwayat Pesanan — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Pesanan, komplain &amp; ulasan</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Pantau cucian berjalan atau pesan ulang dari riwayat sebelumnya.</p>
    </div>
    <a href="{{ route('member.wizard') }}" class="neu-btn neu-btn-primary">Pesan jemput</a>
</div>

<div class="neu-tab-bar mb-3">
    <a href="{{ route('member.orders.index') }}" class="neu-btn neu-btn-sm neu-btn-slate">Riwayat pesanan</a>
    <a href="{{ route('member.complaints.index') }}" class="neu-btn neu-btn-sm neu-btn-ghost">Komplain saya ({{ $complaintsCount ?? 0 }})</a>
    <a href="{{ route('member.reviews.index') }}" class="neu-btn neu-btn-sm neu-btn-ghost">Ulasan saya ({{ $reviewsCount ?? 0 }})</a>
</div>

<div class="flex-gap mb-4">
    <a href="{{ route('member.orders.index', ['filter' => 'all']) }}" class="neu-btn neu-btn-sm {{ $filter === 'all' ? 'neu-btn-terracotta neu-btn-primary' : 'neu-btn-ghost' }}">Semua</a>
    <a href="{{ route('member.orders.index', ['filter' => 'active']) }}" class="neu-btn neu-btn-sm {{ $filter === 'active' ? 'neu-btn-terracotta neu-btn-primary' : 'neu-btn-ghost' }}">Sedang berjalan</a>
    <a href="{{ route('member.orders.index', ['filter' => 'done']) }}" class="neu-btn neu-btn-sm {{ $filter === 'done' ? 'neu-btn-terracotta neu-btn-primary' : 'neu-btn-ghost' }}">Selesai / Batal</a>
</div>

@if($orders->isEmpty())
    <div class="neu-card">
        <p class="text-secondary" style="margin:0;">Belum ada pesanan pada filter ini.</p>
    </div>
@else
    <div style="display:flex;flex-direction:column;gap:14px;">
        @foreach($orders as $order)
            <div class="neu-card-compact flex-between">
                <div>
                    <div class="flex-gap mb-1">
                        <strong class="font-mono" style="font-size:1.05rem;">{{ $order->ticket_code }}</strong>
                        <span class="neu-badge {{ $order->status === 'selesai' ? 'neu-badge-sage' : ($order->status === 'dibatalkan' ? 'neu-badge-rust' : 'neu-badge-slate') }}">
                            {{ $order->statusLabel() }}
                        </span>
                        <span class="neu-badge {{ $order->payment_status === 'paid' ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </div>
                    <div class="text-secondary" style="font-size:0.9rem;">{{ $order->primaryItemSummary() }}</div>
                    <div class="text-muted" style="font-size:0.8rem;">{{ $order->created_at->translatedFormat('l, d M Y \p\u\k\u\l H.i') }} · {{ $order->outlet?->name }}</div>
                </div>
                <div class="neu-order-row-actions">
                    <div class="font-mono mb-2" style="font-weight:700;font-size:1.12rem;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</div>
                    <div class="flex-gap">
                        <form method="POST" action="{{ route('member.orders.reorder', $order) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Pesan ulang</button>
                        </form>
                        <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-primary neu-btn-sm">Lihat rincian</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-3">
        {{ $orders->links() }}
    </div>
@endif
@endsection
