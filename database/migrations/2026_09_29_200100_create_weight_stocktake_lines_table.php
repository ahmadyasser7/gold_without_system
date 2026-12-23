<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 7 (الجرد العام) من ميزة "الذهب بالوزن": سطر عدّ واحد لكل (تصنيف×مستودع)
 * ضمن جلسة weight_stocktakes. expected_weight_grams هي لقطة (snapshot) من
 * CategoryWeightBalance.weight_grams وقت الحفظ، actual_weight_grams هو الوزن
 * المعدود يدويًا، وdifference_grams = الفعلي − المتوقع (مُخزَّن جاهزًا لتفادي
 * إعادة حسابه بكل قراءة). لا يوجد أي حقل تصحيح رصيد — الفرق للعرض فقط.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_stocktake_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('weight_stocktake_id')->constrained('weight_stocktakes')->cascadeOnDelete();
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->decimal('expected_weight_grams', 12, 3);
            $table->decimal('actual_weight_grams', 12, 3);
            $table->decimal('difference_grams', 12, 3);
            $table->timestamps();

            $table->index(['workspace_id', 'weight_stocktake_id'], 'wsl_workspace_stocktake_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_stocktake_lines');
    }
};
