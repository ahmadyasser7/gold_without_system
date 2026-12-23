<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 6 (مرتجع الشراء ومرتجع الأمانة) من ميزة "الذهب بالوزن": نظير
 * 2026_09_29_180000_add_weight_pool_fields_to_purchase_return_lines لكن لمرتجع سند
 * العرض (offer_return_lines). jewelry_item_id يصير nullable، offer_voucher_line_id
 * يبقى إلزاميًا دائمًا (كل سطر مرتجع يرتبط بسطر سند عرض أصلي واحد).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable()->change();
        });

        Schema::table('offer_return_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('offer_return_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('jewelry_item_id');
            }
            if (! Schema::hasColumn('offer_return_lines', 'weight_g_returned')) {
                $table->decimal('weight_g_returned', 12, 3)->nullable()->after('line_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('offer_return_lines', function (Blueprint $table) {
            if (Schema::hasColumn('offer_return_lines', 'weight_g_returned')) {
                $table->dropColumn('weight_g_returned');
            }
            if (Schema::hasColumn('offer_return_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });

        Schema::table('offer_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable(false)->change();
        });
    }
};
