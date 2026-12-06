<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160)->unique();
            $table->string('phone', 25)->unique()->nullable();
            $table->enum('role', ['member', 'staff', 'courier', 'admin', 'super_admin'])->default('member')->index();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $table->foreignId('member_level_id')->nullable()->constrained('member_levels')->nullOnDelete();
            $table->unsignedInteger('points')->default(0);
            $table->unsignedBigInteger('cumulative_spend')->default(0);
            $table->string('referral_code', 20)->unique()->nullable();
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('referral_bonus_awarded')->default(false);
            $table->string('google_id', 80)->unique()->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('password')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->enum('two_factor_method', ['email_otp', 'totp'])->default('email_otp');
            $table->text('totp_secret')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
