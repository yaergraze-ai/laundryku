@extends('layouts.public')
@section('title', 'Layanan & Kalkulator Harga — LaundryKu')

@section('content')
<section class="neu-section-sm">
    <div class="neu-container">
        <div class="flex-between mb-3">
            <div>
                <h1 style="font-size:clamp(1.7rem, 3vw, 2.1rem);">Layanan &amp; harga</h1>
                <p class="text-secondary" style="margin:4px 0 0;">Klik layanan untuk menghitung perkiraan biaya.</p>
            </div>
            @if($outlets->count() > 1)
                <form method="GET" action="{{ route('public.services') }}" class="flex-gap">
                    <select name="outlet_id" class="neu-select" style="width:auto;min-height:40px;" aria-label="Pilih outlet">
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}" {{ $selectedOutlet?->id === $o->id ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Tampilkan</button>
                </form>
            @endif
        </div>

        <div class="neu-split-8-4">
            @php
                $svcPhotoMap = [
                    'KIL-REG' => 'images/hero-linen-atelier.jpg',
                    'KIL-EXP' => 'images/service-express-shirt.jpg',
                    'KIL-KLT' => 'images/service-express-shirt.jpg',
                    'KIL-CUC' => 'images/hero-linen-atelier.jpg',
                    'KIL-SET' => 'images/service-express-shirt.jpg',
                    'SAT-BDC' => 'images/service-bedcover-care.jpg',
                    'SAT-SEP' => 'images/service-shoe-care.jpg',
                    'SAT-JAS' => 'images/service-express-shirt.jpg',
                    'SAT-BON' => 'images/service-bedcover-care.jpg',
                ];
            @endphp
            <div style="display:flex;flex-direction:column;gap:12px;">
                @foreach($services as $svc)
                    @php $thumb = $svcPhotoMap[$svc->code] ?? 'images/hero-linen-atelier.jpg'; @endphp
                    <div class="neu-service-row neu-card-interactive" data-pick-service="{{ $svc->id }}">
                        <div class="neu-service-row-main">
                            <div class="neu-service-row-thumb">
                                <img src="{{ asset($thumb) }}" alt="{{ $svc->name }}" width="82" height="62" class="neu-photo-img" loading="lazy">
                            </div>
                            <div style="min-width:0;">
                                <div class="flex-gap mb-1">
                                    <span class="neu-badge neu-badge-terracotta font-mono">{{ $svc->code }}</span>
                                    <strong>{{ $svc->name }}</strong>
                                </div>
                                <p class="text-secondary" style="font-size:0.86rem;margin:0 0 4px;">{{ $svc->description }}</p>
                                <span class="text-muted" style="font-size:0.78rem;">Min. {{ $svc->min_qty }} {{ $svc->unit }} · Estimasi {{ $svc->estimated_hours }} jam</span>
                            </div>
                        </div>
                        <div class="neu-service-row-price">
                            <strong class="font-mono text-terracotta" style="font-size:1.15rem;">Rp{{ number_format($svc->price, 0, ',', '.') }}</strong>
                            <div class="text-muted" style="font-size:0.78rem;">per {{ $svc->unit }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="neu-card neu-sticky-aside">
                <h2 style="font-size:1.4rem;margin-bottom:4px;">Kalkulator estimasi harga</h2>
                <p class="text-secondary mb-3" style="font-size:0.84rem;">Pembulatan otomatis per 0,5 kg.</p>

                <form id="public-calculator-form" data-endpoint="{{ route('api.estimate') }}">
                    <input type="hidden" name="outlet_id" value="{{ $selectedOutlet?->id }}">

                    <div class="neu-field">
                        <label class="neu-label" for="calc-service">Jenis layanan</label>
                        <select id="calc-service" name="service_id" class="neu-select">
                            <option value="">-- Pilih layanan terlebih dahulu --</option>
                            @foreach($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name }} (Rp{{ number_format($svc->price, 0, ',', '.') }}/{{ $svc->unit }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="neu-field">
                        <label class="neu-label" for="calc-qty">Perkiraan jumlah (kg / pcs)</label>
                        <input id="calc-qty" type="number" name="qty" class="neu-input font-mono" value="4" min="0.5" step="0.5">
                        <span class="neu-hint">Patokan: 1 kantong besar pakaian harian sekitar 4 kg.</span>
                    </div>

                    <div class="neu-field">
                        <span class="neu-label">Tambahan opsional</span>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            @foreach($addons as $ad)
                                <label class="neu-chip-check" style="justify-content:space-between;">
                                    <span>
                                        <input type="checkbox" name="addon_ids[]" value="{{ $ad->id }}">
                                        {{ $ad->name }}
                                    </span>
                                    <span class="text-muted font-mono" style="font-size:0.78rem;">+Rp{{ number_format($ad->price, 0, ',', '.') }}/{{ $ad->charge_type === 'per_kg' ? 'kg' : 'order' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="neu-ticket-divider"></div>

                    <div style="display:flex;flex-direction:column;gap:8px;font-size:0.92rem;">
                        <div class="flex-between"><span class="text-secondary">Jumlah terhitung</span><strong id="calc-out-qty" class="font-mono">-</strong></div>
                        <div class="flex-between"><span class="text-secondary">Subtotal layanan</span><strong id="calc-out-service" class="font-mono">-</strong></div>
                        <div class="flex-between"><span class="text-secondary">Tambahan</span><strong id="calc-out-addons" class="font-mono">Rp0</strong></div>
                        <div class="flex-between" style="padding-top:8px;border-top:1px solid var(--border-hairline);">
                            <strong>Perkiraan total</strong>
                            <strong id="calc-out-total" class="font-mono text-terracotta" style="font-size:1.3rem;">-</strong>
                        </div>
                    </div>
                    <p id="calc-out-note" class="neu-hint mt-2">Pilih salah satu layanan di daftar untuk menghitung estimasi dan melanjutkan pemesanan.</p>

                    <a id="calc-order-btn" href="{{ route('member.wizard', ['outlet_id' => $selectedOutlet?->id]) }}" data-base-url="{{ route('member.wizard', ['outlet_id' => $selectedOutlet?->id]) }}" class="neu-btn neu-btn-primary mt-3 is-disabled" aria-disabled="true" style="width:100%;">
                        Pesan layanan sekarang
                    </a>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/calculator.js') }}"></script>
@endpush
