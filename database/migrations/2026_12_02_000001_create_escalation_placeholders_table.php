<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalation_placeholders', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->text('description')->nullable();
            $table->string('source')->default('text');
            $table->text('ai_instruction')->nullable();
            $table->string('system_field')->nullable();
            $table->text('format')->nullable();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('escalation_cases', function (Blueprint $table) {
            $table->json('placeholder_values')->nullable()->after('sheet_text');
        });
    }

    public function down(): void
    {
        Schema::table('escalation_cases', function (Blueprint $table) {
            $table->dropColumn('placeholder_values');
        });

        Schema::dropIfExists('escalation_placeholders');
    }
};
