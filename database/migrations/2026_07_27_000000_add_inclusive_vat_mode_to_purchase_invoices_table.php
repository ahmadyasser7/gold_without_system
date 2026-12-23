<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE purchase_invoices MODIFY tax_mode ENUM('no_tax', 'vat_15', 'vat_15_inclusive') NOT NULL DEFAULT 'vat_15'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE purchase_invoices MODIFY tax_mode ENUM('no_tax', 'vat_15') NOT NULL DEFAULT 'vat_15'");
        }
    }
};
