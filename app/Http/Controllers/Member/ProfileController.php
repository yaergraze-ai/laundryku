<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Services\AuditLogService;
use App\Services\OtpService;
use App\Services\SecureUploadService;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function __construct(
        private readonly TotpService $totpService,
        private readonly OtpService $otpService,
        private readonly AuditLogService $auditLog,
        private readonly SecureUploadService $uploader,
    ) {
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $pendingTotpSecret = $request->session()->get('pending_totp_secret');
        if (! $pendingTotpSecret) {
            $pendingTotpSecret = $this->totpService->generateSecret();
            $request->session()->put('pending_totp_secret', $pendingTotpSecret);
        }

        $totpQrSvg = $this->totpService->qrCodeSvg($user, $pendingTotpSecret);
        $smtpReady = $this->otpService->isSmtpConfigured();
        $outlets = Outlet::active()->orderBy('id')->get();

        $activeSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();

        return view('member.profile', compact(
            'user',
            'pendingTotpSecret',
            'totpQrSvg',
            'smtpReady',
            'outlets',
            'activeSessions'
        ));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(08|\+62)[0-9]{8,13}$/', 'unique:users,phone,' . $user->id],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email,' . $user->id],
            'home_address' => ['nullable', 'string', 'max:350'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        if (! empty($validated['password']) && $user->password) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return back()->withInput()->withErrors([
                    'current_password' => 'Kata sandi saat ini tidak cocok untuk mengubah kata sandi.',
                ]);
            }
        }

        $updates = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'home_address' => ! empty($validated['home_address']) ? trim($validated['home_address']) : null,
        ];

        if ($request->hasFile('avatar')) {
            try {
                $updates['avatar_url'] = $this->uploader->storeSafeImage($request->file('avatar'), 'avatars');
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['avatar' => $e->getMessage()]);
            }
        }

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
            $this->auditLog->record('password_changed', 'User', $user->id, actor: $user, request: $request);
        }

        $user->update($updates);

        return redirect()->route('member.profile')->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'preferred_outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'default_laundry_note' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->update([
            'preferred_outlet_id' => $validated['preferred_outlet_id'] ?? null,
            'default_laundry_note' => ! empty($validated['default_laundry_note']) ? trim($validated['default_laundry_note']) : null,
            'notify_order_updates' => $request->boolean('notify_order_updates'),
            'notify_promos' => $request->boolean('notify_promos'),
        ]);

        return redirect()->route('member.profile')->with('success', 'Preferensi layanan dan notifikasi berhasil disimpan.');
    }

    public function enableEmailOtp(Request $request)
    {
        $user = $request->user();
        if (! $this->otpService->isSmtpConfigured()) {
            return back()->withErrors([
                'two_factor' => 'SMTP belum dikonfigurasi pada file .env. Gunakan Google Authenticator (TOTP) atau lengkapi konfigurasi SMTP terlebih dahulu.',
            ]);
        }

        $user->update([
            'two_factor_enabled' => true,
            'two_factor_method' => 'email_otp',
        ]);

        $this->auditLog->record('2fa_enabled_email_otp', 'User', $user->id, actor: $user, request: $request);

        return redirect()->route('member.profile')->with('success', '2FA Email OTP aktif! Setiap login baru akan meminta OTP dari email.');
    }

    public function enableTotp(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'totp_code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        $secret = (string) $request->session()->get('pending_totp_secret', '');
        if (! $secret || ! $this->totpService->verifyCode($secret, $validated['totp_code'])) {
            return back()->withErrors(['totp_code' => 'Kode 6 digit dari aplikasi Google Authenticator tidak cocok.']);
        }

        $user->update([
            'two_factor_enabled' => true,
            'two_factor_method' => 'totp',
            'totp_secret' => $this->totpService->encryptSecret($secret),
        ]);

        $request->session()->forget('pending_totp_secret');
        $this->auditLog->record('2fa_enabled_totp', 'User', $user->id, actor: $user, request: $request);

        return redirect()->route('member.profile')->with('success', '2FA Google Authenticator (TOTP) berhasil diaktifkan!');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        $user->update([
            'two_factor_enabled' => false,
            'totp_secret' => null,
        ]);

        $this->auditLog->record('2fa_disabled', 'User', $user->id, actor: $user, request: $request);

        return redirect()->route('member.profile')->with('success', 'Verifikasi 2 langkah telah dinonaktifkan.');
    }

    public function logoutOtherSessions(Request $request)
    {
        $user = $request->user();
        $currentId = $request->session()->getId();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId)
            ->delete();

        $this->auditLog->record('other_sessions_revoked', 'User', $user->id, actor: $user, request: $request);

        return redirect()->route('member.profile')->with('success', 'Semua sesi login di perangkat lain telah dikeluarkan.');
    }
}
