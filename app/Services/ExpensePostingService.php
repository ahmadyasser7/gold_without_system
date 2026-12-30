<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ترحيل المصروفات وإلغاؤها (وحدة «المصروفات»).
 * القيد: مدين حساب المصروف (الصافي) + مدين ضريبة المشتريات 12110001 (الضريبة) / دائن حساب الصندوق (الإجمالي).
 * الإلغاء بعد الترحيل = قيد عكسي بنفس تاريخ المصروف (فيبقى أثر الشهر صفرًا ويطابق الإقرار الضريبي).
 */
class ExpensePostingService
{
    public const VAT_ACCOUNT_CODE = '12110001';

    public const EXPENSE_TYPES = ['expense', 'other_expense', 'cost_of_sales'];

    public function __construct(
        private AccountingPostingService $posting,
        private CashDocumentPostingService $cash,
        private DailyClosingService $closing,
    ) {}

    /** حسابات المصروفات الفرعية المتاحة للاختيار. */
    public static function expenseAccounts()
    {
        return AccountingAccount::query()
            ->whereIn('account_type', self::EXPENSE_TYPES)
            ->where('is_group', false)->where('is_active', true)
            ->orderBy('code')->get(['id', 'code', 'name_ar', 'account_type']);
    }

    public function post(Expense $expense): Expense
    {
        if ($expense->status !== 'draft') {
            throw ValidationException::withMessages(['expense' => 'هذا المصروف مُرحّل أو ملغى بالفعل.']);
        }

        $expense->loadMissing('cashAccount', 'expenseAccount');
        $date = $expense->expense_date->toDateString();
        $this->closing->assertDateOpen($date, 'expense_date');
        $this->assertExpenseAccount($expense->expenseAccount);
        if (! $expense->cashAccount?->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'الصندوق غير مربوط بحساب بشجرة الحسابات بعد.']);
        }
        $this->cash->assertSufficientPaymentCash($expense->cashAccount, (float) $expense->total, $date);

        return DB::transaction(function () use ($expense, $date) {
            if (! Expense::whereKey($expense->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المصروف مُرحّل بالفعل.']);
            }

            $entry = $this->posting->createDraft('مصروف '.$expense->expense_no.' — '.$expense->description, $this->journalLines($expense), $date, 'expense', $expense->id);
            $this->posting->post($entry);
            $expense->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now()]);

            return $expense->fresh();
        });
    }

    /** إلغاء: المسودة تُلغى مباشرة، والمُرحّل بقيد عكسي بنفس تاريخه. */
    public function cancel(Expense $expense): Expense
    {
        if ($expense->status === 'canceled') {
            throw ValidationException::withMessages(['expense' => 'هذا المصروف ملغى بالفعل.']);
        }
        if ($expense->status === 'draft') {
            $expense->update(['status' => 'canceled']);

            return $expense;
        }

        $date = $expense->expense_date->toDateString();
        $this->closing->assertDateOpen($date, 'expense_date');

        return DB::transaction(function () use ($expense, $date) {
            if (! Expense::whereKey($expense->id)->lockForUpdate()->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['status' => 'تغيّرت حالة المصروف، حدّث الصفحة.']);
            }

            $lines = collect($this->journalLines($expense))->map(fn ($l) => array_filter([
                'accounting_account_id' => $l['accounting_account_id'],
                'debit' => $l['credit'] ?? null,
                'credit' => $l['debit'] ?? null,
                'description' => $l['description'] ?? null,
            ], fn ($v) => $v !== null))->all();
            $entry = $this->posting->createDraft('إلغاء مصروف '.$expense->expense_no, $lines, $date, 'expense_reversal', $expense->id);
            $this->posting->post($entry);
            $expense->update(['reversal_entry_id' => $entry->id, 'status' => 'canceled']);

            return $expense->fresh();
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function journalLines(Expense $expense): array
    {
        $expense->loadMissing('cashAccount');
        $lines = [['accounting_account_id' => $expense->expense_account_id, 'debit' => (float) $expense->amount, 'description' => $expense->description]];
        if ((float) $expense->vat_amount > 0) {
            $vat = AccountingAccount::where('code', self::VAT_ACCOUNT_CODE)->first();
            if (! $vat) {
                throw ValidationException::withMessages(['tax_mode' => 'حساب ضريبة المشتريات ('.self::VAT_ACCOUNT_CODE.') غير موجود بشجرة الحسابات.']);
            }
            $lines[] = ['accounting_account_id' => $vat->id, 'debit' => (float) $expense->vat_amount, 'description' => 'ضريبة مدخلات '.$expense->expense_no];
        }
        $lines[] = ['accounting_account_id' => $expense->cashAccount->ledger_account_id, 'credit' => (float) $expense->total];

        return $lines;
    }

    private function assertExpenseAccount(?AccountingAccount $account): void
    {
        if (! $account || $account->is_group || ! in_array($account->account_type, self::EXPENSE_TYPES, true)) {
            throw ValidationException::withMessages(['expense_account_id' => 'اختر حساب مصروفات فرعيًا (ليس حسابًا رئيسيًا).']);
        }
    }
}
