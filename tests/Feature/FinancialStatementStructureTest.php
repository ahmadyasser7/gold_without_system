<?php

namespace Tests\Feature;

use App\Http\Controllers\FinancialReportController;
use App\Services\FinancialReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialStatementStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_statements_follow_the_vertical_structure_and_include_direct_group_postings(): void
    {
        $workspaceId = CurrentWorkspace::id();
        $now = now();

        $assets = $this->account($workspaceId, null, '1', 'الأصول', 'asset', 'debit', true, 1);
        $currentAssets = $this->account($workspaceId, $assets, '12', 'الأصول المتداولة', 'asset', 'debit', true, 2);
        $cashGroup = $this->account($workspaceId, $currentAssets, '1207', 'النقد وما في حكمه', 'asset', 'debit', true, 3);
        $bank = $this->account($workspaceId, $currentAssets, '12050001', 'البنك الأهلي', 'asset', 'debit', false, 3);
        $nonCurrentAssets = $this->account($workspaceId, $assets, '11', 'الأصول غير المتداولة', 'asset', 'debit', true, 2);
        $fixedAsset = $this->account($workspaceId, $nonCurrentAssets, '11010001', 'الأثاث', 'asset', 'debit', false, 3);

        $liabilities = $this->account($workspaceId, null, '2', 'المطلوبات', 'liability', 'credit', true, 1);
        $currentLiabilities = $this->account($workspaceId, $liabilities, '22', 'المطلوبات المتداولة', 'liability', 'credit', true, 2);
        $supplier = $this->account($workspaceId, $currentLiabilities, '22010001', 'كشف الموردين', 'liability', 'credit', false, 3);
        $longTermLiabilities = $this->account($workspaceId, $liabilities, '23', 'قروض طويلة الأجل', 'liability', 'credit', true, 2);
        $loan = $this->account($workspaceId, $longTermLiabilities, '23010001', 'قرض البنك', 'liability', 'credit', false, 3);

        $equityRoot = $this->account($workspaceId, null, '3', 'حقوق الملكية', 'equity', 'credit', true, 1);
        $capital = $this->account($workspaceId, $equityRoot, '31010001', 'رأس المال', 'equity', 'credit', false, 2);

        $revenue = $this->account($workspaceId, null, '41010001', 'المبيعات', 'revenue', 'credit', false, 1);
        $cost = $this->account($workspaceId, null, '41030001', 'تكلفة الإيرادات', 'cost_of_sales', 'debit', false, 1);
        $activity = $this->account($workspaceId, null, '51010001', 'مصروفات النشاط', 'expense', 'debit', false, 1);
        $admin = $this->account($workspaceId, null, '51140001', 'مصاريف الإدارة العامة', 'expense', 'debit', false, 1);
        $zakat = $this->account($workspaceId, null, '55010001', 'مخصص الزكاة', 'expense', 'debit', false, 1);
        $finance = $this->account($workspaceId, null, '56010001', 'فوائد تمويلية', 'expense', 'debit', false, 1);
        $otherIncome = $this->account($workspaceId, null, '7101', 'إيرادات أخرى', 'other_income', 'credit', false, 1);
        $otherExpense = $this->account($workspaceId, null, '6101', 'مصروفات أخرى', 'other_expense', 'debit', false, 1);

        $fiscalYearId = DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => $workspaceId, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $periodId = DB::table('accounting_periods')->insertGetId([
            'workspace_id' => $workspaceId, 'fiscal_year_id' => $fiscalYearId, 'name' => 'أغسطس',
            'starts_on' => '2026-08-01', 'ends_on' => '2026-08-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => $workspaceId, 'entry_no' => 'FS-TEST-1', 'entry_date' => '2026-08-25',
            'fiscal_year_id' => $fiscalYearId, 'period_id' => $periodId, 'status' => 'posted',
            'posted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $movements = [
            [$cashGroup, 1120, 0], [$bank, 200, 0], [$fixedAsset, 300, 0],
            [$cost, 100, 0], [$activity, 50, 0], [$admin, 20, 0], [$zakat, 10, 0], [$finance, 5, 0], [$otherExpense, 5, 0],
            [$supplier, 0, 400], [$loan, 0, 300], [$capital, 0, 500], [$revenue, 0, 600], [$otherIncome, 0, 10],
        ];
        foreach ($movements as $index => [$accountId, $debit, $credit]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => $workspaceId, 'journal_entry_id' => $entryId, 'accounting_account_id' => $accountId,
                'line_no' => $index + 1, 'debit' => $debit, 'credit' => $credit, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $service = app(FinancialReportService::class);
        $income = $service->incomeStatement('2026-01-01', '2026-08-25');
        $balance = $service->balanceSheet('2026-08-25');

        $this->assertSame(50.0, $income['activity_expenses']);
        $this->assertSame(20.0, $income['administrative_expenses']);
        $this->assertSame(5.0, $income['finance_costs']);
        $this->assertSame(10.0, $income['zakat']);
        $this->assertSame(420.0, $income['net_profit']);

        $this->assertSame(1320.0, $balance['statement']['assets'][0]['total']);
        $this->assertSame(300.0, $balance['statement']['assets'][1]['total']);
        $this->assertSame(400.0, $balance['statement']['liabilities'][0]['total']);
        $this->assertSame(300.0, $balance['statement']['liabilities'][1]['total']);
        $this->assertSame(920.0, $balance['statement']['equity']['total']);
        $this->assertSame(0.0, $balance['difference']);
        $this->assertSame('النقد وما في حكمه', $balance['statement']['assets'][0]['groups'][0]['label']);

        $print = app(FinancialReportController::class)
            ->balanceSheetPrint(Request::create('/accounting/reports/balance-sheet/print', 'GET', ['as_of' => '2026-08-25']), $service);
        $printGroups = collect($print->getData()['groups']);

        $this->assertSame('إجمالي الموجودات', $printGroups[1]['grand_total']['name']);
        $this->assertSame('إجمالي المطلوبات', $printGroups[3]['grand_total']['name']);
        $this->assertSame('إجمالي المطلوبات + حقوق الملكية', $printGroups[4]['grand_total']['name']);
        $this->assertSame([['label' => 'الفرق', 'value' => '0.00']], $print->getData()['totals']);
        $this->assertTrue($print->getData()['strictMonochrome']);
        $this->assertTrue($print->getData()['config']['report_monochrome_table']);
        $this->assertSame('#000000', $print->getData()['config']['primary_color']);
        $this->assertSame('#000000', $print->getData()['config']['secondary_color']);
        $this->assertSame('#000000', $print->getData()['config']['text_color']);
        $this->assertSame('#ffffff', $print->getData()['config']['header_background_color']);
        $this->assertFalse($print->getData()['config']['show_header_background']);
        $this->assertFalse($print->getData()['config']['zebra_striping']);

        $incomePrint = app(FinancialReportController::class)
            ->incomeStatementPrint(Request::create('/accounting/reports/income-statement/print', 'GET', [
                'from' => '2026-01-01',
                'to' => '2026-08-25',
            ]), $service);
        $incomeRows = collect($incomePrint->getData()['groups'][0]['rows']);

        $this->assertTrue($incomePrint->getData()['strictMonochrome']);
        $this->assertTrue($incomePrint->getData()['config']['report_monochrome_table']);
        $this->assertSame('#000000', $incomePrint->getData()['config']['primary_color']);
        $this->assertSame('#000000', $incomePrint->getData()['config']['secondary_color']);
        $this->assertSame('#000000', $incomePrint->getData()['config']['text_color']);
        $this->assertSame([
            'مجمل الدخل',
            'صافي الدخل من النشاط',
            'صافي الدخل قبل الزكاة',
            'صافي دخل السنة',
        ], $incomeRows->where('_emphasis', true)->pluck('label')->values()->all());
    }

    private function account(int $workspaceId, ?int $parentId, string $code, string $name, string $type, string $normalBalance, bool $isGroup, int $level): int
    {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => $parentId,
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => $isGroup,
            'is_system' => false,
            'allow_manual_entries' => ! $isGroup,
            'level' => $level,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
