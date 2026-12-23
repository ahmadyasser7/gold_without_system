<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\Asset;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الأصول الثابتة بواجهة V2 (القائمة والتفاصيل). */
class AssetsV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'av-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function ledger(string $code, string $type = 'asset', string $nb = 'debit'): AccountingAccount
    {
        return AccountingAccount::create(['code' => $code, 'name_ar' => 'حساب '.$code, 'account_type' => $type, 'normal_balance' => $nb, 'is_group' => false, 'is_active' => true]);
    }

    private function asset(): Asset
    {
        return Asset::create([
            'name' => 'سيارة توصيل', 'accounting_account_id' => $this->ledger('A100')->id,
            'accumulated_depreciation_account_id' => $this->ledger('A101', 'asset', 'credit')->id,
            'depreciation_expense_account_id' => $this->ledger('E100', 'expense')->id,
            'cash_account_id' => \App\Models\CashAccount::create(['name' => 'صندوق', 'type' => 'cash', 'ledger_account_id' => $this->ledger('C100')->id, 'opening_balance' => 0, 'is_active' => true])->id,
            'purchase_date' => '2026-01-01', 'cost' => 50000, 'residual_value' => 5000,
            'useful_life_years' => 5, 'depreciation_rate' => 20,
        ]);
    }

    public function test_index_renders_v2_with_asset_row(): void
    {
        $this->asset();
        $res = $this->v2()->get(route('assets.index'));
        $res->assertOk()->assertSee('gk-root', false)->assertSee('سيارة توصيل')->assertSee('50,000.00');
    }

    public function test_index_opens_edit_dialog_state(): void
    {
        $a = $this->asset();
        $this->v2()->get(route('assets.index', ['edit' => $a->id]))->assertOk()->assertSee('سيارة توصيل');
    }

    public function test_show_renders_summary_and_depreciation_dialog(): void
    {
        $a = $this->asset();
        $res = $this->v2()->get(route('assets.show', $a));
        $res->assertOk()->assertSee('جدول الإهلاك')->assertSee('سجل حركات الأصل')->assertSee('45,000.00')->assertSee('id="dlgDep"', false);
    }

    public function test_show_hides_depreciation_button_when_accounts_missing(): void
    {
        $a = $this->asset();
        $a->update(['accumulated_depreciation_account_id' => null]);
        $this->v2()->get(route('assets.show', $a))->assertOk()->assertDontSee('id="dlgDep"', false)->assertSee('اربط حساب مجمع الإهلاك');
    }
}
