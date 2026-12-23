<?php

namespace Tests\Feature;

use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemoveUnusedAccountSubtreesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_removes_the_requested_accounts_and_all_descendants_only(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $liabilities = $this->insertAccount($workspaceId, null, '2', 1);
        $other = $this->insertAccount($workspaceId, $liabilities, '2205', 2);
        $root2206 = $this->insertAccount($workspaceId, $liabilities, '2206', 2);
        $child2206 = $this->insertAccount($workspaceId, $root2206, '22060003', 3);
        $this->insertAccount($workspaceId, $child2206, '2206000301', 4);
        $root2207 = $this->insertAccount($workspaceId, $liabilities, '2207', 2);
        $this->insertAccount($workspaceId, $root2207, '22070004', 3);

        $expenses = $this->insertAccount($workspaceId, null, '5', 1);
        $root56 = $this->insertAccount($workspaceId, $expenses, '56', 2);
        $child56 = $this->insertAccount($workspaceId, $root56, '5601', 3);
        $this->insertAccount($workspaceId, $child56, '56010001', 4);

        $migration = require database_path('migrations/2026_08_25_120000_remove_unused_account_subtrees.php');
        $migration->up();

        $this->assertDatabaseMissing('accounting_accounts', ['code' => '2206']);
        $this->assertDatabaseMissing('accounting_accounts', ['code' => '2206000301']);
        $this->assertDatabaseMissing('accounting_accounts', ['code' => '2207']);
        $this->assertDatabaseMissing('accounting_accounts', ['code' => '22070004']);
        $this->assertDatabaseMissing('accounting_accounts', ['code' => '56']);
        $this->assertDatabaseMissing('accounting_accounts', ['code' => '56010001']);
        $this->assertDatabaseHas('accounting_accounts', ['id' => $other, 'code' => '2205']);
    }

    private function insertAccount(int $workspaceId, ?int $parentId, string $code, int $level): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => $parentId,
            'code' => $code,
            'name_ar' => $code,
            'account_type' => str_starts_with($code, '5') ? 'expense' : 'liability',
            'normal_balance' => str_starts_with($code, '5') ? 'debit' : 'credit',
            'is_group' => true,
            'is_system' => false,
            'allow_manual_entries' => false,
            'level' => $level,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
