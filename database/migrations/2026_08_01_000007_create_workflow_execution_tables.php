<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('workflow_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('intent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('current_node_id')->nullable()->constrained('workflow_nodes')->nullOnDelete();
            $table->unsignedInteger('current_step_index')->default(0);
            $table->string('status')->default('waiting_for_agent');
            $table->unsignedBigInteger('last_ai_log_id')->nullable();
            $table->json('last_ai_result')->nullable();
            $table->text('context_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_execution_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_execution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('node_id')->nullable()->constrained('workflow_nodes')->nullOnDelete();
            $table->string('node_type')->nullable();
            $table->string('label')->nullable();
            $table->string('status')->default('completed');
            $table->unsignedInteger('step_order')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('input_summary')->nullable();
            $table->text('output_summary')->nullable();
            $table->unsignedInteger('token_usage')->nullable();
            $table->text('error')->nullable();
            $table->string('completed_by_type')->nullable();
            $table->foreignId('completed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('completed_by_name')->nullable();
            $table->timestamps();

            $table->index(['workflow_execution_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_execution_steps');
        Schema::dropIfExists('workflow_executions');
    }
};
