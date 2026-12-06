@extends('layouts.panel')
@section('title', 'Kelola Voucher — LaundryKu')

@section('content')
<div class="mb-3">
    <h1 style="font-size:2rem;">Kelola voucher</h1>
    <p class="text-secondary" style="margin:4px 0 0;">Atur kode voucher, kuota, batas minimal belanja, dan pantau pemakaiannya.</p>
</div>

<div class="neu-split-7-5">
    <div class="neu-table-wrap">
        <table class="neu-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nilai</th>
                    <th>Terpakai</th>
                    <th>Berlaku s.d.</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($vouchers as $v)
                    <tr>
                        <td>
                            <strong class="font-mono">{{ $v->code }}</strong>
                            <div class="text-muted" style="font-size:0.8rem;">{{ $v->name }}</div>
                        </td>
                        <td class="font-mono">
                            {{ $v->discount_type === 'percent' ? $v->discount_value . '%' : 'Rp' . number_format($v->discount_value, 0, ',', '.') }}
                        </td>
                        <td class="font-mono">{{ $v->quota_used }} / {{ $v->quota_total }}</td>
                        <td>{{ $v->valid_until->translatedFormat('d M Y') }}</td>
                        <td>
                            <form method="POST" action="{{ route('panel.vouchers.toggle', $v) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="neu-btn neu-btn-sm {{ $v->is_active ? 'neu-btn-sage' : 'neu-btn-ghost' }}">{{ $v->is_active ? 'Aktif' : 'Nonaktif' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="neu-card">
        <h2 style="font-size:1.3rem;margin-bottom:12px;">Buat voucher baru</h2>
        <form method="POST" action="{{ route('panel.vouchers.store') }}">
            @csrf
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="v-code">Kode voucher</label>
                    <input id="v-code" type="text" name="code" class="neu-input font-mono" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="v-type">Jenis</label>
                    <select id="v-type" name="discount_type" class="neu-select">
                        <option value="percent">Persentase (%)</option>
                        <option value="fixed">Nominal Tetap (Rp)</option>
                        <option value="free_shipping">Gratis Ongkir</option>
                    </select>
                </div>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="v-name">Nama voucher</label>
                <input id="v-name" type="text" name="name" class="neu-input" required>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field">
                    <label class="neu-label" for="v-val">Nilai</label>
                    <input id="v-val" type="number" name="discount_value" class="neu-input font-mono" value="10" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="v-max">Maks. (Rp)</label>
                    <input id="v-max" type="number" name="max_discount" class="neu-input font-mono" value="15000">
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="v-min">Min. belanja</label>
                    <input id="v-min" type="number" name="min_spend" class="neu-input font-mono" value="30000" required>
                </div>
            </div>
            <div class="neu-grid-3">
                <div class="neu-field">
                    <label class="neu-label" for="v-qt">Kuota total</label>
                    <input id="v-qt" type="number" name="quota_total" class="neu-input font-mono" value="100" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="v-pm">Per member</label>
                    <input id="v-pm" type="number" name="per_member_limit" class="neu-input font-mono" value="1" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="v-exp">Berlaku s.d.</label>
                    <input id="v-exp" type="date" name="valid_until" class="neu-input" value="{{ now()->addMonths(3)->toDateString() }}" required>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                <label class="neu-chip-check"><input type="checkbox" name="first_order_only" value="1"> Khusus pesanan pertama member baru</label>
                <label class="neu-chip-check"><input type="checkbox" name="can_stack_member_discount" value="1" checked> Dapat digabung dengan diskon member</label>
            </div>
            <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan voucher</button>
        </form>
    </div>
</div>
@endsection
