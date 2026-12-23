<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المرحلة 1 من ميزة "الذهب بالوزن": حساب إيراد المصنعية لكل مستودع (يُستخدم لاحقًا
 * بمراحل البيع/الشراء الخاصة بالذهب بالوزن — غير مستخدم بمنطق فعلي بهذي المرحلة).
 * بنفس نمط revenue_account_id تمامًا (نفس الجدول): nullable، FK لـ
 * accounting_accounts، restrictOnDelete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            if (! Schema::hasColumn('warehouses', 'manufacturing_revenue_account_id')) {
                $table->foreignId('manufacturing_revenue_account_id')->nullable()->after('cost_of_sales_account_id')
                    ->constrained('accounting_accounts')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            if (Schema::hasColumn('warehouses', 'manufacturing_revenue_account_id')) {
                $table->dropConstrainedForeignId('manufacturing_revenue_account_id');
            }
        });
    }
};
