<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سجل append-only لكل تعديل سعر فردي/جماعي/تراجع على قطع المعارض — لا UPDATE على
 * صف قائم إطلاقًا (بدون updated_at بقصد، راجع ExhibitionProductPriceLog::UPDATED_AT).
 * أساس ميزة "تعديل سعر فردي + تراجع" (المرحلة 2 بعد صندوق نقدية المعرض بالمرحلة 1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibition_product_price_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->foreignId('exhibition_id')->constrained('exhibitions')->restrictOnDelete();
            $table->foreignId('exhibition_product_id')->constrained('exhibition_products')->cascadeOnDelete();
            $table->enum('action_type', ['manual_update', 'bulk_update', 'undo'])->default('manual_update');
            $table->decimal('old_price', 12, 2);
            $table->decimal('new_price', 12, 2);
            $table->decimal('old_declared_value', 12, 2)->nullable();
            $table->decimal('new_declared_value', 12, 2)->nullable();
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('undone_price_log_id')->nullable();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['workspace_id', 'exhibition_product_id', 'created_at'], 'eppl_workspace_product_created_idx');
            $table->index('exhibition_id');
            $table->index('action_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibition_product_price_logs');
    }
};
