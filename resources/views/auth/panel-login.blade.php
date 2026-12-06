@extends('layouts.auth')
@section('title', 'Masuk Panel Operasional — LaundryKu')

@section('content')
<div class="neu-card neu-auth-card">
    <form method="POST" action="{{ route('panel.login.post') }}" data-auth-wizard="panel-login">
        @csrf
        <div class="is-hidden" aria-hidden="true">
            <label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="neu-auth-step" data-auth-step="1">
            <div class="flex-between mb-1">
                <h1 style="font-size:1.6rem;margin:0;">Panel operasional</h1>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 1 / 2</span>
            </div>
            <p class="text-secondary mb-3" style="font-size:0.86rem;">Khusus staf outlet, kurir, admin, dan superadmin.</p>

            <div class="neu-field">
                <label class="neu-label" for="panel-email">Email pegawai</label>
                <input id="panel-email" type="email" name="email" class="neu-input" value="{{ old('email') }}" placeholder="admin@laundryku.test" autocomplete="username" required autofocus>
            </div>

            <button type="button" class="neu-btn neu-btn-slate" style="width:100%;" data-auth-next>Selanjutnya</button>

            <details class="neu-details mt-3">
                <summary>Lihat akun demo panel</summary>
                <div class="neu-details-body">
                    Superadmin: <span class="font-mono">superadmin@laundryku.test</span> / <span class="font-mono">SuperAdmin#2026!</span><br>
                    Admin: <span class="font-mono">admin@laundryku.test</span> / <span class="font-mono">AdminOutlet#2026!</span><br>
                    Staf: <span class="font-mono">staf@laundryku.test</span> / <span class="font-mono">StafOutlet#2026!</span><br>
                    Kurir: <span class="font-mono">kurir@laundryku.test</span> / <span class="font-mono">KurirOutlet#2026!</span>
                </div>
            </details>

            <div class="neu-auth-security">
                @include('partials.icon', ['name' => 'shield', 'size' => 14])
                <span>Akses terenkripsi dengan audit log outlet otomatis</span>
            </div>
        </div>

        <div class="neu-auth-step is-hidden" data-auth-step="2">
            <div class="flex-between mb-1">
                <h2 style="font-size:1.5rem;margin:0;">Verifikasi pegawai</h2>
                <span class="neu-auth-step-pill" data-auth-step-badge>Langkah 2 / 2</span>
            </div>
            <p class="text-secondary mb-2" style="font-size:0.86rem;">Masukkan kata sandi untuk email berikut:</p>

            <div class="neu-auth-identity-chip mb-3">
                <span class="font-mono" data-auth-preview="panel-email">{{ old('email') }}</span>
                <button type="button" class="neu-auth-change-btn" data-auth-prev>Ganti</button>
            </div>

            <div class="neu-field">
                <div class="flex-between">
                    <label class="neu-label" for="panel-password">Kata sandi</label>
                    <a href="{{ route('password.request') }}" style="font-size:0.8rem;font-weight:700;">Lupa sandi?</a>
                </div>
                <div class="neu-input-wrap">
                    <input id="panel-password" type="password" name="password" class="neu-input" autocomplete="current-password" required>
                    <button type="button" class="neu-input-action" data-toggle-password="panel-password" aria-label="Lihat sandi">
                        @include('partials.icon', ['name' => 'eye', 'size' => 17])
                    </button>
                </div>
            </div>

            <div class="neu-auth-actions">
                <button type="button" class="neu-btn neu-btn-ghost" data-auth-prev>Kembali</button>
                <button type="submit" class="neu-btn neu-btn-slate" style="flex:1;">Masuk ke panel</button>
            </div>
        </div>
    </form>
</div>
@endsection
