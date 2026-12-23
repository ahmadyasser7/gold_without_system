<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إتلاف الذهب (مساحة «وزن»): تحويل وزن من عيار أقل إلى عيار 24 — يُخصم من رصيد التصنيف المصدر
 * ويُضاف إلى رصيد تصنيف 24 بالمستودع نفسه، والفرق (الوزن الخالص = الوزن × العيار ÷ 24) يُحسب تلقائيًا.
 * التكلفة الإجمالية تنتقل كاملة من المصدر إلى 24 (بلا أثر محاسبي لأن المستودع واحد).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_scraps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('scrap_no');
            $table->date('scrap_date');
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('source_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('target_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->unsignedSmallInteger('source_karat');
            $table->decimal('source_weight_g', 12, 3);
            $table->decimal('target_weight_g', 12, 3);
            $table->decimal('karat_diff_g', 12, 3);
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'scrap_date'], 'gsc_workspace_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_scraps');
    }
};
