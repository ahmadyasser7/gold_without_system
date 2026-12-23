<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 1 من ميزة "الذهب بالوزن": رصيد وزن مجمّع لكل (تصنيف×مستودع) للتصنيفات
 * المعلّمة weight_pool فقط. workspace_id بنفس نمط الجداول التشغيلية الأخرى
 * (راجع exhibition_transfer_vouchers) — عمود عادي بدون FK حقيقي لأن workspaces
 * بقاعدة central منفصلة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_weight_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->decimal('weight_grams', 12, 3)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['workspace_id', 'product_category_id', 'warehouse_id'], 'cwb_workspace_category_warehouse_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_weight_balances');
    }
};
