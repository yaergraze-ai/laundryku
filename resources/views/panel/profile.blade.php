@extends('layouts.panel')
@section('title', 'Profil & Pengaturan Akun Panel — LaundryKu')

@section('content')
<div class="flex-between mb-3">
    <div>
        <h1 style="font-size:clamp(1.4rem, 2.2vw, 1.7rem);">Profil &amp; pengaturan akun operasional</h1>
        <p class="text-secondary" style="margin:2px 0 0;font-size:0.88rem;">
            Perbarui identitas akun, alamat domisili, jadwal shift{{ $user->role === 'courier' ? ', kendaraan kurir' : '' }}, kata sandi, dan keamanan 2FA.
        </p>
    </div>
    <span class="neu-badge neu-badge-slate">{{ strtoupper(str_replace('_', ' ', $user->role)) }}</span>
</div>

<div class="neu-split-7-5">
    <div class="neu-card">
        <h2 style="font-size:1.2rem;margin-bottom:12px;">Data diri &amp; operasional</h2>
        <form method="POST" action="{{ route('panel.profile.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="neu-well-sm flex-between mb-3">
                <div class="flex-gap">
                    @if($user->avatarImageUrl())
                        <img src="{{ $user->avatarImageUrl() }}" alt="Foto profil {{ $user->name }}" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:2px solid var(--bg-canvas);">
                    @else
                        <span class="neu-brand-mark">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <div class="text-muted" style="font-size:0.78rem;">{{ $user->outlet?->name ?? 'Pusat LaundryKu' }}</div>
                    </div>
                </div>
                <label class="neu-btn neu-btn-ghost neu-btn-sm" for="panel-avatar" style="cursor:pointer;">
                    Ganti foto
                    <input id="panel-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="is-hidden">
                </label>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="p-name">Nama lengkap</label>
                    <input id="p-name" type="text" name="name" class="neu-input" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="p-phone">Nomor WhatsApp</label>
                    <input id="p-phone" type="text" name="phone" class="neu-input font-mono" value="{{ old('phone', $user->phone) }}" required>
                </div>
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="p-email">Email panel</label>
                    <input id="p-email" type="email" name="email" class="neu-input" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="p-shift">Jadwal shift</label>
                    <select id="p-shift" name="shift_label" class="neu-select">
                        @foreach(['Shift Pagi (07.00 - 15.00)', 'Shift Siang (13.00 - 21.00)', 'Full Day (08.00 - 20.00)'] as $optShift)
                            <option value="{{ $optShift }}" {{ old('shift_label', $user->shift_label) === $optShift ? 'selected' : '' }}>{{ $optShift }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="neu-field">
                <label class="neu-label" for="p-address">Alamat domisili</label>
                <input id="p-address" type="text" name="home_address" class="neu-input" value="{{ old('home_address', $user->home_address) }}" placeholder="Jl. Raya Plumbon No. 12, Cirebon">
            </div>

            @if($user->role === 'courier')
                <div class="neu-well-sm mb-3">
                    <strong style="display:block;margin-bottom:8px;font-size:0.9rem;">Pengaturan kurir &amp; kendaraan</strong>
                    <div class="neu-grid-2">
                        <div class="neu-field">
                            <label class="neu-label" for="p-vtype">Jenis kendaraan</label>
                            <select id="p-vtype" name="vehicle_type" class="neu-select">
                                @foreach(['Motor Box', 'Motor Roda Tiga', 'Mobil Pickup / Van'] as $vt)
                                    <option value="{{ $vt }}" {{ old('vehicle_type', $user->vehicle_type) === $vt ? 'selected' : '' }}>{{ $vt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="neu-field">
                            <label class="neu-label" for="p-vplate">Nomor polisi</label>
                            <input id="p-vplate" type="text" name="vehicle_plate" class="neu-input font-mono" value="{{ old('vehicle_plate', $user->vehicle_plate) }}" placeholder="E 4821 KA">
                        </div>
                    </div>
                    <label class="neu-chip-check">
                        <input type="checkbox" name="courier_available" value="1" {{ old('courier_available', $user->courier_available) ? 'checked' : '' }}>
                        Siap menerima penugasan jemput/antar baru
                    </label>
                </div>
            @endif

            <hr style="border:0;border-top:1px solid var(--border-hairline);margin:14px 0;">
            <strong style="display:block;margin-bottom:8px;font-size:0.9rem;">Ubah kata sandi (kosongkan jika tidak diubah)</strong>

            <div class="neu-field">
                <label class="neu-label" for="p-curr-pass">Kata sandi saat ini</label>
                <input id="p-curr-pass" type="password" name="current_password" class="neu-input" autocomplete="current-password">
            </div>

            <div class="neu-grid-2">
                <div class="neu-field">
                    <label class="neu-label" for="p-new-pass">Kata sandi baru</label>
                    <input id="p-new-pass" type="password" name="password" class="neu-input" data-password-meter="p-pass-fill" data-password-label="p-pass-label" autocomplete="new-password">
                    <div class="neu-strength-bar"><div id="p-pass-fill" class="neu-strength-fill"></div></div>
                    <div id="p-pass-label" class="neu-hint"></div>
                </div>
                <div class="neu-field">
                    <label class="neu-label" for="p-conf-pass">Ulangi kata sandi baru</label>
                    <input id="p-conf-pass" type="password" name="password_confirmation" class="neu-input" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="neu-btn neu-btn-primary">Simpan pengaturan profil</button>
        </form>
    </div>

    <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="neu-card">
            <div class="flex-between mb-2">
                <h2 style="font-size:1.2rem;">Keamanan 2FA</h2>
                <span class="neu-badge {{ $user->two_factor_enabled ? 'neu-badge-sage' : 'neu-badge-ochre' }}">
                    {{ $user->two_factor_enabled ? 'Aktif (' . ($user->two_factor_method === 'totp' ? 'Authenticator' : 'Email') . ')' : 'Belum Aktif' }}
                </span>
            </div>

            @if($user->two_factor_enabled)
                <p class="text-secondary mb-3" style="font-size:0.86rem;">
                    Akun panel dilindungi verifikasi dua langkah ({{ $user->two_factor_method === 'totp' ? 'Aplikasi Authenticator' : 'OTP Email' }}).
                </p>
                <form method="POST" action="{{ route('panel.profile.2fa.disable') }}" data-confirm="Nonaktifkan verifikasi 2 langkah?">
                    @csrf
                    <button type="submit" class="neu-btn neu-btn-danger neu-btn-sm">Nonaktifkan 2FA</button>
                </form>
            @else
                <div class="neu-well-sm mb-3">
                    <strong>Aplikasi Authenticator (TOTP)</strong>
                    <div class="mt-2" style="display:inline-block;padding:8px;background:#FFFFFF;border-radius:10px;">
                        {!! $totpQrSvg !!}
                    </div>
                    <div class="neu-hint mt-1">Secret: <span class="font-mono">{{ $pendingTotpSecret }}</span></div>
                    <form method="POST" action="{{ route('panel.profile.2fa.totp') }}" class="mt-2">
                        @csrf
                        <div class="neu-inline-group">
                            <input type="text" name="totp_code" maxlength="6" inputmode="numeric" class="neu-input font-mono" placeholder="Kode 6 digit" required>
                            <button type="submit" class="neu-btn neu-btn-sage neu-btn-sm">Aktifkan</button>
                        </div>
                    </form>
                </div>

                <div class="neu-well-sm">
                    <strong>Kode OTP Email</strong>
                    <p class="text-secondary mt-1 mb-2" style="font-size:0.82rem;">
                        SMTP: <strong class="{{ $smtpReady ? 'text-sage' : 'text-rust' }}">{{ $smtpReady ? 'Siap' : 'Belum diisi (.env)' }}</strong>
                    </p>
                    <form method="POST" action="{{ route('panel.profile.2fa.email') }}">
                        @csrf
                        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Aktifkan OTP Email</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="neu-card">
            <h2 style="font-size:1.15rem;margin-bottom:8px;">Sesi login aktif ({{ $activeSessions->count() }})</h2>
            <p class="text-secondary mb-2" style="font-size:0.84rem;">IP terakhir: <span class="font-mono">{{ $user->last_login_ip ?? request()->ip() }}</span></p>
            <form method="POST" action="{{ route('panel.profile.logout-others') }}">
                @csrf
                <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm">Keluar perangkat lain</button>
            </form>
        </div>
    </div>
</div>
@endsection
