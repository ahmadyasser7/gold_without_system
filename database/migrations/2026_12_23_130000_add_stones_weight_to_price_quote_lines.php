<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** «وزن بدون مخزون»: وزن الفصوص لكل سطر عرض سعر (اختياري)، ينتقل لفاتورة البيع عند التحويل. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_quote_lines', function (Blueprint $table) {
            $table->decimal('stones_weight_g', 10, 3)->nullable()->after('weight_g');
        });
    }

    public function down(): void
    {
        Schema::table('price_quote_lines', function (Blueprint $table) {
            $table->dropColumn('stones_weight_g');
        });
    }
};
