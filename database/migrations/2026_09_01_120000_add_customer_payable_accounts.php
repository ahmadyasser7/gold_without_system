<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('payable_accounting_account_id')->nullable()->after('accounting_account_id')
                ->constrained('accounting_accounts')->nullOnDelete();
        });

        $workspaceIds = DB::table('accounting_accounts')->distinct()->pluck('workspace_id')
            ->merge(DB::table('customers')->distinct()->pluck('workspace_id'))
            ->filter()
            ->unique();

        foreach ($workspaceIds as $workspaceId) {
            $this->provisionWorkspaceCustomerPayables((int) $workspaceId);
        }
    }

    private function provisionWorkspaceCustomerPayables(int $workspaceId): void
    {
        $group = DB::table('accounting_accounts')
            ->where('workspace_id', $workspaceId)
            ->where('code', '2203')
            ->first();

        if (! $group) {
            $parent = DB::table('accounting_accounts')
                ->where('workspace_id', $workspaceId)
                ->where('code', '22')
                ->first();

            if (! $parent) {
                return;
            }

            $groupId = DB::table('accounting_accounts')->insertGetId([
                'workspace_id' => $workspaceId,
                'parent_id' => $parent->id,
                'code' => '2203',
                'name_ar' => 'دائنون',
                'name_en' => null,
                'account_type' => 'liability',
                'normal_balance' => 'credit',
                'is_group' => true,
                'is_system' => false,
                'allow_manual_entries' => false,
                'level' => ((int) $parent->level) + 1,
                'sort_order' => 30,
                'is_active' => true,
                'notes' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $group = DB::table('accounting_accounts')->where('id', $groupId)->first();
        }

        DB::table('accounting_accounts')->where('id', $group->id)->update([
            'name_ar' => 'دائنون',
            'account_type' => 'liability',
            'normal_balance' => 'credit',
            'is_group' => true,
            'allow_manual_entries' => false,
            'is_active' => true,
            'updated_at' => now(),
        ]);

        $lastCode = DB::table('accounting_accounts')
            ->where('workspace_id', $workspaceId)
            ->where('parent_id', $group->id)
            ->orderByDesc('code')
            ->value('code');
        $nextSuffix = $lastCode ? ((int) substr($lastCode, 4) + 1) : 1;

        $customers = DB::table('customers')
            ->where('workspace_id', $workspaceId)
            ->whereNull('payable_accounting_account_id')
            ->orderBy('id')
            ->get(['id', 'name', 'accounting_account_id']);

        $payableByCustomer = [];
        foreach ($customers as $customer) {
            $accountId = DB::table('accounting_accounts')->insertGetId([
                'workspace_id' => $workspaceId,
                'parent_id' => $group->id,
                'code' => '2203'.str_pad((string) $nextSuffix, 4, '0', STR_PAD_LEFT),
                'name_ar' => $customer->name,
                'name_en' => null,
                'account_type' => 'liability',
                'normal_balance' => 'credit',
                'is_group' => false,
                'is_system' => false,
                'allow_manual_entries' => true,
                'level' => ((int) $group->level) + 1,
                'sort_order' => $nextSuffix,
                'is_active' => true,
                'notes' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('customers')->where('id', $customer->id)->update([
                'payable_accounting_account_id' => $accountId,
                'updated_at' => now(),
            ]);

            $payableByCustomer[(int) $customer->id] = [
                'payable' => $accountId,
                'receivable' => $customer->accounting_account_id ? (int) $customer->accounting_account_id : null,
            ];
            $nextSuffix++;
        }

        $legacyOfferLiabilityIds = DB::table('warehouses')
            ->where('workspace_id', $workspaceId)
            ->whereNotNull('offer_liability_customer_account_id')
            ->pluck('offer_liability_customer_account_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        foreach ($payableByCustomer as $customerId => $accounts) {
            $this->moveCustomerPurchaseLines($workspaceId, $customerId, $accounts['receivable'], $accounts['payable']);
            $this->moveTaggedOfferLines($workspaceId, $customerId, $accounts['payable'], $legacyOfferLiabilityIds);
            $this->moveOfferDocumentLines($workspaceId, $customerId, $accounts['payable'], $legacyOfferLiabilityIds);
            $this->removeUnusedReceivableAccount($workspaceId, $customerId, $accounts['receivable']);
        }
    }

    private function moveCustomerPurchaseLines(
        int $workspaceId,
        int $customerId,
        ?int $receivableAccountId,
        int $payableAccountId,
    ): void {
        if (! $receivableAccountId) {
            return;
        }

        $lineIds = DB::table('accounting_journal_entry_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.workspace_id', $workspaceId)
            ->whereIn('e.source_type', ['purchase_invoice', 'purchase_return'])
            ->where('l.party_type', 'customer')
            ->where('l.party_id', $customerId)
            ->where('l.accounting_account_id', $receivableAccountId)
            ->pluck('l.id');

        DB::table('accounting_journal_entry_lines')->whereIn('id', $lineIds)->update([
            'accounting_account_id' => $payableAccountId,
            'updated_at' => now(),
        ]);
    }

    private function moveTaggedOfferLines(
        int $workspaceId,
        int $customerId,
        int $payableAccountId,
        array $legacyAccountIds,
    ): void {
        if ($legacyAccountIds === []) {
            return;
        }

        $lineIds = DB::table('accounting_journal_entry_lines as l')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.workspace_id', $workspaceId)
            ->where('l.party_type', 'customer')
            ->where('l.party_id', $customerId)
            ->whereIn('l.accounting_account_id', $legacyAccountIds)
            ->pluck('l.id');

        DB::table('accounting_journal_entry_lines')->whereIn('id', $lineIds)->update([
            'accounting_account_id' => $payableAccountId,
            'updated_at' => now(),
        ]);
    }

    private function moveOfferDocumentLines(
        int $workspaceId,
        int $customerId,
        int $payableAccountId,
        array $legacyAccountIds,
    ): void {
        if ($legacyAccountIds === []) {
            return;
        }

        $voucherEntryIds = DB::table('accounting_journal_entries as e')
            ->join('offer_vouchers as v', function ($join) {
                $join->on('v.id', '=', 'e.source_id')->where('e.source_type', 'offer_voucher');
            })
            ->where('e.workspace_id', $workspaceId)
            ->where('v.party_type', 'customer')
            ->where('v.customer_id', $customerId)
            ->where('v.payment_timing', 'deferred')
            ->pluck('e.id');

        DB::table('accounting_journal_entry_lines')
            ->whereIn('journal_entry_id', $voucherEntryIds)
            ->whereIn('accounting_account_id', $legacyAccountIds)
            ->where('credit', '>', 0)
            ->update([
                'accounting_account_id' => $payableAccountId,
                'party_type' => 'customer',
                'party_id' => $customerId,
                'updated_at' => now(),
            ]);

        $returnEntryIds = DB::table('accounting_journal_entries as e')
            ->join('offer_returns as r', function ($join) {
                $join->on('r.id', '=', 'e.source_id')->where('e.source_type', 'offer_return');
            })
            ->join('offer_vouchers as v', 'v.id', '=', 'r.offer_voucher_id')
            ->where('e.workspace_id', $workspaceId)
            ->where('v.party_type', 'customer')
            ->where('v.customer_id', $customerId)
            ->pluck('e.id');

        DB::table('accounting_journal_entry_lines')
            ->whereIn('journal_entry_id', $returnEntryIds)
            ->whereIn('accounting_account_id', $legacyAccountIds)
            ->where('debit', '>', 0)
            ->update([
                'accounting_account_id' => $payableAccountId,
                'party_type' => 'customer',
                'party_id' => $customerId,
                'updated_at' => now(),
            ]);
    }

    private function removeUnusedReceivableAccount(int $workspaceId, int $customerId, ?int $accountId): void
    {
        if (! $accountId
            || DB::table('accounting_journal_entry_lines')->where('accounting_account_id', $accountId)->exists()
            || DB::table('opening_entry_lines')->where('accounting_account_id', $accountId)->exists()) {
            return;
        }

        $usedByAnotherCustomer = DB::table('customers')
            ->where('workspace_id', $workspaceId)
            ->where('id', '!=', $customerId)
            ->where(function ($query) use ($accountId) {
                $query->where('accounting_account_id', $accountId)
                    ->orWhere('payable_accounting_account_id', $accountId);
            })
            ->exists();
        $usedBySupplier = DB::table('suppliers')
            ->where('workspace_id', $workspaceId)
            ->where('accounting_account_id', $accountId)
            ->exists();

        if ($usedByAnotherCustomer || $usedBySupplier) {
            return;
        }

        DB::table('customers')->where('id', $customerId)->update([
            'accounting_account_id' => null,
            'updated_at' => now(),
        ]);
        try {
            DB::table('accounting_accounts')->where('id', $accountId)->delete();
        } catch (\Throwable) {
            // لو كان الحساب مربوطًا بإعداد جانبي غير قيود اليومية، نُبقي الربط بدل تعطيل الترحيل.
            DB::table('customers')->where('id', $customerId)->update([
                'accounting_account_id' => $accountId,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payable_accounting_account_id');
        });
    }
};
