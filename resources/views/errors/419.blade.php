@extends('layouts.auth')
@section('title', '419 — Sesi Kedaluwarsa')
@section('content')
<div class="neu-card" style="text-align:center;">
    <span class="neu-badge neu-badge-ochre mb-2">419 · Token CSRF Kedaluwarsa</span>
    <h1 class="mb-2" style="font-size:1.8rem;">Sesi Formulir Kedaluwarsa</h1>
    <p class="text-secondary mb-3">Muat ulang halaman dan kirim ulang formulir untuk keamanan token CSRF.</p>
    <a href="{{ url()->previous() }}" class="neu-btn neu-btn-primary">Muat Ulang Halaman</a>
</div>
@endsection
