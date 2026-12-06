<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('complaint_code', 32)->nullable()->unique()->after('id');
            $table->string('resolution_type', 40)->nullable()->after('status');
            $table->unsignedInteger('claim_amount')->default(0)->after('resolution_type');
            $table->enum('escalation_status', ['none', 'pending', 'approved', 'need_evidence'])
                ->default('none')
                ->after('claim_amount');
            $table->timestamp('first_responded_at')->nullable()->after('resolved_at');
        });

        Schema::create('complaint_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 30)->default('member');
            $table->text('message');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('weight_confirmed_at')->nullable()->after('weight_diff_alert');
            $table->string('weighing_note', 400)->nullable()->after('weight_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['weight_confirmed_at', 'weighing_note']);
        });

        Schema::dropIfExists('complaint_messages');

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn([
                'complaint_code',
                'resolution_type',
                'claim_amount',
                'escalation_status',
                'first_responded_at',
            ]);
        });
    }
};
