<?php

namespace Tests\Feature;

use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\PrintTemplateController;
use App\Models\AccountingJournalEntry;
use App\Support\CurrentWorkspace;
use App\Support\PrintDocumentTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JournalEntryPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_entry_printing_is_active_customizable_and_balanced(): void
    {
        $workspaceId = CurrentWorkspace::id();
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
            'name' => 'أغسطس 2026',
            'starts_on' => '2026-08-01',
            'ends_on' => '2026-08-31',
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $accountIds = collect([
            ['code' => '12010001', 'name' => 'الصندوق الرئيسي', 'type' => 'asset', 'normal' => 'debit'],
            ['code' => '41010001', 'name' => 'إيرادات المبيعات', 'type' => 'revenue', 'normal' => 'credit'],
        ])->map(fn ($account) => DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => null,
            'code' => $account['code'],
            'name_ar' => $account['name'],
            'account_type' => $account['type'],
            'normal_balance' => $account['normal'],
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => 1,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]));

        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $workspaceId,
            'entry_no' => 'JE-2026-000123',
            'entry_date' => '2026-08-31',
            'description' => 'قيد تحصيل تجريبي',
            'fiscal_year_id' => $fiscalYearId,
            'period_id' => $periodId,
            'status' => 'posted',
            'source_type' => 'manual',
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($accountIds as $index => $accountId) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => $workspaceId,
                'journal_entry_id' => $entryId,
                'accounting_account_id' => $accountId,
                'line_no' => $index + 1,
                'description' => $index === 0 ? 'تحصيل نقدي' : 'إثبات الإيراد',
                'debit' => $index === 0 ? 1500 : 0,
                'credit' => $index === 1 ? 1500 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->assertTrue(PrintDocumentTypes::isActive('journal_entry'));
        $this->assertTrue(PrintDocumentTypes::isReport('journal_entry'));

        $view = app(JournalEntryController::class)->print(AccountingJournalEntry::findOrFail($entryId));
        $data = $view->getData();

        $this->assertSame('print.report', $view->name());
        $this->assertSame('JE-2026-000123', $data['docNo']);
        $this->assertSame('1,500.00', $data['groups'][0]['subtotal']['debit']);
        $this->assertSame('1,500.00', $data['groups'][0]['subtotal']['credit']);
        $this->assertSame('0.00', $data['totals'][2]['value']);
        $this->assertStringContainsString('الصندوق الرئيسي', $view->render());

        $preview = app(PrintTemplateController::class)->preview(Request::create('/settings/printing/templates/preview', 'POST', [
            'type' => 'journal_entry',
            'config' => [],
        ]));
        $this->assertStringContainsString('JE-2026-000123', $preview->getContent());
        $this->assertStringContainsString('إجمالي مدين', $preview->getContent());
    }
}
