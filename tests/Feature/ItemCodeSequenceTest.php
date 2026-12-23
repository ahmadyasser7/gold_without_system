<?php

namespace Tests\Feature;

use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemCodeSequenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_item_does_not_reissue_a_used_code(): void
    {
        [$category, $warehouse] = $this->setUpCatalog();

        $first = $this->makeItem($category, $warehouse);
        $second = $this->makeItem($category, $warehouse);
        $third = $this->makeItem($category, $warehouse);

        $this->assertSame('W1RG000001', $first->item_code);
        $this->assertSame('W1RG000002', $second->item_code);
        $this->assertSame('W1RG000003', $third->item_code);

        // count()+1 كان يعيد هنا W1RG000003 (مستعمل) بعد حذف قطعة وسطى
        $first->delete();

        $this->assertSame('W1RG000004', JewelryItem::nextCode($category, $warehouse));
    }

    public function test_manual_codes_with_a_higher_sequence_are_skipped(): void
    {
        [$category, $warehouse] = $this->setUpCatalog();

        JewelryItem::create([
            'item_code' => 'MANUAL000010', 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة بكود يدوي', 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock', 'condition' => 'new',
        ]);

        $this->assertSame('W1RG000011', JewelryItem::nextCode($category, $warehouse));
    }

    public function test_first_code_starts_at_one(): void
    {
        [$category, $warehouse] = $this->setUpCatalog();

        $this->assertSame('W1RG000001', JewelryItem::nextCode($category, $warehouse));
    }

    private function setUpCatalog(): array
    {
        $category = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $warehouse = Warehouse::create(['name' => 'مستودع الاختبار', 'code' => 'W1', 'type' => 'inventory']);

        return [$category, $warehouse];
    }

    private function makeItem(ProductCategory $category, Warehouse $warehouse): JewelryItem
    {
        return JewelryItem::create([
            'item_code' => JewelryItem::nextCode($category, $warehouse),
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'قطعة',
            'cost' => 100,
            'sell_price' => 150,
            'status' => 'in_stock',
            'condition' => 'new',
        ]);
    }
}
