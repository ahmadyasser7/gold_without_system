<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_commission_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->enum('method', ['invoice_percent', 'profit_percent', 'fixed_per_invoice', 'gem_rates'])->nullable();
            $table->decimal('invoice_percent', 6, 2)->nullable();
            $table->decimal('profit_percent', 6, 2)->nullable();
            $table->decimal('fixed_per_invoice', 12, 2)->nullable();
            $table->decimal('gold_rate', 12, 2)->nullable()->comment('ريال لكل جرام وزن (JewelryItem.weight_g)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_commission_settings');
    }
};
