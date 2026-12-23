<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoicePayment;
use App\Models\PurchaseReturn;
use App\Models\ReceiptVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * دفعات فواتير الشراء الآجلة. لا قيود مباشرة هنا: كل دفعة = سند صرف يُنشأ ويُرحَّل عبر CashDocumentPostingService
 * (مدين ذمة الطرف، دائن الصندوق/البنك) فيظهر بكشف الطرف دون ازدواج، ويُربط بالفاتورة بجدول purchase_invoice_payments.
 * يُسمح بدفعة أكبر من المتبقي (تصير رصيدًا دائنًا للطرف، بلا قيد إضافي). الإلغاء = سند قبض عكسي بتاريخ اليوم.
 */
class PurchasePaymentService
{
    /** دفعتان متطابقتان (نفس الفاتورة/المبلغ/الصندوق/الموظف) خلال هذه الثواني تُعدّان ضغطة مكررة. */
    private const DUPLICATE_WINDOW_SECONDS = 10;

    public function __construct(
        private CashDocumentPostingService $cashDocuments,
        private VoucherCounterAccountResolver $counterAccounts,
    ) {}

    /**
     * @param  array{amount: float|int|string, payment_date: string, cash_account_id: int, method: string, notes?: ?string, idempotency_key?: ?string}  $data
     */
    public function record(PurchaseInvoice $invoice, array $data, ?int $employeeId = null): PurchaseInvoicePayment
    {
        $amount = round((float) $data['amount'], 2);
        $key = ($data['idempotency_key'] ?? null) ?: null;

        return DB::transaction(function () use ($invoice, $data, $amount, $key, $employeeId) {
            $invoice = PurchaseInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            // إعادة إرسال نفس الطلب (نفس المفتاح) ترجع الدفعة الأولى بدل إنشاء ثانية.
            if ($key && $existing = PurchaseInvoicePayment::where('idempotency_key', $key)->first()) {
                if ($existing->purchase_invoice_id === $invoice->id) {
                    return $existing;
                }
                throw ValidationException::withMessages(['payment' => 'مفتاح الطلب مستخدم لفاتورة أخرى.']);
            }

            if ($invoice->status !== 'posted') {
                throw ValidationException::withMessages(['payment' => 'لا يمكن تسجيل دفعة إلا على فاتورة مُرحّلة (غير ملغاة).']);
            }
            if ($invoice->isImmediate()) {
                throw ValidationException::withMessages(['payment' => 'الفاتورة الفورية مسددة تلقائيًا ولا تقبل دفعات.']);
            }
            if ($invoice->isCashCustomer() || ! in_array($invoice->party_type, ['customer', 'supplier'], true)) {
                throw ValidationException::withMessages(['payment' => 'الدفعات متاحة لفواتير مورد أو عميل مسجّل فقط.']);
            }
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'مبلغ الدفعة يجب أن يكون أكبر من صفر.']);
            }
            if (! in_array($data['method'], ['cash', 'transfer', 'card'], true)) {
                throw ValidationException::withMessages(['method' => 'طريقة الدفع غير صالحة.']);
            }

            $cashAccount = CashAccount::where('is_active', true)->whereNull('exhibition_id')->find($data['cash_account_id']);
            if (! $cashAccount) {
                throw ValidationException::withMessages(['cash_account_id' => 'الصندوق/الحساب المختار غير صالح.']);
            }
            if (! $cashAccount->ledger_account_id) {
                throw ValidationException::withMessages(['cash_account_id' => 'الصندوق "'.$cashAccount->name.'" غير مربوط بحساب بشجرة الحسابات.']);
            }
            if ($employeeId && ! app(EmployeeScopeService::class)->canUseCashAccount((int) $cashAccount->id, \App\Models\Employee::find($employeeId))) {
                throw ValidationException::withMessages(['cash_account_id' => 'ليس لديك صلاحية على هذا الصندوق.']);
            }

            if ($data['payment_date'] < $invoice->invoice_date->toDateString()) {
                throw ValidationException::withMessages(['payment_date' => 'تاريخ الدفعة لا يسبق تاريخ الفاتورة.']);
            }

