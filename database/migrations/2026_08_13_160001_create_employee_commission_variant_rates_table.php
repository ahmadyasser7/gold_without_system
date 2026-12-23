<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_commission_variant_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_commission_setting_id')
                ->constrained(table: 'employee_commission_settings', indexName: 'emp_comm_variant_rates_setting_id_fk')
                ->cascadeOnDelete();
            $table->foreignId('variant_definition_id')->constrained('product_variant_definitions')->cascadeOnDelete();
            $table->decimal('rate', 12, 2);
            $table->timestamps();

            $table->unique(['employee_commission_setting_id', 'variant_definition_id'], 'employee_commission_variant_rate_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_commission_variant_rates');
    }
};
