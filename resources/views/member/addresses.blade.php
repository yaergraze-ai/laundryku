@extends('layouts.member')
@section('title', 'Buku Alamat — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Buku alamat</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Simpan hingga 5 alamat dengan pin lokasi agar penjemputan dan ongkir akurat.</p>
</div>

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:14px;">
        @forelse($addresses as $addr)
            <div class="neu-card">
                <div class="flex-between mb-1">
                    <div class="flex-gap">
                        <strong style="font-size:1.1rem;">{{ $addr->label }}</strong>
                        @if($addr->is_primary)
                            <span class="neu-badge neu-badge-sage">Utama</span>
                        @endif
                    </div>
                    <div class="flex-gap">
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
                </div>
                <div class="text-secondary" style="font-size:0.9rem;">{{ $addr->recipient_name }} · <span class="font-mono">{{ $addr->recipient_phone }}</span></div>
                <div class="mt-1" style="font-size:0.92rem;">{{ $addr->full_address }}</div>
                @if($addr->courier_note)
                    <div class="text-muted mt-1" style="font-size:0.82rem;">Catatan: {{ $addr->courier_note }}</div>
                @endif
            </div>
        @empty
            <div class="neu-card"><p class="text-secondary" style="margin:0;">Belum ada alamat tersimpan.</p></div>
        @endforelse
    </div>

    <div class="neu-card">
        <div class="flex-between mb-3">
            <h2 style="font-size:1.38rem;margin:0;">{{ $editingAddress ? 'Ubah alamat tersimpan' : 'Tambah alamat baru' }}</h2>
            @if($editingAddress)
                <a href="{{ route('member.addresses') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Batal ubah</a>
            @endif
        </div>
        <form method="POST" action="{{ $editingAddress ? route('member.addresses.update', $editingAddress) : route('member.addresses.store') }}">
            @csrf
            @if($editingAddress) @method('PUT') @endif
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="addr-label">Label alamat</label>
                    <input id="addr-label" type="text" name="label" class="neu-input" value="{{ old('label', $editingAddress?->label ?? 'Rumah') }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="addr-phone">WhatsApp penerima</label>
                    <input id="addr-phone" type="text" name="recipient_phone" class="neu-input font-mono" value="{{ old('recipient_phone', $editingAddress?->recipient_phone ?? $member->phone) }}" required>
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-rec">Nama penerima</label>
                <input id="addr-rec" type="text" name="recipient_name" class="neu-input" value="{{ old('recipient_name', $editingAddress?->recipient_name ?? $member->name) }}" required>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-full">Alamat lengkap</label>
                <textarea id="addr-full" name="full_address" class="neu-textarea" required>{{ old('full_address', $editingAddress?->full_address) }}</textarea>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="addr-note">Catatan patokan untuk kurir</label>
                <input id="addr-note" type="text" name="courier_note" class="neu-input" value="{{ old('courier_note', $editingAddress?->courier_note) }}" placeholder="Contoh: Pagar hijau, lantai 2, titip satpam">
            </div>

            @php
                $initLat = old('latitude', $editingAddress?->latitude ?? $outlet?->latitude ?? -6.7058);
                $initLng = old('longitude', $editingAddress?->longitude ?? $outlet?->longitude ?? 108.4744);
            @endphp
            <input type="hidden" id="addr-lat" name="latitude" value="{{ $initLat }}">
            <input type="hidden" id="addr-lng" name="longitude" value="{{ $initLng }}">

            <div class="neu-field">
                <label class="neu-label" for="addr-map-search">Pin lokasi di peta</label>
                <div class="flex-gap mb-2" style="flex-wrap:nowrap;">
                    <input id="addr-map-search" type="text" class="neu-input" placeholder="Cari jalan / kelurahan...">
                    <button id="addr-map-search-btn" type="button" class="neu-btn neu-btn-slate neu-btn-sm">Cari</button>
                </div>
                <div
                    class="neu-map-frame"
                    style="height:240px;"
                    data-map-picker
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
                    data-status-box="addr-map-status"
                    data-geocode-endpoint="{{ route('api.geocode') }}"
                    data-shipping-endpoint="{{ route('api.shipping') }}"
                ></div>
                <div id="addr-map-status" class="neu-alert neu-alert-info mt-2" style="margin-bottom:0;">Klik titik pada peta untuk menyimpan koordinat alamat.</div>
            </div>

            <label class="neu-chip-check mb-3">
                <input type="checkbox" name="is_primary" value="1" {{ old('is_primary', $editingAddress?->is_primary) ? 'checked' : '' }}>
                Jadikan alamat utama
            </label>

            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">{{ $editingAddress ? 'Simpan Perubahan Alamat' : 'Simpan Alamat' }}</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/map-picker.js') }}"></script>
@endpush
