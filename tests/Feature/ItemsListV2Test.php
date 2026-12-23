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

/** قائمة القطع (V2): تقديم V2، أعداد التبويبات، الفلاتر، التكلفة/السعر حسب المساحة، الإجراءات الجماعية، الصلاحيات، وعدم المساس بـV1. */
class ItemsListV2Test extends TestCase
{
    use RefreshDatabase;

    protected function admin(): Account
    {
        $employee = Employee::factory()->create();
        $this->actingAsEmployeeAccount($employee, true);

        return Account::where('id', $employee->fresh()->account_id)->first();
    }

    protected function restricted(array $itemActions = ['view']): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'it-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'items', 'actions' => $itemActions]);

        return $account;
    }

    protected function cat(string $name = 'خواتم', string $prefix = 'GR'): ProductCategory
    {
        return ProductCategory::firstOrCreate(['code_prefix' => $prefix], ['name' => $name, 'is_active' => true]);
    }

    protected function item(string $code, string $status = 'in_stock', array $extra = []): JewelryItem
    {
        $wh = Warehouse::firstOrCreate(['code' => '90'], ['name' => 'المستودع الرئيسي', 'type' => 'inventory']);

        return JewelryItem::create($extra + [
            'item_code' => $code, 'category_id' => $this->cat()->id, 'warehouse_id' => $wh->id, 'name' => 'قطعة '.$code,
            'cost' => 600, 'sell_price' => 1000, 'status' => $status, 'condition' => 'new', 'karat' => '21', 'weight_g' => 5.5,
        ]);
    }

    protected function list(array $q = [], ?Account $user = null)
    {
        return $this->actingAs($user ?? $this->admin())->withUnencryptedCookie('ui_version', 'v2')->get(route('items.index', $q));
    }

    /** أكواد الصفوف المعروضة فعليًا (data-code) — الأكواد قد تظهر بمواضع أخرى بالغلاف (إشعارات/نشاط). */
    protected function codes($res): array
    {
        preg_match_all('/<tr class="lst-row[^>]*data-code="([^"]+)"/u', $res->getContent(), $m);

        return $m[1];
    }

    public function test_v2_view_is_served_with_tab_counts_and_no_new_button(): void
    {
        $this->item('IT-A');
        $this->item('IT-B', 'reserved');
        $this->item('IT-C', 'sold');
        $this->item('IT-D', 'damaged');
        $this->item('IT-E', 'missing');

        $res = $this->list()->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('IT-A')->assertSee('IT-E')
            ->assertSee('طباعة باركود')->assertSee('الحركات')->assertDontSee('قطعة جديدة');
        $html = $res->getContent();
        foreach ([['الكل', 5], ['متوفرة', 1], ['محجوزة', 1], ['مباعة', 1], ['أخرى', 2]] as [$label, $n]) {
            $this->assertMatchesRegularExpression('/'.$label.' <b>'.$n.'<\/b>/u', $html, "tab $label");
        }
    }

    public function test_v1_view_is_untouched_for_v1_users(): void
    {
        $this->item('IT-V1');
        $res = $this->actingAs($this->admin())->get(route('items.index'))->assertOk();
        $res->assertDontSee('lst-grid', false)->assertSee('IT-V1');
    }

    public function test_status_tabs_filter_rows_including_other(): void
    {
        $this->item('IT-A');
        $this->item('IT-B', 'reserved');
        $this->item('IT-C', 'sold');
        $this->item('IT-D', 'damaged');
        $admin = $this->admin();

        $this->assertSame(['IT-A'], $this->codes($this->list(['status' => 'in_stock'], $admin)));
        $this->assertSame(['IT-D'], $this->codes($this->list(['status' => 'other'], $admin)));
        $this->assertSame(['IT-C'], $this->codes($this->list(['status' => 'sold'], $admin)));
        $this->assertSame(['IT-B'], $this->codes($this->list(['status' => 'reserved'], $admin)));
    }

    public function test_filters_match_controller_params(): void
    {
        $this->item('IT-LIGHT', 'in_stock', ['weight_g' => 2, 'karat' => '18', 'condition' => 'used', 'extra_number' => 'X-777']);
        $this->item('IT-HEAVY', 'in_stock', ['weight_g' => 20, 'karat' => '24', 'cost' => 9000]);
        $admin = $this->admin();

        $this->assertSame(['IT-LIGHT'], $this->codes($this->list(['search' => 'X-777'], $admin)));
        $this->assertSame(['IT-HEAVY'], $this->codes($this->list(['karat' => '24'], $admin)));
        $this->assertSame(['IT-LIGHT'], $this->codes($this->list(['condition' => 'used'], $admin)));
        $this->assertSame(['IT-HEAVY'], $this->codes($this->list(['weight_min' => '10'], $admin)));
        $this->assertSame(['IT-LIGHT'], $this->codes($this->list(['weight_max' => '5'], $admin)));
        $this->assertSame(['IT-HEAVY', 'IT-LIGHT'], $this->codes($this->list(['sort' => 'item_code', 'direction' => 'asc'], $admin)));
        $this->list(['search' => 'لا-يوجد-أبدًا'], $admin)->assertSee('لا توجد قطع مطابقة');
    }

    public function test_price_column_follows_workspace_kind(): void
    {
        $this->item('IT-P');
        // مساحة الاختبار ليست «رئيسية» ⇒ تكلفة وبلا تغيير السعر
        $this->assertTrue(hide_sell_price());
        $html = $this->list(['status' => 'in_stock'])->assertOk()->getContent();
        $this->assertStringContainsString('التكلفة (ر.س)', $html);
        $this->assertStringNotContainsString('سعر البيع (ر.س)', $html);
        $this->assertStringContainsString('600.00', $html);
        $this->assertStringContainsString('CAN_PRICE = false', $html);
        $this->assertStringContainsString('(بالتكلفة)', $html);
    }

    public function test_price_range_filters_on_cost_when_sell_price_hidden(): void
    {
        $this->item('IT-CHEAP', 'in_stock', ['cost' => 100, 'sell_price' => 5000]);
        $this->item('IT-DEAR', 'in_stock', ['cost' => 8000, 'sell_price' => 100]);
        $admin = $this->admin();

        $this->assertSame(['IT-DEAR'], $this->codes($this->list(['price_min' => '1000'], $admin)));
    }

    public function test_restricted_employee_sees_only_permitted_actions(): void
    {
        $this->item('IT-R');
        $account = $this->restricted(['view']);
        Employee::where('account_id', $account->id)->first()->allowedWarehouses()->attach(Warehouse::firstOrFail()->id, ['workspace_id' => CurrentWorkspace::id()]);
        $res = $this->list([], $account)->assertOk();
        $html = $res->getContent();
        $this->assertSame(['IT-R'], $this->codes($res));
        $this->assertStringNotContainsString('id="bEdit"', $html);
        $this->assertStringNotContainsString('id="bImg"', $html);
        $this->assertStringNotContainsString('id="bPrint"', $html);
        $this->assertStringContainsString('CAN_CAT = false', $html);
        $this->assertStringContainsString('CAN_STORE = false', $html);
    }

    public function test_admin_gets_all_actions_and_bulk_routes_work(): void
    {
        $a = $this->item('IT-B1');
        $b = $this->item('IT-B2', 'sold');
        $cat2 = $this->cat('أساور', 'BR');
        $admin = $this->admin();

        $html = $this->list([], $admin)->assertOk()->getContent();
        foreach (['id="bEdit"', 'id="bImg"', 'id="bPrint"', 'id="bMov"', 'CAN_CAT = true', 'CAN_STORE = true'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        // الراوتات الجماعية الموجودة (تُستعمل من نوافذ القائمة)
        $this->actingAs($admin)->post(route('items.bulk.change-category'), ['item_ids' => [$a->id, $b->id], 'category_id' => $cat2->id])->assertRedirect();
        $this->assertSame($cat2->id, $a->fresh()->category_id);
        $this->actingAs($admin)->post(route('items.bulk.add-to-store'), ['item_ids' => [$a->id, $b->id]])->assertRedirect();
        $this->assertTrue((bool) $a->fresh()->show_in_store);
        $this->assertFalse((bool) $b->fresh()->show_in_store);
    }

    public function test_sold_item_row_has_no_edit_target(): void
    {
        $this->item('IT-SOLD', 'sold');
        $this->item('IT-OPEN');
        $html = $this->list()->assertOk()->getContent();
        preg_match_all('/<tr class="lst-row[^>]*>/u', $html, $m);
        $this->assertCount(2, $m[0]);
        $sold = collect($m[0])->first(fn ($t) => str_contains($t, 'data-code="IT-SOLD"'));
        $open = collect($m[0])->first(fn ($t) => str_contains($t, 'data-code="IT-OPEN"'));
        $this->assertStringNotContainsString('data-edit=', $sold);
        $this->assertStringNotContainsString('data-img=', $sold);
        $this->assertStringContainsString('data-edit=', $open);
    }
}
