<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatAndInventoryEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_inventory_one_by_one_crud_expense_edit_and_report_to_admin_flow(): void
    {
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $kurir = User::where('email', 'kurir@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();

        $lavender = InventoryItem::where('outlet_id', $staf->outlet_id)
            ->where('name', 'Pelembut & Pewangi Lavender')
            ->firstOrFail();

        // 1. Staf adjusts stock +1, -1, and custom mode=add|subtract
        $this->actingAs($staf)->post("/panel/inventori/{$lavender->id}/stok", ['delta' => 1])->assertRedirect();
        $this->assertEquals(2.5, (float) $lavender->fresh()->stock_qty);

        $this->actingAs($staf)->post("/panel/inventori/{$lavender->id}/stok", [
            'mode' => 'subtract',
            'amount' => 1.5,
        ])->assertRedirect();
        $this->assertEquals(1.0, (float) $lavender->fresh()->stock_qty);

        // 2. Staf reports low stock to Admin -> flag set & Admin notified
        $this->actingAs($staf)->post("/panel/inventori/{$lavender->id}/laporkan", [
            'note' => 'Tinggal 1 liter untuk shift sore, mohon restok.',
        ])->assertRedirect();

        $lavender->refresh();
        $this->assertNotNull($lavender->restock_reported_at);
        $this->assertEquals($staf->id, $lavender->restock_reported_by_user_id);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'title' => "Laporan stok {$lavender->name} dari {$staf->name}",
        ]);

        // 3. Courier sends general operational issue report to Admin via modal endpoint
        $this->actingAs($kurir)->post('/panel/laporkan-admin', [
            'topic' => 'Kendala armada / rute kurir',
            'message' => 'Ban belakang motor box bocor dekat Jl. Karangmulya, butuh bantuan cadangan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'title' => "Laporan COURIER (Kendala armada / rute kurir) dari {$kurir->name}",
        ]);

        // 4. Admin sees Restock Requests, edits item 1-by-1, adjusts above min -> auto-clears report & notifies Staf
        $this->actingAs($admin)->get('/panel/pengeluaran-stok')
            ->assertOk()
            ->assertSee('Permintaan Restok dari Staf')
            ->assertSee('Tinggal 1 liter untuk shift sore, mohon restok.');

        $this->actingAs($admin)->put("/panel/inventori/{$lavender->id}", [
            'name' => 'Pelembut Lavender Premium',
            'unit' => 'liter',
            'stock_qty' => 8.0,
            'min_stock_qty' => 3.0,
            'unit_cost' => 23000,
        ])->assertRedirect();

        $lavender->refresh();
        $this->assertEquals('Pelembut Lavender Premium', $lavender->name);
        $this->assertEquals(8.0, (float) $lavender->stock_qty);
        $this->assertNull($lavender->restock_reported_at);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $staf->id,
            'title' => 'Stok Pelembut Lavender Premium telah diisi ulang',
        ]);

        // 5. Admin creates & edits an expense 1-by-1, then deletes it cleanly
        $this->actingAs($admin)->post('/panel/pengeluaran', [
            'expense_date' => now()->toDateString(),
            'category' => 'perawatan_mesin',
            'description' => 'Ganti seal pengering',
            'amount' => 50000,
        ])->assertRedirect();

        $exp = OutletExpense::where('description', 'Ganti seal pengering')->firstOrFail();
        $this->actingAs($admin)->put("/panel/pengeluaran/{$exp->id}", [
            'expense_date' => now()->toDateString(),
            'category' => 'perawatan_mesin',
            'description' => 'Ganti seal & belt pengering',
            'amount' => 85000,
        ])->assertRedirect();

        $this->assertEquals(85000, $exp->fresh()->amount);
        $this->actingAs($admin)->delete("/panel/pengeluaran/{$exp->id}")->assertRedirect();
        $this->assertDatabaseMissing('outlet_expenses', ['id' => $exp->id]);
    }

    public function test_shopee_style_chat_center_attachments_moderation_and_idor_guards(): void
    {
        Storage::fake('local');

        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $sari = User::where('email', 'sari@laundryku.test')->firstOrFail();
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $admin = User::where('email', 'admin@laundryku.test')->firstOrFail();
        $plumbon = Outlet::where('code', 'PLB')->firstOrFail();
        $kesambi = Outlet::where('code', 'KSB')->firstOrFail();
        $kesambiAdmin = User::where('email', 'admin.kesambi@laundryku.test')->firstOrFail();

        // 1. Member starts a new conversation on Member Chat
        $startRes = $this->actingAs($budi)->postJson('/member/api/chat/conversations', [
            'outlet_id' => $plumbon->id,
            'category' => 'umum',
            'subject' => 'Tanya jasa lipat kilat',
            'body' => 'Apakah layanan lipat kilat bisa diambil hari ini?',
        ])->assertOk();

        $convId = (int) $startRes->json('conversation.id');
        $conv = ChatConversation::findOrFail($convId);
        $this->assertEquals(1, $conv->unread_for_panel);

        // 2. Member uploads an image attachment inside the chat room -> stored safely & served via /file-aman/chat_attachments
        $imgFile = UploadedFile::fake()->image('noda.png', 160, 160);
        $msgRes = $this->actingAs($budi)->post("/member/api/chat/conversations/{$conv->id}/messages", [
            'body' => 'Ini foto noda di kemeja saya kak',
            'attachment' => $imgFile,
        ], ['Accept' => 'application/json'])->assertOk();

        $msgId = (int) $msgRes->json('message.id');
        $chatMsg = ChatMessage::findOrFail($msgId);
        $this->assertStringStartsWith('chat_attachments/', (string) $chatMsg->attachment_path);

        $attachUrl = $chatMsg->attachmentUrl();
        $this->actingAs($budi)->get($attachUrl)->assertOk();
        $this->actingAs($staf)->get($attachUrl)->assertOk();
        $this->actingAs($sari)->get($attachUrl)->assertForbidden();
        $this->actingAs($kesambiAdmin)->get($attachUrl)->assertForbidden();

        // 3. IDOR checks across members and outlets
        $this->actingAs($sari)->getJson("/member/api/chat/conversations/{$conv->id}")->assertForbidden();
        $this->actingAs($kesambiAdmin)->getJson("/panel/api/chat/conversations/{$conv->id}")->assertForbidden();

        // 4. Staf views unread inbox, reads room (clears unread_for_panel), replies & resolves conversation
        $this->actingAs($staf)->getJson('/panel/api/chat/conversations?filter=unread')
            ->assertOk()
            ->assertJsonFragment(['id' => $conv->id]);

        $this->actingAs($staf)->getJson("/panel/api/chat/conversations/{$conv->id}")
            ->assertOk();
        $this->assertEquals(0, $conv->fresh()->unread_for_panel);

        $replyRes = $this->actingAs($staf)->postJson("/panel/api/chat/conversations/{$conv->id}/messages", [
            'body' => 'Bisa Kak Budi, silakan antar sebelum jam 14.00 ya.',
        ])->assertOk();
        $stafMsgId = (int) $replyRes->json('message.id');
        $this->assertEquals(1, $conv->fresh()->unread_for_member);

        $this->actingAs($staf)->postJson("/panel/api/chat/conversations/{$conv->id}/status", [
            'status' => 'resolved',
        ])->assertOk();
        $this->assertEquals('resolved', $conv->fresh()->status);

        // 5. Staff cannot delete Admin/Member conversation, but Admin can delete individual message & entire conversation 1-by-1
        $this->actingAs($staf)->deleteJson("/panel/api/chat/conversations/{$conv->id}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/panel/api/chat/messages/{$stafMsgId}")->assertOk();
        $this->assertDatabaseMissing('chat_messages', ['id' => $stafMsgId]);

        $this->actingAs($admin)->deleteJson("/panel/api/chat/conversations/{$conv->id}")->assertOk();
        $this->assertDatabaseMissing('chat_conversations', ['id' => $conv->id]);

        // 6. Bridged navigation: Complaint -> Chat & Compact Complaint Inbox Search/Filter
        $complaint = Complaint::where('outlet_id', $plumbon->id)->firstOrFail();
        $this->actingAs($admin)->get("/panel/komplain?status=investigating&q={$complaint->complaint_code}")
            ->assertOk()
            ->assertSee('Lanjut di Chat Pelanggan')
            ->assertSee($complaint->complaint_code);

        $this->actingAs($admin)->get("/panel/komplain/{$complaint->id}/chat")
            ->assertRedirect();

        $order = Order::where('user_id', $budi->id)->where('outlet_id', $kesambi->id)->firstOrFail();
        $this->actingAs($budi)->get("/member/pesanan/{$order->id}/chat")->assertRedirect();
    }
}
