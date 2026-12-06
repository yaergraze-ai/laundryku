@extends('layouts.panel')
@section('title', 'Kelola Outlet — Superadmin LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Kelola outlet</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Atur lokasi koordinat, jam buka, radius jemput, dan rekening bank tiap cabang outlet.</p>
</div>

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:16px;">
        @foreach($outlets as $o)
            <div class="neu-card">
                <div class="flex-between mb-2">
                    <div>
                        <strong style="font-size:1.15rem;">{{ $o->name }}</strong>
                        <span class="neu-badge neu-badge-slate font-mono">{{ $o->code }}</span>
                    </div>
                    <span class="neu-badge {{ $o->is_active ? 'neu-badge-sage' : 'neu-badge-rust' }}">
                        {{ $o->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <p class="text-secondary mb-2" style="font-size:0.88rem;">{{ $o->address }}</p>
                <div class="text-muted mb-3" style="font-size:0.82rem;">
                    Buka {{ $o->open_time }}-{{ $o->close_time }} · Radius {{ $o->max_radius_km }} km · {{ $o->bank_name }} <span class="font-mono">{{ $o->bank_account_number }}</span> · {{ $o->orders_count }} pesanan
                </div>

                <form method="POST" action="{{ route('panel.superadmin.outlets.update', $o) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="address" value="{{ $o->address }}">
                    <input type="hidden" name="latitude" value="{{ $o->latitude }}">
                    <input type="hidden" name="longitude" value="{{ $o->longitude }}">
                    <input type="hidden" name="whatsapp" value="{{ $o->whatsapp }}">
                    <input type="hidden" name="bank_name" value="{{ $o->bank_name }}">
                    <input type="hidden" name="bank_account_number" value="{{ $o->bank_account_number }}">
                    <input type="hidden" name="bank_account_holder" value="{{ $o->bank_account_holder }}">
                    <div class="flex-gap">
                        <input type="text" name="name" value="{{ $o->name }}" class="neu-input" style="max-width:190px;min-height:36px;padding:6px 10px;" aria-label="Nama outlet">
                        <input type="number" step="0.5" name="max_radius_km" value="{{ $o->max_radius_km }}" class="neu-input font-mono" style="width:82px;min-height:36px;padding:6px 10px;" aria-label="Radius">
                        <input type="text" name="open_time" value="{{ $o->open_time }}" class="neu-input font-mono" style="width:78px;min-height:36px;padding:6px 10px;" aria-label="Jam buka">
                        <input type="text" name="close_time" value="{{ $o->close_time }}" class="neu-input font-mono" style="width:78px;min-height:36px;padding:6px 10px;" aria-label="Jam tutup">
                        <label class="neu-chip-check" style="padding:5px 10px;font-size:0.78rem;">
                            <input type="checkbox" name="is_active" value="1" {{ $o->is_active ? 'checked' : '' }}> Aktif
                        </label>
                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Simpan</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:12px;">Tambah outlet baru</h2>
        <form method="POST" action="{{ route('panel.superadmin.outlets.store') }}">
            @csrf
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="out-code">Kode outlet</label>
                    <input id="out-code" type="text" name="code" class="neu-input font-mono" placeholder="SLW" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="out-name">Nama outlet</label>
                    <input id="out-name" type="text" name="name" class="neu-input" placeholder="Outlet Sumber" required>
                </div>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="out-addr">Alamat lengkap</label>
                <textarea id="out-addr" name="address" class="neu-textarea" required></textarea>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field"><label class="neu-label" for="out-lat">Latitude</label><input id="out-lat" type="number" step="0.0001" name="latitude" class="neu-input font-mono" value="-6.7058" required></div>
                <div class="neu-field"><label class="neu-label" for="out-lng">Longitude</label><input id="out-lng" type="number" step="0.0001" name="longitude" class="neu-input font-mono" value="108.4744" required></div>
                <div class="neu-field"><label class="neu-label" for="out-rad">Radius (km)</label><input id="out-rad" type="number" step="0.5" name="max_radius_km" class="neu-input font-mono" value="8" required></div>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field"><label class="neu-label" for="out-wa">WhatsApp</label><input id="out-wa" type="text" name="whatsapp" class="neu-input font-mono" required></div>
                <div class="neu-field"><label class="neu-label" for="out-open">Buka</label><input id="out-open" type="text" name="open_time" class="neu-input font-mono" value="07:00" required></div>
                <div class="neu-field"><label class="neu-label" for="out-close">Tutup</label><input id="out-close" type="text" name="close_time" class="neu-input font-mono" value="21:00" required></div>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field"><label class="neu-label" for="out-bank">Bank</label><input id="out-bank" type="text" name="bank_name" class="neu-input" value="BCA" required></div>
                <div class="neu-field"><label class="neu-label" for="out-rek">No. rekening</label><input id="out-rek" type="text" name="bank_account_number" class="neu-input font-mono"></div>
                <div class="neu-field"><label class="neu-label" for="out-an">Atas nama</label><input id="out-an" type="text" name="bank_account_holder" class="neu-input"></div>
            </div>
            <label class="neu-chip-check mb-3"><input type="checkbox" name="is_active" value="1" checked> Outlet aktif</label>
            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan outlet</button>
        </form>
    </div>
</div>
@endsection
