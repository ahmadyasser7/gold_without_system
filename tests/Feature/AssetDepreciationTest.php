<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Asset;
use App\Models\CashAccount;
use App\Services\AssetDepreciationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetDepreciationTest extends TestCase
{
    use RefreshDatabase;

    public function test_depreciation_is_a_draft_until_user_posts_it(): void
    {
        $asset = $this->asset();
        $service = app(AssetDepreciationService::class);

        $draft = $service->createDraft($asset, '2026-12-31');

        $this->assertSame('draft', $draft->status);
        $this->assertSame('draft', $draft->journalEntry->status);
        $this->assertSame(20000.0, (float) $draft->amount);
        $this->assertSame(0.0, $asset->fresh()->accumulatedDepreciation());
        $this->assertSame(150000.0, $asset->fresh()->netBookValue());

        $expenseLine = $draft->journalEntry->lines->firstWhere('accounting_account_id', $asset->depreciation_expense_account_id);
        $accumulatedLine = $draft->journalEntry->lines->firstWhere('accounting_account_id', $asset->accumulated_depreciation_account_id);

        $this->assertSame(20000.0, (float) $expenseLine->debit);
        $this->assertSame(0.0, (float) $expenseLine->credit);
        $this->assertSame(0.0, (float) $accumulatedLine->debit);
        $this->assertSame(20000.0, (float) $accumulatedLine->credit);

        $service->post($draft);

        $asset = $asset->fresh();
        $this->assertSame(20000.0, $asset->accumulatedDepreciation());
        $this->assertSame(130000.0, $asset->netBookValue());
        $this->assertSame(80000.0, $asset->remainingDepreciableAmount());
        $this->assertSame('posted', $draft->fresh()->status);
        $this->assertSame('posted', $draft->journalEntry->fresh()->status);
        $this->assertSame(['depreciation_draft', 'depreciation_posted'], $asset->movements()->reorder('id')->pluck('movement_type')->all());
    }

    public function test_depreciation_never_reduces_asset_below_residual_value(): void
    {
        $asset = $this->asset();
        $service = app(AssetDepreciationService::class);

        foreach (range(2026, 2030) as $year) {
            $service->post($service->createDraft($asset, $year.'-12-31'));
        }

        $asset = $asset->fresh();
        $this->assertSame(100000.0, $asset->accumulatedDepreciation());
        $this->assertSame(50000.0, $asset->netBookValue());
        $this->assertSame(0.0, $asset->remainingDepreciableAmount());
        $this->assertSame(0.0, $asset->nextDepreciationAmount());

        $this->expectException(ValidationException::class);
        $service->createDraft($asset, '2031-12-31');
    }

    public function test_only_one_depreciation_record_can_be_created_per_year(): void
    {
        $asset = $this->asset();
        $service = app(AssetDepreciationService::class);

        $service->createDraft($asset, '2026-06-30');

        $this->expectException(ValidationException::class);
        $service->createDraft($asset, '2026-12-31');
    }

    private function asset(): Asset
    {
        $assetAccount = $this->account('11010001', 'الأثاث', 'asset', 'debit');
        $accumulatedAccount = $this->account('11020001', 'مجمع إهلاك الأثاث', 'asset', 'credit');
        $expenseAccount = $this->account('52010003', 'مصروف إهلاك الأثاث', 'expense', 'debit');
        $cashLedger = $this->account('12070001', 'الصندوق الرئيسي', 'asset', 'debit');
        $cashAccount = CashAccount::create([
            'name' => 'الصندوق الرئيسي',
            'type' => 'cash',
            'ledger_account_id' => $cashLedger->id,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        return Asset::create([
            'name' => 'أثاث المعرض',
            'accounting_account_id' => $assetAccount->id,
            'accumulated_depreciation_account_id' => $accumulatedAccount->id,
            'depreciation_expense_account_id' => $expenseAccount->id,
            'cash_account_id' => $cashAccount->id,
            'purchase_date' => '2026-01-01',
            'cost' => 150000,
            'residual_value' => 50000,
            'useful_life_years' => 5,
            'depreciation_rate' => 20,
        ]);
    }

    private function account(string $code, string $name, string $type, string $normalBalance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => false,
            'is_system' => false,
            'allow_manual_entries' => true,
            'level' => 4,
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }
}
