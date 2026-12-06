@extends('layouts.auth')
@section('title', 'Lupa Kata Sandi — LaundryKu')

@section('content')
<div class="neu-card" style="text-align:center;">
    <div class="neu-brand-mark" style="margin:0 auto 14px;width:54px;height:54px;">
        @include('partials.icon', ['name' => 'droplet', 'size' => 26])
    </div>
    <h1 style="font-size:1.85rem;margin-bottom:6px;">Lupa kata sandi</h1>
    <p class="text-secondary mb-3" style="font-size:0.9rem;">Masukkan email terdaftar untuk menerima kode OTP 6 digit pemulihan kata sandi.</p>

    <form method="POST" action="{{ route('password.email') }}" style="text-align:left;">
        @csrf
        <div class="neu-field">
            <label class="neu-label" for="forgot-email">Email terdaftar</label>
            <input id="forgot-email" type="email" name="email" class="neu-input" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
        </div>

        <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Kirim Kode OTP Reset</button>
    </form>

    <div class="mt-3">
        <a href="{{ route('login') }}" style="font-size:0.88rem;font-weight:700;">Kembali ke halaman masuk</a>
    </div>
</div>
@endsection
