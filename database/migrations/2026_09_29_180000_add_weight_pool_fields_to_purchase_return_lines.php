<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 6 (مرتجع الشراء ومرتجع الأمانة) من ميزة "الذهب بالوزن": يضيف حقول سطر
 * مرتجع الوزن على purchase_return_lines (نفس نمط 2026_09_29_170000_add_weight_pool_fields_to_sales_return_lines
 * لمرتجع البيع). jewelry_item_id يصير nullable لأن سطر weight_pool ما له قطعة مفردة —
 * بعكس purchase_invoice_line_id اللي يبقى إلزاميًا دائمًا (كل سطر مرتجع يرتبط بسطر
 * فاتورة شراء أصلي واحد، سواء قطعة مفردة أو وزن).
 *
 * weight_g_returned: الوزن المرتجع الفعلي — يدعم مرتجع جزئي، بشرط ألا يتجاوز مجموع
 * كل المرتجعات السابقة + هذا السطر وزن سطر الفاتورة الأصلي (يُتحقق برمجيًا بـ
 * PurchaseDocumentPostingService::postPurchaseReturn()، لا قيد قاعدة بيانات).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable()->change();
        });

        Schema::table('purchase_return_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_return_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('jewelry_item_id');
            }
            if (! Schema::hasColumn('purchase_return_lines', 'weight_g_returned')) {
                $table->decimal('weight_g_returned', 12, 3)->nullable()->after('line_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_return_lines', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_return_lines', 'weight_g_returned')) {
                $table->dropColumn('weight_g_returned');
            }
            if (Schema::hasColumn('purchase_return_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });

        Schema::table('purchase_return_lines', function (Blueprint $table) {
            $table->foreignId('jewelry_item_id')->nullable(false)->change();
        });
    }
};
