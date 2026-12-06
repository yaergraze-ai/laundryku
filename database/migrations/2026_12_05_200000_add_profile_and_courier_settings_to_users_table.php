<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('home_address', 350)->nullable()->after('phone');
            $table->foreignId('preferred_outlet_id')->nullable()->after('outlet_id')->constrained('outlets')->nullOnDelete();
            $table->string('default_laundry_note', 255)->nullable()->after('member_level_id');
            $table->boolean('notify_order_updates')->default(true)->after('avatar_url');
            $table->boolean('notify_promos')->default(true)->after('notify_order_updates');
            $table->string('vehicle_type', 60)->nullable()->after('is_active');
            $table->string('vehicle_plate', 24)->nullable()->after('vehicle_type');
            $table->boolean('courier_available')->default(true)->after('vehicle_plate');
            $table->string('shift_label', 60)->nullable()->after('courier_available');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_outlet_id');
            $table->dropColumn([
                'home_address',
                'default_laundry_note',
                'notify_order_updates',
                'notify_promos',
                'vehicle_type',
                'vehicle_plate',
                'courier_available',
                'shift_label',
            ]);
        });
    }
};
