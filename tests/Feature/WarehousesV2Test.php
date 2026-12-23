<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمة المستودعات بواجهة V2: العرض والحسابات المرتبطة والإضافة/التعديل/الحذف والأزرار حسب الصلاحية. */
class WarehousesV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = [], bool $admin = true): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'wh-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'warehouses', 'actions' => $actions]);
        }

        return $account;
    }

    private function v2(Account $u): static
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function acc(string $code, string $name, string $type, string $normal): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(['code' => $code], ['name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal, 'is_group' => false, 'is_active' => true]);
    }

    private function warehouse(string $code = 'M1'): Warehouse
    {
        return Warehouse::create([
            'name' => 'المستودع '.$code, 'code' => $code, 'type' => 'inventory',
            'inventory_account_id' => $this->acc('1301', 'مخزون', 'asset', 'debit')->id,
            'revenue_account_id' => $this->acc('4101', 'إيراد', 'revenue', 'credit')->id,
            'cost_of_sales_account_id' => $this->acc('5101', 'تكلفة', 'cost_of_sales', 'debit')->id,
        ]);
    }

    public function test_index_renders_rows_linked_account_codes_and_counts(): void
    {
        $w = $this->warehouse();
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        JewelryItem::create(['item_code' => 'W-1', 'category_id' => $cat->id, 'warehouse_id' => $w->id, 'name' => 'ق', 'cost' => 1, 'sell_price' => 2, 'status' => 'in_stock', 'condition' => 'new']);

        $this->v2($this->user())->get(route('warehouses.index'))->assertOk()
            ->assertSee('class="wh"', false)->assertSee('id="bNew"', false)->assertSee('id="bEdit"', false)->assertSee('id="bDel"', false)
            ->assertSee('data-id="'.$w->id.'"', false)->assertSee('wh-code', false)->assertSee('1301', false)->assertSee('4101', false)->assertSee('5101', false);
    }

    public function test_store_update_and_delete_through_existing_routes(): void
    {
        $u = $this->user();
        $inv = $this->acc('1301', 'مخزون', 'asset', 'debit');
        $this->v2($u)->post(route('warehouses.store'), ['name' => 'جديد', 'code' => 'N1', 'type' => 'inventory', 'inventory_account_id' => $inv->id])
            ->assertRedirect(route('warehouses.index'));
        $w = Warehouse::where('code', 'N1')->firstOrFail();

        $this->v2($u)->put(route('warehouses.update', $w), ['name' => 'معدّل', 'code' => 'N1', 'type' => 'inventory', 'inventory_account_id' => $inv->id])
            ->assertRedirect(route('warehouses.index'));
        $this->assertSame('معدّل', $w->refresh()->name);

        $this->v2($u)->delete(route('warehouses.destroy', $w))->assertRedirect();
        $this->assertNull(Warehouse::find($w->id));
    }

    public function test_cannot_delete_warehouse_with_items_and_edit_query_opens_dialog_data(): void
    {
        $w = $this->warehouse();
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        JewelryItem::create(['item_code' => 'W-2', 'category_id' => $cat->id, 'warehouse_id' => $w->id, 'name' => 'ق', 'cost' => 1, 'sell_price' => 2, 'status' => 'in_stock', 'condition' => 'new']);

        $this->v2($this->user())->delete(route('warehouses.destroy', $w))->assertRedirect()->assertSessionHas('error');
        $this->assertNotNull(Warehouse::find($w->id));
        $this->v2($this->user())->get(route('warehouses.index', ['edit' => $w->id]))->assertOk()->assertSee('EDIT_ID = '.$w->id.',', false);
    }

    public function test_permission_limited_employee_does_not_get_unpermitted_buttons(): void
    {
        $this->warehouse();
        $this->v2($this->user(['view'], false))->get(route('warehouses.index'))->assertOk()
            ->assertDontSee('id="bNew"', false)->assertDontSee('id="bEdit"', false)->assertDontSee('id="bDel"', false);
    }

    public function test_validation_failure_returns_errors_for_reopening_dialog(): void
    {
        $this->v2($this->user())->from(route('warehouses.index'))->post(route('warehouses.store'), ['name' => '', 'code' => '', 'type' => 'inventory'])
            ->assertSessionHasErrors(['name', 'code']);
    }
}
