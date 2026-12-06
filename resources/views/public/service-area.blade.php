@extends('layouts.public')
@section('title', 'Area Layanan & Cek Ongkir — LaundryKu')

@section('content')
<section class="neu-section-sm">
    <div class="neu-container">
        <h1 style="font-size:2.1rem;margin-bottom:6px;">Area layanan dan cek ongkir</h1>
        <p class="text-secondary mb-3">Klik lokasi Anda pada peta atau cari nama jalan untuk mengetahui jarak dan tarif penjemputan.</p>

        <div class="neu-split-7-5">
            <div style="display:flex;flex-direction:column;gap:20px;">
                <div class="neu-card">
                    <div class="neu-field">
                        <label class="neu-label" for="area-outlet-select">Outlet layanan</label>
                        <select id="area-outlet-select" class="neu-select">
                            @foreach($outlets as $o)
                                <option value="{{ $o->id }}" data-lat="{{ $o->latitude }}" data-lng="{{ $o->longitude }}" data-radius="{{ $o->max_radius_km }}">
                                    {{ $o->name }} (Radius {{ $o->max_radius_km }} km)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="neu-field mb-1">
                        <label class="neu-label" for="area-search-input">Cari alamat atau kelurahan</label>
                        <div class="neu-inline-group">
                            <input id="area-search-input" type="text" class="neu-input" placeholder="Contoh: Plumbon, Karangmulya, Weru">
                            <button id="area-search-btn" type="button" class="neu-btn neu-btn-slate">Cari</button>
                        </div>
                        <span class="neu-hint">Anda juga dapat langsung menekan titik mana saja pada peta.</span>
                    </div>
                    <div id="area-shipping-status" class="neu-alert neu-alert-info mt-2" style="margin-bottom:0;">
                        Klik lokasi pada peta untuk menghitung jarak dan tarif ongkir otomatis.
                    </div>
                </div>

                <div class="neu-card">
                    <h2 style="font-size:1.35rem;margin-bottom:10px;">Daftar tarif jarak</h2>
                    <div class="neu-row-list">
                        @foreach($tiers as $range => $price)
                            <div class="neu-row-item">
                                <strong>{{ $range }}</strong>
                                <span class="font-mono text-terracotta" style="font-weight:700;">Rp{{ number_format($price, 0, ',', '.') }} / jalan</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="neu-card">
                <div
                    class="neu-map-frame"
                    data-map-picker
                    data-outlet-id="{{ $primaryOutlet?->id ?? 1 }}"
                    data-outlet-lat="{{ $primaryOutlet?->latitude ?? -6.7058 }}"
                    data-outlet-lng="{{ $primaryOutlet?->longitude ?? 108.4744 }}"
                    data-radius-km="{{ $primaryOutlet?->max_radius_km ?? 8 }}"
                    data-outlet-select="area-outlet-select"
                    data-search-input="area-search-input"
                    data-search-btn="area-search-btn"
                    data-status-box="area-shipping-status"
                    data-geocode-endpoint="{{ route('api.geocode') }}"
                    data-shipping-endpoint="{{ route('api.shipping') }}"
                ></div>
                <p class="neu-hint mt-2">
                    Outlet: {{ $primaryOutlet?->name }} ({{ $primaryOutlet?->address }}). Lingkaran putus-putus menunjukkan batas radius {{ $primaryOutlet?->max_radius_km ?? 8 }} km.
                </p>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/map-picker.js') }}"></script>
@endpush
