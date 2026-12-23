<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** تقارير المحاسبة بواجهة V2: تُقدَّم بقالب V2 وتعرض الأرقام الصحيحة وتقبل التاريخ بالشرطة المائلة. */
class ReportsV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private AccountingAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'rp-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
        $now = now();
        $fy = DB::table('accounting_fiscal_years')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $p = DB::table('accounting_periods')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $fy, 'name' => 'ديسمبر', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $this->cash = AccountingAccount::create(['code' => '11101', 'name_ar' => 'صندوق التقارير', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        $cap = AccountingAccount::create(['code' => '31001', 'name_ar' => 'رأس مال التقارير', 'account_type' => 'equity', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true]);
        $e = AccountingJournalEntry::create(['fiscal_year_id' => $fy, 'period_id' => $p, 'entry_no' => 'JE-RP-1', 'entry_date' => '2026-12-05', 'status' => 'posted', 'posted_at' => now(), 'description' => 'رأس المال']);
        $e->lines()->create(['accounting_account_id' => $this->cash->id, 'line_no' => 1, 'debit' => 7777, 'credit' => 0]);
        $e->lines()->create(['accounting_account_id' => $cap->id, 'line_no' => 2, 'debit' => 0, 'credit' => 7777]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_trial_balance_v2_shows_totals_and_accepts_slash_dates(): void
    {
        $this->v2()->get(route('accounting.reports.trial-balance'))->assertOk()->assertSee('rp-t', false)->assertSee('11101')->assertSee('7,777.00')->assertSee('الميزان متوازن');
        $this->v2()->get(route('accounting.reports.trial-balance', ['from' => '2026/12/01', 'to' => '2026/12/31']))->assertOk()->assertSee('7,777.00');
        $this->v2()->get(route('accounting.reports.trial-balance', ['from' => '2027/01/01']))->assertOk()->assertSee('لا توجد حسابات لها حركة');
    }

    public function test_statements_render(): void
    {
        $this->v2()->get(route('accounting.reports.balance-sheet', ['as_of' => '2026/12/31']))->assertOk()->assertSee('إجمالي الموجودات')->assertSee('rp-t', false);
        $this->v2()->get(route('accounting.reports.income-statement', ['from' => '2026/12/01']))->assertOk()->assertSee('صافي دخل السنة');
        $this->v2()->get(route('accounting.reports.cash-flow'))->assertOk()->assertSee('رصيد النقدية آخر المدة');
    }

    public function test_general_ledger_lists_account_movements(): void
    {
        $res = $this->v2()->get(route('accounting.reports.general-ledger', ['account_id' => [$this->cash->id], 'from' => '2026/12/01']))->assertOk();
        $res->assertSee('صندوق التقارير')->assertSee('JE-RP-1')->assertSee('2026/12/05')->assertSee('7,777.00')->assertSee('gl-account-totals', false);
        $this->v2()->get(route('accounting.reports.general-ledger'))->assertOk()->assertSee('اختر حسابًا');
    }

    public function test_party_balances_and_control_report_render(): void
    {
        $this->v2()->get(route('accounting.reports.party-balances'))->assertOk()->assertSee('أرصدة الأطراف');
        $this->v2()->get(route('accounting.reports.control-report'))->assertOk()->assertSee('مؤشر سلامة الحسابات')->assertSee('id="dlgEx"', false);
    }
}
