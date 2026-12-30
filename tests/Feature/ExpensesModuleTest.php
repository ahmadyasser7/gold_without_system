<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\Expense;
use App\Services\AccountingPostingService;
use App\Support\CurrentWorkspace;
use App\Support\WorkspaceModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** وحدة «المصروفات»: خاصة بـ«وزن بدون مخزون»، مطفأة افتراضيًا، تحت «الحسابات»، وقيدها (المصروف + ضريبة المدخلات / الصندوق). */
class ExpensesModuleTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $cash;

    private AccountingAccount $rent;

    private AccountingAccount $vat;

    private function admin(string $subKind): void
    {
        $a = Account::create(['name' => 'مدير', 'email' => 'ex-'.str()->uuid().'@example.test', 'password' => 'password']);
        $a->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $a->id, 'is_admin' => true]);
        $this->actingAs($a);
        $ws = current_workspace();
        $ws->forceFill(['type' => 'sub', 'sub_kind' => $subKind])->save();
        CurrentWorkspace::set($ws->fresh());
    }

    private function chart(float $cashBalance = 5000): void
    {
        $acc = fn ($code, $name, $type, $bal = 'debit') => AccountingAccount::create(['code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $bal, 'is_group' => false, 'is_active' => true]);
        $cashLedger = $acc('11101', 'الصندوق', 'asset');
        $capital = $acc('31001', 'رأس المال', 'equity', 'credit');
        $this->vat = $acc('12110001', 'ضريبة القيمة المضافة على المشتريات', 'asset');
        $this->rent = $acc('51001', 'الإيجار', 'expense');
        $this->cash = CashAccount::create(['name' => 'الصندوق الرئيسي', 'type' => 'cash', 'ledger_account_id' => $cashLedger->id, 'opening_balance' => 0, 'is_active' => true]);
        if ($cashBalance > 0) {
            $posting = app(AccountingPostingService::class);
            $posting->post($posting->createDraft('رصيد', [['accounting_account_id' => $cashLedger->id, 'debit' => $cashBalance], ['accounting_account_id' => $capital->id, 'credit' => $cashBalance]], '2026-12-01'));
        }
    }

    private function enable(): void
    {
        $this->post(route('settings.modules.toggle', 'expenses'), ['on' => 1])->assertSessionHasNoErrors();
        CurrentWorkspace::set(current_workspace()->fresh());
    }

    public function test_not_offered_for_pieces_or_weight_workspaces(): void
    {
        foreach (['pieces', 'weight'] as $kind) {
            $this->admin($kind);
            $ws = current_workspace();
            $ws->forceFill(['enabled_modules' => ['expenses' => true]])->save();
            CurrentWorkspace::set($ws->fresh());

            $this->assertFalse(WorkspaceModules::enabled('expenses'), $kind);
            $this->get(route('accounting.expenses.index'))->assertNotFound();
            $this->post(route('settings.modules.toggle', 'expenses'), ['on' => 1])->assertSessionHasErrors('module');
        }
    }

    public function test_split_of_amount_by_tax_mode(): void
    {
        $this->assertSame([100.0, 0.0, 100.0], Expense::split(100, 'none'));
        $this->assertSame([100.0, 15.0, 115.0], Expense::split(115, 'inclusive'));
        $this->assertSame([100.0, 15.0, 115.0], Expense::split(100, 'exclusive'));
    }

    public function test_no_stock_off_by_default_then_save_post_and_cancel_with_reversal(): void
    {
        $this->admin('weight_no_stock');
        $this->chart();

        $this->get(route('accounting.expenses.index'))->assertNotFound();
        $this->enable();

        // الرابط تحت قسم «الحسابات» وليس قسمًا جديدًا
        $groups = collect(\App\Support\NavigationRegistry::filterForEmployee(\App\Support\NavigationRegistry::resolved(null), current_employee()))->keyBy('key');
        $item = collect($groups['cash']['items'])->firstWhere('key', 'expenses');
        $this->assertTrue($item['visible'] ?? false);
        $this->assertSame(['cash_accounts', 'receipt_vouchers', 'payment_vouchers', 'cash_transfers', 'expenses'], collect($groups['cash']['items'])->pluck('key')->all());

        $this->get(route('accounting.expenses.index'))->assertOk()->assertSee('مصروف جديد');

        $today = now()->toDateString();
        $this->post(route('accounting.expenses.store'), [
            'expense_date' => $today, 'cash_account_id' => $this->cash->id, 'expense_account_id' => $this->rent->id,
            'description' => 'إيجار المحل', 'tax_mode' => 'inclusive', 'amount' => 1150, 'vendor_name' => 'مكتب العقار', 'post_now' => 1,
        ])->assertRedirect()->assertSessionHas('status');

        $e = Expense::firstOrFail();
        $this->assertSame('posted', $e->status);
        $this->assertSame(['1000.00', '150.00', '1150.00'], [$e->amount, $e->vat_amount, $e->total]);
        $entry = AccountingJournalEntry::with('lines')->findOrFail($e->journal_entry_id);
        $this->assertSame('expense', $entry->source_type);
        $byAccount = $entry->lines->mapWithKeys(fn ($l) => [$l->accounting_account_id => [(float) $l->debit, (float) $l->credit]])->all();
        $this->assertSame([1000.0, 0.0], $byAccount[$this->rent->id]);
        $this->assertSame([150.0, 0.0], $byAccount[$this->vat->id]);
        $this->assertSame([0.0, 1150.0], $byAccount[$this->cash->ledger_account_id]);

        $this->get(route('accounting.expenses.index'))->assertOk()->assertSee($e->expense_no)->assertSee('إيجار المحل');
        config(['ui.test_force_v2' => true]);
        $this->get(route('accounting.expenses.index'))->assertOk()->assertSee($e->expense_no)->assertSee('id="dlg"', false);

        // الإلغاء بعد الترحيل = قيد عكسي بنفس التاريخ
        $this->patch(route('accounting.expenses.cancel', $e))->assertRedirect();
        $e->refresh();
        $this->assertSame('canceled', $e->status);
        $rev = AccountingJournalEntry::with('lines')->findOrFail($e->reversal_entry_id);
        $this->assertSame('expense_reversal', $rev->source_type);
        $this->assertSame($today, $rev->entry_date->toDateString());
        $this->assertEqualsWithDelta(1150.0, (float) $rev->lines->where('accounting_account_id', $this->cash->ledger_account_id)->sum('debit'), 0.001);
    }

    public function test_draft_then_post_and_guards(): void
    {
        $this->admin('weight_no_stock');
        $this->chart(100);
        $this->enable();

        $base = ['expense_date' => now()->toDateString(), 'cash_account_id' => $this->cash->id, 'description' => 'كهرباء', 'tax_mode' => 'none'];

        // حساب غير مصروفات مرفوض
        $this->post(route('accounting.expenses.store'), $base + ['expense_account_id' => $this->vat->id, 'amount' => 50])->assertSessionHasErrors('expense_account_id');
        $this->assertSame(0, Expense::count());

        // مسودة ثم ترحيل يتجاوز رصيد الصندوق = مرفوض وتبقى مسودة
        $this->post(route('accounting.expenses.store'), $base + ['expense_account_id' => $this->rent->id, 'amount' => 500])->assertRedirect();
        $e = Expense::firstOrFail();
        $this->assertSame('draft', $e->status);
        $this->patch(route('accounting.expenses.post', $e))->assertSessionHas('error');
        $this->assertSame('draft', $e->fresh()->status);

        // مسودة تكفي ثم ترحيل
        $this->post(route('accounting.expenses.store'), $base + ['expense_account_id' => $this->rent->id, 'amount' => 80])->assertRedirect();
        $ok = Expense::latest('id')->firstOrFail();
        $this->patch(route('accounting.expenses.post', $ok))->assertSessionHas('status');
        $this->assertSame('posted', $ok->fresh()->status);
        $this->assertNull(AccountingJournalEntry::find($ok->fresh()->journal_entry_id)->lines->firstWhere('accounting_account_id', $this->vat->id));

        // إلغاء المسودة بلا قيد
        $this->patch(route('accounting.expenses.cancel', $e))->assertRedirect();
        $this->assertSame('canceled', $e->fresh()->status);
        $this->assertNull($e->fresh()->reversal_entry_id);
    }
}
