@extends('layouts.public')
@section('title', 'FAQ & Kebijakan Ganti Rugi — LaundryKu')

@section('content')
<section class="neu-section-sm">
    <div class="neu-container" style="max-width:860px;">
        <h1 style="font-size:2.1rem;margin-bottom:6px;">Pertanyaan umum dan kebijakan ganti rugi</h1>
        <p class="text-secondary mb-4">Aturan penimbangan, pembatalan, penjemputan, dan garansi cucian.</p>

        <div style="display:flex;flex-direction:column;gap:18px;">
            <article class="neu-card">
                <h2 style="font-size:1.25rem;margin-bottom:8px;">Bagaimana cara menentukan berat cucian saat memesan online?</h2>
                <p class="text-secondary" style="margin:0;">Saat memesan online, Anda cukup mengisi perkiraan berat (patokan: 1 kantong besar pakaian harian sekitar 4 kg). Berat final ditimbang langsung oleh staf kami setibanya di outlet, dibulatkan ke atas per 0,5 kg dengan minimum order kiloan 3 kg.</p>
            </article>

            <article class="neu-card">
                <h2 style="font-size:1.25rem;margin-bottom:8px;">Kapan pesanan bisa dibatalkan?</h2>
                <p class="text-secondary" style="margin:0;">Anda dapat membatalkan pesanan secara mandiri selama status belum mencapai tahap Dijemput kurir. Poin yang ditukar, kuota voucher, dan slot penjemputan dikembalikan otomatis.</p>
            </article>

            <article class="neu-card">
                <h2 style="font-size:1.25rem;margin-bottom:8px;">Bagaimana jika alamat saya di luar area 8 km?</h2>
                <p class="text-secondary" style="margin:0;">Penjemputan kurir tersedia hingga radius 8 km dari outlet. Untuk jarak di atas 8 km, Anda tetap dapat memesan dengan memilih metode antar sendiri ke outlet. Pesanan minimal Rp{{ number_format($freeMin, 0, ',', '.') }} dalam radius {{ $freeKm }} km otomatis gratis ongkir!</p>
            </article>

            <article class="neu-card" style="border-left:4px solid var(--accent-sage);">
                <h2 style="font-size:1.25rem;margin-bottom:8px;">Bagaimana kebijakan ganti rugi bila terjadi kehilangan atau kerusakan?</h2>
                <p class="text-secondary" style="margin:0;">{{ $policy }}</p>
            </article>
        </div>
    </div>
</section>
@endsection
