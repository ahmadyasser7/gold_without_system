<?php

namespace Tests\Feature;

use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerPayoutPaymentMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_posted_legacy_payout_is_backfilled_as_one_completed_payment(): void
    {
        $migration = require database_path('migrations/2026_08_22_130000_create_customer_payout_payments_tables.php');
        Schema::disableForeignKeyConstraints();
        $migration->down();
        Schema::enableForeignKeyConstraints();

        $workspaceId = CurrentWorkspace::id();

        DB::table('cash_accounts')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'name' => 'Legacy cash',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_categories')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'name' => 'Legacy category',
            'code_prefix' => 'LGY',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('warehouses')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'name' => 'Legacy warehouse',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('jewelry_items')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'item_code' => 'LGY-9001',
            'category_id' => 9001,
            'warehouse_id' => 9001,
            'payout_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('customer_payouts')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'payout_no' => 'CP-2026-009001',
            'party_type' => 'customer',
            'payout_date' => '2026-08-22',
            'cash_account_id' => 9001,
            'total_amount' => 1150,
            'status' => 'posted',
            'posted_at' => '2026-08-22 12:00:00',
            'created_at' => '2026-08-22 12:00:00',
            'updated_at' => '2026-08-22 12:00:00',
        ]);
        DB::table('customer_payout_lines')->insert([
            'id' => 9001,
            'workspace_id' => $workspaceId,
            'customer_payout_id' => 9001,
            'jewelry_item_id' => 9001,
            'amount' => 1150,
            'cost_amount' => 1000,
            'sale_amount' => 1500,
            'profit_amount' => 500,
            'profit_share_percent' => 30,
            'profit_share_amount' => 150,
            'created_at' => '2026-08-22 12:00:00',
            'updated_at' => '2026-08-22 12:00:00',
        ]);

        $migration->up();
        $partialStatusMigration = require database_path('migrations/2026_08_22_140000_add_partial_to_jewelry_item_payout_status.php');
        $partialStatusMigration->up();

        $this->assertDatabaseHas('customer_payout_payments', [
            'customer_payout_id' => 9001,
            'payment_no' => 'CP-2026-009001-P01',
            'amount' => 1150,
            'status' => 'posted',
        ]);
        $this->assertDatabaseHas('customer_payout_payment_allocations', [
            'customer_payout_line_id' => 9001,
            'amount' => 1150,
            'cost_amount' => 1000,
            'profit_share_amount' => 150,
        ]);
        $this->assertDatabaseHas('jewelry_items', [
            'id' => 9001,
            'payout_status' => 'paid',
        ]);
    }
}
