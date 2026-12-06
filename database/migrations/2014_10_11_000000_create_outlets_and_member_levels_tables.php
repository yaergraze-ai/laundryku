<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('max_radius_km', 5, 2)->default(8.00);
            $table->string('whatsapp', 25);
            $table->string('open_time', 10)->default('07:00');
            $table->string('close_time', 10)->default('21:00');
            $table->string('bank_name', 60)->default('BCA');
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('member_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->unsignedInteger('min_cumulative_spend')->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('point_multiplier', 4, 2)->default(1.00);
            $table->text('perks_summary')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_levels');
        Schema::dropIfExists('outlets');
    }
};
