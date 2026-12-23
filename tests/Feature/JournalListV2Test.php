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

/** قائمة القيود اليومية بواجهة V2: الأعمدة، التبويبات، الفلاتر، وإجراءات الترحيل والإلغاء والعكس. */
class JournalListV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private int $fy;

    private int $period;

    private AccountingAccount $a1;

    private AccountingAccount $a2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'jl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
        $now = now();
        $this->fy = DB::table('accounting_fiscal_years')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $this->period = DB::table('accounting_periods')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $this->fy, 'name' => 'ديسمبر', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $this->a1 = AccountingAccount::create(['code' => '11101', 'name_ar' => 'صندوق', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true]);
        $this->a2 = AccountingAccount::create(['code' => '31001', 'name_ar' => 'رأس المال', 'account_type' => 'equity', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true, 'allow_manual_entries' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function entry(array $o = [], float $amt = 500): AccountingJournalEntry
    {
        $e = AccountingJournalEntry::create($o + ['fiscal_year_id' => $this->fy, 'period_id' => $this->period, 'entry_no' => 'JE-2026-'.str()->random(6), 'entry_date' => '2026-12-10', 'status' => 'draft', 'description' => 'قيد تجريبي']);
        $e->lines()->create(['accounting_account_id' => $this->a1->id, 'line_no' => 1, 'debit' => $amt, 'credit' => 0]);
        $e->lines()->create(['accounting_account_id' => $this->a2->id, 'line_no' => 2, 'debit' => 0, 'credit' => $amt]);

        return $e;
    }

    public function test_list_shows_rows_totals_and_tab_counts(): void
    {
        $this->entry(['description' => 'مسودة يدوية']);
        $this->entry(['status' => 'posted', 'description' => 'مرحّل أول', 'posted_at' => now()], 1250);
        $this->entry(['status' => 'posted', 'description' => 'من سند', 'source_type' => 'receipt_voucher', 'source_id' => 1, 'posted_at' => now()], 250);

        $res = $this->v2()->get(route('accounting.journal-entries.index'))->assertOk();
        $res->assertSee('lst-grid', false)->assertSee('مسودة يدوية')->assertSee('سند قبض')->assertSee('1,250.00')
            ->assertSee('data-status="posted"', false)->assertSee('id="dlgImp"', false)->assertSee('قيد يدوي');
        // إجمالي المرحَّل في الصفحة = 1500 على الجانبين
        $res->assertSee('1,500.00');

        $this->v2()->get(route('accounting.journal-entries.index', ['status' => 'draft']))->assertOk()->assertSee('مسودة يدوية')->assertDontSee('مرحّل أول');
    }

    public function test_filters_by_source_search_and_date(): void
    {
        $this->entry(['description' => 'يدوي قديم', 'entry_date' => '2026-10-01']);
        $this->entry(['description' => 'من فاتورة بيع', 'source_type' => 'sales_invoice', 'source_id' => 3]);

        $this->v2()->get(route('accounting.journal-entries.index', ['source' => 'sales_invoice']))->assertOk()->assertSee('من فاتورة بيع')->assertDontSee('يدوي قديم');
        $this->v2()->get(route('accounting.journal-entries.index', ['source' => 'manual']))->assertOk()->assertSee('يدوي قديم')->assertDontSee('من فاتورة بيع');
        $this->v2()->get(route('accounting.journal-entries.index', ['search' => 'فاتورة']))->assertOk()->assertSee('من فاتورة بيع')->assertDontSee('يدوي قديم');
        $this->v2()->get(route('accounting.journal-entries.index', ['from' => '2026/12/01']))->assertOk()->assertSee('من فاتورة بيع')->assertDontSee('يدوي قديم');
    }

    public function test_row_actions_are_offered_by_state(): void
    {
        $d = $this->entry(['description' => 'مسودة']);
        $p = $this->entry(['status' => 'posted', 'description' => 'مرحّل', 'posted_at' => now()]);

        $html = $this->v2()->get(route('accounting.journal-entries.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-edit="'.route('accounting.journal-entries.edit', $d).'"', $html);
        $this->assertStringContainsString('data-post="'.route('accounting.journal-entries.post', $d).'"', $html);
        $this->assertStringContainsString('data-reverse="'.route('accounting.journal-entries.reverse', $p).'"', $html);
        $this->assertStringNotContainsString('data-post="'.route('accounting.journal-entries.post', $p).'"', $html);
    }

    public function test_post_cancel_and_reverse_flow_from_list(): void
    {
        $d = $this->entry(['description' => 'للترحيل']);
        $this->v2()->patch(route('accounting.journal-entries.post', $d))->assertRedirect();
        $this->assertSame('posted', $d->fresh()->status);

        $this->v2()->patch(route('accounting.journal-entries.reverse', $d))->assertRedirect(route('accounting.journal-entries.index'));
        $this->assertSame(1, AccountingJournalEntry::where('reversal_of_entry_id', $d->id)->count());

        $c = $this->entry(['description' => 'للإلغاء']);
        $this->v2()->patch(route('accounting.journal-entries.cancel', $c), ['cancellation_reason' => 'سبب الإلغاء'])->assertRedirect();
        $this->assertSame('canceled', $c->fresh()->status);
    }
}
