<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 2 (الشراء) من ميزة "الذهب بالوزن": عمود line_type على أسطر فاتورة الشراء
 * وسند العرض للتفريق بين سطر قطعة مفردة (serialized، الافتراضي — السلوك الحالي بدون
 * أي تغيير) وسطر ذهب بالوزن (weight_pool — يحدّث CategoryWeightBalance بدل إنشاء
 * JewelryItem عبر materializeItem()). jewelry_item_id بكلا الجدولين nullable أصلًا
 * منذ الإنشاء الأول (راجع migrations إنشاء الجدولين)، فلا حاجة لتعديله هنا.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_invoice_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('category_id');
            }
        });

        Schema::table('offer_voucher_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('offer_voucher_lines', 'line_type')) {
                $table->enum('line_type', ['serialized', 'weight_pool'])->default('serialized')->after('category_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoice_lines', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_invoice_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });

        Schema::table('offer_voucher_lines', function (Blueprint $table) {
            if (Schema::hasColumn('offer_voucher_lines', 'line_type')) {
                $table->dropColumn('line_type');
            }
        });
    }
};
