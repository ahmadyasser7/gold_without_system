<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ضريبة كل سطر بحسب عياره (مساحات «وزن»): عيار 24 بدون ضريبة وباقي العيارات شاملة الضريبة.
 * tax_mode على السطر nullable — NULL يعني «اتبع وضع الفاتورة» فالفواتير القديمة لا تتغير إطلاقًا.
 * والفاتورة التي تجمع أوضاعًا مختلفة يُسجَّل وضعها العام «mixed».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales_invoice_lines', 'tax_mode')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->string('tax_mode', 12)->nullable()->after('line_tax');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE sales_invoices MODIFY tax_mode ENUM('none','exclusive','inclusive','mixed') NOT NULL DEFAULT 'exclusive'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE sales_invoices SET tax_mode = 'inclusive' WHERE tax_mode = 'mixed'");
            DB::statement("ALTER TABLE sales_invoices MODIFY tax_mode ENUM('none','exclusive','inclusive') NOT NULL DEFAULT 'exclusive'");
        }

        if (Schema::hasColumn('sales_invoice_lines', 'tax_mode')) {
            Schema::table('sales_invoice_lines', function (Blueprint $table) {
                $table->dropColumn('tax_mode');
            });
        }
    }
};
