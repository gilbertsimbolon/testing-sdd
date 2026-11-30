<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('provider')->default('openai');
            $table->text('api_key')->nullable();
            $table->string('base_url')->nullable();
            $table->string('model')->nullable();
            $table->decimal('temperature', 3, 2)->default(0.3);
            $table->decimal('top_p', 3, 2)->nullable();
            $table->unsignedInteger('max_tokens')->default(1200);
            $table->string('reasoning_effort')->nullable();
            $table->decimal('presence_penalty', 3, 2)->nullable();
            $table->decimal('frequency_penalty', 3, 2)->nullable();
            $table->string('response_format')->default('text');
            $table->unsignedInteger('timeout')->default(60);
            $table->boolean('is_default')->default(false);
            $table->boolean('enabled')->default(true);
            $table->string('status')->default('published');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('openai');
            $table->text('api_key')->nullable();
            $table->string('base_url')->nullable();
            $table->string('model')->nullable();
            $table->decimal('temperature', 3, 2)->default(0.3);
            $table->unsignedInteger('max_tokens')->default(1200);
            $table->unsignedInteger('timeout')->default(60);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('ai_center_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('confidence_review_threshold', 5, 2)->default(0.70);
            $table->string('default_fallback_tone')->default('professional');
            $table->string('default_escalation_target')->default('human_agent');
            $table->string('company_name')->nullable();
            $table->string('default_agent_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_center_settings');
        Schema::dropIfExists('ai_settings');
        Schema::dropIfExists('ai_models');
    }
};
