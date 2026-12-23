<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use App\Models\Supplier;
use App\Services\PartyLedgerService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** كشف حساب الطرف V2: الأرقام = PartyLedgerService، اختيار متعدد، الحد الأقصى لـ«الكل»، CSV. */
class PartyStatementV2Test extends TestCase
{
    use RefreshDatabase;

    private function v2()
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'ps-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);

        return $this->actingAs($a)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function opening(string $type, int $id, float $d, float $c): void
    {
        $o = OpeningEntry::create(['entry_no' => 'OB-'.$type.$id, 'entry_type' => $type.'s', 'status' => 'posted', 'posted_at' => '2026-03-01']);
        $o->lines()->create(['party_type' => $type, $type.'_id' => $id, 'debit' => $d, 'credit' => $c]);
    }

    public function test_multi_customer_statement_matches_ledger_totals(): void
    {
        $a = Customer::create(['name' => 'كشف أ', 'phone' => '1']);
        $b = Customer::create(['name' => 'كشف ب', 'phone' => '2']);
        $this->opening('customer', $a->id, 1200.5, 0);
        $this->opening('customer', $b->id, 0, 300);

        $res = $this->v2()->get(route('customer-statement', ['customer_id' => [$a->id, $b->id]]))->assertOk();
        $res->assertSee('كشف أ')->assertSee('كشف ب')->assertSee('الإجمالي العام');
        $ledger = app(PartyLedgerService::class);
        $net = $ledger->customerBalance($a->id) + $ledger->customerBalance($b->id);
        $res->assertSee(number_format(abs($net), 2));
    }

    public function test_all_mode_lists_active_parties_and_reports_cap(): void
    {
        $a = Customer::create(['name' => 'نشط', 'phone' => '1']);
        $this->opening('customer', $a->id, 50, 0);
        $this->v2()->get(route('customer-statement', ['all' => 1]))->assertOk()->assertSee('نشط')->assertDontSee('عُرض أول');

        $svc = app(\App\Services\PartyProfileService::class);
        $this->assertSame(200, $svc::STATEMENT_ALL_CAP);
    }

    public function test_from_date_carries_opening_balance_forward(): void
    {
        $a = Customer::create(['name' => 'مُرحَّل', 'phone' => '1']);
        $this->opening('customer', $a->id, 700, 0);
        $this->v2()->get(route('customer-statement', ['customer_id' => [$a->id], 'from' => '2026/04/01']))->assertOk()->assertSee('رصيد مُرحَّل من فترة سابقة')->assertSee('700.00');
    }

    public function test_supplier_statement_flips_balance_direction_and_csv_export(): void
    {
        \App\Models\AccountingAccount::create(['code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit', 'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);
        $s = Supplier::create(['name' => 'مورد كشف']);
        $this->opening('supplier', $s->id, 0, 900);

        $u = $this->v2();
        $u->get(route('supplier-statement', ['supplier_id' => [$s->id]]))->assertOk()->assertSee('900.00')->assertSee('له');
        $csv = $this->v2()->get(route('supplier-statement.export', ['supplier_id' => [$s->id], 'format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('مورد كشف', $csv->streamedContent());
        $this->assertStringContainsString('900', $csv->streamedContent());
    }

    public function test_v1_statement_still_uses_old_view(): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'v1-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a)->get(route('customer-statement'))->assertOk()->assertDontSee('st-flt', false);
    }
}
