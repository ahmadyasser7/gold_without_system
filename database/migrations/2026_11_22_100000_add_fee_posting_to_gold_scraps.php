<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مصنعية إتلاف الذهب تُرحَّل محاسبيًا: سند صرف (صندوق/بنك) أو قيد آجل على مورد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gold_scraps', function (Blueprint $table) {
            $table->string('fee_payment_type', 10)->nullable()->after('manufacturing_fee');
            $table->foreignId('fee_payment_voucher_id')->nullable()->after('fee_payment_type')->constrained('payment_vouchers')->nullOnDelete();
            $table->foreignId('fee_supplier_id')->nullable()->after('fee_payment_voucher_id')->constrained('suppliers')->nullOnDelete();
            $table->foreignId('fee_journal_entry_id')->nullable()->after('fee_supplier_id')->constrained('accounting_journal_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gold_scraps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fee_journal_entry_id');
            $table->dropConstrainedForeignId('fee_supplier_id');
            $table->dropConstrainedForeignId('fee_payment_voucher_id');
            $table->dropColumn('fee_payment_type');
        });
    }
};
