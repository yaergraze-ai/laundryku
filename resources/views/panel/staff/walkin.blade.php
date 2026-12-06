@extends('layouts.panel')
@section('title', 'Terima Cucian Walk-in — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Terima cucian walk-in</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Catat pesanan pelanggan yang datang langsung ke {{ $outlet->name }} dan cetak label tiket 58 mm.</p>
</div>

<div class="neu-split-8-4">
    <div class="neu-card">
        <form id="walkin-form" method="POST" action="{{ route('panel.walkin.store') }}" data-search-url="{{ route('panel.walkin.members') }}">
            @csrf
            <input type="hidden" id="walkin-member-id" name="member_id" value="{{ old('member_id') }}">

            <div class="neu-field">
                <label class="neu-label" for="walkin-member-search">Cari member (opsional)</label>
                <input id="walkin-member-search" type="text" class="neu-input" placeholder="Ketik nomor WhatsApp atau nama member...">
                <div id="walkin-member-results" class="flex-gap mt-2"></div>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="walkin-cust-name">Nama pelanggan</label>
                    <input id="walkin-cust-name" type="text" name="customer_name" class="neu-input" value="{{ old('customer_name') }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="walkin-cust-phone">Nomor WhatsApp</label>
                    <input id="walkin-cust-phone" type="text" name="customer_phone" class="neu-input font-mono" value="{{ old('customer_phone') }}" required>
                </div>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="walkin-service">Layanan</label>
                    <select id="walkin-service" name="service_id" class="neu-select">
                        @foreach($services as $svc)
                            <option value="{{ $svc->id }}" data-price="{{ $svc->price }}" data-min="{{ $svc->min_qty }}" data-unit="{{ $svc->unit }}">
                                {{ $svc->name }} (Rp{{ number_format($svc->price, 0, ',', '.') }}/{{ $svc->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="walkin-weight">Berat / jumlah timbangan</label>
                    <input id="walkin-weight" type="number" name="weight_qty" step="0.5" min="0.5" class="neu-input font-mono" value="{{ old('weight_qty', 3) }}" required>
                </div>
            </div>

            <div class="neu-field">
                <span class="neu-label">Tambahan</span>
                <div class="flex-gap">
                    @foreach($addons as $ad)
                        <label class="neu-chip-check">
                            <input type="checkbox" name="addon_ids[]" value="{{ $ad->id }}" data-price="{{ $ad->price }}" data-type="{{ $ad->charge_type }}">
                            {{ $ad->name }} (+Rp{{ number_format($ad->price, 0, ',', '.') }})
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="neu-field">
                <span class="neu-label">Metode pengembalian cucian</span>
                <div class="neu-grid-2">
                    <label class="neu-radio-card">
                        <span class="flex-gap">
                            <input type="radio" name="return_method" value="self_pickup" {{ old('return_method', 'self_pickup') === 'self_pickup' ? 'checked' : '' }}>
                            <span><strong>Ambil sendiri di outlet</strong></span>
                        </span>
                    </label>
                    <label class="neu-radio-card">
                        <span class="flex-gap">
                            <input type="radio" name="return_method" value="delivery_courier" {{ old('return_method') === 'delivery_courier' ? 'checked' : '' }}>
                            <span><strong>Antar kurir (+ongkir terdekat)</strong></span>
                        </span>
                    </label>
                </div>
            </div>

            <div id="walkin-delivery-fields" class="neu-grid-2 {{ old('return_method') === 'delivery_courier' ? '' : 'is-hidden' }}">
                <div class="neu-field">
                    <label class="neu-label" for="walkin-address">Alamat pengantaran kurir</label>
                    <input id="walkin-address" type="text" name="pickup_address" class="neu-input" value="{{ old('pickup_address') }}" placeholder="Contoh: Jl. Melati No. 12, Plumbon">
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="walkin-delivery-note">Patokan untuk kurir (opsional)</label>
                    <input id="walkin-delivery-note" type="text" name="pickup_note" class="neu-input" value="{{ old('pickup_note') }}" placeholder="Contoh: Pagar hijau depan warung">
                </div>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="walkin-voucher">Kode voucher (opsional)</label>
                    <input id="walkin-voucher" type="text" name="voucher_code" class="neu-input font-mono" value="{{ old('voucher_code') }}">
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="walkin-manual-disc">Diskon manual (Rp, tercatat di audit log)</label>
                    <input id="walkin-manual-disc" type="number" name="manual_discount" min="0" class="neu-input font-mono" value="{{ old('manual_discount', 0) }}">
                </div>
            </div>

            <label class="neu-chip-check mb-3">
                <input type="checkbox" name="mark_paid" value="1" checked>
                Langsung tandai lunas (tunai)
            </label>

            <button type="submit" class="neu-btn neu-btn-primary">Simpan dan cetak label 58mm</button>
        </form>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.35rem;margin-bottom:12px;">Ringkasan estimasi kasir</h2>
        <div class="flex-between mb-2">
            <span id="wi-sum-label" class="text-secondary">Layanan terpilih</span>
            <strong id="wi-sum-sub" class="font-mono">-</strong>
        </div>
        <div class="flex-between mb-2">
            <span class="text-secondary">Tambahan</span>
            <strong id="wi-sum-addon" class="font-mono">Rp0</strong>
        </div>
        <div class="flex-between text-sage mb-2">
            <span>Diskon manual</span>
            <strong id="wi-sum-disc" class="font-mono">-Rp0</strong>
        </div>
        <div class="neu-ticket-divider"></div>
        <div class="flex-between">
            <strong>Estimasi Total</strong>
            <strong id="wi-sum-total" class="font-mono text-terracotta" style="font-size:1.35rem;">-</strong>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/walkin.js') }}"></script>
@endpush
