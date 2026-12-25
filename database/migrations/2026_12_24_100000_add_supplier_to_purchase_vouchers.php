<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سند الشراء يقبل مورّدًا مسجّلًا كطرف (بدل العميل فقط): عمود supplier_id اختياري. إن وُجد فالطرف مورد وcustomer_id فارغ.
 * nullable كي لا تتأثر السندات القائمة (كلها عملاء).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('customer_id')->constrained('suppliers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });
    }
};
