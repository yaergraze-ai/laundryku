@extends('layouts.auth')
@section('title', '403 — Akses Ditolak')
@section('content')
<div class="neu-card" style="text-align:center;">
    <span class="neu-badge neu-badge-rust mb-2">403 · Akses Terbatas</span>
    <h1 class="mb-2" style="font-size:1.8rem;">Anda Tidak Memiliki Izin</h1>
    <p class="text-secondary mb-3">{{ $exception->getMessage() ?: 'Halaman ini dibatasi oleh kontrol akses peran (RBAC) dan kepemilikan data LaundryKu.' }}</p>
    <a href="{{ route('home') }}" class="neu-btn neu-btn-primary">Kembali ke Beranda</a>
</div>
@endsection
