@extends('layouts.member')
@section('title', 'Ulasan Saya — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Ulasan saya</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Beri penilaian untuk pesanan selesai dan lihat balasan resmi outlet.</p>
    </div>
</div>

<div class="neu-segmented mb-4" role="tablist" aria-label="Kategori aktivitas member">
    <a href="{{ route('member.orders.index') }}" class="neu-segmented-item">Riwayat pesanan</a>
    <a href="{{ route('member.complaints.index') }}" class="neu-segmented-item">Komplain saya ({{ $complaintsCount }})</a>
    <a href="{{ route('member.reviews.index') }}" class="neu-segmented-item is-active">Ulasan saya ({{ $reviewsCount }})</a>
</div>

@if($pendingReviewOrders->isNotEmpty())
    <div style="display:flex;flex-direction:column;gap:12px;" class="mb-4">
        @foreach($pendingReviewOrders as $pending)
            <div class="neu-card-compact flex-between" style="border-left:4px solid var(--accent-ochre);">
                <div>
                    <div class="flex-gap mb-1">
                        <span class="neu-badge neu-badge-ochre">Menunggu diulas</span>
                        <strong class="font-mono">{{ $pending->ticket_code }}</strong>
                    </div>
                    <div class="text-secondary" style="font-size:0.88rem;">
                        {{ $pending->primaryItemSummary() }} · Selesai {{ ($pending->completed_at ?? $pending->updated_at)->translatedFormat('d M Y') }}
                    </div>
                </div>
                <a href="{{ route('member.orders.review', $pending) }}" class="neu-btn neu-btn-ochre neu-btn-sm">Beri ulasan</a>
            </div>
        @endforeach
    </div>
@endif

<h2 class="mb-2" style="font-size:1.25rem;">Ulasan yang sudah dikirim ({{ $reviews->count() }})</h2>
<div style="display:flex;flex-direction:column;gap:14px;">
    @forelse($reviews as $rev)
        <article class="neu-card">
            <div class="flex-between mb-2">
                <div class="flex-gap">
                    <strong class="font-mono">{{ $rev->order?->ticket_code }}</strong>
                    <span class="text-ochre font-mono" style="font-weight:700;">{{ str_repeat('★', $rev->rating) }}</span>
                    @if(!empty($rev->tags))
                        @foreach(array_slice($rev->tags, 0, 2) as $t)
                            <span class="neu-badge neu-badge-sage" style="font-size:0.72rem;">{{ $t }}</span>
                        @endforeach
                    @endif
                </div>
                <span class="text-muted" style="font-size:0.8rem;">{{ $rev->created_at->translatedFormat('d M Y') }}</span>
            </div>
            <p class="text-secondary" style="margin:0 0 10px;">"{{ $rev->comment }}"</p>
            @if($rev->admin_reply)
                <div class="neu-well-sm" style="border-left:3px solid var(--accent-slate);font-size:0.86rem;">
                    <strong>Balasan {{ $rev->outlet?->name }}:</strong> {{ $rev->admin_reply }}
                </div>
            @endif
        </article>
    @empty
        <div class="neu-card">
            <p class="text-secondary" style="margin:0;">Anda belum mengirimkan ulasan apa pun.</p>
        </div>
    @endforelse
</div>
@endsection
