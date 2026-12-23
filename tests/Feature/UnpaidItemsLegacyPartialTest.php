<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutPayment;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * قطعة قديمة (بدون سند عرض) على سند صرف مرحّل ودفعته جزئية: تظهر في «قطع مستحقة الدفع» بالمتبقي فقط،
 * والقطعة المسدَّدة بالكامل لا تظهر.
 */
class UnpaidItemsLegacyPartialTest extends TestCase
{
    use RefreshDatabase;

    private function item(Customer $customer, Warehouse $warehouse, ProductCategory $category, string $code, float $cost, string $payoutStatus): JewelryItem
    {
        return JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'customer_id' => $customer->id,
            'name' => 'ساعة '.$code, 'cost' => $cost, 'status' => 'sold', 'condition' => 'used', 'payout_status' => $payoutStatus,
        ]);
    }

    public function test_legacy_partially_paid_item_shows_with_remaining_and_fully_paid_does_not(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'ul-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        $customer = Customer::create(['number' => 9301, 'name' => 'عميلة جزئية']);
        $category = ProductCategory::create(['name' => 'ساعة', 'code_prefix' => 'W', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'سجل أمانات', 'code' => 'CW', 'type' => 'offer']);
        $cash = CashAccount::create(['name' => 'صندوق المعرض', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);

        $partial = $this->item($customer, $warehouse, $category, 'CW-PART', 13000, 'partial');
        $paid = $this->item($customer, $warehouse, $category, 'CW-PAID', 5000, 'paid');

        $payout = CustomerPayout::create([
            'payout_no' => 'CP-TEST-000001', 'party_type' => 'customer', 'customer_id' => $customer->id, 'payout_date' => now()->toDateString(),
            'cash_account_id' => $cash->id, 'total_amount' => 18000, 'status' => 'posted', 'posted_at' => now(), 'created_by_employee_id' => $employee->id,
        ]);
        $partLine = $payout->lines()->create(['jewelry_item_id' => $partial->id, 'amount' => 13000]);
        $paidLine = $payout->lines()->create(['jewelry_item_id' => $paid->id, 'amount' => 5000]);
        $payment = CustomerPayoutPayment::create([
            'customer_payout_id' => $payout->id, 'payment_no' => 'CP-TEST-000001-P01', 'payment_date' => now()->toDateString(),
            'cash_account_id' => $cash->id, 'amount' => 8000, 'status' => 'posted', 'posted_at' => now(), 'created_by_employee_id' => $employee->id,
        ]);
        DB::table('customer_payout_payment_allocations')->insert([
            ['customer_payout_payment_id' => $payment->id, 'customer_payout_line_id' => $partLine->id, 'amount' => 3000, 'cost_amount' => 3000, 'profit_share_amount' => 0, 'workspace_id' => CurrentWorkspace::id(), 'created_at' => now(), 'updated_at' => now()],
            ['customer_payout_payment_id' => $payment->id, 'customer_payout_line_id' => $paidLine->id, 'amount' => 5000, 'cost_amount' => 5000, 'profit_share_amount' => 0, 'workspace_id' => CurrentWorkspace::id(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($account)->get(route('unpaid-items.index'))
            ->assertOk()
            ->assertSee('CW-PART')
            ->assertSee('10,000.00')
            ->assertSee('قطعة قديمة')
            ->assertSee('legacy-payout-link', false)
            ->assertSee('CP-TEST-000001')
            ->assertDontSee('CW-PAID');
    }
}
