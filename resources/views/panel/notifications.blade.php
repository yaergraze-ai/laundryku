@extends('layouts.panel')
@section('title', 'Notifikasi Panel — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <h1 style="font-size:2rem;">Notifikasi Panel</h1>
    <form method="POST" action="{{ route('panel.notifications.read-all') }}">
        @csrf
        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Tandai semua dibaca</button>
    </form>
</div>

<div class="neu-card">
    @forelse($notifications as $n)
        <div class="neu-well-sm flex-between mb-2" style="{{ $n->read_at ? '' : 'border-color: var(--accent-terracotta);' }}">
            <div>
                <div class="flex-gap">
                    <strong>{{ $n->title }}</strong>
                    @if(!$n->read_at)
                        <span class="neu-badge neu-badge-terracotta" style="font-size:0.68rem;">Baru</span>
                    @endif
                </div>
                <div class="text-secondary mt-1" style="font-size:0.86rem;">{{ $n->message }}</div>
                <span class="text-muted" style="font-size:0.76rem;">{{ $n->created_at->diffForHumans() }}</span>
            </div>
            <div class="flex-gap">
                <a href="{{ route('panel.notifications.read', $n) }}" class="neu-btn neu-btn-ghost neu-btn-xs">
                    {{ $n->link_url ? 'Buka' : 'Tandai dibaca' }}
                </a>
            </div>
        </div>
    @empty
        <p class="text-secondary" style="margin:0;">Belum ada notifikasi baru.</p>
    @endforelse
</div>

<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
