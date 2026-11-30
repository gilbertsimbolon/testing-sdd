<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gmail_account_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('gmail_thread_id')->nullable();
            $table->string('ghl_conversation_id')->nullable()->unique();
            $table->string('ghl_location_id')->nullable();
            $table->string('contact_id')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('channel')->nullable();
            $table->string('subject')->nullable();
            $table->enum('status', ['pending_review', 'replied', 'closed'])->default('pending_review');
            $table->boolean('is_read')->default(false);
            $table->boolean('is_starred')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['gmail_account_id', 'gmail_thread_id']);
            $table->index('status');
            $table->index('last_message_at');
            $table->index('contact_email');
            $table->index('contact_phone');
            $table->index('synced_at');
            $table->index('is_read');
            $table->index('is_starred');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('gmail_message_id')->nullable()->unique();
            $table->string('ghl_message_id')->nullable()->unique();
            $table->string('message_id_header')->nullable();
            $table->enum('sender_type', ['customer', 'agent', 'system']);
            $table->enum('message_type', ['email', 'whatsapp']);
            $table->longText('body');
            $table->json('attachments')->nullable();
            $table->json('label_ids')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('conversation_id');
            $table->index('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
