<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\AutoPromo;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\CourierTask;
use App\Models\GlobalSetting;
use App\Models\InventoryItem;
use App\Models\MemberLevel;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Outlet;
use App\Models\OutletExpense;
use App\Models\Payment;
use App\Models\PointTransaction;
use App\Models\Review;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Global Settings
        $settings = [
            'business_name' => 'LaundryKu',
            'footer_summary' => 'Cucian dijemput, dicuci higienis terpisah per pelanggan, dan diantar kembali tepat waktu sesuai jadwal.',
            'default_slot_quota' => '5',
            'courier_speed_kmh' => '25',
            'eta_buffer_minutes' => '5',
            'max_discount_percent' => '30',
            'max_points_percent' => '50',
            'new_member_dp_threshold' => '150000',
            'free_shipping_min_spend' => '75000',
            'free_shipping_max_km' => '5',
            'shipping_tier_2km' => '3000',
            'shipping_tier_5km' => '7000',
            'shipping_tier_8km' => '12000',
            'compensation_policy' => 'Ganti rugi maksimal 10 kali biaya cuci item terkait atau sesuai nilai wajar apabila terjadi kehilangan atau kerusakan akibat kelalaian outlet, dilaporkan maksimal 24 jam setelah cucian diterima.',
        ];
        foreach ($settings as $key => $val) {
            GlobalSetting::setValue($key, $val);
        }

        // 2. Outlets
        $plumbon = Outlet::create([
            'code' => 'PLB',
            'name' => 'Outlet Plumbon',
            'address' => 'Jl. Raya Plumbon No. 45, Plumbon, Kabupaten Cirebon, Jawa Barat 45155',
            'latitude' => -6.7058,
            'longitude' => 108.4744,
            'max_radius_km' => 8.0,
            'whatsapp' => '081234560001',
            'open_time' => '07:00',
            'close_time' => '21:00',
            'bank_name' => 'BCA',
            'bank_account_number' => '1345678901',
            'bank_account_holder' => 'LaundryKu Plumbon',
            'is_active' => true,
        ]);

        $kesambi = Outlet::create([
            'code' => 'KSB',
            'name' => 'Outlet Kesambi',
            'address' => 'Jl. Kesambi Raya No. 112, Kesambi, Kota Cirebon, Jawa Barat 45134',
            'latitude' => -6.7320,
            'longitude' => 108.5523,
            'max_radius_km' => 8.0,
            'whatsapp' => '081234560002',
            'open_time' => '07:00',
            'close_time' => '21:00',
            'bank_name' => 'Mandiri',
            'bank_account_number' => '1340098765432',
            'bank_account_holder' => 'LaundryKu Kesambi',
            'is_active' => true,
        ]);

        // 3. Member Levels
        $lvlReguler = MemberLevel::create([
            'name' => 'Reguler',
            'min_cumulative_spend' => 0,
            'discount_percent' => 0,
            'point_multiplier' => 1.00,
            'perks_summary' => 'Kumpulkan 1 poin setiap kelipatan Rp1.000 belanja cucian.',
            'sort_order' => 1,
        ]);
        $lvlSilver = MemberLevel::create([
            'name' => 'Silver',
            'min_cumulative_spend' => 500000,
            'discount_percent' => 3,
            'point_multiplier' => 1.25,
            'perks_summary' => 'Diskon otomatis 3% dan perolehan poin 1.25x lebih cepat.',
            'sort_order' => 2,
        ]);
        $lvlGold = MemberLevel::create([
            'name' => 'Gold',
            'min_cumulative_spend' => 1500000,
            'discount_percent' => 5,
            'point_multiplier' => 1.50,
            'perks_summary' => 'Diskon otomatis 5%, prioritas antrean express, dan poin 1.5x.',
            'sort_order' => 3,
        ]);
        $lvlPlatinum = MemberLevel::create([
            'name' => 'Platinum',
            'min_cumulative_spend' => 4000000,
            'discount_percent' => 8,
            'point_multiplier' => 2.00,
            'perks_summary' => 'Diskon otomatis 8%, bonus poin 2x, dan prioritas slot jemput.',
            'sort_order' => 4,
        ]);

        // 4. Users across all 5 roles
        $superadmin = User::create([
            'name' => 'Raka Pratama',
            'email' => 'superadmin@laundryku.test',
            'phone' => '081234560010',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => Hash::make('SuperAdmin#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $adminPlumbon = User::create([
            'name' => 'Siti Aminah',
            'email' => 'admin@laundryku.test',
            'phone' => '081234560011',
            'role' => User::ROLE_ADMIN,
            'outlet_id' => $plumbon->id,
            'password' => Hash::make('AdminOutlet#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $stafPlumbon = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'staf@laundryku.test',
            'phone' => '081234560012',
            'home_address' => 'Jl. Raya Plumbon No. 19, Cirebon',
            'role' => User::ROLE_STAFF,
            'outlet_id' => $plumbon->id,
            'shift_label' => 'Shift Pagi (07.00 - 15.00)',
            'password' => Hash::make('StafOutlet#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $kurirPlumbon = User::create([
            'name' => 'Agus Setiawan',
            'email' => 'kurir@laundryku.test',
            'phone' => '081234560013',
            'home_address' => 'Jl. Karangmulya No. 8, Plumbon, Cirebon',
            'role' => User::ROLE_COURIER,
            'outlet_id' => $plumbon->id,
            'vehicle_type' => 'Motor Box',
            'vehicle_plate' => 'E 4821 KA',
            'courier_available' => true,
            'shift_label' => 'Shift Pagi (07.00 - 15.00)',
            'password' => Hash::make('KurirOutlet#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $kurir2Plumbon = User::create([
            'name' => 'Fajar Nugroho',
            'email' => 'kurir2@laundryku.test',
            'phone' => '081234560014',
            'home_address' => 'Jl. Pangeran Antasari No. 22, Plumbon, Cirebon',
            'role' => User::ROLE_COURIER,
            'outlet_id' => $plumbon->id,
            'vehicle_type' => 'Motor Box',
            'vehicle_plate' => 'E 5120 KC',
            'courier_available' => true,
            'shift_label' => 'Shift Siang (13.00 - 21.00)',
            'password' => Hash::make('KurirOutlet#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Hendra Wijaya',
            'email' => 'admin.kesambi@laundryku.test',
            'phone' => '081234560021',
            'role' => User::ROLE_ADMIN,
            'outlet_id' => $kesambi->id,
            'password' => Hash::make('AdminKesambi#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Rina Kartika',
            'email' => 'kurir.kesambi@laundryku.test',
            'phone' => '081234560023',
            'role' => User::ROLE_COURIER,
            'outlet_id' => $kesambi->id,
            'vehicle_type' => 'Motor Box',
            'vehicle_plate' => 'E 3190 KB',
            'courier_available' => true,
            'shift_label' => 'Shift Siang (13.00 - 21.00)',
            'password' => Hash::make('KurirKesambi#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $budi = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@laundryku.test',
            'phone' => '081234567890',
            'home_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'role' => User::ROLE_MEMBER,
            'preferred_outlet_id' => $plumbon->id,
            'member_level_id' => $lvlGold->id,
            'default_laundry_note' => 'Pisahkan kemeja putih, pewangi lavender lembut',
            'points' => 120,
            'cumulative_spend' => 1650000,
            'referral_code' => 'BUDI2026',
            'referral_bonus_awarded' => true,
            'password' => Hash::make('MemberBudi#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $sari = User::create([
            'name' => 'Sari Wulandari',
            'email' => 'sari@laundryku.test',
            'phone' => '081298765432',
            'role' => User::ROLE_MEMBER,
            'member_level_id' => $lvlSilver->id,
            'points' => 45,
            'cumulative_spend' => 620000,
            'referral_code' => 'SARI2026',
            'referred_by_user_id' => $budi->id,
            'referral_bonus_awarded' => true,
            'password' => Hash::make('MemberSari#2026!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        // 5. Budi's Addresses
        UserAddress::create([
            'user_id' => $budi->id,
            'label' => 'Rumah',
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'full_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'courier_note' => 'Pagar hijau depan warung',
            'latitude' => -6.7165,
            'longitude' => 108.4852,
            'is_primary' => true,
        ]);

        UserAddress::create([
            'user_id' => $budi->id,
            'label' => 'Kantor',
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'full_address' => 'Jl. Ki Ageng Tepak No. 8, Kedungdawa, Cirebon',
            'courier_note' => 'Titip pos satpam',
            'latitude' => -6.7192,
            'longitude' => 108.5110,
            'is_primary' => false,
        ]);

        UserAddress::create([
            'user_id' => $sari->id,
            'label' => 'Rumah',
            'recipient_name' => 'Sari Wulandari',
            'recipient_phone' => '081298765432',
            'full_address' => 'Jl. Anggrek Blok C No. 4, Weru Lor, Cirebon',
            'courier_note' => 'Rumah cat krem sebelah apotek',
            'latitude' => -6.7095,
            'longitude' => 108.4981,
            'is_primary' => true,
        ]);

        // 6. Services & Add-ons per outlet
        $serviceTemplates = [
            ['code' => 'KIL-REG', 'name' => 'Cuci setrika kiloan reguler', 'description' => 'Cuci bersih, pengeringan mesin, setrika uap, dan lipat rapi.', 'unit' => 'kg', 'price' => 7000, 'min_qty' => 3, 'estimated_hours' => 48, 'is_recommended' => true],
            ['code' => 'KIL-EXP', 'name' => 'Cuci setrika kiloan express', 'description' => 'Selesai dalam 24 jam, cocok untuk pakaian kerja harian.', 'unit' => 'kg', 'price' => 10000, 'min_qty' => 3, 'estimated_hours' => 24, 'is_recommended' => true],
            ['code' => 'KIL-KLT', 'name' => 'Cuci setrika kilat 6 jam', 'description' => 'Selesai 6 jam sejak cucian diterima di outlet.', 'unit' => 'kg', 'price' => 14000, 'min_qty' => 3, 'estimated_hours' => 6, 'is_recommended' => false],
            ['code' => 'KIL-CUC', 'name' => 'Cuci lipat saja', 'description' => 'Cuci dan keringkan lalu dilipat rapi tanpa setrika.', 'unit' => 'kg', 'price' => 5000, 'min_qty' => 3, 'estimated_hours' => 36, 'is_recommended' => false],
            ['code' => 'KIL-SET', 'name' => 'Setrika uap saja', 'description' => 'Khusus pakaian bersih yang butuh setrika uap dan lipat.', 'unit' => 'kg', 'price' => 4000, 'min_qty' => 3, 'estimated_hours' => 24, 'is_recommended' => false],
            ['code' => 'SAT-BDC', 'name' => 'Bedcover / selimut besar', 'description' => 'Pencucian khusus kapasitas besar dengan anti-tungau.', 'unit' => 'pcs', 'price' => 25000, 'min_qty' => 1, 'estimated_hours' => 72, 'is_recommended' => true],
            ['code' => 'SAT-SEP', 'name' => 'Cuci sepatu deep clean', 'description' => 'Perawatan khusus kanvas, mesh, dan sol sepatu.', 'unit' => 'pasang', 'price' => 35000, 'min_qty' => 1, 'estimated_hours' => 72, 'is_recommended' => true],
            ['code' => 'SAT-JAS', 'name' => 'Dry clean jas / blazer', 'description' => 'Perawatan khusus bahan sensitif & jas resmi.', 'unit' => 'pcs', 'price' => 30000, 'min_qty' => 1, 'estimated_hours' => 72, 'is_recommended' => false],
            ['code' => 'SAT-BON', 'name' => 'Cuci boneka', 'description' => 'Sanitasi lembut & pengeringan menyeluruh tanpa merusak bentuk.', 'unit' => 'pcs', 'price' => 15000, 'min_qty' => 1, 'estimated_hours' => 72, 'is_recommended' => false],
        ];

        $addonTemplates = [
            ['name' => 'Pewangi lavender', 'price' => 1000, 'charge_type' => 'per_kg'],
            ['name' => 'Pisah warna gelap & terang', 'price' => 500, 'charge_type' => 'per_kg'],
            ['name' => 'Pelembut khusus bayi', 'price' => 1000, 'charge_type' => 'per_kg'],
        ];

        $plumbonServices = [];
        $plumbonAddons = [];
        foreach ([$plumbon, $kesambi] as $outlet) {
            foreach ($serviceTemplates as $tpl) {
                $svc = Service::create(array_merge($tpl, [
                    'outlet_id' => $outlet->id,
                    'is_pickup_available' => true,
                    'is_active' => true,
                ]));
                if ($outlet->id === $plumbon->id) {
                    $plumbonServices[$tpl['code']] = $svc;
                }
            }
            foreach ($addonTemplates as $at) {
                $ad = Addon::create(array_merge($at, ['outlet_id' => $outlet->id, 'is_active' => true]));
                if ($outlet->id === $plumbon->id) {
                    $plumbonAddons[] = $ad;
                }
            }
        }

        // 7. Vouchers & Auto Promos
        Voucher::create([
            'code' => 'PERTAMA15',
            'name' => 'Potongan Pesanan Pertama',
            'description' => 'Diskon 15% hingga Rp20.000 khusus pesanan pertama member baru.',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'max_discount' => 20000,
            'min_spend' => 20000,
            'quota_total' => 500,
            'quota_used' => 12,
            'per_member_limit' => 1,
            'first_order_only' => true,
            'can_stack_member_discount' => true,
            'valid_from' => now()->subDays(10)->toDateString(),
            'valid_until' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);

        $voucherHemat = Voucher::create([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10% Akhir Pekan',
            'description' => 'Potongan 10% maksimal Rp15.000 dengan minimal belanja Rp30.000.',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 15000,
            'min_spend' => 30000,
            'quota_total' => 200,
            'quota_used' => 19,
            'per_member_limit' => 2,
            'first_order_only' => false,
            'can_stack_member_discount' => true,
            'valid_from' => now()->subDays(10)->toDateString(),
            'valid_until' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'GRATISONGKIR',
            'name' => 'Gratis Ongkir Jemput & Antar',
            'description' => 'Potongan biaya jemput/antar hingga Rp12.000 untuk transaksi minimal Rp25.000.',
            'discount_type' => 'free_shipping',
            'discount_value' => 12000,
            'max_discount' => 12000,
            'min_spend' => 25000,
            'quota_total' => 200,
            'quota_used' => 8,
            'per_member_limit' => 2,
            'first_order_only' => false,
            'can_stack_member_discount' => true,
            'valid_from' => now()->subDays(5)->toDateString(),
            'valid_until' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        AutoPromo::create([
            'name' => 'Selasa Hemat 10%',
            'discount_percent' => 10,
            'max_discount' => 15000,
            'min_spend' => 35000,
            'active_days' => [2],
            'is_active' => true,
        ]);

        AutoPromo::create([
            'name' => 'Sabtu Segar 8%',
            'discount_percent' => 8,
            'max_discount' => 12000,
            'min_spend' => 30000,
            'active_days' => [6],
            'is_active' => true,
        ]);

        // 8. Time Slots (7 days ahead)
        $ranges = ['08.00 - 10.00', '10.00 - 12.00', '13.00 - 15.00', '15.00 - 17.00', '17.00 - 19.00'];
        $todaySlots = [];
        foreach ([$plumbon, $kesambi] as $outlet) {
            for ($d = 0; $d < 7; $d++) {
                $date = now()->addDays($d)->toDateString();
                foreach (['pickup', 'delivery'] as $type) {
                    foreach ($ranges as $r) {
                        $slot = TimeSlot::create([
                            'outlet_id' => $outlet->id,
                            'slot_type' => $type,
                            'slot_date' => $date,
                            'time_range' => $r,
                            'quota' => 5,
                            'booked_count' => $d === 0 && $r === '08.00 - 10.00' && $outlet->id === $plumbon->id ? 1 : 0,
                            'is_open' => true,
                        ]);
                        if ($outlet->id === $plumbon->id && $d === 0) {
                            $todaySlots[$type][$r] = $slot;
                        }
                    }
                }
            }
        }

        // 9. Realistic Orders (including the hero featured order LDR-261205-0042)
        $now = Carbon::now();
        $heroOrder = Order::create([
            'ticket_code' => 'LDR-261205-0042',
            'outlet_id' => $plumbon->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'pickup_note' => 'Pagar hijau depan warung',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'distance_km' => 1.8,
            'pickup_slot_id' => $todaySlots['pickup']['08.00 - 10.00']->id ?? null,
            'delivery_slot_id' => $todaySlots['delivery']['17.00 - 19.00']->id ?? null,
            'status' => 'disetrika',
            'payment_status' => 'paid',
            'payment_method' => 'bank_transfer',
            'subtotal_services' => 45000,
            'subtotal_addons' => 4500,
            'pickup_fee' => 0,
            'delivery_fee' => 0,
            'member_discount_amount' => 2475,
            'total_amount' => 47025,
            'paid_amount' => 47025,
            'estimated_finish_at' => $now->copy()->addHours(10),
            'created_at' => $now->copy()->subHours(14),
            'updated_at' => $now->copy()->subMinutes(45),
        ]);

        OrderItem::create([
            'order_id' => $heroOrder->id,
            'service_id' => $plumbonServices['KIL-EXP']->id,
            'service_code' => 'KIL-EXP',
            'service_name' => 'Cuci setrika kiloan express',
            'unit' => 'kg',
            'unit_price' => 10000,
            'estimated_qty' => 4.0,
            'final_qty' => 4.5,
            'line_total' => 45000,
        ]);

        OrderAddon::create([
            'order_id' => $heroOrder->id,
            'addon_id' => $plumbonAddons[0]->id,
            'addon_name' => 'Pewangi lavender',
            'charge_type' => 'per_kg',
            'unit_price' => 1000,
            'line_total' => 4500,
        ]);

        $histories = [
            ['status' => 'menunggu_jemput', 'title' => 'Pesanan dibuat', 'note' => 'Menunggu kurir menjemput cucian', 'name' => 'Budi Santoso', 'uid' => $budi->id, 'minus' => 840],
            ['status' => 'dijemput_kurir', 'title' => 'Dijemput kurir', 'note' => 'Kurir Agus dalam perjalanan menuju lokasi jemput', 'name' => 'Agus Setiawan', 'uid' => $kurirPlumbon->id, 'minus' => 780],
            ['status' => 'baru_masuk', 'title' => 'Tiba di outlet', 'note' => 'Cucian diterima di Outlet Plumbon', 'name' => 'Dewi Lestari', 'uid' => $stafPlumbon->id, 'minus' => 690],
            ['status' => 'ditimbang', 'title' => 'Ditimbang final (4,5 kg)', 'note' => 'Berat aktual 4,5 kg tercatat oleh staf outlet', 'name' => 'Dewi Lestari', 'uid' => $stafPlumbon->id, 'minus' => 640],
            ['status' => 'dicuci', 'title' => 'Sedang dicuci', 'note' => 'Pencucian terpisah dengan pewangi lavender', 'name' => 'Dewi Lestari', 'uid' => $stafPlumbon->id, 'minus' => 480],
            ['status' => 'dikeringkan', 'title' => 'Sedang dikeringkan', 'note' => 'Masuk mesin pengering suhu sedang', 'name' => 'Dewi Lestari', 'uid' => $stafPlumbon->id, 'minus' => 260],
            ['status' => 'disetrika', 'title' => 'Sedang disetrika', 'note' => 'Sedang disetrika uap dan siap dikemas', 'name' => 'Dewi Lestari', 'uid' => $stafPlumbon->id, 'minus' => 45],
        ];
        foreach ($histories as $h) {
            OrderStatusHistory::create([
                'order_id' => $heroOrder->id,
                'status' => $h['status'],
                'title' => $h['title'],
                'note' => $h['note'],
                'changed_by_user_id' => $h['uid'],
                'changed_by_name' => $h['name'],
                'created_at' => $now->copy()->subMinutes($h['minus']),
                'updated_at' => $now->copy()->subMinutes($h['minus']),
            ]);
        }

        CourierTask::create([
            'order_id' => $heroOrder->id,
            'outlet_id' => $plumbon->id,
            'courier_id' => $kurirPlumbon->id,
            'task_type' => 'pickup',
            'scheduled_date' => now()->toDateString(),
            'time_range' => '08.00 - 10.00',
            'status' => 'completed',
            'receiver_name' => 'Budi Santoso',
            'note' => '2 kantong pakaian harian sudah dijemput rapi',
            'started_at' => $now->copy()->subHours(13),
            'completed_at' => $now->copy()->subHours(12),
        ]);

        Payment::create([
            'order_id' => $heroOrder->id,
            'outlet_id' => $plumbon->id,
            'method' => 'bank_transfer',
            'amount' => 47025,
            'status' => 'verified',
            'reference_code' => 'TRF-BCA-26120501',
            'verified_by_user_id' => $stafPlumbon->id,
            'verified_at' => $now->copy()->subHours(9),
            'created_at' => $now->copy()->subHours(10),
        ]);

        // Order 2: Completed Order by Budi (for review & history)
        $doneOrder1 = Order::create([
            'ticket_code' => 'LDR-261128-0019',
            'outlet_id' => $plumbon->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'distance_km' => 1.8,
            'status' => 'selesai',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'subtotal_services' => 56000,
            'subtotal_addons' => 0,
            'member_discount_amount' => 2800,
            'total_amount' => 53200,
            'paid_amount' => 53200,
            'points_earned' => 79,
            'estimated_finish_at' => $now->copy()->subDays(5),
            'completed_at' => $now->copy()->subDays(5),
            'created_at' => $now->copy()->subDays(7),
            'updated_at' => $now->copy()->subDays(5),
        ]);

        OrderItem::create([
            'order_id' => $doneOrder1->id,
            'service_id' => $plumbonServices['KIL-REG']->id,
            'service_code' => 'KIL-REG',
            'service_name' => 'Cuci setrika kiloan reguler',
            'unit' => 'kg',
            'unit_price' => 7000,
            'estimated_qty' => 8.0,
            'final_qty' => 8.0,
            'line_total' => 56000,
        ]);

        Payment::create([
            'order_id' => $doneOrder1->id,
            'outlet_id' => $plumbon->id,
            'method' => 'qris',
            'amount' => 53200,
            'status' => 'verified',
            'reference_code' => 'QRIS-26112819',
            'verified_by_user_id' => $stafPlumbon->id,
            'verified_at' => $now->copy()->subDays(6),
            'created_at' => $now->copy()->subDays(6),
        ]);

        Review::create([
            'order_id' => $doneOrder1->id,
            'user_id' => $budi->id,
            'outlet_id' => $plumbon->id,
            'rating' => 5,
            'tags' => ['Wangi & Bersih', 'Tepat Waktu', 'Kurir Ramah', 'Lipatan Rapi'],
            'comment' => 'Pakaian kerja selalu kembali rapi, wanginya lembut tidak menyengat, dan kurir Agus sangat tepat waktu.',
            'admin_reply' => 'Terima kasih Pak Budi atas kepercayaannya. Sampai jumpa di penjemputan berikutnya!',
            'replied_at' => $now->copy()->subDays(4),
            'is_published' => true,
        ]);

        // Order 3: Active Courier Delivery Task (Siap Antar) for Sari
        $deliverOrder = Order::create([
            'ticket_code' => 'LDR-261205-0041',
            'outlet_id' => $plumbon->id,
            'user_id' => $sari->id,
            'customer_name' => 'Sari Wulandari',
            'customer_phone' => '081298765432',
            'customer_email' => 'sari@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Anggrek Blok C No. 4, Weru Lor, Cirebon',
            'pickup_note' => 'Rumah cat krem sebelah apotek',
            'pickup_lat' => -6.7095,
            'pickup_lng' => 108.4981,
            'distance_km' => 2.7,
            'status' => 'siap_ambil',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'subtotal_services' => 50000,
            'delivery_fee' => 7000,
            'member_discount_amount' => 1500,
            'total_amount' => 55500,
            'paid_amount' => 0,
            'estimated_finish_at' => $now->copy()->addHours(2),
            'created_at' => $now->copy()->subDays(2),
            'updated_at' => $now->copy()->subHours(1),
        ]);

        OrderItem::create([
            'order_id' => $deliverOrder->id,
            'service_id' => $plumbonServices['SAT-BDC']->id,
            'service_code' => 'SAT-BDC',
            'service_name' => 'Bedcover / selimut besar',
            'unit' => 'pcs',
            'unit_price' => 25000,
            'estimated_qty' => 2,
            'final_qty' => 2,
            'line_total' => 50000,
        ]);

        CourierTask::create([
            'order_id' => $deliverOrder->id,
            'outlet_id' => $plumbon->id,
            'courier_id' => $kurirPlumbon->id,
            'task_type' => 'delivery',
            'scheduled_date' => now()->toDateString(),
            'time_range' => '13.00 - 15.00',
            'status' => 'assigned',
            'note' => 'Tagih COD Rp55.500 saat serah terima',
        ]);

        // Order 4: Walk-in order in Baru Masuk (for Kanban & Weighing test)
        $walkinOrder = Order::create([
            'ticket_code' => 'LDR-261205-0043',
            'outlet_id' => $plumbon->id,
            'user_id' => null,
            'customer_name' => 'Hendra Gunawan',
            'customer_phone' => '081322445566',
            'order_source' => 'walk_in',
            'pickup_method' => 'self_dropoff',
            'return_method' => 'self_pickup',
            'status' => 'baru_masuk',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal_services' => 35000,
            'total_amount' => 35000,
            'paid_amount' => 35000,
            'estimated_finish_at' => $now->copy()->addHours(46),
            'created_at' => $now->copy()->subHours(2),
        ]);

        OrderItem::create([
            'order_id' => $walkinOrder->id,
            'service_id' => $plumbonServices['KIL-REG']->id,
            'service_code' => 'KIL-REG',
            'service_name' => 'Cuci setrika kiloan reguler',
            'unit' => 'kg',
            'unit_price' => 7000,
            'estimated_qty' => 5.0,
            'final_qty' => 5.0,
            'line_total' => 35000,
        ]);

        Payment::create([
            'order_id' => $walkinOrder->id,
            'outlet_id' => $plumbon->id,
            'method' => 'cash',
            'amount' => 35000,
            'status' => 'verified',
            'reference_code' => 'CASH-26120543',
            'verified_by_user_id' => $stafPlumbon->id,
            'verified_at' => $now->copy()->subHours(2),
            'created_at' => $now->copy()->subHours(2),
        ]);

        // Order 5: Order in Dicuci
        $washingOrder = Order::create([
            'ticket_code' => 'LDR-261205-0044',
            'outlet_id' => $plumbon->id,
            'user_id' => $sari->id,
            'customer_name' => 'Sari Wulandari',
            'customer_phone' => '081298765432',
            'customer_email' => 'sari@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'self_dropoff',
            'return_method' => 'self_pickup',
            'status' => 'dicuci',
            'payment_status' => 'paid',
            'payment_method' => 'ewallet',
            'subtotal_services' => 70000,
            'member_discount_amount' => 2100,
            'total_amount' => 67900,
            'paid_amount' => 67900,
            'estimated_finish_at' => $now->copy()->addHours(20),
            'created_at' => $now->copy()->subHours(5),
        ]);

        OrderItem::create([
            'order_id' => $washingOrder->id,
            'service_id' => $plumbonServices['SAT-SEP']->id,
            'service_code' => 'SAT-SEP',
            'service_name' => 'Cuci sepatu deep clean',
            'unit' => 'pasang',
            'unit_price' => 35000,
            'estimated_qty' => 2,
            'final_qty' => 2,
            'line_total' => 70000,
        ]);

        Payment::create([
            'order_id' => $washingOrder->id,
            'outlet_id' => $plumbon->id,
            'method' => 'ewallet',
            'amount' => 67900,
            'status' => 'verified',
            'reference_code' => 'EW-26120544',
            'verified_by_user_id' => $stafPlumbon->id,
            'verified_at' => $now->copy()->subHours(4),
            'created_at' => $now->copy()->subHours(4),
        ]);

        // Order 6: Completed historical order at Kesambi (for cross-outlet superadmin report)
        $kesambiSvc = Service::where('outlet_id', $kesambi->id)->where('code', 'KIL-EXP')->first();
        $kesambiOrder = Order::create([
            'ticket_code' => 'LDR-261201-0011',
            'outlet_id' => $kesambi->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'self_dropoff',
            'return_method' => 'self_pickup',
            'status' => 'selesai',
            'payment_status' => 'paid',
            'payment_method' => 'va_bca',
            'subtotal_services' => 60000,
            'member_discount_amount' => 3000,
            'total_amount' => 57000,
            'paid_amount' => 57000,
            'points_earned' => 85,
            'completed_at' => $now->copy()->subDays(3),
            'created_at' => $now->copy()->subDays(4),
        ]);

        OrderItem::create([
            'order_id' => $kesambiOrder->id,
            'service_id' => $kesambiSvc->id,
            'service_code' => 'KIL-EXP',
            'service_name' => 'Cuci setrika kiloan express',
            'unit' => 'kg',
            'unit_price' => 10000,
            'estimated_qty' => 6,
            'final_qty' => 6,
            'line_total' => 60000,
        ]);

        Payment::create([
            'order_id' => $kesambiOrder->id,
            'outlet_id' => $kesambi->id,
            'method' => 'va_bca',
            'amount' => 57000,
            'status' => 'verified',
            'reference_code' => 'VA-26120111',
            'verified_at' => $now->copy()->subDays(4),
            'created_at' => $now->copy()->subDays(4),
        ]);

        Review::create([
            'order_id' => $kesambiOrder->id,
            'user_id' => $budi->id,
            'outlet_id' => $kesambi->id,
            'rating' => 5,
            'tags' => ['Express Tepat Waktu', 'Wangi & Bersih', 'Packing Rapi'],
            'comment' => 'Paket kiloan express di Outlet Kesambi beres kurang dari sehari. Kemeja langsung siap pakai tanpa perlu disetrika ulang.',
            'admin_reply' => 'Terima kasih Pak Budi! Outlet Kesambi selalu siap mendukung kebutuhan express Anda.',
            'replied_at' => $now->copy()->subDays(2),
            'is_published' => true,
        ]);

        // Order 7: Completed historical order for Sari (to enrich public review slider)
        $doneSariOrder = Order::create([
            'ticket_code' => 'LDR-261124-0008',
            'outlet_id' => $plumbon->id,
            'user_id' => $sari->id,
            'customer_name' => 'Sari Wulandari',
            'customer_phone' => '081298765432',
            'customer_email' => 'sari@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Anggrek Blok C No. 4, Weru Lor, Cirebon',
            'status' => 'selesai',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'subtotal_services' => 35000,
            'member_discount_amount' => 1050,
            'total_amount' => 33950,
            'paid_amount' => 33950,
            'completed_at' => $now->copy()->subDays(10),
            'created_at' => $now->copy()->subDays(12),
        ]);

        OrderItem::create([
            'order_id' => $doneSariOrder->id,
            'service_id' => $plumbonServices['SAT-SEP']->id,
            'service_code' => 'SAT-SEP',
            'service_name' => 'Cuci sepatu deep clean',
            'unit' => 'pasang',
            'unit_price' => 35000,
            'estimated_qty' => 1,
            'final_qty' => 1,
            'line_total' => 35000,
        ]);

        Payment::create([
            'order_id' => $doneSariOrder->id,
            'outlet_id' => $plumbon->id,
            'method' => 'qris',
            'amount' => 33950,
            'status' => 'verified',
            'reference_code' => 'QRIS-26112408',
            'verified_by_user_id' => $stafPlumbon->id,
            'verified_at' => $now->copy()->subDays(11),
            'created_at' => $now->copy()->subDays(11),
        ]);

        Review::create([
            'order_id' => $doneSariOrder->id,
            'user_id' => $sari->id,
            'outlet_id' => $plumbon->id,
            'rating' => 5,
            'tags' => ['Sepatu Seperti Baru', 'Kurir Ramah', 'Tanpa Bau Apek'],
            'comment' => 'Sneakers putih yang tadinya menguning di bagian midsole kembali bersih merata. Pengemasan rapi dengan silica gel.',
            'admin_reply' => 'Senang mendengarnya Bu Sari! Terima kasih sudah mempercayakan perawatan sepatu ke LaundryKu.',
            'replied_at' => $now->copy()->subDays(9),
            'is_published' => true,
        ]);

        // Order 8: Unpaid active order for Budi (for live Midtrans Core API payment checkout showcase)
        $budiUnpaidOrder = Order::create([
            'ticket_code' => 'LDR-261205-0045',
            'outlet_id' => $plumbon->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Ki Bagus Rangin No. 18, Plumbon, Cirebon',
            'pickup_lat' => -6.7052,
            'pickup_lng' => 108.4742,
            'distance_km' => 1.2,
            'status' => 'ditimbang',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'subtotal_services' => 35000,
            'delivery_fee' => 0,
            'total_amount' => 35000,
            'paid_amount' => 0,
            'estimated_finish_at' => $now->copy()->addHours(44),
            'created_at' => $now->copy()->subHours(1),
        ]);

        OrderItem::create([
            'order_id' => $budiUnpaidOrder->id,
            'service_id' => $plumbonServices['KIL-REG']->id,
            'service_code' => 'KIL-REG',
            'service_name' => 'Cuci setrika kiloan reguler',
            'unit' => 'kg',
            'unit_price' => 7000,
            'estimated_qty' => 5.0,
            'final_qty' => 5.0,
            'line_total' => 35000,
        ]);

        // Order 8B & 8C: Realistic unassigned Courier Pool ("Bursa Orderan") tasks in Plumbon
        $poolPickupOrder = Order::create([
            'ticket_code' => 'LDR-261205-0047',
            'outlet_id' => $plumbon->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'pickup_note' => 'Gerbang hijau sebelah mushola',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'distance_km' => 1.8,
            'status' => 'menunggu_jemput',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'subtotal_services' => 30000,
            'pickup_fee' => 3000,
            'delivery_fee' => 3000,
            'total_amount' => 36000,
            'paid_amount' => 0,
            'estimated_finish_at' => $now->copy()->addHours(24),
            'created_at' => $now->copy()->subMinutes(30),
        ]);

        OrderItem::create([
            'order_id' => $poolPickupOrder->id,
            'service_id' => $plumbonServices['KIL-EXP']->id,
            'service_code' => 'KIL-EXP',
            'service_name' => 'Cuci setrika ekspres 24 jam',
            'unit' => 'kg',
            'unit_price' => 10000,
            'estimated_qty' => 3.0,
            'line_total' => 30000,
        ]);

        CourierTask::create([
            'order_id' => $poolPickupOrder->id,
            'outlet_id' => $plumbon->id,
            'courier_id' => null,
            'task_type' => 'pickup',
            'scheduled_date' => now()->toDateString(),
            'time_range' => '15.00 - 17.00',
            'status' => 'pending',
            'note' => 'Orderan jemput tersedia di Bursa Kurir outlet.',
        ]);

        $poolDeliveryOrder = Order::create([
            'ticket_code' => 'LDR-261205-0048',
            'outlet_id' => $plumbon->id,
            'user_id' => $sari->id,
            'customer_name' => 'Sari Wulandari',
            'customer_phone' => '081298765432',
            'customer_email' => 'sari@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'self_dropoff',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Anggrek Blok C No. 4, Weru Lor, Cirebon',
            'pickup_note' => 'Rumah cat krem sebelah apotek',
            'pickup_lat' => -6.7095,
            'pickup_lng' => 108.4981,
            'distance_km' => 2.7,
            'status' => 'siap_ambil',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'subtotal_services' => 28000,
            'delivery_fee' => 7000,
            'total_amount' => 35000,
            'paid_amount' => 0,
            'estimated_finish_at' => $now->copy()->addHours(2),
            'created_at' => $now->copy()->subHours(10),
        ]);

        OrderItem::create([
            'order_id' => $poolDeliveryOrder->id,
            'service_id' => $plumbonServices['KIL-REG']->id,
            'service_code' => 'KIL-REG',
            'service_name' => 'Cuci setrika kiloan reguler',
            'unit' => 'kg',
            'unit_price' => 7000,
            'estimated_qty' => 4.0,
            'final_qty' => 4.0,
            'line_total' => 28000,
        ]);

        CourierTask::create([
            'order_id' => $poolDeliveryOrder->id,
            'outlet_id' => $plumbon->id,
            'courier_id' => null,
            'task_type' => 'delivery',
            'scheduled_date' => now()->toDateString(),
            'time_range' => '16.00 - 18.00',
            'status' => 'pending',
            'note' => 'Tagih sisa pembayaran Rp35.000 saat pengantaran',
        ]);

        // Order 9: Order with >20% weight difference awaiting Budi confirmation
        $weightDiffOrder = Order::create([
            'ticket_code' => 'LDR-261205-0046',
            'outlet_id' => $plumbon->id,
            'user_id' => $budi->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@laundryku.test',
            'order_source' => 'online',
            'pickup_method' => 'pickup_courier',
            'return_method' => 'delivery_courier',
            'pickup_address' => 'Jl. Melati No. 12, Karangmulya, Plumbon, Cirebon',
            'pickup_lat' => -6.7165,
            'pickup_lng' => 108.4852,
            'distance_km' => 1.8,
            'status' => 'ditimbang',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'subtotal_services' => 31500,
            'member_discount_amount' => 1575,
            'total_amount' => 29925,
            'paid_amount' => 0,
            'weight_diff_alert' => true,
            'weight_confirmed_at' => null,
            'weighing_note' => 'Terdapat 2 jaket denim tebal dan 1 sprei katun sehingga berat timbangan digital mencapai 4,50 kg.',
            'estimated_finish_at' => $now->copy()->addHours(42),
            'created_at' => $now->copy()->subHours(2),
        ]);

        OrderItem::create([
            'order_id' => $weightDiffOrder->id,
            'service_id' => $plumbonServices['KIL-REG']->id,
            'service_code' => 'KIL-REG',
            'service_name' => 'Cuci setrika kiloan reguler',
            'unit' => 'kg',
            'unit_price' => 7000,
            'estimated_qty' => 3.0,
            'final_qty' => 4.5,
            'line_total' => 31500,
        ]);

        // Sample complaints + 2-way messages + cross-outlet escalation
        $complaintPlumbon = Complaint::create([
            'complaint_code' => 'KMP-261130-0008',
            'order_id' => $doneOrder1->id,
            'user_id' => $budi->id,
            'outlet_id' => $plumbon->id,
            'category' => 'Noda masih tertinggal / kurang bersih',
            'description' => 'Terdapat noda biru tipis pada bagian kerah 1 kemeja putih.',
            'status' => 'investigating',
            'resolution_type' => 'free_rewash',
            'claim_amount' => 0,
            'escalation_status' => 'none',
            'resolution_note' => 'Disetujui cuci ulang khusus anti-noda gratis. Kurir Agus menjemput sore ini.',
            'resolved_by_user_id' => $adminPlumbon->id,
            'first_responded_at' => $now->copy()->subDays(4)->addMinutes(32),
            'created_at' => $now->copy()->subDays(4),
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaintPlumbon->id,
            'user_id' => $budi->id,
            'sender_role' => 'member',
            'message' => 'Ada noda biru tipis di kerah kemeja putih saya, mohon dibantu penanganan.',
            'created_at' => $now->copy()->subDays(4),
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaintPlumbon->id,
            'user_id' => $adminPlumbon->id,
            'sender_role' => 'admin',
            'message' => 'Mohon maaf atas ketidaknyamanannya Pak Budi. Kami jadwalkan jemput ulang gratis sore ini tanpa biaya tambahan.',
            'created_at' => $now->copy()->subDays(4)->addMinutes(32),
        ]);

        $complaintEscalation = Complaint::create([
            'complaint_code' => 'KMP-261201-0012',
            'order_id' => $kesambiOrder->id,
            'user_id' => $budi->id,
            'outlet_id' => $kesambi->id,
            'category' => 'Pakaian rusak / luntur',
            'description' => 'Dry clean jas formal rusak pada lapisan dalam dan diajukan klaim ganti rugi.',
            'status' => 'investigating',
            'resolution_type' => 'compensation',
            'claim_amount' => 120000,
            'escalation_status' => 'pending',
            'resolution_note' => 'Nominal klaim di atas Rp100.000, diteruskan ke Superadmin untuk persetujuan.',
            'first_responded_at' => $now->copy()->subDays(2)->addHours(1),
            'created_at' => $now->copy()->subDays(2),
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaintEscalation->id,
            'user_id' => $budi->id,
            'sender_role' => 'member',
            'message' => 'Lapisan dalam jas terlepas setelah proses pengeringan, mohon bantuan penyelesaian klaim.',
            'created_at' => $now->copy()->subDays(2),
        ]);

        // 10. Point Transactions & Notifications & Audit Logs
        PointTransaction::create([
            'user_id' => $budi->id,
            'type' => 'admin_adjustment',
            'points_delta' => 120,
            'balance_after' => 120,
            'description' => 'Saldo poin awal member Gold',
            'created_at' => $now->copy()->subDays(10),
        ]);

        PointTransaction::create([
            'user_id' => $sari->id,
            'type' => 'referral_bonus',
            'points_delta' => 50,
            'balance_after' => 50,
            'description' => 'Bonus referral bergabung dengan kode BUDI2026',
            'created_at' => $now->copy()->subDays(9),
        ]);

        AppNotification::create([
            'user_id' => $budi->id,
            'category' => 'pesanan',
            'title' => 'Cucian sedang disetrika',
            'message' => 'Pesanan LDR-261205-0042 sedang disetrika uap di Outlet Plumbon.',
            'link_url' => '/member/pesanan/' . $heroOrder->id,
        ]);

        AppNotification::create([
            'user_id' => $budi->id,
            'category' => 'pesanan',
            'title' => 'Pembayaran terverifikasi',
            'message' => 'Pembayaran Rp47.025 untuk tiket LDR-261205-0042 telah diverifikasi lunas.',
            'link_url' => '/member/pesanan/' . $heroOrder->id,
        ]);

        AppNotification::create([
            'user_id' => $budi->id,
            'category' => 'promo',
            'title' => 'Voucher HEMAT10 tersedia',
            'message' => 'Gunakan kode HEMAT10 untuk diskon 10% s.d. Rp15.000 pada pesanan berikutnya.',
            'link_url' => '/member/pesan',
        ]);

        AppNotification::create([
            'user_id' => $superadmin->id,
            'category' => 'sistem',
            'title' => 'Eskalasi komplain KMP-261201-0012 menunggu keputusan',
            'message' => 'Klaim Rp120.000 dari Outlet Kesambi memerlukan tinjauan dan persetujuan Pusat.',
            'link_url' => '/panel/superadmin/monitoring-komplain',
        ]);

        AppNotification::create([
            'user_id' => $adminPlumbon->id,
            'category' => 'pesanan',
            'title' => '2 orderan tersedia di Bursa Kurir outlet',
            'message' => 'Tiket LDR-261205-0047 (Jemput) dan LDR-261205-0048 (Antar) menunggu diambil kurir.',
            'link_url' => '/panel/pesanan?filter=unassigned',
        ]);

        AppNotification::create([
            'user_id' => $stafPlumbon->id,
            'category' => 'pesanan',
            'title' => 'Cucian walk-in LDR-261205-0043 menunggu ditimbang',
            'message' => 'Pesanan atas nama Hendra Gunawan berada di tahap Baru Masuk.',
            'link_url' => '/panel/serah-terima',
        ]);

        AppNotification::create([
            'user_id' => $kurirPlumbon->id,
            'category' => 'pesanan',
            'title' => 'Orderan jemput baru di bursa: LDR-261205-0047',
            'message' => 'Penjemputan Budi Santoso (15.00 - 17.00) siap diambil di Bursa Orderan.',
            'link_url' => '/panel/kurir/tugas?tab=pool',
        ]);

        AppNotification::create([
            'user_id' => $kurir2Plumbon->id,
            'category' => 'pesanan',
            'title' => 'Orderan jemput baru di bursa: LDR-261205-0047',
            'message' => 'Penjemputan Budi Santoso (15.00 - 17.00) siap diambil di Bursa Orderan.',
            'link_url' => '/panel/kurir/tugas?tab=pool',
        ]);

        AuditLog::create([
            'user_id' => $stafPlumbon->id,
            'actor_name' => $stafPlumbon->name,
            'actor_role' => $stafPlumbon->role,
            'outlet_id' => $plumbon->id,
            'action' => 'payment_verified',
            'target_type' => 'Order',
            'target_id' => $heroOrder->id,
            'old_values' => ['payment_status' => 'pending_verification'],
            'new_values' => ['payment_status' => 'paid', 'amount' => 47025],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'LaundryKu Seeder',
        ]);

        AuditLog::create([
            'user_id' => $superadmin->id,
            'actor_name' => $superadmin->name,
            'actor_role' => $superadmin->role,
            'outlet_id' => null,
            'action' => 'system_initialized',
            'target_type' => 'GlobalSetting',
            'target_id' => 1,
            'old_values' => null,
            'new_values' => ['business_name' => 'LaundryKu', 'outlets' => 2],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'LaundryKu Seeder',
        ]);

        // 11. Operational Expenses & Laundry Supply Inventory
        OutletExpense::create([
            'outlet_id' => $plumbon->id,
            'recorded_by_user_id' => $adminPlumbon->id,
            'expense_date' => now()->subDays(3)->toDateString(),
            'category' => 'deterjen_parfum',
            'description' => 'Pembelian deterjen cair matic 20L dan pewangi lavender',
            'amount' => 185000,
        ]);

        OutletExpense::create([
            'outlet_id' => $plumbon->id,
            'recorded_by_user_id' => $adminPlumbon->id,
            'expense_date' => now()->subDay()->toDateString(),
            'category' => 'listrik_air',
            'description' => 'Token listrik mesin pengering dan air PAM mingguan',
            'amount' => 140000,
        ]);

        OutletExpense::create([
            'outlet_id' => $kesambi->id,
            'recorded_by_user_id' => $superadmin->id,
            'expense_date' => now()->subDays(2)->toDateString(),
            'category' => 'deterjen_parfum',
            'description' => 'Restok cairan dry-clean jas dan pelembut',
            'amount' => 125000,
        ]);

        InventoryItem::create([
            'outlet_id' => $plumbon->id,
            'name' => 'Deterjen Cair Rendah Busa',
            'unit' => 'liter',
            'stock_qty' => 18.0,
            'min_stock_qty' => 5.0,
            'unit_cost' => 14000,
        ]);

        InventoryItem::create([
            'outlet_id' => $plumbon->id,
            'name' => 'Pelembut & Pewangi Lavender',
            'unit' => 'liter',
            'stock_qty' => 1.5,
            'min_stock_qty' => 3.0,
            'unit_cost' => 22000,
        ]);

        InventoryItem::create([
            'outlet_id' => $plumbon->id,
            'name' => 'Plastik Kemasan Anti-Lembap',
            'unit' => 'pcs',
            'stock_qty' => 220.0,
            'min_stock_qty' => 50.0,
            'unit_cost' => 350,
        ]);

        InventoryItem::create([
            'outlet_id' => $plumbon->id,
            'name' => 'Penghilang Noda Oksigen Aman Warna',
            'unit' => 'liter',
            'stock_qty' => 4.0,
            'min_stock_qty' => 2.0,
            'unit_cost' => 28000,
        ]);

        InventoryItem::create([
            'outlet_id' => $plumbon->id,
            'name' => 'Plastik Packing Roll',
            'unit' => 'pack',
            'stock_qty' => 2.0,
            'min_stock_qty' => 5.0,
            'unit_cost' => 18000,
            'restock_reported_at' => $now->copy()->subMinutes(40),
            'restock_reported_by_user_id' => $stafPlumbon->id,
            'restock_report_note' => 'Sisa 2 roll plastik ukuran sedang, mohon restok 10 roll.',
        ]);

        InventoryItem::create([
            'outlet_id' => $kesambi->id,
            'name' => 'Deterjen Cair Rendah Busa',
            'unit' => 'liter',
            'stock_qty' => 14.0,
            'min_stock_qty' => 5.0,
            'unit_cost' => 14000,
        ]);

        // 12. Shopee-Style Live Customer Chat Threads
        $chatBudi = ChatConversation::create([
            'outlet_id' => $plumbon->id,
            'member_id' => $budi->id,
            'order_id' => $heroOrder->id,
            'category' => 'pesanan',
            'subject' => "Pesanan {$heroOrder->ticket_code}",
            'status' => 'open',
            'unread_for_member' => 0,
            'unread_for_panel' => 1,
            'last_message_preview' => 'Halo admin, kira-kira cucian LDR-261205-0042 bisa selesai jam berapa ya sore ini?',
            'last_message_at' => $now->copy()->subMinutes(18),
        ]);

        ChatMessage::create([
            'conversation_id' => $chatBudi->id,
            'sender_id' => $budi->id,
            'sender_role' => User::ROLE_MEMBER,
            'body' => 'Halo admin, kira-kira cucian LDR-261205-0042 bisa selesai dan diantar jam berapa ya sore ini?',
            'created_at' => $now->copy()->subMinutes(18),
            'updated_at' => $now->copy()->subMinutes(18),
        ]);

        $chatSari = ChatConversation::create([
            'outlet_id' => $plumbon->id,
            'member_id' => $sari->id,
            'order_id' => null,
            'category' => 'umum',
            'subject' => 'Tanya layanan cuci sepatu suede',
            'status' => 'open',
            'unread_for_member' => 0,
            'unread_for_panel' => 1,
            'last_message_preview' => 'Kak, untuk cuci sepatu bahan suede putih aman tidak ya tanpa merusak warnanya?',
            'last_message_at' => $now->copy()->subMinutes(8),
        ]);

        ChatMessage::create([
            'conversation_id' => $chatSari->id,
            'sender_id' => $sari->id,
            'sender_role' => User::ROLE_MEMBER,
            'body' => 'Kak, untuk cuci sepatu bahan suede putih aman tidak ya tanpa merusak warnanya?',
            'created_at' => $now->copy()->subMinutes(8),
            'updated_at' => $now->copy()->subMinutes(8),
        ]);
    }
}
