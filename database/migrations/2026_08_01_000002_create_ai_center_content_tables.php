<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('intents', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('priority')->default('medium');
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('intent_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->constrained()->cascadeOnDelete();
            $table->string('keyword');
            $table->timestamps();

            $table->unique(['intent_id', 'keyword']);
        });

        Schema::create('intent_examples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->constrained()->cascadeOnDelete();
            $table->text('example_text');
            $table->timestamps();
        });

        Schema::create('forbidden_actions', function (Blueprint $table) {
            $table->id();
            $table->string('label')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('reply_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('intent')->nullable();
            $table->string('stage')->nullable();
            $table->integer('priority')->default(0);
            $table->string('subject')->nullable();
            $table->longText('body');
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('template_variables', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('group')->nullable();
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('knowledge_bases', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type')->nullable();
            $table->string('category')->nullable();
            $table->string('topic')->nullable();
            $table->string('intent')->nullable();
            $table->string('product')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->longText('content');
            $table->json('keywords')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('embedding')->nullable();
            $table->string('embedding_model')->nullable();
            $table->string('embedding_hash', 64)->nullable();
            $table->timestamp('embedded_at')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->index('product');
            $table->index('intent');
        });

        Schema::create('ai_instructions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->longText('instruction');
            $table->string('type')->default('general');
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('type');
            $table->index('is_active');
            $table->index('priority');
        });

        Schema::create('escalations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('key')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->default('bx-up-arrow-circle');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('configuration')->nullable();
            $table->timestamps();

            $table->index(['enabled', 'sort_order']);
        });

        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('intent_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->decimal('canvas_zoom', 3, 2)->default(1.00);
            $table->integer('canvas_pan_x')->default(0);
            $table->integer('canvas_pan_y')->default(0);
            $table->timestamps();
        });

        Schema::create('workflow_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('label')->nullable();
            $table->json('config')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->integer('position_x')->default(0);
            $table->integer('position_y')->default(0);
            $table->timestamps();
        });

        Schema::create('workflow_edges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_node_id')->constrained('workflow_nodes')->cascadeOnDelete();
            $table->foreignId('to_node_id')->constrained('workflow_nodes')->cascadeOnDelete();
            $table->string('branch')->default('default');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_edges');
        Schema::dropIfExists('workflow_nodes');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('escalations');
        Schema::dropIfExists('ai_instructions');
        Schema::dropIfExists('knowledge_bases');
        Schema::dropIfExists('template_variables');
        Schema::dropIfExists('reply_templates');
        Schema::dropIfExists('forbidden_actions');
        Schema::dropIfExists('intent_examples');
        Schema::dropIfExists('intent_keywords');
        Schema::dropIfExists('intents');
        Schema::dropIfExists('categories');
    }
};
