<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 3 (البيع) من ميزة "الذهب بالوزن": يضيف حقول سطر الوزن على sales_invoice_lines
 * (نظير purchase_invoice_lines/offer_voucher_lines بالمرحلة 2)، ويجعل jewelry_item_id
 * nullable لأن سطر weight_pool ما له قطعة مفردة مرتبطة أصلًا — بعكس فواتير الشراء/سندات
 * العرض، هذا الجدول أُنشئ أصلًا بـjewelry_item_id غير nullable (راجع
 * 2026_07_27_130005_create_sales_invoice_lines_table.php)، فلازم تعديله هنا صراحة.
 *
 * cogs_locked: تكلفة سطر الوزن المحسوبة والمُقفَلة وقت ترحيل الفاتورة (وزن × WAC وقتها) —
 * تُخزَّن هنا ولا تُعاد حسابها لاحقًا أبدًا (ضروري لصحة مرتجعات لاحقة، راجع
 * gold_weight_pool_design_approved.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable()->change();
        });

        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_invoice_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('jewelry_item_id');
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'product_category_id')) {
                $table->foreignId('product_category_id')->nullable()->after('line_type')
                    ->constrained('product_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->nullable()->after('product_category_id')
                    ->constrained('warehouses')->nullOnDelete();
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'weight_g')) {
                $table->decimal('weight_g', 12, 3)->nullable()->after('warehouse_id');
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'gold_price_per_gram')) {
                $table->decimal('gold_price_per_gram', 12, 2)->nullable()->after('weight_g');
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'manufacturing_fee')) {
                $table->decimal('manufacturing_fee', 12, 2)->nullable()->default(0)->after('gold_price_per_gram');
            }
            if (! Schema::hasColumn('sales_invoice_lines', 'cogs_locked')) {
                $table->decimal('cogs_locked', 14, 2)->nullable()->after('manufacturing_fee');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            if (Schema::hasColumn('sales_invoice_lines', 'cogs_locked')) {
                $table->dropColumn('cogs_locked');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'manufacturing_fee')) {
                $table->dropColumn('manufacturing_fee');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'gold_price_per_gram')) {
                $table->dropColumn('gold_price_per_gram');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'weight_g')) {
                $table->dropColumn('weight_g');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'warehouse_id')) {
                $table->dropConstrainedForeignId('warehouse_id');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'product_category_id')) {
                $table->dropConstrainedForeignId('product_category_id');
            }
            if (Schema::hasColumn('sales_invoice_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });

        Schema::table('sales_invoice_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable(false)->change();
        });
    }
};
