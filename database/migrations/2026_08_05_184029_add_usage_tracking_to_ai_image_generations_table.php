<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_image_generations', function (Blueprint $table) {
            $table->unsignedInteger('claude_input_tokens')->default(0);
            $table->unsignedInteger('claude_output_tokens')->default(0);
            $table->unsignedInteger('openai_input_tokens')->default(0);
            $table->unsignedInteger('openai_output_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 8, 4)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_image_generations', function (Blueprint $table) {
            $table->dropColumn(['claude_input_tokens', 'claude_output_tokens', 'openai_input_tokens', 'openai_output_tokens', 'estimated_cost_usd']);
        });
    }
};
