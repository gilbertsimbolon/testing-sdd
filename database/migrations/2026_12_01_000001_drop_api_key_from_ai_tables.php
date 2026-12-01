<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AI API keys now live only in .env (config/ai.php), never in the database.
     */
    public function up(): void
    {
        Schema::table('ai_models', function (Blueprint $table) {
            $table->dropColumn('api_key');
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn('api_key');
        });
    }

    public function down(): void
    {
        Schema::table('ai_models', function (Blueprint $table) {
            $table->text('api_key')->nullable()->after('provider');
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->text('api_key')->nullable()->after('provider');
        });
    }
};
