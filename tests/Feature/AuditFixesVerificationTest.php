<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Voucher;
use App\Services\NotificationService;
use App\Services\OrderWorkflowService;
use App\Services\RealtimeBroadcaster;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_handover_verify_payment_and_settle_cash_prevent_duplicate_payments(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $order = Order::where('outlet_id', $staf->outlet_id)
            ->where('payment_status', 'unpaid')
            ->where('status', '!=', 'dibatalkan')
            ->firstOrFail();

        $payment = Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'manual',
            'method' => 'bank_transfer',
            'amount' => $order->total_amount,
            'status' => 'pending',
            'reference_code' => 'AUDIT-PAY-001',
        ]);

        // First verification succeeds
        $this->actingAs($staf)
            ->post("/panel/serah-terima/verifikasi/{$payment->id}", ['decision' => 'approve'])
            ->assertRedirect();

        $order->refresh();
        $payment->refresh();
        $this->assertEquals('verified', $payment->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals($order->total_amount, $order->paid_amount);

        // Second approve and subsequent reject on already-verified payment are both ignored
        $this->actingAs($staf)
            ->post("/panel/serah-terima/verifikasi/{$payment->id}", ['decision' => 'approve'])
            ->assertSessionHas('warning');

        $this->actingAs($staf)
            ->post("/panel/serah-terima/verifikasi/{$payment->id}", ['decision' => 'reject'])
            ->assertSessionHas('warning');

        $this->assertEquals('verified', $payment->fresh()->status);
        $this->assertEquals($order->total_amount, $order->fresh()->paid_amount);

        // Settle cash on an already-paid order must NOT create another payment row
        $beforeCount = Payment::where('order_id', $order->id)->count();
        $this->actingAs($staf)
            ->post("/panel/serah-terima/tunai/{$order->id}")
            ->assertSessionHas('info');

        $this->assertEquals($beforeCount, Payment::where('order_id', $order->id)->count());
    }

    public function test_midtrans_webhook_prevents_double_dp_settlement_and_late_expire_override(): void
    {
        $serverKey = 'SB-Mid-server-Audit-123';
        config()->set('services.midtrans.server_key', $serverKey);

        $sari = User::where('email', 'sari@laundryku.test')->firstOrFail();
        $order = Order::where('user_id', $sari->id)->where('payment_status', '!=', 'paid')->firstOrFail();
        $order->update([
            'total_amount' => 100000,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
        ]);

        $midtransOrderId = $order->ticket_code . '-DP50';
        $payment = Payment::create([
            'order_id' => $order->id,
            'outlet_id' => $order->outlet_id,
            'gateway' => 'midtrans_core',
            'midtrans_order_id' => $midtransOrderId,
            'midtrans_payment_type' => 'bank_transfer',
            'method' => 'va_bca',
            'amount' => 50000,
            'status' => 'pending',
            'reference_code' => $midtransOrderId,
        ]);

        $sig = hash('sha512', $midtransOrderId . '200' . '50000' . $serverKey);
        $payload = [
            'order_id' => $midtransOrderId,
            'status_code' => '200',
            'gross_amount' => '50000',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'trx-dp-audit-1',
            'signature_key' => $sig,
        ];

        $this->postJson('/api/midtrans/notification', $payload)->assertOk();
        $this->assertEquals(50000, $order->fresh()->paid_amount);
        $this->assertEquals('dp_paid', $order->fresh()->payment_status);
        $this->assertEquals('verified', $payment->fresh()->status);

        // Duplicate settlement webhook on DP must NOT add 50000 again
        $this->postJson('/api/midtrans/notification', $payload)->assertOk();
        $this->assertEquals(50000, $order->fresh()->paid_amount);
        $this->assertEquals('dp_paid', $order->fresh()->payment_status);

        // Late expire webhook must NOT overwrite already-verified payment
        $this->postJson('/api/midtrans/notification', [
            'order_id' => $midtransOrderId,
            'status_code' => '200',
            'gross_amount' => '50000',
            'transaction_status' => 'expire',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertEquals('verified', $payment->fresh()->status);
        $this->assertEquals('dp_paid', $order->fresh()->payment_status);
    }

    public function test_member_cannot_pay_paid_or_cancelled_orders(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-Test');

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $paidOrder = Order::where('user_id', $budi->id)->where('payment_status', 'paid')->firstOrFail();

        $beforeCount = Payment::where('order_id', $paidOrder->id)->count();
        $this->actingAs($budi)
            ->post("/member/pesanan/{$paidOrder->id}/bayar", [
                'method' => 'bank_transfer',
                'reference_code' => 'DUP-999',
            ])
            ->assertRedirect(route('member.orders.show', $paidOrder));

        $this->assertEquals('paid', $paidOrder->fresh()->payment_status);
        $this->assertEquals($beforeCount, Payment::where('order_id', $paidOrder->id)->count());

        $cancelledOrder = Order::where('user_id', $budi->id)->where('payment_status', 'unpaid')->firstOrFail();
        $cancelledOrder->update(['status' => 'dibatalkan']);

        $this->actingAs($budi)
            ->post("/member/pesanan/{$cancelledOrder->id}/bayar/midtrans", ['channel' => 'qris'])
            ->assertSessionHasErrors('midtrans');
    }

    public function test_heavier_weighing_downgrades_paid_status_to_dp_paid(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $paidOrder = Order::with('items')
            ->where('outlet_id', $staf->outlet_id)
            ->where('payment_status', 'paid')
            ->whereHas('items')
            ->firstOrFail();

        $paidBefore = $paidOrder->total_amount;
        $paidOrder->update(['paid_amount' => $paidBefore]);

        app(OrderWorkflowService::class)->updateWeightAndRecalculate($paidOrder, 15.0, $staf);
        $fresh = $paidOrder->fresh();

        $this->assertGreaterThan($paidBefore, $fresh->total_amount);
        $this->assertEquals('dp_paid', $fresh->payment_status);
    }

    public function test_voucher_quota_is_rechecked_under_lock_inside_order_transaction(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $outlet = Outlet::firstOrFail();
        $service = Service::where('outlet_id', $outlet->id)->where('is_active', true)->firstOrFail();

        $voucher = Voucher::create([
            'outlet_id' => null,
            'code' => 'RACELAST1',
            'name' => 'Voucher Kuota Terakhir',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'max_discount' => 5000,
            'min_spend' => 10000,
            'quota_total' => 1,
            'quota_used' => 0,
            'per_member_limit' => 1,
            'first_order_only' => false,
            'can_stack_member_discount' => true,
            'valid_from' => now()->subDay()->toDateString(),
            'valid_until' => now()->addDay()->toDateString(),
            'is_active' => true,
        ]);

        // Simulate a concurrent transaction claiming the final voucher slot before consumeLockedVoucher runs
        Order::creating(function () use ($voucher) {
            DB::table('vouchers')->where('id', $voucher->id)->update(['quota_used' => 1]);
        });

        $beforeOrders = Order::count();
        try {
            app(OrderWorkflowService::class)->createOnlineOrder($budi, [
                'outlet_id' => $outlet->id,
                'service_id' => $service->id,
                'estimated_qty' => max(3, (float) $service->min_qty),
                'pickup_method' => 'self_dropoff',
                'return_method' => 'self_pickup',
                'voucher_code' => 'RACELAST1',
                'payment_method' => 'cash',
            ]);
            $this->fail('Expected RuntimeException when voucher quota ran out under lock.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Kuota pemakaian voucher', $e->getMessage());
        } finally {
            Order::flushEventListeners();
        }

        $this->assertEquals($beforeOrders, Order::count());
    }

    public function test_signed_socket_tokens_dynamic_csp_security_config_and_attachment_cleanup(): void
    {
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();

        $this->assertEquals(5, config('services.security.login_max_attempts'));
        $this->assertEquals(5, config('services.security.otp_expiry_minutes'));

        $panelHtml = $this->actingAs($admin)->get('/panel/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-socket-outlet-token="', $panelHtml);

        $memberHtml = $this->actingAs($budi)->get('/member')->assertOk()->getContent();
        $this->assertStringContainsString('data-socket-user-token="', $memberHtml);

        $token = RealtimeBroadcaster::signRoomToken('outlet:' . $admin->outlet_id);
        [$exp, $sig] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', "outlet:{$admin->outlet_id}:{$exp}", (string) config('services.realtime.internal_secret'));
        $this->assertTrue(hash_equals($expected, $sig));

        // Dynamic CSP connect-src from custom SOCKET_URL
        config()->set('services.realtime.socket_url', 'https://rt.example.test:4443');
        $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://rt.example.test:4443', $csp);
        $this->assertStringContainsString('wss://rt.example.test:4443', $csp);

        // Chat message & conversation deletion removes private attachment files from disk
        Storage::fake('local');
        Storage::disk('local')->put('private/chat_attachments/msg1.jpg', 'img1');
        Storage::disk('local')->put('private/chat_attachments/msg2.jpg', 'img2');

        $conv = ChatConversation::firstOrFail();
        $msg1 = ChatMessage::create([
            'conversation_id' => $conv->id,
            'sender_id' => $admin->id,
            'sender_role' => 'admin',
            'body' => 'Foto bukti 1',
            'attachment_path' => 'chat_attachments/msg1.jpg',
        ]);
        ChatMessage::create([
            'conversation_id' => $conv->id,
            'sender_id' => $admin->id,
            'sender_role' => 'admin',
            'body' => 'Foto bukti 2',
            'attachment_path' => 'chat_attachments/msg2.jpg',
        ]);

        $this->actingAs($admin)
            ->deleteJson("/panel/api/chat/messages/{$msg1->id}")
            ->assertOk();
        Storage::disk('local')->assertMissing('private/chat_attachments/msg1.jpg');
        Storage::disk('local')->assertExists('private/chat_attachments/msg2.jpg');

        $this->actingAs($admin)
            ->deleteJson("/panel/api/chat/conversations/{$conv->id}")
            ->assertOk();
        Storage::disk('local')->assertMissing('private/chat_attachments/msg2.jpg');
    }

    public function test_whatsapp_only_dispatches_after_commit_for_opted_in_members(): void
    {
        config()->set('services.whatsapp.enabled', true);
        config()->set('services.whatsapp.api_url', 'https://wa.example.test/send');
        config()->set('services.whatsapp.api_token', 'real-test-token-123');

        Http::fake([
            'https://wa.example.test/send' => Http::response(['status' => true], 200),
        ]);

        $notifier = app(NotificationService::class);
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $budi->update(['notify_order_updates' => true]);

        // 1. Staff never triggers member WhatsApp notifications
        $notifier->notify($staf, 'pesanan', 'Uji Staf', 'Tidak boleh ke WA pegawai');
        Http::assertNothingSent();

        // 2. Rolled-back transaction never dispatches WhatsApp
        try {
            DB::transaction(function () use ($notifier, $budi) {
                $notifier->notify($budi, 'pesanan', 'Rollback Order', 'Harus batal');
                throw new \RuntimeException('Force rollback');
            });
        } catch (\RuntimeException) {
            // expected
        }
        Http::assertNothingSent();

        // 3. sendWhatsApp=false (chat reply) skips WhatsApp
        $notifier->notify($budi, 'pesanan', 'Balasan Chat', 'Halo kak', sendWhatsApp: false);
        Http::assertNothingSent();

        // 4. Committed member order notification dispatches once
        $notifier->notify($budi, 'pesanan', 'Pesanan Selesai', 'Cucian sudah siap.');
        Http::assertSentCount(1);
    }

    public function test_public_and_auth_pages_hide_demo_credentials_and_expose_responsive_nav_toggle(): void
    {
        $this->get('/panel/masuk')
            ->assertOk()
            ->assertDontSee('Lihat akun demo')
            ->assertDontSee('SuperAdmin#2026!')
            ->assertDontSee('AdminOutlet#2026!')
            ->assertDontSee('StafOutlet#2026!')
            ->assertDontSee('KurirOutlet#2026!')
            ->assertDontSee('admin@laundryku.test');

        $this->get('/masuk')
            ->assertOk()
            ->assertDontSee('081234567890')
            ->assertDontSee('budi@laundryku.test');

        $this->get('/daftar')
            ->assertOk()
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('081234567890')
            ->assertDontSee('BUDI2026');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Coba tiket contoh')
            ->assertDontSee('LDR-261205-0042')
            ->assertSee('data-toggle-target="public-nav-links"', false);

        $this->get('/cek-status')
            ->assertOk()
            ->assertDontSee('Coba tiket contoh')
            ->assertDontSee('LDR-261205-0042');

        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $this->post('/panel/masuk', [
            'email' => $admin->email,
            'password' => 'AdminOutlet#2026!',
        ])->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_navigation_separation_wizard_service_gate_and_shopee_geocoding(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $kurir = User::where('email', 'kurir@laundryku.test')->firstOrFail();

        // Bottom nav renders strictly for member portal, never on public or operational panels
        $this->get('/')->assertOk()->assertDontSee('neu-bottom-nav');
        $this->actingAs($admin)->get('/panel/dashboard')->assertOk()->assertDontSee('neu-bottom-nav');
        $this->actingAs($kurir)->get('/panel/kurir/tugas')->assertOk()->assertDontSee('neu-bottom-nav');
        $this->actingAs($budi)->get('/member')
            ->assertOk()
            ->assertSee('has-bottom-nav')
            ->assertSee('neu-bottom-nav')
            ->assertSee('neu-bottom-fab');

        // Member order wizard requires explicit service selection before proceeding
        $wizardEmptyHtml = $this->actingAs($budi)->get('/member/pesan')
            ->assertOk()
            ->assertSee('data-wizard-next disabled aria-disabled="true"', false)
            ->getContent();
        $this->assertEquals(0, preg_match('/name="service_id"[^>]*checked/', $wizardEmptyHtml));

        $svc = Service::where('is_active', true)->firstOrFail();
        $wizardPickedHtml = $this->actingAs($budi)->get("/member/pesan?service_id={$svc->id}")
            ->assertOk()
            ->getContent();
        $this->assertEquals(1, preg_match('/name="service_id" value="' . $svc->id . '" checked/', $wizardPickedHtml));

        // Shopee-style geocode multi-result & reverse-geocode endpoints (offline deterministic via Http::fake)
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);

        $this->getJson('/api/geocode?q=plumbon')
            ->assertOk()
            ->assertJsonStructure(['lat', 'lng', 'label', 'results' => [['lat', 'lng', 'label', 'district', 'city']]]);

        $this->getJson('/api/reverse-geocode?lat=-6.7058&lng=108.4744')
            ->assertOk()
            ->assertJsonStructure(['lat', 'lng', 'label', 'district', 'city', 'province', 'postcode']);
    }
}
