<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AiImageGeneration;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** سجل توليد الصور بالذكاء الاصطناعي بواجهة V2: العرض وتبويبات الحالة. */
class AiImagesV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(): static
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'ai-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function item(): JewelryItem
    {
        $wh = Warehouse::create(['name' => 'م', 'code' => 'A1', 'type' => 'inventory']);
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);

        return JewelryItem::create(['item_code' => 'AI-1', 'category_id' => $cat->id, 'warehouse_id' => $wh->id, 'name' => 'خاتم', 'cost' => 1, 'sell_price' => 2, 'status' => 'in_stock', 'condition' => 'new']);
    }

    public function test_empty_state_summary_and_rows_with_status_filter(): void
    {
        $this->v2()->get(route('ai-images.index'))->assertOk()->assertSee('لا توجد محاولات توليد بعد');
        $item = $this->item();
        $done = AiImageGeneration::create(['jewelry_item_id' => $item->id, 'status' => 'completed', 'generated_image_path' => 'items/ai.jpg']);
        AiImageGeneration::create(['jewelry_item_id' => $item->id, 'status' => 'failed']);

        $this->v2()->get(route('ai-images.index'))->assertOk()->assertSee('data-gen="'.$done->id.'"', false)->assertSee('مكتمل ومقبول')->assertSee('فشل')->assertSee('AI-1');
        $this->v2()->get(route('ai-images.index', ['status' => 'completed']))->assertOk()->assertSee('data-gen="'.$done->id.'"', false)->assertDontSee('>فشل</span>', false);
        $this->v2()->get(route('ai-images.index'))->assertSee('name="mode" value="replace"', false)->assertSee('name="mode" value="add"', false);
    }
}
