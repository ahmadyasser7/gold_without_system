<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_payout_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_payout_id')->constrained('customer_payouts')->cascadeOnDelete();
            $table->string('payment_no')->unique();
            $table->date('payment_date');
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['draft', 'posted', 'canceled'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('accounting_journal_entries')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_payout_id', 'status']);
        });

        Schema::create('customer_payout_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_payout_payment_id');
            $table->unsignedBigInteger('customer_payout_line_id');
            $table->decimal('amount', 12, 2);
            $table->decimal('cost_amount', 12, 2)->default(0);
            $table->decimal('profit_share_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['customer_payout_payment_id', 'customer_payout_line_id'], 'cp_payment_line_unique');
            $table->foreign('customer_payout_payment_id', 'cp_alloc_payment_fk')->references('id')->on('customer_payout_payments')->cascadeOnDelete();
            $table->foreign('customer_payout_line_id', 'cp_alloc_line_fk')->references('id')->on('customer_payout_lines')->cascadeOnDelete();
        });

        $now = now();

        DB::table('customer_payouts')
            ->where('status', 'posted')
            ->orderBy('id')
            ->each(function ($payout) use ($now) {
                $paymentId = DB::table('customer_payout_payments')->insertGetId([
                    'customer_payout_id' => $payout->id,
                    'payment_no' => $payout->payout_no.'-P01',
                    'payment_date' => $payout->payout_date,
                    'cash_account_id' => $payout->cash_account_id,
                    'amount' => $payout->total_amount,
                    'status' => 'posted',
                    'notes' => null,
                    'created_by_employee_id' => $payout->created_by_employee_id,
                    'posted_at' => $payout->posted_at,
                    'journal_entry_id' => $payout->journal_entry_id,
                    'created_at' => $payout->created_at ?? $now,
                    'updated_at' => $payout->updated_at ?? $now,
                ]);

                DB::table('customer_payout_lines')
                    ->where('customer_payout_id', $payout->id)
                    ->orderBy('id')
                    ->each(function ($line) use ($paymentId, $now) {
                        $costAmount = $line->cost_amount === null
                            ? (float) $line->amount
                            : (float) $line->cost_amount;
                        $profitShareAmount = (float) ($line->profit_share_amount ?? 0);

                        DB::table('customer_payout_payment_allocations')->insert([
                            'customer_payout_payment_id' => $paymentId,
                            'customer_payout_line_id' => $line->id,
                            'amount' => $line->amount,
                            'cost_amount' => $costAmount,
                            'profit_share_amount' => $profitShareAmount,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    });
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payout_payment_allocations');
        Schema::dropIfExists('customer_payout_payments');
    }
};
