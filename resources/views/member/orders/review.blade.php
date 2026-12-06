@extends('layouts.member')
@section('title', 'Beri Ulasan Pesanan — LaundryKu')

@section('content')
<div class="neu-container" style="max-width:680px;padding:0;">
    <div class="mb-3">
        <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kembali ke detail pesanan</a>
        <h1 class="mt-2" style="font-size:2rem;">Beri Ulasan Pesanan</h1>
    </div>

    <div class="neu-card">
        <div class="flex-between mb-3" style="border-bottom:1px solid var(--border-hairline);padding-bottom:14px;">
            <div>
                <strong class="font-mono" style="font-size:1.15rem;">#{{ $order->ticket_code }}</strong>
                <div class="text-secondary">{{ $order->primaryItemSummary() }}</div>
            </div>
            <span class="neu-badge neu-badge-sage">{{ $order->statusLabel() }}</span>
        </div>

        <form method="POST" action="{{ route('member.orders.review.store', $order) }}" enctype="multipart/form-data">
            @csrf
            <div class="neu-field">
                <span class="neu-label">Rating &amp; Kualitas Layanan</span>
                <div class="flex-gap">
                    @for($r = 5; $r >= 1; $r--)
                        <label class="neu-chip-check">
                            <input type="radio" name="rating" value="{{ $r }}" {{ old('rating', 5) == $r ? 'checked' : '' }}>
                            <span class="text-ochre">{{ $r }} Bintang</span>
                        </label>
                    @endfor
                </div>
            </div>

            <div class="neu-field">
                <span class="neu-label">Apa yang Anda sukai?</span>
                <div class="flex-gap">
                    @foreach(['Wangi & Bersih', 'Tepat Waktu', 'Kurir Ramah', 'Lipatan Rapi'] as $tag)
                        <label class="neu-chip-check">
                            <input type="checkbox" name="tags[]" value="{{ $tag }}">
                            {{ $tag }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="rev-comment">Komentar / Catatan</label>
                <textarea id="rev-comment" name="comment" class="neu-textarea" placeholder="Tulis pengalaman Anda di sini..." required>{{ old('comment') }}</textarea>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="rev-photo">Foto Pendukung (Opsional, maks. 3 MB)</label>
                <input id="rev-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="neu-input">
            </div>

            <div class="flex-gap mt-3">
                <button type="submit" class="neu-btn neu-btn-primary">Kirim Ulasan</button>
                <a href="{{ route('member.orders.show', $order) }}" class="neu-btn neu-btn-ghost">Kembali</a>
            </div>
        </form>
    </div>
</div>
@endsection
