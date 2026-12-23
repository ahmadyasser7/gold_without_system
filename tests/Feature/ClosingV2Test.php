<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\CashAccount;
use App\Models\DailyClosing;
use App\Models\Employee;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الإقفال الشهري بواجهة V2. */
class ClosingV2Test extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::create(['name' => 'مدير', 'email' => 'cl-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $this->account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $this->account->id, 'is_admin' => true]);
        $l = AccountingAccount::create(['code' => 'C900', 'name_ar' => 'صندوق', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        CashAccount::create(['name' => 'صندوق الإقفال', 'type' => 'cash', 'ledger_account_id' => $l->id, 'opening_balance' => 0, 'is_active' => true]);
    }

    private function v2()
    {
        return $this->actingAs($this->account)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_index_empty_then_close_and_show_and_reopen(): void
    {
        $this->v2()->get(route('reports.daily-closing.index'))->assertOk()->assertSee('gk-root', false)->assertSee('لا توجد إقفالات');

        $month = now()->subMonth()->format('Y-m');
        $this->v2()->get(route('reports.daily-closing.create', ['month' => $month]))->assertOk()->assertSee('صندوق الإقفال')->assertSee('fClose', false);
        $this->v2()->post(route('reports.daily-closing.store'), ['closing_month' => $month, 'notes' => 'اختبار'])->assertRedirect();

        $c = DailyClosing::firstOrFail();
        $this->v2()->get(route('reports.daily-closing.index'))->assertOk()->assertSee('مُقفل');
        $this->v2()->get(route('reports.daily-closing.show', $c))->assertOk()->assertSee('صندوق الإقفال')->assertSee('اختبار')->assertSee('فتح الشهر مجددًا');

        $this->v2()->post(route('reports.daily-closing.reopen', $c))->assertRedirect();
        $this->v2()->get(route('reports.daily-closing.show', $c))->assertOk()->assertSee('إقفال الشهر مرة أخرى');
    }
}
