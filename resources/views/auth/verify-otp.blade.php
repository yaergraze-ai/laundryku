@extends('layouts.auth')
@section('title', 'Verifikasi OTP & 2FA — LaundryKu')

@section('content')
<div class="neu-card">
    <span class="neu-badge neu-badge-sage mb-2">
        {{ $method === 'totp' ? 'Aplikasi Authenticator' : 'Verifikasi Email' }}
    </span>
    <h1 style="font-size:1.85rem;margin-bottom:6px;">Masukkan kode verifikasi 6 digit</h1>
    <p class="text-secondary" style="font-size:0.9rem;">
        @if($method === 'totp')
            Buka aplikasi <strong>Google Authenticator</strong> dan masukkan kode 6 digit untuk <strong>{{ $user->email }}</strong>.
        @else
            Kami sudah mengirim kode 6 digit ke <strong>{{ $user->email }}</strong> (berlaku 5 menit). Salin dari notifikasi atau email lalu ketuk <strong>Tempel Kode</strong>.
        @endif
    </p>

    <form method="POST" action="{{ route('otp.verify') }}">
        @csrf
        <input id="otp_code_hidden" type="hidden" name="otp_code" value="">

        <div class="neu-otp-grid" data-otp-grid>
            @for($i = 1; $i <= 6; $i++)
                <input type="text" inputmode="numeric" maxlength="1" class="neu-otp-box" aria-label="Digit OTP {{ $i }}" autocomplete="one-time-code">
            @endfor
        </div>

        <button type="button" class="neu-btn neu-btn-ghost neu-btn-sm mb-2" style="width:100%;" data-otp-paste>
            Tempel Kode
        </button>

        <button type="submit" class="neu-btn neu-btn-primary" style="width:100%;">Verifikasi Kode</button>
    </form>

    @if($method !== 'totp')
        <form method="POST" action="{{ route('otp.resend') }}" class="mt-3">
            @csrf
            <button type="submit" class="neu-btn neu-btn-ghost" style="width:100%;" data-resend-countdown="{{ $cooldown }}">
                Kirim ulang kode OTP
            </button>
        </form>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mt-2">
        @csrf
        <button type="submit" class="neu-btn neu-btn-ghost neu-btn-sm" style="width:100%;">Batal &amp; keluar</button>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/otp-input.js') }}"></script>
@endpush
