<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** قائمة العملاء/الموردين V2 وصفحات الإنشاء/التعديل المنفصلة. */
class PartiesListFormV2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'p-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function seedGroups(): void
    {
        foreach (['1203' => ['asset', 'debit'], '2203' => ['liability', 'credit'], '2201' => ['liability', 'credit']] as $code => [$t, $n]) {
            AccountingAccount::create(['code' => $code, 'name_ar' => 'مجموعة '.$code, 'account_type' => $t, 'normal_balance' => $n, 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        }
    }

    private function v2(Account $a)
    {
        return $this->actingAs($a)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_customers_list_v2_is_served_with_tabs_and_columns(): void
    {
        $this->seedGroups();
        Customer::create(['name' => 'عميل ظاهر', 'phone' => '0501', 'credit_limit' => 1000]);
        Customer::create(['name' => 'عميل مؤرشف', 'phone' => '0502'])->delete();

        $res = $this->v2($this->admin())->get(route('customers.index'))->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('data-name="عميل ظاهر"', false)->assertDontSee('data-name="عميل مؤرشف"', false)->assertSee('حد الائتمان')->assertSee('الحساب في الشجرة')->assertSee('12030001');

        $this->v2($this->admin())->get(route('customers.index', ['status' => 'archived']))->assertOk()->assertSee('data-name="عميل مؤرشف"', false)->assertDontSee('data-name="عميل ظاهر"', false);
    }

    public function test_balance_filter_and_search_apply_in_sql(): void
    {
        $a = Customer::create(['name' => 'مدين هنا', 'phone' => '0501']);
        Customer::create(['name' => 'صفري', 'phone' => '0502']);
        $o = OpeningEntry::create(['entry_no' => 'OB-1', 'entry_type' => 'customers', 'status' => 'posted', 'posted_at' => now()]);
        $o->lines()->create(['party_type' => 'customer', 'customer_id' => $a->id, 'debit' => 500, 'credit' => 0]);

        $u = $this->admin();
        $this->v2($u)->get(route('customers.index', ['balance' => 'debit']))->assertOk()->assertSee('data-name="مدين هنا"', false)->assertDontSee('data-name="صفري"', false);
        $this->v2($u)->get(route('customers.index', ['balance' => 'zero']))->assertOk()->assertSee('data-name="صفري"', false)->assertDontSee('data-name="مدين هنا"', false);
        $this->v2($u)->get(route('customers.index', ['search' => 'صفري']))->assertOk()->assertSee('data-name="صفري"', false)->assertDontSee('data-name="مدين هنا"', false);
    }

    public function test_over_credit_limit_badge_is_alert_only(): void
    {
        $c = Customer::create(['name' => 'متجاوز', 'phone' => '0501', 'credit_limit' => 100]);
        $o = OpeningEntry::create(['entry_no' => 'OB-2', 'entry_type' => 'customers', 'status' => 'posted', 'posted_at' => now()]);
        $o->lines()->create(['party_type' => 'customer', 'customer_id' => $c->id, 'debit' => 250, 'credit' => 0]);

        $this->v2($this->admin())->get(route('customers.index'))->assertOk()->assertSee('تجاوز');
    }

    public function test_suppliers_list_and_pages_v2(): void
    {
        $this->seedGroups();
        Supplier::create(['name' => 'مورد ظاهر']);
        $u = $this->admin();
        $this->v2($u)->get(route('suppliers.index'))->assertOk()->assertSee('data-name="مورد ظاهر"', false)->assertSee('عدد الفواتير')->assertDontSee('حد الائتمان (ر.س)');
        $this->v2($u)->get(route('suppliers.create'))->assertOk()->assertSee('شروط السداد')->assertDontSee('الهوية والامتثال');
        $this->v2($u)->get(route('customers.create'))->assertOk()->assertSee('الهوية والامتثال (KYC)')->assertSee('الائتمان والتبعية');
    }

    public function test_create_pages_exist_only_in_v2(): void
    {
        $u = $this->admin();
        $this->actingAs($u)->get('/customers/create')->assertNotFound();
        $this->actingAs($u)->get('/suppliers/create')->assertNotFound();
    }

    public function test_store_validates_phone_for_customer_only_with_422_json(): void
    {
        $this->seedGroups();
        $u = $this->admin();
        $this->v2($u)->postJson(route('customers.store'), ['_v2_form' => 1, 'name' => 'بلا جوال'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->v2($u)->postJson(route('suppliers.store'), ['_v2_form' => 1, 'name' => 'مورد بلا جوال'])->assertOk()->assertJsonStructure(['redirect']);
        $this->assertDatabaseHas('suppliers', ['name' => 'مورد بلا جوال']);
    }

    public function test_store_customer_saves_credit_fields_creates_both_accounts_and_opening_draft(): void
    {
        $this->seedGroups();
        $res = $this->v2($this->admin())->postJson(route('customers.store'), [
            '_v2_form' => 1, 'name' => 'عميل جديد', 'phone' => '0555', 'credit_limit' => 80000, 'credit_days' => 30, 'city' => 'الرياض',
            'tax_number' => '300000159934363', 'opening_balance' => 1500, 'after' => 'new',
        ])->assertOk();
        $res->assertJson(['redirect' => route('customers.create')]);

        $c = Customer::where('name', 'عميل جديد')->firstOrFail();
        $this->assertEquals(80000, (float) $c->credit_limit);
        $this->assertSame(30, (int) $c->credit_days);
        $this->assertNotNull($c->accounting_account_id, 'حساب المديونية 1203 يُنشأ مع العميل');
        $this->assertNotNull($c->payable_accounting_account_id);
        $draft = OpeningEntry::where('entry_type', 'customers')->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertEquals(1500, $draft->lines()->first()->debit);
    }

    public function test_tax_number_rule_in_v2_form(): void
    {
        $this->v2($this->admin())->postJson(route('customers.store'), ['_v2_form' => 1, 'name' => 'x', 'phone' => '1', 'tax_number' => '12345'])
            ->assertStatus(422)->assertJsonValidationErrors('tax_number');
    }

    public function test_edit_page_and_update_json(): void
    {
        $this->seedGroups();
        $c = Customer::create(['name' => 'قديم', 'phone' => '0500']);
        $u = $this->admin();
        $this->v2($u)->get(route('customers.edit', $c))->assertOk()->assertSee('قديم')->assertSee('12030001');
        $this->v2($u)->putJson(route('customers.update', $c), ['_v2_form' => 1, 'name' => 'جديد', 'phone' => '0500', 'credit_limit' => 5])->assertOk()->assertJsonStructure(['redirect']);
        $this->assertSame('جديد', $c->fresh()->name);
    }

    public function test_legacy_modal_json_contract_is_unchanged(): void
    {
        $this->v2($this->admin())->postJson(route('customers.store'), ['name' => 'سريع', 'phone' => '0511'])->assertCreated()->assertJsonStructure(['id', 'name', 'number']);
    }
}
