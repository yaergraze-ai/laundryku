@extends('layouts.auth')
@section('title', 'Daftar Akun Member — LaundryKu')

@section('content')
@php
    $regInitialStep = $errors->has('referral_code') ? 3 : ($errors->has('password') ? 2 : 1);
@endphp
<div class="neu-card neu-auth-card">
    <form method="POST" action="{{ route('register.post') }}" data-auth-wizard="register" data-auth-initial-step="{{ $regInitialStep }}">
        @csrf
        <div class="is-hidden" aria-hidden="true">
            <label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="neu-auth-step" data-auth-step="1">
            <div class="flex-between mb-1">
                <h1 style="font-size:1.6rem;margin:0;">Buat akun member</h1>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 1 / 3</span>
            </div>
            <p class="text-secondary mb-3" style="font-size:0.86rem;">Pesan lebih cepat, kumpulkan poin, dan nikmati promo otomatis.</p>

            <div class="neu-field">
                <label class="neu-label" for="reg-name">Nama lengkap</label>
                <input id="reg-name" type="text" name="name" class="neu-input" value="{{ old('name') }}" placeholder="Nama lengkap Anda" autocomplete="name" required autofocus>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="reg-phone">Nomor WhatsApp</label>
                <input id="reg-phone" type="text" name="phone" class="neu-input font-mono" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="reg-email">Email aktif</label>
                <input id="reg-email" type="email" name="email" class="neu-input" value="{{ old('email') }}" placeholder="nama@gmail.com" autocomplete="email" required>
            </div>

            <button type="button" class="neu-btn neu-btn-primary" style="width:100%;" data-auth-next>Selanjutnya</button>

            <div class="mt-3" style="text-align:center;font-size:0.85rem;">
                Sudah punya akun? <a href="{{ route('login') }}" style="font-weight:700;">Masuk sekarang</a>
            </div>
        </div>

        <div class="neu-auth-step is-hidden" data-auth-step="2">
            <div class="flex-between mb-1">
                <h2 style="font-size:1.5rem;margin:0;">Buat kata sandi</h2>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 2 / 3</span>
            </div>
            <p class="text-secondary mb-3" style="font-size:0.86rem;">Gunakan kombinasi huruf besar, kecil, angka, dan simbol.</p>

            <div class="neu-field">
                <label class="neu-label" for="reg-password">Kata sandi</label>
                <div class="neu-input-wrap">
                    <input id="reg-password" type="password" name="password" class="neu-input" data-password-meter="reg-strength-fill" data-password-rules="reg-strength-rules" data-password-label="reg-strength-label" autocomplete="new-password" required>
                    <button type="button" class="neu-input-action" data-toggle-password="reg-password" aria-label="Lihat sandi">
                        @include('partials.icon', ['name' => 'eye', 'size' => 17])
                    </button>
                </div>
                <div class="neu-strength-bar"><div id="reg-strength-fill" class="neu-strength-fill"></div></div>
                <div id="reg-strength-label" class="neu-hint"></div>
                <div id="reg-strength-rules" class="neu-strength-rules">
                    <span data-rule="len">• Min. 8</span>
                    <span data-rule="upper">• A-Z</span>
                    <span data-rule="lower">• a-z</span>
                    <span data-rule="num">• 0-9</span>
                    <span data-rule="sym">• Simbol</span>
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="reg-password-confirm">Ulangi kata sandi</label>
                <input id="reg-password-confirm" type="password" name="password_confirmation" class="neu-input" autocomplete="new-password" required>
            </div>

            <div class="neu-auth-actions">
                <button type="button" class="neu-btn neu-btn-ghost" data-auth-prev>Kembali</button>
                <button type="button" class="neu-btn neu-btn-primary" style="flex:1;" data-auth-next>Selanjutnya</button>
            </div>
        </div>

        <div class="neu-auth-step is-hidden" data-auth-step="3">
            <div class="flex-between mb-1">
                <h2 style="font-size:1.5rem;margin:0;">Konfirmasi &amp; referral</h2>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 3 / 3</span>
            </div>
            <p class="text-secondary mb-3" style="font-size:0.86rem;">Pastikan data Anda sudah benar sebelum lanjut.</p>

            <div class="neu-well-sm mb-3" style="font-size:0.86rem;">
                <div><span class="text-muted">Nama:</span> <strong data-auth-preview="reg-name">-</strong></div>
                <div class="mt-1"><span class="text-muted">WhatsApp:</span> <strong class="font-mono" data-auth-preview="reg-phone">-</strong></div>
                <div class="mt-1"><span class="text-muted">Email:</span> <strong class="font-mono" data-auth-preview="reg-email">-</strong></div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="reg-ref">Kode referral teman (opsional)</label>
                <input id="reg-ref" type="text" name="referral_code" class="neu-input font-mono" value="{{ old('referral_code') }}" placeholder="Masukkan kode referral">
            </div>

            <div class="neu-auth-actions">
                <button type="button" class="neu-btn neu-btn-ghost" data-auth-prev>Kembali</button>
                <button type="submit" class="neu-btn neu-btn-primary" style="flex:1;">Buat Akun</button>
            </div>
        </div>
    </form>
</div>
@endsection
