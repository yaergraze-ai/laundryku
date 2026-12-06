<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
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
        $user = $request->user()->load('outlet');
        $pendingTotpSecret = $request->session()->get('pending_totp_secret');
        if (! $pendingTotpSecret) {
            $pendingTotpSecret = $this->totpService->generateSecret();
            $request->session()->put('pending_totp_secret', $pendingTotpSecret);
        }

        $totpQrSvg = $this->totpService->qrCodeSvg($user, $pendingTotpSecret);
        $smtpReady = $this->otpService->isSmtpConfigured();

        $activeSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get();

        return view('panel.profile', compact(
            'user',
            'pendingTotpSecret',
            'totpQrSvg',
            'smtpReady',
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
            'shift_label' => ['nullable', 'string', 'max:60'],
            'vehicle_type' => ['nullable', 'string', 'max:60'],
            'vehicle_plate' => ['nullable', 'string', 'max:24'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        if (! empty($validated['password']) && $user->password) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return back()->withInput()->withErrors([
                    'current_password' => 'Kata sandi lama yang Anda masukkan salah.',
                ]);
            }
        }

        $updates = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'home_address' => ! empty($validated['home_address']) ? trim($validated['home_address']) : null,
            'shift_label' => ! empty($validated['shift_label']) ? trim($validated['shift_label']) : null,
        ];

        if ($user->role === 'courier') {
            $updates['vehicle_type'] = ! empty($validated['vehicle_type']) ? trim($validated['vehicle_type']) : null;
            $updates['vehicle_plate'] = ! empty($validated['vehicle_plate']) ? strtoupper(trim($validated['vehicle_plate'])) : null;
            $updates['courier_available'] = $request->boolean('courier_available');
        }

        if ($request->hasFile('avatar')) {
            try {
                $updates['avatar_url'] = $this->uploader->storeSafeImage($request->file('avatar'), 'avatars');
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['avatar' => $e->getMessage()]);
            }
        }

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
            $this->auditLog->record('password_changed', 'User', $user->id, actor: $user, outletId: $user->outlet_id, request: $request);
        }

        $user->update($updates);

        $this->auditLog->record('panel_profile_updated', 'User', $user->id, newValues: ['role' => $user->role], actor: $user, outletId: $user->outlet_id, request: $request);

        return redirect()->route('panel.profile')->with('success', 'Profil operasional berhasil diperbarui.');
    }

    public function enableEmailOtp(Request $request)
    {
        $user = $request->user();
        if (! $this->otpService->isSmtpConfigured()) {
            return back()->withErrors([
                'two_factor' => 'Pengiriman email belum aktif di server. Anda bisa pakai Google Authenticator sebagai gantinya.',
            ]);
        }

        $user->update([
            'two_factor_enabled' => true,
            'two_factor_method' => 'email_otp',
        ]);

        $this->auditLog->record('2fa_enabled_email_otp', 'User', $user->id, actor: $user, outletId: $user->outlet_id, request: $request);

        return redirect()->route('panel.profile')->with('success', '2FA Email OTP aktif pada akun panel Anda.');
    }

    public function enableTotp(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'totp_code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        $secret = (string) $request->session()->get('pending_totp_secret', '');
        if (! $secret || ! $this->totpService->verifyCode($secret, $validated['totp_code'])) {
            return back()->withErrors(['totp_code' => 'Kode 6 digit dari Google Authenticator tidak cocok. Masukkan kode terbaru.']);
        }

        $user->update([
            'two_factor_enabled' => true,
            'two_factor_method' => 'totp',
            'totp_secret' => $this->totpService->encryptSecret($secret),
        ]);

        $request->session()->forget('pending_totp_secret');
        $this->auditLog->record('2fa_enabled_totp', 'User', $user->id, actor: $user, outletId: $user->outlet_id, request: $request);

        return redirect()->route('panel.profile')->with('success', '2FA Google Authenticator (TOTP) berhasil diaktifkan!');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        $user->update([
            'two_factor_enabled' => false,
            'totp_secret' => null,
        ]);

        $this->auditLog->record('2fa_disabled', 'User', $user->id, actor: $user, outletId: $user->outlet_id, request: $request);

        return redirect()->route('panel.profile')->with('success', 'Verifikasi 2 langkah dinonaktifkan.');
    }

    public function logoutOtherSessions(Request $request)
    {
        $user = $request->user();
        $currentId = $request->session()->getId();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId)
            ->delete();

        $this->auditLog->record('other_sessions_revoked', 'User', $user->id, actor: $user, outletId: $user->outlet_id, request: $request);

        return redirect()->route('panel.profile')->with('success', 'Semua sesi perangkat lain telah dikeluarkan.');
    }
}
