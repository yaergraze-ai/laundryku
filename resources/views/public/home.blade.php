@extends('layouts.public')
@section('title', 'LaundryKu — Cucian Dijemput, Dicuci, Diantar Kembali Dalam Sehari')
@section('body-attrs')
@if($featuredOrder)data-socket-ticket="{{ $featuredOrder->ticket_code }}"@endif
@endsection

@push('vite')
@vite(['resources/js/three-hero.js'])
@endpush

@section('content')
{{-- Hero --}}
<section class="neu-section" style="padding-top:clamp(18px, 3vw, 32px);">
    <div class="neu-container neu-split-7-5" style="align-items:center;">
        <div>
            <span class="neu-badge neu-badge-ochre mb-2">
                {{ $outlet?->name ?? 'Outlet Plumbon' }} · {{ $outlet?->open_time ?? '07.00' }}–{{ $outlet?->close_time ?? '21.00' }} WIB
            </span>
            <h1 data-typewriter-heading style="font-size:clamp(2.1rem, 4vw, 3.2rem);margin-bottom:14px;">
                <span data-typewriter="Cucian bersih, rapi, dijemput ke rumah.">Cucian bersih, rapi, dijemput ke rumah.</span><span class="neu-type-caret" aria-hidden="true"></span>
            </h1>
            <p class="text-secondary" style="font-size:1.03rem;max-width:520px;margin-bottom:22px;">
                Mulai <strong class="text-terracotta">Rp7.000/kg</strong>, dicuci terpisah per pelanggan. Layanan kilat selesai 6 jam.
            </p>

            <div class="neu-cta-row mb-4">
                <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('member.wizard') }}" class="neu-btn neu-btn-primary">
                    Pesan jemput
                </a>
                <a href="{{ route('public.services') }}" class="neu-btn neu-btn-ghost">
                    Lihat daftar harga
                </a>
            </div>

            <div class="neu-well">
                <form method="GET" action="{{ route('public.track') }}">
                    <div class="flex-between mb-2">
                        <label for="home-tiket" class="neu-label" style="margin:0;">Lacak tiket cucian</label>
                        @if($featuredOrder)
                            <a href="{{ route('public.track', ['tiket' => $featuredOrder->ticket_code, 'telepon4' => substr(preg_replace('/\D/', '', $featuredOrder->customer_phone), -4)]) }}" style="font-size:0.78rem;font-weight:700;">
                                Coba tiket contoh
                            </a>
                        @endif
                    </div>
                    <div class="neu-track-form">
                        <input id="home-tiket" type="text" name="tiket" class="neu-input font-mono" placeholder="Nomor tiket (mis. {{ $featuredOrder?->ticket_code ?? 'LDR-261205-0042' }})" required>
                        <input type="text" name="telepon4" class="neu-input font-mono" maxlength="4" placeholder="4 digit WA" aria-label="4 digit terakhir WhatsApp" required>
                        <button type="submit" class="neu-btn neu-btn-slate">Lacak</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="neu-hero-showcase">
            <div class="neu-hero-photo">
                <img src="{{ asset('images/hero-linen-atelier.jpg') }}" alt="Lipatan handuk dan pakaian bersih LaundryKu">
            </div>

            <div class="neu-hero-substrip">
                <div class="neu-three-stage" aria-label="Animasi 3D keranjang laundry dengan pakaian masuk" title="Klik untuk lempar baju ke keranjang">
                    <div id="three-linen-stage" style="width:100%;height:100%;"></div>
                </div>

                @if($featuredOrder)
                    <article class="neu-card-compact" style="display:flex;flex-direction:column;justify-content:space-between;gap:8px;">
                        <div class="flex-between" style="gap:6px;">
                            <span class="font-mono" style="font-size:0.86rem;font-weight:700;">{{ $featuredOrder->ticket_code }}</span>
                            <span class="neu-badge neu-badge-slate" style="font-size:0.7rem;padding:3px 9px;">{{ $featuredOrder->statusLabel() }}</span>
                        </div>
                        <div class="text-secondary" style="font-size:0.82rem;">
                            {{ $featuredOrder->maskedCustomerName() }} · {{ $featuredOrder->primaryItemSummary() }}
                        </div>
                        <div class="flex-between" style="font-size:0.8rem;">
                            <span class="text-muted">{{ $featuredOrder->outlet?->name }}</span>
                            <a href="{{ route('public.track', ['tiket' => $featuredOrder->ticket_code, 'telepon4' => substr(preg_replace('/\D/', '', $featuredOrder->customer_phone), -4)]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Rincian</a>
                        </div>
                    </article>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- Promo & Voucher Carousel --}}
