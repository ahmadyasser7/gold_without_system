<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }

        DB::transaction(function () {
            $hasWorkspace = Schema::hasColumn('accounting_accounts', 'workspace_id');
            $workspaceIds = $hasWorkspace
                ? DB::table('accounting_accounts')->distinct()->pluck('workspace_id')->all()
                : [null];

            foreach ($workspaceIds as $workspaceId) {
                $this->removeFixedCashTree($workspaceId, $hasWorkspace);
            }
        });
    }

    public function down(): void
    {
        //
    }

    private function removeFixedCashTree($workspaceId, bool $hasWorkspace): void
    {
        $childCodes = [
            '1207000201',
            '1207000202',
            '1207000203',
            '1207000701',
            '1207000702',
        ];

        $childIds = $this->accountsForCodes($childCodes, $workspaceId, $hasWorkspace)->pluck('id')->all();
        $deletableChildIds = collect($childIds)
            ->reject(fn ($id) => $this->hasJournalLines((int) $id))
            ->values()
            ->all();

        if ($deletableChildIds !== []) {
            $this->deleteCashAccountsForLedgerAccounts($deletableChildIds);
            DB::table('accounting_accounts')->whereIn('id', $deletableChildIds)->delete();
        }

        $this->deleteLegacyFixedCashAccounts($workspaceId, $hasWorkspace);

        $this->updateAccount('12070001', $workspaceId, $hasWorkspace, [
            'name_ar' => 'الصندوق الرئيسي',
            'is_group' => false,
            'allow_manual_entries' => true,
            'level' => 4,
            'sort_order' => 10,
        ]);

        if (! $this->accountHasChildren('12070002', $workspaceId, $hasWorkspace)) {
            $this->updateAccount('12070002', $workspaceId, $hasWorkspace, [
                'name_ar' => 'صندوق مبيعات المعرض',
                'is_group' => false,
                'allow_manual_entries' => true,
                'level' => 4,
                'sort_order' => 20,
            ]);
        }

        if (! $this->accountHasChildren('12070007', $workspaceId, $hasWorkspace)) {
            $this->updateAccount('12070007', $workspaceId, $hasWorkspace, [
                'name_ar' => 'صندوق مراقبة الشبكات السعودية',
                'is_group' => false,
                'allow_manual_entries' => true,
                'level' => 4,
                'sort_order' => 70,
            ]);
        }
    }

    private function accountsForCodes(array $codes, $workspaceId, bool $hasWorkspace)
    {
        return $this->scopeWorkspace(
            DB::table('accounting_accounts')->whereIn('code', $codes),
            $workspaceId,
            $hasWorkspace
        )->get(['id', 'code']);
    }

    private function updateAccount(string $code, $workspaceId, bool $hasWorkspace, array $values): void
    {
        $this->scopeWorkspace(
            DB::table('accounting_accounts')->where('code', $code),
            $workspaceId,
            $hasWorkspace
        )->update(array_merge($values, ['updated_at' => now()]));
    }

    private function accountHasChildren(string $code, $workspaceId, bool $hasWorkspace): bool
    {
        $account = $this->scopeWorkspace(
            DB::table('accounting_accounts')->where('code', $code),
            $workspaceId,
            $hasWorkspace
        )->first(['id']);

        if (! $account) {
            return false;
        }

        return DB::table('accounting_accounts')->where('parent_id', $account->id)->exists();
    }

    private function hasJournalLines(int $accountId): bool
    {
        return Schema::hasTable('accounting_journal_entry_lines')
            && DB::table('accounting_journal_entry_lines')->where('accounting_account_id', $accountId)->exists();
    }

    private function deleteLegacyFixedCashAccounts($workspaceId, bool $hasWorkspace): void
    {
        if (! Schema::hasTable('cash_accounts')) {
            return;
        }

        $ledgerIds = $this->accountsForCodes([
            '12070001',
            '1207000201',
            '1207000202',
            '1207000203',
            '1207000701',
            '1207000702',
        ], $workspaceId, $hasWorkspace)->pluck('id')->all();

        if ($ledgerIds === []) {
            return;
        }

        $this->deleteCashAccountsForLedgerAccounts($ledgerIds);
    }

    private function deleteCashAccountsForLedgerAccounts(array $ledgerIds): void
    {
        if (! Schema::hasTable('cash_accounts')) {
            return;
        }

        $cashAccountIds = DB::table('cash_accounts')->whereIn('ledger_account_id', $ledgerIds)->pluck('id')->all();

        foreach ($cashAccountIds as $cashAccountId) {
            if (! $this->cashAccountIsReferenced((int) $cashAccountId)) {
                DB::table('cash_accounts')->where('id', $cashAccountId)->delete();
            }
        }
    }

    private function cashAccountIsReferenced(int $cashAccountId): bool
    {
        $references = [
            ['receipt_vouchers', 'cash_account_id'],
            ['payment_vouchers', 'cash_account_id'],
            ['cash_transfers', 'from_cash_account_id'],
            ['cash_transfers', 'to_cash_account_id'],
            ['purchase_invoices', 'cash_account_id'],
            ['customer_payouts', 'cash_account_id'],
            ['offer_vouchers', 'cash_account_id'],
            ['sales_invoices', 'cash_account_id'],
            ['exhibition_expenses', 'cash_account_id'],
            ['exhibition_expense_payments', 'cash_account_id'],
            ['daily_closings', 'cash_account_id'],
            ['daily_closing_cash_snapshots', 'cash_account_id'],
            ['assets', 'cash_account_id'],
            ['customer_reservations', 'cash_account_id'],
            ['customer_reservation_refunds', 'cash_account_id'],
            ['customer_payout_payments', 'cash_account_id'],
            ['sales_returns', 'cash_account_id'],
            ['warehouses', 'default_cash_account_id'],
            ['warehouses', 'default_transfer_account_id'],
            ['warehouses', 'default_card_account_id'],
        ];

        foreach ($references as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                if (DB::table($table)->where($column, $cashAccountId)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    private function scopeWorkspace($query, $workspaceId, bool $hasWorkspace)
    {
        if (! $hasWorkspace) {
            return $query;
        }

        return $query->where('workspace_id', $workspaceId);
    }
};
