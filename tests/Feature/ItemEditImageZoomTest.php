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

/** صفحة تعديل القطعة: صور القطعة قابلة للتكبير (زر + عارض داخل الصفحة). */
class ItemEditImageZoomTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_edit_images_open_in_a_zoom_viewer(): void
    {
        $warehouse = Warehouse::create(['name' => 'المخزن', 'code' => '01', 'type' => 'inventory']);
        $category = ProductCategory::create(['name' => 'ذهب', 'code_prefix' => 'G', 'is_active' => true]);
        $item = JewelryItem::create([
            'category_id' => $category->id,
            'item_code' => 'ITM-000001', 'warehouse_id' => $warehouse->id, 'weight_g' => 5, 'cost' => 100, 'sell_price' => 150, 'status' => 'in_stock',
        ]);
        $item->images()->create(['path' => 'items/a.jpg', 'sort_order' => 1]);
        $item->images()->create(['path' => 'items/b.jpg', 'sort_order' => 2]);

        $account = Account::create(['name' => 'مدير', 'email' => 'z-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        $html = $this->actingAs($account)->get(route('items.edit', $item))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-zoom-image='));
        $this->assertStringContainsString('data-item-image-viewer', $html);
    }
}