<section class="neu-section-sm" data-reveal data-swiper-shell>
    <div class="neu-container">
        <div class="flex-between mb-3">
            <h2 style="font-size:clamp(1.45rem, 2.5vw, 1.85rem);">Promo hari ini</h2>
            <div class="flex-gap">
                <div class="neu-swiper-controls">
                    <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm neu-swiper-prev" aria-label="Promo sebelumnya">Sebelumnya</button>
                    <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm neu-swiper-next" aria-label="Promo berikutnya">Berikutnya</button>
                </div>
                <a href="{{ route('register') }}" class="neu-btn neu-btn-ochre neu-btn-sm">Daftar &amp; klaim</a>
            </div>
        </div>

        <div class="swiper js-promo-swiper">
            <div class="swiper-wrapper">
                @foreach($activeVouchers as $voucher)
                    <div class="swiper-slide" style="height:auto;">
                        <article class="neu-promo-card neu-card-interactive" style="height:100%;">
                            <div>
                                <div class="flex-between mb-2">
                                    <span class="neu-badge neu-badge-ochre">Voucher</span>
                                    <span class="text-muted" style="font-size:0.78rem;">s.d. {{ $voucher->valid_until->translatedFormat('d M Y') }}</span>
                                </div>
                                <h3 style="font-size:1.18rem;margin-bottom:6px;">{{ $voucher->name }}</h3>
                                <p class="text-secondary" style="font-size:0.86rem;margin:0;">{{ $voucher->description }}</p>
                            </div>
                            <div>
                                <div class="neu-promo-code-well mb-2">
                                    <span>{{ $voucher->code }}</span>
                                    <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-copy="{{ $voucher->code }}">Salin</button>
                                </div>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    Min. Rp{{ number_format($voucher->min_spend, 0, ',', '.') }} · Sisa {{ max(0, $voucher->quota_total - $voucher->quota_used) }} kuota
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach

                @foreach($autoPromos as $promo)
                    <div class="swiper-slide" style="height:auto;">
                        <article class="neu-promo-card neu-card-interactive" style="height:100%;border-top-color:var(--accent-sage);">
                            <div>
                                <div class="flex-between mb-2">
                                    <span class="neu-badge neu-badge-sage">Otomatis</span>
                                    <strong class="font-mono text-sage">-{{ rtrim(rtrim(number_format($promo->discount_percent, 1), '0'), '.') }}%</strong>
                                </div>
                                <h3 style="font-size:1.18rem;margin-bottom:6px;">{{ $promo->name }}</h3>
                                <p class="text-secondary" style="font-size:0.86rem;margin:0;">
                                    Otomatis tiap <strong>{{ implode(', ', $promo->dayNames()) }}</strong> s.d. Rp{{ number_format($promo->max_discount, 0, ',', '.') }}.
                                </p>
                            </div>
                            <a href="{{ route('member.wizard') }}" class="neu-btn neu-btn-sage neu-btn-sm">Pesan sekarang</a>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </div>
</section>

