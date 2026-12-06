<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityOwaspTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_security_headers_and_csp_are_present_on_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_member_cannot_access_admin_or_superadmin_routes(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();

        $this->actingAs($budi)->get('/panel/dashboard')->assertForbidden();
        $this->actingAs($budi)->get('/panel/superadmin/pengaturan')->assertForbidden();
        $this->actingAs($budi)->get('/panel/kanban')->assertForbidden();
    }

    public function test_panel_login_blocks_member_and_member_login_blocks_staff(): void
    {
        $this->post('/panel/masuk', [
            'email' => 'budi@laundryku.test',
            'password' => 'MemberBudi#2026!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', [
            'identity' => 'admin@laundryku.test',
            'password' => 'AdminOutlet#2026!',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_idor_protection_prevents_viewing_another_members_order_or_pdf(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $sari = User::where('email', 'sari@laundryku.test')->firstOrFail();

        $sariOrder = Order::where('user_id', $sari->id)->firstOrFail();

        $this->actingAs($budi)->get("/member/pesanan/{$sariOrder->id}")->assertForbidden();
        $this->actingAs($budi)->get("/member/pesanan/{$sariOrder->id}/struk-pdf")->assertForbidden();
        $this->actingAs($budi)->post("/member/pesanan/{$sariOrder->id}/batalkan")->assertForbidden();
    }

    public function test_progressive_account_lockout_triggers_after_5_failed_attempts(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', [
                'identity' => 'budi@laundryku.test',
                'password' => 'WrongPass123!',
            ]);
        }

        $budi->refresh();
        $this->assertTrue($budi->isLocked());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $budi->id,
            'action' => 'account_locked',
        ]);

        // Even with correct password, login must be blocked while locked
        $this->post('/masuk', [
            'identity' => 'budi@laundryku.test',
            'password' => 'MemberBudi#2026!',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_public_tracker_masks_customer_name_and_hides_address(): void
    {
        $response = $this->get('/cek-status?tiket=LDR-261205-0042&telepon4=7890');

        $response->assertOk();
        $response->assertSee('LDR-261205-0042');
        $response->assertSee('Bu** Sa*****');
        $response->assertDontSee('Budi Santoso');
        $response->assertDontSee('Jl. Melati No. 12');

        // Wrong last 4 phone digits must reject
        $bad = $this->get('/cek-status?tiket=LDR-261205-0042&telepon4=0000');
        $bad->assertOk();
        $bad->assertSee('tidak cocok');
    }

    public function test_password_hashes_use_argon2id_when_available(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $this->assertTrue(Hash::check('MemberBudi#2026!', $budi->password));
        if (defined('PASSWORD_ARGON2ID')) {
            $this->assertStringStartsWith('$argon2id$', $budi->password);
        }
    }

    public function test_upload_rejects_disguised_non_image_file_as_jpg(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $order = Order::where('user_id', $budi->id)->where('payment_status', '!=', 'paid')->firstOrFail();

        $fakeImage = UploadedFile::fake()->createWithContent('spoofed.jpg', "PLAIN_TEXT_NOT_A_REAL_JPEG_HEADER_0123456789");

        $this->actingAs($budi)->post("/member/pesanan/{$order->id}/bayar", [
            'method' => 'bank_transfer',
            'proof_photo' => $fakeImage,
        ])->assertSessionHasErrors('proof_photo');
    }

    public function test_server_side_calculator_cannot_be_tampered_below_minimum_qty(): void
    {
        $service = Service::where('code', 'KIL-REG')->firstOrFail();

        $res = $this->postJson('/api/estimasi-harga', [
            'outlet_id' => $service->outlet_id,
            'service_id' => $service->id,
            'qty' => 0.5, // min_qty is 3 kg
        ]);

        $res->assertOk()
            ->assertJson([
                'billable_qty' => 3,
                'subtotal_services' => 21000,
                'total_amount' => 21000,
            ]);
    }
}
