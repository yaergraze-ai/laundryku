@extends('layouts.member')
@section('title', 'Poin & Level Member — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Poin dan level member</h1>
    <p class="text-secondary" style="margin:4px 0 0;">1 poin bernilai Rp100 dan dapat ditukar kelipatan 10 poin hingga 50% tagihan.</p>
</div>

<div class="neu-grid-3 mb-4">
    <div class="neu-card">
        <div class="text-muted" style="font-size:0.84rem;">Saldo poin aktif</div>
        <div class="font-mono mt-1" style="font-size:2rem;font-weight:700;">{{ $member->points }} poin</div>
        <div class="text-secondary" style="font-size:0.88rem;">Setara Rp{{ number_format($member->points * 100, 0, ',', '.') }}</div>
    </div>
    <div class="neu-card">
        <div class="text-muted" style="font-size:0.84rem;">Level saat ini</div>
        <div class="mt-1" style="font-size:2rem;font-weight:700;font-family:var(--font-display);">{{ $member->memberLevel?->name ?? 'Reguler' }}</div>
        <div class="text-sage" style="font-size:0.88rem;font-weight:600;">Diskon otomatis {{ rtrim(rtrim(number_format($member->memberLevel?->discount_percent ?? 0, 1), '0'), '.') }}% · Poin {{ $member->memberLevel?->point_multiplier ?? 1 }}x</div>
    </div>
    <div class="neu-card">
        <div class="text-muted" style="font-size:0.84rem;">Kode referral Anda</div>
        <div class="flex-between mt-1">
            <strong class="font-mono" style="font-size:1.7rem;">{{ $member->referral_code }}</strong>
            <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $member->referral_code }}">Salin</button>
        </div>
        <div class="text-muted mt-1" style="font-size:0.8rem;">Teman &amp; Anda mendapat bonus +50 poin saat pesanan pertama teman selesai.</div>
    </div>
</div>

<div class="neu-grid-2">
    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:14px;">Riwayat poin</h2>
        <div style="display:flex;flex-direction:column;gap:10px;">
            @forelse($transactions as $tx)
                <div class="neu-well-sm flex-between">
                    <div>
                        <strong>{{ $tx->typeLabel() }}</strong>
                        <div class="text-secondary" style="font-size:0.84rem;">{{ $tx->description }}</div>
                        <div class="text-muted" style="font-size:0.76rem;">{{ $tx->created_at->translatedFormat('l, d M Y \p\u\k\u\l H.i') }}</div>
                    </div>
                    <div style="text-align:right;">
                        <strong class="font-mono {{ $tx->points_delta >= 0 ? 'text-sage' : 'text-rust' }}">
                            {{ $tx->points_delta >= 0 ? '+' : '' }}{{ $tx->points_delta }} poin
                        </strong>
                        <div class="text-muted" style="font-size:0.76rem;">Saldo: {{ $tx->balance_after }}</div>
                    </div>
                </div>
            @empty
                <p class="text-muted">Belum ada mutasi poin.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $transactions->links() }}</div>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:14px;">Voucher tersedia</h2>
        <div style="display:flex;flex-direction:column;gap:12px;">
            @foreach($vouchers as $v)
                <div class="neu-well-sm">
                    <div class="flex-between">
                        <strong class="font-mono">{{ $v->code }}</strong>
                        <span class="text-muted" style="font-size:0.8rem;">Min. Rp{{ number_format($v->min_spend, 0, ',', '.') }}</span>
                    </div>
                    <div class="text-secondary mt-1" style="font-size:0.86rem;">{{ $v->description }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
