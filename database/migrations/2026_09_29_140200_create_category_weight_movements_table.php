<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 1 من ميزة "الذهب بالوزن": سجل تدقيقي لحركات رصيد الوزن المجمّع، نظير
 * item_movements للقطع المفردة — نفس أسلوب الأعمدة بالضبط (movement_type,
 * ref_type/ref_id/ref_no, party_name, created_by_employee_id, moved_at) بدل
 * amount/note المستخدمة بالوزن الفردي نستخدم weight_g/cost_amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_weight_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->string('movement_type');
            $table->string('ref_type')->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('ref_no')->nullable();
            $table->string('party_name')->nullable();
            $table->decimal('weight_g', 12, 3);
            $table->decimal('cost_amount', 14, 2);
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('moved_at');
            $table->timestamps();

            $table->index(['workspace_id', 'product_category_id', 'warehouse_id'], 'cwm_workspace_category_warehouse_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_weight_movements');
    }
};
