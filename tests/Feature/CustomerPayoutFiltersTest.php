<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerPayoutController;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerPayoutFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_payouts_can_be_filtered_by_party_date_cash_amount_and_item(): void
    {
        [$customerPayoutId, $supplierPayoutId] = $this->seedPayouts();
        $employee = Employee::factory()->create(['is_admin' => true]);
        $this->actingAs($employee);

        $this->assertOnlyPayout(['q' => 'أحمد'], $customerPayoutId);
        $this->assertOnlyPayout(['party_type' => 'supplier'], $supplierPayoutId);
        $this->assertOnlyPayout(['date_from' => '2026-08-15'], $supplierPayoutId);
        $this->assertOnlyPayout(['cash_account_id' => 9102], $supplierPayoutId);
        $this->assertOnlyPayout(['amount_min' => 1000, 'amount_max' => 2000], $supplierPayoutId);
        $this->assertOnlyPayout(['item_q' => 'EX-A'], $customerPayoutId);
    }

    private function assertOnlyPayout(array $filters, int $expectedId): void
    {
        $request = Request::create('/customer-payouts', 'GET', $filters);
        $view = app(CustomerPayoutController::class)->index($request);
        $payouts = $view->getData()['payouts'];

        $this->assertSame([$expectedId], $payouts->getCollection()->pluck('id')->all());
    }

    private function seedPayouts(): array
    {
        $workspaceId = CurrentWorkspace::id();
        $now = now();

        DB::table('customers')->insert([
            'id' => 9101, 'workspace_id' => $workspaceId, 'number' => 101, 'name' => 'أحمد العميل',
            'address' => '', 'commercial_register' => '', 'tax_number' => '', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('suppliers')->insert([
            'id' => 9102, 'workspace_id' => $workspaceId, 'number' => 202, 'name' => 'سارة المورد',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('cash_accounts')->insert([
            ['id' => 9101, 'workspace_id' => $workspaceId, 'name' => 'الصندوق الأول', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9102, 'workspace_id' => $workspaceId, 'name' => 'الصندوق الثاني', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('product_categories')->insert([
            'id' => 9101, 'workspace_id' => $workspaceId, 'name' => 'اختبار', 'code_prefix' => 'TF', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('warehouses')->insert([
            'id' => 9101, 'workspace_id' => $workspaceId, 'name' => 'مخزن اختبار', 'code' => '91', 'type' => 'inventory', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('jewelry_items')->insert([
            ['id' => 9101, 'workspace_id' => $workspaceId, 'item_code' => 'ITEM-A', 'extra_number' => 'EX-A', 'category_id' => 9101, 'warehouse_id' => 9101, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9102, 'workspace_id' => $workspaceId, 'item_code' => 'ITEM-B', 'extra_number' => 'EX-B', 'category_id' => 9101, 'warehouse_id' => 9101, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('customer_payouts')->insert([
            ['id' => 9101, 'workspace_id' => $workspaceId, 'payout_no' => 'CP-2026-000101', 'party_type' => 'customer', 'customer_id' => 9101, 'supplier_id' => null, 'payout_date' => '2026-08-01', 'cash_account_id' => 9101, 'total_amount' => 500, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9102, 'workspace_id' => $workspaceId, 'payout_no' => 'CP-2026-000202', 'party_type' => 'supplier', 'customer_id' => null, 'supplier_id' => 9102, 'payout_date' => '2026-08-20', 'cash_account_id' => 9102, 'total_amount' => 1500, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('customer_payout_lines')->insert([
            ['workspace_id' => $workspaceId, 'customer_payout_id' => 9101, 'jewelry_item_id' => 9101, 'amount' => 500, 'created_at' => $now, 'updated_at' => $now],
            ['workspace_id' => $workspaceId, 'customer_payout_id' => 9102, 'jewelry_item_id' => 9102, 'amount' => 1500, 'created_at' => $now, 'updated_at' => $now],
        ]);

        return [9101, 9102];
    }
}
