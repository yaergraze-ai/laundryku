<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            $table->foreignId('outlet_id')->constrained('outlets');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 25);
            $table->string('customer_email', 160)->nullable();
            $table->enum('order_source', ['online', 'walk_in'])->default('online');
            $table->enum('pickup_method', ['pickup_courier', 'self_dropoff'])->default('pickup_courier');
            $table->enum('return_method', ['delivery_courier', 'self_pickup'])->default('delivery_courier');
            $table->text('pickup_address')->nullable();
            $table->string('pickup_note', 255)->nullable();
            $table->decimal('pickup_lat', 10, 7)->nullable();
            $table->decimal('pickup_lng', 10, 7)->nullable();
            $table->decimal('distance_km', 6, 2)->default(0);
            $table->foreignId('pickup_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->foreignId('delivery_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
            $table->enum('status', [
                'menunggu_jemput',
                'dijemput_kurir',
                'baru_masuk',
                'ditimbang',
                'dicuci',
                'dikeringkan',
                'disetrika',
                'siap_ambil',
                'diantar_kurir',
                'selesai',
                'dibatalkan',
            ])->default('baru_masuk')->index();
            $table->enum('payment_status', ['unpaid', 'pending_verification', 'dp_paid', 'paid'])->default('unpaid')->index();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'qris', 'va_bca', 'ewallet', 'cod'])->default('cash');
            $table->unsignedInteger('subtotal_services')->default(0);
            $table->unsignedInteger('subtotal_addons')->default(0);
            $table->unsignedInteger('pickup_fee')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('member_discount_amount')->default(0);
            $table->unsignedInteger('auto_promo_amount')->default(0);
            $table->foreignId('auto_promo_id')->nullable()->constrained('auto_promos')->nullOnDelete();
            $table->unsignedInteger('voucher_discount_amount')->default(0);
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->unsignedInteger('points_redeemed')->default(0);
            $table->unsignedInteger('points_discount_amount')->default(0);
            $table->unsignedInteger('manual_discount_amount')->default(0);
            $table->unsignedInteger('total_amount')->default(0);
            $table->unsignedInteger('paid_amount')->default(0);
            $table->boolean('dp_required')->default(false);
            $table->boolean('weight_diff_alert')->default(false);
            $table->unsignedInteger('points_earned')->default(0);
            $table->timestamp('estimated_finish_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['outlet_id', 'status']);
            $table->index(['created_at', 'outlet_id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('service_code', 24);
            $table->string('service_name', 120);
            $table->string('unit', 20)->default('kg');
            $table->unsignedInteger('unit_price');
            $table->decimal('estimated_qty', 6, 2)->default(3.00);
            $table->decimal('final_qty', 6, 2)->nullable();
            $table->unsignedInteger('line_total')->default(0);
            $table->timestamps();
        });

        Schema::create('order_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('addon_id')->nullable()->constrained('addons')->nullOnDelete();
            $table->string('addon_name', 120);
            $table->enum('charge_type', ['per_kg', 'per_order'])->default('per_kg');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('line_total')->default(0);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('status', 40);
            $table->string('title', 120);
            $table->string('note', 255)->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('changed_by_name', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedInteger('discount_amount');
            $table->timestamps();
        });

        Schema::create('courier_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('task_type', ['pickup', 'delivery']);
            $table->date('scheduled_date');
            $table->string('time_range', 30);
            $table->enum('status', ['pending', 'assigned', 'on_the_way', 'completed', 'failed'])->default('pending')->index();
            $table->string('proof_photo_path', 255)->nullable();
            $table->string('receiver_name', 120)->nullable();
            $table->string('note', 255)->nullable();
            $table->unsignedInteger('cod_collected_amount')->default(0);
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->enum('method', ['cash', 'bank_transfer', 'qris', 'va_bca', 'ewallet', 'cod']);
            $table->unsignedInteger('amount');
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending')->index();
            $table->string('reference_code', 80)->nullable();
            $table->string('proof_photo_path', 255)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('courier_tasks');
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_addons');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
