<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Services\AccountingPostingService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** ميزان المراجعة: الرصيد الختامي بعمودين (مدين/دائن) والفرق في جهة الأكبر. */
class TrialBalanceClosingColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_closing_balance_is_split_into_debit_and_credit_columns(): void
    {
        $cash = $this->account('12010001', 'الصندوق', 'asset', 'debit');
        $revenue = $this->account('41010001', 'إيرادات', 'revenue', 'credit');

        $entry = app(AccountingPostingService::class)->createDraft('بيع', [
            ['accounting_account_id' => $cash->id, 'debit' => 1000],
            ['accounting_account_id' => $revenue->id, 'credit' => 1000],
        ]);
        app(AccountingPostingService::class)->post($entry);
        $entry2 = app(AccountingPostingService::class)->createDraft('سحب', [
            ['accounting_account_id' => $revenue->id, 'debit' => 250],
            ['accounting_account_id' => $cash->id, 'credit' => 250],
        ]);
        app(AccountingPostingService::class)->post($entry2);

        $account = Account::create(['name' => 'مالك', 'email' => 'tb-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        $this->actingAs($account);

        $html = $this->get(route('accounting.reports.trial-balance'))->assertOk()->getContent();
        $this->assertStringContainsString('الختامي مدين', $html);
        $this->assertStringContainsString('الختامي دائن', $html);
        // الصندوق: مدين 1,000 ودائن 250 → الختامي مدين 750.00
        $this->assertStringContainsString('750.00', $html);

        $this->get(route('accounting.reports.trial-balance.print'))->assertOk()->assertSee('الختامي مدين')->assertSee('الختامي دائن');
        $this->get(route('accounting.reports.trial-balance.export'))->assertOk();
    }

    private function account(string $code, string $name, string $type, string $normalBalance): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normalBalance,
            'is_group' => false, 'is_active' => true,
        ]);
    }
}
