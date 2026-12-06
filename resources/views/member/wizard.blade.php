@extends('layouts.member')
@section('title', 'Buat Pesanan Laundry — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Buat pesanan laundry</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Atur layanan, jadwal jemput-antar, dan metode pembayaran.</p>
</div>

<form id="member-order-wizard" method="POST" action="{{ route('member.wizard.store') }}" data-preview-url="{{ route('member.wizard.preview') }}" data-slots-url="{{ route('member.wizard.slots') }}">
    @csrf

    <div class="neu-stepper" role="tablist">
        <button type="button" class="neu-step-pill is-active">1. Pilih Layanan</button>
        <button type="button" class="neu-step-pill">2. Alamat &amp; Jemput</button>
        <button type="button" class="neu-step-pill">3. Pengantaran</button>
        <button type="button" class="neu-step-pill">4. Pembayaran</button>
    </div>

    <div class="neu-split-8-4">
        <div>
            {{-- Step 1: Pilih Layanan --}}
            <div id="wizard-step-1" class="neu-card">
                <h2 style="font-size:1.45rem;margin-bottom:14px;">1. Pilih outlet &amp; layanan</h2>

                <div class="neu-field">
                    <label class="neu-label" for="wiz-outlet">Outlet pengerjaan</label>
                    <select id="wiz-outlet" name="outlet_id" class="neu-select">
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}" data-lat="{{ $o->latitude }}" data-lng="{{ $o->longitude }}" data-radius="{{ $o->max_radius_km }}" {{ $selectedOutlet?->id === $o->id ? 'selected' : '' }}>
                                {{ $o->name }} (Radius {{ $o->max_radius_km }} km)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="neu-field">
                    <span class="neu-label">Jenis layanan</span>
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        @foreach($services as $svc)
                            <label class="neu-radio-card">
                                <div class="flex-gap" style="align-items:flex-start;">
                                    <input type="radio" name="service_id" value="{{ $svc->id }}" {{ (old('service_id', $preselectedServiceId) == $svc->id) ? 'checked' : '' }} style="margin-top:4px;">
                                    <div>
                                        <strong>{{ $svc->name }}</strong>
                                        <div class="text-secondary" style="font-size:0.84rem;">{{ $svc->description }} · Estimasi {{ $svc->estimated_hours }} jam</div>
                                    </div>
                                </div>
                                <strong class="font-mono text-terracotta" style="white-space:nowrap;">Rp{{ number_format($svc->price, 0, ',', '.') }}/{{ $svc->unit }}</strong>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="wiz-qty">Perkiraan berat / jumlah</label>
                    <input id="wiz-qty" type="number" name="estimated_qty" class="neu-input font-mono" value="{{ old('estimated_qty', 4) }}" min="0.5" step="0.5">
                    <span class="neu-hint">Patokan: 1 kantong besar pakaian sekitar 4 kg. Harga final mengikuti timbangan digital di outlet.</span>
                </div>

                <div class="neu-field">
                    <span class="neu-label">Tambahan opsional</span>
                    <div class="flex-gap">
                        @foreach($addons as $ad)
                            <label class="neu-chip-check">
                                <input type="checkbox" name="addon_ids[]" value="{{ $ad->id }}" {{ in_array($ad->id, old('addon_ids', [])) ? 'checked' : '' }}>
                                {{ $ad->name }} (+Rp{{ number_format($ad->price, 0, ',', '.') }})
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex-between mt-3">
                    <span>
                        <span id="wizard-step1-hint" class="neu-hint" style="display:block;">Pilih salah satu layanan untuk mengaktifkan langkah berikutnya.</span>
                    </span>
                    <button type="button" class="neu-btn neu-btn-primary" data-wizard-next disabled aria-disabled="true">Lanjut ke Alamat &amp; Jemput</button>
                </div>
            </div>

            {{-- Step 2: Alamat & Jemput --}}
            <div id="wizard-step-2" class="neu-card is-hidden">
                <h2 style="font-size:1.45rem;margin-bottom:14px;">2. Alamat &amp; jadwal penjemputan</h2>

                <div class="neu-grid-2 mb-3">
                    <label class="neu-radio-card">
                        <div class="flex-gap">
                            <input type="radio" name="pickup_method" value="pickup_courier" {{ old('pickup_method', 'pickup_courier') === 'pickup_courier' ? 'checked' : '' }}>
                            <div>
                                <strong>Dijemput kurir</strong>
                                <div class="text-muted" style="font-size:0.8rem;">Tersedia s.d. radius {{ $selectedOutlet?->max_radius_km ?? 8 }} km</div>
                            </div>
                        </div>
                    </label>
                    <label class="neu-radio-card">
                        <div class="flex-gap">
                            <input type="radio" name="pickup_method" value="self_dropoff" {{ old('pickup_method') === 'self_dropoff' ? 'checked' : '' }}>
                            <div>
                                <strong>Antar sendiri ke outlet</strong>
                                <div class="text-muted" style="font-size:0.8rem;">Gratis biaya jemput</div>
                            </div>
                        </div>
                    </label>
                </div>

                <div id="wizard-pickup-details">
                    <div id="wizard-pickup-slot-section" class="neu-grid-2">
                        <div class="neu-field">
                            <label class="neu-label" for="wizard-pickup-date">Tanggal jemput</label>
                            <input id="wizard-pickup-date" type="date" class="neu-input" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" max="{{ now()->addDays(6)->toDateString() }}">
                        </div>
                        <div class="neu-field">
                            <label class="neu-label" for="wizard-pickup-slot">Slot waktu jemput</label>
                            <select id="wizard-pickup-slot" name="pickup_slot_id" class="neu-select">
                                @foreach($pickupSlots as $s)
                                    <option value="{{ $s->id }}" {{ !$s->isAvailable() ? 'disabled' : '' }}>
                                        {{ $s->time_range }} (Sisa {{ $s->remainingQuota() }}/{{ $s->quota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="wizard-address-map-section">
                        @php $primaryAddr = $member->addresses->firstWhere('is_primary', true) ?? $member->addresses->first(); @endphp

                        <div class="neu-field">
                            <div class="flex-between mb-1">
                                <span class="neu-label" style="margin:0;">Pilih alamat penjemputan</span>
                                <a href="{{ route('member.addresses') }}" class="neu-btn neu-btn-ghost neu-btn-xs">Kelola Buku Alamat</a>
                            </div>
                            <div class="neu-addr-option-list" id="wizard-saved-addresses">
                                @foreach($member->addresses as $addr)
                                    @php $isSel = $primaryAddr && $primaryAddr->id === $addr->id; @endphp
                                    <button
                                        type="button"
                                        class="neu-addr-option {{ $isSel ? 'is-selected' : '' }}"
                                        data-addr-card="{{ $addr->id }}"
                                        data-address="{{ $addr->full_address }}"
                                        data-note="{{ $addr->courier_note }}"
                                        data-lat="{{ $addr->latitude }}"
                                        data-lng="{{ $addr->longitude }}"
                                    >
                                        <div class="neu-addr-option-head">
                                            <div class="flex-gap" style="gap:6px;">
                                                <span class="neu-badge neu-badge-slate">{{ $addr->label }}</span>
                                                @if($addr->is_primary)
                                                    <span class="neu-badge neu-badge-sage">Utama</span>
                                                @endif
                                            </div>
                                            <span class="text-muted" style="font-size:0.78rem;">{{ $addr->recipient_name }} · <span class="font-mono">{{ $addr->recipient_phone }}</span></span>
                                        </div>
                                        <div class="neu-addr-option-body">{{ $addr->full_address }}</div>
                                        @if($addr->courier_note)
                                            <div class="neu-addr-option-note">Patokan: {{ $addr->courier_note }}</div>
                                        @endif
                                    </button>
                                @endforeach

                                <button
                                    type="button"
                                    class="neu-addr-option neu-addr-option-custom {{ $member->addresses->isEmpty() ? 'is-selected' : '' }}"
                                    data-addr-card="custom"
                                >
                                    <strong>+ Gunakan Alamat / Titik Lokasi Lain</strong>
                                    <span class="text-muted" style="font-size:0.8rem;">Cari alamat atau arahkan pin peta ke lokasi penjemputan baru.</span>
                                </button>
                            </div>
                        </div>

                        <div class="neu-field" style="position:relative;">
                            <label class="neu-label" for="wizard-map-search">Cari jalan, area, atau kecamatan</label>
                            <div class="neu-inline-group">
                                <input id="wizard-map-search" type="text" class="neu-input" placeholder="Ketik jalan / kelurahan untuk cari titik..." autocomplete="off">
                                <button id="wizard-map-search-btn" type="button" class="neu-btn neu-btn-slate neu-btn-sm">Cari</button>
                                <button id="wizard-map-gps-btn" type="button" class="neu-btn neu-btn-ghost neu-btn-sm">Lokasi Saat Ini</button>
                            </div>
                            <div id="wizard-geo-results" class="neu-geo-results is-hidden" role="listbox" aria-label="Saran lokasi peta"></div>
                        </div>

                        <div class="neu-field">
                            <span class="neu-label">Pinpoint lokasi jemput / antar pada peta</span>
                            <div
                                id="wizard-map-picker"
                                class="neu-map-frame"
                                style="height:260px;"
                                data-map-picker
                                data-center-pin="1"
                                data-outlet-id="{{ $selectedOutlet?->id ?? 1 }}"
                                data-outlet-lat="{{ $selectedOutlet?->latitude ?? -6.7058 }}"
                                data-outlet-lng="{{ $selectedOutlet?->longitude ?? 108.4744 }}"
                                data-radius-km="{{ $selectedOutlet?->max_radius_km ?? 8 }}"
                                data-init-lat="{{ $primaryAddr?->latitude ?? ($selectedOutlet?->latitude ?? -6.7058) }}"
                                data-init-lng="{{ $primaryAddr?->longitude ?? ($selectedOutlet?->longitude ?? 108.4744) }}"
                                data-lat-input="wizard-pickup-lat"
                                data-lng-input="wizard-pickup-lng"
                                data-search-input="wizard-map-search"
                                data-search-btn="wizard-map-search-btn"
                                data-gps-btn="wizard-map-gps-btn"
                                data-results-box="wizard-geo-results"
                                data-address-preview="wizard-pin-preview"
                                data-outlet-select="wiz-outlet"
                                data-status-box="wizard-shipping-status"
                                data-geocode-endpoint="{{ route('api.geocode') }}"
                                data-reverse-endpoint="{{ route('api.reverse-geocode') }}"
                                data-shipping-endpoint="{{ route('api.shipping') }}"
                            ></div>
                            <div id="wizard-pin-preview" class="neu-well-sm mt-2 flex-between is-hidden" style="gap:8px;font-size:0.82rem;">
                                <div style="min-width:0;">
                                    <strong class="text-terracotta" style="display:block;font-size:0.74rem;text-transform:uppercase;letter-spacing:0.04em;">Alamat pada pin peta</strong>
                                    <span data-pin-label class="text-secondary">-</span>
                                </div>
                                <button type="button" class="neu-btn neu-btn-ghost neu-btn-xs" data-apply-wizard-pin>Pakai alamat pin</button>
                            </div>
                            <div id="wizard-shipping-status" class="neu-alert neu-alert-info mt-2" style="margin-bottom:0;">
                                Geser peta untuk mengarahkan pin oranye tepat ke titik jemput Anda.
                            </div>
                        </div>

                        <div class="neu-field">
                            <label class="neu-label" for="wizard-pickup-address">Detail alamat penjemputan / pengantaran kurir</label>
                            <textarea id="wizard-pickup-address" name="pickup_address" class="neu-textarea" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan...">{{ old('pickup_address', $primaryAddr?->full_address ?? '') }}</textarea>
                        </div>

                        <div class="neu-field">
                            <label class="neu-label" for="wizard-pickup-note">Catatan patokan untuk kurir</label>
                            <input id="wizard-pickup-note" type="text" name="pickup_note" class="neu-input" value="{{ old('pickup_note', $primaryAddr?->courier_note ?? '') }}" placeholder="Contoh: Pagar hijau depan warung">
                        </div>

                        <input type="hidden" id="wizard-pickup-lat" name="pickup_lat" value="{{ old('pickup_lat', $primaryAddr?->latitude ?? ($selectedOutlet?->latitude ?? -6.7058)) }}">
                        <input type="hidden" id="wizard-pickup-lng" name="pickup_lng" value="{{ old('pickup_lng', $primaryAddr?->longitude ?? ($selectedOutlet?->longitude ?? 108.4744)) }}">
                    </div>

                    <div id="wizard-self-dropoff-msg" class="neu-alert neu-alert-info is-hidden">
                        Anda memilih antar &amp; ambil sendiri di outlet. Tidak diperlukan alamat penjemputan kurir.
                    </div>
                </div>

                <div id="wizard-step2-hint" class="neu-hint mt-2"></div>
                <div class="flex-between mt-3">
                    <button type="button" class="neu-btn neu-btn-ghost" data-wizard-prev>Kembali</button>
                    <button type="button" class="neu-btn neu-btn-primary" data-wizard-next>Lanjut ke Pengantaran</button>
                </div>
            </div>

            {{-- Step 3: Pengantaran --}}
            <div id="wizard-step-3" class="neu-card is-hidden">
                <h2 style="font-size:1.45rem;margin-bottom:14px;">3. Jadwal pengantaran &amp; catatan</h2>

                <div class="neu-grid-2 mb-3">
                    <label class="neu-radio-card">
                        <div class="flex-gap">
                            <input type="radio" name="return_method" value="delivery_courier" {{ old('return_method', 'delivery_courier') === 'delivery_courier' ? 'checked' : '' }}>
                            <div>
                                <strong>Diantar kurir ke alamat</strong>
                                <div class="text-muted" style="font-size:0.8rem;">Dikirim sesuai jadwal setelah selesai disetrika</div>
                            </div>
                        </div>
                    </label>
                    <label class="neu-radio-card">
                        <div class="flex-gap">
                            <input type="radio" name="return_method" value="self_pickup" {{ old('return_method') === 'self_pickup' ? 'checked' : '' }}>
                            <div>
                                <strong>Ambil sendiri di outlet</strong>
                                <div class="text-muted" style="font-size:0.8rem;">Ambil kapan saja selama jam operasional</div>
                            </div>
                        </div>
                    </label>
                </div>

                <div id="wizard-delivery-details" class="neu-grid-2 mb-3">
                    <div class="neu-field">
                        <label class="neu-label" for="wizard-delivery-date">Perkiraan tanggal antar</label>
                        <input id="wizard-delivery-date" type="date" class="neu-input" value="{{ now()->addDays(2)->toDateString() }}" min="{{ now()->toDateString() }}" max="{{ now()->addDays(6)->toDateString() }}">
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="wizard-delivery-slot">Slot waktu pengantaran</label>
                        <select id="wizard-delivery-slot" name="delivery_slot_id" class="neu-select">
                            @foreach($deliverySlots as $s)
                                <option value="{{ $s->id }}" {{ !$s->isAvailable() ? 'disabled' : '' }}>
                                    {{ $s->time_range }} (Sisa {{ $s->remainingQuota() }}/{{ $s->quota }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="wiz-notes">Catatan khusus cucian (opsional)</label>
                    <textarea id="wiz-notes" name="notes" class="neu-textarea" placeholder="Contoh: Jangan pakai pemutih pada kemeja batik">{{ old('notes', $member->default_laundry_note) }}</textarea>
                </div>

                <div class="flex-between mt-3">
                    <button type="button" class="neu-btn neu-btn-ghost" data-wizard-prev>Kembali</button>
                    <button type="button" class="neu-btn neu-btn-primary" data-wizard-next>Lanjut ke Pembayaran</button>
                </div>
            </div>

            {{-- Step 4: Promo, Poin & Pembayaran --}}
            <div id="wizard-step-4" class="neu-card is-hidden">
                <h2 style="font-size:1.45rem;margin-bottom:14px;">4. Promo, poin &amp; pembayaran</h2>

                <div class="neu-field">
                    <label class="neu-label" for="wiz-voucher">Kode voucher (opsional)</label>
                    <div class="neu-inline-group">
                        <input id="wiz-voucher" type="text" name="voucher_code" class="neu-input font-mono" value="{{ old('voucher_code', request('voucher')) }}" placeholder="Contoh: HEMAT10">
                        <button id="wizard-apply-voucher" type="button" class="neu-btn neu-btn-slate">Terapkan</button>
                    </div>
                    <div id="wizard-voucher-msg" class="neu-hint"></div>
                </div>

                <div class="neu-field">
                    <label class="neu-label" for="wiz-points">Tukar saldo poin (tersedia: <span class="font-mono">{{ $member->points }}</span> poin)</label>
                    <input id="wiz-points" type="number" name="points_to_redeem" class="neu-input font-mono" value="{{ old('points_to_redeem', 0) }}" min="0" max="{{ $member->points }}" step="10">
                    <span class="neu-hint">1 poin = Rp100, ditukar kelipatan 10 poin (maksimal 50% total tagihan).</span>
                </div>

                <div id="wizard-dp-notice" class="neu-alert neu-alert-warning is-hidden">
                    Pesanan pertama dengan nominal besar memerlukan pembayaran di muka / DP sebelum diproses.
                </div>

                <div class="neu-field">
                    <span class="neu-label">Pilih metode pembayaran</span>
                    <div class="neu-grid-2">
                        @foreach([
                            'qris' => ['label' => 'QRIS Instant', 'sub' => 'Semua e-wallet & m-banking'],
                            'va_bca' => ['label' => 'Virtual Account Bank', 'sub' => 'BCA, Mandiri, BNI, BRI, Permata, CIMB, BSI'],
                            'ewallet' => ['label' => 'E-Wallet & PayLater', 'sub' => 'GoPay, ShopeePay, Akulaku, Kredivo'],
                            'bank_transfer' => ['label' => 'Minimarket & Transfer Bank', 'sub' => 'Alfamart, Indomaret, transfer manual'],
                            'cod' => ['label' => 'COD saat kurir antar', 'sub' => 'Bayar tunai langsung ke kurir'],
                            'cash' => ['label' => 'Tunai saat ambil di outlet', 'sub' => 'Bayar langsung di kasir outlet'],
                        ] as $val => $pm)
                            <label class="neu-pay-option">
                                <input type="radio" name="payment_method" value="{{ $val }}" {{ old('payment_method', 'qris') === $val ? 'checked' : '' }}>
                                @include('partials.payment-logo', ['code' => $val])
                                <span style="min-width:0;flex:1;">
                                    <strong style="display:block;font-size:0.9rem;line-height:1.25;">{{ $pm['label'] }}</strong>
                                    <span class="text-muted" style="display:block;font-size:0.74rem;line-height:1.3;">{{ $pm['sub'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex-between mt-3">
                    <button type="button" class="neu-btn neu-btn-ghost" data-wizard-prev>Kembali</button>
                    <button type="submit" class="neu-btn neu-btn-sage" data-wizard-submit>Konfirmasi &amp; Buat Pesanan</button>
                </div>
            </div>
        </div>

        {{-- Live Sticky Price Breakdown --}}
        <aside class="neu-card neu-sticky-aside">
            <h2 style="font-size:1.38rem;margin-bottom:14px;">Ringkasan harga</h2>

            <div style="display:flex;flex-direction:column;gap:9px;font-size:0.9rem;">
                <div class="flex-between"><span id="sum-service-label" class="text-secondary">Layanan</span><strong id="sum-service-sub" class="font-mono">-</strong></div>
                <div class="flex-between"><span class="text-secondary">Tambahan</span><strong id="sum-addons" class="font-mono">Rp0</strong></div>
                <div class="flex-between"><span class="text-secondary">Ongkir jemput/antar</span><strong id="sum-shipping" class="font-mono">Rp0</strong></div>
                <div class="flex-between text-sage"><span>Diskon member {{ $member->memberLevel?->name }}</span><strong id="sum-member-disc" class="font-mono">-Rp0</strong></div>
                <div class="flex-between text-sage"><span>Promo otomatis</span><strong id="sum-auto-promo" class="font-mono">-Rp0</strong></div>
                <div class="flex-between text-sage"><span>Diskon voucher</span><strong id="sum-voucher" class="font-mono">-Rp0</strong></div>
                <div class="flex-between text-sage"><span>Tukar poin</span><strong id="sum-points" class="font-mono">-Rp0</strong></div>
            </div>

            <div class="neu-ticket-divider"></div>

            <div class="flex-between">
                <strong>Perkiraan total</strong>
                <strong id="sum-total" class="font-mono text-terracotta" style="font-size:1.45rem;">-</strong>
            </div>

            <p class="neu-hint mt-2">
                Harga final mengikuti hasil timbangan di outlet. Anda akan mendapat notifikasi jika ada selisih lebih dari 20%.
            </p>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/map-picker.js') }}"></script>
<script src="{{ asset('js/order-wizard.js') }}"></script>
@endpush
