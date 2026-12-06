@extends('layouts.auth')
@section('title', '404 — Halaman Tidak Ditemukan')
@section('content')
<div class="neu-card" style="text-align:center;">
    <span class="neu-badge neu-badge-ochre mb-2">404 · Tidak Ditemukan</span>
    <h1 class="mb-2" style="font-size:1.8rem;">Halaman Tidak Tersedia</h1>
    <p class="text-secondary mb-3">Tautan yang Anda buka tidak ditemukan atau sudah dipindahkan.</p>
    <a href="{{ route('home') }}" class="neu-btn neu-btn-primary">Kembali ke Beranda</a>
</div>
@endsection
