<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use App\Services\TotpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthOtpAndOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_registration_sends_real_otp_mail_and_verifies_hashed_code(): void
    {
        Mail::fake();
        $capturedCode = null;

        $response = $this->post('/daftar', [
            'name' => 'Andi Wijaya',
            'phone' => '081355667788',
            'email' => 'andi.wijaya@example.com',
            'password' => 'AndiStrong#2026!',
            'password_confirmation' => 'AndiStrong#2026!',
            'referral_code' => 'BUDI2026',
        ]);

        $response->assertRedirect(route('otp.show'));

        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$capturedCode) {
            $capturedCode = $mail->code;

            return $mail->hasTo('andi.wijaya@example.com');
        });

        $this->assertNotNull($capturedCode);
        $otpRow = OtpCode::where('email', 'andi.wijaya@example.com')->firstOrFail();
        // Ensure plaintext OTP is never stored in database
        $this->assertNotEquals($capturedCode, $otpRow->code_hash);
        $this->assertEquals(64, strlen($otpRow->code_hash));

        // Verify wrong code increments attempts
        $this->post('/verifikasi-otp', ['otp_code' => '000000'])->assertSessionHasErrors('otp_code');
        $this->assertEquals(1, $otpRow->fresh()->attempts);

        // Verify real code activates and logs user in
        $this->post('/verifikasi-otp', ['otp_code' => $capturedCode])
            ->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'andi.wijaya@example.com')->first()->email_verified_at);
    }

    public function test_otp_locks_out_after_5_wrong_attempts(): void
    {
        Mail::fake();
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();

        $otpService = app(OtpService::class);
        $otpService->sendOtp($budi->email, 'login_2fa', $budi, '127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $res = $otpService->verifyOtp($budi->email, 'login_2fa', '999999');
            $this->assertFalse($res['ok']);
        }

        $otpRow = OtpCode::where('email', $budi->email)->latest('id')->firstOrFail();
        $this->assertNotNull($otpRow->consumed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'otp_locked_max_attempts']);
    }

    public function test_real_totp_google_authenticator_2fa_enables_and_challenges_login(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $google2fa = new Google2FA();
        $validCode = $google2fa->getCurrentOtp($secret);

        $this->actingAs($budi)
            ->withSession(['pending_totp_secret' => $secret])
            ->post('/member/profil/2fa/totp', ['totp_code' => $validCode])
            ->assertRedirect(route('member.profile'));

        $budi->refresh();
        $this->assertTrue($budi->two_factor_enabled);
        $this->assertEquals('totp', $budi->two_factor_method);

        // Logout & login again — must trigger TOTP 2FA challenge
        $this->post('/keluar');
        $this->assertGuest();

        $this->post('/masuk', [
            'identity' => 'budi@laundryku.test',
            'password' => 'MemberBudi#2026!',
        ])->assertRedirect(route('otp.show'));
        $this->assertGuest();

        // Verify valid TOTP code completes login
        $this->post('/verifikasi-otp', ['otp_code' => $google2fa->getCurrentOtp($secret)])
            ->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticatedAs($budi);
    }

    public function test_google_oauth_honestly_reports_when_env_credentials_are_missing(): void
    {
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');

        $res = $this->get('/auth/google/redirect');
        $res->assertRedirect(route('login'));
        $res->assertSessionHasErrors('identity');
    }
}
