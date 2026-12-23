<?php

namespace Tests\Feature;

use App\Http\Controllers\CashAccountController;
use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * شاشة الصناديق: الصندوق العادي المربوط بحساب محاسبي يعرض رصيد دفتر الأستاذ (فيه فواتير البيع وكل الحركات)،
 * ولا يظهر «فرق بين الرصيدين» وهميًا لأن حساب «السندات فقط» لا يرى ما لا يمر عبر سندات القبض/الصرف.
 */
class CashAccountsIndexBalancesTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): void
    {
        $account = Account::create(['name' => 'مدير اختبار الصناديق', 'email' => 'cash-index-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $this->actingAs($account);
    }

    public function test_regular_box_shows_the_ledger_balance_without_a_false_difference(): void
    {
        $this->signIn();
        $ledger = AccountingAccount::create(['code' => '11001', 'name_ar' => 'الصندوق', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_active' => true]);
        $revenue = AccountingAccount::create(['code' => '41001', 'name_ar' => 'مبيعات', 'account_type' => 'revenue', 'normal_balance' => 'credit', 'is_group' => false, 'is_active' => true]);
        CashAccount::create(['name' => 'صندوق مبيعات المعرض', 'type' => 'cash', 'ledger_account_id' => $ledger->id, 'opening_balance' => 0, 'is_active' => true]);

        // قيد فاتورة بيع نقدية: يدخل الدفتر ولا يوجد له سند قبض.
        $now = now();
        $fy = DB::table('accounting_fiscal_years')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $period = DB::table('accounting_periods')->insertGetId(['workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $fy, 'name' => 'أكتوبر 2026', 'starts_on' => '2026-10-01', 'ends_on' => '2026-10-31', 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
        $entry = AccountingJournalEntry::create(['entry_no' => 'JE-2026-009001', 'entry_date' => '2026-10-27', 'description' => 'فاتورة بيع SI-2026-000002',
            'fiscal_year_id' => $fy, 'period_id' => $period, 'status' => 'posted', 'source_type' => 'sales_invoice', 'source_id' => 92, 'posted_at' => $now]);
        $entry->lines()->createMany([
            ['accounting_account_id' => $ledger->id, 'line_no' => 1, 'description' => 'نقد', 'debit' => 86199.98, 'credit' => 0],
            ['accounting_account_id' => $revenue->id, 'line_no' => 2, 'description' => 'مبيعات', 'debit' => 0, 'credit' => 86199.98],
        ]);

        $html = app(CashAccountController::class)->index()->with('errors', new ViewErrorBag)->render();

        $this->assertStringContainsString('86,199.98', $html);
        $this->assertStringContainsString('رصيد الصندوق (دفتر الأستاذ)', $html);
        $this->assertStringNotContainsString('فرق بين الرصيدين', $html);
        $this->assertStringNotContainsString('<span class="text-slate-500">الرصيد التشغيلي</span>', $html);
    }

    public function test_box_without_a_ledger_account_still_warns(): void
    {
        $this->signIn();
        CashAccount::create(['name' => 'صندوق بلا ربط', 'type' => 'cash', 'ledger_account_id' => null, 'opening_balance' => 100, 'is_active' => true]);

        $html = app(CashAccountController::class)->index()->with('errors', new ViewErrorBag)->render();

        $this->assertStringContainsString('غير مربوط بحساب محاسبي', $html);
        $this->assertStringContainsString('<span class="text-slate-500">الرصيد التشغيلي</span>', $html);
    }
}
