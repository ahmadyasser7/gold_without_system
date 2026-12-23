<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\DocumentEditFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * «مستودع الذهب الافتراضي» (الإعدادات ← المميزات): يُختار مسبقًا في أسطر الذهب بالوزن بفاتورة البيع وسند العرض وفاتورة الشراء.
 */
class DefaultWeightWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $gold;

    private Warehouse $other;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'dw-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'settings_general', 'actions' => ['view', 'edit']]);

        return $account;
    }

    private function seedWeightWorkspace(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $this->gold = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $this->other = Warehouse::create(['name' => 'مستودع آخر', 'code' => 'G2', 'type' => 'inventory']);
        ProductCategory::create(['name' => '18', 'code_prefix' => 'G18', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 18]);
    }

    public function test_none_by_default_and_the_page_saves_and_clears_it_without_touching_other_keys(): void
    {
        $this->seedWeightWorkspace();
        $admin = $this->admin();
        $this->assertNull(DocumentEditFeatures::defaultWeightWarehouseId());

        $this->actingAs($admin)->get(route('settings.features'))->assertOk()->assertSee('مستودع الذهب الافتراضي')->assertSee('default-weight-warehouse', false);

        $this->actingAs($admin)->put(route('settings.features.update'), [
            'default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => (string) $this->gold->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->gold->id, DocumentEditFeatures::defaultWeightWarehouseId());

        // صفحة قديمة بلا الحقل لا تمسحه
        $this->actingAs($admin)->put(route('settings.features.update'), ['offer_posted_edit' => '0']);
        $this->assertSame($this->gold->id, DocumentEditFeatures::defaultWeightWarehouseId());

        // الحاضر بلا اختيار يمسحه
        $this->actingAs($admin)->put(route('settings.features.update'), ['default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => '']);
        $this->assertNull(DocumentEditFeatures::defaultWeightWarehouseId());
    }

    public function test_a_warehouse_from_nowhere_is_rejected_and_a_deleted_one_stops_being_the_default(): void
    {
        $this->seedWeightWorkspace();
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('settings.features.update'), ['default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => '99999'])
            ->assertSessionHasErrors('default_weight_warehouse_id');

        $this->actingAs($admin)->put(route('settings.features.update'), ['default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => (string) $this->gold->id]);
        $this->gold->delete();
        DocumentEditFeatures::forget();
        $this->assertNull(DocumentEditFeatures::defaultWeightWarehouseId());
    }

    public function test_the_sales_invoice_preselects_the_default_warehouse_only_when_set(): void
    {
        $this->seedWeightWorkspace();
        $admin = $this->admin();

        $off = $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('#<option value="'.$this->gold->id.'" selected>#', $off);

        $this->actingAs($admin)->put(route('settings.features.update'), ['default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => (string) $this->gold->id]);
        DocumentEditFeatures::forget();

        $on = $this->actingAs($admin)->get(route('sales-invoices.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<option value="'.$this->gold->id.'" selected>#', $on);
        $this->assertDoesNotMatchRegularExpression('#<option value="'.$this->other->id.'" selected>#', $on);
    }

    public function test_purchase_invoice_and_offer_voucher_weight_lines_preselect_the_default_warehouse(): void
    {
        $this->seedWeightWorkspace();
        $admin = $this->admin();
        $pattern = '#line-weight-warehouse.{0,2500}?(value="'.$this->gold->id.'"|data-selected="'.$this->gold->id.'")#su';

        // قبل التفعيل: لا مستودع محدَّد مسبقًا في خانة سطر الذهب بالوزن
        foreach (['purchase-invoices.create', 'offer-vouchers.create'] as $route) {
            $before = $this->actingAs($admin)->get(route($route))->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($pattern, $before, $route.' (before)');
        }

        $this->actingAs($admin)->put(route('settings.features.update'), ['default_weight_warehouse_present' => '1', 'default_weight_warehouse_id' => (string) $this->gold->id]);
        DocumentEditFeatures::forget();

        foreach (['purchase-invoices.create', 'offer-vouchers.create'] as $route) {
            $html = $this->actingAs($admin)->get(route($route))->assertOk()->getContent();
            // خانة مستودع سطر الذهب بالوزن (line-weight-warehouse) تحمل المستودع الافتراضي محدَّدًا
            $this->assertMatchesRegularExpression($pattern, $html, $route);
        }
    }
}
