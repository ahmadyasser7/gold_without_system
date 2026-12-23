<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحات المخزون القرائية (أرصدة/حركة/دوران) على إطار التقارير V2. */
class StockReportsV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'sr-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function seedItem(): JewelryItem
    {
        $wh = Warehouse::create(['name' => 'مستودع التقارير', 'code' => 'R1', 'type' => 'inventory']);
        $cat = ProductCategory::create(['name' => 'أساور', 'code_prefix' => 'BR', 'is_active' => true]);
        $item = JewelryItem::create(['item_code' => 'SR-1', 'category_id' => $cat->id, 'warehouse_id' => $wh->id, 'name' => 'سوار الحركة', 'karat' => '21', 'weight_g' => 10, 'cost' => 500, 'sell_price' => 700, 'status' => 'in_stock', 'condition' => 'new']);
        ItemMovement::create(['jewelry_item_id' => $item->id, 'movement_type' => 'purchase_in', 'ref_no' => 'PI-9', 'party_name' => 'مورد', 'amount' => 500, 'moved_at' => now()]);
        ItemMovement::create(['jewelry_item_id' => $item->id, 'movement_type' => 'sale_out', 'ref_no' => 'SI-9', 'amount' => 700, 'moved_at' => now()]);

        return $item;
    }

    public function test_balances_page_lists_warehouse_and_category(): void
    {
        $this->seedItem();
        $this->v2()->get(route('reports.stock-balances'))->assertOk()->assertSee('أرصدة المخزون')->assertSee('مستودع التقارير')->assertSee('أساور');
    }

    public function test_movements_page_lists_movements_and_filters_by_type(): void
    {
        $this->seedItem();
        $this->v2()->get(route('reports.item-movements'))->assertOk()->assertSee('سوار الحركة')->assertSee('PI-9')->assertSee('SI-9');
        $this->v2()->get(route('reports.item-movements', ['type' => 'sale_out']))->assertOk()->assertSee('SI-9')->assertDontSee('PI-9');
    }

    public function test_turnover_page_counts_sold_pieces(): void
    {
        $this->seedItem();
        $this->v2()->get(route('reports.stock-turnover'))->assertOk()->assertSee('دوران المخزون')->assertSee('أساور')->assertSee('معدل الدوران');
    }
}
