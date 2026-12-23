<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Warehouse;
use App\Services\AccountingPostingService;
use App\Services\FinancialReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrialBalanceDifferenceDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_holding_accounts_are_shown_and_only_unbalanced_entries_explain_the_difference(): void
    {
        $holding = $this->account('11310001', 'مخزن حيازة العرض', 'asset', 'debit');
        $liability = $this->account('21310001', 'مستحقات أصحاب القطع', 'liability', 'credit');

        Warehouse::create([
            'name' => 'مستودع العرض',
            'code' => 'OFF-01',
            'type' => 'offer',
            'offer_holding_account_id' => $holding->id,
        ]);

        $balancedEntry = app(AccountingPostingService::class)->createDraft('استلام قطع عرض', [
            ['accounting_account_id' => $holding->id, 'debit' => 55700],
            ['accounting_account_id' => $liability->id, 'credit' => 55700],
        ]);
        $balancedEntry = app(AccountingPostingService::class)->post($balancedEntry);

        $unbalancedEntry = AccountingJournalEntry::create([
            'entry_no' => 'JE-UNBALANCED-001',
            'entry_date' => now()->toDateString(),
            'description' => 'قيد فرق اختباري',
            'fiscal_year_id' => $balancedEntry->fiscal_year_id,
            'period_id' => $balancedEntry->period_id,
            'status' => 'posted',
            'is_imbalance_exception' => true,
            'imbalance_exception_difference' => 100,
        ]);
        $unbalancedEntry->lines()->create([
            'accounting_account_id' => $liability->id,
            'line_no' => 1,
            'debit' => 100,
            'credit' => 0,
        ]);

        $data = app(FinancialReportService::class)->trialBalance();

        $this->assertSame(55800.0, $data['totalDebit']);
        $this->assertSame(55700.0, $data['totalCredit']);
        $this->assertSame(100.0, round($data['totalDebit'] - $data['totalCredit'], 2));
        $this->assertTrue($data['differenceDetails']['hidden_accounts']->isEmpty());
        $this->assertSame(55700.0, $data['balances'][$holding->id]['debit']);
        $this->assertSame(100.0, $data['differenceDetails']['unbalanced_entries']->first()['difference']);
        $this->assertSame(100.0, $data['differenceDetails']['total']);
    }

    private function account(string $code, string $name, string $type, string $normalBalance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code,
            'name_ar' => $name,
            'account_type' => $type,
            'normal_balance' => $normalBalance,
            'is_group' => false,
            'is_active' => true,
        ]);
    }
}
