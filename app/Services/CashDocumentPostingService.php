<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashDocumentPostingService
{
    public function __construct(
        private AccountingPostingService $posting,
        private FinancialReportService $financialReport,
        private ExhibitionCashBoxService $exhibitionCashBox,
    ) {}

    /**
     * @param  array<int, array{accounting_account_id: int, credit: float, description?: ?string}>|null  $counterLines  أسطر دائنة بديلة للحساب المقابل
     *         الواحد (يستعملها إرجاع سند صرف مرتبط بقطع مستحقة ليعكس نفس حسابات قيد السند الأصلي).
     */
    public function postReceipt(ReceiptVoucher $voucher, ?array $counterLines = null): ReceiptVoucher
    {
        if ($voucher->status !== 'draft') {
            throw ValidationException::withMessages(['voucher' => 'هذا السند مُرحّل بالفعل.']);
        }

        $cashLedgerAccountId = $this->cashLedgerAccountId($voucher->cashAccount);
        $counterAccountId = $this->counterAccountId($voucher->payer_type, $voucher->counter_account_id);

        return DB::transaction(function () use ($voucher, $cashLedgerAccountId, $counterAccountId, $counterLines) {
            $partyId = $voucher->customer_id ?? $voucher->supplier_id ?? $voucher->employee_id;
            $creditLines = $counterLines !== null
                ? array_map(fn ($l) => $l + ['party_type' => $voucher->payer_type, 'party_id' => $partyId], $counterLines)
                : [['accounting_account_id' => $counterAccountId, 'credit' => $voucher->amount, 'party_type' => $voucher->payer_type, 'party_id' => $partyId]];

            $entry = $this->posting->createDraft(
                'سند قبض '.$voucher->voucher_no,
                [
                    ['accounting_account_id' => $cashLedgerAccountId, 'debit' => $voucher->amount],
                    ...$creditLines,
                ],
                entryDate: $voucher->voucher_date->toDateString(),
                sourceType: 'receipt_voucher',
                sourceId: $voucher->id,
            );
            $this->posting->post($entry);

            $voucher->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now()]);

            return $voucher->fresh();
        });
    }

    /**
     * @param  array<int, array{account_id: ?int, amount: float, description: string}>  $dueSplits  مبالغ مخصصة لقطع مستحقة (سند مرتبط بقطع):
     *         تُقيَّد مدينًا على حساب التزامها (account_id) أو على الحساب المقابل إن كان null، وما تبقى من مبلغ السند يبقى دفعة عامة
     *         على الحساب المقابل. لا قيد إضافي: القيد واحد مجموعه مبلغ السند.
     */
    public function postPayment(PaymentVoucher $voucher, array $dueSplits = []): PaymentVoucher
    {
        return DB::transaction(function () use ($voucher, $dueSplits) {
            $voucher = PaymentVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($voucher->status !== 'draft') {
                throw ValidationException::withMessages(['voucher' => 'هذا السند مُرحّل بالفعل.']);
            }

            $cashAccount = CashAccount::whereKey($voucher->cash_account_id)->lockForUpdate()->firstOrFail();
            $this->assertSufficientPaymentCash(
                $cashAccount,
                (float) $voucher->amount,
                $voucher->voucher_date->toDateString()
            );

            $cashLedgerAccountId = $this->cashLedgerAccountId($cashAccount);
            $counterAccountId = $this->paymentCounterAccountId($voucher);
            $partyId = match ($voucher->payee_type) {
                'customer' => $voucher->customer_id,
                'supplier' => $voucher->supplier_id,
                'employee' => $voucher->employee_id,
                default => null,
            };

            $debitLines = [];
            $assigned = 0.0;
            foreach ($dueSplits as $split) {
                if (! $split['account_id']) {
                    continue;
                }
                $debitLines[] = ['accounting_account_id' => $split['account_id'], 'debit' => $split['amount'], 'party_type' => $voucher->payee_type, 'party_id' => $partyId, 'description' => $split['description']];
                $assigned = round($assigned + $split['amount'], 2);
            }
            $counterAmount = round((float) $voucher->amount - $assigned, 2);
            if ($counterAmount > 0.001 || $debitLines === []) {
                array_unshift($debitLines, ['accounting_account_id' => $counterAccountId, 'debit' => $counterAmount > 0.001 ? $counterAmount : $voucher->amount, 'party_type' => $voucher->payee_type, 'party_id' => $partyId]);
            }

            $entry = $this->posting->createDraft(
                'سند صرف '.$voucher->voucher_no,
                [
                    ...$debitLines,
                    ['accounting_account_id' => $cashLedgerAccountId, 'credit' => $voucher->amount],
                ],
                entryDate: $voucher->voucher_date->toDateString(),
                sourceType: 'payment_voucher',
                sourceId: $voucher->id,
            );
            $this->posting->post($entry);

            $voucher->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now()]);

            return $voucher->fresh();
        });
    }

    public function returnPayment(PaymentVoucher $voucher): ReceiptVoucher
    {
        return DB::transaction(function () use ($voucher) {
            $voucher = PaymentVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($voucher->status !== 'posted') {
                throw ValidationException::withMessages(['voucher' => 'إرجاع سند الصرف متاح للسندات المرحّلة فقط.']);
            }

            if ($voucher->return_receipt_voucher_id) {
                throw ValidationException::withMessages(['voucher' => 'تم إرجاع هذا السند مسبقًا.']);
            }

            if (! $voucher->journal_entry_id) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن إرجاع سند صرف بدون قيد محاسبي مرتبط.']);
            }

            if (! in_array($voucher->payee_type, ['customer', 'other'], true)) {
                throw ValidationException::withMessages(['voucher' => 'إرجاع سند الصرف من هذه الشاشة متاح لسندات صرف العملاء فقط.']);
            }

            // سند الصرف الناتج عن إرجاع سند قبض لا يُرجَع بدوره (يُعاد القبض بسند قبض جديد إن لزم).
            if (ReceiptVoucher::where('return_payment_voucher_id', $voucher->id)->exists()) {
                throw ValidationException::withMessages(['voucher' => 'هذا السند هو إرجاع لسند قبض، ولا يمكن إرجاعه مرة أخرى.']);
            }

            $receipt = ReceiptVoucher::create([
                'voucher_no' => ReceiptVoucher::nextNumber(),
                'cash_account_id' => $voucher->cash_account_id,
                'counter_account_id' => $voucher->counter_account_id,
                'voucher_date' => now()->toDateString(),
                'payer_type' => $voucher->payee_type,
                'customer_id' => $voucher->customer_id,
                'supplier_id' => $voucher->supplier_id,
                'employee_id' => $voucher->employee_id,
                'payer_name' => $voucher->payee_type === 'other' ? $voucher->payee_name : null,
                'amount' => $voucher->amount,
                'method' => $voucher->method,
                'reference' => $voucher->voucher_no,
                'status' => 'draft',
                'notes' => 'إرجاع سند صرف '.$voucher->voucher_no,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $linked = app(PaymentVoucherDueService::class)->hasLinkedItems($voucher);
            // سند مرتبط بقطع مستحقة: قيد سنده موزّع على حسابات التزام القطع، فيعكس الإرجاع نفس الأسطر حرفيًا.
            $counterLines = $linked
                ? $voucher->journalEntry->lines->where('debit', '>', 0)->map(fn ($l) => [
                    'accounting_account_id' => $l->accounting_account_id,
                    'credit' => (float) $l->debit,
                    'description' => $l->description,
                ])->values()->all()
                : null;
            $receipt = $this->postReceipt($receipt, $counterLines);

            // إرجاع المبلغ يلغي تسوية القطع المرتبطة بالسند فتعود مستحقة بحالتها قبل السند.
            app(PaymentVoucherDueService::class)->reverse($voucher);

            $voucher->update([
                'return_receipt_voucher_id' => $receipt->id,
                'returned_at' => now(),
            ]);

            return $receipt->fresh(['cashAccount', 'counterAccount', 'journalEntry']);
        });
    }

    /**
     * إلغاء سند قبض مُرحّل بترحيل عكسي: سند صرف جديد بنفس الصندوق والحساب المقابل والطرف والمبلغ والطريقة بتاريخ اليوم،
     * يُرحَّل عبر postPayment (فيأتي معه فحص كفاية رصيد الصندوق وقفل اليوم/الفترة)، ويُسجَّل على سند القبض. كل شيء بمعاملة
     * واحدة: أي فشل (رصيد لا يكفي، فترة مقفلة...) يتراجع عن السند العكسي كاملًا فلا يبقى سند صرف يتيم ولا حقول جزئية.
     * شروط الإرجاع في ReceiptVoucher::returnBlockReason() (مصدر واحد مع الواجهة).
     */
    public function returnReceipt(ReceiptVoucher $voucher): PaymentVoucher
    {
        return DB::transaction(function () use ($voucher) {
            $voucher = ReceiptVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($reason = $voucher->returnBlockReason()) {
                throw ValidationException::withMessages(['voucher' => $reason]);
            }

            $payment = PaymentVoucher::create([
                'voucher_no' => PaymentVoucher::nextNumber(),
                'cash_account_id' => $voucher->cash_account_id,
                'counter_account_id' => $voucher->counter_account_id,
                'voucher_date' => now()->toDateString(),
                'payee_type' => $voucher->payer_type,
                'customer_id' => $voucher->customer_id,
                'supplier_id' => $voucher->supplier_id,
                'employee_id' => $voucher->employee_id,
                'payee_name' => $voucher->payer_type === 'other' ? $voucher->payer_name : null,
                'amount' => $voucher->amount,
                'method' => $voucher->method,
                'reference' => $voucher->voucher_no,
                'status' => 'draft',
                'notes' => 'إرجاع سند قبض '.$voucher->voucher_no,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $payment = $this->postPayment($payment);

            $voucher->update([
                'return_payment_voucher_id' => $payment->id,
                'returned_at' => now(),
            ]);

            return $payment->fresh(['cashAccount', 'counterAccount', 'journalEntry']);
        });
    }

    public function updateReceipt(ReceiptVoucher $voucher, array $attributes): ReceiptVoucher
    {
        return DB::transaction(function () use ($voucher, $attributes) {
            $voucher = ReceiptVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($voucher->status === 'draft') {
                $voucher->update($this->voucherAttributes($attributes));

                return $voucher->fresh();
            }

            if ($voucher->return_payment_voucher_id) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن تعديل سند قبض تم إرجاعه.']);
            }

            if ($voucher->status !== 'posted' || ! $voucher->journalEntry) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن تعديل هذا السند لعدم وجود قيد محاسبي مرتبط به.']);
            }

            $cashAccount = CashAccount::findOrFail($attributes['cash_account_id']);
            $cashLedgerAccountId = $this->cashLedgerAccountId($cashAccount);
            $counterAccountId = $this->counterAccountId($attributes['payer_type'], $attributes['counter_account_id'] ?? null);
            $partyId = $this->partyId($attributes['payer_type'], $attributes);

            // قيد سند القبض قيد مستند لا قيد يدوي — updateEntry() ترفضه صراحةً، وإعادة البناء
            // موسومة بمصدره فيستحيل أن يمس هذا المسار قيد مستند آخر.
            $this->posting->rebuildDocumentEntry($voucher->journalEntry, [
                'entry_date' => $attributes['voucher_date'],
                'description' => 'سند قبض '.$voucher->voucher_no,
                'correction_reason' => $attributes['correction_reason'] ?? null,
            ], [
                ['accounting_account_id' => $cashLedgerAccountId, 'debit' => $attributes['amount'], 'credit' => 0, 'party_type' => null, 'party_id' => null],
                ['accounting_account_id' => $counterAccountId, 'debit' => 0, 'credit' => $attributes['amount'], 'party_type' => $attributes['payer_type'], 'party_id' => $partyId],
            ], 'receipt_voucher', $voucher->id);

            $voucher->update($this->voucherAttributes($attributes));

            return $voucher->fresh();
        });
    }

    public function updatePayment(PaymentVoucher $voucher, array $attributes): PaymentVoucher
    {
        return DB::transaction(function () use ($voucher, $attributes) {
            $voucher = PaymentVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            $cashAccount = CashAccount::whereKey($attributes['cash_account_id'])->lockForUpdate()->firstOrFail();

            if ($voucher->status === 'draft') {
                $this->assertSufficientPaymentCash(
                    $cashAccount,
                    (float) $attributes['amount'],
                    $attributes['voucher_date']
                );
                $voucher->update($this->voucherAttributes($attributes));

                return $voucher->fresh();
            }

            if ($voucher->return_receipt_voucher_id) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن تعديل سند صرف تم إرجاعه.']);
            }

            // سند الصرف العكسي الناتج عن إرجاع سند قبض: تعديل مبلغه/صندوقه/تاريخه يُفسد الإرجاع الكامل فيبقى سند القبض «مُرجَعًا»
            // والقيد ناقص أو في صندوق آخر. يُصحَّح بسند جديد لا بتعديل العكسي.
            if (ReceiptVoucher::where('return_payment_voucher_id', $voucher->id)->exists()) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن تعديل سند صرف هو إرجاع لسند قبض.']);
            }

            if ($voucher->status !== 'posted' || ! $voucher->journalEntry) {
                throw ValidationException::withMessages(['voucher' => 'لا يمكن تعديل هذا السند لعدم وجود قيد محاسبي مرتبط به.']);
            }

            // سند مرتبط بقطع مستحقة: التسوية مبنية على مبلغه وطرفه وصندوقه وتاريخه وحسابه المقابل، فتُقفل هذه الحقول
            // (المسموح فقط البيانات الوصفية). لتصحيحها: إرجاع السند (يعيد حالة القطع) وإنشاء سند جديد.
            if (app(PaymentVoucherDueService::class)->hasLinkedItems($voucher)) {
                $same = fn ($a, $b) => (string) $a === (string) $b;
                if (! $same($attributes['cash_account_id'], $voucher->cash_account_id)
                    || ! $same($attributes['voucher_date'], $voucher->voucher_date->toDateString())
                    || ! $same($attributes['payee_type'], $voucher->payee_type)
                    || ! $same($attributes['customer_id'] ?? null, $voucher->customer_id)
                    || ! $same($attributes['supplier_id'] ?? null, $voucher->supplier_id)
                    || ! $same($attributes['counter_account_id'] ?? null, $voucher->counter_account_id)
                    || abs((float) $attributes['amount'] - (float) $voucher->amount) > 0.001) {
                    throw ValidationException::withMessages(['voucher' => 'هذا السند مرتبط بقطع مستحقة الدفع، فلا يمكن تعديل مبلغه أو طرفه أو صندوقه أو تاريخه أو حسابه المقابل. أرجع السند ثم أنشئ سندًا جديدًا.']);
                }

                $voucher->update(array_intersect_key($this->voucherAttributes($attributes), array_flip(['method', 'reference', 'notes'])));

                return $voucher->fresh();
            }

            $oldPaymentIsIncluded = (int) $voucher->cash_account_id === (int) $cashAccount->id
                && $voucher->voucher_date->toDateString() <= $attributes['voucher_date'];
            $this->assertSufficientPaymentCash(
                $cashAccount,
                (float) $attributes['amount'],
                $attributes['voucher_date'],
                $oldPaymentIsIncluded ? (float) $voucher->amount : 0
            );

            $cashLedgerAccountId = $this->cashLedgerAccountId($cashAccount);
            $counterAccountId = $this->paymentCounterAccountIdFromAttributes($attributes);
            $partyId = $this->partyId($attributes['payee_type'], $attributes);

            $this->posting->rebuildDocumentEntry($voucher->journalEntry, [
                'entry_date' => $attributes['voucher_date'],
                'description' => 'سند صرف '.$voucher->voucher_no,
                'correction_reason' => $attributes['correction_reason'] ?? null,
            ], [
                ['accounting_account_id' => $counterAccountId, 'debit' => $attributes['amount'], 'credit' => 0, 'party_type' => $attributes['payee_type'], 'party_id' => $partyId],
                ['accounting_account_id' => $cashLedgerAccountId, 'debit' => 0, 'credit' => $attributes['amount'], 'party_type' => null, 'party_id' => null],
            ], 'payment_voucher', $voucher->id);

            $voucher->update($this->voucherAttributes($attributes));

            return $voucher->fresh();
        });
    }

    public function postTransfer(CashTransfer $transfer): CashTransfer
    {
        if ($transfer->status !== 'draft') {
            throw ValidationException::withMessages(['transfer' => 'هذا التحويل مُرحّل بالفعل.']);
        }

        $fromLedger = $this->cashLedgerAccountId($transfer->fromAccount);
        $toLedger = $this->cashLedgerAccountId($transfer->toAccount);

        if ($fromLedger === $toLedger) {
            throw ValidationException::withMessages(['transfer' => 'يجب أن يرتبط صندوق الوجهة بحساب محاسبي مختلف عن صندوق المصدر.']);
        }

        $this->assertSufficientCash($transfer->fromAccount, (float) $transfer->amount, $transfer->transfer_date->toDateString());

        return DB::transaction(function () use ($transfer, $fromLedger, $toLedger) {
            $entry = $this->posting->createDraft(
                'تحويل بين صناديق '.$transfer->transfer_no,
                [
                    ['accounting_account_id' => $toLedger, 'debit' => $transfer->amount],
                    ['accounting_account_id' => $fromLedger, 'credit' => $transfer->amount],
                ],
                entryDate: $transfer->transfer_date->toDateString(),
                sourceType: 'cash_transfer',
                sourceId: $transfer->id,
            );
            $this->posting->post($entry);

            $transfer->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now()]);

            return $transfer->fresh();
        });
    }

    /**
     * يمنع حفظ/ترحيل تحويل لو رصيد صندوق المصدر الحالي (كما بتاريخ التحويل) أقل من
     * المبلغ — نفس نمط assertSufficientCash() بـPurchaseDocumentPostingService. عامة
     * (public) حتى يستدعيها CashTransferController::store() أيضًا وقت الحفظ كمسودة،
     * لا وقت الترحيل فقط.
     */
    public function assertSufficientCash(CashAccount $cashAccount, float $amount, string $asOfDate): void
    {
        if (\App\Support\DocumentEditFeatures::allowNegativeCash()) {
            return;
        }

        $balance = $this->availableBalance($cashAccount, $asOfDate);

        if ($balance < $amount - 0.01) {
            throw ValidationException::withMessages([
                'from_cash_account_id' => 'رصيد صندوق "'.$cashAccount->name.'" الحالي ('.number_format($balance, 2).' ر.س) أقل من مبلغ التحويل ('.number_format($amount, 2).' ر.س).',
            ]);
        }
    }

    /**
     * Ensure a payment voucher cannot overdraw its selected cash account.
     * The optional adjustment is used while editing a posted voucher, because
     * its old amount is already included in the current ledger balance.
     */
    public function assertSufficientPaymentCash(
        CashAccount $cashAccount,
        float $amount,
        string $asOfDate,
        float $balanceAdjustment = 0
    ): void {
        if (\App\Support\DocumentEditFeatures::allowNegativeCash()) {
            return;
        }

        $availableBalance = $this->availableBalance($cashAccount, $asOfDate) + $balanceAdjustment;

        if ($availableBalance < $amount - 0.01) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'رصيد صندوق "'.$cashAccount->name.'" المتاح ('.number_format($availableBalance, 2).' ر.س) لا يكفي مبلغ سند الصرف ('.number_format($amount, 2).' ر.س).',
            ]);
        }
    }

    /**
     * الرصيد "المتاح فعليًا" لصندوق — للصناديق العادية هو رصيد دفتر الأستاذ (GL) كالمعتاد،
     * ولصناديق المعارض (exhibition_id مش فارغ) هو الرصيد التشغيلي (ExhibitionCashBoxService)
     * بدل GL، لأن مبيعات/مصاريف المعرض تُرحَّل محاسبيًا بشكل مؤجل فلا قيود فعلية على صندوق
     * المعرض قبل الإقفال — فحص السيولة بناءً على GL كان يرفض أي تحويل/صرف رغم توفر النقدية
     * فعليًا بالصندوق.
     */
    private function availableBalance(CashAccount $cashAccount, string $asOfDate): float
    {
        if ($cashAccount->exhibition_id) {
            return $this->exhibitionCashBox->operationalBalance($cashAccount);
        }

        return (float) $this->financialReport
            ->generalLedger($this->cashLedgerAccountId($cashAccount), null, $asOfDate)['closing_balance'];
    }

    private function cashLedgerAccountId($cashAccount): int
    {
        if (! $cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account' => 'الصندوق "'.$cashAccount->name.'" غير مربوط بحساب بشجرة الحسابات بعد.']);
        }

        return $cashAccount->ledger_account_id;
    }

    private function counterAccountId(string $payerType, ?int $explicitAccountId): int
    {
        if ($payerType === 'other') {
            if (! $explicitAccountId) {
                throw ValidationException::withMessages(['counter_account_id' => 'اختر الحساب المقابل.']);
            }

            return $explicitAccountId;
        }

        // عميل/مورد: لازم يُختار حساب رقابة العميل/المورد يدويًا حاليًا (بدون خرائط تلقائية بعد)
        if (! $explicitAccountId) {
            throw ValidationException::withMessages(['counter_account_id' => 'اختر حساب رقابة العميل/المورد.']);
        }

        return $explicitAccountId;
    }

    private function paymentCounterAccountId(PaymentVoucher $voucher): int
    {
        if (! $voucher->counter_account_id) {
            throw ValidationException::withMessages(['counter_account_id' => 'اختر الحساب المقابل.']);
        }

        return $voucher->counter_account_id;
    }

    private function paymentCounterAccountIdFromAttributes(array $attributes): int
    {
        if (! ($attributes['counter_account_id'] ?? null)) {
            throw ValidationException::withMessages(['counter_account_id' => 'اختر الحساب المقابل.']);
        }

        return (int) $attributes['counter_account_id'];
    }

    private function partyId(string $partyType, array $attributes): ?int
    {
        return match ($partyType) {
            'customer' => isset($attributes['customer_id']) ? (int) $attributes['customer_id'] : null,
            'supplier' => isset($attributes['supplier_id']) ? (int) $attributes['supplier_id'] : null,
            'employee' => isset($attributes['employee_id']) ? (int) $attributes['employee_id'] : null,
            default => null,
        };
    }

    private function voucherAttributes(array $attributes): array
    {
        unset($attributes['correction_reason']);

        $partyType = $attributes['payer_type'] ?? $attributes['payee_type'] ?? 'other';
        $attributes['customer_id'] = $partyType === 'customer' ? ($attributes['customer_id'] ?? null) : null;
        $attributes['supplier_id'] = $partyType === 'supplier' ? ($attributes['supplier_id'] ?? null) : null;
        $attributes['employee_id'] = $partyType === 'employee' ? ($attributes['employee_id'] ?? null) : null;

        if (array_key_exists('payer_name', $attributes)) {
            $attributes['payer_name'] = $partyType === 'other' ? $attributes['payer_name'] : null;
        }

        if (array_key_exists('payee_name', $attributes)) {
            $attributes['payee_name'] = $partyType === 'other' ? $attributes['payee_name'] : null;
            $attributes['employee_payment_type'] = $partyType === 'employee'
                ? ($attributes['employee_payment_type'] ?? null)
                : null;
        }

        return $attributes;
    }
}
