<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمة التصنيفات بواجهة V2: العرض والإضافة/التعديل (بما فيه التعطيل)/الحذف والأزرار حسب الصلاحية. */
class CategoriesV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = [], bool $admin = true): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'ct-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'categories', 'actions' => $actions]);
        }

        return $account;
    }

    private function v2(Account $u): static
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_index_renders_rows_and_counts(): void
    {
        $c = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        $this->v2($this->user())->get(route('categories.index'))->assertOk()
            ->assertSee('class="wh"', false)->assertSee('data-id="'.$c->id.'"', false)->assertSee('id="bNew"', false)->assertSee('خواتم');
    }

    public function test_store_update_deactivate_and_delete(): void
    {
        $u = $this->user();
        $this->v2($u)->post(route('categories.store'), ['name' => 'أساور', 'code_prefix' => 'br', 'tracking_mode' => 'serialized'])->assertRedirect(route('categories.index'));
        $c = ProductCategory::where('code_prefix', 'BR')->firstOrFail();

        $this->v2($u)->put(route('categories.update', $c), ['name' => 'أساور ذهب', 'code_prefix' => 'BR', 'tracking_mode' => 'weight_pool', 'karat' => 21, 'is_active' => '0'])->assertRedirect(route('categories.index'));
        $c->refresh();
        $this->assertFalse($c->is_active);
        $this->assertSame('weight_pool', $c->tracking_mode);
        $this->assertSame(21, $c->karat);

        $this->v2($u)->delete(route('categories.destroy', $c))->assertRedirect();
        $this->assertNull(ProductCategory::find($c->id));
    }

    public function test_weight_pool_requires_karat_and_category_with_items_cannot_be_deleted(): void
    {
        $u = $this->user();
        $this->v2($u)->from(route('categories.index'))->post(route('categories.store'), ['name' => 'ذهب', 'code_prefix' => 'GW', 'tracking_mode' => 'weight_pool'])->assertSessionHasErrors('karat');

        $c = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        $wh = Warehouse::create(['name' => 'م', 'code' => 'M1', 'type' => 'inventory']);
        JewelryItem::create(['item_code' => 'C-1', 'category_id' => $c->id, 'warehouse_id' => $wh->id, 'name' => 'ق', 'cost' => 1, 'sell_price' => 2, 'status' => 'in_stock', 'condition' => 'new']);
        $this->v2($u)->delete(route('categories.destroy', $c))->assertRedirect()->assertSessionHas('error');
        $this->assertNotNull(ProductCategory::find($c->id));
    }

    public function test_permission_limited_employee_does_not_get_unpermitted_buttons(): void
    {
        $this->v2($this->user(['view'], false))->get(route('categories.index'))->assertOk()
            ->assertDontSee('id="bNew"', false)->assertDontSee('id="bEdit"', false)->assertDontSee('id="bDel"', false);
    }
}