{{-- Layanan Populer --}}
<section class="neu-section-sm" data-reveal>
    <div class="neu-container">
        <div class="flex-between mb-3">
            <h2 style="font-size:clamp(1.45rem, 2.5vw, 1.85rem);">Layanan populer</h2>
            <a href="{{ route('public.services') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kalkulator harga</a>
        </div>

        @php
            $photoMap = [
                'KIL-REG' => 'images/hero-linen-atelier.jpg',
                'KIL-EXP' => 'images/service-express-shirt.jpg',
                'KIL-KLT' => 'images/service-express-shirt.jpg',
                'SAT-BDC' => 'images/service-bedcover-care.jpg',
                'SAT-SEP' => 'images/service-shoe-care.jpg',
            ];
        @endphp

        <div class="neu-grid-4">
            @foreach($recommendedServices as $svc)
                @php $imgPath = $photoMap[$svc->code] ?? 'images/service-bedcover-care.jpg'; @endphp
                <article class="neu-media-card neu-card-interactive">
                    <div class="neu-media-card-img">
                        <img src="{{ asset($imgPath) }}" alt="{{ $svc->name }}" loading="lazy">
                    </div>
                    <div class="neu-media-card-body">
                        <div>
                            <div class="flex-between mb-1">
                                <span class="text-muted" style="font-size:0.78rem;font-weight:700;">Est. {{ $svc->estimated_hours }} jam</span>
                                <span class="text-muted" style="font-size:0.78rem;">Min. {{ $svc->min_qty }} {{ $svc->unit }}</span>
                            </div>
                            <h3 style="font-size:1.06rem;margin:4px 0 6px;">{{ $svc->name }}</h3>
                            <p class="text-secondary" style="font-size:0.84rem;margin:0;">{{ $svc->description }}</p>
                        </div>
                        <div>
                            <div class="mb-2" style="border-top:1px solid var(--border-hairline);padding-top:10px;">
                                <strong class="font-mono text-terracotta" style="font-size:1.12rem;">Rp{{ number_format($svc->price, 0, ',', '.') }}</strong>
                                <span class="text-muted" style="font-size:0.8rem;"> / {{ $svc->unit }}</span>
                            </div>
                            <a href="{{ route('member.wizard', ['service_id' => $svc->id]) }}" class="neu-btn neu-btn-ghost neu-btn-sm" style="width:100%;">
                                Pilih layanan
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- Cara Kerja & Level Member --}}
<section class="neu-section-sm" data-reveal>
    <div class="neu-container neu-split-7-5" style="align-items:stretch;">
        <div class="neu-card" style="display:flex;flex-direction:column;gap:18px;">
            <div class="neu-hero-photo" style="box-shadow:none;border:0;border-radius:14px;">
                <img src="{{ asset('images/illustration-courier-pickup.jpg') }}" alt="Kurir LaundryKu menjemput dan mengantar pakaian bersih" loading="lazy">
            </div>
            <div>
                <h2 class="mb-2" style="font-size:clamp(1.35rem, 2.2vw, 1.65rem);">Cara pesan</h2>
                <div class="neu-step-list">
                    <div class="neu-step-item">
                        <span class="neu-step-num">1</span>
                        <div><strong>Pilih layanan &amp; jadwal</strong> — Tentukan paket kiloan atau satuan serta jam jemput.</div>
                    </div>
                    <div class="neu-step-item">
                        <span class="neu-step-num">2</span>
                        <div><strong>Kurir jemput ke alamat</strong> — Kurir datang sesuai slot waktu yang dipilih.</div>
                    </div>
                    <div class="neu-step-item">
                        <span class="neu-step-num">3</span>
                        <div><strong>Timbang transparan di outlet</strong> — Harga akhir mengikuti berat aktual di outlet.</div>
                    </div>
                    <div class="neu-step-item">
                        <span class="neu-step-num">4</span>
                        <div><strong>Bayar &amp; antar kembali</strong> — Bayar via QRIS, transfer VA, e-wallet, atau COD.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="neu-card" style="display:flex;flex-direction:column;justify-content:space-between;gap:16px;">
            <div>
                <h2 class="mb-1" style="font-size:clamp(1.35rem, 2.2vw, 1.65rem);">Level member</h2>
                <p class="text-secondary mb-3" style="font-size:0.9rem;">Kumpulkan poin tiap transaksi untuk diskon otomatis.</p>
                <div class="neu-row-list">
                    @foreach($memberLevels as $lvl)
                        <div class="neu-row-item">
                            <div>
                                <strong>{{ $lvl->name }}</strong>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    Min. Rp{{ number_format($lvl->min_cumulative_spend, 0, ',', '.') }} · Poin {{ $lvl->point_multiplier }}x
                                </div>
                            </div>
                            <span class="neu-badge neu-badge-sage">{{ rtrim(rtrim(number_format($lvl->discount_percent, 1), '0'), '.') }}% off</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="neu-well-sm" style="font-size:0.84rem;">
                <strong>Program referral:</strong> Ajak teman, dapat +50 poin untuk keduanya (1 poin = Rp100).
            </div>
        </div>
    </div>
</section>

@if($reviews->isNotEmpty())
<section class="neu-section-sm" data-reveal>
    <div class="neu-container">
        <h2 class="mb-3" style="font-size:clamp(1.4rem, 2.3vw, 1.75rem);">Ulasan pelanggan</h2>
        <div class="swiper js-review-swiper">
            <div class="swiper-wrapper">
                @foreach($reviews as $rev)
                    <div class="swiper-slide" style="height:auto;">
                        <article class="neu-card-compact" style="height:100%;display:flex;flex-direction:column;justify-content:space-between;gap:10px;">
                            <div>
                                <div class="flex-between mb-1">
                                    <strong>{{ $rev->user?->name ?? 'Pelanggan' }}</strong>
                                    <span class="text-ochre font-mono" style="font-weight:700;">{{ $rev->rating }}.0 ★</span>
                                </div>
                                <p class="text-secondary" style="font-size:0.86rem;margin:6px 0 0;">"{{ $rev->comment }}"</p>
                            </div>
                            @if(!empty($rev->tags))
                                <div class="flex-gap">
                                    @foreach(array_slice($rev->tags, 0, 2) as $t)
                                        <span class="neu-badge neu-badge-sage" style="font-size:0.72rem;">{{ $t }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </div>
</section>
@endif
@endsection
