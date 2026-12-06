<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway', 30)->default('manual')->after('outlet_id')->index();
            $table->string('midtrans_order_id', 100)->nullable()->unique()->after('gateway');
            $table->string('midtrans_transaction_id', 100)->nullable()->after('midtrans_order_id');
            $table->string('midtrans_payment_type', 50)->nullable()->after('midtrans_transaction_id');
            $table->string('va_bank', 30)->nullable()->after('midtrans_payment_type');
            $table->string('va_number', 60)->nullable()->after('va_bank');
            $table->string('biller_code', 30)->nullable()->after('va_number');
            $table->string('bill_key', 60)->nullable()->after('biller_code');
            $table->string('qris_url', 500)->nullable()->after('bill_key');
            $table->text('qris_string')->nullable()->after('qris_url');
            $table->string('deeplink_url', 500)->nullable()->after('qris_string');
            $table->timestamp('expires_at')->nullable()->after('deeplink_url');
            $table->json('raw_gateway_response')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'gateway',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'va_bank',
                'va_number',
                'biller_code',
                'bill_key',
                'qris_url',
                'qris_string',
                'deeplink_url',
                'expires_at',
                'raw_gateway_response',
            ]);
        });
    }
};
