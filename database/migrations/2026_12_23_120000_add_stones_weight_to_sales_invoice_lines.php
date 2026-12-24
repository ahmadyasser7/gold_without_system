<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** «وزن بدون مخزون»: وزن الفصوص لكل سطر فاتورة بيع (اختياري، يُطبع في عمود ثابت). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            $table->decimal('stones_weight_g', 10, 3)->nullable()->after('weight_g');
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            $table->dropColumn('stones_weight_g');
        });
    }
};
