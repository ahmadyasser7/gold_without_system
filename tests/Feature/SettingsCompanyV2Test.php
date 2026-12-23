<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CardType;
use App\Models\Employee;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحات الإعدادات 1–9 بواجهة V2 (عامة، مميزات، ترقيم، افتراضيات البيع، رواتب، بطاقات، قوالب الطباعة، اختيار النوع، المحرر) + الرف الموحّد. */
class SettingsCompanyV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2(?bool $admin = true)
    {
        $account = Account::create(['name' => 'مدير', 'email' => 's-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $admin]);

        return $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_every_page_renders_v2_with_the_unified_rail(): void
    {
        $c = $this->v2();
        foreach (['settings.general' => 'id="sform"', 'settings.features' => 'default-weight-warehouse', 'settings.numbering' => 'class="x-i mono pfx"',
            'settings.sales-defaults' => 'id="fPay"', 'settings.payroll-accounts' => 'payroll_expense_account_id', 'settings.card-types.index' => 'id="tgFees"',
            'settings.printing' => 'id="gt"', 'print-templates.create' => 'class="tt"'] as $route => $marker) {
            $res = $c->get(route($route))->assertOk();
            $res->assertSee($marker, false)->assertSee('class="x-rail"', false)->assertSee('الطباعة والتصاميم')->assertSee('ترتيب شريط التنقل');
        }
    }

    public function test_rail_marks_the_current_page(): void
    {
        $this->v2()->get(route('settings.numbering'))->assertSee('x-ri on" href="'.route('settings.numbering').'"', false);
    }

    public function test_general_numbering_and_payroll_save_through_existing_endpoints(): void
    {
        $c = $this->v2();
        $c->put(route('settings.general.update'), ['company_name' => 'شركة V2', 'tax_rate' => '15', 'company_name_en' => 'V2 Co'])->assertRedirect();
        $s = Setting::current();
        $this->assertSame('شركة V2', $s->company_name);
        $this->assertSame('V2 Co', $s->company_name_en);
        $c->get(route('settings.general'))->assertSee('value="شركة V2"', false);

        $c->put(route('settings.numbering.update'), ['sales_invoice' => 'INV'])->assertRedirect();
        $c->get(route('settings.numbering'))->assertSee('value="INV"', false)->assertSee('INV-'.now()->year.'-000001');

        $acc = AccountingAccount::create(['code' => '6101', 'name_ar' => 'مصروف الرواتب', 'account_type' => 'expense', 'normal_balance' => 'debit', 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true, 'level' => 1, 'sort_order' => 1, 'is_active' => true]);
        $c->put(route('settings.payroll-accounts.update'), ['payroll_expense_account_id' => $acc->id])->assertRedirect();
        $this->assertSame($acc->id, Setting::current()->payroll_expense_account_id);
        $c->get(route('settings.payroll-accounts'))->assertSee('6101 — مصروف الرواتب')->assertSee('حساب ثابت 6101 في الترحيل الحالي');
    }

    public function test_features_page_is_admin_only_and_saves(): void
    {
        $this->v2(false)->get(route('settings.features'))->assertForbidden();
        $c = $this->v2();
        $c->get(route('settings.features'))->assertOk()->assertSee('x-tg', false);
        $c->put(route('settings.features.update'), ['default_weight_warehouse_present' => 1, 'pinned_variants_present' => 1])->assertRedirect(route('settings.features'));
    }

    public function test_card_types_toggle_and_crud_render_in_v2(): void
    {
        $c = $this->v2();
        $acc = AccountingAccount::create(['code' => '6200', 'name_ar' => 'رسوم', 'account_type' => 'expense', 'normal_balance' => 'debit', 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true, 'level' => 1, 'sort_order' => 1, 'is_active' => true]);
        $c->put(route('settings.card-types.toggle'), ['card_fees_enabled' => 1])->assertRedirect();
        $c->post(route('settings.card-types.store'), ['name' => 'فيزا', 'fee_percentage' => '2.25', 'accounting_account_id' => $acc->id])->assertRedirect();
        $res = $c->get(route('settings.card-types.index'))->assertOk();
        $res->assertSee('data-name="فيزا"', false)->assertSee('2.25%')->assertSee('id="bNew"', false);
        $ct = CardType::first();
        $c->delete(route('settings.card-types.destroy', $ct))->assertRedirect();
        $this->assertSame(0, CardType::count());
    }

    public function test_print_template_editor_renders_panes_and_saves(): void
    {
        $c = $this->v2();
        $c->get(route('print-templates.create'))->assertOk()->assertSee(route('print-templates.create', ['type' => 'sales_invoice']), false);
        $c->get(route('print-templates.create', ['type' => 'sales_invoice']))->assertOk()
            ->assertSee('id="tform"', false)->assertSee('data-title="رأس المستند"', false)->assertSee('name="config[document_title]"', false)->assertSee('id="pvFrame"', false);
        $c->post(route('print-templates.store'), ['type' => 'sales_invoice', 'name' => 'تصميم اختبار', 'is_default' => 1, 'config' => ['document_title' => 'عنوان']])->assertRedirect(route('settings.printing'));
        $t = PrintTemplate::first();
        $this->assertSame('تصميم اختبار', $t->name);
        $c->get(route('print-templates.edit', $t))->assertOk()->assertSee('value="تصميم اختبار"', false);
        $c->get(route('settings.printing'))->assertSee('تصميم اختبار')->assertSee('★ افتراضية');
        $c->post(route('print-templates.preview'), ['type' => 'sales_invoice', 'name' => 'x', 'config' => ['document_title' => 'معاينة']])->assertOk();
        $c->delete(route('print-templates.destroy', $t))->assertRedirect();
        $this->assertSame(0, PrintTemplate::count());
    }

    public function test_rail_hides_pages_the_employee_cannot_access(): void
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'p-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => false]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $emp = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        foreach (['settings_numbering', 'settings_general'] as $key) {
            $emp->pagePermissions()->create(['page_key' => $key, 'actions' => ['view', 'edit']]);
        }
        $c = $this->actingAs($account)->withUnencryptedCookie('ui_version', 'v2');
        $c->get(route('settings.numbering'))->assertOk()
            ->assertSee('x-ri on" href="'.route('settings.numbering').'"', false)
            ->assertSee('href="'.route('settings.general').'"', false)
            ->assertDontSee('href="'.route('settings.card-types.index').'"', false)
            ->assertDontSee('href="'.route('settings.printing').'"', false)
            ->assertDontSee('href="'.route('settings.features').'"', false);
        $c->get(route('settings.printing'))->assertForbidden();
    }

    public function test_price_quote_editor_renders_its_fields(): void
    {
        $c = $this->v2();
        $c->post(route('workspaces.store'), ['name' => 'فرع النافذة', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])->assertSessionHasNoErrors();
        CurrentWorkspace::set(\App\Models\Workspace::where('name', 'فرع النافذة')->firstOrFail());
        $c->get(route('print-templates.create', ['type' => 'price_quote']))->assertOk()->assertSee('id="tform"', false)->assertSee('te-sub', false);
    }
}
