<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\CourierTask;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompleteScreensParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_typewriter_reviews_and_stepped_auth_screens_render(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-typewriter="Cucian bersih, rapi, dijemput ke rumah."', false)
            ->assertSee('Cucian bersih, rapi, dijemput ke rumah.');

        $this->get('/ulasan')
            ->assertOk()
            ->assertSee('Ulasan pelanggan')
            ->assertSee('Outlet Plumbon');

        foreach (['/masuk', '/panel/masuk', '/daftar'] as $authPath) {
            $this->get($authPath)
                ->assertOk()
                ->assertSee('neu-auth-body', false)
                ->assertSee('data-auth-wizard', false)
                ->assertSee('Selanjutnya');
        }
    }

    public function test_member_complaints_chat_reviews_and_weight_confirmation_flow(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();

        $this->actingAs($budi)->get('/member/komplain')
            ->assertOk()
            ->assertSee('KMP-261130-0008');

        $complaint = Complaint::where('complaint_code', 'KMP-261130-0008')->firstOrFail();
        $this->actingAs($budi)->post("/member/komplain/{$complaint->id}/balas", [
            'message' => 'Terima kasih, kupon penggantinya sudah masuk akun saya.',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaint_messages', [
            'complaint_id' => $complaint->id,
            'sender_role' => 'member',
            'message' => 'Terima kasih, kupon penggantinya sudah masuk akun saya.',
        ]);

        $this->actingAs($budi)->get('/member/ulasan')
            ->assertOk()
            ->assertSee('Ulasan saya');

        $diffOrder = Order::where('ticket_code', 'LDR-261205-0046')->firstOrFail();
        $this->actingAs($budi)->get("/member/pesanan/{$diffOrder->id}/konfirmasi-berat")
            ->assertOk()
            ->assertSee('Konfirmasi selisih berat timbangan')
            ->assertSee('berbeda lebih dari 20%');

        $this->actingAs($budi)->post("/member/pesanan/{$diffOrder->id}/setujui-berat")
            ->assertRedirect(route('member.orders.show', $diffOrder));

        $diffOrder->refresh();
        $this->assertNotNull($diffOrder->weight_confirmed_at);
    }

    public function test_panel_upgraded_screens_and_superadmin_complaint_monitoring(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $kurir = User::where('email', 'kurir@laundryku.test')->firstOrFail();
        $super = User::where('email', 'superadmin@laundryku.test')->firstOrFail();

        $this->actingAs($staf)->get('/panel/serah-terima')
            ->assertOk()
            ->assertSee('Input &amp; verifikasi timbang', false);

        $order = Order::where('ticket_code', 'LDR-261205-0046')->firstOrFail();
        $this->actingAs($staf)->post("/panel/kanban/{$order->id}/timbang", [
            'final_qty' => 7.0,
            'weighing_note' => 'Tambahan bedcover tipis terhitung di timbangan.',
        ])->assertRedirect();
        $this->assertEquals('Tambahan bedcover tipis terhitung di timbangan.', $order->fresh()->weighing_note);

        $courierTask = CourierTask::where('courier_id', $kurir->id)->firstOrFail();
        $this->actingAs($kurir)->get("/panel/kurir/tugas/{$courierTask->id}")
            ->assertOk()
            ->assertSee('Riwayat tugas selesai hari ini');

        $this->actingAs($admin)->get('/panel/ulasan?filter=unreplied')
            ->assertOk()
            ->assertSee('Skor rata-rata outlet');

        $this->actingAs($admin)->get('/panel/pesanan')
            ->assertOk()
            ->assertSee('Tugas menunggu kurir &amp; perlu reschedule', false);

        $pendingTask = CourierTask::where('outlet_id', $admin->outlet_id)
            ->whereIn('status', ['pending', 'failed'])
            ->firstOrFail();
        $slot = TimeSlot::where('outlet_id', $admin->outlet_id)->firstOrFail();

        $this->actingAs($admin)->post("/panel/pesanan/tugas-kurir/{$pendingTask->id}/jadwalkan-ulang", [
            'time_slot_id' => $slot->id,
            'courier_id' => $kurir->id,
        ])->assertRedirect();

        $this->assertEquals('assigned', $pendingTask->fresh()->status);

        $complaint = Complaint::where('outlet_id', $admin->outlet_id)->firstOrFail();
        $this->actingAs($admin)->post("/panel/komplain/{$complaint->id}/tindak", [
            'status' => 'investigating',
            'resolution_type' => 'compensation',
            'claim_amount' => 125000,
            'resolution_note' => 'Klaim melebihi batas outlet dan dieskalasi ke pusat.',
        ])->assertRedirect();
        $this->assertEquals('pending', $complaint->fresh()->escalation_status);

        $this->actingAs($super)->get('/panel/superadmin/monitoring-komplain')
            ->assertOk()
            ->assertSee('Monitoring komplain &amp; kualitas outlet', false)
            ->assertSee('KMP-261201-0012');

        $this->actingAs($super)->post("/panel/superadmin/monitoring-komplain/{$complaint->id}/eskalasi", [
            'decision' => 'approve',
            'note' => 'Disetujui pusat untuk transfer kompensasi.',
        ])->assertRedirect();

        $complaint->refresh();
        $this->assertEquals('approved', $complaint->escalation_status);
        $this->assertEquals('resolved', $complaint->status);
    }

    public function test_interlinked_dashboards_grouped_sidebar_and_no_raw_arrows(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $super = User::where('email', 'superadmin@laundryku.test')->firstOrFail();

        $homeRes = $this->get('/');
        $homeRes->assertOk()
            ->assertDontSee('&rsaquo;', false)
            ->assertDontSee('&lsaquo;', false)
            ->assertDontSee('&rarr;', false)
            ->assertDontSee('&larr;', false);

        $this->get('/masuk')
            ->assertOk()
            ->assertDontSee('&rsaquo;', false)
            ->assertDontSee('&lsaquo;', false);

        $memberDash = $this->actingAs($budi)->get('/member');
        $memberDash->assertOk()
            ->assertSee('Pantau cucian')
            ->assertSee('Riwayat poin')
            ->assertSee('Buka komplain')
            ->assertSee('Lihat ulasan')
            ->assertDontSee('&rsaquo;', false)
            ->assertDontSee('&larr;', false);

        $adminDash = $this->actingAs($admin)->get('/panel/dashboard');
        $adminDash->assertOk()
            ->assertSee('data-sidebar-accordion', false)
            ->assertSee('data-sidebar-group-toggle', false)
            ->assertSee('neu-sidebar-dots', false)
            ->assertDontSee('neu-sidebar-group-pill', false)
            ->assertDontSee('data-socket-indicator', false)
            ->assertDontSee('neu-live-pill', false)
            ->assertSee(route('panel.orders', ['filter' => 'late_risk']), false)
            ->assertSee(route('panel.orders', ['filter' => 'unassigned']), false)
            ->assertSee(route('panel.complaints'), false)
            ->assertSee(route('panel.reviews'), false)
            ->assertDontSee('&rsaquo;', false)
            ->assertDontSee('&rarr;', false);

        $staff = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $this->actingAs($staff)->get('/panel/kanban')
            ->assertOk()
            ->assertSee('Antrean kanban')
            ->assertSee('Terima cucian')
            ->assertSee('Serah terima')
            ->assertSee('Rekap kas')
            ->assertDontSee('data-sidebar-group-toggle', false)
            ->assertDontSee('data-socket-indicator', false)
            ->assertDontSee('neu-live-pill', false);

        $this->actingAs($admin)->get('/panel/pesanan?filter=late_risk')
            ->assertOk()
            ->assertSee('Reset filter');

        $this->actingAs($admin)->get('/panel/pesanan?filter=unassigned')
            ->assertOk()
            ->assertSee('Reset filter');

        $this->actingAs($super)->get('/panel/dashboard')
            ->assertOk()
            ->assertSee('Pusat Superadmin')
            ->assertSee(route('panel.superadmin.complaints'), false)
            ->assertSee(route('panel.superadmin.combined-reports'), false);

        $this->actingAs($super)->get('/panel/superadmin/laporan-gabungan')
            ->assertOk()
            ->assertSee('Buka outlet');
    }

    public function test_member_full_crud_courier_command_center_staff_overview_and_panel_profile(): void
    {
        Storage::fake('local');

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $sari = User::where('email', 'sari@laundryku.test')->firstOrFail();
        $kesambi = Outlet::where('code', 'KSB')->firstOrFail();

        $budiAddress = UserAddress::where('user_id', $budi->id)->firstOrFail();
        $this->actingAs($budi)->get("/member/alamat?edit={$budiAddress->id}")
            ->assertOk()
            ->assertSee('Ubah alamat tersimpan');

        $this->actingAs($sari)->put("/member/alamat/{$budiAddress->id}", [
            'label' => 'IDOR Hack',
            'recipient_name' => 'Intruder',
            'recipient_phone' => '081111111111',
            'full_address' => 'Jalan Palsu',
            'latitude' => -6.7,
            'longitude' => 108.4,
        ])->assertForbidden();

        $this->actingAs($budi)->put("/member/alamat/{$budiAddress->id}", [
            'label' => 'Rumah Utama Baru',
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'full_address' => 'Jl. Melati Baru No. 88, Plumbon, Cirebon',
            'courier_note' => 'Bel gerbang coklat',
            'latitude' => -6.7168,
            'longitude' => 108.4855,
            'is_primary' => 1,
        ])->assertRedirect(route('member.addresses'));

        $this->assertEquals('Rumah Utama Baru', $budiAddress->fresh()->label);

        $avatarFile = UploadedFile::fake()->image('avatar.png', 120, 120);
        $this->actingAs($budi)->put('/member/profil', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@laundryku.test',
            'home_address' => 'Jl. Melati Baru No. 88, Plumbon, Cirebon',
            'avatar' => $avatarFile,
        ])->assertRedirect(route('member.profile'));

        $budi->refresh();
        $this->assertStringStartsWith('avatars/', (string) $budi->avatar_url);

        $this->actingAs($budi)->put('/member/profil/preferensi', [
            'preferred_outlet_id' => $kesambi->id,
            'default_laundry_note' => 'Setrika ekstra rapi untuk kemeja kerja',
            'notify_order_updates' => 1,
        ])->assertRedirect(route('member.profile'));

        $this->actingAs($budi)->get('/member/pesan')
            ->assertOk()
            ->assertSee('Setrika ekstra rapi untuk kemeja kerja');

        $kurir = User::where('email', 'kurir@laundryku.test')->firstOrFail();
        $this->actingAs($kurir)->get('/panel/kurir/tugas')
            ->assertOk()
            ->assertSee('courier-route-root')
            ->assertSee('Setoran COD');

        $this->actingAs($kurir)->getJson('/panel/api/kurir/tugas')
            ->assertOk()
            ->assertJsonStructure(['outlet' => ['name', 'lat', 'lng'], 'courier' => ['name', 'vehicle_type', 'vehicle_plate'], 'tasks']);

        $this->actingAs($kurir)->post('/panel/kurir/ketersediaan')->assertRedirect();
        $this->assertFalse((bool) $kurir->fresh()->courier_available);

        $courierTask = CourierTask::where('courier_id', $kurir->id)
            ->whereIn('status', ['pending', 'assigned'])
            ->firstOrFail();
        $this->actingAs($kurir)->postJson("/panel/kurir/tugas/{$courierTask->id}/mulai")
            ->assertOk()
            ->assertJsonPath('status', 'on_the_way');

        $this->actingAs($kurir)->get('/panel/kurir/setoran-cod')
            ->assertOk()
            ->assertSee('Setoran COD');

        $this->actingAs($kurir)->get('/panel/profil')
            ->assertOk()
            ->assertSee('Pengaturan kurir');

        $this->actingAs($kurir)->put('/panel/profil', [
            'name' => $kurir->name,
            'phone' => $kurir->phone,
            'email' => $kurir->email,
            'home_address' => 'Jl. Karangmulya Raya No. 9, Plumbon',
            'shift_label' => 'Shift Siang (13.00 - 21.00)',
            'vehicle_type' => 'Motor Roda Tiga',
            'vehicle_plate' => 'E 9901 KK',
            'courier_available' => 1,
        ])->assertRedirect(route('panel.profile'));

        $kurir->refresh();
        $this->assertEquals('E 9901 KK', $kurir->vehicle_plate);
        $this->assertTrue((bool) $kurir->courier_available);

        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $this->actingAs($staf)->get('/panel/staf/ringkasan')
            ->assertOk()
            ->assertSee('Ringkasan shift')
            ->assertSee('Perlu ditimbang');

        $order = Order::where('outlet_id', $staf->outlet_id)->firstOrFail();
        $this->actingAs($staf)->post("/panel/staf/pesanan/{$order->id}/catatan", [
            'weighing_note' => 'Prioritas antar sore karena acara kantor',
        ])->assertRedirect();

        $this->assertEquals('Prioritas antar sore karena acara kantor', $order->fresh()->weighing_note);
    }

    public function test_qr_scanner_expenses_inventory_whatsapp_settings_and_pwa_assets(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $super = User::where('email', 'superadmin@laundryku.test')->firstOrFail();

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(), payment=()');

        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));

        $this->actingAs($staf)->get('/panel/scan-qr')
            ->assertOk()
            ->assertSee('Scan QR label tiket');

        $this->actingAs($staf)->getJson('/panel/api/scan/LDR-261205-0042')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('order.ticket_code', 'LDR-261205-0042');

        $this->actingAs($admin)->get('/panel/pengeluaran-stok')
            ->assertOk()
            ->assertSee('Laba bersih (bulan ini)')
            ->assertSee('Pelembut');

        $this->actingAs($admin)->post('/panel/pengeluaran', [
            'expense_date' => now()->toDateString(),
            'category' => 'deterjen_parfum',
            'description' => 'Beli pewangi sakura tambahan',
            'amount' => 75000,
        ])->assertRedirect();

        $expense = OutletExpense::where('description', 'Beli pewangi sakura tambahan')->firstOrFail();
        $this->actingAs($admin)->delete("/panel/pengeluaran/{$expense->id}")->assertRedirect();
        $this->assertDatabaseMissing('outlet_expenses', ['id' => $expense->id]);

        $this->actingAs($admin)->post('/panel/inventori', [
            'name' => 'Gantungan Baju Kayu',
            'unit' => 'pcs',
            'stock_qty' => 20,
            'min_stock_qty' => 5,
            'unit_cost' => 4500,
        ])->assertRedirect();

        $inv = InventoryItem::where('name', 'Gantungan Baju Kayu')->firstOrFail();
        $this->actingAs($staf)->post("/panel/inventori/{$inv->id}/stok", ['delta' => -3])->assertRedirect();
        $this->assertEquals(17.0, (float) $inv->fresh()->stock_qty);

        $this->actingAs($admin)->get('/panel/laporan')
            ->assertOk()
            ->assertSee('Laba bersih outlet');

        $this->actingAs($super)->get('/panel/superadmin/laporan-gabungan')
            ->assertOk()
            ->assertSee('Laba bersih');

        $this->actingAs($super)->get('/panel/superadmin/pengaturan')
            ->assertOk()
            ->assertSee('WhatsApp Gateway API');

        config()->set('services.whatsapp.enabled', false);
        config()->set('services.whatsapp.api_token', '');

        $this->actingAs($super)->post('/panel/superadmin/pengaturan/test-whatsapp', [
            'test_phone' => '081234567890',
        ])->assertSessionHasErrors('wa_test');
    }
}
