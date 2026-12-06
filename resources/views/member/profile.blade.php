@extends('layouts.member')
@section('title', 'Profil & Keamanan Akun — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.65rem, 3vw, 2rem);">Profil &amp; keamanan akun</h1>
        <p class="text-secondary" style="margin:4px 0 0;">Kelola data diri, kata sandi, dan verifikasi dua langkah.</p>
    </div>
    <a href="{{ route('member.addresses') }}" class="neu-btn neu-btn-ghost neu-btn-sm">Kelola buku alamat</a>
</div>

<div class="neu-grid-2">
    <div class="neu-card">
        <h2 style="font-size:1.38rem;margin-bottom:14px;">Informasi akun &amp; kata sandi</h2>
        <form method="POST" action="{{ route('member.profile.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="neu-well-sm flex-between mb-3">
                <div class="flex-gap">
                    @if($user->avatarImageUrl())
                        <img src="{{ $user->avatarImageUrl() }}" alt="Foto profil {{ $user->name }}" style="width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid var(--bg-canvas);">
                    @else
                        <span class="neu-brand-mark">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">Level {{ $user->memberLevel?->name ?? 'Reguler' }} · {{ $user->points }} poin</div>
                    </div>
                </div>
                <label class="neu-btn neu-btn-ghost neu-btn-sm" for="prof-avatar" style="cursor:pointer;">
                    Ganti foto
                    <input id="prof-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="is-hidden">
                </label>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="prof-name">Nama lengkap</label>
                <input id="prof-name" type="text" name="name" class="neu-input" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="prof-phone">Nomor WhatsApp</label>
                    <input id="prof-phone" type="text" name="phone" class="neu-input font-mono" value="{{ old('phone', $user->phone) }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="prof-email">Email akun</label>
                    <input id="prof-email" type="email" name="email" class="neu-input" value="{{ old('email', $user->email) }}" required>
                </div>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="prof-addr">Alamat domisili</label>
                <input id="prof-addr" type="text" name="home_address" class="neu-input" value="{{ old('home_address', $user->home_address) }}" placeholder="Jl. Melati No. 12, Cirebon">
            </div>

            <hr style="border:0;border-top:1px solid var(--border-hairline);margin:16px 0;">
            <strong style="display:block;margin-bottom:10px;">Ganti kata sandi (kosongkan jika tidak diubah)</strong>

            @if($user->password)
                <div class="neu-field">
                    <label class="neu-label" for="prof-curr-pass">Kata sandi saat ini</label>
                    <input id="prof-curr-pass" type="password" name="current_password" class="neu-input" autocomplete="current-password">
                </div>
            @endif

            <div class="neu-field">
                <label class="neu-label" for="prof-pass">Kata sandi baru</label>
                <input id="prof-pass" type="password" name="password" class="neu-input" data-password-meter="prof-fill" data-password-label="prof-label" autocomplete="new-password">
                <div class="neu-strength-bar"><div id="prof-fill" class="neu-strength-fill"></div></div>
                <div id="prof-label" class="neu-hint"></div>
            </div>
            <div class="neu-field">
                <label class="neu-label" for="prof-pass-conf">Ulangi kata sandi baru</label>
                <input id="prof-pass-conf" type="password" name="password_confirmation" class="neu-input" autocomplete="new-password">
            </div>

            <button type="submit" class="neu-btn neu-btn-primary">Simpan profil</button>
        </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="neu-card">
            <h2 style="font-size:1.35rem;margin-bottom:12px;">Preferensi layanan &amp; notifikasi</h2>
            <form method="POST" action="{{ route('member.profile.preferences') }}">
                @csrf @method('PUT')
                <div class="neu-field">
                    <label class="neu-label" for="pref-outlet">Outlet favorit</label>
                    <select id="pref-outlet" name="preferred_outlet_id" class="neu-select">
                        <option value="">Otomatis terdekat / default</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}" {{ (int) old('preferred_outlet_id', $user->preferred_outlet_id) === $o->id ? 'selected' : '' }}>
                                {{ $o->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="pref-note">Catatan pencucian bawaan</label>
                    <input id="pref-note" type="text" name="default_laundry_note" class="neu-input" value="{{ old('default_laundry_note', $user->default_laundry_note) }}" placeholder="Contoh: Pisahkan kemeja putih, tanpa pelembut">
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                    <label class="neu-chip-check">
                        <input type="checkbox" name="notify_order_updates" value="1" {{ old('notify_order_updates', $user->notify_order_updates) ? 'checked' : '' }}>
                        Kirim notifikasi update progres cucian &amp; pembayaran
                    </label>
                    <label class="neu-chip-check">
                        <input type="checkbox" name="notify_promos" value="1" {{ old('notify_promos', $user->notify_promos) ? 'checked' : '' }}>
                        Terima info promo otomatis &amp; voucher diskon
                    </label>
                </div>
                <button type="submit" class="neu-btn neu-btn-slate neu-btn-sm">Simpan preferensi</button>
            </form>
        </div>
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.35rem;">Verifikasi dua langkah</h2>
                <span class="neu-badge {{ $user->two_factor_enabled ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                    {{ $user->two_factor_enabled ? 'Aktif (' . ($user->two_factor_method === 'totp' ? 'Authenticator' : 'Email') . ')' : 'Belum Aktif' }}
                </span>
            </div>

            @if($user->two_factor_enabled)
                <p class="text-secondary mb-3" style="font-size:0.9rem;">
                    Akun Anda dilindungi verifikasi dua langkah menggunakan <strong>{{ $user->two_factor_method === 'totp' ? 'Aplikasi Authenticator' : 'Kode OTP Email' }}</strong>.
                </p>
                <form method="POST" action="{{ route('member.profile.2fa.disable') }}" data-confirm="Nonaktifkan verifikasi 2 langkah?">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Nonaktifkan 2FA</button>
                </form>
            @else
                <div class="neu-well mb-3">
                    <strong>Opsi 1: Aplikasi Authenticator (Google Authenticator / Authy)</strong>
                    <p class="text-secondary mt-1 mb-2" style="font-size:0.84rem;">Pindai QR code di bawah dengan aplikasi Authenticator Anda lalu masukkan kode 6 digit.</p>
                    <div style="display:inline-block;padding:10px;background:#FFFFFF;border-radius:12px;">
                        {!! $totpQrSvg !!}
                    </div>
                    <div class="neu-hint mt-1">Secret key manual: <span class="font-mono">{{ $pendingTotpSecret }}</span></div>
                    <form method="POST" action="{{ route('member.profile.2fa.totp') }}" class="mt-2">
                        @csrf
                        <div class="neu-inline-group">
                            <input type="text" name="totp_code" maxlength="6" inputmode="numeric" class="neu-input font-mono" placeholder="Kode 6 digit" required>
                            <button type="submit" class="neu-btn neu-btn-sage">Aktifkan</button>
                        </div>
                    </form>
                </div>

                <div class="neu-well-sm">
                    <strong>Opsi 2: Kode OTP ke Email</strong>
                    <p class="text-secondary mt-1 mb-2" style="font-size:0.84rem;">
                        Status layanan email:
                        <span class="{{ $smtpReady ? 'text-sage' : 'text-rust' }}" style="font-weight:700;">
                            {{ $smtpReady ? 'Siap Mengirim Email' : 'Belum Aktif (hubungi admin)' }}
                        </span>
                    </p>
                    <form method="POST" action="{{ route('member.profile.2fa.email') }}">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Aktifkan Verifikasi Email</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.3rem;">Sesi Aktif &amp; Google Terhubung</h2>
                <span class="neu-badge {{ $user->google_id ? 'neu-badge-sage' : 'neu-badge-slate' }}">
                    {{ $user->google_id ? 'Google Terhubung' : 'Belum Terhubung Google' }}
                </span>
            </div>
            <p class="text-secondary" style="font-size:0.86rem;">Login aktif saat ini: {{ $activeSessions->count() }} perangkat. Terakhir masuk dari IP <span class="font-mono">{{ $user->last_login_ip ?? request()->ip() }}</span>.</p>
            <form method="POST" action="{{ route('member.profile.logout-others') }}">
                @csrf
                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Keluar dari Semua Perangkat Lain</button>
            </form>
        </div>
    </div>
</div>
@endsection
