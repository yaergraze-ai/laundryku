@extends('layouts.member')
@section('title', 'Notifikasi — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <h1 style="font-size:2rem;">Notifikasi</h1>
    <form method="POST" action="{{ route('member.notifications.read-all') }}">
        @csrf
        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Tandai semua dibaca</button>
    </form>
</div>

<div class="flex-gap mb-3">
    @foreach(['semua' => 'Semua', 'pesanan' => 'Pesanan', 'promo' => 'Promo', 'sistem' => 'Sistem'] as $key => $label)
        <a href="{{ route('member.notifications', ['kategori' => $key]) }}" class="neu-btn neu-btn-sm {{ $category === $key ? 'neu-btn-slate' : 'neu-btn-ghost' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="neu-card">
    @forelse($notifications as $n)
        <div class="neu-well-sm flex-between mb-2" style="{{ $n->read_at ? 'opacity:0.74;' : 'border-left:4px solid var(--accent-terracotta);' }}">
            <div>
                <div class="flex-gap">
                    <strong>{{ $n->title }}</strong>
                    @if(!$n->read_at)
                        <span class="neu-badge neu-badge-terracotta" style="font-size:0.7rem;">Baru</span>
                    @endif
                </div>
                <div class="text-secondary" style="font-size:0.88rem;">{{ $n->message }}</div>
            </div>
            <div style="text-align:right;white-space:nowrap;">
                <div class="text-muted" style="font-size:0.78rem;margin-bottom:4px;">{{ $n->created_at->diffForHumans() }}</div>
                <a href="{{ route('member.notifications.read', $n) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Buka</a>
            </div>
        </div>
    @empty
        <p class="text-secondary" style="margin:0;">Belum ada notifikasi di kategori ini.</p>
    @endforelse
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
