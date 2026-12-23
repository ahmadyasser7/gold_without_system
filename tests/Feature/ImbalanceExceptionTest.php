<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveWorkspace;
use App\Models\AccountingJournalEntry;
use App\Models\Employee;
use App\Services\AccountingPostingService;
use App\Services\FinancialReportService;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImbalanceExceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_manual_entry_cannot_be_saved_when_unbalanced(): void
    {
        $setup = $this->createAccountingSetup(CurrentWorkspace::id());

        try {
            app(AccountingPostingService::class)->createDraft('قيد يدوي غير متوازن', [
                ['accounting_account_id' => $setup['debit_account_id'], 'debit' => 125, 'credit' => 0],
                ['accounting_account_id' => $setup['credit_account_id'], 'debit' => 0, 'credit' => 100],
            ], '2026-08-29');
            $this->fail('يجب رفض إنشاء أي قيد جديد غير متوازن.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lines', $exception->errors());
        }

        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    public function test_detected_posted_imbalance_can_be_approved_from_control_report_without_creating_an_entry(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $employee = Employee::factory()->create(['is_admin' => true]);
        $this->actingAs($employee);
        $this->withoutMiddleware(ResolveWorkspace::class);
        CurrentEmployee::set($employee);
        $setup = $this->createAccountingSetup($workspaceId);
        $entry = $this->createCorruptPostedEntry($setup, $employee);

        $before = app(FinancialReportService::class)->controlReport();
        $this->assertSame(1, $before['unbalanced_entries']);
        $this->assertCount(0, $before['approved_imbalance_exceptions']);

        $response = $this->patch(
            route('accounting.journal-entries.imbalance-exception.post', $entry),
            ['exception_reason' => 'فرق قديم معروف وتم اعتماده رقابيًا بعد المراجعة'],
        );

        $response->assertRedirect(route('accounting.reports.control-report'));

        $entry->refresh();
        $this->assertSame('posted', $entry->status);
        $this->assertTrue($entry->is_imbalance_exception);
        $this->assertSame(25.0, (float) $entry->imbalance_exception_difference);
        $this->assertSame($employee->id, $entry->imbalance_exception_approved_by_employee_id);
        $this->assertNotNull($entry->imbalance_exception_approved_at);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_journal_entry_lines', 2);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'journal_imbalance_exception_approval',
            'subject_id' => $entry->id,
            'employee_id' => $employee->id,
        ]);

        $after = app(FinancialReportService::class)->controlReport();
        $this->assertSame(0, $after['unbalanced_entries']);
        $this->assertCount(1, $after['approved_imbalance_exceptions']);
        $this->assertSame($entry->entry_no, $after['approved_imbalance_exceptions']->first()['entry_no']);
        $this->assertSame(100, $after['health_score']);
    }

    public function test_draft_entry_cannot_be_approved_as_a_control_exception(): void
    {
        $setup = $this->createAccountingSetup(CurrentWorkspace::id());
        $entry = $this->createCorruptPostedEntry($setup);
        $entry->update(['status' => 'draft']);

        $this->expectException(ValidationException::class);

        app(AccountingPostingService::class)->approveDetectedImbalanceException(
            $entry,
            'محاولة اعتماد مسودة من خارج تقرير الرقابة',
        );
    }

    private function createCorruptPostedEntry(array $setup, ?Employee $employee = null): AccountingJournalEntry
    {
        $entry = AccountingJournalEntry::create([
            'entry_no' => 'JE-2026-LEGACY-1',
            'entry_date' => '2026-08-29',
            'description' => 'قيد قديم اكتشفه تقرير الرقابة',
            'fiscal_year_id' => $setup['fiscal_year_id'],
            'period_id' => $setup['period_id'],
            'status' => 'posted',
            'source_type' => 'sales_invoice',
            'source_id' => 999,
            'created_by_employee_id' => $employee?->id,
            'posted_by_employee_id' => $employee?->id,
            'posted_at' => now(),
        ]);

        $entry->lines()->createMany([
            [
                'accounting_account_id' => $setup['debit_account_id'],
                'line_no' => 1,
                'debit' => 125,
                'credit' => 0,
            ],
            [
                'accounting_account_id' => $setup['credit_account_id'],
                'line_no' => 2,
                'debit' => 0,
                'credit' => 100,
            ],
        ]);

        return $entry;
    }

    private function createAccountingSetup(int $workspaceId): array
    {
        $now = now();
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

        return [
            'fiscal_year_id' => $fiscalYearId,
            'period_id' => $periodId,
            'debit_account_id' => $this->account($workspaceId, '1101', 'حساب مدين', 'asset', 'debit'),
            'credit_account_id' => $this->account($workspaceId, '2101', 'حساب دائن', 'liability', 'credit'),
        ];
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
