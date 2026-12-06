@extends('layouts.panel')
@section('title', 'Kelola Layanan & Add-on — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Kelola layanan dan harga</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Perubahan harga tidak memengaruhi pesanan lama karena harga disalin pada setiap tiket.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-table-wrap">
        <table class="neu-table">
            <thead>
                <tr>
                    <th>Kode &amp; Layanan</th>
                    <th>Harga</th>
                    <th>Durasi</th>
                    <th>Ubah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($services as $svc)
                    <tr>
                        <td>
                            <span class="font-mono text-muted" style="font-size:0.78rem;">{{ $svc->code }}</span>
                            <div><strong>{{ $svc->name }}</strong></div>
                        </td>
                        <td colspan="3">
                            <form method="POST" action="{{ route('panel.services.update', $svc) }}" class="flex-gap" style="margin:0;">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $svc->name }}">
                                <input type="number" name="price" value="{{ $svc->price }}" class="neu-input font-mono" style="width:110px;min-height:36px;padding:6px 10px;" aria-label="Harga">
                                <input type="number" name="estimated_hours" value="{{ $svc->estimated_hours }}" class="neu-input font-mono" style="width:72px;min-height:36px;padding:6px 10px;" aria-label="Jam">
                                <input type="hidden" name="min_qty" value="{{ $svc->min_qty }}">
                                <label class="neu-chip-check" style="padding:5px 10px;font-size:0.78rem;">
                                    <input type="checkbox" name="is_active" value="1" {{ $svc->is_active ? 'checked' : '' }}> Aktif
                                </label>
                                <label class="neu-chip-check" style="padding:5px 10px;font-size:0.78rem;">
                                    <input type="checkbox" name="is_recommended" value="1" {{ $svc->is_recommended ? 'checked' : '' }}> Rekomendasi
                                </label>
                                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="neu-card">
            <h2 style="font-size:1.3rem;margin-bottom:12px;">Tambah layanan</h2>
            <form method="POST" action="{{ route('panel.services.store') }}">
                @csrf
                <div class="neu-grid-2">
                    <div class="neu-field">
                        <label class="neu-label" for="svc-code">Kode</label>
                        <input id="svc-code" type="text" name="code" class="neu-input font-mono" placeholder="KIL-PRM" required>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="svc-unit">Satuan</label>
                        <select id="svc-unit" name="unit" class="neu-select">
                            <option value="kg">kg</option>
                            <option value="pcs">pcs</option>
                            <option value="pasang">pasang</option>
                        </select>
                    </div>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="svc-name">Nama layanan</label>
                    <input id="svc-name" type="text" name="name" class="neu-input" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="svc-desc">Keterangan</label>
                    <input id="svc-desc" type="text" name="description" class="neu-input">
                </div>
                <div class="neu-grid-3">
                    <div class="neu-field">
                        <label class="neu-label" for="svc-price">Harga (Rp)</label>
                        <input id="svc-price" type="number" name="price" class="neu-input font-mono" value="7000" required>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="svc-min">Min. qty</label>
                        <input id="svc-min" type="number" name="min_qty" class="neu-input font-mono" value="3" required>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="svc-hrs">Jam selesai</label>
                        <input id="svc-hrs" type="number" name="estimated_hours" class="neu-input font-mono" value="48" required>
                    </div>
                </div>
                <div class="flex-gap mb-3">
                    <label class="neu-chip-check"><input type="checkbox" name="is_pickup_available" value="1" checked> Bisa dijemput</label>
                    <label class="neu-chip-check"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                </div>
                <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan layanan</button>
            </form>
        </div>

        <div class="neu-card">
            <h2 style="font-size:1.3rem;margin-bottom:12px;">Add-on layanan</h2>
            @foreach($addons as $ad)
                <div class="neu-well-sm flex-between mb-2">
                    <div>
                        <strong>{{ $ad->name }}</strong>
                        <div class="text-muted font-mono" style="font-size:0.8rem;">Rp{{ number_format($ad->price, 0, ',', '.') }} / {{ $ad->charge_type }}</div>
                    </div>
                    <form method="POST" action="{{ route('panel.addons.toggle', $ad) }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-sm {{ $ad->is_active ? 'neu-btn-sage' : 'neu-btn-ghost' }}">{{ $ad->is_active ? 'Aktif' : 'Nonaktif' }}</button>
                    </form>
                </div>
            @endforeach

            <form method="POST" action="{{ route('panel.addons.store') }}" class="mt-3">
                @csrf
                <div class="neu-field">
                    <label class="neu-label" for="ad-name">Nama add-on baru</label>
                    <input id="ad-name" type="text" name="name" class="neu-input" required>
                </div>
                <div class="neu-grid-2">
                    <div class="neu-field">
                        <label class="neu-label" for="ad-price">Harga (Rp)</label>
                        <input id="ad-price" type="number" name="price" class="neu-input font-mono" value="1000" required>
                    </div>
                    <div class="neu-field">
                        <label class="neu-label" for="ad-type">Tipe</label>
                        <select id="ad-type" name="charge_type" class="neu-select">
                            <option value="per_kg">Per kg</option>
                            <option value="per_order">Per pesanan</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm" style="width:100%;">Tambah add-on</button>
            </form>
        </div>
    </div>
</div>
@endsection
