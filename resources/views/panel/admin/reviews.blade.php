@extends('layouts.panel')
@section('title', 'Ulasan Pelanggan — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Ulasan &amp; reputasi pelanggan</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Pantau kepuasan pelanggan {{ $outlet->name }} dan berikan balasan resmi outlet.</p>
    </div>
    <span class="neu-badge neu-badge-slate">{{ $outlet->name }}</span>
</div>

<div class="neu-split-7-5 mb-4">
    <div class="neu-card">
        <div class="flex-between mb-2">
            <div>
                <div class="text-muted" style="font-size:0.8rem;">Skor rata-rata outlet</div>
                <div class="font-mono mt-1" style="font-size:2.1rem;font-weight:700;line-height:1;">
                    {{ number_format($avgRating, 1, ',', '.') }} <span style="color:var(--accent-ochre);">★</span>
                </div>
                <div class="text-secondary" style="font-size:0.84rem;">Dari {{ $totalReviews }} ulasan · {{ $replyRate }}% dibalas</div>
            </div>
            <div style="text-align:right;">
                <span class="neu-badge neu-badge-ochre">{{ $unrepliedCount }} belum dibalas</span>
                @if($lowCount > 0)
                    <div class="mt-1"><span class="neu-badge neu-badge-rust">{{ $lowCount }} butuh perhatian</span></div>
                @endif
            </div>
        </div>

        <div class="mt-3" style="display:flex;flex-direction:column;gap:8px;">
            @foreach([5, 4, 3, 2, 1] as $star)
                @php $dist = $starDistribution[$star] ?? ['count' => 0, 'pct' => 0]; @endphp
                <div class="neu-star-bar-row">
                    <span class="font-mono" style="width:36px;font-size:0.82rem;font-weight:700;">{{ $star }} ★</span>
                    <div class="neu-star-bar-track">
                        <div class="neu-star-bar-fill" style="width:{{ $dist['pct'] }}%;"></div>
                    </div>
                    <span class="font-mono text-muted" style="width:52px;text-align:right;font-size:0.78rem;">{{ $dist['count'] }} ({{ $dist['pct'] }}%)</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.2rem;margin-bottom:10px;">Filter ulasan masuk</h2>
        <div class="neu-tab-bar mb-3">
            <a href="{{ route('panel.reviews', ['filter' => 'all']) }}" class="neu-btn neu-btn-sm {{ $filter === 'all' ? 'neu-btn-slate' : 'neu-btn-ghost' }}">
                Semua ({{ $totalReviews }})
            </a>
            <a href="{{ route('panel.reviews', ['filter' => 'unreplied']) }}" class="neu-btn neu-btn-sm {{ $filter === 'unreplied' ? 'neu-btn-slate' : 'neu-btn-ghost' }}">
                Belum dibalas ({{ $unrepliedCount }})
            </a>
            <a href="{{ route('panel.reviews', ['filter' => 'low']) }}" class="neu-btn neu-btn-sm {{ $filter === 'low' ? 'neu-btn-slate' : 'neu-btn-ghost' }}">
                Rating &le; 3 ({{ $lowCount }})
            </a>
        </div>
        <div class="neu-well-sm">
            <strong style="font-size:0.9rem;">Standar pelayanan {{ $outlet->name }}</strong>
            <p class="text-secondary" style="margin:6px 0 0;font-size:0.86rem;">
                Balas ulasan di bawah 4 bintang maksimal 24 jam agar keluhan dapat langsung ditindaklanjuti atau dibuatkan kompensasi.
            </p>
        </div>
    </div>
</div>

<div style="display:flex;flex-direction:column;gap:16px;">
    @forelse($reviews as $rev)
        <div class="neu-card">
            <div class="flex-between mb-2">
                <div>
                    <strong>{{ $rev->user?->name }}</strong>
                    @if($rev->user?->memberLevel)
                        <span class="neu-badge neu-badge-slate">{{ $rev->user->memberLevel->name }}</span>
                    @endif
                    · <span class="font-mono">{{ $rev->order?->ticket_code }}</span>
                    <span class="neu-badge neu-badge-ochre">{{ $rev->rating }} ★</span>
                </div>
                <form method="POST" action="{{ route('panel.reviews.toggle', $rev) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-sm {{ $rev->is_published ? 'neu-btn-sage' : 'neu-btn-ghost' }}">
                        {{ $rev->is_published ? 'Ditampilkan' : 'Disembunyikan' }}
                    </button>
                </form>
            </div>
            <p class="text-secondary" style="margin:0 0 10px;">"{{ $rev->comment }}"</p>
            @if($rev->admin_reply)
                <div class="neu-well-sm mb-2"><strong>Balasan Admin:</strong> {{ $rev->admin_reply }}</div>
            @endif
            <form method="POST" action="{{ route('panel.reviews.reply', $rev) }}" class="flex-gap" style="margin:0;">
                @csrf
                <input type="text" name="admin_reply" class="neu-input" value="{{ $rev->admin_reply }}" placeholder="Tulis balasan resmi outlet..." required>
                <button type="submit" class="neu-btn neu-btn-primary neu-btn-sm">Balas</button>
            </form>
        </div>
    @empty
        <div class="neu-card"><p class="text-secondary" style="margin:0;">Tidak ada ulasan pada filter ini.</p></div>
    @endforelse
</div>

<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
