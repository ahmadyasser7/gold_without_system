<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** شجرة الحسابات بواجهة V2: العرض، الأرصدة المجمّعة، التبويبات/الفلاتر، الإضافة والتعديل. */
class AccountsChartV2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'c-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function acc(string $code, string $name, string $type, string $nb, ?AccountingAccount $parent = null, bool $group = false): AccountingAccount
    {
        return AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $nb, 'parent_id' => $parent?->id, 'is_group' => $group,
            'is_system' => false, 'allow_manual_entries' => ! $group, 'level' => $parent ? $parent->level + 1 : 1, 'sort_order' => 1, 'is_active' => true]);
    }

    private function v2(Account $a)
    {
        return $this->actingAs($a)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function postEntry(AccountingAccount $dr, AccountingAccount $cr, float $amt): void
    {
        $now = now();
        $fy = \Illuminate\Support\Facades\DB::table('accounting_fiscal_years')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $p = \Illuminate\Support\Facades\DB::table('accounting_periods')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $fy, 'name' => 'ديسمبر', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $e = AccountingJournalEntry::create(['fiscal_year_id' => $fy, 'period_id' => $p, 'entry_no' => 'JV-'.str()->random(5), 'entry_date' => now()->toDateString(), 'status' => 'posted', 'posted_at' => now(), 'description' => 't']);
        $e->lines()->create(['accounting_account_id' => $dr->id, 'line_no' => 1, 'debit' => $amt, 'credit' => 0]);
        $e->lines()->create(['accounting_account_id' => $cr->id, 'line_no' => 2, 'debit' => 0, 'credit' => $amt]);
    }

    public function test_tree_is_served_with_rolled_up_balances_and_balanced_chip(): void
    {
        $assets = $this->acc('1000', 'الأصول', 'asset', 'debit', null, true);
        $cash = $this->acc('11010001', 'الصندوق', 'asset', 'debit', $assets);
        $cap = $this->acc('3100', 'رأس المال', 'equity', 'credit');
        $this->postEntry($cash, $cap, 1500);

        $res = $this->v2($this->admin())->get(route('accounting.accounts.index'))->assertOk();
        $res->assertSee('id="seg"', false)->assertSee('data-code="11010001"', false)->assertSee('data-bal="1500"', false)
            ->assertSee('1,500.00')->assertSee('متوازنة')->assertSee('بحث')->assertSee('data-t="asset"', false)->assertSee('data-t="equity"', false);
        $this->assertStringContainsString('data-code="1000"', $res->getContent());
    }

    public function test_search_filter_keeps_ancestors(): void
    {
        $assets = $this->acc('1000', 'الأصول', 'asset', 'debit', null, true);
        $this->acc('11010001', 'الصندوق', 'asset', 'debit', $assets);
        $this->acc('11010002', 'البنك', 'asset', 'debit', $assets);

        $res = $this->v2($this->admin())->get(route('accounting.accounts.index', ['q' => 'البنك']))->assertOk();
        $res->assertSee('data-code="11010002"', false)->assertSee('data-code="1000"', false)->assertDontSee('data-code="11010001"', false);
    }

    public function test_empty_tree_offers_default_template(): void
    {
        $this->v2($this->admin())->get(route('accounting.accounts.index'))->assertOk()->assertSee('تهيئة الشجرة الافتراضية');
    }

    public function test_create_and_rename_account(): void
    {
        $u = $this->admin();
        $assets = $this->acc('1000', 'الأصول', 'asset', 'debit', null, true);

        $this->v2($u)->post(route('accounting.accounts.store'), ['parent_id' => $assets->id, 'code' => '10001', 'name_ar' => 'حساب جديد', 'normal_balance' => 'debit'])->assertRedirect(route('accounting.accounts.index'));
        $new = AccountingAccount::where('code', '10001')->firstOrFail();
        $this->assertSame('asset', $new->account_type);
        $this->assertSame(2, $new->level);

        $this->v2($u)->put(route('accounting.accounts.update', $new), ['name_ar' => 'اسم معدّل', 'is_active' => 1, 'allow_manual_entries' => 1])->assertRedirect();
        $this->assertSame('اسم معدّل', $new->fresh()->name_ar);
        $this->v2($u)->get(route('accounting.accounts.next-code', ['parent_id' => $assets->id]))->assertOk()->assertJsonStructure(['code']);
    }
}
