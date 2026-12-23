<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ملف العميل والمورد V2: تبويبات بعدّاد، تنبيه حد الائتمان، الملاحظات، غياب KYC عن المورد. */
class PartyProfileV2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'pp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function v2()
    {
        return $this->actingAs($this->admin())->withUnencryptedCookie('ui_version', 'v2');
    }

    private function opening(string $type, int $id, float $debit, float $credit): void
    {
        $o = OpeningEntry::create(['entry_no' => 'OB-'.$id.$type, 'entry_type' => $type.'s', 'status' => 'posted', 'posted_at' => now()]);
        $o->lines()->create(['party_type' => $type, $type.'_id' => $id, 'debit' => $debit, 'credit' => $credit]);
    }

    public function test_customer_profile_tabs_and_over_limit_alert(): void
    {
        $c = Customer::create(['name' => 'ملف عميل', 'phone' => '0500', 'credit_limit' => 100]);
        $this->opening('customer', $c->id, 250, 0);

        $res = $this->v2()->get(route('customers.show', $c))->assertOk();
        $res->assertSee('تجاوز العميل حد الائتمان', false)->assertSee('250.00')->assertSee('كشف الحساب والعمليات')->assertSee('الهوية والمخاطر')->assertSee('العقوبات')->assertSee('قطع العميل')->assertDontSee('دمج');

        foreach (['st', 'dep', 'pv', 'due', 'items', 'kyc', 'sanc', 'nt'] as $tab) {
            $this->v2()->get(route('customers.show', [$c, 'tab' => $tab]))->assertOk();
        }
        $this->v2()->get(route('customers.show', [$c, 'tab' => 'st']))->assertSee('رصيد افتتاحي');
    }

    public function test_customer_note_is_saved_via_comments(): void
    {
        $c = Customer::create(['name' => 'ملاحظات', 'phone' => '0500']);
        $u = $this->admin();
        $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2')->post(route('customers.comment', $c), ['body' => 'يفضّل التواصل صباحًا'])->assertRedirect();
        $this->actingAs($u)->withUnencryptedCookie('ui_version', 'v2')->get(route('customers.show', [$c, 'tab' => 'nt']))->assertSee('يفضّل التواصل صباحًا');
    }

    public function test_supplier_profile_has_only_summary_invoices_statement_notes(): void
    {
        \App\Models\AccountingAccount::create(['code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        $s = Supplier::firstOrCreate(['name' => 'مورد الملف']);
        $this->opening('supplier', $s->id, 0, 400);

        $res = $this->v2()->get(route('suppliers.show', $s))->assertOk();
        $res->assertSee('فواتير الشراء')->assertSee('كشف الحساب')->assertSee('400.00')->assertDontSee('الهوية والمخاطر')->assertDontSee('العقوبات');
        foreach (['inv', 'st', 'nt'] as $tab) {
            $this->v2()->get(route('suppliers.show', [$s, 'tab' => $tab]))->assertOk();
        }
    }

    public function test_supplier_show_in_v1_redirects_to_list(): void
    {
        \App\Models\AccountingAccount::create(['code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        $s = Supplier::firstOrCreate(['name' => 'مورد قديم']);
        $this->actingAs($this->admin())->get(route('suppliers.show', $s))->assertRedirect();
    }
}
