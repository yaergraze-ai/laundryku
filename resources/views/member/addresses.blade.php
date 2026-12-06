@extends('layouts.member')
@section('title', 'Buku Alamat — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Buku alamat</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Kelola hingga 5 alamat dengan pinpoint peta akurat agar penjemputan kurir dan ongkir presisi.</p>
</div>

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:14px;">
        @forelse($addresses as $addr)
            <article class="neu-card neu-shopee-addr-card {{ $addr->is_primary ? 'is-primary' : '' }}">
                <div class="neu-shopee-addr-head">
                    <div class="neu-shopee-addr-ident">
                        <strong>{{ $addr->recipient_name }}</strong>
                        <span class="text-muted" aria-hidden="true">|</span>
                        <span class="font-mono text-secondary" style="font-size:0.86rem;">{{ $addr->recipient_phone }}</span>
                    </div>
                    <div class="flex-gap" style="gap:6px;">
                        <span class="neu-badge neu-badge-slate">{{ $addr->label }}</span>
                        @if($addr->is_primary)
                            <span class="neu-badge neu-badge-sage">Utama</span>
                        @endif
                    </div>
                </div>

                <div class="text-primary" style="font-size:0.92rem;line-height:1.5;">{{ $addr->full_address }}</div>

                @if($addr->courier_note)
                    <div class="text-muted" style="font-size:0.82rem;">Patokan kurir: {{ $addr->courier_note }}</div>
                @endif

                <div class="neu-shopee-addr-meta">
                    <span class="neu-pin-pill">
                        @include('partials.icon', ['name' => 'map-pin', 'size' => 13])
                        Pin peta tersimpan ({{ number_format((float) $addr->latitude, 4) }}, {{ number_format((float) $addr->longitude, 4) }})
                    </span>
                </div>

                <div class="neu-shopee-addr-actions">
                    <a href="{{ route('member.addresses', ['edit' => $addr->id]) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Ubah</a>
                    @if(!$addr->is_primary)
                        <form method="POST" action="{{ route('member.addresses.primary', $addr) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Jadikan Utama</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('member.addresses.destroy', $addr) }}" style="margin:0;" data-confirm="Hapus alamat ini?">
                        @csrf @method('DELETE')
                        <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Hapus</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="neu-card">
                <p class="text-secondary" style="margin:0;">Belum ada alamat tersimpan. Tambahkan alamat pertama Anda di sebelah.</p>
            </div>
        @endforelse
    </div>

    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.38rem;margin:0;">{{ $editingAddress ? 'Ubah alamat tersimpan' : 'Tambah alamat baru' }}</h2>
            @if($editingAddress)
                <a href="{{ route('member.addresses') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Batal ubah</a>
            @endif
        </div>

        <form
            method="POST"
            action="{{ $editingAddress ? route('member.addresses.update', $editingAddress) : route('member.addresses.store') }}"
            data-shopee-address-editor
            data-is-editing="{{ $editingAddress ? '1' : '0' }}"
        >
            @csrf
            @if($editingAddress) @method('PUT') @endif

            {{-- Section 1: Kontak --}}
            <div class="neu-addr-section-title">Kontak</div>
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="addr-rec">Nama lengkap penerima</label>
                    <input id="addr-rec" type="text" name="recipient_name" class="neu-input" value="{{ old('recipient_name', $editingAddress?->recipient_name ?? $member->name) }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="addr-phone">Nomor WhatsApp</label>
                    <input id="addr-phone" type="text" name="recipient_phone" class="neu-input font-mono" value="{{ old('recipient_phone', $editingAddress?->recipient_phone ?? $member->phone) }}" required>
                </div>
            </div>

            {{-- Section 2: Alamat & Pinpoint Peta --}}
            <div class="neu-addr-section-title mt-2">Alamat &amp; Pinpoint Peta</div>

            @php
                $initLat = old('latitude', $editingAddress?->latitude ?? $outlet?->latitude ?? -6.7058);
                $initLng = old('longitude', $editingAddress?->longitude ?? $outlet?->longitude ?? 108.4744);
            @endphp
            <input type="hidden" id="addr-lat" name="latitude" value="{{ $initLat }}">
            <input type="hidden" id="addr-lng" name="longitude" value="{{ $initLng }}">

            <div class="neu-field" style="position:relative;">
                <label class="neu-label" for="addr-map-search">Cari jalan, area, atau kecamatan</label>
                <div class="neu-inline-group">
                    <input id="addr-map-search" type="text" class="neu-input" placeholder="Ketik jalan, kelurahan, atau kecamatan..." autocomplete="off">
                    <button id="addr-map-search-btn" type="button" class="neu-btn neu-btn-slate neu-btn-sm">Cari</button>
                    <button id="addr-map-gps-btn" type="button" class="neu-btn neu-btn-ghost neu-btn-sm" title="Gunakan posisi GPS saat ini">Lokasi Saat Ini</button>
                </div>
                <div id="addr-geo-results" class="neu-geo-results is-hidden" role="listbox" aria-label="Hasil pencarian lokasi"></div>
            </div>

            <div class="neu-field">
                <div
                    class="neu-map-frame"
                    style="height:250px;"
                    data-map-picker
                    data-center-pin="1"
                    data-outlet-id="{{ $outlet?->id ?? 1 }}"
                    data-outlet-lat="{{ $outlet?->latitude ?? -6.7058 }}"
                    data-outlet-lng="{{ $outlet?->longitude ?? 108.4744 }}"
                    data-init-lat="{{ $initLat }}"
                    data-init-lng="{{ $initLng }}"
                    data-radius-km="{{ $outlet?->max_radius_km ?? 8 }}"
                    data-lat-input="addr-lat"
                    data-lng-input="addr-lng"
                    data-search-input="addr-map-search"
                    data-search-btn="addr-map-search-btn"
                    data-gps-btn="addr-map-gps-btn"
                    data-results-box="addr-geo-results"
                    data-address-preview="addr-pin-preview"
                    data-status-box="addr-map-status"
                    data-geocode-endpoint="{{ route('api.geocode') }}"
                    data-reverse-endpoint="{{ route('api.reverse-geocode') }}"
                    data-shipping-endpoint="{{ route('api.shipping') }}"
                ></div>
                <span class="neu-hint">Geser peta untuk mengarahkan pin oranye tepat ke titik rumah/lokasi Anda.</span>

                <div id="addr-pin-preview" class="neu-well-sm mt-2 flex-between is-hidden" style="gap:8px;font-size:0.82rem;">
                    <div style="min-width:0;">
                        <strong class="text-terracotta" style="display:block;font-size:0.74rem;text-transform:uppercase;letter-spacing:0.04em;">Lokasi terpilih pada pin</strong>
                        <span data-pin-label class="text-secondary">-</span>
                    </div>
                    <button type="button" class="neu-btn neu-btn-ghost neu-btn-xs" data-apply-pin-address>Pakai alamat pin</button>
                </div>

                <div id="addr-map-status" class="neu-alert neu-alert-info mt-2" style="margin-bottom:0;">Geser atau ketuk peta untuk memeriksa jangkauan radius outlet.</div>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="addr-provinsi">Provinsi</label>
                    <input id="addr-provinsi" type="text" class="neu-input" value="Jawa Barat" list="addr-provinsi-list" placeholder="Provinsi">
                    <datalist id="addr-provinsi-list">
                        <option value="Jawa Barat">
                        <option value="DKI Jakarta">
                        <option value="Banten">
                        <option value="Jawa Tengah">
                    </datalist>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="addr-kota">Kota / Kabupaten</label>
                    <input id="addr-kota" type="text" class="neu-input" list="addr-kota-list" placeholder="Contoh: Kab. Cirebon">
                    <datalist id="addr-kota-list">
                        <option value="Kab. Cirebon">
                        <option value="Kota Cirebon">
                        <option value="Kab. Indramayu">
                        <option value="Kab. Kuningan">
                        <option value="Kab. Majalengka">
                    </datalist>
                </div>
            </div>

            <div class="neu-grid-3">
                <div class="neu-field">
                    <label class="neu-label" for="addr-kecamatan">Kecamatan</label>
                    <input id="addr-kecamatan" type="text" class="neu-input" list="addr-kecamatan-list" placeholder="Plumbon">
                    <datalist id="addr-kecamatan-list">
                        <option value="Plumbon">
                        <option value="Kesambi">
                        <option value="Kedawung">
                        <option value="Weru">
                        <option value="Tengah Tani">
                        <option value="Palimanan">
                        <option value="Sumber">
                        <option value="Harjamukti">
                        <option value="Kejaksan">
                        <option value="Talun">
                    </datalist>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="addr-kelurahan">Kelurahan / Desa</label>
                    <input id="addr-kelurahan" type="text" class="neu-input" placeholder="Karangmulya">
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="addr-kodepos">Kode Pos</label>
                    <input id="addr-kodepos" type="text" class="neu-input font-mono" maxlength="10" placeholder="45155">
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-street">Nama Jalan, Gedung, No. Rumah</label>
                <input id="addr-street" type="text" class="neu-input" placeholder="Contoh: Jl. Melati No. 12, Blok C2">
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-full">Alamat lengkap tersimpan</label>
                <textarea id="addr-full" name="full_address" class="neu-textarea" required>{{ old('full_address', $editingAddress?->full_address) }}</textarea>
                <span class="neu-hint">Otomatis dirangkai dari area di atas atau dapat disunting langsung.</span>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-note">Detail Lainnya / Patokan Kurir (Blok / Unit / Pagar)</label>
                <input id="addr-note" type="text" name="courier_note" class="neu-input" value="{{ old('courier_note', $editingAddress?->courier_note) }}" placeholder="Contoh: Pagar hijau, lantai 2, titip satpam">
            </div>

            {{-- Section 3: Pengaturan --}}
            <div class="neu-addr-section-title mt-2">Pengaturan</div>
            <div class="neu-field">
                <label class="neu-label" for="addr-label">Tandai Sebagai</label>
                <div class="neu-label-chips mb-2">
                    <button type="button" class="neu-filter-chip" data-label-chip="Rumah">Rumah</button>
                    <button type="button" class="neu-filter-chip" data-label-chip="Kantor">Kantor</button>
                    <button type="button" class="neu-filter-chip" data-label-chip="Kos">Kos</button>
                </div>
                <input id="addr-label" type="text" name="label" class="neu-input" value="{{ old('label', $editingAddress?->label ?? 'Rumah') }}" placeholder="Atau tulis label kustom" required>
            </div>

            <label class="neu-chip-check mb-3">
                <input type="checkbox" name="is_primary" value="1" {{ old('is_primary', $editingAddress?->is_primary) ? 'checked' : '' }}>
                Atur sebagai Alamat Utama
            </label>

            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">{{ $editingAddress ? 'Simpan Perubahan Alamat' : 'Simpan Alamat' }}</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/map-picker.js') }}"></script>
@endpush
