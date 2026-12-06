<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->timestamp('restock_reported_at')->nullable()->after('unit_cost');
            $table->foreignId('restock_reported_by_user_id')
                ->nullable()
                ->after('restock_reported_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('restock_report_note', 255)->nullable()->after('restock_reported_by_user_id');
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 32)->default('umum');
            $table->string('subject', 160)->nullable();
            $table->string('status', 24)->default('open');
            $table->unsignedInteger('unread_for_member')->default(0);
            $table->unsignedInteger('unread_for_panel')->default(0);
            $table->string('last_message_preview', 200)->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['outlet_id', 'status', 'last_message_at']);
            $table->index(['member_id', 'last_message_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 24);
            $table->text('body')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restock_reported_by_user_id');
            $table->dropColumn(['restock_reported_at', 'restock_report_note']);
        });
    }
};
