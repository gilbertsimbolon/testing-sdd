<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source')->default('production');
            $table->string('generation_mode')->nullable();
            $table->unsignedInteger('memory_version')->nullable();
            $table->string('last_message_key')->nullable();
            $table->boolean('memory_rebuilt')->default(false);
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('intent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('workflow_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reply_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('matched_rule_ids')->nullable();
            $table->json('matched_action_types')->nullable();
            $table->json('matched_knowledge_base_ids')->nullable();
            $table->json('applied_instruction_ids')->nullable();
            $table->json('validation_violations')->nullable();
            $table->longText('prompt')->nullable();
            $table->longText('response')->nullable();
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('total_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->string('status')->default('success');
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('source');
        });

        Schema::create('drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('type')->nullable();
            $table->string('provider')->default('openai');
            $table->foreignId('ai_log_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('content');
            $table->longText('original_content')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->enum('status', ['active', 'regenerated', 'approved', 'sent', 'discarded'])->default('active');
            $table->timestamps();

            $table->index('conversation_id');
            $table->index('type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drafts');
        Schema::dropIfExists('ai_logs');
    }
};
