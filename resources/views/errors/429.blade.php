@extends('layouts.auth')
@section('title', '429 — Terlalu Banyak Permintaan')
@section('content')
<div class="neu-card" style="text-align:center;">
    <span class="neu-badge neu-badge-rust mb-2">429 · Rate Limiter Aktif</span>
    <h1 class="mb-2" style="font-size:1.8rem;">Terlalu Banyak Permintaan</h1>
    <p class="text-secondary mb-3">Demi melindungi sistem dari brute-force dan spam, silakan tunggu sebentar sebelum mencoba lagi.</p>
    <a href="{{ route('home') }}" class="neu-btn neu-btn-primary">Kembali ke Beranda</a>
</div>
@endsection
