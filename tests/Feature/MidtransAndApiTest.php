<?php

namespace Tests\Feature;

use App\Database\PgBouncerPostgresConnection;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\MidtransCoreService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use PDO;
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

    public function test_pgbouncer_postgres_connection_formats_booleans_and_null_bindings_safely(): void
    {
        $conn = new PgBouncerPostgresConnection(static fn () => new PDO('sqlite::memory:'), 'forge');

        $prepared = $conn->prepareBindings([true, false, 42, 'abc', null]);
        $this->assertSame(['true', 'false', 42, 'abc', null], $prepared);

        $recorded = [];
        $stmt = new class($recorded) {
            public function __construct(private array &$recorded)
            {
            }

            public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
            {
                $this->recorded[$param] = [$value, $type];

                return true;
            }
        };

        $conn->bindValues($stmt, $prepared);

        $this->assertSame(['true', PDO::PARAM_STR], $recorded[1]);
        $this->assertSame(['false', PDO::PARAM_STR], $recorded[2]);
        $this->assertSame([42, PDO::PARAM_INT], $recorded[3]);
        $this->assertSame(['abc', PDO::PARAM_STR], $recorded[4]);
        $this->assertSame([null, PDO::PARAM_NULL], $recorded[5]);
    }

    public function test_midtrans_webhook_accepts_signed_dashboard_test_notification_and_wizard_steps_are_cohesive(): void
    {
        $serverKey = 'SB-Mid-server-TestKey-999';
        config()->set('services.midtrans.server_key', $serverKey);

        $orderId = 'payment_notif_test_123';
        $sig = hash('sha512', $orderId . '200' . '10000.00' . $serverKey);

        $this->postJson('/api/midtrans/notification', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $sig,
        ])->assertOk()->assertExactJson([
            'ok' => true,
            'test_notification' => true,
        ]);

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $this->actingAs($budi)->get('/member/pesan')
            ->assertOk()
            ->assertSee('1. Pilih Layanan')
            ->assertSee('2. Alamat & Jemput')
            ->assertSee('3. Pengantaran')
            ->assertSee('4. Pembayaran')
            ->assertDontSee('4. Ringkasan');
    }

    public function test_midtrans_core_supports_14_channels_and_renders_simulator_copy_codes(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-TestKey-999');
        config()->set('services.midtrans.is_production', false);

        $this->assertCount(14, MidtransCoreService::SUPPORTED_CHANNELS);
        $groupedKeys = array_merge(...array_values(MidtransCoreService::CHANNEL_GROUPS));
        $this->assertEqualsCanonicalizing(array_keys(MidtransCoreService::SUPPORTED_CHANNELS), $groupedKeys);
        $this->assertEqualsCanonicalizing(array_keys(MidtransCoreService::SUPPORTED_CHANNELS), array_keys(MidtransCoreService::CHANNEL_META));

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $order = Order::where('user_id', $budi->id)->where('payment_status', '!=', 'paid')->firstOrFail();

        Http::fake(function (HttpClientRequest $req) {
            $body = $req->data();
            $type = $body['payment_type'] ?? '';
            $orderId = $body['transaction_details']['order_id'] ?? 'ORD-FAKE';

            if ($type === 'cstore') {
                $store = $body['cstore']['store'] ?? 'alfamart';

                return Http::response([
                    'status_code' => '201',
                    'status_message' => 'Success, cstore transaction is successful',
                    'transaction_id' => 'trx-' . $store,
                    'order_id' => $orderId,
                    'payment_type' => 'cstore',
                    'store' => $store,
                    'payment_code' => '4716445267299195',
                ], 200);
            }

            if ($type === 'bank_transfer') {
                $bank = $body['bank_transfer']['bank'] ?? 'cimb';

                return Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'trx-' . $bank,
                    'order_id' => $orderId,
                    'payment_type' => 'bank_transfer',
                    'va_numbers' => [
                        ['bank' => $bank, 'va_number' => '7648999409578605'],
                    ],
                ], 200);
            }

            if ($type === 'echannel') {
                return Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'trx-mandiri',
                    'order_id' => $orderId,
                    'payment_type' => 'echannel',
                    'biller_code' => '70012',
                    'bill_key' => '889900112233',
                ], 200);
            }

            if ($type === 'shopeepay') {
                return Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'trx-spay',
                    'order_id' => $orderId,
                    'payment_type' => 'shopeepay',
                    'actions' => [
                        ['name' => 'deeplink-redirect', 'url' => 'https://simulator.sandbox.midtrans.com/shopeepay/payment-pin?referenceId=REF1'],
                    ],
                ], 200);
            }

            if (in_array($type, ['akulaku', 'kredivo'], true)) {
                return Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'trx-' . $type,
                    'order_id' => $orderId,
                    'payment_type' => $type,
                    'redirect_url' => "https://api.sandbox.midtrans.com/v1/redirect?type=merchant&paymentType={$type}",
                ], 200);
            }

            return Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-qris',
                'order_id' => $orderId,
                'payment_type' => 'qris',
                'qr_string' => '000201010212TESTQRISSTRING',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/fake-uuid/qr-code'],
                ],
            ], 200);
        });

        $svc = app(MidtransCoreService::class);

        $bca = $svc->charge($order->fresh(), 'va_bca');
        $bcaSim = $svc->simulatorInfo($bca);
        $this->assertSame('https://simulator.sandbox.midtrans.com/bca/va/index', $bcaSim['simulator_url']);
        $this->assertSame('va', $bcaSim['display_mode']);
        $this->assertSame('Salin Nomor VA', $bcaSim['copy_fields'][0]['button']);
        $this->actingAs($budi)->get("/member/pesanan/{$order->id}/bayar")
            ->assertOk()
            ->assertSee('neu-pay-logo', false)
            ->assertSee('BCA Virtual Account')
            ->assertSee('Salin Nomor VA')
            ->assertSee('https://simulator.sandbox.midtrans.com/bca/va/index')
            ->assertDontSee('ID.CO.LAUNDRYKU');

        $cimb = $svc->charge($order->fresh(), 'va_cimb');
        $cimbSim = $svc->simulatorInfo($cimb);
        $this->assertSame('https://simulator.sandbox.midtrans.com/openapi/va/index?bank=cimb', $cimbSim['simulator_url']);
        $this->assertSame('Salin Nomor VA', $cimbSim['copy_fields'][0]['button']);

        $bsi = $svc->charge($order->fresh(), 'va_bsi');
        $this->assertSame('https://simulator.sandbox.midtrans.com/openapi/va/index?bank=bsi', $svc->simulatorInfo($bsi)['simulator_url']);

        $spay = $svc->charge($order->fresh(), 'shopeepay');
        $spaySim = $svc->simulatorInfo($spay);
        $this->assertSame('Buka Simulator ShopeePay', $spaySim['simulator_cta']);
        $this->assertSame('Salin Kode Midtrans', $spaySim['copy_fields'][0]['button']);

        $aku = $svc->charge($order->fresh(), 'akulaku');
        $this->assertSame('Buka Simulator Akulaku PayLater', $svc->simulatorInfo($aku)['simulator_cta']);

        $krd = $svc->charge($order->fresh(), 'kredivo');
        $this->assertSame('Buka Simulator Kredivo PayLater', $svc->simulatorInfo($krd)['simulator_cta']);

        $indo = $svc->charge($order->fresh(), 'indomaret');
        $this->assertSame('https://simulator.sandbox.midtrans.com/indomaret/phoenix/index', $svc->simulatorInfo($indo)['simulator_url']);

        $alfa = $svc->charge($order->fresh(), 'alfamart');
        $this->assertSame('https://simulator.sandbox.midtrans.com/alfamart/index', $svc->simulatorInfo($alfa)['simulator_url']);
        $this->actingAs($budi)->get("/member/pesanan/{$order->id}/bayar")
            ->assertOk()
            ->assertSee('QRIS & E-Wallet')
            ->assertSee('Virtual Account Bank')
            ->assertSee('Minimarket / Gerai Retail')
            ->assertSee('PayLater / Cicilan')
            ->assertSee('Salin Kode Bayar')
            ->assertSee('https://simulator.sandbox.midtrans.com/alfamart/index');

        $mandiri = $svc->charge($order->fresh(), 'va_mandiri');
        $this->assertSame('https://simulator.sandbox.midtrans.com/openapi/va/index?bank=mandiri', $svc->simulatorInfo($mandiri)['simulator_url']);
        $this->actingAs($budi)->get("/member/pesanan/{$order->id}/bayar")
            ->assertOk()
            ->assertSee('Salin Biller Code')
            ->assertSee('Salin Bill Key');

        $qris = $svc->charge($order->fresh(), 'qris');
        $this->assertSame('https://simulator.sandbox.midtrans.com/v2/qris/index', $svc->simulatorInfo($qris)['simulator_url']);
        $this->actingAs($budi)->get("/member/pesanan/{$order->id}/bayar")
            ->assertOk()
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/fake-uuid/qr-code', false)
            ->assertSee('Salin Kode Midtrans')
            ->assertSee('Buka Simulator QRIS')
            ->assertSee('https://simulator.sandbox.midtrans.com/v2/qris/index')
            ->assertDontSee('URL Gambar QRIS (Paste ke Simulator QRIS)');
    }
}
