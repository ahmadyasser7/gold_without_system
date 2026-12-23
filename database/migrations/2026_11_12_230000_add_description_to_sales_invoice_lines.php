<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «البيان» لسطر ذهب بالوزن في فاتورة البيع (مثل «خاتم ذهب»): يُكتب بعد اختيار المستودع، وهو الذي يظهر
 * في عمود «البيان» بالفاتورة المطبوعة بدل اسم التصنيف. اختياري؛ الأسطر القديمة تبقى بلا بيان.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales_invoice_lines', 'description')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->string('description', 255)->nullable()->after('warehouse_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales_invoice_lines', 'description')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
