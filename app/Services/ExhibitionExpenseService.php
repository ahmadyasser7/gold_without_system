<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingCostCenter;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionExpensePayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExhibitionExpenseService
{
    private const VAT_ACCOUNT_CODE = '12110001';

    private const PAYABLE_ACCOUNT_CODE = '22050016';

    public function __construct(private AccountingPostingService $posting) {}

    /**
     * ترحيل مصروف معرض: مدين حساب المصروف (بمركز التكلفة) + ضريبة مدخلات، دائن الصندوق و/أو التزام مستحق.
     */
    public function postExpense(ExhibitionExpense $expense): ExhibitionExpense
    {
        if ($expense->status !== 'draft') {
            throw ValidationException::withMessages(['expense' => 'هذا المصروف مُرحّل بالفعل.']);
        }

        $total = $expense->total();
        $paidNow = round((float) $expense->paid_now, 2);

        if ($paidNow > $total) {
            throw ValidationException::withMessages(['paid_now' => 'المبلغ المدفوع أكبر من إجمالي المصروف.']);
        }
        if ($paidNow > 0 && ! $expense->cash_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر الصندوق المدفوع منه.']);
        }

        return DB::transaction(function () use ($expense, $total, $paidNow) {
            $costCenter = AccountingCostCenter::forExhibition($expense->exhibition);

            $lines = [
                ['accounting_account_id' => $expense->accounting_account_id, 'debit' => $expense->amount, 'cost_center_id' => $costCenter->id],
            ];

            if ((float) $expense->tax_amount > 0) {
                $lines[] = ['accounting_account_id' => $this->accountId(self::VAT_ACCOUNT_CODE), 'debit' => $expense->tax_amount];
            }

            $remaining = round($total - $paidNow, 2);

            if ($paidNow > 0) {
                $lines[] = ['accounting_account_id' => $expense->cashAccount->ledger_account_id ?? $this->cashLedgerAccountId($expense), 'credit' => $paidNow];
            }
            if ($remaining > 0) {
                $lines[] = ['accounting_account_id' => $this->accountId(self::PAYABLE_ACCOUNT_CODE), 'credit' => $remaining];
            }

            $entry = $this->posting->createDraft(
                'مصروف معرض '.$expense->exhibition->name.' — '.$expense->categoryLabel(),
                $lines,
                $expense->expense_date->toDateString(),
                'exhibition_expense',
                $expense->id,
            );
            $this->posting->post($entry);

            $expense->update([
                'journal_entry_id' => $entry->id,
                'status' => 'posted',
                'posted_at' => now(),
                'payment_status' => $remaining <= 0 ? 'paid' : ($paidNow > 0 ? 'partial' : 'unpaid'),
            ]);

            return $expense->fresh();
        });
    }

    /**
     * إضافة دفعة تسديد إضافية لمصروف معرض (يدعم الدفع الجزئي على أكثر من مرة).
     */
    public function addPayment(ExhibitionExpense $expense, array $data): ExhibitionExpensePayment
    {
        if ($expense->status !== 'posted') {
            throw ValidationException::withMessages(['expense' => 'لا يمكن تسديد مصروف غير مُرحّل.']);
        }

        $amount = round((float) $data['amount'], 2);
        $remaining = $expense->remaining();

        if ($amount <= 0 || $amount > $remaining) {
            throw ValidationException::withMessages(['amount' => 'المبلغ يجب أن يكون أكبر من صفر ولا يتجاوز المتبقي ('.number_format($remaining, 2).').']);
        }

        return DB::transaction(function () use ($expense, $data, $amount) {
            $cashAccount = \App\Models\CashAccount::findOrFail($data['cash_account_id']);
            if (! $cashAccount->ledger_account_id) {
                throw ValidationException::withMessages(['cash_account_id' => 'الصندوق غير مربوط بحساب بشجرة الحسابات بعد.']);
            }

            $payment = $expense->payments()->create([
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'cash_account_id' => $cashAccount->id,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $entry = $this->posting->createDraft(
                'تسديد مصروف معرض '.$expense->exhibition->name.' — '.$expense->categoryLabel(),
                [
                    ['accounting_account_id' => $this->accountId(self::PAYABLE_ACCOUNT_CODE), 'debit' => $amount],
                    ['accounting_account_id' => $cashAccount->ledger_account_id, 'credit' => $amount],
                ],
                $data['payment_date'],
                'exhibition_expense_payment',
                $payment->id,
            );
            $this->posting->post($entry);
            $payment->update(['journal_entry_id' => $entry->id]);

            $expense->load('payments');
            $expense->update([
                'payment_status' => $expense->remaining() <= 0 ? 'paid' : 'partial',
            ]);

            return $payment;
        });
    }

    private function accountId(string $code): int
    {
        return AccountingAccount::where('code', $code)->firstOrFail()->id;
    }

    private function cashLedgerAccountId(ExhibitionExpense $expense): int
    {
        if (! $expense->cashAccount || ! $expense->cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'الصندوق غير مربوط بحساب بشجرة الحسابات بعد.']);
        }

        return $expense->cashAccount->ledger_account_id;
    }
}
