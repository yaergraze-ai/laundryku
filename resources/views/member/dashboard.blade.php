@extends('layouts.member')
@section('title', 'Beranda Member — LaundryKu')

@section('content')
<div class="flex-between mb-4">
    <div>
        <h1 style="font-size:2.1rem;">Halo, {{ $member->name }}</h1>
        <p class="text-secondary" style="margin:4px 0 0;">
            Level <strong>{{ $member->memberLevel?->name ?? 'Reguler' }}</strong> ·
            <strong class="font-mono text-terracotta">{{ $member->points }}</strong> poin tersedia (setara Rp{{ number_format($member->points * 100, 0, ',', '.') }})
        </p>
    </div>
    <a href="{{ route('member.wizard') }}" class="neu-btn neu-btn-primary">
        @include('partials.icon', ['name' => 'plus', 'size' => 18]) Pesan jemput
    </a>
</div>

@if($pendingWeightOrder)
    <div class="neu-alert neu-alert-warning flex-between mb-4">
        <span>
            Timbangan aktual tiket <strong class="font-mono">{{ $pendingWeightOrder->ticket_code }}</strong> berbeda lebih dari 20% dari perkiraan awal dan menunggu konfirmasi Anda.
        </span>
        <a href="{{ route('member.orders.weight-confirm', $pendingWeightOrder) }}" class="neu-btn neu-btn-ochre neu-btn-sm">
            Konfirmasi berat
        </a>
    </div>
@endif

<div class="neu-grid-4 mb-4">
    <a href="{{ route('member.orders.index', ['filter' => 'active']) }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Pesanan aktif</div>
            <div class="font-mono mt-1" style="font-size:1.5rem;font-weight:700;">{{ $activeCount }} tiket</div>
            <div class="text-secondary" style="font-size:0.78rem;">Sedang diproses outlet</div>
        </div>
        <span class="neu-kpi-cta">Pantau cucian</span>
    </a>
    <a href="{{ route('member.points') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Saldo poin &amp; level</div>
            <div class="font-mono text-terracotta mt-1" style="font-size:1.5rem;font-weight:700;">{{ $member->points }} poin</div>
            <div class="text-secondary" style="font-size:0.78rem;">Level {{ $member->memberLevel?->name ?? 'Reguler' }}</div>
        </div>
        <span class="neu-kpi-cta">Riwayat poin</span>
    </a>
    <a href="{{ route('member.complaints.index') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Komplain &amp; chat outlet</div>
            <div class="font-mono text-ochre mt-1" style="font-size:1.5rem;font-weight:700;">{{ $complaintsCount }} laporan</div>
            <div class="text-secondary" style="font-size:0.78rem;">Komunikasi langsung admin</div>
        </div>
        <span class="neu-kpi-cta">Buka komplain</span>
    </a>
    <a href="{{ route('member.reviews.index') }}" class="neu-card-compact neu-card-interactive neu-kpi-link">
        <div>
            <div class="text-muted" style="font-size:0.8rem;">Ulasan &amp; alamat ({{ $addressCount }})</div>
            <div class="font-mono text-sage mt-1" style="font-size:1.5rem;font-weight:700;">{{ $reviewsCount }} ulasan</div>
            <div class="text-secondary" style="font-size:0.78rem;">Penilaian pesanan selesai</div>
        </div>
        <span class="neu-kpi-cta">Lihat ulasan</span>
    </a>
</div>

<div class="flex-between mb-2">
    <h2 style="font-size:1.35rem;">Pesanan aktif</h2>
    <a href="{{ route('member.orders.index') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Semua pesanan</a>
</div>

@if($activeOrders->isEmpty())
    <div class="neu-card mb-4">
        <p class="text-secondary" style="margin:0;">Belum ada cucian yang sedang diproses saat ini. Jadwalkan penjemputan kapan saja!</p>
    </div>
@else
    <div class="neu-grid-2 mb-4">
        @foreach($activeOrders as $ord)
            @include('partials.ticket-card', [
                'order' => $ord,
                'masked' => false,
                'detailUrl' => route('member.orders.show', $ord),
            ])
        @endforeach
    </div>
@endif

<div class="neu-grid-2 mb-4">
    <div class="neu-card">
        <div class="flex-between mb-2">
            <h2 style="font-size:1.35rem;">Level member Anda</h2>
            <a href="{{ route('member.points') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Riwayat poin</a>
        </div>
        <p class="text-secondary mb-2" style="font-size:0.92rem;">
            Total belanja kumulatif: <strong class="font-mono">Rp{{ number_format($member->cumulative_spend, 0, ',', '.') }}</strong>
        </p>
        @if($nextLevel)
            @php
                $pct = min(100, round(($member->cumulative_spend / max(1, $nextLevel->min_cumulative_spend)) * 100));
                $remainingSpend = max(0, $nextLevel->min_cumulative_spend - $member->cumulative_spend);
            @endphp
            <div class="neu-strength-bar" style="height:12px;">
                <div class="neu-strength-fill" style="width:{{ $pct }}%;background:var(--accent-sage);"></div>
            </div>
            <p class="neu-hint mt-2">
                Belanja <strong class="font-mono">Rp{{ number_format($remainingSpend, 0, ',', '.') }}</strong> lagi untuk naik ke level <strong>{{ $nextLevel->name }}</strong> (diskon {{ rtrim(rtrim(number_format($nextLevel->discount_percent, 1), '0'), '.') }}%).
            </p>
        @else
            <span class="neu-badge neu-badge-sage">Anda berada di level tertinggi (Platinum)</span>
        @endif
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:10px;">Voucher &amp; promo aktif</h2>
        <div class="neu-row-list">
            @foreach($activeVouchers as $v)
                <div class="neu-row-item">
                    <div>
                        <strong class="font-mono">{{ $v->code }}</strong>
                        <div class="text-secondary" style="font-size:0.82rem;">{{ $v->name }}</div>
                    </div>
                    <div class="flex-gap">
                        <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $v->code }}">Salin</button>
                        <a href="{{ route('member.wizard', ['voucher' => $v->code]) }}" class="neu-btn neu-btn-primary neu-btn-sm">Pakai</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@if($recommendedServices->isNotEmpty())
    <h2 class="mb-2" style="font-size:1.35rem;">Rekomendasi layanan untuk Anda</h2>
    <div class="neu-grid-3">
        @foreach($recommendedServices as $svc)
            <a href="{{ route('member.wizard', ['outlet_id' => $svc->outlet_id, 'service_id' => $svc->id]) }}" class="neu-card-compact neu-card-interactive flex-between" style="color:inherit;text-decoration:none;">
                <div>
                    <strong>{{ $svc->name }}</strong>
                    <div class="text-muted" style="font-size:0.8rem;">{{ $svc->outlet?->name }} · Est. {{ $svc->estimated_hours }} jam</div>
                </div>
                <span class="neu-btn neu-btn-ghost neu-btn-sm">
                    Rp{{ number_format($svc->price, 0, ',', '.') }}/{{ $svc->unit }}
                </span>
            </a>
        @endforeach
    </div>
@endif
@endsection
