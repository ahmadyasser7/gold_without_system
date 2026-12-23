<?php

namespace Tests\Feature;

use App\Http\Controllers\AssetController;
use App\Models\AccountingAccount;
use App\Models\Asset;
use App\Models\CashAccount;
use App\Services\AccountingPostingService;
use App\Services\AssetDepreciationService;
use App\Support\CurrentWorkspace;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_asset_correction_updates_purchase_entry_and_records_before_and_after_values(): void
    {
        $this->travelTo(Carbon::parse('2026-08-31 12:00:00'));

        $assetRoot = $this->account(null, '1', 'الأصول', 'asset', 'debit', true, 1);
        $fixed = $this->account($assetRoot->id, '11', 'الأصول غير المتداولة الثابتة', 'asset', 'debit', true, 2);
        $assetLedger = $this->account($fixed->id, '1101', 'الأثاث', 'asset', 'debit', false, 3);
        $accumulatedGroup = $this->account($fixed->id, '1102', 'مجمع الإهلاك', 'asset', 'credit', true, 3);
        $accumulated = $this->account($accumulatedGroup->id, '110201', 'مجمع إهلاك الأثاث', 'asset', 'credit', false, 4);
        $current = $this->account($assetRoot->id, '12', 'الأصول المتداولة', 'asset', 'debit', true, 2);
        $cashLedger = $this->account($current->id, '1201', 'الصندوق', 'asset', 'debit', false, 3);
        $expenseRoot = $this->account(null, '5', 'المصروفات', 'expense', 'debit', true, 1);
        $expenseGroup = $this->account($expenseRoot->id, '52', 'مصروفات الإهلاك', 'expense', 'debit', true, 2);
        $expense = $this->account($expenseGroup->id, '5201', 'مصروف إهلاك الأثاث', 'expense', 'debit', false, 3);
        $cash = CashAccount::create(['name' => 'الصندوق', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);

        [$year, $period] = $this->period();
        $entryId = DB::table('accounting_journal_entries')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'entry_no' => 'ASSET-EDIT-1', 'entry_date' => '2026-08-01',
            'description' => 'شراء أصل: أثاث', 'fiscal_year_id' => $year, 'period_id' => $period,
            'status' => 'posted', 'posted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([[$assetLedger->id, 100000, 0], [$cashLedger->id, 0, 100000]] as $index => [$account, $debit, $credit]) {
            DB::table('accounting_journal_entry_lines')->insert([
                'workspace_id' => CurrentWorkspace::id(), 'journal_entry_id' => $entryId,
                'accounting_account_id' => $account, 'line_no' => $index + 1,
                'debit' => $debit, 'credit' => $credit, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $asset = Asset::create([
            'name' => 'أثاث', 'accounting_account_id' => $assetLedger->id,
            'accumulated_depreciation_account_id' => $accumulated->id,
            'depreciation_expense_account_id' => $expense->id, 'cash_account_id' => $cash->id,
            'purchase_date' => '2026-08-01', 'cost' => 100000, 'residual_value' => 10000,
            'useful_life_years' => 5, 'depreciation_rate' => 20, 'journal_entry_id' => $entryId,
        ]);

        $request = Request::create('/assets/'.$asset->id, 'PUT', [
            'name' => 'أثاث الإدارة', 'accounting_account_id' => $assetLedger->id,
            'accumulated_depreciation_account_id' => $accumulated->id,
            'depreciation_expense_account_id' => $expense->id, 'cash_account_id' => $cash->id,
            'purchase_date' => '2026-08-01', 'cost' => '120000', 'residual_value' => '10000',
            'useful_life_years' => '5', 'depreciation_rate' => '20', 'adjustment_date' => '2026-08-31',
            'correction_reason' => 'إضافة تكاليف تجهيز الأصل إلى قيمته', 'notes' => 'بعد المراجعة',
        ]);

        app(AssetController::class)->update(
            $request,
            $asset,
            app(AccountingPostingService::class),
            app(AssetDepreciationService::class),
        );

        $asset = $asset->fresh();
        $movement = $asset->movements()->first();
        $entryLines = $asset->journalEntry->lines()->get();
        $adjustmentEntry = DB::table('accounting_journal_entries')->where('source_type', 'asset_adjustment')->first();
        $assetBalance = DB::table('accounting_journal_entry_lines')
            ->join('accounting_journal_entries as e', 'e.id', '=', 'accounting_journal_entry_lines.journal_entry_id')
            ->where('e.status', 'posted')->where('accounting_account_id', $assetLedger->id)
            ->selectRaw('SUM(debit) - SUM(credit) as balance')->value('balance');

        $this->assertSame(120000.0, (float) $asset->cost);
        $this->assertSame('value_increase', $movement->movement_type);
        $this->assertSame(100000.0, (float) $movement->old_values['cost']);
        $this->assertSame(120000.0, (float) $movement->new_values['cost']);
        $this->assertSame(100000.0, (float) $entryLines->sum('debit'));
        $this->assertSame(100000.0, (float) $entryLines->sum('credit'));
        $this->assertNotNull($adjustmentEntry);
        $this->assertSame(120000.0, (float) $assetBalance);
        $this->assertContains($adjustmentEntry->id, $movement->journal_entry_ids);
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
        $workspace = CurrentWorkspace::id();
        $year = DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => $workspace, 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('accounting_periods')->insertGetId([
            'workspace_id' => $workspace, 'fiscal_year_id' => $year, 'name' => 'أغسطس',
            'starts_on' => '2026-08-01', 'ends_on' => '2026-08-31', 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$year, $period];
    }
}
