<?php

namespace Tests\Feature;

use App\Http\Controllers\PrintCardsController;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PrintCardsPreselectedItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_screen_opens_with_the_requested_items_in_the_given_order(): void
    {
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مخزن', 'code' => '01', 'type' => 'inventory']);
        $items = collect(['A1', 'A2', 'A3'])->map(fn ($code) => JewelryItem::create([
            'item_code' => $code, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة '.$code, 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]));

        $view = app(PrintCardsController::class)->index(Request::create('/', 'GET', [
            'item_ids' => [$items[2]->id, $items[0]->id, 99999, 'abc', $items[2]->id],
        ]));

        $selected = $view->getData()['preselectedItems'];
        $this->assertSame(['A3', 'A1'], $selected->pluck('item_code')->all());
        $this->assertSame('قطعة A3', $selected->first()['name']);
        $this->assertArrayHasKey('sell_price', $selected->first());
    }

    public function test_card_screen_without_items_starts_empty(): void
    {
        $view = app(PrintCardsController::class)->index(Request::create('/', 'GET'));

        $this->assertCount(0, $view->getData()['preselectedItems']);
    }
}
