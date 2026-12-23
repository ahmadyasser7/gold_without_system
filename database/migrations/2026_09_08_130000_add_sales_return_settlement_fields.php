<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_returns', function (Blueprint $table) {
            $table->string('settlement_type', 40)->nullable()->after('return_date');
            $table->foreignId('cash_account_id')->nullable()->after('settlement_type')
                ->constrained('cash_accounts')->restrictOnDelete();
            $table->decimal('deposit_reopened', 12, 2)->default(0)->after('cash_account_id');
            $table->decimal('commission_reversed', 12, 2)->default(0)->after('deposit_reopened');
        });

        Schema::table('commission_entries', function (Blueprint $table) {
            $table->decimal('reversed_amount', 12, 2)->default(0)->after('amount');
        });

        $this->removeUnusedCustomerPayableAccounts();
    }

    /**
     * الحساب الدائن للعميل يُنشأ عند أول التزام فعلي فقط. نحذف الحسابات الفارغة
     * التي أنشأتها المهاجرة السابقة، ونترك أي حساب عليه حركة تاريخية كما هو.
     */
    private function removeUnusedCustomerPayableAccounts(): void
    {
        $customers = DB::table('customers')
            ->whereNotNull('payable_accounting_account_id')
            ->get(['id', 'payable_accounting_account_id']);

        foreach ($customers as $customer) {
            $accountId = (int) $customer->payable_accounting_account_id;
            $isCustomerPayable = DB::table('accounting_accounts as account')
                ->join('accounting_accounts as parent', 'parent.id', '=', 'account.parent_id')
                ->where('account.id', $accountId)
                ->where('parent.code', '2203')
                ->exists();
            if (! $isCustomerPayable) {
                continue;
            }

            $hasJournalLines = DB::table('accounting_journal_entry_lines')
                ->where('accounting_account_id', $accountId)->exists();
            $hasOpeningLines = Schema::hasTable('opening_entry_lines')
                && DB::table('opening_entry_lines')->where('accounting_account_id', $accountId)->exists();

            if ($hasJournalLines || $hasOpeningLines) {
                continue;
            }

            DB::table('customers')->where('id', $customer->id)->update([
                'payable_accounting_account_id' => null,
                'updated_at' => now(),
            ]);

            try {
                DB::table('accounting_accounts')->where('id', $accountId)->delete();
            } catch (Throwable) {
                DB::table('customers')->where('id', $customer->id)->update([
                    'payable_accounting_account_id' => $accountId,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('commission_entries', function (Blueprint $table) {
            $table->dropColumn('reversed_amount');
        });

        Schema::table('sales_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_account_id');
            $table->dropColumn(['settlement_type', 'deposit_reopened', 'commission_reversed']);
        });
    }
};
