<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Stocktake;
use App\Models\StocktakeLine;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StocktakeChecklistViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_checklist_mode_show_print_and_export_open(): void
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'stk-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $this->actingAs($account);

        $category = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'المخزن', 'code' => 'W1', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'W1RG000001', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'خاتم', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new', 'karat' => 21,
        ]);
        $stocktake = Stocktake::create([
            'stocktake_no' => Stocktake::nextNumber(), 'warehouse_id' => $warehouse->id,
            'stocktake_date' => now()->toDateString(), 'status' => 'draft',
        ]);
        StocktakeLine::create(['stocktake_id' => $stocktake->id, 'jewelry_item_id' => $item->id, 'found' => true]);

        $this->get(route('stocktakes.create', ['mode' => 'checklist']))->assertOk();
        $this->get(route('stocktakes.show', $stocktake))->assertOk()->assertSee('W1RG000001');
        $this->get(route('stocktakes.show', [$stocktake, 'karat' => 18]))->assertOk()->assertDontSee('W1RG000001');
        $this->get(route('stocktakes.print', $stocktake))->assertOk()->assertSee('W1RG000001');
        $this->get(route('stocktakes.export', $stocktake))->assertOk();
    }
}
