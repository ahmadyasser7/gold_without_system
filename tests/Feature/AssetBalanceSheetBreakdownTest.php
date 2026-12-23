<?php

namespace Tests\Feature;

use App\Http\Controllers\FinancialReportController;
use App\Models\AccountingAccount;
use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Models\CashAccount;
use App\Services\FinancialReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetBalanceSheetBreakdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_sheet_lists_cost_accumulated_depreciation_and_net_value_for_each_asset(): void
    {
        $assetRoot = $this->account(null, '1', 'الأصول', 'asset', 'debit', true, 1);
        $current = $this->account($assetRoot->id, '12', 'الأصول المتداولة', 'asset', 'debit', true, 2);
        $cashLedger = $this->account($current->id, '1201', 'الصندوق', 'asset', 'debit', false, 3);
        $fixed = $this->account($assetRoot->id, '11', 'الأصول غير المتداولة', 'asset', 'debit', true, 2);
        $furniture = $this->account($fixed->id, '11010001', 'الأثاث', 'asset', 'debit', false, 3);
        $accumulated = $this->account($fixed->id, '11020001', 'مجمع إهلاك الأثاث', 'asset', 'credit', false, 3);
        $expenseRoot = $this->account(null, '5', 'المصروفات', 'expense', 'debit', true, 1);
        $expense = $this->account($expenseRoot->id, '5201', 'مصروف إهلاك الأثاث', 'expense', 'debit', false, 2);
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);

        [$yearId, $periodId] = $this->period();
        $purchaseEntry = $this->entry($yearId, $periodId, 'ASSET-1', '2026-01-01', [
            [$furniture->id, 100000, 0], [$cashLedger->id, 0, 100000],
        ]);
        $depreciationEntry = $this->entry($yearId, $periodId, 'DEP-1', '2026-12-31', [
            [$expense->id, 19000, 0], [$accumulated->id, 0, 19000],
        ]);

        $asset = Asset::create([
            'name' => 'الأثاث', 'accounting_account_id' => $furniture->id,
            'accumulated_depreciation_account_id' => $accumulated->id,
            'depreciation_expense_account_id' => $expense->id, 'cash_account_id' => $cash->id,
            'purchase_date' => '2026-01-01', 'cost' => 100000, 'residual_value' => 0,
            'useful_life_years' => 5, 'depreciation_rate' => 19, 'journal_entry_id' => $purchaseEntry,
        ]);
        AssetDepreciation::create([
            'asset_id' => $asset->id, 'depreciation_date' => '2026-12-31', 'period_year' => 2026,
            'amount' => 19000, 'status' => 'posted', 'journal_entry_id' => $depreciationEntry, 'posted_at' => now(),
        ]);

        $service = app(FinancialReportService::class);
        $data = $service->balanceSheet('2026-12-31');
        $nonCurrent = collect($data['statement']['assets'])->firstWhere('label', 'الموجودات غير المتداولة');
        $registered = collect($nonCurrent['groups'])->firstWhere('label', 'الأصول الثابتة المسجلة');

        $this->assertSame(100000.0, $registered['assets'][0]['cost']);
        $this->assertSame(19000.0, $registered['assets'][0]['accumulated_depreciation']);
        $this->assertSame(81000.0, $registered['assets'][0]['net_book_value']);

        $print = app(FinancialReportController::class)->balanceSheetPrint(
            Request::create('/accounting/reports/balance-sheet/print', 'GET', ['as_of' => '2026-12-31']),
            $service,
        );
        $labels = collect($print->getData()['groups'])->flatMap(fn ($group) => $group['rows'])->pluck('name');
        $this->assertTrue($labels->contains('(-) مجمع إهلاك الأثاث'));
        $this->assertTrue($labels->contains('صافي قيمة الأثاث'));
    }

    private function account(?int $parentId, string $code, string $name, string $type, string $normal, bool $group, int $level): AccountingAccount
    {
        return AccountingAccount::create([
            'parent_id' => $parentId, 'code' => $code, 'name_ar' => $name, 'account_type' => $type,
            'normal_balance' => $normal, 'is_group' => $group, 'is_system' => false,
            'allow_manual_entries' => ! $group, 'level' => $level, 'is_active' => true,
        ]);
    }

    private function period(): array
    {
        $workspaceId = CurrentWorkspace::id();
        $year = DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => $workspaceId, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('accounting_periods')->insertGetId([
            'workspace_id' => $workspaceId, 'fiscal_year_id' => $year, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$year, $period];
    }

    private function entry(int $year, int $period, string $number, string $date, array $lines): int
    {
        $id = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'entry_no' => $number, 'entry_date' => $date,
            'fiscal_year_id' => $year, 'period_id' => $period, 'status' => 'posted', 'posted_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($lines as $index => [$accountId, $debit, $credit]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => CurrentWorkspace::id(), 'journal_entry_id' => $id,
                'accounting_account_id' => $accountId, 'line_no' => $index + 1,
                'debit' => $debit, 'credit' => $credit, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $id;
    }
}
