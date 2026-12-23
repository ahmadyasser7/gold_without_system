<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')
            || ! Schema::hasTable('accounting_accounts')
            || ! Schema::hasColumn('customers', 'payable_accounting_account_id')) {
            return;
        }

        $workspaceIds = DB::table('customers')
            ->whereNull('payable_accounting_account_id')
            ->distinct()
            ->pluck('workspace_id')
            ->filter()
            ->values();

        foreach ($workspaceIds as $workspaceId) {
            $this->provisionWorkspace((int) $workspaceId);
        }
    }

    private function provisionWorkspace(int $workspaceId): void
    {
        $group = DB::table('accounting_accounts')
            ->where('workspace_id', $workspaceId)
            ->where('code', '2203')
            ->first();

        if (! $group) {
            return;
        }

        $lastCode = DB::table('accounting_accounts')
            ->where('workspace_id', $workspaceId)
            ->where('parent_id', $group->id)
            ->orderByDesc('code')
            ->value('code');
        $nextSuffix = $lastCode ? ((int) substr((string) $lastCode, 4) + 1) : 1;

        $customers = DB::table('customers')
            ->where('workspace_id', $workspaceId)
            ->whereNull('payable_accounting_account_id')
            ->orderBy('id')
            ->get(['id', 'name']);

        foreach ($customers as $customer) {
            $accountId = DB::table('accounting_accounts')->insertGetId([
                'workspace_id' => $workspaceId,
                'parent_id' => $group->id,
                'code' => '2203'.str_pad((string) $nextSuffix, 4, '0', STR_PAD_LEFT),
                'name_ar' => $customer->name,
                'name_en' => null,
                'account_type' => $group->account_type,
                'normal_balance' => $group->normal_balance,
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

            $nextSuffix++;
        }
    }

    public function down(): void
    {
        // Data repair only; no rollback.
    }
};
