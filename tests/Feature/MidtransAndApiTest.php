<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_rest_api_endpoints_return_expected_payloads(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'laravel',
                'database',
                'rust_engine' => ['online', 'mode'],
                'socketio' => ['online', 'url'],
                'midtrans_core' => ['configured', 'environment'],
            ]);

        $this->getJson('/api/v1/services')
            ->assertOk()
            ->assertJsonStructure(['outlets', 'services', 'addons', 'vouchers']);

        $this->getJson('/api/v1/track/LDR-261205-0042?telepon4=7890')
            ->assertOk()
            ->assertJsonFragment(['ticket_code' => 'LDR-261205-0042', 'customer_masked' => 'Bu** Sa*****']);
    }

    public function test_panel_api_powers_dndkit_kanban_and_tanstack_table(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();

        $this->actingAs($staf)
            ->getJson('/panel/api/kanban')
            ->assertOk()
            ->assertJsonStructure(['outlet_id', 'columns', 'orders']);

        $this->actingAs($admin)
            ->getJson('/panel/api/orders')
            ->assertOk()
            ->assertJsonStructure(['outlet_id', 'orders']);

        $order = Order::where('outlet_id', $staf->outlet_id)->where('status', 'baru_masuk')->firstOrFail();
        $this->actingAs($staf)
            ->postJson("/panel/api/kanban/{$order->id}/move", ['status' => 'dicuci'])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'dicuci']);
    }

    public function test_midtrans_core_api_requires_env_server_key_before_charge(): void
    {
        config()->set('services.midtrans.server_key', '');

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $order = Order::where('user_id', $budi->id)->where('payment_status', '!=', 'paid')->firstOrFail();

        $this->actingAs($budi)
            ->post("/member/pesanan/{$order->id}/bayar/midtrans", ['channel' => 'va_bca'])
            ->assertSessionHasErrors('midtrans');
    }

    public function test_midtrans_webhook_verifies_sha512_signature_and_settles_order(): void
    {
        $serverKey = 'SB-Mid-server-TestKey-999';
        config()->set('services.midtrans.server_key', $serverKey);

        $sari = User::where('email', 'sari@laundryku.test')->firstOrFail();
        $order = Order::where('user_id', $sari->id)->where('payment_status', '!=', 'paid')->firstOrFail();

        $midtransOrderId = $order->ticket_code . '-M112233';
        $payment = Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'midtrans_core',
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_payment_type' => 'bank_transfer',
            'va_bank' => 'BCA',
            'va_number' => '12345678901',
            'method' => 'va_bca',
            'amount' => $order->total_amount,
            'status' => 'pending',
            'reference_code' => $midtransOrderId,
        ]);

        // 1. Invalid signature must be rejected (403)
        $this->postJson('/api/midtrans/notification', [
            'order_id' => $midtransOrderId,
            'status_code' => '200',
            'gross_amount' => (string) $order->total_amount,
            'transaction_status' => 'settlement',
            'signature_key' => 'tampered-invalid-signature',
        ])->assertForbidden();

        $this->assertDatabaseHas('audit_logs', ['action' => 'midtrans_webhook_invalid_signature']);

        // 2. Valid SHA-512 signature settles payment and marks order paid
        $validSig = hash('sha512', $midtransOrderId . '200' . $order->total_amount . $serverKey);

        $this->postJson('/api/midtrans/notification', [
            'order_id' => $midtransOrderId,
            'status_code' => '200',
            'gross_amount' => (string) $order->total_amount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'trx-midtrans-test-001',
            'signature_key' => $validSig,
        ])->assertOk()->assertJson(['ok' => true, 'payment_status' => 'verified']);

        $this->assertEquals('verified', $payment->fresh()->status);
        $this->assertEquals('paid', $order->fresh()->payment_status);
    }

    public function test_upgraded_pages_contain_images_bottom_nav_three_swiper_dnd_and_tanstack(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('hero-linen-atelier.jpg')
            ->assertSee('illustration-courier-pickup.jpg')
            ->assertSee('three-linen-stage')
            ->assertSee('js-promo-swiper')
            ->assertDontSee('neu-bottom-nav');

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $this->actingAs($budi)->get('/member')
            ->assertOk()
            ->assertSee('neu-bottom-nav')
            ->assertSee('neu-bottom-fab');

        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $this->actingAs($staf)->get('/panel/kanban')->assertOk()->assertSee('kanban-dnd-root');

        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $this->actingAs($admin)->get('/panel/dashboard')->assertOk()->assertSee('orders-tanstack-root');
    }
}
