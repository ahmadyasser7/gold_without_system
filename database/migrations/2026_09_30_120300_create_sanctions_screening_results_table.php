<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * نتائج فحص العقوبات الفعلية — خاصة بكل شركة (workspace_id) رغم إن
     * القائمة المرجعية sanctions_list_entries مشتركة، لأن النتيجة مرتبطة
     * بعميل/كيان شركة معيّنة. بنية فقط بهذي المرحلة — لا منطق فحص فعلي.
     */
    public function up(): void
    {
        Schema::create('sanctions_screening_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('screenable_type');
            $table->unsignedBigInteger('screenable_id');
            $table->string('matched_name');
            $table->foreignId('sanctions_list_entry_id')->nullable()->constrained('sanctions_list_entries')->nullOnDelete();
            $table->float('similarity_score')->nullable();
            $table->enum('status', ['needs_review', 'dismissed', 'confirmed'])->default('needs_review');
            $table->foreignId('reviewed_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('workspace_id');
            $table->index(['screenable_type', 'screenable_id'], 'sanctions_screening_results_screenable_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanctions_screening_results');
    }
};
