<?php

namespace Tests\Feature;

use App\Models\AccountingJournalEntry;
use App\Services\AccountingPostingService;
use App\Services\FinancialReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ControlReportCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_lists_unbalanced_entries_and_correction_balances_them(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $now = now();
        $debitAccountId = $this->account($workspaceId, '1101', 'حساب مدين', 'asset', 'debit');
        $creditAccountId = $this->account($workspaceId, '2101', 'حساب دائن', 'liability', 'credit');

        $fiscalYearId = DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => $workspaceId,
            'name' => '2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $periodId = DB::table('accounting_periods')->insertGetId([
            'workspace_id' => $workspaceId,
            'fiscal_year_id' => $fiscalYearId,
            'name' => 'أغسطس',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-08-31',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $workspaceId,
            'entry_no' => 'JE-BROKEN-1',
            'entry_date' => '2026-08-29',
            'description' => 'قيد اختبار غير متوازن',
            'fiscal_year_id' => $fiscalYearId,
            'period_id' => $periodId,
            'status' => 'posted',
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $debitLineId = DB::table('accounting_journal_entry_lines')->insertGetId([
            'workspace_id' => $workspaceId,
            'journal_entry_id' => $entryId,
            'accounting_account_id' => $debitAccountId,
            'line_no' => 1,
            'description' => 'يبقى محفوظًا',
            'debit' => 100,
            'credit' => 0,
            'party_type' => 'customer',
            'party_id' => 77,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $creditLineId = DB::table('accounting_journal_entry_lines')->insertGetId([
            'workspace_id' => $workspaceId,
            'journal_entry_id' => $entryId,
            'accounting_account_id' => $creditAccountId,
            'line_no' => 2,
            'debit' => 0,
            'credit' => 90,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $before = app(FinancialReportService::class)->controlReport();
        $this->assertSame(1, $before['unbalanced_entries']);
        $this->assertSame('JE-BROKEN-1', $before['unbalanced_entry_rows']->first()['entry_no']);
        $this->assertSame(10.0, $before['unbalanced_entry_rows']->first()['difference']);

        app(AccountingPostingService::class)->correctUnbalancedEntry(
            AccountingJournalEntry::findOrFail($entryId),
            [
                ['line_id' => $debitLineId, 'accounting_account_id' => $debitAccountId, 'debit' => 100, 'credit' => 0],
                ['line_id' => $creditLineId, 'accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 100],
            ],
        );

        $entry = AccountingJournalEntry::with('lines')->findOrFail($entryId);
        $this->assertSame(100.0, (float) $entry->lines->sum('debit'));
        $this->assertSame(100.0, (float) $entry->lines->sum('credit'));
        $this->assertSame('يبقى محفوظًا', $entry->lines->first()->description);
        $this->assertSame('customer', $entry->lines->first()->party_type);
        $this->assertSame(77, $entry->lines->first()->party_id);
        $this->assertSame(0, app(FinancialReportService::class)->controlReport()['unbalanced_entries']);

        $this->expectException(ValidationException::class);
        app(AccountingPostingService::class)->correctUnbalancedEntry($entry, [
            ['accounting_account_id' => $debitAccountId, 'debit' => 100, 'credit' => 0],
            ['accounting_account_id' => $creditAccountId, 'debit' => 0, 'credit' => 100],
        ]);
    }

    private function account(int $workspaceId, string $code, string $name, string $type, string $normalBalance): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => 1,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
