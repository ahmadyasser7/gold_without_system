<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\Stocktake;
use App\Models\Warehouse;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** جرد المخزون بواجهة V2: القائمة، ورقة الجرد، ترحيل/إلغاء، الأزرار حسب الحالة والصلاحية. */
class StocktakesV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = [], bool $admin = true): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'sk-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'stocktakes', 'actions' => $actions]);
        }

        return $account;
    }

    private function v2(Account $u): static
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function sheet(string $status = 'draft'): Stocktake
    {
        $wh = Warehouse::create(['name' => 'المستودع', 'code' => 'S1', 'type' => 'inventory']);
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'GR', 'is_active' => true]);
        $item = JewelryItem::create(['item_code' => 'ST-1', 'category_id' => $cat->id, 'warehouse_id' => $wh->id, 'name' => 'خاتم الجرد', 'karat' => '18', 'weight_g' => 4.25, 'cost' => 100, 'sell_price' => 200, 'status' => 'in_stock', 'condition' => 'new']);
        $s = Stocktake::create(['stocktake_no' => Stocktake::nextNumber(), 'warehouse_id' => $wh->id, 'stocktake_date' => now()->toDateString(), 'status' => $status]);
        $s->lines()->create(['jewelry_item_id' => $item->id, 'found' => true]);

        return $s;
    }

    public function test_index_lists_sheets_with_tabs_and_compare_form(): void
    {
        $s = $this->sheet();
        $this->v2($this->user())->get(route('stocktakes.index'))->assertOk()
            ->assertSee('data-id="'.$s->id.'"', false)->assertSee('id="cf"', false)->assertSee('id="bNew"', false)->assertSee($s->stocktake_no);
    }

    public function test_index_empty_state(): void
    {
        $this->v2($this->user())->get(route('stocktakes.index'))->assertOk()->assertSee('لا توجد أوراق جرد بعد');
    }

    public function test_show_draft_has_post_cancel_add_and_lines(): void
    {
        $s = $this->sheet();
        $this->v2($this->user())->get(route('stocktakes.show', $s))->assertOk()
            ->assertSee('id="bPost"', false)->assertSee('id="bCancel"', false)->assertSee('id="bAdd"', false)->assertSee('id="adSearch"', false)->assertDontSee('data-add-items-widget', false)->assertSee('ST-1')->assertSee('خاتم الجرد');
        $this->v2($this->user())->get(route('stocktakes.show', [$s, 'q' => 'zzzz']))->assertOk()->assertSee('لا توجد قطع مطابقة للتصفية');
    }

    public function test_show_posted_hides_draft_actions_and_post_works(): void
    {
        $s = $this->sheet();
        $u = $this->user();
        $this->v2($u)->patch(route('stocktakes.post', $s))->assertRedirect(route('stocktakes.index'));
        $this->assertSame('posted', $s->refresh()->status);
        $this->v2($u)->get(route('stocktakes.show', $s))->assertOk()
            ->assertDontSee('id="bPost"', false)->assertDontSee('id="bCancel"', false)->assertDontSee('id="bAdd"', false)->assertSee('id="bPrint"', false);
    }

    public function test_permission_limited_employee_does_not_get_unpermitted_buttons(): void
    {
        $s = $this->sheet();
        $this->v2($this->user(['view'], false))->get(route('stocktakes.show', $s))->assertOk()
            ->assertDontSee('id="bPost"', false)->assertDontSee('id="bCancel"', false)->assertDontSee('id="bAdd"', false);
    }

    public function test_compare_page_is_native_v2_with_export_dialog(): void
    {
        $s = $this->sheet();
        $this->v2($this->user())->get(route('stocktakes.compare', ['ids' => [$s->id]]))->assertOk()
            ->assertSee('cmpv-stats', false)->assertSee('id="expDlg"', false)->assertSee('ST-1')->assertSee('القطع غير المسجلة')
            ->assertDontSee('data-open-export-modal', false);
    }

    public function test_print_preview_is_v2_styled_standalone(): void
    {
        $s = $this->sheet();
        $this->v2($this->user())->get(route('stocktakes.print', $s))->assertOk()
            ->assertSee('IBM Plex Sans Arabic', false)->assertSee('id="o-print"', false)->assertSee('ST-1')->assertDontSee('14532D', false)->assertDontSee('Tajawal', false);
    }

    public function test_create_page_renders_in_v2_for_both_modes(): void
    {
        $this->sheet();
        $this->v2($this->user())->get(route('stocktakes.create'))->assertOk()->assertSee('stc-seg', false)->assertSee('ورقة جرد جديدة')->assertSee('id="chosenBody"', false)->assertDontSee('data-stocktake-picker', false);
        $this->v2($this->user())->get(route('stocktakes.create', ['mode' => 'checklist']))->assertOk()->assertSee('id="allBody"', false)->assertSee('المتبقية')->assertDontSee('data-checklist', false);
    }

    public function test_create_store_posts_chosen_items(): void
    {
        $s = $this->sheet();
        $item = $s->lines()->first()->item;
        $this->v2($this->user())->post(route('stocktakes.store'), ['warehouse_id' => $s->warehouse_id, 'stocktake_date' => now()->toDateString(), 'item_ids' => [$item->id]])->assertRedirect();
        $this->assertSame(2, Stocktake::count());
    }
}
