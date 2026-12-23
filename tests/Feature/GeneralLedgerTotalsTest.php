<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Services\FinancialReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * دفتر الأستاذ: إجماليات المدين والدائن — صف إجمالي لكل حساب، وإحصائيات تحت آخر شيء بحسب
 * الحسابات المختارة والفترة المفلترة (وبالطباعة أيضًا).
 */
class GeneralLedgerTotalsTest extends TestCase
{
    use RefreshDatabase;

    private int $ws;
    private int $cash;
    private int $bank;
    private int $revenue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ws = CurrentWorkspace::id();
        $this->cash = $this->accountRow('12070001', 'الصندوق', 'asset', 'debit');
        $this->bank = $this->accountRow('12050001', 'البنك', 'asset', 'debit');
        $this->revenue = $this->accountRow('41010001', 'مبيعات', 'revenue', 'credit');

        // الصندوق: افتتاح قبل الفترة 1000، وفي الفترة (مارس) مدين 500 + دائن 200، وبعدها (مايو) مدين 999 خارج الفترة.
        $this->entry(1, '2026-01-10', [[$this->cash, 1000, 0], [$this->revenue, 0, 1000]]);
        $this->entry(2, '2026-03-05', [[$this->cash, 500, 0], [$this->revenue, 0, 500]]);
        $this->entry(3, '2026-03-20', [[$this->bank, 200, 0], [$this->cash, 0, 200]]);
        $this->entry(4, '2026-05-02', [[$this->cash, 999, 0], [$this->revenue, 0, 999]]);
    }

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'gl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function accountRow(string $code, string $name, string $type, string $normal): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $this->ws, 'parent_id' => null, 'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true,
            'level' => 1, 'sort_order' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function entry(int $no, string $date, array $lines): void
    {
        $now = now();
        $yearId = DB::table('accounting_fiscal_years')->where('workspace_id', $this->ws)->value('id')
            ?? DB::table('accounting_fiscal_years')->insertGetId([
                'workspace_id' => $this->ws, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
                'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $periodId = DB::table('accounting_periods')->where('workspace_id', $this->ws)->value('id')
            ?? DB::table('accounting_periods')->insertGetId([
                'workspace_id' => $this->ws, 'fiscal_year_id' => $yearId, 'name' => 'السنة',
                'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $this->ws, 'entry_no' => 'GT-'.$no, 'entry_date' => $date, 'fiscal_year_id' => $yearId,
            'period_id' => $periodId, 'status' => 'posted', 'source_type' => null, 'posted_at' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($lines as $i => [$accountId, $debit, $credit]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => $this->ws, 'journal_entry_id' => $entryId, 'accounting_account_id' => $accountId,
                'line_no' => $i + 1, 'debit' => $debit, 'credit' => $credit, 'party_type' => null, 'party_id' => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function test_the_service_returns_the_totals_of_the_filtered_period_only(): void
    {
        $all = app(FinancialReportService::class)->generalLedger($this->cash);
        $this->assertEquals(2499, $all['total_debit']);     // 1000 + 500 + 999
        $this->assertEquals(200, $all['total_credit']);

        $march = app(FinancialReportService::class)->generalLedger($this->cash, '2026-03-01', '2026-03-31');
        $this->assertEquals(500, $march['total_debit']);
        $this->assertEquals(200, $march['total_credit']);
        $this->assertEquals(1000, $march['opening_balance']);
        $this->assertEquals(1300, $march['closing_balance']);   // 1000 + 500 − 200
    }

    public function test_a_single_account_shows_its_totals_row_and_the_stats_block_below_the_section(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger', ['account_id' => [$this->cash], 'from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-testid="gl-total-debit">500\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-total-credit">200\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-closing">1,300\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-debit">500\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-credit">200\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-net">300\.00</', $html);
        $this->assertStringContainsString('للحساب المختار', $html);
        $this->assertStringContainsString('2026-03-01', $html);
        // لا جدول تفصيلي لحساب واحد.
        $this->assertSame(0, substr_count($html, 'data-testid="gl-grand-row"'));
        // الإحصائيات بعد جدول الحساب.
        $this->assertGreaterThan(strpos($html, 'data-testid="gl-account-totals"'), strpos($html, 'data-testid="gl-grand-totals"'));
    }

    public function test_several_accounts_add_up_in_the_bottom_block_after_the_last_panel(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger', ['account_id' => [$this->cash, $this->bank], 'from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()->getContent();

        // الصندوق 500/200، البنك 200/0 → 700 مدين، 200 دائن، الفرق 500.
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-debit">700\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-credit">200\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-net">500\.00</', $html);
        $this->assertStringContainsString('لـ2 حسابات مختارة', $html);
        $this->assertSame(2, substr_count($html, 'data-testid="gl-grand-row"'));
        $this->assertSame(2, substr_count($html, 'data-testid="gl-account-totals"'));
        $this->assertGreaterThan(strrpos($html, 'data-testid="gl-account-totals"'), strpos($html, 'data-testid="gl-grand-totals"'));
    }

    public function test_the_totals_follow_the_selected_accounts_not_the_whole_ledger(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger', ['account_id' => [$this->revenue]]))
            ->assertOk()->getContent();

        // المبيعات (دائنة): 1000 + 500 + 999 = 2499 دائن، لا مدين.
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-credit">2,499\.00</', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-debit">0\.00</', $html);
    }

    public function test_no_stats_block_without_selected_accounts_or_without_movements_row(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('accounting.reports.general-ledger'))
            ->assertOk()->assertDontSee('data-testid="gl-grand-totals"', false);

        // حساب بلا حركات في الفترة: الإحصائيات تظهر بأصفار وبلا صف إجمالي للحساب.
        $html = $this->actingAs($admin)
            ->get(route('accounting.reports.general-ledger', ['account_id' => [$this->bank], 'from' => '2027-01-01']))
            ->assertOk()->getContent();
        $this->assertStringNotContainsString('data-testid="gl-account-totals"', $html);
        $this->assertMatchesRegularExpression('/data-testid="gl-grand-debit">0\.00</', $html);
    }

    public function test_print_adds_a_subtotal_per_account_and_a_final_summary_group(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('accounting.reports.general-ledger.print', ['account_id' => [$this->cash, $this->bank], 'from' => '2026-03-01', 'to' => '2026-03-31']))
            ->assertOk()->getContent();

        $this->assertGreaterThanOrEqual(3, substr_count($html, 'الإجمالي / الرصيد الختامي') + substr_count($html, 'الإجمالي'));
        $this->assertStringContainsString('إجماليات الحسابات المختارة', $html);
        $this->assertStringContainsString('700.00', $html);
        $this->assertStringContainsString('200.00', $html);
    }
}
