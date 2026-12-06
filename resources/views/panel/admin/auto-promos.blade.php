@extends('layouts.panel')
@section('title', 'Promo Otomatis — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Promo otomatis</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Promo berjalan otomatis pada hari yang dipilih tanpa perlu memasukkan kode.</p>
</div>

<div class="neu-split-7-5">
    <div style="display:flex;flex-direction:column;gap:14px;">
        @foreach($promos as $promo)
            <div class="neu-card-compact flex-between">
                <div>
                    <strong>{{ $promo->name }}</strong>
                    <div class="text-secondary" style="font-size:0.86rem;">
                        {{ rtrim(rtrim(number_format($promo->discount_percent, 1), '0'), '.') }}% (maks. Rp{{ number_format($promo->max_discount, 0, ',', '.') }}) · Min. Rp{{ number_format($promo->min_spend, 0, ',', '.') }}
                    </div>
                    <div class="text-muted" style="font-size:0.8rem;">Hari aktif: {{ implode(', ', $promo->dayNames()) }}</div>
                </div>
                <form method="POST" action="{{ route('panel.auto-promos.toggle', $promo) }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-sm {{ $promo->is_active ? 'neu-btn-sage' : 'neu-btn-ghost' }}">{{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}</button>
                </form>
            </div>
        @endforeach
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:12px;">Tambah promo otomatis</h2>
        <form method="POST" action="{{ route('panel.auto-promos.store') }}">
            @csrf
            <div class="neu-field">
                <label class="neu-label" for="ap-name">Nama promo</label>
                <input id="ap-name" type="text" name="name" class="neu-input" placeholder="Contoh: Selasa Hemat 10%" required>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field">
                    <label class="neu-label" for="ap-pct">Nilai (%)</label>
                    <input id="ap-pct" type="number" name="discount_percent" class="neu-input font-mono" value="10" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="ap-max">Maks. (Rp)</label>
                    <input id="ap-max" type="number" name="max_discount" class="neu-input font-mono" value="15000" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="ap-min">Min. belanja</label>
                    <input id="ap-min" type="number" name="min_spend" class="neu-input font-mono" value="30000" required>
                </div>
            </div>
            <div class="neu-field">
                <span class="neu-label">Berlaku di hari</span>
                <div class="flex-gap">
                    @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $dNum => $dName)
                        <label class="neu-chip-check">
                            <input type="checkbox" name="active_days[]" value="{{ $dNum }}"> {{ $dName }}
                        </label>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan promo</button>
        </form>
    </div>
</div>
@endsection
