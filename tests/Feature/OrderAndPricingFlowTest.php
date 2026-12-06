<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Outlet;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndPricingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_member_full_order_weighing_payment_completion_and_rewards_flow(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $staf = User::where('email', 'staf@laundryku.test')->firstOrFail();
        $outlet = Outlet::where('code', 'PLB')->firstOrFail();
        $service = Service::where('outlet_id', $outlet->id)->where('code', 'KIL-EXP')->firstOrFail();
        $pickupSlot = TimeSlot::where('outlet_id', $outlet->id)->where('slot_type', 'pickup')->firstOrFail();

        $initialPoints = $budi->points; // 120

        // 1. Member submits 4-step wizard order redeeming 20 points + voucher HEMAT10
        $res = $this->actingAs($budi)->post('/member/pesan', [
            'outlet_id' => $outlet->id,
            'service_id' => $service->id,
            'estimated_qty' => 4,
            'pickup_method' => 'pickup_courier',
            'return_method' => 'self_pickup',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'pickup_slot_id' => $pickupSlot->id,
            'voucher_code' => 'HEMAT10',
            'points_to_redeem' => 20,
            'payment_method' => 'qris',
        ]);

        $order = Order::latest('id')->firstOrFail();
        $res->assertRedirect(route('member.orders.pay', $order));

        // Server-side verification: 4kg * 10000 = 40000; Gold 5% = 2000; HEMAT10 10% = 4000; pickup 3000; points 20*100 = 2000; plus active day auto-promo if applicable
        $this->assertEquals(40000, $order->subtotal_services);
        $this->assertEquals(2000, $order->member_discount_amount);
        $this->assertEquals(4000, $order->voucher_discount_amount);
        $this->assertEquals(2000, $order->points_discount_amount);
        $expectedTotal = 40000 + $order->pickup_fee - 2000 - $order->auto_promo_amount - 4000 - 2000;
        $this->assertEquals($expectedTotal, $order->total_amount);
        $this->assertEquals($initialPoints - 20, $budi->fresh()->points);

        // 2. Staff weighs order at 6 kg (>20% heavier than 4 kg -> triggers weight_diff_alert)
        $this->actingAs($staf)->post("/panel/kanban/{$order->id}/timbang", [
            'final_qty' => 6,
        ])->assertRedirect();

        $order->refresh();
        $this->assertTrue($order->weight_diff_alert);
        $this->assertEquals(60000, $order->subtotal_services);

        // 3. Staff settles cash & completes handover -> Budi earns points
        $this->actingAs($staf)->post("/panel/serah-terima/selesai/{$order->id}")->assertRedirect();
        $order->refresh();

        $this->assertEquals('selesai', $order->status);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertGreaterThan(0, $order->points_earned);

        // 4. Budi downloads PDF receipt & submits review
        $pdfRes = $this->actingAs($budi)->get("/member/pesanan/{$order->id}/struk-pdf");
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');

        $this->actingAs($budi)->post("/member/pesanan/{$order->id}/ulasan", [
            'rating' => 5,
            'tags' => ['Wangi & Bersih'],
            'comment' => 'Sangat bersih dan cepat selesai.',
        ])->assertRedirect(route('member.orders.show', $order));

        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'rating' => 5]);
    }

    public function test_member_cancellation_refunds_points_voucher_and_slot(): void
    {
        $budi = User::where('email', 'budi@laundryku.test')->firstOrFail();
        $outlet = Outlet::where('code', 'PLB')->firstOrFail();
        $service = Service::where('outlet_id', $outlet->id)->where('code', 'KIL-REG')->firstOrFail();
        $slot = TimeSlot::where('outlet_id', $outlet->id)->where('slot_type', 'pickup')->firstOrFail();

        $startBooked = $slot->booked_count;
        $startPoints = $budi->points;

        $this->actingAs($budi)->post('/member/pesan', [
            'outlet_id' => $outlet->id,
            'service_id' => $service->id,
            'estimated_qty' => 5,
            'pickup_method' => 'pickup_courier',
            'return_method' => 'self_pickup',
            'pickup_address' => 'Jl. Melati No. 12',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'pickup_slot_id' => $slot->id,
            'voucher_code' => 'HEMAT10',
            'points_to_redeem' => 30,
            'payment_method' => 'cod',
        ]);

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals($startBooked + 1, $slot->fresh()->booked_count);
        $this->assertEquals($startPoints - 30, $budi->fresh()->points);

        $this->actingAs($budi)->post("/member/pesanan/{$order->id}/batalkan")->assertRedirect();

        $this->assertEquals('dibatalkan', $order->fresh()->status);
        $this->assertEquals($startBooked, $slot->fresh()->booked_count);
        $this->assertEquals($startPoints, $budi->fresh()->points);
    }
}
