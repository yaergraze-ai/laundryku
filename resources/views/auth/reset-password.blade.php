@extends('layouts.auth')
@section('title', 'Reset Kata Sandi — LaundryKu')

@section('content')
<div class="neu-card">
    <h1 style="font-size:1.85rem;margin-bottom:6px;">Buat kata sandi baru</h1>
    <p class="text-secondary mb-3" style="font-size:0.9rem;">Masukkan kode OTP 6 digit dari email lalu buat kata sandi baru.</p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <div class="neu-field">
            <label class="neu-label" for="reset-email">Email akun</label>
            <input id="reset-email" type="email" name="email" class="neu-input" value="{{ old('email', $email) }}" required>
        </div>

        <div class="neu-field">
            <label class="neu-label" for="reset-otp">Kode OTP 6 digit</label>
            <div class="neu-inline-group">
                <input id="reset-otp" type="text" name="otp_code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" class="neu-input font-mono" placeholder="123456" required>
                <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm" data-paste-otp-input="reset-otp">Tempel</button>
            </div>
        </div>

        <div class="neu-field">
            <label class="neu-label" for="reset-pass">Kata sandi baru</label>
            <input id="reset-pass" type="password" name="password" class="neu-input" data-password-meter="reset-fill" data-password-label="reset-label" required>
            <div class="neu-strength-bar"><div id="reset-fill" class="neu-strength-fill"></div></div>
            <div id="reset-label" class="neu-hint"></div>
        </div>

        <div class="neu-field">
            <label class="neu-label" for="reset-pass-conf">Ulangi kata sandi baru</label>
            <input id="reset-pass-conf" type="password" name="password_confirmation" class="neu-input" required>
        </div>

        <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Simpan Kata Sandi Baru</button>
    </form>
</div>
@endsection
