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
        Schema::create('ai_image_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jewelry_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reference_image_id')->nullable()->constrained('jewelry_item_images')->nullOnDelete();
            $table->foreignId('requested_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->text('analysis_text')->nullable();
            $table->text('generation_prompt')->nullable();
            $table->string('generated_image_path')->nullable();
            $table->boolean('review_accepted')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamps();

            $table->index(['jewelry_item_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_image_generations');
    }
};
