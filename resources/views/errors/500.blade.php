@extends('layouts.auth')
@section('title', '500 — Gangguan Server')
@section('content')
<div class="neu-card" style="text-align:center;">
    <span class="neu-badge neu-badge-rust mb-2">500 · Kesalahan Sistem</span>
    <h1 class="mb-2" style="font-size:1.8rem;">Terjadi Gangguan Sementara</h1>
    <p class="text-secondary mb-3">Sistem mengalami kendala tak terduga. Silakan coba kembali beberapa saat lagi.</p>
    <a href="{{ route('home') }}" class="neu-btn neu-btn-primary">Kembali ke Beranda</a>
</div>
@endsection
