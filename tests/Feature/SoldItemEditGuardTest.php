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
 * تعديل القطعة متاح فقط لغير المباعة: القطعة المباعة تُحوَّل لتفاصيلها ولا يظهر زر التعديل.
 */
class SoldItemEditGuardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'si-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function item(string $status): JewelryItem
    {
        $category = ProductCategory::firstOrCreate(['code_prefix' => 'SE'], ['name' => 'ذهب', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => 'SE1'], ['name' => 'مستودع', 'type' => 'inventory']);

        return JewelryItem::create([
            'item_code' => 'SE-'.$status, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة', 'cost' => 100, 'sell_price' => 150, 'status' => $status, 'condition' => 'new',
        ]);
    }

    public function test_sold_item_cannot_be_edited_or_updated(): void
    {
        $admin = $this->admin();
        $sold = $this->item('sold');

        $this->actingAs($admin)->get(route('items.edit', $sold))->assertRedirect(route('items.show', $sold));
        $this->actingAs($admin)->put(route('items.update', $sold), ['sell_price' => 999])->assertRedirect(route('items.show', $sold));
        $this->assertSame(150.0, (float) $sold->fresh()->sell_price);

        $this->actingAs($admin)->get(route('items.show', $sold))->assertOk()->assertDontSee(route('items.edit', $sold), false);
    }

    public function test_unsold_item_keeps_its_edit_page_and_button(): void
    {
        $admin = $this->admin();
        $item = $this->item('in_stock');

        $this->actingAs($admin)->get(route('items.edit', $item))->assertOk();
        $this->actingAs($admin)->get(route('items.show', $item))->assertOk()->assertSee(route('items.edit', $item), false);
    }
}
