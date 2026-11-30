<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalation_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('escalation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('message_key')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('product')->nullable();
            $table->string('receipt_number')->nullable();
            $table->string('purchase_date')->nullable();
            $table->string('first_refund_date')->nullable();
            $table->string('team');
            $table->text('reason')->nullable();
            $table->text('reason_id')->nullable();
            $table->string('category')->nullable();
            $table->string('priority')->default('normal');
            $table->string('status')->default('open');
            $table->text('summary')->nullable();
            $table->text('summary_id')->nullable();
            $table->text('problem_details')->nullable();
            $table->text('problem_details_id')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('whatsapp_text')->nullable();
            $table->text('sheet_text')->nullable();
            $table->text('resolution')->nullable();
            $table->string('refund_stage')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('team');
            $table->index('priority');
            $table->index(['conversation_id', 'status']);
        });

        Schema::create('escalation_case_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escalation_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['escalation_case_id', 'created_at']);
        });

        Schema::create('escalation_settings', function (Blueprint $table) {
            $table->id();
            $table->string('resolved_email_subject')->nullable();
            $table->text('resolved_email_body')->nullable();
            $table->string('reminder_email_subject')->nullable();
            $table->text('reminder_email_body')->nullable();
            $table->text('whatsapp_template')->nullable();
            $table->text('sheet_template')->nullable();
            $table->string('in_progress_email_subject')->nullable();
            $table->text('in_progress_email_body')->nullable();
            $table->string('approved_email_subject')->nullable();
            $table->text('approved_email_body')->nullable();
            $table->string('rejected_email_subject')->nullable();
            $table->text('rejected_email_body')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalation_settings');
        Schema::dropIfExists('escalation_case_events');
        Schema::dropIfExists('escalation_cases');
    }
};
