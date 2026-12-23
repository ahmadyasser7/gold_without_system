<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * طريقة السداد لفاتورة الشراء الفورية (نقدًا / تحويل بنكي / بطاقة): تُختار بدل «الصندوق»، ويُعبَّأ الحساب
 * تلقائيًا من افتراضيات الاستلام لكل طريقة. اختياري؛ الفواتير القديمة بلا طريقة.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_invoices', 'payment_method')) {
            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->string('payment_method', 20)->nullable()->after('cash_account_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_invoices', 'payment_method')) {
            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }
    }
};
