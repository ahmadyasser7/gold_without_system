<?php

namespace App\Services;

use App\Jobs\SendStoreWebhookJob;
use App\Models\AccountingAccount;
use App\Models\CardType;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\OfferVoucher;
use App\Models\PaymentVoucher;
use App\Models\Quotation;
use App\Models\QuotationReturn;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\Setting;
use App\Models\StoreReservation;
use App\Models\StoreReservationReturn;
use App\Models\Warehouse;
use App\Support\ConsignmentProfitShare;
use App\Support\SalesLineTaxCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesDocumentPostingService
{
    private const VAT_ACCOUNT_CODE = '22090001';

    private const SALES_RETURNS_ACCOUNT_CODE = '41010002';

    private const CUSTOMER_DEPOSIT_ACCOUNT_CODE = '22040001';

    private const SALES_RETURN_REFUND_CLEARING_ACCOUNT_CODE = '22050001';

    public function __construct(
        private AccountingPostingService $posting,
        private PartyAccountProvisioningService $accountProvisioning,
        private CommissionService $commissions,
        private CashDocumentPostingService $cashPosting,
    ) {}

    /**
     * تحويل سند أمانة إلى فاتورة بيع مسودة (بدون ترحيل فوري) — تحمل نفس القطع المحجوزة.
     */
    public function convertQuotationToInvoice(Quotation $quotation, array $data): SalesInvoice
    {
        if (! in_array($quotation->status, ['draft', 'sent', 'approved'], true)) {
            throw ValidationException::withMessages(['quotation' => 'هذا السند لا يمكن تحويله بحالته الحالية.']);
        }

        $quotation->loadMissing('lines.jewelryItem');

        if ($quotation->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'السند لا يحتوي على قطع.']);
        }

        return DB::transaction(function () use ($quotation, $data) {
            $invoice = $this->buildDraftInvoiceFromLines(
                $quotation->customer_id,
                $quotation->lines->map(fn ($l) => [
                    'jewelry_item_id' => $l->jewelry_item_id,
                    'item_condition' => $l->jewelryItem->condition ?? 'new',
                    'cost' => (float) ($l->jewelryItem->cost ?? 0),
                    'qty' => $l->qty,
                    'unit_price' => $l->unit_price,
                    'line_total' => $l->line_total,
                ])->all(),
                'quotation',
                $quotation->id,
                $data,
            );

            $quotation->update(['status' => 'converted']);

            return $invoice;
        });
    }

    /**
     * تحويل سند أمانة تبع المتجر الإلكتروني إلى فاتورة بيع مسودة — نفس آلية convertQuotationToInvoice
     * بالضبط (نفس الـcore)، لكن السند مستقل تمامًا عن جدول quotations. القطعة تبقى store_reserved
     * لين ترحيل الفاتورة يدويًا (نفس سلوك التحويل العادي بدون ترحيل تلقائي).
     */
    public function convertStoreReservationToInvoice(StoreReservation $reservation, array $data): SalesInvoice
    {
        if ($reservation->status !== 'active') {
            throw ValidationException::withMessages(['reservation' => 'هذا السند لا يمكن تحويله بحالته الحالية.']);
        }

        $reservation->loadMissing('lines.jewelryItem');

        if ($reservation->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'السند لا يحتوي على قطع.']);
        }

        return DB::transaction(function () use ($reservation, $data) {
            $invoice = $this->buildDraftInvoiceFromLines(
                $reservation->customer_id,
                $reservation->lines->map(fn ($l) => [
                    'jewelry_item_id' => $l->jewelry_item_id,
                    'item_condition' => $l->jewelryItem->condition ?? 'new',
                    'cost' => (float) ($l->jewelryItem->cost ?? 0),
                    'qty' => $l->qty,
                    'unit_price' => $l->unit_price,
                    'line_total' => $l->line_total,
                ])->all(),
                'store_reservation',
                $reservation->id,
                array_merge($data, ['channel' => 'storefront']),
            );

            StoreReservationReturn::create([
                'return_no' => StoreReservationReturn::nextNumber(),
                'store_reservation_id' => $reservation->id,
                'customer_id' => $reservation->customer_id,
                'outcome' => 'converted',
                'posted_at' => now(),
            ]);

            $reservation->update(['status' => 'purchased']);

            SendStoreWebhookJob::dispatch('reservation.confirmed', [
                'reservation_no' => $reservation->reservation_no,
                'invoice_no' => $invoice->invoice_no,
                'customer_id' => $reservation->customer_id,
            ]);

            return $invoice;
        });
    }

    /**
     * البناء المشترك لفاتورة بيع مسودة من مجموعة أسطر (تُستخدم من تحويل سند أمانة النظام وسند أمانة المتجر معًا).
     *
     * @param  array<int, array{jewelry_item_id:int, item_condition:string, cost:float, qty:int, unit_price:float, line_total:float}>  $lines
     */
    private function buildDraftInvoiceFromLines(int $customerId, array $lines, string $sourceType, int $sourceId, array $data): SalesInvoice
    {
        $lineAmounts = collect($lines)->map(fn ($line) => SalesLineTaxCalculator::calculate(
            (float) $line['unit_price'],
            (float) $line['cost'],
            $line['item_condition'],
            $data['tax_mode'],
        ))->values();

        $subtotal = round($lineAmounts->sum('subtotal'), 2);
        $tax = round($lineAmounts->sum('tax'), 2);
        $total = round($lineAmounts->sum('total'), 2);

        $invoice = SalesInvoice::create([
            'invoice_no' => SalesInvoice::nextNumber(),
            'customer_id' => $customerId,
            'channel' => $data['channel'] ?? 'system',
            'seller_id' => $data['seller_id'] ?? null,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'tax_mode' => $data['tax_mode'],
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'payment_method' => $data['payment_method'] ?? null,
            'cash_account_id' => $data['cash_account_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by_employee_id' => $data['created_by_employee_id'] ?? null,
        ]);

        foreach (array_values($lines) as $index => $line) {
            $invoice->lines()->create([
                'jewelry_item_id' => $line['jewelry_item_id'],
                'item_condition' => $line['item_condition'],
                'qty' => $line['qty'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
                'line_tax' => $lineAmounts[$index]['tax'],
            ]);
        }

        return $invoice;
    }

    /**
     * ترحيل فاتورة بيع: يحوّل القطع لحالة "مباعة" وينشئ القيد المحاسبي (إيراد + ضريبة + تكلفة المبيعات).
     */
    public function postSalesInvoice(SalesInvoice $invoice): SalesInvoice
    {
        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages(['invoice' => 'هذي الفاتورة مُرحّلة بالفعل.']);
        }

        $invoice->loadMissing('lines.jewelryItem.offerVoucherLine.offerVoucher', 'lines.category', 'lines.warehouse', 'customerReservation');

        $this->assertInvoicePostable($invoice);

        $posted = DB::transaction(function () use ($invoice) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! SalesInvoice::whereKey($invoice->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            $this->accountId(self::VAT_ACCOUNT_CODE); // فشل مبكر إن لم يوجد حساب الضريبة (قبل أي تعديل مخزني)
            $amountDue = round((float) $invoice->total - (float) $invoice->deposit_applied, 2);

            $this->assertWalkInPayable($invoice, $amountDue);

            $reservation = null;
            if ($invoice->customer_reservation_id) {
                $reservation = CustomerReservation::whereKey($invoice->customer_reservation_id)->lockForUpdate()->firstOrFail();
                $this->assertReservationUsable($invoice, $reservation);
            }

            foreach ($invoice->lines as $line) {
                if ($line->line_type === 'weight_pool' && current_workspace_is_no_stock()) {
                    // لا رصيد ولا تكلفة في «وزن بدون مخزون».
                    $line->update(['cogs_locked' => 0]);

                    continue;
                }

                if ($line->line_type === 'weight_pool') {
                    $result = CategoryWeightBalance::deduct(
                        $line->product_category_id,
                        $line->warehouse_id,
                        current_workspace()?->id,
                        (float) $line->weight_g,
                        [
                            'movement_type' => 'sale_out',
                            'ref_type' => 'sales_invoice',
                            'ref_id' => $invoice->id,
                            'ref_no' => $invoice->invoice_no,
                            'party_name' => $invoice->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => now(),
                        ],
                    );

                    $line->update(['cogs_locked' => $result['cogs']]);

                    continue;
                }

                $item = $line->jewelryItem;
                if (! in_array($item->status, ['in_stock', 'reserved', 'store_reserved'], true)) {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" غير متوفرة للبيع حاليًا.']);
                }

                $item->update(['status' => 'sold']);

                $netSaleAmount = ConsignmentProfitShare::netSaleAmount($line, $invoice->tax_mode);
                $share = ConsignmentProfitShare::calculate($item, $netSaleAmount);
                if ($share['share'] > 0 && $item->offerVoucherLine?->offerVoucher?->payment_timing === 'immediate') {
                    $item->update(['payout_status' => 'unpaid']);
                }

                $this->logMovement($item, 'sale_out', 'sales_invoice', $invoice->id, $invoice->invoice_no, $invoice->partyName(), $line->line_total, now());
            }

            // أسطر القيد تُبنى بدالة واحدة مشتركة مع معاينة القيد (previewSalesInvoiceEntry) فلا يتباعدان أبدًا.
            $lines = $this->buildSalesInvoiceEntryLines($invoice, $reservation);

            $entry = $this->posting->createDraft(
                self::entryDescription($invoice->invoice_no),
                $lines,
                now()->toDateString(),
                'sales_invoice',
                $invoice->id,
            );
            $this->posting->post($entry);

            $invoice->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id]);

            // فاتورة محوّلة من عرض سعر: نخفض ذمم العرض بقدر ما بيع (مساحات «وزن بدون مخزون»).
            $quoteIds = \App\Models\PriceQuoteLine::whereIn('id', $invoice->lines()->whereNotNull('price_quote_line_id')->pluck('price_quote_line_id'))->pluck('price_quote_id')->unique();
            foreach (\App\Models\PriceQuote::whereIn('id', $quoteIds)->get() as $quote) {
                app(PriceQuoteAccountingService::class)->sync($quote);
            }

            if ($reservation) {
                $reservation->update([
                    'deposit_applied' => round((float) $reservation->deposit_applied + (float) $invoice->deposit_applied, 2),
                    'status' => 'purchased',
                ]);
            }

            return $invoice->fresh(['lines.jewelryItem']);
        });

        // زاتكا: للمساحات المفعّلة فقط (لا أثر لغيرها)، بعد اكتمال المعاملة، ولا يكسر الترحيل أبدًا.
        app(\App\Services\Zatca\ZatcaDispatcher::class)->documentPosted($posted);

        return $posted;
    }

    /** حساب «يُنشأ عند الترحيل» في المعاينة: طرف (عميل) لا يملك حسابًا بشجرة الحسابات بعد، ينشئه الترحيل الفعلي. */
    public const PLACEHOLDER_ACCOUNT_ID = 0;

    public static function entryDescription(?string $invoiceNo): string
    {
        return 'فاتورة بيع '.$invoiceNo;
    }

    /** فحوصات الترحيل البحتة (لا كتابة): مشتركة بين الترحيل الفعلي والمعاينة. */
    private function assertInvoicePostable(SalesInvoice $invoice): void
    {
        if ($invoice->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'الفاتورة تحتاج قطعة واحدة على الأقل.']);
        }

        $amountDue = round((float) $invoice->total - (float) $invoice->deposit_applied, 2);
        if ($amountDue < -0.01) {
            throw ValidationException::withMessages(['deposit_applied' => 'العربون المستخدم أكبر من إجمالي الفاتورة.']);
        }
        if ($amountDue > 0.01 && $invoice->payment_method === 'cash' && ! $invoice->cash_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر الصندوق المستلم.']);
        }
    }

    /** عميل نقدي بلا صندوق ولا دفع مختلط لا حساب له يُقيَّد عليه (مثل مسودة محوَّلة من عرض سعر). */
    private function assertWalkInPayable(SalesInvoice $invoice, float $amountDue): void
    {
        if (! $invoice->customer && $amountDue > 0.009 && ! $invoice->cash_account_id && empty($invoice->payment_allocations)) {
            throw ValidationException::withMessages(['payment_method' => 'حدّد طريقة الدفع والصندوق من «تعديل» قبل ترحيل الفاتورة.']);
        }
    }

    private function assertReservationUsable(SalesInvoice $invoice, CustomerReservation $reservation): void
    {
        if (! in_array($reservation->status, ['active', 'partially_refunded'], true)) {
            throw ValidationException::withMessages(['customer_reservation_id' => 'الحجز لم يعد نشطًا.']);
        }
        if ((float) $invoice->deposit_applied <= 0 || (float) $invoice->deposit_applied > $reservation->remainingDeposit() + 0.01) {
            throw ValidationException::withMessages(['deposit_applied' => 'رصيد العربون لم يعد كافيًا للمبلغ المحدد.']);
        }
        if (! $invoice->lines->contains(fn ($line) => (int) $line->jewelry_item_id === (int) $reservation->jewelry_item_id)) {
            throw ValidationException::withMessages(['lines' => 'القطعة المحجوزة غير موجودة في الفاتورة.']);
        }
    }

    private function customerLedgerAccountId(?Customer $customer, bool $dryRun): int
    {
        if ($dryRun && $customer && ! $customer->accounting_account_id) {
            return self::PLACEHOLDER_ACCOUNT_ID; // الترحيل الفعلي سينشئ حساب العميل؛ المعاينة لا تنشئ شيئًا
        }

        return $this->accountProvisioning->customerAccountId($customer);
    }

    /**
     * أسطر قيد فاتورة البيع (دالة بلا أي كتابة): مصدر الحقيقة الوحيد للترحيل الفعلي والمعاينة معًا.
     * تفترض أن أسطر الفاتورة جاهزة بتكلفتها (cogs_locked لأسطر الوزن) وأن علاقاتها محمّلة.
     * $dryRun يمنع فقط إنشاء حساب عميل جديد (يُرجَع PLACEHOLDER_ACCOUNT_ID بدلًا منه).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildSalesInvoiceEntryLines(SalesInvoice $invoice, ?CustomerReservation $reservation, bool $dryRun = false): array
    {
        $vatAccountId = $this->accountId(self::VAT_ACCOUNT_CODE);
        $amountDue = round((float) $invoice->total - (float) $invoice->deposit_applied, 2);

        $lines = [];
        if ($reservation) {
            // حساب العربون يُقفل على نفس الحساب اللي تُرحّل عليه وقت الحجز (إعداد المستودع)، وإلا الافتراضي العام
            $depositAccountId = $reservation->deposit_account_id ?: $this->accountId(self::CUSTOMER_DEPOSIT_ACCOUNT_CODE);
            $lines[] = ['accounting_account_id' => $depositAccountId, 'debit' => (float) $invoice->deposit_applied];
        }
        if ($amountDue <= 0.01) {
            // كامل الفاتورة مسدد من العربون، فلا ينشأ سطر صندوق/ذمم إضافي.
        } elseif (! empty($invoice->payment_allocations)) {
            // دفع مختلط: سطر مدين مستقل لكل صندوق/بنك حسب حصته من payment_allocations —
            // وحصة الشبكة تنقسم لصافي (للصندوق) + رسوم (لحساب نوع البطاقة) لو محدد نوعها
            foreach ($invoice->payment_allocations as $allocation) {
                $allocationCashAccount = CashAccount::findOrFail($allocation['cash_account_id']);
                $amount = (float) $allocation['amount'];
                if (($allocation['method'] ?? null) === 'card' && ! empty($allocation['card_type_id'])) {
                    array_push($lines, ...$this->cardAwareDebitLines($allocationCashAccount, $amount, (int) $allocation['card_type_id']));
                } else {
                    $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($allocationCashAccount), 'debit' => $amount];
                }
            }
        } elseif ($invoice->payment_method && $invoice->payment_method !== 'cash') {
            // تحويل بنكي / بطاقة: يُسدد مباشرة لنفس الصندوق المحدد إن وجد، وإلا يبقى على حساب العميل
            if ($invoice->cash_account_id && $invoice->payment_method === 'card' && $invoice->card_type_id) {
                array_push($lines, ...$this->cardAwareDebitLines($invoice->cashAccount, $amountDue, $invoice->card_type_id));
            } elseif ($invoice->cash_account_id) {
                $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($invoice->cashAccount), 'debit' => $amountDue];
            } else {
                $lines[] = ['accounting_account_id' => $this->customerLedgerAccountId($invoice->customer, $dryRun), 'debit' => $amountDue, 'party_type' => 'customer', 'party_id' => $invoice->customer_id];
            }
        } elseif ($invoice->payment_method === 'cash') {
            $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($invoice->cashAccount), 'debit' => $amountDue];
        } else {
            $lines[] = ['accounting_account_id' => $this->customerLedgerAccountId($invoice->customer, $dryRun), 'debit' => $amountDue, 'party_type' => 'customer', 'party_id' => $invoice->customer_id];
        }

        if ((float) $invoice->tax > 0) {
            $lines[] = ['accounting_account_id' => $vatAccountId, 'credit' => $invoice->tax];
        }

        array_push($lines, ...$this->revenueAndCostLinesByWarehouse($invoice->lines, (float) $invoice->subtotal, $invoice->tax_mode));

        return $lines;
    }

    /**
     * معاينة قيد فاتورة بيع قبل حفظها: محاكاة بحتة (لا كتابة في قاعدة البيانات إطلاقًا) لما سيولّده postSalesInvoice.
     * يمشي بنفس تسلسل الفحوصات ويستدعي نفس buildSalesInvoiceEntryLines؛ والفرق الوحيد أن تكلفة أسطر الوزن تُحسب
     * بالقراءة (CategoryWeightBalance::peekCogs) بدل الخصم من الرصيد. الفاتورة وأسطرها نماذج غير محفوظة بعلاقات معبّأة.
     *
     * @return array<int, array<string, mixed>> أسطر القيد (accounting_account_id = PLACEHOLDER_ACCOUNT_ID لحساب يُنشأ عند الترحيل)
     */
    public function previewSalesInvoiceEntry(SalesInvoice $invoice, ?CustomerReservation $reservation): array
    {
        $this->assertInvoicePostable($invoice);

        $this->accountId(self::VAT_ACCOUNT_CODE);
        $amountDue = round((float) $invoice->total - (float) $invoice->deposit_applied, 2);
        $this->assertWalkInPayable($invoice, $amountDue);

        if ($reservation) {
            $this->assertReservationUsable($invoice, $reservation);
        }

        foreach ($invoice->lines as $line) {
            if ($line->line_type === 'weight_pool') {
                $line->cogs_locked = current_workspace_is_no_stock() ? 0 : CategoryWeightBalance::peekCogs(
                    (int) $line->product_category_id,
                    (int) $line->warehouse_id,
                    (int) current_workspace()?->id,
                    (float) $line->weight_g,
                );

                continue;
            }

            if (! in_array($line->jewelryItem->status, ['in_stock', 'reserved', 'store_reserved'], true)) {
                throw ValidationException::withMessages(['lines' => 'القطعة "'.$line->jewelryItem->item_code.'" غير متوفرة للبيع حاليًا.']);
            }
        }

        $lines = $this->buildSalesInvoiceEntryLines($invoice, $reservation, true);
        $this->posting->assertPostableDryRun($lines, now()->toDateString());

        return $lines;
    }

    public static function returnEntryDescription(?string $returnNo): string
    {
        return 'مرتجع بيع '.$returnNo;
    }

    /**
     * خطة ترحيل مرتجع بيع — دالة بلا أي كتابة في قاعدة البيانات: مصدر الحقيقة الوحيد للترحيل الفعلي (postSalesReturn)
     * ولمعاينة القيد (previewSalesReturnEntry) معًا، فلا يتباعدان. تتحقق من صلاحية المرتجع وتحسب المبالغ وأسطر القيد
     * وقائمة الآثار الجانبية (تحديث حالة القطع/حركات المخزون/ردّ رصيد الوزن) التي ينفّذها الترحيل الفعلي فقط.
     * يفترض أن علاقات المرتجع محمّلة (lines.jewelryItem.offerVoucherLine.offerVoucher، lines.salesInvoiceLine،
     * salesInvoice.customer/customerReservation/lines). $dryRun يمنع فقط إنشاء حسابات الأطراف (يُرجَع PLACEHOLDER_ACCOUNT_ID).
     *
     * @return array{lines: array<int, array>, subtotal: float, tax: float, total: float, depositReopened: float, cashRefund: array{amount: float, counter_account_id: int}|null, isFullReturn: bool, reservation: ?CustomerReservation, effects: array<int, array>}
     */
    public function buildSalesReturnPlan(SalesReturn $return, bool $dryRun = false): array
    {
        if ($return->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج سطر واحد على الأقل.']);
        }

        $vatAccountId = $this->accountId(self::VAT_ACCOUNT_CODE);
        $returnsAccountId = $this->accountId(self::SALES_RETURNS_ACCOUNT_CODE);

        $invoice = $return->salesInvoice;
        $settlementType = (string) $return->settlement_type;
        if (! in_array($settlementType, ['cash_refund', 'customer_credit', 'receivable_reversal', 'reopen_reservation'], true)) {
            throw ValidationException::withMessages(['settlement_type' => 'اختر طريقة تسوية مبلغ المرتجع قبل الترحيل.']);
        }

        $isFullReturn = $invoice->lines->pluck('id')->sort()->values()->all()
            === $return->lines->pluck('sales_invoice_line_id')->sort()->values()->all();
        $reservation = $invoice->customerReservation;
        if ($settlementType === 'reopen_reservation') {
            if (! $reservation || ! $isFullReturn || (float) $invoice->deposit_applied <= 0) {
                throw ValidationException::withMessages([
                    'settlement_type' => 'إعادة فتح الحجز متاحة فقط لمرتجع كامل لفاتورة مرتبطة بعربون.',
                ]);
            }
            if (! $return->lines->contains(fn ($line) => (int) $line->jewelry_item_id === (int) $reservation->jewelry_item_id)) {
                throw ValidationException::withMessages(['lines' => 'قطعة الحجز الأصلية غير موجودة ضمن المرتجع.']);
            }
        }

        $subtotal = 0.0;
        $tax = 0.0;
        $effects = [];
        $workspaceId = current_workspace()?->id;

        foreach ($return->lines as $rline) {
            if ($rline->line_type === 'weight_pool') {
                $originalLine = $rline->salesInvoiceLine;
                $weightReturned = (float) $rline->weight_g_returned;

                if ($weightReturned <= 0) {
                    throw ValidationException::withMessages(['lines' => 'وزن المرتجع لأحد أسطر ذهب الوزن يجب أن يكون أكبر من صفر.']);
                }

                // مجموع كل المرتجعات السابقة المُرحَّلة لنفس سطر الفاتورة الأصلي (باستثناء
                // هذا السطر نفسه، حتى لو حصل تعديل مسودة سابق) — يمنع تراكم مرتجعات جزئية
                // متعددة عبر مستندات مختلفة يتجاوز مجموعها الوزن المباع أصلًا.
                $alreadyReturned = (float) SalesReturnLine::where('sales_invoice_line_id', $originalLine->id)
                    ->where('line_type', 'weight_pool')
                    ->when($rline->id, fn ($q) => $q->where('id', '!=', $rline->id))
                    ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))
                    ->sum('weight_g_returned');

                if ($alreadyReturned + $weightReturned > (float) $originalLine->weight_g + 0.0005) {
                    throw ValidationException::withMessages([
                        'lines' => 'وزن المرتجع يتجاوز المتاح للإرجاع من سطر الفاتورة الأصلي — المتاح '
                            .number_format(max(0, (float) $originalLine->weight_g - $alreadyReturned), 3).' جم فقط، والمطلوب '
                            .number_format($weightReturned, 3).' جم.',
                    ]);
                }

                // عكس COGS بنسبة الوزن المرتجع من cogs_locked المُقفَل وقت البيع نفسه —
                // وليس WAC الحالي بالرصيد (القرار المعتمد بgold_weight_pool_design_approved.md).
                $ratio = $weightReturned / (float) $originalLine->weight_g;
                $cogsReversed = round((float) $originalLine->cogs_locked * $ratio, 2);

                // مبلغ الإيراد المُعاد (مادة + مصنعية معًا) والضريبة المقابلة، بنفس نسبة
                // الوزن المرتجع (SalesReturnLine::amounts).
                $amounts = $rline->amounts($invoice->tax_mode);
                $subtotal += $amounts['subtotal'];
                $tax += $amounts['tax'];

                if (current_workspace_is_no_stock()) {
                    $rline->cogs_reversed = 0;

                    continue;
                }

                $effects[] = ['type' => 'weight_restore', 'line' => $rline, 'weight' => $weightReturned, 'cogs' => $cogsReversed, 'workspace_id' => $workspaceId];

                // قيمة مؤقتة غير مخزَّنة بقاعدة البيانات — تُقرأ لاحقًا بـ
                // inventoryReversalLinesByWarehouse() لعكس تكلفة المبيعات/المخزون بنفس
                // القيمة المحسوبة هنا (بدل قراءة jewelryItem->cost غير الموجود أصلًا).
                $rline->cogs_reversed = $cogsReversed;

                continue;
            }

            $item = $rline->jewelryItem;
            if ($item->status !== 'sold') {
                throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" غير مباعة حاليًا، لا يمكن إرجاعها.']);
            }

            $amounts = $rline->amounts($invoice->tax_mode); // صافي بلا ضريبة (line_total شامل الضريبة في الوضع inclusive)
            $subtotal += $amounts['subtotal'];
            $tax += $amounts['tax'];

            $effects[] = [
                'type' => 'item_return', 'line' => $rline, 'item' => $item,
                'status' => $settlementType === 'reopen_reservation' && (int) $item->id === (int) $reservation->jewelry_item_id ? 'reserved' : 'in_stock',
            ];
        }

        $subtotal = round($subtotal, 2);
        $tax = round($tax, 2);
        $total = round($subtotal + $tax, 2);

        // نفس منطق نصيب الربح بجهة البيع (revenueAndCostLinesByWarehouse): الرصيد المُرتجع
        // لحساب المرتجعات يُخصم منه نصيب مالك الأمانة، لأنه أصلًا ما كان جزء من الإيراد
        // المسجَّل وقت البيع بعد التعديل أعلاه — مبلغ الاسترداد الفعلي للعميل/الصندوق ($total)
        // يبقى كامل بدون تعديل، الفرق ينعكس بعكس سطر الالتزام فقط (profitShareLiabilityLines).
        $profitShareTotal = $this->groupProfitShareTotal($return->lines, $invoice->tax_mode);

        $lines = [
            ['accounting_account_id' => $returnsAccountId, 'debit' => round($subtotal - $profitShareTotal, 2)],
        ];
        if ($tax > 0) {
            $lines[] = ['accounting_account_id' => $vatAccountId, 'debit' => $tax];
        }

        [$settlementLines, $depositReopened, $cashRefund] = $this->salesReturnSettlementLines(
            $return,
            $invoice,
            $total,
            $reservation,
            $dryRun,
        );
        array_push($lines, ...$settlementLines);

        array_push($lines, ...$this->inventoryReversalLinesByWarehouse($return->lines, $invoice->tax_mode));

        if ($cashRefund) {
            $this->returnCashAccount($return); // فشل مبكر (بلا كتابة) إن لم يُحدَّد حساب ردّ المبلغ
        }

        return [
            'lines' => $lines, 'subtotal' => $subtotal, 'tax' => $tax, 'total' => $total,
            'depositReopened' => $depositReopened, 'cashRefund' => $cashRefund, 'isFullReturn' => $isFullReturn,
            'reservation' => $reservation, 'effects' => $effects,
        ];
    }

    /**
     * معاينة قيد مرتجع بيع قبل حفظه: محاكاة بحتة (لا كتابة إطلاقًا). المرتجع وأسطره نماذج غير محفوظة بعلاقات معبّأة.
     * تستدعي نفس buildSalesReturnPlan التي يستعملها الترحيل الفعلي ثم تتحقق من صلاحية القيد (الفترة/إغلاق اليوم) دون إنشائه.
     *
     * @return array{lines: array<int, array>, subtotal: float, tax: float, total: float, depositReopened: float, cashRefund: array|null, isFullReturn: bool} الخطة؛ أسطرها بحساب نائب (PLACEHOLDER_ACCOUNT_ID) حيث سيُنشأ حساب عند الترحيل
     */
    public function previewSalesReturnEntry(SalesReturn $return): array
    {
        $plan = $this->buildSalesReturnPlan($return, true);
        $this->posting->assertPostableDryRun($plan['lines'], $return->return_date->toDateString());

        return $plan;
    }

    /**
     * ترحيل مرتجع بيع: يرجّع القطع لحالة "متوفرة" ويعكس الإيراد/الضريبة/تكلفة المبيعات.
     */
    public function postSalesReturn(SalesReturn $return): SalesReturn
    {
        if ($return->status !== 'draft') {
            throw ValidationException::withMessages(['return' => 'هذا المرتجع مُرحّل بالفعل.']);
        }

        $return->loadMissing(
            'lines.jewelryItem.offerVoucherLine.offerVoucher',
            'lines.salesInvoiceLine',
            'salesInvoice.customer',
            'salesInvoice.customerReservation',
            'salesInvoice.lines',
        );

        if ($return->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج سطر واحد على الأقل.']);
        }

        $posted = DB::transaction(function () use ($return) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! SalesReturn::whereKey($return->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            $invoice = $return->salesInvoice;
            $settlementType = (string) $return->settlement_type;

            // التحقق والحساب وأسطر القيد من الدالة المشتركة مع المعاينة (بلا كتابة)؛ ثم تُنفَّذ الآثار الجانبية.
            $plan = $this->buildSalesReturnPlan($return);
            $reservation = $plan['reservation'];

            foreach ($plan['effects'] as $effect) {
                $rline = $effect['line'];
                if ($effect['type'] === 'weight_restore') {
                    $originalLine = $rline->salesInvoiceLine;
                    CategoryWeightBalance::restore(
                        $originalLine->product_category_id,
                        $originalLine->warehouse_id,
                        $effect['workspace_id'],
                        $effect['weight'],
                        $effect['cogs'],
                        [
                            'movement_type' => 'sales_return_in',
                            'ref_type' => 'sales_return',
                            'ref_id' => $return->id,
                            'ref_no' => $return->return_no,
                            'party_name' => $invoice->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => $return->return_date,
                        ],
                    );

                    continue;
                }

                $effect['item']->update(['status' => $effect['status']]);
                $this->logMovement($effect['item'], 'sales_return', 'sales_return', $return->id, $return->return_no, $invoice->partyName(), $rline->salesInvoiceLine->line_total, $return->return_date);
            }

            $entry = $this->posting->createDraft(
                self::returnEntryDescription($return->return_no),
                $plan['lines'],
                $return->return_date->toDateString(),
                'sales_return',
                $return->id,
            );
            $this->posting->post($entry);

            $paymentVoucher = null;
            if ($plan['cashRefund']) {
                $paymentVoucher = $this->createPostedSalesReturnPaymentVoucher($return, $invoice, $plan['cashRefund']);
            }

            if ($reservation && $plan['isFullReturn']) {
                if ($settlementType === 'reopen_reservation') {
                    $reservation->update([
                        'deposit_applied' => max(0, round((float) $reservation->deposit_applied - $plan['depositReopened'], 2)),
                        'status' => (float) $reservation->deposit_refunded > 0 ? 'partially_refunded' : 'active',
                    ]);
                } else {
                    $reservation->update(['status' => 'canceled']);
                }
            }

            $commissionReversed = $this->commissions->reverseForReturn($return);
            $return->update([
                'journal_entry_id' => $entry->id,
                'payment_voucher_id' => $paymentVoucher?->id,
                'deposit_reopened' => $plan['depositReopened'],
                'commission_reversed' => $commissionReversed,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by_employee_id' => current_employee()?->id,
            ]);

            return $return->fresh(['lines.jewelryItem']);
        });

        // زاتكا: للمساحات المفعّلة فقط (لا أثر لغيرها)، بعد اكتمال المعاملة، ولا يكسر الترحيل أبدًا.
        app(\App\Services\Zatca\ZatcaDispatcher::class)->documentPosted($posted);

        return $posted;
    }

    /**
     * إلغاء مرتجع مُرحَّل بقيد عكسي: يعيد كل أثر الترحيل كأن لم يكن (القيد، سند الرد النقدي، حالة القطع، رصيد الوزن، الحجز، العمولة).
     * يُمنع عند وجود ما يعتمد على المرتجع (انظر SalesReturn::blockingReason).
     */
    public function cancelPostedSalesReturn(SalesReturn $return, string $reason): SalesReturn
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['correction_reason' => 'اكتب سبب الإلغاء (5 أحرف على الأقل).']);
        }

        return DB::transaction(function () use ($return, $reason) {
            $return = SalesReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();
            $return->load(['lines.jewelryItem', 'lines.salesInvoiceLine', 'salesInvoice.customerReservation', 'journalEntry.lines']);

            if ($blocked = $return->blockingReason()) {
                throw ValidationException::withMessages(['status' => $blocked]);
            }

            $invoice = $return->salesInvoice;
            $entry = $return->journalEntry;

            // 1) القيد العكسي
            $lines = $entry->lines->map(fn ($l) => [
                'accounting_account_id' => $l->accounting_account_id, 'debit' => (float) $l->credit, 'credit' => (float) $l->debit,
                'description' => $l->description, 'party_type' => $l->party_type, 'party_id' => $l->party_id,
            ])->all();
            $reversal = $this->posting->createDraft('إلغاء مرتجع بيع '.$return->return_no, $lines, now()->toDateString(), 'sales_return_cancel', $return->id);
            $reversal->update(['reversal_of_entry_id' => $entry->id]);
            $this->posting->post($reversal);

            // 2) سند رد المبلغ
            if ($return->payment_voucher_id && ($voucher = PaymentVoucher::find($return->payment_voucher_id)) && $voucher->status === 'posted') {
                $this->cashPosting->returnPayment($voucher);
            }

            // 3) القطع والوزن (الوزن يُعكس من حركات الإرجاع الفعلية بتكلفتها المقفلة وقت الترحيل)
            foreach (\App\Models\CategoryWeightMovement::where('ref_type', 'sales_return')->where('ref_id', $return->id)->where('movement_type', 'sales_return_in')->get() as $mv) {
                CategoryWeightBalance::reverseReceive($mv->product_category_id, $mv->warehouse_id, $mv->workspace_id, (float) $mv->weight_g, (float) $mv->cost_amount, [
                    'movement_type' => 'sales_return_cancel_out', 'ref_type' => 'sales_return', 'ref_id' => $return->id, 'ref_no' => $return->return_no,
                    'party_name' => $invoice->partyName(), 'created_by_employee_id' => current_employee()?->id, 'moved_at' => now(),
                ]);
            }
            foreach ($return->lines->where('line_type', '!=', 'weight_pool') as $rline) {
                $rline->jewelryItem->update(['status' => 'sold']);
                $this->logMovement($rline->jewelryItem, 'sales_return_cancel', 'sales_return', $return->id, $return->return_no, $invoice->partyName(), $rline->salesInvoiceLine->line_total, now());
            }


            // 4) الحجز
            $reservation = $invoice->customerReservation;
            if ($reservation && $this->isFullInvoiceReturn($return, $invoice)) {
                $reservation->update([
                    'deposit_applied' => $return->settlement_type === 'reopen_reservation' ? round((float) $reservation->deposit_applied + (float) $return->deposit_reopened, 2) : $reservation->deposit_applied,
                    'status' => 'purchased',
                ]);
            }

            // 5) العمولة
            if ((float) $return->commission_reversed > 0) {
                \App\Models\CommissionEntry::where('sales_invoice_id', $return->sales_invoice_id)->lockForUpdate()->first()
                    ?->decrement('reversed_amount', (float) $return->commission_reversed);
            }

            $return->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);
            \App\Services\ActivityLogger::log('sales_return_canceled_posted', $return, 'ألغى المرتجع المُرحَّل '.$return->return_no.' بقيد عكسي — السبب: '.$reason);

            return $return->fresh();
        });
    }

    private function isFullInvoiceReturn(SalesReturn $return, SalesInvoice $invoice): bool
    {
        return $return->lines->where('line_type', '!=', 'weight_pool')->count() === $invoice->lines->where('line_type', '!=', 'weight_pool')->count()
            && $return->lines->where('line_type', 'weight_pool')->count() === $invoice->lines->where('line_type', 'weight_pool')->count();
    }

    /** تصحيح مرتجع مُرحَّل في مكانه: التاريخ والملاحظات فقط (مجموعة القطع لا تتغير بعد الترحيل). */
    public function correctPostedSalesReturn(SalesReturn $return, array $validated, string $reason): SalesReturn
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages(['correction_reason' => 'اكتب سببًا واضحًا للتصحيح (10 أحرف على الأقل).']);
        }

        return DB::transaction(function () use ($return, $validated, $reason) {
            $return = SalesReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();
            $return->load('journalEntry.lines');

            if ($blocked = $return->blockingReason()) {
                throw ValidationException::withMessages(['status' => $blocked]);
            }

            $newDate = \Illuminate\Support\Carbon::parse($validated['return_date'])->toDateString();
            if ($newDate !== $return->return_date->toDateString()) {
                if ($return->payment_voucher_id) {
                    throw ValidationException::withMessages(['return_date' => 'لا يمكن تغيير تاريخ مرتجع له سند رد مبلغ مُرحَّل؛ عدّل الملاحظات فقط أو ألغِ المرتجع بقيد عكسي وأنشئ غيره.']);
                }
                $entry = $return->journalEntry;
                $lines = $entry->lines->map(fn ($l) => [
                    'accounting_account_id' => $l->accounting_account_id, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit,
                    'description' => $l->description, 'party_type' => $l->party_type, 'party_id' => $l->party_id,
                ])->all();
                $this->posting->rebuildDocumentEntry($entry, ['entry_date' => $newDate, 'description' => $entry->description, 'correction_reason' => $reason], $lines, 'sales_return', $return->id);
            }

            $return->update(['return_date' => $newDate, 'notes' => $validated['notes'] ?? null]);
            \App\Services\ActivityLogger::log('sales_return_correction', $return, 'صحّح المرتجع المُرحَّل '.$return->return_no.' — السبب: '.$reason);

            return $return->fresh();
        });
    }

    /**
     * @return array{0: array<int, array>, 1: float, 2: array{amount: float, counter_account_id: int}|null}
     */
    private function salesReturnSettlementLines(
        SalesReturn $return,
        SalesInvoice $invoice,
        float $total,
        ?CustomerReservation $reservation,
        bool $dryRun = false,
    ): array {
        $partyLine = fn (int $accountId, float $amount) => [
            'accounting_account_id' => $accountId,
            'credit' => $amount,
            'party_type' => 'customer',
            'party_id' => $invoice->customer_id,
        ];

        if ($return->settlement_type === 'cash_refund') {
            $this->returnCashAccount($return);
            $counterAccountId = $invoice->customer
                ? $this->partyAccountId($invoice->customer, true, $dryRun)
                : $this->salesReturnRefundClearingAccountId($dryRun);

            return [[[
                'accounting_account_id' => $counterAccountId,
                'credit' => $total,
                'party_type' => $invoice->customer_id ? 'customer' : null,
                'party_id' => $invoice->customer_id,
            ]], 0.0, ['amount' => $total, 'counter_account_id' => $counterAccountId]];
        }

        if (! $invoice->customer && $return->settlement_type !== 'reopen_reservation') {
            throw ValidationException::withMessages([
                'settlement_type' => 'العميل النقدي لا يملك حساب ذمة؛ اختر رد المبلغ من صندوق أو بنك.',
            ]);
        }

        if ($return->settlement_type === 'customer_credit') {
            return [[
                $partyLine($this->partyAccountId($invoice->customer, true, $dryRun), $total),
            ], 0.0, null];
        }

        if ($return->settlement_type === 'receivable_reversal') {
            $accountId = $this->partyAccountId($invoice->customer, false, $dryRun);
            $balance = $this->postedAccountBalance($accountId);
            if ($total > $balance + 0.01) {
                throw ValidationException::withMessages([
                    'settlement_type' => 'مبلغ المرتجع أكبر من مديونية العميل الحالية ('.number_format($balance, 2).'). اختر رد المبلغ أو إبقاءه مستحقاً للعميل.',
                ]);
            }

            return [[$partyLine($accountId, $total)], 0.0, null];
        }

        $depositReopened = min(round((float) $invoice->deposit_applied, 2), $total);
        $depositAccountId = $reservation?->deposit_account_id ?: $this->accountId(self::CUSTOMER_DEPOSIT_ACCOUNT_CODE);
        $lines = [[
            'accounting_account_id' => $depositAccountId,
            'credit' => $depositReopened,
            'party_type' => $invoice->customer_id ? 'customer' : null,
            'party_id' => $invoice->customer_id,
        ]];
        $cashRemainder = round($total - $depositReopened, 2);
        if ($cashRemainder > 0.01) {
            $wasPaidImmediately = $invoice->cash_account_id || ! empty($invoice->payment_allocations);
            if ($wasPaidImmediately) {
                $counterAccountId = $invoice->customer
                    ? $this->partyAccountId($invoice->customer, true, $dryRun)
                    : $this->salesReturnRefundClearingAccountId($dryRun);
                $lines[] = [
                    'accounting_account_id' => $counterAccountId,
                    'credit' => $cashRemainder,
                    'party_type' => $invoice->customer_id ? 'customer' : null,
                    'party_id' => $invoice->customer_id,
                ];
                $cashRefund = ['amount' => $cashRemainder, 'counter_account_id' => $counterAccountId];
            } else {
                if (! $invoice->customer) {
                    throw ValidationException::withMessages([
                        'settlement_type' => 'لا يمكن إلغاء مديونية فاتورة عميل نقدي غير مرتبط بسجل عميل.',
                    ]);
                }
                $accountId = $this->partyAccountId($invoice->customer, false, $dryRun);
                $balance = $this->postedAccountBalance($accountId);
                if ($cashRemainder > $balance + 0.01) {
                    throw ValidationException::withMessages([
                        'settlement_type' => 'باقي المرتجع أكبر من مديونية العميل الحالية؛ اختر تسوية أخرى.',
                    ]);
                }
                $lines[] = $partyLine($accountId, $cashRemainder);
            }
        }

        return [$lines, $depositReopened, $cashRefund ?? null];
    }

    /**
     * @param  array{amount: float, counter_account_id: int}  $cashRefund
     */
    private function createPostedSalesReturnPaymentVoucher(SalesReturn $return, SalesInvoice $invoice, array $cashRefund): PaymentVoucher
    {
        $cashAccount = $this->returnCashAccount($return);
        $amount = round((float) $cashRefund['amount'], 2);

        $voucher = PaymentVoucher::create([
            'voucher_no' => PaymentVoucher::nextNumber(),
            'cash_account_id' => $cashAccount->id,
            'counter_account_id' => $cashRefund['counter_account_id'],
            'voucher_date' => $return->return_date->toDateString(),
            'payee_type' => $invoice->customer_id ? 'customer' : 'other',
            'customer_id' => $invoice->customer_id,
            'payee_name' => $invoice->customer_id ? null : $invoice->partyName(),
            'amount' => $amount,
            'method' => $cashAccount->type === 'bank' ? 'transfer' : 'cash',
            'reference' => $return->return_no,
            'status' => 'draft',
            'notes' => 'رد مبلغ مرتجع بيع '.$return->return_no.' لفاتورة '.$invoice->invoice_no,
            'created_by_employee_id' => current_employee()?->id,
        ]);

        return $this->cashPosting->postPayment($voucher);
    }

    private function returnCashAccount(SalesReturn $return): CashAccount
    {
        if (! $return->cash_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر حساب رد مبلغ المرتجع.']);
        }

        return CashAccount::findOrFail($return->cash_account_id);
    }

    private function postedAccountBalance(int $accountId): float
    {
        $totals = DB::table('accounting_journal_entry_lines as line')
            ->join('accounting_journal_entries as entry', 'entry.id', '=', 'line.journal_entry_id')
            ->where('entry.status', 'posted')
            ->where('line.accounting_account_id', $accountId)
            ->selectRaw('COALESCE(SUM(line.debit), 0) AS debit, COALESCE(SUM(line.credit), 0) AS credit')
            ->first();

        return round((float) $totals->debit - (float) $totals->credit, 2);
    }

    /**
     * إلغاء سند أمانة: يفرّج القطع المحجوزة (رجوع لـ in_stock) بدون أي أثر محاسبي.
     */
    public function cancelQuotation(Quotation $quotation, ?string $reason): QuotationReturn
    {
        if (! in_array($quotation->status, ['draft', 'sent', 'approved'], true)) {
            throw ValidationException::withMessages(['quotation' => 'هذا السند لا يمكن إلغاؤه بحالته الحالية.']);
        }

        $quotation->loadMissing('lines.jewelryItem', 'lines.returnLines.quotationReturn');

        $activeLines = $quotation->lines->whereNull('released_at');

        $blockedLine = $activeLines->first(fn ($l) => $l->returnLines->contains(
            fn ($rl) => $rl->quotationReturn && in_array($rl->quotationReturn->status, ['draft', 'posted'], true)
        ));
        if ($blockedLine) {
            throw ValidationException::withMessages(['quotation' => 'القطعة "'.$blockedLine->jewelryItem->item_code.'" مرتبطة بمرتجع سند أمانة قائم — عالج ذلك المرتجع أولًا قبل إلغاء السند كاملًا.']);
        }

        return DB::transaction(function () use ($quotation, $reason, $activeLines) {
            $return = QuotationReturn::create([
                'return_no' => QuotationReturn::nextNumber(),
                'customer_id' => $quotation->customer_id,
                'quotation_id' => $quotation->id,
                'return_date' => now()->toDateString(),
                'status' => 'posted',
                'reason' => $reason,
                'posted_at' => now(),
            ]);

            foreach ($activeLines as $qline) {
                $item = $qline->jewelryItem;

                $return->lines()->create([
                    'quotation_line_id' => $qline->id,
                    'jewelry_item_id' => $item->id,
                ]);

                $qline->update(['released_at' => now()]);
                $item->update(['status' => 'in_stock']);

                $this->logMovement($item, 'released', 'quotation', $qline->quotation_id, $return->return_no, $quotation->customer?->name ?? '', null, now());
            }

            $quotation->update(['status' => 'canceled']);

            return $return;
        });
    }

    /**
     * ترحيل مرتجع سند أمانة جزئي: يفرّج القطع المختارة فقط (رجوع لـ in_stock) بدون أي أثر محاسبي.
     */
    public function postQuotationReturn(QuotationReturn $return): QuotationReturn
    {
        if ($return->status !== 'draft') {
            throw ValidationException::withMessages(['return' => 'هذا المرتجع مُرحّل بالفعل.']);
        }

        $return->loadMissing('lines.jewelryItem', 'lines.quotationLine');

        if ($return->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج قطعة واحدة على الأقل.']);
        }

        return DB::transaction(function () use ($return) {
            foreach ($return->lines as $rline) {
                $item = $rline->jewelryItem;
                $qline = $rline->quotationLine;

                if ($item->status !== 'reserved' || $qline->released_at !== null) {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" لم تعد محجوزة بهذا السند — قد تكون رُجّعت مسبقًا.']);
                }

                $qline->update(['released_at' => now()]);
                $item->update(['status' => 'in_stock']);

                $this->logMovement($item, 'released', 'quotation', $qline->quotation_id, $return->return_no, $return->customer?->name ?? '', null, $return->return_date);
            }

            $return->update(['status' => 'posted', 'posted_at' => now()]);

            return $return->fresh(['lines.jewelryItem']);
        });
    }

    /**
     * إنشاء سند أمانة تبع المتجر الإلكتروني (حجز مؤقت مستقل تمامًا عن جدول quotations).
     *
     * @param  array{customer_id:int, tax_mode:string, notes?:string, lines: array<int, array{jewelry_item_id:int, unit_price:float}>}  $data
     */
    public function createStoreReservation(array $data): StoreReservation
    {
        $itemIds = collect($data['lines'])->pluck('jewelry_item_id')->unique();

        return DB::transaction(function () use ($data, $itemIds) {
            // القفل هنا ضروري: بدونه، طلبان متزامنان لنفس القطعة يقدر كلاهما يمر من هذا التحقق قبل أي منهما يحدّث الحالة، فتُحجز نفس القطعة مرتين
            $items = JewelryItem::whereIn('id', $itemIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($itemIds as $itemId) {
                $item = $items->get($itemId);
                abort_if(! $item || $item->status !== 'in_stock', 422, 'إحدى القطع المختارة غير متوفرة للحجز حاليًا.');
            }

            // نفس منطق فاتورة البيع بالضبط: القطعة المستعملة تُحسب ضريبتها على هامش الربح
            // فقط (سعر البيع − التكلفة)، لا على كامل السعر — حتى يطابق مبلغ الحجز الفاتورة
            // النهائية بعد التحويل (convertStoreReservationToInvoice تستخدم نفس الحاسبة أصلًا).
            $lineAmounts = collect($data['lines'])->map(function ($line) use ($items, $data) {
                $item = $items->get($line['jewelry_item_id']);

                return SalesLineTaxCalculator::calculate(
                    (float) $line['unit_price'],
                    (float) $item->cost,
                    $item->condition,
                    $data['tax_mode'],
                );
            });

            $subtotal = round($lineAmounts->sum('subtotal'), 2);
            $tax = round($lineAmounts->sum('tax'), 2);
            $total = round($lineAmounts->sum('total'), 2);
            $holdMinutes = (int) Setting::current()->store_reservation_hold_minutes;

            $reservation = StoreReservation::create([
                'reservation_no' => StoreReservation::nextNumber(),
                'customer_id' => $data['customer_id'],
                'status' => 'active',
                'tax_mode' => $data['tax_mode'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'expires_at' => now()->addMinutes($holdMinutes),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                $item = $items->get($line['jewelry_item_id']);
                $lineTotal = round((float) $line['unit_price'], 2);

                $reservation->lines()->create([
                    'jewelry_item_id' => $item->id,
                    'qty' => 1,
                    'unit_price' => $line['unit_price'],
                    'line_total' => $lineTotal,
                ]);

                $item->update(['status' => 'store_reserved']);

                $this->logMovement($item, 'store_reserved', 'store_reservation', $reservation->id, $reservation->reservation_no, 'عميل المتجر الإلكتروني', $lineTotal, now());
            }

            return $reservation->fresh(['lines.jewelryItem']);
        });
    }

    /**
     * تحرير سند أمانة تبع المتجر بعد انتهاء مهلة الحجز بدون شراء — يرجّع القطع لحالة متوفرة وينشئ مرتجع أمانة توثيقي.
     */
    public function expireStoreReservation(StoreReservation $reservation): StoreReservationReturn
    {
        if ($reservation->status !== 'active') {
            throw ValidationException::withMessages(['reservation' => 'هذا السند ليس نشطًا حاليًا.']);
        }

        $reservation->loadMissing('lines.jewelryItem');

        return DB::transaction(function () use ($reservation) {
            $return = StoreReservationReturn::create([
                'return_no' => StoreReservationReturn::nextNumber(),
                'store_reservation_id' => $reservation->id,
                'customer_id' => $reservation->customer_id,
                'outcome' => 'timeout',
                'posted_at' => now(),
            ]);

            foreach ($reservation->lines as $line) {
                $item = $line->jewelryItem;

                $line->update(['released_at' => now()]);
                $item->update(['status' => 'in_stock']);

                $this->logMovement($item, 'store_released', 'store_reservation', $reservation->id, $return->return_no, $reservation->customer?->name ?? '', null, now());
            }

            $reservation->update(['status' => 'expired']);

            SendStoreWebhookJob::dispatch('reservation.released', [
                'reservation_no' => $reservation->reservation_no,
                'customer_id' => $reservation->customer_id,
                'item_ids' => $reservation->lines->pluck('jewelry_item_id')->all(),
            ]);

            return $return;
        });
    }

    private function logMovement(JewelryItem $item, string $type, string $refType, int $refId, string $refNo, string $partyName, ?float $amount, $movedAt): void
    {
        ItemMovement::create([
            'jewelry_item_id' => $item->id,
            'movement_type' => $type,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'ref_no' => $refNo,
            'party_name' => $partyName,
            'amount' => $amount,
            'moved_at' => $movedAt,
        ]);
    }

    /**
     * يوزّع الإيراد وتكلفة المبيعات والمخزون على حسابات كل مستودع حسب قطعه —
     * الفرق التقريبي (إن وجد بسبب الضريبة الشاملة) يُحمَّل على آخر مجموعة مستودع فقط،
     * عشان مجموع الإيراد الموزّع يطابق subtotal الفاتورة تمامًا (شرط توازن القيد).
     *
     * @param  Collection  $invoiceLines
     * @return array<int, array>
     */
    private function revenueAndCostLinesByWarehouse($invoiceLines, float $totalSubtotal, string $taxMode): array
    {
        $groups = $invoiceLines->groupBy(fn ($line) => $line->line_type === 'weight_pool' ? $line->warehouse_id : $line->jewelryItem->warehouse_id);
        $rawTotal = (float) $invoiceLines->sum('line_total');
        $lastWarehouseId = $groups->keys()->last();

        $lines = [];
        $allocated = 0.0;

        foreach ($groups as $warehouseId => $groupLines) {
            $warehouse = Warehouse::findOrFail($warehouseId);

            if ($warehouseId == $lastWarehouseId || $rawTotal <= 0) {
                $groupSubtotal = round($totalSubtotal - $allocated, 2);
            } else {
                $groupSubtotal = round(((float) $groupLines->sum('line_total')) / $rawTotal * $totalSubtotal, 2);
            }
            $allocated += $groupSubtotal;

            // تكلفة موحّدة بدون فصل (قرار صريح — راجع gold_weight_pool_design_approved.md):
            // تكلفة القطع المفردة (jewelryItem->cost) + cogs_locked المُقفَل وقت الترحيل
            // لأسطر الوزن، بنفس حساب تكلفة المبيعات الواحد.
            $groupCost = round((float) $groupLines->sum(fn ($line) => $line->line_type === 'weight_pool'
                ? (float) $line->cogs_locked
                : (float) $line->jewelryItem->cost), 2);

            // مستودع "عرض/أمانة": القطعة مو ملك المحل أصلاً، فما فيه حركة مخزون/تكلفة مبيعات
            // عادية — الإيراد يُقيّد على حساب إيراد الأمانات، والتكلفة على حساب تكلفتها
            // مقابل إقفال نفس "حساب الحيازة" اللي انفتح وقت ترحيل سند العرض. أسطر weight_pool
            // ممنوعة أصلًا من الإشارة لمستودع من نوع offer (تحقق SalesInvoiceController)،
            // فهذا الفرع دائمًا أسطر serialized فقط.
            [$revenueKind, $costKind, $inventoryKind] = $warehouse->type === 'offer'
                ? ['offer_revenue', 'offer_cost', 'offer_holding']
                : ['revenue', 'cost_of_sales', 'inventory'];

            // نصيب مالك الأمانة من الربح يُخصم مباشرة من إيراد بيعها (بدل تسجيله "تكلفة بيع"
            // منفصلة مقابل التزام مستقل) — صافي الإيراد المسجَّل يعكس فعليًا حصة المحل بس.
            // راجع profitShareLiabilityLines() أسفل: صار يرجّع سطر الالتزام (تجاه المالك) فقط،
            // بدون سطر التكلفة المقابل، لأن هذا الخصم من الإيراد هو المقابل الصحيح له الآن.
            $groupProfitShare = $warehouse->type === 'offer' ? $this->groupProfitShareTotal($groupLines, $taxMode) : 0.0;

            // فصل إيراد المصنعية عن إيراد مادة الذهب (قرار صريح، حساب منفصل تمامًا عن
            // revenue_account_id العادي): المصنعية جزء من line_total لكل سطر weight_pool،
            // فنشتق نصيبها من صافي إيراد المجموعة (groupSubtotal، بعد أي تقريب ضريبة شاملة)
            // بنفس نسبة (مصنعية خام ÷ إجمالي خام المجموعة) — ثم إيراد المادة = الباقي، عشان
            // مجموع الاثنين يطابق groupSubtotal تمامًا (لا فرق تقريبي يكسر توازن القيد).
            $groupRawTotal = (float) $groupLines->sum('line_total');
            $groupManufacturingFeeRaw = round((float) $groupLines->where('line_type', 'weight_pool')->sum('manufacturing_fee'), 2);
            $groupManufacturingRevenue = $groupManufacturingFeeRaw > 0 && $groupRawTotal > 0
                ? round($groupSubtotal * ($groupManufacturingFeeRaw / $groupRawTotal), 2)
                : 0.0;
            $groupMaterialRevenue = round($groupSubtotal - $groupManufacturingRevenue, 2);

            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, $revenueKind), 'credit' => round($groupMaterialRevenue - $groupProfitShare, 2)];
            if ($groupManufacturingRevenue > 0) {
                $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, 'manufacturing_revenue'), 'credit' => $groupManufacturingRevenue];
            }
            if (! current_workspace_is_no_stock()) {
                $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, $costKind), 'debit' => $groupCost];
                $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, $inventoryKind), 'credit' => $groupCost];
            }

            if ($warehouse->type === 'offer') {
                array_push($lines, ...$this->consignorVisibilityLines(
                    $groupLines,
                    $this->warehouseAccountId($warehouse, 'offer_holding'),
                    'credit',
                ));
                array_push($lines, ...$this->profitShareLiabilityLines($groupLines, $taxMode));
            }
        }

        return $lines;
    }

    /**
     * سطور إضافية ذاتية الإلغاء (تُلغي بعضها محاسبيًا — صفر أثر على الرصيد الحقيقي لحساب
     * الحيازة) تُضاف بس عشان تظهر حركة بكشف حساب مالك القطعة الأصلي (العميل/المورد) وقت
     * بيع/إرجاع قطعته فعليًا — بدل ما تظهر وقت سند العرض نفسه. الجانب المرئي ($visibleSide)
     * دائن وقت البيع (يعني "صرنا مدينين له")، ومدين وقت المرتجع (عكسها). راجع
     * PurchaseDocumentPostingService::postCustomerPayout للسطر المقابل (تصفية الالتزام)
     * اللي يظهر لاحقًا وقت السداد الفعلي — هذولا الثلاثة مع بعض يكوّنون كامل الحركة المرئية
     * بكشف حساب مالك القطعة عبر دورة حياتها (بيع → [مرتجع؟] → سداد).
     *
     * @param  Collection  $lines  أسطر فاتورة/مرتجع من نفس المستودع (كل عنصر له ->jewelryItem)
     */
    private function consignorVisibilityLines($lines, int $holdingAccountId, string $visibleSide): array
    {
        $out = [];
        foreach ($lines as $line) {
            if ($line->line_type === 'weight_pool') {
                continue;
            }

            $voucher = $line->jewelryItem->offerVoucherLine?->offerVoucher;
            if (! $voucher) {
                continue;
            }
            // سند العرض الفوري سُدّدت تكلفته عند الاستلام، فلا نظهرها مرة ثانية
            // كاستحقاق على كشف الطرف وقت البيع. نصيب الربح يبقى حركة مستقلة أدناه.
            if ($voucher->payment_timing === 'immediate') {
                continue;
            }
            $partyType = $voucher->party_type;
            $partyId = $partyType === 'supplier' ? $voucher->supplier_id : $voucher->customer_id;
            $amount = round((float) $line->jewelryItem->cost, 2);
            if ($amount <= 0) {
                continue;
            }
            $description = 'تكلفة القطعة '.$line->jewelryItem->item_code;
            $hiddenSide = $visibleSide === 'credit' ? 'debit' : 'credit';
            $out[] = ['accounting_account_id' => $holdingAccountId, $visibleSide => $amount, 'party_type' => $partyType, 'party_id' => $partyId, 'description' => $description];
            $out[] = ['accounting_account_id' => $holdingAccountId, $hiddenSide => $amount, 'description' => $description];
        }

        return $out;
    }

    /**
     * عكس المخزون/تكلفة المبيعات حسب مستودع كل قطعة مرتجعة — بدون توزيع تناسبي
     * لأن التكلفة قيمة مخزّنة دقيقة بكل قطعة (بعكس الإيراد المشتق من الضريبة).
     *
     * @param  Collection  $returnLines
     * @return array<int, array>
     */
    private function inventoryReversalLinesByWarehouse($returnLines, string $taxMode): array
    {
        // سطر weight_pool ما له jewelryItem أصلًا — المستودع يُشتق من سطر فاتورة البيع
        // الأصلي (نفس المستودع اللي خُصم منه الرصيد وقت البيع)، راجع revenueAndCostLinesByWarehouse()
        // اللي تتبع نفس النمط لأسطر الفاتورة نفسها.
        if (current_workspace_is_no_stock()) {
            return [];
        }

        $groups = $returnLines->groupBy(fn ($rline) => $rline->line_type === 'weight_pool'
            ? $rline->salesInvoiceLine->warehouse_id
            : $rline->jewelryItem->warehouse_id);

        $lines = [];
        foreach ($groups as $warehouseId => $groupLines) {
            $warehouse = Warehouse::findOrFail($warehouseId);
            // تكلفة القطع المفردة (jewelryItem->cost) + cogs_reversed المحسوب أعلاه بـ
            // postSalesReturn() لأسطر الوزن (نصيب من cogs_locked الأصلي بنسبة الوزن المرتجع)،
            // بنفس نمط تكلفة المبيعات الموحّدة المستخدم وقت البيع (revenueAndCostLinesByWarehouse).
            $groupCost = round((float) $groupLines->sum(fn ($rline) => $rline->line_type === 'weight_pool'
                ? (float) $rline->cogs_reversed
                : (float) $rline->jewelryItem->cost), 2);

            [$costKind, $inventoryKind] = $warehouse->type === 'offer'
                ? ['offer_cost', 'offer_holding']
                : ['cost_of_sales', 'inventory'];

            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, $inventoryKind), 'debit' => $groupCost];
            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, $costKind), 'credit' => $groupCost];

            if ($warehouse->type === 'offer') {
                array_push($lines, ...$this->consignorVisibilityLines(
                    $groupLines,
                    $this->warehouseAccountId($warehouse, 'offer_holding'),
                    'debit',
                ));
                array_push($lines, ...$this->profitShareLiabilityLines($groupLines, $taxMode, true));
            }
        }

        return $lines;
    }

    /**
     * نصيب ربح كل قطعة أمانة ضمن الأسطر المُمرَّرة (بيع أو مرتجع — تُقبل أسطر SalesInvoiceLine
     * أو SalesReturnLine بلا تمييز)، لأي قطعة عندها نسبة ربح معرَّفة وربح فعلي أكبر من صفر.
     * مصدر واحد يُستخدم لكل من groupProfitShareTotal() (خصم الإيراد) وprofitShareLiabilityLines()
     * (سطر الالتزام)، بدل حساب نفس النصيب مرتين بمكانين منفصلين قد يختلفا لاحقًا بالغلط.
     *
     * @return array<int, array{item: JewelryItem, voucher: OfferVoucher, share: array}>
     */
    private function lineProfitShares($lines, string $taxMode): array
    {
        $result = [];

        foreach ($lines as $line) {
            // أسطر weight_pool ما لها قطعة مفردة أصلًا (jewelryItem = null) — التحقق بالكنترولر
            // يمنع ربطها بمستودع من نوع offer أصلًا، لكن هذا حارس دفاعي إضافي بلا كلفة.
            if ($line->line_type === 'weight_pool') {
                continue;
            }

            $item = $line->jewelryItem;
            $voucher = $item->offerVoucherLine?->offerVoucher;
            if (! $voucher) {
                continue;
            }

            $saleLine = $line instanceof SalesReturnLine ? $line->salesInvoiceLine : $line;
            $saleAmount = ConsignmentProfitShare::netSaleAmount($saleLine, $taxMode);
            $share = ConsignmentProfitShare::calculate($item, $saleAmount);
            if ($share['share'] <= 0) {
                continue;
            }

            $result[] = ['item' => $item, 'voucher' => $voucher, 'share' => $share];
        }

        return $result;
    }

    /**
     * إجمالي نصيب الربح لكل الأسطر المُمرَّرة — يُخصم من سطر الإيراد وقت البيع (أو من سطر
     * حساب المرتجعات وقت الإرجاع) بدل ما يُسجَّل "تكلفة بيع" منفصلة، راجع
     * revenueAndCostLinesByWarehouse()/postSalesReturn().
     */
    private function groupProfitShareTotal($lines, string $taxMode): float
    {
        return round(array_sum(array_map(fn ($entry) => $entry['share']['share'], $this->lineProfitShares($lines, $taxMode))), 2);
    }

    /**
     * يثبت نصيب مالك قطعة الأمانة من الربح كالتزام مستقل تجاهه وقت البيع (مقابل خصمه من
     * الإيراد مباشرة، مو تكلفة بيع منفصلة)، ويعكسه بالكامل عند مرتجع البيع.
     */
    private function profitShareLiabilityLines($lines, string $taxMode, bool $reverse = false): array
    {
        $out = [];

        foreach ($this->lineProfitShares($lines, $taxMode) as $entry) {
            $item = $entry['item'];
            $voucher = $entry['voucher'];
            $share = $entry['share'];

            $partyId = $voucher->party_type === 'supplier' ? $voucher->supplier_id : $voucher->customer_id;
            $description = 'نصيب ربح القطعة '.$item->item_code.' ('.number_format($share['percent'], 2).'%)';
            $liabilitySide = $reverse ? 'debit' : 'credit';

            $party = $voucher->party();

            if (! $party) {
                throw ValidationException::withMessages(['lines' => 'سند العرض '.$voucher->voucher_no.' غير مرتبط بعميل أو مورد صالح.']);
            }

            $out[] = [
                // نفس قاعدة PurchaseDocumentPostingService::offerLiabilityAccountId(): حساب
                // سندات الأمانات بمستودع سطر السند، متفرّعًا على نوع الطرف المصدر (عميل
                // مقابل مورد). لازم يطابق حساب الترحيل الأصلي، وإلا انقسم رصيد المالك بين
                // حسابين ولا يتصفّى بسند الصرف.
                'accounting_account_id' => $this->offerLiabilityAccountId($item, $voucher, $party instanceof Customer),
                $liabilitySide => $share['share'],
                'party_type' => $voucher->party_type,
                'party_id' => $partyId,
                'description' => $description,
            ];
        }

        return $out;
    }

    /**
     * حساب سندات الأمانات المقابل لقطعة أمانة — يُشتق من **مستودع سطر سند العرض الأصلي**،
     * لا من مستودع القطعة الحالي (القابل للتعديل من صفحة القطع)، ثم يتفرّع على نوع الطرف
     * المصدر، عشان يطابق الحساب الذي أُثبت عليه الالتزام وقت ترحيل السند.
     */
    private function offerLiabilityAccountId(JewelryItem $item, OfferVoucher $voucher, bool $fromCustomer): int
    {
        $warehouse = $item->offerVoucherLine?->warehouse_id
            ? Warehouse::find($item->offerVoucherLine->warehouse_id)
            : null;

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'lines' => 'تعذر تحديد مستودع سند العرض '.$voucher->voucher_no.' لتحديد حساب سندات الأمانات.',
            ]);
        }

        return $this->warehouseAccountId(
            $warehouse,
            $fromCustomer ? 'offer_liability_customer' : 'offer_liability_supplier',
        );
    }

    private function warehouseAccountId(Warehouse $warehouse, string $kind): int
    {
        [$field, $relation, $label] = match ($kind) {
            'inventory' => ['inventory_account_id', 'inventoryAccount', 'مخزون'],
            'revenue' => ['revenue_account_id', 'revenueAccount', 'إيرادات'],
            'cost_of_sales' => ['cost_of_sales_account_id', 'costOfSalesAccount', 'تكلفة مبيعات'],
            'manufacturing_revenue' => ['manufacturing_revenue_account_id', 'manufacturingRevenueAccount', 'إيراد مصنعية'],
            'offer_holding' => ['offer_holding_account_id', 'offerHoldingAccount', 'مخزن سجل الأمانات'],
            'offer_cost' => ['offer_cost_account_id', 'offerCostAccount', 'تكلفة بيع الأمانات'],
            'offer_revenue' => ['offer_revenue_account_id', 'offerRevenueAccount', 'إيراد مبيعات الأمانات'],
            'offer_liability_customer' => ['offer_liability_customer_account_id', 'offerLiabilityCustomerAccount', 'سندات أمانات العملاء'],
            'offer_liability_supplier' => ['offer_liability_supplier_account_id', 'offerLiabilitySupplierAccount', 'سندات أمانات الموردين'],
        };

        if (! $warehouse->{$field}) {
            throw ValidationException::withMessages([
                'lines' => 'المستودع "'.$warehouse->name.'" غير مرتبط بحساب '.$label.'. اربطه أولاً من صفحة المستودعات.',
            ]);
        }

        return $warehouse->{$relation}->id;
    }

    private function accountId(string $code): int
    {
        return AccountingAccount::where('code', $code)->firstOrFail()->id;
    }

    /** حساب عميل (ذمم مدينة أو دائنة) بلا إنشاء في المعاينة: يُرجَع الحساب النائب إن لم يكن منشأً بعد. */
    private function partyAccountId(Customer $customer, bool $payable, bool $dryRun): int
    {
        $field = $payable ? 'payable_accounting_account_id' : 'accounting_account_id';
        if ($dryRun && ! $customer->{$field}) {
            return self::PLACEHOLDER_ACCOUNT_ID;
        }

        return $payable ? $this->accountProvisioning->customerPayableAccountId($customer) : $this->accountProvisioning->customerAccountId($customer);
    }

    private function salesReturnRefundClearingAccountId(bool $dryRun = false): int
    {
        $account = AccountingAccount::where('code', self::SALES_RETURN_REFUND_CLEARING_ACCOUNT_CODE)->first();
        if ($account) {
            return $account->id;
        }
        if ($dryRun) {
            return self::PLACEHOLDER_ACCOUNT_ID; // الترحيل الفعلي ينشئه عند أول استعمال
        }

        $parent = AccountingAccount::where('code', '22')->first();

        return AccountingAccount::create([
            'parent_id' => $parent?->id,
            'code' => self::SALES_RETURN_REFUND_CLEARING_ACCOUNT_CODE,
            'name_ar' => 'مستحقات رد مرتجعات البيع النقدية',
            'account_type' => 'liability',
            'normal_balance' => 'credit',
            'is_group' => false,
            'is_system' => true,
            'allow_manual_entries' => false,
            'level' => $parent ? $parent->level + 1 : 3,
            'sort_order' => 50,
            'is_active' => true,
        ])->id;
    }

    private function cashLedgerAccountId(?CashAccount $cashAccount): int
    {
        if (! $cashAccount || ! $cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'الصندوق غير مربوط بحساب بشجرة الحسابات بعد.']);
        }

        return $cashAccount->ledger_account_id;
    }

    /**
     * دفعة شبكة مرتبطة بنوع بطاقة: تنقسم لسطر صافي (يوصل فعليًا لحساب البنك، بعد خصم
     * رسوم البوابة) وسطر رسوم مستقل (لحساب نوع البطاقة نفسه بالإعدادات) — إجمالي الفاتورة
     * اللي يدفعها العميل ما يتأثر، الرسوم مصروف داخلي على المحل فقط.
     *
     * @return array<int, array{accounting_account_id:int, debit:float}>
     */
    private function cardAwareDebitLines(CashAccount $cashAccount, float $amount, int $cardTypeId): array
    {
        $cardType = CardType::findOrFail($cardTypeId);
        $fee = min($amount, $cardType->feeFor($amount));
        $net = round($amount - $fee, 2);

        $lines = [];
        if ($net > 0) {
            $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($cashAccount), 'debit' => $net];
        }
        if ($fee > 0) {
            $lines[] = ['accounting_account_id' => $cardType->accounting_account_id, 'debit' => $fee];
        }

        return $lines;
    }
}
