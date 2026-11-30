<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('language')->nullable();
            $table->text('summary')->nullable();
            $table->string('customer_intent')->nullable();
            $table->foreignId('intent_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])->default('neutral');
            $table->enum('customer_status', ['new_customer', 'existing_customer', 'unknown'])->default('unknown');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->text('last_customer_request')->nullable();
            $table->text('recommended_action')->nullable();
            $table->boolean('refund_requested')->default(false);
            $table->boolean('escalation_required')->default(false);
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->json('raw_json')->nullable();
            $table->timestamps();
        });

        Schema::create('conversation_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('intent')->nullable();
            $table->json('secondary_intents')->nullable();
            $table->text('customer_goal')->nullable();
            $table->text('problem')->nullable();
            $table->text('reason')->nullable();
            $table->string('product')->nullable();
            $table->string('sentiment')->nullable();
            $table->json('sentiment_trajectory')->nullable();
            $table->string('frustration_level')->nullable();
            $table->string('stage')->nullable();
            $table->json('completed_steps')->nullable();
            $table->json('pending_steps')->nullable();
            $table->json('previous_actions')->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->string('next_action')->nullable();
            $table->json('recommended_actions')->nullable();
            $table->json('missing_info')->nullable();
            $table->json('important_facts')->nullable();
            $table->decimal('confidence', 4, 3)->nullable();
            $table->string('escalation_status')->default('none');
            $table->string('escalation_team')->nullable();
            $table->string('escalation_key')->nullable();
            $table->boolean('refund_requested')->default(false);
            $table->text('refund_reason')->nullable();
            $table->json('refund_products')->nullable();
            $table->date('first_refund_request_at')->nullable();
            $table->foreignId('last_ai_log_id')->nullable()->constrained('ai_logs')->nullOnDelete();
            $table->foreignId('last_draft_id')->nullable()->constrained('drafts')->nullOnDelete();
            $table->json('last_reasoning')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->string('last_message_key')->nullable();
            $table->json('relevant_kb_ids')->nullable();
            $table->json('relevant_template_ids')->nullable();
            $table->text('summary')->nullable();
            $table->timestamp('memory_rebuilt_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('stage');
            $table->index('escalation_status');
            $table->index('refund_requested');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_cases');
        Schema::dropIfExists('analyses');
    }
};
