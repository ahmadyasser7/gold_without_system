<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->foreignId('purchase_invoice_line_id')->nullable()->after('warehouse_id')
                ->constrained('purchase_invoice_lines')->nullOnDelete();
            $table->foreignId('offer_voucher_line_id')->nullable()->after('purchase_invoice_line_id')
                ->constrained('offer_voucher_lines')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jewelry_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_invoice_line_id');
            $table->dropConstrainedForeignId('offer_voucher_line_id');
        });
    }
};
