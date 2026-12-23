<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\ProductVariantDefinition;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** تعريفات المتغيرات بواجهة V2: العرض والإضافة/التعديل (بما فيه التعطيل)/الحذف والأزرار حسب الصلاحية. */
class VariantDefinitionsV2Test extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions = [], bool $admin = true): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'vd-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);
        if (! $admin) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'variant_definitions', 'actions' => $actions]);
        }

        return $account;
    }

    private function v2(Account $u): static
    {
        return $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_index_renders_rows_and_empty_state(): void
    {
        $this->v2($this->user())->get(route('variant-definitions.index'))->assertOk()->assertSee('لا توجد متغيرات بعد');
        $d = ProductVariantDefinition::create(['name' => 'الماس 1', 'unit' => 'قيراط', 'value_type' => 'number', 'sort_order' => 0, 'is_active' => true]);
        $this->v2($this->user())->get(route('variant-definitions.index'))->assertOk()->assertSee('data-id="'.$d->id.'"', false)->assertSee('id="bNew"', false);
    }

    public function test_store_update_deactivate_delete(): void
    {
        $u = $this->user();
        $this->v2($u)->post(route('variant-definitions.store'), ['name' => 'لون الفص', 'value_type' => 'text'])->assertRedirect(route('variant-definitions.index'));
        $d = ProductVariantDefinition::where('name', 'لون الفص')->firstOrFail();
        $this->v2($u)->put(route('variant-definitions.update', $d), ['name' => 'لون الفص', 'value_type' => 'text', 'is_active' => '0'])->assertRedirect(route('variant-definitions.index'));
        $this->assertFalse((bool) $d->refresh()->is_active);
        $this->v2($u)->delete(route('variant-definitions.destroy', $d))->assertRedirect();
        $this->assertNull(ProductVariantDefinition::find($d->id));
    }

    public function test_permission_limited_employee_does_not_get_unpermitted_buttons(): void
    {
        $this->v2($this->user(['view'], false))->get(route('variant-definitions.index'))->assertOk()
            ->assertDontSee('id="bNew"', false)->assertDontSee('id="bEdit"', false)->assertDontSee('id="bDel"', false);
    }
}
