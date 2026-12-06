<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\CourierTask;
use App\Models\MemberLevel;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectedWorkflowAndPoolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_end_to_end_connected_courier_pool_staff_kanban_fail_reschedule_and_cod_loop(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $kurir1 = User::where('email', 'kurir@laundryku.test')->firstOrFail();
        $kurir2 = User::where('email', 'kurir2@laundryku.test')->firstOrFail();
        $outlet = Outlet::where('code', 'PLB')->firstOrFail();
        $service = Service::where('outlet_id', $outlet->id)->where('code', 'KIL-REG')->firstOrFail();
        $pickupSlot = TimeSlot::where('outlet_id', $outlet->id)->where('slot_type', 'pickup')->firstOrFail();

        // 1. Member submits pickup_courier + delivery_courier order -> enters Bursa Orderan (pending, courier_id=null)
        $this->actingAs($budi)->post('/member/pesan', [
            'outlet_id' => $outlet->id,
            'service_id' => $service->id,
            'estimated_qty' => 4,
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'pickup_slot_id' => $pickupSlot->id,
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $pickupTask = CourierTask::where('order_id', $order->id)
            ->where('task_type', 'pickup')
            ->firstOrFail();

        $this->assertNull($pickupTask->courier_id);
        $this->assertEquals('pending', $pickupTask->status);

        // Available couriers & outlet admin receive notification
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $kurir1->id,
            'title' => "Orderan jemput baru: {$order->ticket_code}",
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $kurir2->id,
            'title' => "Orderan jemput baru: {$order->ticket_code}",
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'title' => "Pesanan jemput baru: {$order->ticket_code}",
        ]);

        // 2. Courier 1 claims task; Courier 2 gets 409 anti-double-claim conflict
        $this->actingAs($kurir1)
            ->postJson("/panel/kurir/tugas/{$pickupTask->id}/ambil")
            ->assertOk()
            ->assertJsonPath('status', 'assigned');

        $this->actingAs($kurir2)
            ->postJson("/panel/kurir/tugas/{$pickupTask->id}/ambil")
            ->assertStatus(409);

        // 3. Courier 1 releases back to pool -> Courier 2 claims, starts & completes pickup
        $this->actingAs($kurir1)
            ->postJson("/panel/kurir/tugas/{$pickupTask->id}/lepas")
            ->assertOk();

        $pickupTask->refresh();
        $this->assertNull($pickupTask->courier_id);
        $this->assertEquals('pending', $pickupTask->status);

        $this->actingAs($kurir2)
            ->postJson("/panel/kurir/tugas/{$pickupTask->id}/ambil")
            ->assertOk();

        $this->actingAs($kurir2)
            ->postJson("/panel/kurir/tugas/{$pickupTask->id}/mulai")
            ->assertOk()
            ->assertJsonPath('status', 'on_the_way');

        $this->actingAs($kurir2)
            ->post("/panel/kurir/tugas/{$pickupTask->id}/selesai", [
                'receiver_name' => 'Budi Santoso',
                'cod_collected_amount' => 0,
            ])->assertRedirect();

        $this->assertEquals('completed', $pickupTask->fresh()->status);
        $this->assertEquals('baru_masuk', $order->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $staf->id,
            'title' => "Cucian {$order->ticket_code} tiba di outlet",
        ]);

        // 4. Staff weighs & moves order to siap_ambil; skipping delivery_courier straight to selesai is blocked
        $this->actingAs($staf)->post("/panel/kanban/{$order->id}/timbang", [
            'final_qty' => 4,
        ])->assertRedirect();

        $this->actingAs($staf)
            ->postJson("/panel/api/kanban/{$order->id}/move", ['status' => 'selesai'])
            ->assertStatus(422);

        $this->actingAs($staf)
            ->postJson("/panel/api/kanban/{$order->id}/move", ['status' => 'siap_ambil'])
            ->assertOk()
            ->assertJsonPath('status', 'siap_ambil');

        $deliveryTask = CourierTask::where('order_id', $order->id)
            ->where('task_type', 'delivery')
            ->firstOrFail();

        $this->assertNull($deliveryTask->courier_id);
        $this->assertEquals('pending', $deliveryTask->status);

        // 5. Courier 1 claims delivery, starts, marks failed -> order reverts to siap_ambil & Admin notified
        $this->actingAs($kurir1)
            ->postJson("/panel/kurir/tugas/{$deliveryTask->id}/ambil")
            ->assertOk();

        $this->actingAs($kurir1)
            ->postJson("/panel/kurir/tugas/{$deliveryTask->id}/mulai")
            ->assertOk();

        $this->actingAs($kurir1)
            ->post("/panel/kurir/tugas/{$deliveryTask->id}/gagal", [
                'failure_reason' => 'Rumah sedang kosong tidak ada penerima',
            ])->assertRedirect();

        $this->assertEquals('failed', $deliveryTask->fresh()->status);
        $this->assertEquals('siap_ambil', $order->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'title' => "Tugas kurir {$order->ticket_code} gagal — perlu reschedule",
        ]);

        // 6. Admin reschedules to Courier 2 -> Courier 2 starts & completes with COD
        $deliverySlot = TimeSlot::where('outlet_id', $outlet->id)->where('slot_type', 'delivery')->firstOrFail();
        $this->actingAs($admin)->post("/panel/pesanan/tugas-kurir/{$deliveryTask->id}/jadwalkan-ulang", [
            'time_slot_id' => $deliverySlot->id,
            'courier_id' => $kurir2->id,
        ])->assertRedirect();

        $deliveryTask->refresh();
        $this->assertEquals('assigned', $deliveryTask->status);
        $this->assertEquals($kurir2->id, $deliveryTask->courier_id);

        $this->actingAs($kurir2)
            ->postJson("/panel/kurir/tugas/{$deliveryTask->id}/mulai")
            ->assertOk();

        $this->actingAs($kurir2)
            ->post("/panel/kurir/tugas/{$deliveryTask->id}/selesai", [
                'receiver_name' => 'Budi Santoso',
                'cod_collected_amount' => $order->fresh()->total_amount,
            ])->assertRedirect();

        $order->refresh();
        $this->assertEquals('selesai', $order->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertGreaterThan(0, $order->points_earned);
    }

    public function test_role_boundaries_scanner_cash_recap_inventory_and_member_level_permissions(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $super = User::where('email', 'superadmin@laundryku.test')->firstOrFail();
        $kurir1 = User::where('email', 'kurir@laundryku.test')->firstOrFail();

        // Staff home route is Ringkasan shift
        $this->assertEquals('panel.staff.overview', $staf->homeRoute());

        // Kurir on /panel/scan-qr sees panel.kurir.tugas (never panel.kanban) & gets pool claim info without 403 links
        $this->actingAs($kurir1)->get('/panel/scan-qr')
            ->assertOk()
            ->assertSee(route('panel.kurir.tugas'), false)
            ->assertDontSee(route('panel.kanban'), false);

        $this->actingAs($kurir1)->getJson('/panel/api/scan/LDR-261205-0047')
            ->assertOk()
            ->assertJsonPath('order.can_claim_task', true)
            ->assertJsonPath('order.courier_task_url', null)
            ->assertJsonPath('order.move_url', null)
            ->assertJsonPath('order.label_url', null)
            ->assertJsonPath('order.handover_url', null);

        // Staf on /panel/scan-qr never gets courier_task_url (eliminating 403), and delivery-courier READY orders cannot advance
        $this->actingAs($staf)->getJson('/panel/api/scan/LDR-261205-0048')
            ->assertOk()
            ->assertJsonPath('order.courier_task_url', null)
            ->assertJsonPath('order.can_advance', false);

        // Staf on /panel/rekap-kas filters metode=cod cleanly without link to panel.kurir.tugas
        $this->actingAs($staf)->get('/panel/rekap-kas?metode=cod')
            ->assertOk()
            ->assertSee('COD')
            ->assertDontSee(route('panel.kurir.tugas'), false);

        // Staf on /panel/pengeluaran-stok sees inventory-only KPIs (no Laba bersih outlet financials)
        $this->actingAs($staf)->get('/panel/pengeluaran-stok')
            ->assertOk()
            ->assertSee('Stok bahan cucian outlet')
            ->assertDontSee('Laba bersih (bulan ini)');

        // MemberLevel global rule update: Admin gets 403, Superadmin gets redirect (302)
        $level = MemberLevel::firstOrFail();
        $this->actingAs($admin)->put("/panel/member-level/{$level->id}", [
            'min_cumulative_spend' => 100000,
            'discount_percent' => 10,
            'point_multiplier' => 1.5,
        ])->assertForbidden();

        $this->actingAs($super)->put("/panel/member-level/{$level->id}", [
            'min_cumulative_spend' => $level->min_cumulative_spend,
            'discount_percent' => $level->discount_percent,
            'point_multiplier' => $level->point_multiplier,
        ])->assertRedirect();

        // Member self_dropoff + delivery_courier requires address/lat/lng and works once provided
        $outlet = Outlet::where('code', 'PLB')->firstOrFail();
        $service = Service::where('outlet_id', $outlet->id)->firstOrFail();
        $this->actingAs($budi)->post('/member/pesan', [
            'outlet_id' => $outlet->id,
            'service_id' => $service->id,
            'estimated_qty' => 3,
            'pickup_method' => 'self_dropoff',
            'return_method' => 'delivery_courier',
            'payment_method' => 'cod',
        ])->assertSessionHasErrors(['pickup_address', 'pickup_lat', 'pickup_lng']);

        $this->actingAs($budi)->post('/member/pesan', [
            'outlet_id' => $outlet->id,
            'service_id' => $service->id,
            'estimated_qty' => 3,
            'pickup_method' => 'self_dropoff',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Plumbon',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'payment_method' => 'cod',
        ])->assertRedirect();

        // Panel notification click-through marks read and respects ownership (IDOR check)
        $notif = AppNotification::where('user_id', $staf->id)->first();
        if (! $notif) {
            $notif = AppNotification::create([
                'user_id' => $staf->id,
                'category' => 'pesanan',
                'title' => 'Tes notifikasi staf',
                'message' => 'Klik untuk buka kanban',
                'link_url' => route('panel.kanban'),
            ]);
        }
        $this->actingAs($kurir1)->get("/panel/notifikasi/{$notif->id}")->assertForbidden();
        $this->actingAs($staf)->get("/panel/notifikasi/{$notif->id}")->assertRedirect($notif->link_url);
        $this->assertNotNull($notif->fresh()->read_at);
    }
}
