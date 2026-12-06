@extends('layouts.member')
@section('title', 'Ajukan Komplain — LaundryKu')

@section('content')
<div class="neu-container" style="max-width:680px;padding:0;">
    <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke detail pesanan</a>
    <h1 class="mt-2 mb-3" style="font-size:2rem;">Laporkan Kendala ({{ $order->ticket_code }})</h1>

    <div class="neu-card">
        <form method="POST" action="{{ route('member.orders.complaint.store', $order) }}" enctype="multipart/form-data">
            @csrf
            <div class="neu-field">
                <label class="neu-label" for="comp-cat">Kategori kendala</label>
                <select id="comp-cat" name="category" class="neu-select">
                    <option value="Pakaian hilang / tertukar">Pakaian hilang / tertukar</option>
                    <option value="Noda masih tertinggal / kurang bersih">Noda masih tertinggal / kurang bersih</option>
                    <option value="Keterlambatan pengantaran">Keterlambatan pengantaran</option>
                    <option value="Selisih biaya / pembayaran">Selisih biaya / pembayaran</option>
                </select>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="comp-desc">Kronologi / detail kendala</label>
                <textarea id="comp-desc" name="description" class="neu-textarea" placeholder="Jelaskan kendala secara detail (maks. 24 jam setelah cucian diterima)..." required>{{ old('description') }}</textarea>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="comp-claim">Perkiraan nominal klaim / ganti rugi (Rp, opsional)</label>
                <input id="comp-claim" type="number" name="claim_amount" min="0" class="neu-input font-mono" value="{{ old('claim_amount', 0) }}" placeholder="0">
                <span class="neu-hint">Isi 0 jika meminta cuci ulang gratis atau penanganan non-tunai.</span>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="comp-photo">Foto pendukung (opsional)</label>
                <input id="comp-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="neu-input">
            </div>

            <button type="submit" class="neu-btn neu-btn-primary">Kirim Laporan Kendala</button>
        </form>
    </div>
</div>
@endsection
