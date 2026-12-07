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

    public function test_auth_error_messages_are_natural_indonesian_and_distinguish_email_vs_password(): void
    {
        $res1 = $this->from('/masuk')->post('/masuk', [
            'identity' => 'tidakada@contoh.com',
            'password' => 'SandiAcak123!',
        ]);
        $res1->assertRedirect('/masuk')->assertSessionHasErrors('identity');
        $msg1 = session('errors')->first('identity');
        $this->assertStringContainsString('belum terdaftar', $msg1);
        $this->assertStringNotContainsString('Kredensial tidak cocok', $msg1);

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Email ini belum terdaftar')
            ->assertDontSee('Periksa kembali isian Anda:');

        $res2 = $this->from('/masuk')->post('/masuk', [
            'identity' => 'budi@laundryku.test',
            'password' => 'SalahBanget123!',
        ]);
        $res2->assertRedirect('/masuk')->assertSessionHasErrors('password');
        $this->assertStringContainsString('Kata sandi', session('errors')->first('password'));

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Kata sandi yang Anda masukkan salah')
            ->assertSee('data-auth-initial-step="2"', false);

        $res3 = $this->from('/daftar')->post('/daftar', [
            'name' => 'Duplikat Budi',
            'phone' => '+6281234567890',
            'email' => 'BUDI@LAUNDRYKU.TEST',
            'password' => 'KuatBanget#2026!',
            'password_confirmation' => 'KuatBanget#2026!',
        ]);
        $res3->assertRedirect('/daftar')->assertSessionHasErrors(['email', 'phone']);
        $errs = session('errors');
        $this->assertStringContainsString('sudah terdaftar', $errs->first('email'));
        $this->assertStringContainsString('sudah terdaftar', $errs->first('phone'));
        $this->assertStringNotContainsString('has already been taken', $errs->first('email'));
        $this->assertStringNotContainsString('has already been taken', $errs->first('phone'));

        $res4 = $this->from('/lupa-password')->post('/lupa-password', [
            'email' => 'tidak.terdaftar@contoh.com',
        ]);
        $res4->assertRedirect('/lupa-password')->assertSessionHasErrors('email');
        $this->assertStringContainsString('belum terdaftar', session('errors')->first('email'));
    }

    public function test_otp_mail_uses_anti_spam_multipart_headers_and_copy_friendly_subject(): void
    {
        $mail = new OtpCodeMail('Budi Santoso', '482910', 'Verifikasi Pendaftaran', 5);

        $this->assertSame('482910 adalah kode verifikasi LaundryKu Anda', $mail->envelope()->subject);

        $content = $mail->content();
        $this->assertSame('emails.otp-code', $content->view);
        $this->assertSame('emails.otp-code-plain', $content->text);

        $headersText = $mail->headers()->text;
        $this->assertArrayHasKey('X-Entity-Ref-ID', $headersText);
        $this->assertSame('auto-generated', $headersText['Auto-Submitted'] ?? null);

        $html = $mail->render();
        $this->assertStringContainsString('482910', $html);
        $this->assertStringContainsString('user-select:all', $html);

        $plain = view('emails.otp-code-plain', [
            'recipientName' => 'Budi Santoso',
            'code' => '482910',
            'purposeLabel' => 'Verifikasi Pendaftaran',
            'expiryMinutes' => 5,
        ])->render();
        $this->assertStringStartsWith('482910 adalah kode verifikasi LaundryKu Anda.', trim($plain));

        $this->get('/reset-password')
            ->assertOk()
            ->assertSee('data-paste-otp-input="reset-otp"', false)
            ->assertSee('autocomplete="one-time-code"', false);

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $this->withSession([
            '2fa_pending_user_id' => $budi->id,
            '2fa_purpose' => 'login_2fa',
            '2fa_method' => 'email_otp',
        ])->get('/verifikasi-otp')
            ->assertOk()
            ->assertSee('data-otp-paste', false)
            ->assertSee('Tempel Kode');
    }
}
