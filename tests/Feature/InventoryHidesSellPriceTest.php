<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * صفحات القطع وتقرير المخزون: «التكلفة» بدل «سعر البيع» (مساحات العمل عدا الرئيسية).
 */
class InventoryHidesSellPriceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'hs-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function item(): JewelryItem
    {
        $category = ProductCategory::create(['name' => 'خاتم', 'code_prefix' => 'R', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن', 'code' => '01', 'type' => 'inventory']);

        return JewelryItem::forceCreate([
            'item_code' => 'R0001', 'name' => 'خاتم تجربة', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'status' => 'in_stock', 'condition' => 'new', 'karat' => 21, 'weight_g' => 5, 'cost' => 1111.11, 'sell_price' => 2222.22,
            'workspace_id' => CurrentWorkspace::id(),
        ]);
    }

    public function test_items_pages_and_inventory_report_show_cost_not_sell_price(): void
    {
        $item = $this->item();
        $admin = $this->admin();

        $index = $this->actingAs($admin)->get(route('items.index'))->assertOk();
        $index->assertSee('1,111.11')->assertDontSee('2,222.22')->assertSee('قيمة المتوفر (التكلفة)')->assertDontSee('نطاق سعر البيع');

        $show = $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
        $show->assertSee('1,111.11')->assertDontSee('2,222.22');

        $report = $this->actingAs($admin)->get(route('reports.inventory'))->assertOk();
        $report->assertSee('1,111.11')->assertDontSee('2,222.22')->assertDontSee('قيمة البيع المتوقعة</p>', false)->assertDontSee('data-report-tab="issues"', false);

        $this->actingAs($admin)->get(route('reports.inventory.print'))->assertOk()->assertDontSee('2,222.22');
        $this->actingAs($admin)->get(route('reports.inventory.export'))->assertOk();
    }
}
