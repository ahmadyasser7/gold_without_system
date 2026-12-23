<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jewelry_items MODIFY payout_status ENUM('unpaid', 'partial', 'paid') NULL");
        }

        DB::table('jewelry_items')
            ->where('payout_status', 'unpaid')
            ->orderBy('id')
            ->each(function ($item) {
                $paid = (float) DB::table('customer_payout_payment_allocations as allocations')
                    ->join('customer_payout_payments as payments', 'payments.id', '=', 'allocations.customer_payout_payment_id')
                    ->join('customer_payout_lines as lines', 'lines.id', '=', 'allocations.customer_payout_line_id')
                    ->where('lines.jewelry_item_id', $item->id)
                    ->where('payments.status', 'posted')
                    ->sum('allocations.amount');

                $due = (float) DB::table('customer_payout_lines')
                    ->where('jewelry_item_id', $item->id)
                    ->sum('amount');

                if ($paid > 0.001) {
                    DB::table('jewelry_items')->where('id', $item->id)->update([
                        'payout_status' => $due > 0 && $paid >= $due - 0.009 ? 'paid' : 'partial',
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('jewelry_items')->where('payout_status', 'partial')->update(['payout_status' => 'unpaid']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jewelry_items MODIFY payout_status ENUM('unpaid', 'paid') NULL");
        }
    }
};
