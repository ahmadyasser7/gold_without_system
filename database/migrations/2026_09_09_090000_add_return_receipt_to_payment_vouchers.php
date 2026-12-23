<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_vouchers', 'return_receipt_voucher_id')) {
                $table->foreignId('return_receipt_voucher_id')
                    ->nullable()
                    ->after('posted_at')
                    ->unique()
                    ->constrained('receipt_vouchers')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('payment_vouchers', 'returned_at')) {
                $table->dateTime('returned_at')->nullable()->after('return_receipt_voucher_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('payment_vouchers', 'return_receipt_voucher_id')) {
                $table->dropConstrainedForeignId('return_receipt_voucher_id');
            }

            if (Schema::hasColumn('payment_vouchers', 'returned_at')) {
                $table->dropColumn('returned_at');
            }
        });
    }
};
