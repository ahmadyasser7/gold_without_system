<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 1 من ميزة "الذهب بالوزن": نوع تتبّع اختياري لكل تصنيف — القطع الحالية
 * كلها تبقى serialized تلقائيًا (default)، بدون أي أثر جانبي على الجداول أو
 * المنطق الحالي. karat يُملأ فقط لو صار التصنيف weight_pool (تحقق تطبيقي
 * بالكنترولر، لا CHECK constraint، لأن القاعدة محليًا SQLite).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('product_categories', 'tracking_mode')) {
                $table->enum('tracking_mode', ['serialized', 'weight_pool'])->default('serialized')->after('code_prefix');
            }

            if (! Schema::hasColumn('product_categories', 'karat')) {
                $table->unsignedSmallInteger('karat')->nullable()->after('tracking_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_categories', function (Blueprint $table) {
            if (Schema::hasColumn('product_categories', 'karat')) {
                $table->dropColumn('karat');
            }

            if (Schema::hasColumn('product_categories', 'tracking_mode')) {
                $table->dropColumn('tracking_mode');
            }
        });
    }
};
