<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الصناديق والتحويلات بواجهة V2. */
class CashV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'cv-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    private function ledger(string $code): AccountingAccount
    {
        return AccountingAccount::create(['code' => $code, 'name_ar' => 'نقدية '.$code, 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
    }

    public function test_cash_accounts_list_create_and_edit(): void
    {
        $l = $this->ledger('11101');
        $this->v2()->get(route('accounting.cash-accounts.index'))->assertOk()->assertSee('لا توجد صناديق')->assertSee('id="dlg"', false);

        $this->v2()->post(route('accounting.cash-accounts.store'), ['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'ledger_account_id' => $l->id, 'opening_balance' => 0, 'is_active' => 1, 'default_for_cash' => 1])->assertRedirect();
        $c = CashAccount::where('name', 'الصندوق الرئيسي')->firstOrFail();
        $this->v2()->get(route('accounting.cash-accounts.index'))->assertOk()->assertSee('الصندوق الرئيسي')->assertSee('افتراضي النقد')->assertSee('data-update="'.route('accounting.cash-accounts.update', $c).'"', false);

        $this->v2()->put(route('accounting.cash-accounts.update', $c), ['name' => 'الصندوق المعدّل', 'type' => 'cash', 'ledger_account_id' => $l->id, 'opening_balance' => 0, 'is_active' => 1])->assertRedirect();
        $this->assertSame('الصندوق المعدّل', $c->fresh()->name);
    }

    public function test_transfers_list_and_flow(): void
    {
        $a = CashAccount::create(['name' => 'ص1', 'type' => 'cash', 'ledger_account_id' => $this->ledger('11101')->id, 'opening_balance' => 0, 'is_active' => true]);
        $b = CashAccount::create(['name' => 'ص2', 'type' => 'bank', 'ledger_account_id' => $this->ledger('11102')->id, 'opening_balance' => 0, 'is_active' => true]);
        $t = CashTransfer::create(['transfer_no' => CashTransfer::nextNumber(), 'from_cash_account_id' => $a->id, 'to_cash_account_id' => $b->id, 'transfer_date' => '2026-12-10', 'amount' => 300, 'status' => 'draft']);

        $res = $this->v2()->get(route('accounting.cash-transfers.index'))->assertOk();
        $res->assertSee($t->transfer_no)->assertSee('300.00')->assertSee('data-post="'.route('accounting.cash-transfers.post', $t).'"', false)->assertSee('id="dlg"', false);

        $this->v2()->patch(route('accounting.cash-transfers.cancel', $t))->assertRedirect();
        $this->assertSame('canceled', $t->fresh()->status);
        $this->v2()->get(route('accounting.cash-transfers.index', ['status' => 'canceled']))->assertOk()->assertSee($t->transfer_no);
    }

    public function test_duplicate_ledger_link_is_rejected_with_message(): void
    {
        $l = $this->ledger('11101');
        CashAccount::create(['name' => 'أول', 'type' => 'cash', 'ledger_account_id' => $l->id, 'opening_balance' => 0, 'is_active' => true]);
        $this->v2()->post(route('accounting.cash-accounts.store'), ['name' => 'ثانٍ', 'type' => 'cash', 'ledger_account_id' => $l->id])->assertSessionHasErrors('ledger_account_id');
        $this->assertSame(1, CashAccount::count());
    }
}
