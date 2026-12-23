<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إرجاع سند قبض مُرحّل بسند صرف عكسي (مقابل `payment_vouchers.return_receipt_voucher_id` لإرجاع سند الصرف):
 * `return_payment_voucher_id` يربط سند القبض المُرجَع بسند الصرف العكسي الذي أنشأه الإرجاع، ويمنع تكراره (unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('receipt_vouchers', 'return_payment_voucher_id')) {
                $table->foreignId('return_payment_voucher_id')
                    ->nullable()
                    ->after('posted_at')
                    ->unique()
                    ->constrained('payment_vouchers')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('receipt_vouchers', 'returned_at')) {
                $table->dateTime('returned_at')->nullable()->after('return_payment_voucher_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('receipt_vouchers', function (Blueprint $table) {
            if (Schema::hasColumn('receipt_vouchers', 'return_payment_voucher_id')) {
                // المفتاح الأجنبي ثم الفهرس الفريد ثم العمود صراحةً: على SQLite يبقى الفهرس الفريد معلّقًا بعد حذف العمود
                // فيفشل التراجع، وعلى MySQL لا يُحذف الفهرس قبل المفتاح الأجنبي الذي يعتمد عليه.
                $table->dropForeign(['return_payment_voucher_id']);
                $table->dropUnique(['return_payment_voucher_id']);
                $table->dropColumn('return_payment_voucher_id');
            }

            if (Schema::hasColumn('receipt_vouchers', 'returned_at')) {
                $table->dropColumn('returned_at');
            }
        });
    }
};
