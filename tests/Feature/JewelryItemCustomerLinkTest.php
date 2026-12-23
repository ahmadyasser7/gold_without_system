<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * قطعة قديمة مرتبطة بعميلها مباشرة (بدون سند عرض): تظهر في صفحة العميل وصفحة القطعة.
 */
class JewelryItemCustomerLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_legacy_item_shows_on_its_customer_and_links_back(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'li-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        $customer = Customer::create(['number' => 9101, 'name' => 'عميل القطع القديمة']);
        $category = ProductCategory::create(['name' => 'ساعة', 'code_prefix' => 'W', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'سجل أمانات', 'code' => 'CW', 'type' => 'offer']);
        $item = JewelryItem::create([
            'item_code' => 'CW00099999', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id, 'customer_id' => $customer->id,
            'name' => 'ساعة رولكس قديمة', 'weight_g' => 139.9, 'cost' => 20000, 'status' => 'sold', 'condition' => 'used', 'payout_status' => 'paid',
        ]);

        $this->actingAs($account)->get(route('customers.show', $customer))
            ->assertOk()->assertSee('customer-legacy-items', false)->assertSee('CW00099999')->assertSee('ساعة رولكس قديمة')->assertSee('20,000.00');

        $this->actingAs($account)->get(route('items.show', $item))
            ->assertOk()->assertSee('item-customer-link', false)->assertSee('#9101');

        $other = Customer::create(['number' => 9102, 'name' => 'عميل بلا قطع']);
        $this->actingAs($account)->get(route('customers.show', $other))->assertOk()->assertDontSee('customer-legacy-items', false);
    }
}
