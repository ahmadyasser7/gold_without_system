<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_returns', 'payment_voucher_id')) {
                $table->foreignId('payment_voucher_id')
                    ->nullable()
                    ->after('journal_entry_id')
                    ->unique()
                    ->constrained('payment_vouchers')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_returns', function (Blueprint $table) {
            if (Schema::hasColumn('sales_returns', 'payment_voucher_id')) {
                $table->dropConstrainedForeignId('payment_voucher_id');
            }
        });
    }
};