            $duplicate = PurchaseInvoicePayment::where('purchase_invoice_id', $invoice->id)
                ->whereNull('canceled_at')
                ->where('amount', $amount)
                ->where('created_by_employee_id', $employeeId)
                ->where('created_at', '>=', now()->subSeconds(self::DUPLICATE_WINDOW_SECONDS))
                ->whereHas('paymentVoucher', fn ($q) => $q->where('cash_account_id', $cashAccount->id))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['payment' => 'تم تسجيل دفعة بنفس المبلغ والصندوق قبل لحظات؛ تجاهل إن كانت الضغطة مكررة.']);
            }

            $partyId = $invoice->party_type === 'customer' ? $invoice->customer_id : $invoice->supplier_id;
            $counterAccountId = $this->counterAccounts->forPayment(
                $invoice->party_type,
                $invoice->party_type === 'customer' ? $partyId : null,
                $invoice->party_type === 'supplier' ? $partyId : null,
            );

            $voucher = PaymentVoucher::create([
                'voucher_no' => PaymentVoucher::nextNumber(),
                'cash_account_id' => $cashAccount->id,
                'counter_account_id' => $counterAccountId,
                'voucher_date' => $data['payment_date'],
                'payee_type' => $invoice->party_type,
                'customer_id' => $invoice->party_type === 'customer' ? $partyId : null,
                'supplier_id' => $invoice->party_type === 'supplier' ? $partyId : null,
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $invoice->invoice_no,
                'status' => 'draft',
                'notes' => trim('دفعة على فاتورة شراء '.$invoice->invoice_no.' '.($data['notes'] ?? '')),
                'created_by_employee_id' => $employeeId,
            ]);

            // يتحقق من كفاية رصيد الصندوق ويقفل اليوم/الفترة، وأي فشل يتراجع عن السند والدفعة كاملين.
            $voucher = $this->cashDocuments->postPayment($voucher);

            return PurchaseInvoicePayment::create([
                'purchase_invoice_id' => $invoice->id,
                'payment_voucher_id' => $voucher->id,
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'idempotency_key' => $key,
                'created_by_employee_id' => $employeeId,
            ]);
        });
    }

    /**
     * إلغاء دفعة بسند قبض عكسي (نفس الصندوق والحساب المقابل والطرف) يُرحَّل بتاريخ اليوم، ويُعلَّم السند الأصلي كمُرجَع.
     */
    public function cancel(PurchaseInvoicePayment $payment, ?int $employeeId = null): PurchaseInvoicePayment
    {
        return DB::transaction(function () use ($payment, $employeeId) {
            PurchaseInvoice::whereKey($payment->purchase_invoice_id)->lockForUpdate()->firstOrFail();
            $payment = PurchaseInvoicePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->isCanceled()) {
                throw ValidationException::withMessages(['payment' => 'هذه الدفعة ملغاة مسبقًا.']);
            }

            $voucher = PaymentVoucher::whereKey($payment->payment_voucher_id)->lockForUpdate()->firstOrFail();
            if ($voucher->status !== 'posted' || $voucher->return_receipt_voucher_id) {
                throw ValidationException::withMessages(['payment' => 'سند صرف الدفعة غير مُرحّل أو مُرجَع مسبقًا.']);
            }

            $receipt = ReceiptVoucher::create([
                'voucher_no' => ReceiptVoucher::nextNumber(),
                'cash_account_id' => $voucher->cash_account_id,
                'counter_account_id' => $voucher->counter_account_id,
                'voucher_date' => now()->toDateString(),
                'payer_type' => $voucher->payee_type,
                'customer_id' => $voucher->customer_id,
                'supplier_id' => $voucher->supplier_id,
                'amount' => $voucher->amount,
                'method' => $voucher->method,
                'reference' => $voucher->voucher_no,
                'status' => 'draft',
                'notes' => 'عكس دفعة فاتورة شراء — سند الصرف '.$voucher->voucher_no,
                'created_by_employee_id' => $employeeId,
            ]);
            $receipt = $this->cashDocuments->postReceipt($receipt);

            $voucher->update(['return_receipt_voucher_id' => $receipt->id, 'returned_at' => now()]);
            $payment->update([
                'reversal_receipt_voucher_id' => $receipt->id,
                'canceled_at' => now(),
                'canceled_by_employee_id' => $employeeId,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * قيمة المرتجعات المرحّلة على الفاتورة (شاملة الضريبة بنفس معادلة قيد المرتجع في PurchaseDocumentPostingService):
     * القطعة المفردة بتكلفتها الحالية، وسطر الوزن بنسبة الوزن المرتجع من تكلفة السطر الأصلي. المسودات لا تُحسب.
     */
    public function postedReturnsAmount(PurchaseInvoice $invoice): float
    {
        $returns = PurchaseReturn::where('status', 'posted')
            ->whereHas('lines.purchaseInvoiceLine', fn ($q) => $q->where('purchase_invoice_id', $invoice->id))
            ->with(['lines.jewelryItem', 'lines.purchaseInvoiceLine'])
            ->get();

        $total = 0.0;
        foreach ($returns as $return) {
            foreach ($return->lines as $rline) {
                $original = $rline->purchaseInvoiceLine;
                if (! $original || (int) $original->purchase_invoice_id !== (int) $invoice->id) {
                    continue;
                }

                if ($rline->line_type === 'weight_pool') {
                    $value = (float) $original->weight_g > 0
                        ? round((float) $original->cost * ((float) $rline->weight_g_returned / (float) $original->weight_g), 2)
                        : 0.0;
                } else {
                    $value = (float) ($rline->jewelryItem?->cost ?? $original->cost);
                }

                $total += match ($invoice->tax_mode) {
                    'vat_15' => round($value * 1.15, 2),
                    default => $value, // vat_15_inclusive: التكلفة شاملة أصلًا؛ no_tax: بلا ضريبة
                };
            }
        }

        return round($total, 2);
    }
}
