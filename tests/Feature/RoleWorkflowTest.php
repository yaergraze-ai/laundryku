<?php

namespace Tests\Feature;

use App\Models\CourierTask;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_walkin_creates_order_label_and_audit_log_for_manual_discount(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $service = $staf->outlet->services()->firstOrFail();

        $res = $this->actingAs($staf)->post('/panel/terima-cucian', [
            'customer_name' => 'Pelanggan Walk-In Baru',
            'customer_phone' => '081999888777',
            'service_id' => $service->id,
            'weight_qty' => 4,
            'manual_discount' => 2000,
            'mark_paid' => 1,
        ]);

        $order = Order::latest('id')->firstOrFail();
        $res->assertRedirect(route('panel.label', $order));
        $this->assertEquals('walk_in', $order->order_source);
        $this->assertEquals('paid', $order->payment_status);

        $this->actingAs($staf)->get("/panel/label/{$order->id}")
            ->assertOk()
            ->assertSee($order->ticket_code);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'manual_discount',
            'target_id' => $order->id,
        ]);
    }

    public function test_courier_can_complete_assigned_delivery_with_cod_collection(): void
    {
        $kurir = User::where('email', 'kurir@laundryku.test')->firstOrFail();
        $task = CourierTask::where('courier_id', $kurir->id)
            ->where('status', 'assigned')
            ->firstOrFail();

        $this->actingAs($kurir)->post("/panel/kurir/tugas/{$task->id}/mulai")->assertRedirect();
        $this->assertEquals('on_the_way', $task->fresh()->status);

        $this->actingAs($kurir)->post("/panel/kurir/tugas/{$task->id}/selesai", [
            'receiver_name' => 'Sari Wulandari',
            'cod_collected_amount' => $task->order->total_amount,
            'note' => 'Diterima langsung',
        ])->assertRedirect();

        $task->refresh();
        $this->assertEquals('completed', $task->status);
        $this->assertEquals('selesai', $task->order->fresh()->status);
        $this->assertEquals('paid', $task->order->fresh()->payment_status);
    }

    public function test_admin_and_superadmin_pages_and_exports_render_cleanly(): void
    {
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $super = User::where('email', 'superadmin@laundryku.test')->firstOrFail();

        $this->actingAs($admin)->get('/panel/dashboard')->assertOk()->assertSee('Omzet 30 hari terakhir');
        $this->actingAs($admin)->get('/panel/laporan/csv')->assertOk();
        $this->actingAs($admin)->get('/panel/laporan/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        // Admin cannot access Superadmin global settings
        $this->actingAs($admin)->get('/panel/superadmin/pengaturan')->assertForbidden();

        // Superadmin can access outlets, accounts, settings & combined PDF
        $this->actingAs($super)->get('/panel/superadmin/outlet')->assertOk()->assertSee('Outlet Plumbon');
        $this->actingAs($super)->get('/panel/superadmin/akun')->assertOk();
        $this->actingAs($super)->get('/panel/superadmin/pengaturan')->assertOk()->assertSee('Status Integrasi Real');
        $this->actingAs($super)->get('/panel/superadmin/laporan-gabungan/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
