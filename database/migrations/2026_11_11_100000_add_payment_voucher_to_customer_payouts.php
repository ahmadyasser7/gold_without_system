<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ربط سند الصرف العادي (payment_vouchers) بتسوية القطع المستحقة: الدفعة التي ينتجها السند لا تملك قيدًا
 * خاصًا بها (القيد هو قيد السند نفسه)، فتُوسَم بالسند المصدر بدل journal_entry_id (الفريد على الدفعات).
 * customer_payouts.payment_voucher_id يُوسَم به السند التلقائي الذي أُنشئ من سند صرف لقطع لم يكن لها سند.
 * أعمدة اختيارية لا تمس أي صف موجود.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['customer_payouts', 'customer_payout_payments'] as $table) {
            if (Schema::hasColumn($table, 'payment_voucher_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('payment_voucher_id')->nullable()->constrained('payment_vouchers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['customer_payout_payments', 'customer_payouts'] as $table) {
            if (Schema::hasColumn($table, 'payment_voucher_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropConstrainedForeignId('payment_voucher_id');
                });
            }
        }
    }
};
