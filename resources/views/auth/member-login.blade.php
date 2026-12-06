@extends('layouts.auth')
@section('title', 'Masuk Akun Member — LaundryKu')

@section('content')
<div class="neu-card neu-auth-card">
    <form method="POST" action="{{ route('login.post') }}" data-auth-wizard="member-login" data-auth-initial-step="{{ $errors->has('password') && old('identity') ? 2 : 1 }}">
        @csrf
        <div class="is-hidden" aria-hidden="true">
            <label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="neu-auth-step" data-auth-step="1">
            <div class="flex-between mb-1">
                <h1 style="font-size:1.7rem;margin:0;">Masuk</h1>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 1 / 2</span>
            </div>
            <p class="text-secondary mb-3" style="font-size:0.88rem;">Kelola pesanan, alamat, poin, dan voucher Anda.</p>

            <div class="neu-field">
                <label class="neu-label" for="identity">Nomor WhatsApp atau email</label>
                <input id="identity" type="text" name="identity" class="neu-input" value="{{ old('identity') }}" placeholder="Nomor WhatsApp atau email" autocomplete="username" required autofocus>
            </div>

            <button type="button" class="neu-btn neu-btn-primary" style="width:100%;" data-auth-next>Selanjutnya</button>

            <div class="text-muted mt-3 mb-2" style="text-align:center;font-size:0.76rem;font-weight:700;letter-spacing:0.04em;">ATAU LANJUTKAN DENGAN</div>

            <a href="{{ route('google.redirect') }}" class="neu-google-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.5 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.8 9.1-9.2 0-.6-.1-1.1-.2-1.6H12z"/></svg>
                Lanjutkan dengan Google
            </a>

            <div class="neu-auth-security">
                @include('partials.icon', ['name' => 'shield', 'size' => 14])
                <span>Data akun Anda aman &amp; terjaga</span>
            </div>

            <div class="flex-between mt-3" style="border-top:1px solid var(--border-hairline);padding-top:12px;font-size:0.84rem;gap:8px;">
                <span>Belum punya akun? <a href="{{ route('register') }}" style="font-weight:700;">Daftar di sini</a></span>
                <a href="{{ route('panel.login') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Panel pegawai</a>
            </div>
        </div>

        <div class="neu-auth-step is-hidden" data-auth-step="2">
            <div class="flex-between mb-1">
                <h2 style="font-size:1.55rem;margin:0;">Masukkan kata sandi</h2>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 2 / 2</span>
            </div>
            <p class="text-secondary mb-2" style="font-size:0.86rem;">Masuk sebagai:</p>

            <div class="neu-auth-identity-chip mb-3">
                <span class="font-mono" data-auth-preview="identity">{{ old('identity') }}</span>
                <button type="button" class="neu-auth-change-btn" data-auth-prev>Ganti</button>
            </div>

            <div class="neu-field">
                <div class="flex-between">
                    <label class="neu-label" for="member-password">Kata sandi</label>
                    <a href="{{ route('password.request') }}" style="font-size:0.8rem;font-weight:700;">Lupa kata sandi?</a>
                </div>
                <div class="neu-input-wrap">
                    <input id="member-password" type="password" name="password" class="neu-input" autocomplete="current-password" required>
                    <button type="button" class="neu-input-action" data-toggle-password="member-password" aria-label="Lihat kata sandi">
                        @include('partials.icon', ['name' => 'eye', 'size' => 17])
                    </button>
                </div>
            </div>

            <label class="neu-chip-check mb-3" style="width:fit-content;">
                <input type="checkbox" name="remember" value="1">
                Ingat sesi di perangkat ini
            </label>

            <div class="neu-auth-actions">
                <button type="button" class="neu-btn neu-btn-ghost" data-auth-prev>Kembali</button>
                <button type="submit" class="neu-btn neu-btn-primary" style="flex:1;">Masuk ke akun</button>
            </div>
        </div>
    </form>
</div>
@endsection
