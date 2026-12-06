<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('email', 160)->index();
            $table->enum('purpose', ['register', 'login_2fa', 'reset_password', 'verify_email'])->index();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'purpose', 'consumed_at']);
        });

        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 50);
            $table->string('recipient_name', 120);
            $table->string('recipient_phone', 25);
            $table->text('full_address');
            $table->string('courier_note', 255)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('code', 24);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->enum('unit', ['kg', 'pcs', 'pasang'])->default('kg');
            $table->unsignedInteger('price');
            $table->decimal('min_qty', 6, 2)->default(3.00);
            $table->unsignedSmallInteger('estimated_hours')->default(48);
            $table->boolean('is_pickup_available')->default(true);
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['outlet_id', 'code']);
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('price');
            $table->enum('charge_type', ['per_kg', 'per_order'])->default('per_kg');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->enum('discount_type', ['percent', 'fixed', 'free_shipping']);
            $table->unsignedInteger('discount_value');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_spend')->default(0);
            $table->unsignedInteger('quota_total')->default(100);
            $table->unsignedInteger('quota_used')->default(0);
            $table->unsignedSmallInteger('per_member_limit')->default(1);
            $table->boolean('first_order_only')->default(false);
            $table->boolean('can_stack_member_discount')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_until');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('auto_promos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->string('name', 120);
            $table->decimal('discount_percent', 5, 2);
            $table->unsignedInteger('max_discount')->default(15000);
            $table->unsignedInteger('min_spend')->default(30000);
            $table->json('active_days'); // [1..7] ISO-8601 day of week
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->enum('slot_type', ['pickup', 'delivery']);
            $table->date('slot_date');
            $table->string('time_range', 30);
            $table->unsignedSmallInteger('quota')->default(5);
            $table->unsignedSmallInteger('booked_count')->default(0);
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['outlet_id', 'slot_type', 'slot_date', 'time_range'], 'unique_outlet_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('auto_promos');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('services');
        Schema::dropIfExists('user_addresses');
        Schema::dropIfExists('otp_codes');
    }
};
