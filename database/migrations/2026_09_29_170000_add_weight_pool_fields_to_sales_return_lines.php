<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": يضيف حقول سطر مرتجع الوزن على
 * sales_return_lines (نظير 2026_09_29_160000_add_weight_pool_fields_to_sales_invoice_lines
 * بجانب فاتورة البيع)، ويجعل jewelry_item_id nullable لأن سطر مرتجع weight_pool ما له
 * قطعة مفردة أصلًا — بعكس القطعة المفردة، هذا الجدول أُنشئ أصلًا بـjewelry_item_id غير
 * nullable (راجع 2026_07_27_130007_create_sales_return_lines_table.php).
 *
 * weight_g_returned: الوزن المرتجع الفعلي لهذا السطر — يدعم مرتجع جزئي (بعكس القطعة
 * المفردة اللي إرجاعها كامل دائمًا)، بشرط مجموع كل المرتجعات السابقة + هذا السطر لا
 * يتجاوز weight_g الأصلي بسطر الفاتورة (يُتحقق برمجيًا بـSalesDocumentPostingService،
 * لا قيد قاعدة بيانات).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable()->change();
        });

        Schema::table('sales_return_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_return_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('jewelry_item_id');
            }
            if (! Schema::hasColumn('sales_return_lines', 'weight_g_returned')) {
                $table->decimal('weight_g_returned', 12, 3)->nullable()->after('line_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_return_lines', function (Blueprint $table) {
            if (Schema::hasColumn('sales_return_lines', 'weight_g_returned')) {
                $table->dropColumn('weight_g_returned');
            }
            if (Schema::hasColumn('sales_return_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });

        Schema::table('sales_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable(false)->change();
        });
    }
};
