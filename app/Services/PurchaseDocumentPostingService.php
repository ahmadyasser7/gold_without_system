<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutLine;
use App\Models\CustomerPayoutPayment;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\OfferReturn;
use App\Models\OfferReturnLine;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\PurchaseVoucher;
use App\Models\SalesInvoiceLine;
use App\Models\Warehouse;
use App\Support\CustomerPayoutAllocation;
use App\Support\OfferItemSettlement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseDocumentPostingService
{
    private const VAT_ACCOUNT_CODE = '12110001';

    /**
     * حقول السطر التي تمسّ المحاسبة أو المخزون أو المواصفات المُوثّقة — تعديلها ممنوع على قطعة
     * لها أثر لاحق. الوزن والعيار والنقاء والحالة ضمنها لأن تقارير الوزن وبطاقة القطعة المباعة
     * مبنية عليها، فتغييرها بصمت يغيّر تاريخًا مُوثّقًا.
     * القابل للتصحيح على قطعة مقفلة: الاسم، الرقم الإضافي، رقم الموديل، اللون، الوصف،
     * المتغيرات، والصور.
     */
    private const POSTED_EDIT_LOCKED_FIELDS = [
        'warehouse_id', 'cost', 'additional_cost', 'sell_price', 'card_price',
        'weight_g', 'karat', 'purity', 'condition',
    ];

    /**
     * حقول لا تُعدّل على سطر مُرحّل قائم مهما كانت حالة قطعته: بادئة `item_code` مشتقة من
     * `code_prefix` الصنف وقت التوليد، وتغيير الصنف بعد الترحيل يترك الكود والملصق والـQR
     * والبحث بالبادئة تشير لصنف آخر. راجع decisions.md.
     */
    private const POSTED_EDIT_IMMUTABLE_FIELDS = ['category_id'];

    /** حقول الرأس التي يجمّدها مرتجع شراء مُرحّل لأن قيده مبني عليها وقت ترحيله. */
    private const RETURN_FROZEN_HEADER_FIELDS = [
        'party_type', 'customer_id', 'supplier_id', 'walk_in_name', 'walk_in_phone',
        'payment_timing', 'cash_account_id', 'tax_mode',
    ];

    /** حقول الرأس التي يجمّدها سند شراء مقفل مرتبط: هوية الطرف المُوثّقة بالسند. */
    private const VOUCHER_FROZEN_HEADER_FIELDS = [
        'party_type', 'customer_id', 'supplier_id', 'walk_in_name', 'walk_in_phone',
    ];

    /**
     * حقول رأس سند العرض التي يجمّدها أي مستند لاحق: هوية الطرف وحدها — هي التي تحدد حساب
     * الالتزام (أمانات عملاء مقابل أمانات موردين) ووسم الطرف بكل قيد لاحق بالدورة.
     */
    private const OFFER_FROZEN_HEADER_FIELDS = ['party_type', 'customer_id', 'supplier_id'];

    public function __construct(
        private AccountingPostingService $posting,
        private PartyAccountProvisioningService $accountProvisioning,
        private FinancialReportService $financialReport,
    ) {}

    private function partyControlAccountId(PurchaseInvoice $invoice): int
    {
        return $invoice->party_type === 'customer'
            ? $this->accountProvisioning->customerPayableAccountId($invoice->customer)
            : $this->accountProvisioning->supplierAccountId($invoice->supplier);
    }

    public function postPurchaseInvoice(PurchaseInvoice $invoice): PurchaseInvoice
    {
        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages(['invoice' => 'هذي الفاتورة مُرحّلة بالفعل.']);
        }

        $invoice->loadMissing('lines.variantValues', 'lines.images');

        if ($invoice->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'الفاتورة تحتاج سطر واحد على الأقل.']);
        }

        if ($invoice->isCashCustomer() && $invoice->payment_timing !== 'immediate') {
            throw ValidationException::withMessages([
                'payment_timing' => 'الشراء من عميل نقدي يتطلب سدادًا فوريًا من الصندوق.',
            ]);
        }

        if ($invoice->payment_timing === 'immediate') {
            $this->assertSufficientCash($invoice->cashAccount, (float) $invoice->total, $invoice->invoice_date->toDateString(), 'الفاتورة');
        }

        return DB::transaction(function () use ($invoice) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! PurchaseInvoice::whereKey($invoice->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            foreach ($invoice->lines as $line) {
                if ($line->line_type === 'weight_pool') {
                    CategoryWeightBalance::receive(
                        $line->category_id,
                        $line->warehouse_id,
                        current_workspace()?->id,
                        (float) $line->weight_g,
                        (float) $line->cost,
                        [
                            'movement_type' => 'purchase_in',
                            'ref_type' => 'purchase_invoice',
                            'ref_id' => $invoice->id,
                            'ref_no' => $invoice->invoice_no,
                            'party_name' => $invoice->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => $invoice->invoice_date,
                        ],
                    );

                    continue;
                }

                $item = $this->materializeItem($line->category_id, $line->warehouse_id, [
                    'purchase_invoice_line_id' => $line->id,
                    'name' => $line->name,
                    'extra_number' => $line->extra_number,
                    'model_number' => $line->model_number,
                    'karat' => $line->karat,
                    'purity' => $line->purity,
                    'color' => $line->color,
                    'weight_g' => $line->weight_g,
                    'cost' => $line->cost,
                    'additional_cost' => $line->additional_cost,
                    'sell_price' => $line->sell_price,
                    'card_price' => $line->card_price,
                    'condition' => $line->condition,
                    'description' => $line->description,
                ]);

                $this->copyVariantsAndImages($line, $item);
                $line->update(['jewelry_item_id' => $item->id]);

                $this->logMovement($item, 'purchase_in', 'purchase_invoice', $invoice->id, $invoice->invoice_no, $invoice->partyName(), $line->cost, $invoice->invoice_date);
            }

            $entry = $this->posting->createDraft(
                'فاتورة شراء '.$invoice->invoice_no,
                $this->purchaseInvoiceJournalLines($invoice),
                $invoice->invoice_date->toDateString(),
                'purchase_invoice',
                $invoice->id,
            );
            $this->posting->post($entry);

            $invoice->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id]);

            return $invoice->fresh(['lines.jewelryItem']);
        });
    }

    /**
     * أسطر قيد فاتورة الشراء — **مصدر واحد** يستخدمه الترحيل وإعادة البناء بعد التصحيح معًا،
     * حتى لا يتفرّع منطق القيد لنسختين تنحرفان مع الوقت.
     *
     * @return array<int, array<string, mixed>>
     */
    public function purchaseInvoiceJournalLines(PurchaseInvoice $invoice): array
    {
        $invoice->loadMissing('lines', 'cashAccount', 'customer', 'supplier');

        $lines = $this->inventoryDebitLinesByWarehouse($invoice->lines, (float) $invoice->subtotal);

        if ((float) $invoice->tax_amount > 0) {
            $lines[] = [
                'accounting_account_id' => $this->accountId(self::VAT_ACCOUNT_CODE),
                'debit' => (float) $invoice->tax_amount,
            ];
        }

        if ($invoice->payment_timing === 'immediate') {
            $lines[] = [
                'accounting_account_id' => $this->cashLedgerAccountId($invoice->cashAccount),
                'credit' => (float) $invoice->total,
            ];
        } else {
            $lines[] = [
                'accounting_account_id' => $this->partyControlAccountId($invoice),
                'credit' => (float) $invoice->total,
                'party_type' => $invoice->party_type,
                'party_id' => $invoice->party_type === 'customer' ? $invoice->customer_id : $invoice->supplier_id,
            ];
        }

        return $lines;
    }

    /**
     * تصحيح فاتورة شراء **مُرحّلة** (الرأس + الأسطر) مع إعادة بناء قيدها وأثرها المخزوني في
     * مكانهما — بلا إلغاء ترحيل وبلا تغيير رقم المستند.
     *
     * قواعد حاكمة:
     * - الأسطر تُطابَق بالمفتاح lines[i][id] وتُحدَّث في مكانها. الحذف وإعادة الإنشاء ممنوع:
     *   jewelry_items.purchase_invoice_line_id هو nullOnDelete، فحذف السطر يترك قطعة يتيمة بصمت.
     * - كل id مُرسَل لازم يتبع هذه الفاتورة نفسها، وإلا صار التعديل عابرًا للمستندات.
     * - أي قطعة لها أثر لاحق (بيع، مرتجع، أمانة، جرد، حجز، معرض، حركة مخزون بمستند آخر…)
     *   تُرفض ماليًا وتُرفض حذفًا — المخرج الصحيح لها مرتجع شراء، لا تعديل الفاتورة.
     * - حقول القطعة لا تُدهس إلا للحقول التي غيّرها المستخدم فعليًا بالسطر (خصوصًا المستودع:
     *   القطعة قد تكون نُقلت لمستودع آخر من صفحة القطع بعد الترحيل).
     *
     * $validated: نفس مخرج PurchaseInvoiceController::validated() مضافًا له المجاميع المحسوبة
     * (subtotal, tax_amount, total) من computeTotals() القائمة — بلا صيغة مجاميع مستقلة هنا.
     * $syncLineMedia: مُنفِّذ رفع/حذف صور السطر (يملكه الكنترولر لأنه يحتاج Request)، يُستدعى
     * داخل نفس المعاملة: fn (PurchaseInvoiceLine $line, array $row, int $index) => void.
     */
    public function updatePostedPurchaseInvoice(
        PurchaseInvoice $invoice,
        array $validated,
        string $reason,
        ?callable $syncLineMedia = null,
    ): PurchaseInvoice {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'correction_reason' => 'اكتب سببًا واضحًا لتصحيح الفاتورة المرحّلة لا يقل عن 10 أحرف.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $validated, $reason, $syncLineMedia) {
            $invoice = PurchaseInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $invoice->load([
                'lines.jewelryItem', 'lines.variantValues', 'lines.images',
                'cashAccount', 'customer', 'supplier', 'journalEntry',
            ]);

            if ($invoice->status !== 'posted') {
                throw ValidationException::withMessages([
                    'invoice' => 'هذا المسار مخصص لتصحيح الفواتير المُرحّلة فقط.',
                ]);
            }

            if (! $invoice->journalEntry) {
                throw ValidationException::withMessages([
                    'invoice' => 'الفاتورة المُرحّلة بلا قيد محاسبي مرتبط — تعذّر التصحيح.',
                ]);
            }

            // الذهب بالوزن يضيف لرصيد التصنيف بالمستودع لا لقطعة مفردة: مطابقة الأسطر بمعرّفاتها
            // وإعادة بناء أثر المخزون هنا تفترض قطعًا مفردة. تصحيح مثل هذه الفواتير يكون بمرتجع شراء.
            if ($invoice->lines->contains(fn ($line) => $line->line_type === 'weight_pool')) {
                throw ValidationException::withMessages([
                    'invoice' => 'لا يمكن تصحيح فاتورة مُرحّلة فيها ذهب بالوزن — استخدم مرتجع شراء.',
                ]);
            }

            if (collect($validated['lines'])->contains(fn ($row) => ($row['line_type'] ?? 'serialized') === 'weight_pool')) {
                throw ValidationException::withMessages([
                    'lines' => 'لا يمكن إضافة سطر ذهب بالوزن أثناء تصحيح فاتورة مُرحّلة — أنشئ فاتورة شراء جديدة.',
                ]);
            }

            $before = $this->purchaseInvoiceSnapshot($invoice);
            $previousTiming = $invoice->payment_timing;
            $previousCashAccountId = (int) $invoice->cash_account_id;
            $previousTotal = (float) $invoice->total;
            $previousDate = $invoice->invoice_date->toDateString();

            $existingLines = $invoice->lines->keyBy('id');
            // مفاتيح الأسطر تبقى كما أرسلها النموذج (قد تكون غير متصلة: 0 و2 بعد حذف بطاقة —
            // renumber() بالمُكرِّر يحدّث الرقم المرئي فقط لا أسماء الحقول). إعادة الترقيم هنا
            // بـarray_values() كانت تفصل فهرس ملفات الصور (lines.$index.images) عن فهرس السطر،
            // فتلتصق صورة بسطر آخر أو تختفي. راجع lessons-learned.md.
            $submitted = $validated['lines'];
            $submittedIds = $this->assertSubmittedLinesBelongToDocument($submitted, $existingLines, 'الفاتورة');

            $headerAttributes = $this->purchaseInvoiceHeaderAttributes($validated);
            $this->assertPostedHeaderIsEditable($invoice, $headerAttributes);
            $this->assertDocumentDateNotAfterLaterDocuments(
                (string) $headerAttributes['invoice_date'],
                $this->laterDocumentDatesForItems(
                    $invoice->lines->pluck('jewelry_item_id'),
                    purchaseReturnFor: 'purchase_invoice',
                ),
            );
            $this->applyPurchaseInvoiceHeader($invoice, $headerAttributes);
            $invoice->load(['customer', 'supplier', 'cashAccount']);
            $invoiceDate = $invoice->invoice_date;
            $partyName = $invoice->partyName();

            foreach ($existingLines as $lineId => $line) {
                if (! in_array($lineId, $submittedIds, true)) {
                    $this->deletePostedDocumentLine($line, 'مرتجع شراء');
                }
            }

            foreach ($submitted as $index => $row) {
                $attributes = $this->purchaseLineAttributes($row);
                $lineId = empty($row['id']) ? null : (int) $row['id'];

                if ($lineId === null) {
                    $line = $invoice->lines()->create($attributes);
                    $this->syncDocumentLineVariants($line, $row['variants'] ?? []);
                    if ($syncLineMedia) {
                        $syncLineMedia($line, $row, $index);
                    }
                    $line->load(['variantValues', 'images']);

                    $item = $this->materializeItem($line->category_id, $line->warehouse_id, [
                        'purchase_invoice_line_id' => $line->id,
                        'name' => $line->name,
                        'extra_number' => $line->extra_number,
                        'model_number' => $line->model_number,
                        'karat' => $line->karat,
                        'purity' => $line->purity,
                        'color' => $line->color,
                        'weight_g' => $line->weight_g,
                        'cost' => $line->cost,
                        'additional_cost' => $line->additional_cost,
                        'sell_price' => $line->sell_price,
                        'card_price' => $line->card_price,
                        'condition' => $line->condition,
                        'description' => $line->description,
                    ]);
                    $this->copyVariantsAndImages($line, $item);
                    $line->update(['jewelry_item_id' => $item->id]);

                    $this->logMovement($item, 'purchase_in', 'purchase_invoice', $invoice->id, $invoice->invoice_no, $partyName, $line->cost, $invoiceDate);

                    continue;
                }

                $line = $existingLines->get($lineId);
                $item = $line->jewelryItem;
                $changed = $this->changedLineFields($line, $attributes);

                if (array_intersect(self::POSTED_EDIT_IMMUTABLE_FIELDS, array_keys($changed)) !== []) {
                    throw ValidationException::withMessages([
                        'lines' => 'لا يمكن تغيير صنف قطعة بعد الترحيل — بادئة كود القطعة "'
                            .($item->item_code ?? $line->id).'" مشتقة من الصنف، وتغييره يترك الكود والملصق ورمز QR يشيران لصنف آخر.'
                            .' احذف السطر وأضف قطعة بالصنف الصحيح، أو أنشئ مرتجع شراء.',
                    ]);
                }

                if ($item) {
                    $blockedReason = $item->downstreamActivityReason();
                    $lockedChanges = array_intersect(self::POSTED_EDIT_LOCKED_FIELDS, array_keys($changed));

                    if ($blockedReason !== null && $lockedChanges !== []) {
                        throw ValidationException::withMessages([
                            'lines' => 'القطعة "'.$item->item_code.'" لا يمكن تعديل بياناتها المالية أو مواصفاتها من الفاتورة: '
                                .$blockedReason.' أنشئ مرتجع شراء بدلًا من تعديل الفاتورة.',
                        ]);
                    }
                }

                $previousCost = (float) $line->cost;
                $previousWarehouseId = (int) $line->warehouse_id;
                $mediaSignatureBefore = $this->lineMediaSignature($line);
                $line->update($attributes);
                $this->syncDocumentLineVariants($line, $row['variants'] ?? []);
                if ($syncLineMedia) {
                    $syncLineMedia($line, $row, $index);
                }
                $line->load(['variantValues', 'images']);

                if (! $item) {
                    continue;
                }

                if ($changed !== []) {
                    // فرديًا لا whereIn()->update(): التحديث الجماعي يتخطى الـObserver فما يوصل
                    // المتجر الإلكتروني أي تغيير سعر أو حالة.
                    $item->update($changed);
                }

                if ($this->lineMediaSignature($line) !== $mediaSignatureBefore) {
                    $item->variantValues()->delete();
                    $item->images()->delete();
                    $this->copyVariantsAndImages($line, $item);
                }

                $this->refreshDocumentEntryMovement($item, 'purchase_in', 'purchase_invoice', $invoice->id, $invoice->invoice_no, $partyName, (float) $line->cost, $invoiceDate);

                $editNote = $this->editMovementNote($changed, $previousCost, $previousWarehouseId, $line);
                if ($editNote !== null) {
                    $this->logMovement(
                        $item, 'purchase_edit', 'purchase_invoice', $invoice->id, $invoice->invoice_no,
                        $partyName, (float) $line->cost, $invoiceDate, $editNote,
                    );
                }
            }

            $invoice->unsetRelation('lines')->load('lines.jewelryItem');

            if ($invoice->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'الفاتورة تحتاج سطر واحد على الأقل.']);
            }

            if ($invoice->payment_timing === 'immediate') {
                // مبلغ الفاتورة القديم ما زال محسوبًا برصيد الأستاذ (القيد ما انبنى من جديد
                // بعد)، فيُضاف للرصيد المتاح تمامًا مثل نمط assertSufficientPaymentCash.
                $alreadyChargedToSameCash = $previousTiming === 'immediate'
                    && $previousCashAccountId === (int) $invoice->cash_account_id
                    && $previousDate <= $invoice->invoice_date->toDateString();

                $this->assertSufficientCash(
                    $invoice->cashAccount,
                    (float) $invoice->total,
                    $invoice->invoice_date->toDateString(),
                    'الفاتورة',
                    $alreadyChargedToSameCash ? $previousTotal : 0.0,
                );
            }

            // إعادة بناء القيد هي أيضًا نقطة إنفاذ الفترة المقفلة واليوم النقدي للتاريخين
            // (القديم والجديد) — مفروضة داخل AccountingPostingService لا هنا.
            $this->posting->rebuildDocumentEntry(
                $invoice->journalEntry,
                [
                    'entry_date' => $invoice->invoice_date->toDateString(),
                    'description' => 'فاتورة شراء '.$invoice->invoice_no,
                    'correction_reason' => $reason,
                ],
                $this->purchaseInvoiceJournalLines($invoice),
                'purchase_invoice',
                $invoice->id,
            );

            $invoice->load('lines.jewelryItem');
            $after = $this->purchaseInvoiceSnapshot($invoice);

            ActivityLogger::log(
                'purchase_invoice_correction',
                $invoice,
                'صحّح فاتورة الشراء المُرحّلة '.$invoice->invoice_no,
                ['reason' => $reason, 'before' => $before, 'after' => $after],
            );

            return $invoice->fresh(['lines.jewelryItem', 'journalEntry.lines']);
        });
    }

    public function postPurchaseReturn(PurchaseReturn $return): PurchaseReturn
    {
        if ($return->status !== 'draft') {
            throw ValidationException::withMessages(['return' => 'هذا المرتجع مُرحّل بالفعل.']);
        }

        $return->loadMissing('lines.jewelryItem', 'lines.purchaseInvoiceLine.purchaseInvoice.cashAccount');

        if ($return->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج سطر واحد على الأقل.']);
        }

        return DB::transaction(function () use ($return) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! PurchaseReturn::whereKey($return->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            $workspaceId = current_workspace()?->id;

            foreach ($return->lines as $rline) {
                $invoice = $rline->purchaseInvoiceLine->purchaseInvoice;

                if ($rline->line_type === 'weight_pool') {
                    // مرتجع الذهب بالوزن: سطر بدون قطعة مفردة — مرتجع جزئي مسموح، عكس التكلفة بنسبة
                    // القيمة الأصلية المُثبَّتة على سطر الفاتورة (لا WAC اليوم)، ومنع تراكم مرتجعات
                    // يتجاوز الوزن الأصلي عبر أي مستند مرتجع سابق مُرحّل.
                    $originalLine = $rline->purchaseInvoiceLine;
                    $weightReturned = (float) $rline->weight_g_returned;

                    if ($weightReturned <= 0) {
                        throw ValidationException::withMessages(['lines' => 'وزن المرتجع لأحد أسطر ذهب الوزن يجب أن يكون أكبر من صفر.']);
                    }

                    $alreadyReturned = (float) PurchaseReturnLine::where('purchase_invoice_line_id', $originalLine->id)
                        ->where('line_type', 'weight_pool')
                        ->where('id', '!=', $rline->id)
                        ->whereHas('purchaseReturn', fn ($q) => $q->where('status', 'posted'))
                        ->sum('weight_g_returned');

                    if ($alreadyReturned + $weightReturned > (float) $originalLine->weight_g + 0.0005) {
                        throw ValidationException::withMessages([
                            'lines' => 'وزن المرتجع يتجاوز المتاح للإرجاع من سطر الفاتورة الأصلي — المتاح '
                                .number_format(max(0, (float) $originalLine->weight_g - $alreadyReturned), 3).' جم فقط، والمطلوب '
                                .number_format($weightReturned, 3).' جم.',
                        ]);
                    }

                    CategoryWeightBalance::reverseReceive(
                        $originalLine->category_id,
                        $originalLine->warehouse_id,
                        $workspaceId,
                        $weightReturned,
                        $this->weightReturnValue($originalLine->cost, $originalLine->weight_g, $weightReturned),
                        [
                            'movement_type' => 'purchase_return_out',
                            'ref_type' => 'purchase_return',
                            'ref_id' => $return->id,
                            'ref_no' => $return->return_no,
                            'party_name' => $invoice->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => $return->return_date,
                        ],
                    );

                    continue;
                }

                $item = $rline->jewelryItem;
                if ($item->status !== 'in_stock') {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" غير متوفرة بالمخزون حاليًا، لا يمكن إرجاعها.']);
                }

                $item->update(['status' => 'purchase_return']);

                $this->logMovement($item, 'purchase_return', 'purchase_return', $return->id, $return->return_no, $invoice->partyName(), $item->cost, $return->return_date);
            }
            $entry = $this->posting->createDraft(
                'مرتجع شراء '.$return->return_no,
                $this->purchaseReturnJournalLines($return),
                $return->return_date->toDateString(),
                'purchase_return',
                $return->id,
            );
            $this->posting->post($entry);

            $return->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id]);

            return $return->fresh(['lines.jewelryItem']);
        });
    }

    /** قيمة وزن مرتجع من سطر أصلي: التكلفة الأصلية بنسبة الوزن المرتجع (لا WAC اليوم). */
    private function weightReturnValue(mixed $originalCost, mixed $originalWeight, float $weightReturned): float
    {
        return round((float) $originalCost * ($weightReturned / (float) $originalWeight), 2);
    }
    /**
     * أسطر قيد مرتجع الشراء — مصدر واحد يستخدمه الترحيل وإعادة البناء بعد التصحيح معًا.
     * حساب خالص بلا أي أثر (لا يغيّر حالة قطعة ولا يسجّل حركة).
     *
     * كل سطر يُحتسب بضريبة **فاتورته الأصلية** وطريقة سدادها وصندوقها، لأن المرتجع الواحد قد
     * يجمع قطعًا من عدة فواتير مختلفة — فالمرتجع مشتق من مستنداته الأصلية لا مستقل عنها.
     *
     * @return array<int, array<string, mixed>>
     */
    public function purchaseReturnJournalLines(PurchaseReturn $return): array
    {
        $return->loadMissing(
            'lines.jewelryItem',
            'lines.purchaseInvoiceLine.purchaseInvoice.cashAccount',
            'lines.purchaseInvoiceLine.purchaseInvoice.customer',
            'lines.purchaseInvoiceLine.purchaseInvoice.supplier',
        );

        $taxAmount = 0.0;
        $settlements = [];
        $subtotalByWarehouse = [];
        $partyType = null;
        $partyId = null;
        $partyInvoice = null;

        foreach ($return->lines as $rline) {
            $invoice = $rline->purchaseInvoiceLine->purchaseInvoice;
            $partyType = $invoice->party_type;
            $partyId = $invoice->party_type === 'customer' ? $invoice->customer_id : $invoice->supplier_id;
            $partyInvoice = $invoice;

            if ($rline->line_type === 'weight_pool') {
                $originalLine = $rline->purchaseInvoiceLine;
                $lineSubtotal = $this->weightReturnValue($originalLine->cost, $originalLine->weight_g, (float) $rline->weight_g_returned);
                $lineWarehouseId = $originalLine->warehouse_id;
            } else {
                $lineSubtotal = (float) $rline->jewelryItem->cost;
                $lineWarehouseId = $rline->jewelryItem->warehouse_id;
            }
            [$lSubtotal, $lTax, $lTotal] = match ($invoice->tax_mode) {
                'vat_15' => [$lineSubtotal, round($lineSubtotal * 0.15, 2), round($lineSubtotal * 1.15, 2)],
                'vat_15_inclusive' => [
                    round($lineSubtotal / 1.15, 2),
                    round($lineSubtotal - round($lineSubtotal / 1.15, 2), 2),
                    $lineSubtotal,
                ],
                default => [$lineSubtotal, 0.0, $lineSubtotal],
            };

            $subtotalByWarehouse[$lineWarehouseId] = ($subtotalByWarehouse[$lineWarehouseId] ?? 0) + $lSubtotal;
            $taxAmount += $lTax;

            $settlementKey = $invoice->payment_timing === 'immediate' ? 'cash:'.$invoice->cash_account_id : 'party';
            $settlements[$settlementKey] = ($settlements[$settlementKey] ?? 0) + $lTotal;
        }

        $lines = [];
        foreach ($settlements as $key => $amount) {
            if ($key === 'party') {
                $lines[] = [
                    'accounting_account_id' => $this->partyControlAccountId($partyInvoice),
                    'debit' => round($amount, 2),
                    'party_type' => $partyType,
                    'party_id' => $partyId,
                ];
            } else {
                $cashAccount = CashAccount::findOrFail((int) substr($key, 5));
                $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($cashAccount), 'debit' => round($amount, 2)];
            }
        }
        foreach ($subtotalByWarehouse as $warehouseId => $amount) {
            $warehouse = Warehouse::findOrFail($warehouseId);
            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, 'inventory'), 'credit' => round($amount, 2)];
        }
        if ($taxAmount > 0) {
            $lines[] = ['accounting_account_id' => $this->accountId(self::VAT_ACCOUNT_CODE), 'credit' => round($taxAmount, 2)];
        }

        return $lines;
    }

    /**
     * تصحيح مرتجع شراء **مُرحّل**: التاريخ والملاحظات وأسباب الأسطر فقط.
     *
     * **مجموعة القطع المرتجعة غير قابلة للتغيير** (لا إضافة ولا حذف سطر) — راجع decisions.md:
     * إضافة قطعة لمرتجع قديم تُرجِع تاريخ خروجها من المخزون للخلف وقد تكون بيعت بين التاريخين،
     * وحذف سطر يُعيد قطعة للمخزون بتاريخ ماضٍ وقد تكون تحركت بعده — الاثنان يعيدان كتابة تاريخ
     * المخزون بصمت. المخرج الصحيح لقطع إضافية: مرتجع جديد.
     *
     * @param  array{return_date:string, notes?:string|null, reasons?:array<int, string|null>}  $validated
     */
    public function updatePostedPurchaseReturn(PurchaseReturn $return, array $validated, string $reason): PurchaseReturn
    {
        return $this->updatePostedReturnDocument(
            $return,
            $validated,
            $reason,
            dateField: 'return_date',
            numberField: 'return_no',
            sourceType: 'purchase_return',
            entryDescription: 'مرتجع شراء ',
            movementType: 'purchase_return',
            sourceLabel: 'فاتورة الشراء الأصلية',
            activityAction: 'purchase_return_correction',
            activityDescription: 'صحّح مرتجع الشراء المُرحّل ',
            journalLines: fn (PurchaseReturn $fresh) => $this->purchaseReturnJournalLines($fresh),
            partyName: fn ($rline) => $rline->purchaseInvoiceLine->purchaseInvoice->partyName(),
            sourceDates: fn (PurchaseReturn $fresh) => $fresh->lines
                ->map(fn ($rline) => $rline->purchaseInvoiceLine?->purchaseInvoice)
                ->filter()
                ->unique('id')
                ->map(fn ($invoice) => ['date' => $invoice->invoice_date->toDateString(), 'label' => 'فاتورة الشراء '.$invoice->invoice_no])
                ->values()
                ->all(),
        );
    }

    public function postOfferVoucher(OfferVoucher $voucher): OfferVoucher
    {
        if ($voucher->status !== 'draft') {
            throw ValidationException::withMessages(['voucher' => 'هذا السند مُرحّل بالفعل.']);
        }

        $voucher->loadMissing('lines.variantValues', 'lines.images');

        if ($voucher->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'السند يحتاج سطر واحد على الأقل.']);
        }

        if ($voucher->payment_timing === 'immediate' && ! $voucher->cash_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر الصندوق لتسديد سند العرض الفوري.']);
        }

        if ($voucher->payment_timing === 'immediate') {
            $this->assertSufficientCash($voucher->cashAccount, (float) $voucher->subtotal, $voucher->voucher_date->toDateString(), 'سند العرض');
        }

        return DB::transaction(function () use ($voucher) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! OfferVoucher::whereKey($voucher->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            $payoutStatus = $voucher->payment_timing === 'immediate' ? 'paid' : 'unpaid';

            foreach ($voucher->lines as $line) {
                if ($line->line_type === 'weight_pool') {
                    CategoryWeightBalance::receive(
                        $line->category_id,
                        $line->warehouse_id,
                        current_workspace()?->id,
                        (float) $line->weight_g,
                        (float) $line->cost,
                        [
                            'movement_type' => 'offer_in',
                            'ref_type' => 'offer_voucher',
                            'ref_id' => $voucher->id,
                            'ref_no' => $voucher->voucher_no,
                            'party_name' => $voucher->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => $voucher->voucher_date,
                        ],
                    );

                    continue;
                }

                $item = $this->materializeItem($line->category_id, $line->warehouse_id, [
                    'offer_voucher_line_id' => $line->id,
                    'name' => $line->name,
                    'extra_number' => $line->extra_number,
                    'model_number' => $line->model_number,
                    'karat' => $line->karat,
                    'weight_g' => $line->weight_g,
                    'cost' => $line->cost,
                    'additional_cost' => $line->additional_cost,
                    'sell_price' => $line->sell_price,
                    'card_price' => $line->card_price,
                    'condition' => $line->condition,
                    'payout_status' => $payoutStatus,
                    'description' => $line->description,
                ]);

                $this->copyVariantsAndImages($line, $item);
                $line->update(['jewelry_item_id' => $item->id]);

                $this->logMovement($item, 'offer_in', 'offer_voucher', $voucher->id, $voucher->voucher_no, $voucher->partyName(), $line->cost, $voucher->voucher_date);
            }

            $entry = $this->posting->createDraft(
                'سند عرض '.$voucher->voucher_no,
                $this->offerVoucherJournalLines($voucher),
                $voucher->voucher_date->toDateString(),
                'offer_voucher',
                $voucher->id,
            );
            $this->posting->post($entry);

            $voucher->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id]);

            return $voucher->fresh(['lines.jewelryItem']);
        });
    }

    /**
     * أسطر قيد سند العرض — مصدر واحد يستخدمه الترحيل وإعادة البناء بعد التصحيح معًا.
     *
     * المدين دائمًا حساب حيازة الأمانات لمستودع كل سطر. الدائن يتفرّع: الصندوق للسند الفوري،
     * وحساب سندات الأمانات لمستودع السطر موسومًا بالطرف للآجل — ولهذا فإن تغيير **الطرف** أو
     * **مستودع أي سطر** يغيّر حساب الالتزام نفسه، فإعادة البناء تنقل الرصيد كاملًا من الحساب
     * القديم للجديد لأنها تحذف أسطر القيد وتعيد كتابتها. وكشف حساب الطرف مبني على وسم
     * party_type/party_id بسطر القيد (PartyLedgerService) لا على جدول مستقل، فيُصفّى الطرف
     * القديم ويظهر الجديد تلقائيًا بمجرد إعادة البناء — بلا أي خطوة إضافية.
     *
     * @return array<int, array<string, mixed>>
     */
    public function offerVoucherJournalLines(OfferVoucher $voucher): array
    {
        $voucher->loadMissing('lines', 'cashAccount', 'customer', 'supplier');

        $subtotalByWarehouse = $voucher->lines->groupBy('warehouse_id')
            ->map(fn ($group) => round((float) $group->sum('cost'), 2))
            ->filter(fn ($amount) => $amount > 0);

        $lines = [];
        foreach ($subtotalByWarehouse as $warehouseId => $amount) {
            $warehouse = Warehouse::findOrFail($warehouseId);
            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, 'offer_holding'), 'debit' => $amount];
        }

        if ($voucher->payment_timing === 'immediate') {
            $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($voucher->cashAccount), 'credit' => (float) $voucher->subtotal];
        } else {
            // الالتزام يتبع مستودع كل سطر تمامًا مثل الطرف المدين، ثم يتفرّع على نوع
            // الطرف المصدر: حساب سندات أمانات العملاء بالمستودع للعميل، وحساب سندات
            // أمانات الموردين له للمورد. السند الواحد قد يجمع أسطر مجوهرات وأسطر
            // ساعات، فالتقسيم حقيقي لا صوري.
            foreach ($subtotalByWarehouse as $warehouseId => $amount) {
                $lines[] = [
                    'accounting_account_id' => $this->offerLiabilityAccountId($voucher, Warehouse::findOrFail($warehouseId)),
                    'credit' => $amount,
                    'party_type' => $voucher->party_type,
                    'party_id' => $voucher->party_type === 'customer' ? $voucher->customer_id : $voucher->supplier_id,
                ];
            }
        }

        return $lines;
    }

    /**
     * المستندات اللاحقة التي تجمّد **هوية طرف** سند العرض المُرحّل. كلها نسخت الطرف أو بنت
     * حساب التزامه من السند وقت ترحيلها، فتغييره بعدها يترك قيودها على طرف وقيد السند على طرف آخر:
     *
     * - **مرتجع سند عرض مُرحّل**: `postOfferReturn()` يقيّد مدين الالتزام على حساب أمانات
     *   `offerLiabilityAccountId($partyVoucher, ...)` موسومًا بطرف السند.
     * - **سند صرف مستحق** (ولو مسودة): `CustomerPayout` ينسخ `party_type/customer_id/supplier_id`
     *   عند إنشائه، ودفعاته المُرحّلة تقيّد مدين الالتزام على نفس الحساب بنفس الوسم.
     * - **قطعة انباعت**: قيد فاتورة البيع يحمل سطر التزام لمالك الأمانة مشتقًا من طرف السند
     *   ومن مستودع سطره (`SalesDocumentPostingService::offerLiabilityAccountId()`).
     *
     * @return array{return: ?OfferReturn, payout: ?CustomerPayout, sold_item_code: ?string}
     */
    public function postedOfferVoucherHeaderLocks(OfferVoucher $voucher): array
    {
        $lineIds = $voucher->lines()->pluck('id');
        $itemIds = JewelryItem::whereIn('offer_voucher_line_id', $lineIds)->pluck('id');

        return [
            'return' => OfferReturn::where('status', 'posted')
                ->where(fn ($query) => $query
                    ->where('offer_voucher_id', $voucher->id)
                    ->orWhereHas('lines', fn ($line) => $line->whereIn('offer_voucher_line_id', $lineIds)))
                ->orderBy('id')
                ->first(),
            'payout' => $itemIds->isEmpty() ? null : CustomerPayout::where('status', '!=', 'canceled')
                ->whereHas('lines', fn ($line) => $line->whereIn('jewelry_item_id', $itemIds))
                ->orderBy('id')
                ->first(),
            'sold_item_code' => $itemIds->isEmpty() ? null : JewelryItem::whereIn('id', $itemIds)
                ->where('status', 'sold')
                ->orderBy('id')
                ->value('item_code'),
        ];
    }

    /**
     * تصحيح سند عرض **مُرحّل** (الرأس + الأسطر) مع إعادة بناء قيده وأثره المخزوني في مكانهما —
     * بنفس بنية تصحيح فاتورة الشراء المُرحّلة وبنفس الحمايات المشتركة.
     *
     * فروق سند العرض عن فاتورة الشراء:
     * - `payment_timing`/`cash_account_id` **ليست قابلة للتعديل هنا**: سند العرض آجل دائمًا من
     *   الواجهة (`OfferVoucherController::validated()` يفرض ذلك)، وتغييرها يقلب طرف القيد
     *   المقابل من حساب أمانات الطرف إلى الصندوق ويغيّر استحقاق التكلفة بـ
     *   `ConsignmentProfitShare::calculate()`. فتُثبَّت على قيمتها المحفوظة.
     * - هوية الطرف تتجمّد بأي مستند لاحق (راجع `postedOfferVoucherHeaderLocks()`).
     * - `profit_share_percent` يُقرأ **حيًّا** من سطر السند وقت إنشاء سند الصرف (لا وقت البيع
     *   ولا وقت السند)، فيبقى قابلًا للتصحيح حتى بعد بيع القطعة ما دام لم يُنشأ له سند صرف.
     *
     * @param  array<string, mixed>  $validated  مخرج OfferVoucherController::validated()
     */
    public function updatePostedOfferVoucher(
        OfferVoucher $voucher,
        array $validated,
        string $reason,
        ?callable $syncLineMedia = null,
    ): OfferVoucher {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'correction_reason' => 'اكتب سببًا واضحًا لتصحيح سند العرض المُرحّل لا يقل عن 10 أحرف.',
            ]);
        }

        return DB::transaction(function () use ($voucher, $validated, $reason, $syncLineMedia) {
            $voucher = OfferVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            $voucher->load([
                'lines.jewelryItem', 'lines.variantValues', 'lines.images',
                'cashAccount', 'customer', 'supplier', 'journalEntry',
            ]);

            if ($voucher->status !== 'posted') {
                throw ValidationException::withMessages([
                    'voucher' => 'هذا المسار مخصص لتصحيح سندات العرض المُرحّلة فقط.',
                ]);
            }

            if (! $voucher->journalEntry) {
                throw ValidationException::withMessages([
                    'voucher' => 'سند العرض المُرحّل بلا قيد محاسبي مرتبط — تعذّر التصحيح.',
                ]);
            }

            if ($voucher->lines->contains(fn ($line) => $line->line_type === 'weight_pool')
                || collect($validated['lines'])->contains(fn ($row) => ($row['line_type'] ?? 'serialized') === 'weight_pool')) {
                throw ValidationException::withMessages([
                    'voucher' => 'لا يمكن تصحيح سند عرض مُرحّل فيه ذهب بالوزن — استخدم مرتجع سند عرض.',
                ]);
            }

            $before = $this->offerVoucherSnapshot($voucher);

            $existingLines = $voucher->lines->keyBy('id');
            // المفاتيح تبقى كما أرسلها النموذج (قد تكون غير متصلة بعد حذف بطاقة) — راجع
            // lessons-learned.md #41: إعادة ترقيمها تفصل فهرس ملفات الصور عن فهرس السطر.
            $submitted = $validated['lines'];
            $submittedIds = $this->assertSubmittedLinesBelongToDocument($submitted, $existingLines, 'سند العرض');

            $headerAttributes = $this->offerVoucherHeaderAttributes($voucher, $validated);
            $this->assertPostedOfferVoucherHeaderIsEditable($voucher, $headerAttributes);
            $this->assertDocumentDateNotAfterLaterDocuments(
                (string) $headerAttributes['voucher_date'],
                $this->laterDocumentDatesForItems(
                    $voucher->lines->pluck('jewelry_item_id'),
                    offerReturnFor: 'offer_voucher',
                ),
            );
            $voucher->update($headerAttributes);
            $voucher->load(['customer', 'supplier', 'cashAccount']);
            $voucherDate = $voucher->voucher_date;
            $partyName = $voucher->partyName();

            foreach ($existingLines as $lineId => $line) {
                if (! in_array($lineId, $submittedIds, true)) {
                    $this->deletePostedDocumentLine($line, 'مرتجع سند عرض');
                }
            }

            foreach ($submitted as $index => $row) {
                $attributes = $this->offerVoucherLineAttributes($row);
                $lineId = empty($row['id']) ? null : (int) $row['id'];

                if ($lineId === null) {
                    $line = $voucher->lines()->create($attributes);
                    $this->syncDocumentLineVariants($line, $row['variants'] ?? []);
                    if ($syncLineMedia) {
                        $syncLineMedia($line, $row, $index);
                    }
                    $line->load(['variantValues', 'images']);

                    $item = $this->materializeItem($line->category_id, $line->warehouse_id, [
                        'offer_voucher_line_id' => $line->id,
                        'name' => $line->name,
                        'extra_number' => $line->extra_number,
                        'model_number' => $line->model_number,
                        'karat' => $line->karat,
                        'weight_g' => $line->weight_g,
                        'cost' => $line->cost,
                        'additional_cost' => $line->additional_cost,
                        'sell_price' => $line->sell_price,
                        'card_price' => $line->card_price,
                        'condition' => $line->condition,
                        'payout_status' => $voucher->payment_timing === 'immediate' ? 'paid' : 'unpaid',
                        'description' => $line->description,
                    ]);
                    $this->copyVariantsAndImages($line, $item);
                    $line->update(['jewelry_item_id' => $item->id]);

                    $this->logMovement($item, 'offer_in', 'offer_voucher', $voucher->id, $voucher->voucher_no, $partyName, $line->cost, $voucherDate);

                    continue;
                }

                $line = $existingLines->get($lineId);
                $item = $line->jewelryItem;
                $changed = $this->changedLineFields($line, $attributes);

                if (array_intersect(self::POSTED_EDIT_IMMUTABLE_FIELDS, array_keys($changed)) !== []) {
                    throw ValidationException::withMessages([
                        'lines' => 'لا يمكن تغيير صنف قطعة بعد الترحيل — بادئة كود القطعة "'
                            .($item->item_code ?? $line->id).'" مشتقة من الصنف، وتغييره يترك الكود والملصق ورمز QR يشيران لصنف آخر.'
                            .' احذف السطر وأضف قطعة بالصنف الصحيح، أو أنشئ مرتجع سند عرض.',
                    ]);
                }

                if ($item) {
                    $blockedReason = $item->downstreamActivityReason();
                    $lockedChanges = array_intersect(self::POSTED_EDIT_LOCKED_FIELDS, array_keys($changed));

                    if ($blockedReason !== null && $lockedChanges !== []) {
                        throw ValidationException::withMessages([
                            'lines' => 'القطعة "'.$item->item_code.'" لا يمكن تعديل بياناتها المالية أو مواصفاتها من السند: '
                                .$blockedReason.' أنشئ مرتجع سند عرض بدلًا من تعديل السند.',
                        ]);
                    }

                    // نصيب الربح يُقرأ حيًّا وقت إنشاء سند الصرف، فتصحيحه مسموح بعد البيع لكن
                    // يُمنع بمجرد وجود سطر سند صرف (ولو مسودة) لأنه جمّد النسبة والمبالغ.
                    if (array_key_exists('profit_share_percent', $changed)
                        && ($freezeReason = $this->profitShareFreezeReason($item)) !== null) {
                        throw ValidationException::withMessages([
                            'lines' => 'نسبة تقسيم ربح القطعة "'.$item->item_code.'" غير قابلة للتعديل: '.$freezeReason
                                .'. تعديلها الآن يترك فرقًا دائمًا بحساب الأمانات وبكشف حساب المالك — أنشئ قيد تصحيح محاسبي بدلًا منه.',
                        ]);
                    }
                }

                $previousCost = (float) $line->cost;
                $previousWarehouseId = (int) $line->warehouse_id;
                $mediaSignatureBefore = $this->lineMediaSignature($line);
                $line->update($attributes);
                $this->syncDocumentLineVariants($line, $row['variants'] ?? []);
                if ($syncLineMedia) {
                    $syncLineMedia($line, $row, $index);
                }
                $line->load(['variantValues', 'images']);

                if (! $item) {
                    continue;
                }

                // نسبة الربح تعيش على سطر السند لا على القطعة — تُستثنى من حقول القطعة.
                $itemChanges = array_diff_key($changed, ['profit_share_percent' => null]);
                if ($itemChanges !== []) {
                    $item->update($itemChanges);
                }

                if ($this->lineMediaSignature($line) !== $mediaSignatureBefore) {
                    $item->variantValues()->delete();
                    $item->images()->delete();
                    $this->copyVariantsAndImages($line, $item);
                }

                $this->refreshDocumentEntryMovement($item, 'offer_in', 'offer_voucher', $voucher->id, $voucher->voucher_no, $partyName, (float) $line->cost, $voucherDate);

                $editNote = $this->editMovementNote($changed, $previousCost, $previousWarehouseId, $line);
                if ($editNote !== null) {
                    $this->logMovement(
                        $item, 'offer_edit', 'offer_voucher', $voucher->id, $voucher->voucher_no,
                        $partyName, (float) $line->cost, $voucherDate, $editNote,
                    );
                }
            }

            $voucher->unsetRelation('lines')->load('lines.jewelryItem');

            if ($voucher->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'السند يحتاج سطر واحد على الأقل.']);
            }

            $voucher->update(['subtotal' => round((float) $voucher->lines->sum('cost'), 2)]);

            if ($voucher->payment_timing === 'immediate') {
                $previousDate = $before['voucher_date'];
                $alreadyChargedToSameCash = (int) $before['cash_account_id'] === (int) $voucher->cash_account_id
                    && $previousDate <= $voucher->voucher_date->toDateString();

                $this->assertSufficientCash(
                    $voucher->cashAccount,
                    (float) $voucher->subtotal,
                    $voucher->voucher_date->toDateString(),
                    'سند العرض',
                    $alreadyChargedToSameCash ? (float) $before['subtotal'] : 0.0,
                );
            }

            // إعادة البناء هي أيضًا نقطة إنفاذ الفترة المقفلة واليوم النقدي للتاريخين.
            $this->posting->rebuildDocumentEntry(
                $voucher->journalEntry,
                [
                    'entry_date' => $voucher->voucher_date->toDateString(),
                    'description' => 'سند عرض '.$voucher->voucher_no,
                    'correction_reason' => $reason,
                ],
                $this->offerVoucherJournalLines($voucher),
                'offer_voucher',
                $voucher->id,
            );

            $voucher->load('lines.jewelryItem');
            $after = $this->offerVoucherSnapshot($voucher);

            ActivityLogger::log(
                'offer_voucher_correction',
                $voucher,
                'صحّح سند العرض المُرحّل '.$voucher->voucher_no,
                ['reason' => $reason, 'before' => $before, 'after' => $after],
            );

            return $voucher->fresh(['lines.jewelryItem', 'journalEntry.lines']);
        });
    }

    /**
     * الرأس القابل للتعديل بسند عرض مُرحّل. `payment_timing`/`cash_account_id` تُثبَّت على
     * القيمة المحفوظة ولا تُقرأ من الطلب (السند آجل دائمًا من الواجهة، وتغييرها يقلب حساب
     * الطرف المقابل ويغيّر استحقاق التكلفة بدورة الصرف).
     *
     * @return array<string, mixed>
     */
    private function offerVoucherHeaderAttributes(OfferVoucher $voucher, array $validated): array
    {
        return [
            'party_type' => $validated['party_type'],
            'customer_id' => $validated['party_type'] === 'customer' ? $validated['party_id'] : null,
            'supplier_id' => $validated['party_type'] === 'supplier' ? $validated['party_id'] : null,
            'voucher_date' => $validated['voucher_date'],
            'payment_timing' => $voucher->payment_timing,
            'cash_account_id' => $voucher->cash_account_id,
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function assertPostedOfferVoucherHeaderIsEditable(OfferVoucher $voucher, array $headerAttributes): void
    {
        $frozen = $this->changedHeaderFields($voucher, $headerAttributes, self::OFFER_FROZEN_HEADER_FIELDS);

        if ($frozen === []) {
            return;
        }

        $locks = $this->postedOfferVoucherHeaderLocks($voucher);

        if ($locks['return']) {
            throw ValidationException::withMessages([
                'voucher' => 'مرتجع سند العرض المُرحّل '.$locks['return']->return_no.' قُيّد على حساب أمانات هذا الطرف،'
                    .' فلا يمكن تغيير طرف السند الآن. عدّل التاريخ أو بيانات الأسطر فقط، وللتغييرات الأخرى أنشئ قيد تصحيح محاسبي.',
            ]);
        }

        if ($locks['payout']) {
            throw ValidationException::withMessages([
                'voucher' => 'سند صرف المستحق '.$locks['payout']->payout_no.' أُنشئ على هذا الطرف ونسخ بياناته،'
                    .' فلا يمكن تغيير طرف سند العرض بعده.',
            ]);
        }

        if ($locks['sold_item_code']) {
            throw ValidationException::withMessages([
                'voucher' => 'القطعة "'.$locks['sold_item_code'].'" من هذا السند انباعت، وقيد فاتورة بيعها يحمل التزامًا'
                    .' لمالك الأمانة مشتقًا من طرف السند — فلا يمكن تغيير الطرف بعد البيع.',
            ]);
        }
    }

    /**
     * سبب تجميد نسبة تقسيم الربح، أو null لو ما زالت قابلة للتصحيح.
     *
     * **البيع هو واقعة التجميد الأولى، لا سند الصرف**: قيد فاتورة البيع المُرحّلة يثبّت نصيب
     * المالك كسطر **دائن** على حساب سندات الأمانات ويخصم نفس المبلغ من الإيراد، بالنسبة السائدة
     * لحظة البيع (`SalesDocumentPostingService::profitShareLiabilityLines()` +
     * `groupProfitShareTotal()`). فتعديل النسبة بعد البيع يترك فرقًا دائمًا بحساب الأمانات
     * وبكشف حساب المالك: دائن مُرحّل بالنسبة القديمة مقابل مدين سند صرف بالنسبة الجديدة —
     * ومرتجع البيع يعكس بالنسبة الحيّة لا المُرحّلة فيضاعف الخلل. وإضافة نسبة لقطعة بيعت بلا
     * نسبة أسوأ: قيد البيع بلا سطر نصيب إطلاقًا.
     */
    private function profitShareFreezeReason(JewelryItem $item): ?string
    {
        $soldOn = SalesInvoiceLine::where('jewelry_item_id', $item->id)
            ->whereHas('salesInvoice', fn ($query) => $query->where('status', 'posted'))
            ->exists();

        if ($soldOn) {
            return 'قيد فاتورة بيع القطعة ثبّت نصيب الربح كالتزام لمالكها وخصمه من الإيراد بالنسبة السائدة وقت البيع';
        }

        // قطعة غير مباعة لكن لها سطر سند صرف (ولو مسودة) جمّد النسبة ومبالغها على سطره.
        // استثناء الملغى يطابق JewelryItem::downstreamDocumentQuery() حتى لا يتعارض المعياران.
        $hasPayoutLine = $item->customerPayoutLines()
            ->whereHas('customerPayout', fn ($query) => $query->where('status', '!=', 'canceled'))
            ->exists();

        return $hasPayoutLine ? 'سند صرف مستحق القطعة جمّد النسبة ومبالغها على سطره' : null;
    }

    /**
     * أقدم تاريخ مستند لاحق **مُرحّل** يشتق من هذا المستند — تاريخ المستند لا يجوز أن يتجاوزه،
     * وإلا سبقت حركة المرتجع/البيع/الصرف حركة الدخول نفسها فبقي حساب الحيازة أو المخزون
     * مكشوفًا بلا مقابل بين التاريخين، وضلّل تقرير الأعمار.
     *
     * @param  array<int, array{date: ?string, label: string}>  $laterDocuments
     */
    private function assertDocumentDateNotAfterLaterDocuments(string $newDate, array $laterDocuments): void
    {
        foreach ($laterDocuments as $later) {
            if ($later['date'] !== null && $newDate > $later['date']) {
                throw ValidationException::withMessages([
                    'invoice_date' => 'لا يمكن جعل تاريخ المستند ('.$newDate.') بعد '.$later['label']
                        .' المُرحّل بتاريخ '.$later['date'].' — الحركة اللاحقة تسبق حركة الدخول فيبقى الحساب مكشوفًا بلا مقابل.',
                    'voucher_date' => 'لا يمكن جعل تاريخ المستند ('.$newDate.') بعد '.$later['label']
                        .' المُرحّل بتاريخ '.$later['date'].' — الحركة اللاحقة تسبق حركة الدخول فيبقى الحساب مكشوفًا بلا مقابل.',
                ]);
            }
        }
    }

    /**
     * أحدث تاريخ مستند أصلي يشتق منه هذا المرتجع — تاريخ المرتجع لا يجوز أن يسبقه.
     *
     * @param  array<int, array{date: ?string, label: string}>  $sourceDocuments
     */
    private function assertReturnDateNotBeforeSources(string $newDate, array $sourceDocuments): void
    {
        foreach ($sourceDocuments as $source) {
            if ($source['date'] !== null && $newDate < $source['date']) {
                throw ValidationException::withMessages([
                    'return_date' => 'لا يمكن جعل تاريخ المرتجع ('.$newDate.') قبل '.$source['label']
                        .' بتاريخ '.$source['date'].' — الإرجاع لا يسبق استلام القطعة.',
                ]);
            }
        }
    }

    /**
     * تواريخ المستندات اللاحقة المُرحّلة لقطع مُعطاة: مرتجعاتها وفواتير بيعها ودفعات صرفها.
     *
     * @param  \Illuminate\Support\Collection<int, int>  $itemIds
     * @return array<int, array{date: ?string, label: string}>
     */
    private function laterDocumentDatesForItems(Collection $itemIds, ?string $purchaseReturnFor = null, ?string $offerReturnFor = null): array
    {
        if ($itemIds->isEmpty()) {
            return [];
        }

        $later = [];

        // فاتورة البيع بلا تاريخ يختاره المستخدم — قيدها يُرحَّل بتاريخ اليوم، فتاريخها الفعلي
        // هو `posted_at`.
        $saleDate = SalesInvoiceLine::whereIn('jewelry_item_id', $itemIds)
            ->whereHas('salesInvoice', fn ($query) => $query->where('status', 'posted'))
            ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_lines.sales_invoice_id')
            ->min('sales_invoices.posted_at');
        if ($saleDate) {
            $later[] = ['date' => Carbon::parse($saleDate)->toDateString(), 'label' => 'فاتورة بيع قطعة من هذا المستند'];
        }

        if ($purchaseReturnFor !== null) {
            $returnDate = PurchaseReturnLine::whereIn('jewelry_item_id', $itemIds)
                ->whereHas('purchaseReturn', fn ($query) => $query->where('status', 'posted'))
                ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_lines.purchase_return_id')
                ->min('purchase_returns.return_date');
            if ($returnDate) {
                $later[] = ['date' => Carbon::parse($returnDate)->toDateString(), 'label' => 'مرتجع الشراء'];
            }
        }

        if ($offerReturnFor !== null) {
            $returnDate = OfferReturnLine::whereIn('jewelry_item_id', $itemIds)
                ->whereHas('offerReturn', fn ($query) => $query->where('status', 'posted'))
                ->join('offer_returns', 'offer_returns.id', '=', 'offer_return_lines.offer_return_id')
                ->min('offer_returns.return_date');
            if ($returnDate) {
                $later[] = ['date' => Carbon::parse($returnDate)->toDateString(), 'label' => 'مرتجع سند العرض'];
            }

            $paymentDate = CustomerPayoutLine::whereIn('jewelry_item_id', $itemIds)
                ->join('customer_payout_payments', 'customer_payout_payments.customer_payout_id', '=', 'customer_payout_lines.customer_payout_id')
                ->where('customer_payout_payments.status', 'posted')
                ->min('customer_payout_payments.payment_date');
            if ($paymentDate) {
                $later[] = ['date' => Carbon::parse($paymentDate)->toDateString(), 'label' => 'دفعة صرف مستحق قطعة من هذا السند'];
            }
        }

        return $later;
    }

    /** @return array<string, mixed> */
    private function offerVoucherLineAttributes(array $row): array
    {
        return [
            'category_id' => $row['category_id'],
            'name' => $row['name'] ?? null,
            'extra_number' => $row['extra_number'] ?? null,
            'model_number' => $row['model_number'] ?? null,
            'warehouse_id' => $row['warehouse_id'],
            'karat' => $row['karat'] ?? null,
            'weight_g' => $row['weight_g'] ?? null,
            'cost' => $row['cost'],
            'additional_cost' => $row['additional_cost'] ?? 0,
            'sell_price' => $row['sell_price'] ?? 0,
            'card_price' => $row['card_price'] ?? null,
            'profit_share_percent' => $row['profit_share_percent'] ?? null,
            'condition' => $row['condition'],
            'description' => $row['description'] ?? null,
        ];
    }

    /** لقطة قبل/بعد تُحفظ بسجل النشاط عند تصحيح سند عرض مُرحّل. */
    private function offerVoucherSnapshot(OfferVoucher $voucher): array
    {
        return [
            'voucher_date' => $voucher->voucher_date->toDateString(),
            'party_type' => $voucher->party_type,
            'customer_id' => $voucher->customer_id,
            'supplier_id' => $voucher->supplier_id,
            'payment_timing' => $voucher->payment_timing,
            'cash_account_id' => $voucher->cash_account_id,
            'subtotal' => (float) $voucher->subtotal,
            'lines' => $voucher->lines->map(fn ($line) => [
                'line_id' => $line->id,
                'jewelry_item_id' => $line->jewelry_item_id,
                'item_code' => $line->jewelryItem?->item_code,
                'category_id' => $line->category_id,
                'warehouse_id' => $line->warehouse_id,
                'name' => $line->name,
                'weight_g' => (float) $line->weight_g,
                'cost' => (float) $line->cost,
                'additional_cost' => (float) $line->additional_cost,
                'sell_price' => (float) $line->sell_price,
                'card_price' => $line->card_price === null ? null : (float) $line->card_price,
                'profit_share_percent' => $line->profit_share_percent === null ? null : (float) $line->profit_share_percent,
            ])->values()->all(),
        ];
    }

    public function postOfferReturn(OfferReturn $return): OfferReturn
    {
        if ($return->status !== 'draft') {
            throw ValidationException::withMessages(['return' => 'هذا المرتجع مُرحّل بالفعل.']);
        }

        $return->loadMissing('lines.jewelryItem', 'lines.offerVoucherLine.offerVoucher.cashAccount');

        if ($return->lines->isEmpty()) {
            throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج سطر واحد على الأقل.']);
        }

        return DB::transaction(function () use ($return) {
            // إعادة فحص الحالة تحت قفل صفّي: ضغطتان متزامنتان على "ترحيل" لا تُنفَّذان معًا
            if (! OfferReturn::whereKey($return->id)->lockForUpdate()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages(['status' => 'هذا المستند مُرحّل بالفعل.']);
            }

            $workspaceId = current_workspace()?->id;

            foreach ($return->lines as $rline) {
                $voucher = $rline->offerVoucherLine->offerVoucher;

                // مستودع سطر السند، لا مستودع القطعة الحالي: حساب الحيازة فُتح وقت الترحيل على مستودع السند.
                $sourceWarehouseId = $rline->offerVoucherLine->warehouse_id;

                if ($rline->line_type === 'weight_pool') {
                    // نفس فلسفة مرتجع الشراء: عكس التكلفة بنسبة القيمة الأصلية المُثبَّتة على سطر السند،
                    // ومنع تراكم مرتجعات يتجاوز الوزن الأصلي. لا فحص payout_status (تسوية أمانة الذهب
                    // بالوزن مؤجّلة — راجع gold_weight_pool_design_approved.md بند "فجوة الأمانة").
                    $originalLine = $rline->offerVoucherLine;
                    $weightReturned = (float) $rline->weight_g_returned;

                    if ($weightReturned <= 0) {
                        throw ValidationException::withMessages(['lines' => 'وزن المرتجع لأحد أسطر ذهب الوزن يجب أن يكون أكبر من صفر.']);
                    }

                    $alreadyReturned = (float) OfferReturnLine::where('offer_voucher_line_id', $originalLine->id)
                        ->where('line_type', 'weight_pool')
                        ->where('id', '!=', $rline->id)
                        ->whereHas('offerReturn', fn ($q) => $q->where('status', 'posted'))
                        ->sum('weight_g_returned');

                    if ($alreadyReturned + $weightReturned > (float) $originalLine->weight_g + 0.0005) {
                        throw ValidationException::withMessages([
                            'lines' => 'وزن المرتجع يتجاوز المتاح للإرجاع من سطر السند الأصلي — المتاح '
                                .number_format(max(0, (float) $originalLine->weight_g - $alreadyReturned), 3).' جم فقط، والمطلوب '
                                .number_format($weightReturned, 3).' جم.',
                        ]);
                    }

                    CategoryWeightBalance::reverseReceive(
                        $originalLine->category_id,
                        $sourceWarehouseId,
                        $workspaceId,
                        $weightReturned,
                        $this->weightReturnValue($originalLine->cost, $originalLine->weight_g, $weightReturned),
                        [
                            'movement_type' => 'offer_return_out',
                            'ref_type' => 'offer_return',
                            'ref_id' => $return->id,
                            'ref_no' => $return->return_no,
                            'party_name' => $voucher->partyName(),
                            'created_by_employee_id' => current_employee()?->id,
                            'moved_at' => $return->return_date,
                        ],
                    );

                    continue;
                }

                $item = $rline->jewelryItem;
                if ($item->status !== 'in_stock') {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" غير متوفرة بالمخزون حاليًا، لا يمكن إرجاعها.']);
                }
                if ($item->payout_status === 'paid' || $item->hasPostedCustomerPayoutPayments()) {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" بدأ تسديد قيمتها لصاحبها، لا يمكن إرجاعها.']);
                }

                $item->update(['status' => 'returned', 'payout_status' => null]);

                $this->logMovement($item, 'offer_return', 'offer_return', $return->id, $return->return_no, $voucher->partyName(), $item->cost, $return->return_date);
            }
            $entry = $this->posting->createDraft(
                'مرتجع سند عرض '.$return->return_no,
                $this->offerReturnJournalLines($return),
                $return->return_date->toDateString(),
                'offer_return',
                $return->id,
            );
            $this->posting->post($entry);

            $return->update(['journal_entry_id' => $entry->id, 'status' => 'posted', 'posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id]);

            return $return->fresh(['lines.jewelryItem']);
        });
    }

    /**
     * أسطر قيد مرتجع سند العرض — مصدر واحد يستخدمه الترحيل وإعادة البناء معًا، حساب خالص بلا
     * أي أثر. يعكس الالتزام على **نفس حساب الطرف ومستودع سطر السند** المستخدمين وقت ترحيل
     * السند، لا مستودع القطعة الحالي.
     *
     * @return array<int, array<string, mixed>>
     */
    public function offerReturnJournalLines(OfferReturn $return): array
    {
        $return->loadMissing(
            'lines.jewelryItem',
            'lines.offerVoucherLine.offerVoucher.cashAccount',
            'lines.offerVoucherLine.offerVoucher.customer',
            'lines.offerVoucherLine.offerVoucher.supplier',
        );

        $holdingByWarehouse = [];
        $settlements = []; // 'party:<warehouse_id>' أو 'cash:<cash_account_id>' => المبلغ
        $partyType = null;
        $partyVoucher = null;

        foreach ($return->lines as $rline) {
            $voucher = $rline->offerVoucherLine->offerVoucher;
            $partyType = $voucher->party_type;
            $partyVoucher = $voucher;

            // مستودع سطر السند، لا مستودع القطعة الحالي: حساب الحيازة فُتح وقت الترحيل على
            // مستودع السند، ونقل القطعة لاحقًا من صفحة القطع لا يُنشئ أي قيد ينقل الرصيد.
            $sourceWarehouseId = $rline->offerVoucherLine->warehouse_id;

            if ($rline->line_type === 'weight_pool') {
                $originalLine = $rline->offerVoucherLine;
                $lineCost = $this->weightReturnValue($originalLine->cost, $originalLine->weight_g, (float) $rline->weight_g_returned);
            } else {
                $lineCost = (float) $rline->jewelryItem->cost;
            }
            $holdingByWarehouse[$sourceWarehouseId] = ($holdingByWarehouse[$sourceWarehouseId] ?? 0) + $lineCost;

            $settlementKey = $voucher->payment_timing === 'immediate'
                ? 'cash:'.$voucher->cash_account_id
                : 'party:'.$sourceWarehouseId;
            $settlements[$settlementKey] = ($settlements[$settlementKey] ?? 0) + $lineCost;
        }

        $lines = [];
        foreach ($holdingByWarehouse as $warehouseId => $amount) {
            $warehouse = Warehouse::findOrFail($warehouseId);
            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, 'offer_holding'), 'credit' => round($amount, 2)];
        }

        foreach ($settlements as $key => $amount) {
            if (str_starts_with($key, 'party:')) {
                $lines[] = [
                    'accounting_account_id' => $this->offerLiabilityAccountId($partyVoucher, Warehouse::findOrFail((int) substr($key, 6))),
                    'debit' => round($amount, 2),
                    'party_type' => $partyType,
                    'party_id' => $partyType === 'customer' ? $partyVoucher->customer_id : $partyVoucher->supplier_id,
                ];
            } else {
                $cashAccount = CashAccount::findOrFail((int) substr($key, 5));
                $lines[] = ['accounting_account_id' => $this->cashLedgerAccountId($cashAccount), 'debit' => round($amount, 2)];
            }
        }

        return $lines;
    }

    /**
     * تصحيح مرتجع سند عرض **مُرحّل**: التاريخ والملاحظات وأسباب الأسطر فقط — نفس قرار مرتجع
     * الشراء (مجموعة القطع المرتجعة غير قابلة للتغيير). راجع decisions.md.
     *
     * @param  array{return_date:string, notes?:string|null, reasons?:array<int, string|null>}  $validated
     */
    public function updatePostedOfferReturn(OfferReturn $return, array $validated, string $reason): OfferReturn
    {
        return $this->updatePostedReturnDocument(
            $return,
            $validated,
            $reason,
            dateField: 'return_date',
            numberField: 'return_no',
            sourceType: 'offer_return',
            entryDescription: 'مرتجع سند عرض ',
            movementType: 'offer_return',
            sourceLabel: 'سند العرض الأصلي',
            activityAction: 'offer_return_correction',
            activityDescription: 'صحّح مرتجع سند العرض المُرحّل ',
            journalLines: fn (OfferReturn $fresh) => $this->offerReturnJournalLines($fresh),
            partyName: fn ($rline) => $rline->offerVoucherLine->offerVoucher->partyName(),
            sourceDates: fn (OfferReturn $fresh) => $fresh->lines
                ->map(fn ($rline) => $rline->offerVoucherLine?->offerVoucher)
                ->filter()
                ->unique('id')
                ->map(fn ($voucher) => ['date' => $voucher->voucher_date->toDateString(), 'label' => 'سند العرض '.$voucher->voucher_no])
                ->values()
                ->all(),
        );
    }

    /**
     * تصحيح **عام** لمرتجع سند عرض مُرحّل: حذف قطع/أوزان أو إضافة غيرها (نفس الطرف فقط) مع التاريخ
     * والملاحظات. يعكس أثر الأسطر المحذوفة (القطعة ترجع «متوفرة»، الوزن يرجع للرصيد بحركة تصحيح تُبقي
     * الأصل ظاهرًا)، يطبّق الأسطر المضافة بنفس شروط الترحيل، ثم يعيد بناء قيد المرتجع في مكانه
     * (نفس رقم القيد، مع سبب التصحيح وقبل/بعد في سجل النشاط).
     *
     * الأسباب المخزنية للرفض: قطعة محذوفة لم تعد بحالة «مرتجعة» (بيعت/حُجزت/انتقلت)، أو أصل
     * السند تغيّر بعد الترحيل (يفشل فحص تطابق القيد)، أو رصيد الوزن لا يتحمل الإضافة.
     *
     * @param  array{return_date:string, notes?:string|null, line_ids?:array<int,int>, reasons?:array<int,string|null>, weight_lines?:array<int,array<string,mixed>>}  $validated
     */
    public function correctPostedOfferReturn(OfferReturn $return, array $validated, string $reason): OfferReturn
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'correction_reason' => 'اكتب سببًا واضحًا لتصحيح المرتجع المُرحّل لا يقل عن 10 أحرف.',
            ]);
        }

        return DB::transaction(function () use ($return, $validated, $reason) {
            $return = OfferReturn::whereKey($return->getKey())->lockForUpdate()->firstOrFail();
            $return->load(['lines.jewelryItem', 'lines.offerVoucherLine.offerVoucher', 'journalEntry.lines']);

            if ($return->status !== 'posted') {
                throw ValidationException::withMessages(['return' => 'هذا المسار مخصص لتصحيح المرتجعات المُرحّلة فقط.']);
            }
            if (! $return->journalEntry) {
                throw ValidationException::withMessages(['return' => 'المرتجع المُرحّل بلا قيد محاسبي مرتبط — تعذّر التصحيح.']);
            }

            // فحص تطابق القيد قبل أي تغيير: لو الأصل تغيّر بعد الترحيل نرفض بدل قيدين متعارضين.
            $this->assertPostedEntryMatchesRecomputed($return->journalEntry, $this->offerReturnJournalLines($return), 'سند العرض الأصلي');

            $workspaceId = current_workspace()?->id;
            $date = (string) $validated['return_date'];
            $reasons = $validated['reasons'] ?? [];

            $firstOld = $return->lines->first()->offerVoucherLine->offerVoucher;
            $partyType = $firstOld->party_type;
            $partyId = $partyType === 'customer' ? $firstOld->customer_id : $firstOld->supplier_id;

            $oldSerial = $return->lines->where('line_type', '!=', 'weight_pool')->keyBy('offer_voucher_line_id');
            $oldWeight = $return->lines->where('line_type', 'weight_pool')->keyBy('offer_voucher_line_id');

            $newSerialIds = collect($validated['line_ids'] ?? [])->map(fn ($v) => (int) $v)->unique()->values();
            $newWeight = collect($validated['weight_lines'] ?? [])->keyBy(fn ($row) => (int) $row['offer_voucher_line_id']);

            if ($newSerialIds->isEmpty() && $newWeight->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'المرتجع يحتاج سطرًا واحدًا على الأقل بعد التصحيح.']);
            }

            $before = $this->offerReturnCorrectionSnapshot($return);
            $meta = fn (string $type, $line, $voucher) => [
                'movement_type' => $type,
                'ref_type' => 'offer_return',
                'ref_id' => $return->id,
                'ref_no' => $return->return_no,
                'party_name' => $voucher->partyName(),
                'created_by_employee_id' => current_employee()?->id,
                'moved_at' => $date,
            ];

            // ١) عكس أثر الأسطر المحذوفة أو المتغيّر وزنها
            foreach ($oldSerial as $sourceId => $rline) {
                if ($newSerialIds->contains($sourceId)) {
                    continue;
                }
                $item = JewelryItem::whereKey($rline->jewelry_item_id)->lockForUpdate()->first();
                if (! $item || $item->status !== 'returned') {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.($item->item_code ?? '').'" لم تعد بحالة «مرتجعة» (تغيّرت حالتها بعد الإرجاع)، فلا يمكن حذفها من هذا المرتجع.']);
                }
                $voucher = $rline->offerVoucherLine->offerVoucher;
                $item->update([
                    'status' => 'in_stock',
                    'payout_status' => $voucher->payment_timing === 'immediate' ? null : 'unpaid',
                ]);
                $this->logMovement($item, 'offer_return_correction', 'offer_return', $return->id, $return->return_no, $voucher->partyName(), (float) $item->cost, $date, 'حذف القطعة من المرتجع بتصحيح: '.$reason);
                $rline->delete();
            }

            foreach ($oldWeight as $sourceId => $rline) {
                $newRow = $newWeight->get($sourceId);
                if ($newRow && abs((float) $newRow['weight_g_returned'] - (float) $rline->weight_g_returned) < 0.0005) {
                    continue; // نفس الوزن: يبقى كما هو (والسبب يُحدَّث لاحقًا)
                }
                $orig = $rline->offerVoucherLine;
                CategoryWeightBalance::receive(
                    $orig->category_id,
                    $orig->warehouse_id,
                    $workspaceId,
                    (float) $rline->weight_g_returned,
                    $this->weightReturnValue($orig->cost, $orig->weight_g, (float) $rline->weight_g_returned),
                    $meta('offer_return_correction_in', $rline, $orig->offerVoucher),
                );
                $rline->delete();
            }

            // ٢) تطبيق الأسطر المضافة بنفس شروط الترحيل
            $addSerialIds = $newSerialIds->reject(fn ($id) => $oldSerial->has($id))->values();
            $addSources = OfferVoucherLine::with(['jewelryItem', 'offerVoucher'])->whereIn('id', $addSerialIds)->get();
            if ($addSources->count() !== $addSerialIds->count()) {
                throw ValidationException::withMessages(['lines' => 'إحدى القطع المضافة غير موجودة.']);
            }
            foreach ($addSources as $src) {
                $voucher = $src->offerVoucher;
                $voucherPartyId = $partyType === 'customer' ? $voucher?->customer_id : $voucher?->supplier_id;
                if (! $voucher || $voucher->status !== 'posted' || $voucher->party_type !== $partyType || (int) $voucherPartyId !== (int) $partyId) {
                    throw ValidationException::withMessages(['lines' => 'إحدى القطع المضافة لا تنتمي لنفس طرف المرتجع أو سندها غير مُرحّل.']);
                }
                $item = JewelryItem::whereKey($src->jewelry_item_id)->lockForUpdate()->first();
                if (! $item || $item->status !== 'in_stock') {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.($item->item_code ?? '').'" غير متوفرة بالمخزون حاليًا، لا يمكن إضافتها للمرتجع.']);
                }
                if ($item->payout_status === 'paid' || $item->hasPostedCustomerPayoutPayments()) {
                    throw ValidationException::withMessages(['lines' => 'القطعة "'.$item->item_code.'" بدأ تسديد قيمتها لصاحبها، لا يمكن إرجاعها.']);
                }
                $item->update(['status' => 'returned', 'payout_status' => null]);
                $this->logMovement($item, 'offer_return', 'offer_return', $return->id, $return->return_no, $voucher->partyName(), (float) $item->cost, $date, 'إضافة القطعة للمرتجع بتصحيح: '.$reason);
                $return->lines()->create([
                    'offer_voucher_line_id' => $src->id,
                    'jewelry_item_id' => $item->id,
                    'line_type' => 'serialized',
                    'reason' => filled($reasons[$src->id] ?? null) ? trim((string) $reasons[$src->id]) : null,
                ]);
            }

            foreach ($newWeight as $sourceId => $row) {
                $existing = $oldWeight->get($sourceId);
                $weight = (float) $row['weight_g_returned'];
                if ($existing && abs($weight - (float) $existing->weight_g_returned) < 0.0005) {
                    continue;
                }
                $orig = OfferVoucherLine::with('offerVoucher')->whereKey($sourceId)->where('line_type', 'weight_pool')->first();
                $voucher = $orig?->offerVoucher;
                $voucherPartyId = $partyType === 'customer' ? $voucher?->customer_id : $voucher?->supplier_id;
                if (! $orig || ! $voucher || $voucher->status !== 'posted' || $voucher->party_type !== $partyType || (int) $voucherPartyId !== (int) $partyId) {
                    throw ValidationException::withMessages(['lines' => 'أحد أسطر ذهب الوزن لا ينتمي لنفس طرف المرتجع أو سنده غير مُرحّل.']);
                }
                if ($weight <= 0) {
                    throw ValidationException::withMessages(['lines' => 'وزن المرتجع لأحد أسطر ذهب الوزن يجب أن يكون أكبر من صفر.']);
                }
                $alreadyReturned = (float) OfferReturnLine::where('offer_voucher_line_id', $orig->id)
                    ->where('line_type', 'weight_pool')
                    ->where('offer_return_id', '!=', $return->id)
                    ->whereHas('offerReturn', fn ($q) => $q->where('status', 'posted'))
                    ->sum('weight_g_returned');
                if ($alreadyReturned + $weight > (float) $orig->weight_g + 0.0005) {
                    throw ValidationException::withMessages(['lines' => 'وزن المرتجع يتجاوز المتاح للإرجاع من سطر السند الأصلي — المتاح '.number_format(max(0, (float) $orig->weight_g - $alreadyReturned), 3).' جم فقط.']);
                }
                CategoryWeightBalance::reverseReceive(
                    $orig->category_id,
                    $orig->warehouse_id,
                    $workspaceId,
                    $weight,
                    $this->weightReturnValue($orig->cost, $orig->weight_g, $weight),
                    $meta('offer_return_out', null, $voucher),
                );
                $return->lines()->create([
                    'offer_voucher_line_id' => $orig->id,
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $weight,
                    'reason' => filled($row['reason'] ?? null) ? trim((string) $row['reason']) : null,
                ]);
            }

            // ٣) الأسطر المُبقاة: تحديث السبب فقط
            foreach ($oldSerial as $sourceId => $rline) {
                if ($newSerialIds->contains($sourceId) && array_key_exists($sourceId, $reasons)) {
                    $rline->update(['reason' => filled($reasons[$sourceId]) ? trim((string) $reasons[$sourceId]) : null]);
                }
            }
            foreach ($oldWeight as $sourceId => $rline) {
                $row = $newWeight->get($sourceId);
                if ($row && abs((float) $row['weight_g_returned'] - (float) $rline->weight_g_returned) < 0.0005 && array_key_exists('reason', $row)) {
                    $rline->update(['reason' => filled($row['reason']) ? trim((string) $row['reason']) : null]);
                }
            }

            $return->unsetRelation('lines');
            $return->load(['lines.jewelryItem', 'lines.offerVoucherLine.offerVoucher']);

            $sourceDates = $return->lines->map(fn ($l) => $l->offerVoucherLine?->offerVoucher)->filter()->unique('id')
                ->map(fn ($v) => ['date' => $v->voucher_date->toDateString(), 'label' => 'سند العرض '.$v->voucher_no])->values()->all();
            $this->assertReturnDateNotBeforeSources($date, $sourceDates);

            $return->update([
                'return_date' => $date,
                'notes' => $validated['notes'] ?? null,
                'offer_voucher_id' => $return->lines->first()->offerVoucherLine->offer_voucher_id,
            ]);

            // حركات القطع المُبقاة: تحديث التاريخ في مكانه
            foreach ($return->lines as $rline) {
                if ($rline->jewelryItem) {
                    $this->refreshDocumentEntryMovement($rline->jewelryItem, 'offer_return', 'offer_return', $return->id, $return->return_no, $rline->offerVoucherLine->offerVoucher->partyName(), (float) $rline->jewelryItem->cost, $return->return_date);
                }
            }

            $this->posting->rebuildDocumentEntry(
                $return->journalEntry,
                [
                    'entry_date' => $return->return_date->toDateString(),
                    'description' => 'مرتجع سند عرض '.$return->return_no,
                    'correction_reason' => $reason,
                ],
                $this->offerReturnJournalLines($return->fresh(['lines.jewelryItem', 'lines.offerVoucherLine.offerVoucher'])),
                'offer_return',
                $return->id,
            );

            $return->load('lines.jewelryItem');
            ActivityLogger::log(
                'offer_return_correction',
                $return,
                'صحّح مرتجع سند العرض المُرحّل '.$return->return_no,
                ['reason' => $reason, 'before' => $before, 'after' => $this->offerReturnCorrectionSnapshot($return)],
            );

            return $return->fresh(['lines.jewelryItem', 'journalEntry.lines']);
        });
    }

    private function offerReturnCorrectionSnapshot(OfferReturn $return): array
    {
        return [
            'return_date' => $return->return_date->toDateString(),
            'notes' => $return->notes,
            'lines' => $return->lines->map(fn ($l) => [
                'source_line_id' => $l->offer_voucher_line_id,
                'type' => $l->line_type,
                'item_code' => $l->jewelryItem?->item_code,
                'weight_g_returned' => $l->weight_g_returned === null ? null : (float) $l->weight_g_returned,
                'reason' => $l->reason,
            ])->values()->all(),
        ];
    }

    /**
     * النواة المشتركة لتصحيح مستند مرتجع مُرحّل (مرتجع شراء / مرتجع سند عرض). المرتجع مشتق
     * بالكامل من مستنداته الأصلية، فالقابل للتصحيح هو ما لا يمسّ ذلك الاشتقاق:
     * **التاريخ، الملاحظات، وأسباب الأسطر**.
     *
     * الحماية الجوهرية: قبل إعادة البناء نعيد حساب أسطر القيد من المستندات الأصلية **الحالية**
     * ونقارنها بأسطر القيد المُرحّل. أي فرق يعني أن الأصل تغيّر بعد ترحيل المرتجع، فنرفض بدل
     * أن ننتج قيدين متعارضين (المرتجع على حساب/مبلغ والأصل على غيره).
     *
     * @param  callable(mixed): array<int, array<string, mixed>>  $journalLines
     * @param  callable(mixed): string  $partyName
     */
    private function updatePostedReturnDocument(
        Model $return,
        array $validated,
        string $reason,
        string $dateField,
        string $numberField,
        string $sourceType,
        string $entryDescription,
        string $movementType,
        string $sourceLabel,
        string $activityAction,
        string $activityDescription,
        callable $journalLines,
        callable $partyName,
        callable $sourceDates,
    ): Model {
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'correction_reason' => 'اكتب سببًا واضحًا لتصحيح المرتجع المُرحّل لا يقل عن 10 أحرف.',
            ]);
        }

        return DB::transaction(function () use (
            $return, $validated, $reason, $dateField, $numberField, $sourceType,
            $entryDescription, $movementType, $sourceLabel, $activityAction, $activityDescription,
            $journalLines, $partyName, $sourceDates
        ) {
            $return = $return->newQuery()->whereKey($return->getKey())->lockForUpdate()->firstOrFail();
            $return->load(['lines.jewelryItem', 'journalEntry']);

            if ($return->status !== 'posted') {
                throw ValidationException::withMessages([
                    'return' => 'هذا المسار مخصص لتصحيح المرتجعات المُرحّلة فقط.',
                ]);
            }

            if (! $return->journalEntry) {
                throw ValidationException::withMessages([
                    'return' => 'المرتجع المُرحّل بلا قيد محاسبي مرتبط — تعذّر التصحيح.',
                ]);
            }

            // مرتجع الذهب بالوزن أثره على رصيد تجميعي لا على قطع، وإعادة بنائه من الأصل غير مدعومة
            if ($return->lines->contains(fn ($line) => $line->line_type === 'weight_pool')) {
                throw ValidationException::withMessages([
                    'return' => 'لا يمكن تصحيح مرتجع مُرحّل فيه ذهب بالوزن.',
                ]);
            }

            $before = $this->returnDocumentSnapshot($return, $dateField);

            // أسباب الأسطر تُطابَق بمعرّف سطر المرتجع، ولا يُقبل معرّف من مرتجع آخر.
            $reasons = $validated['reasons'] ?? [];
            $existingLines = $return->lines->keyBy('id');
            foreach (array_keys($reasons) as $lineId) {
                if (! $existingLines->has((int) $lineId)) {
                    throw ValidationException::withMessages([
                        'reasons' => 'أحد أسطر المرتجع لا ينتمي لهذا المستند.',
                    ]);
                }
            }

            $this->assertPostedEntryMatchesRecomputed($return->journalEntry, $journalLines($return), $sourceLabel);
            $this->assertReturnDateNotBeforeSources((string) $validated[$dateField], $sourceDates($return));

            $return->update([
                $dateField => $validated[$dateField],
                'notes' => $validated['notes'] ?? null,
            ]);
            $movedAt = $return->{$dateField};

            foreach ($return->lines as $rline) {
                if (array_key_exists($rline->id, $reasons)) {
                    $rline->update(['reason' => filled($reasons[$rline->id]) ? trim((string) $reasons[$rline->id]) : null]);
                }

                if ($rline->jewelryItem) {
                    // الحركة الأصلية تُحدَّث في مكانها — لا حركة خروج ثانية للقطعة نفسها،
                    // وحالة القطعة لا تُلمس لأن مجموعة القطع المرتجعة لم تتغير.
                    $this->refreshDocumentEntryMovement(
                        $rline->jewelryItem,
                        $movementType,
                        $sourceType,
                        $return->getKey(),
                        $return->{$numberField},
                        $partyName($rline),
                        (float) $rline->jewelryItem->cost,
                        $movedAt,
                    );
                }
            }

            $this->posting->rebuildDocumentEntry(
                $return->journalEntry,
                [
                    'entry_date' => $movedAt->toDateString(),
                    'description' => $entryDescription.$return->{$numberField},
                    'correction_reason' => $reason,
                ],
                $journalLines($return),
                $sourceType,
                $return->getKey(),
            );

            $return->load('lines.jewelryItem');
            $after = $this->returnDocumentSnapshot($return, $dateField);

            ActivityLogger::log(
                $activityAction,
                $return,
                $activityDescription.$return->{$numberField},
                ['reason' => $reason, 'before' => $before, 'after' => $after],
            );

            return $return->fresh(['lines.jewelryItem', 'journalEntry.lines']);
        });
    }

    /**
     * يرفض التصحيح لو أسطر القيد المُعاد حسابها من المستندات الأصلية الحالية لا تطابق أسطر
     * القيد المُرحّل — أي أن الأصل تغيّر بعد ترحيل المرتجع. المقارنة بالحساب والمدين والدائن
     * ووسم الطرف، مرتبة، فلا يهم ترتيب الأسطر.
     *
     * @param  array<int, array<string, mixed>>  $recomputed
     */
    private function assertPostedEntryMatchesRecomputed(
        AccountingJournalEntry $entry,
        array $recomputed,
        string $sourceLabel,
    ): void {
        $normalize = fn (array $rows) => collect($rows)
            ->map(fn ($row) => implode('|', [
                (int) ($row['accounting_account_id'] ?? 0),
                number_format((float) ($row['debit'] ?? 0), 2, '.', ''),
                number_format((float) ($row['credit'] ?? 0), 2, '.', ''),
                (string) ($row['party_type'] ?? ''),
                (int) ($row['party_id'] ?? 0),
            ]))
            ->sort()
            ->values()
            ->all();

        $posted = $normalize($entry->lines->map(fn ($line) => [
            'accounting_account_id' => $line->accounting_account_id,
            'debit' => $line->debit,
            'credit' => $line->credit,
            'party_type' => $line->party_type,
            'party_id' => $line->party_id,
        ])->all());

        if ($normalize($recomputed) !== $posted) {
            throw ValidationException::withMessages([
                'return' => 'تغيّرت بيانات '.$sourceLabel.' بعد ترحيل هذا المرتجع (الطرف أو طريقة السداد أو الصندوق أو'
                    .' وضع الضريبة أو تكلفة قطعة)، فإعادة بناء قيد المرتجع الآن تنتج قيدًا يخالف قيد الأصل.'
                    .' عالج الأصل أو أنشئ قيد تصحيح محاسبي بدل تعديل المرتجع.',
            ]);
        }
    }

    /** لقطة قبل/بعد تُحفظ بسجل النشاط عند تصحيح مرتجع مُرحّل. */
    private function returnDocumentSnapshot(Model $return, string $dateField): array
    {
        return [
            $dateField => $return->{$dateField}->toDateString(),
            'notes' => $return->notes,
            'lines' => $return->lines->map(fn ($line) => [
                'line_id' => $line->id,
                'jewelry_item_id' => $line->jewelry_item_id,
                'item_code' => $line->jewelryItem?->item_code,
                'reason' => $line->reason,
            ])->values()->all(),
        ];
    }

    public function postCustomerPayout(CustomerPayout $payout): CustomerPayout
    {
        if ($payout->status !== 'draft') {
            throw ValidationException::withMessages(['payout' => 'هذا السند مُرحّل بالفعل.']);
        }

        $payment = $this->addCustomerPayoutPayment(
            $payout,
            (float) $payout->total_amount,
            $payout->payout_date->toDateString(),
            $payout->cash_account_id,
        );

        return $payment->customerPayout->fresh(['lines.jewelryItem', 'payments']);
    }

    public function addCustomerPayoutPayment(
        CustomerPayout $payout,
        float $amount,
        string $paymentDate,
        int $cashAccountId,
        ?string $notes = null,
    ): CustomerPayoutPayment {
        return DB::transaction(function () use ($payout, $amount, $paymentDate, $cashAccountId, $notes) {
            $payout = CustomerPayout::query()->lockForUpdate()->findOrFail($payout->id);
            $payout->loadMissing('lines.jewelryItem.offerVoucherLine.offerVoucher', 'customer', 'supplier');

            if ($payout->status === 'canceled') {
                throw ValidationException::withMessages(['payout' => 'لا يمكن إضافة دفعة إلى سند ملغى.']);
            }
            if ($payout->lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'السند يحتاج سطر واحد على الأقل.']);
            }

            $paidAmount = round((float) $payout->postedPayments()->sum('amount'), 2);
            $remainingAmount = round(max((float) $payout->total_amount - $paidAmount, 0), 2);
            $amount = round($amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'مبلغ الدفعة يجب أن يكون أكبر من صفر.']);
            }
            if ($amount > $remainingAmount + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => 'مبلغ الدفعة يتجاوز المتبقي على السند ('.number_format($remainingAmount, 2).' ر.س).',
                ]);
            }

            $sequence = $payout->payments()->count() + 1;
            $payment = $payout->payments()->create([
                'payment_no' => $payout->payout_no.'-P'.sprintf('%02d', $sequence),
                'payment_date' => $paymentDate,
                'cash_account_id' => $cashAccountId,
                'amount' => $amount,
                'status' => 'draft',
                'notes' => $notes,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            return $this->postCustomerPayoutPayment($payment);
        });
    }

    private function postCustomerPayoutPayment(CustomerPayoutPayment $payment): CustomerPayoutPayment
    {
        $payment->loadMissing('cashAccount', 'customerPayout.lines.jewelryItem', 'customerPayout.customer', 'customerPayout.supplier');
        $payout = $payment->customerPayout;
        $cashLedgerId = $this->cashLedgerAccountId($payment->cashAccount);
        $partyId = $payout->party_type === 'customer' ? $payout->customer_id : $payout->supplier_id;
        $unallocated = round((float) $payment->amount, 2);
        $journalLines = [];

        foreach ($payout->lines->sortBy('id') as $payoutLine) {
            if ($unallocated <= 0.001) {
                break;
            }

            $item = $payoutLine->jewelryItem;
            if (! $item || $item->status !== 'sold') {
                throw ValidationException::withMessages([
                    'lines' => 'القطعة "'.($item?->item_code ?? '').'" لم تعد مباعة حاليًا، لذلك لا يمكن صرف مستحقها.',
                ]);
            }

            $paidCost = (float) $payoutLine->allocations()
                ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))
                ->sum('cost_amount');
            $paidProfitShare = (float) $payoutLine->allocations()
                ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))
                ->sum('profit_share_amount');
            $paidLineTotal = (float) $payoutLine->allocations()
                ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))
                ->sum('amount');

            $lineRemaining = round(max((float) $payoutLine->amount - $paidLineTotal, 0), 2);
            if ($lineRemaining <= 0.001) {
                continue;
            }

            $costDue = $payoutLine->cost_amount === null
                ? max((float) $payoutLine->amount - (float) $payoutLine->profit_share_amount, 0)
                : (float) $payoutLine->cost_amount;
            $profitShareDue = (float) $payoutLine->profit_share_amount;
            $allocation = CustomerPayoutAllocation::calculate(
                $unallocated,
                $lineRemaining,
                $costDue - $paidCost,
                $profitShareDue - $paidProfitShare,
            );
            $costAllocation = $allocation['cost'];
            $profitAllocation = $allocation['profit_share'];
            $allocationAmount = $allocation['total'];

            if ($allocationAmount <= 0) {
                continue;
            }

            $payment->allocations()->create([
                'customer_payout_line_id' => $payoutLine->id,
                'amount' => $allocationAmount,
                'cost_amount' => $costAllocation,
                'profit_share_amount' => $profitAllocation,
            ]);

            $offerVoucher = $item->offerVoucherLine?->offerVoucher;
            // قطعة قديمة مستوردة بدون سند عرض: المستحق مقيّد على حساب الطرف نفسه (2203 للعميل، 2201 للمورد).
            $liabilityAccountId = $offerVoucher
                ? $this->offerLiabilityAccountId($offerVoucher, $this->offerLineWarehouse($item))
                : ($payout->party_type === 'customer'
                    ? $this->accountProvisioning->customerPayableAccountId($payout->customer)
                    : $this->accountProvisioning->supplierAccountId($payout->supplier));
            if ($costAllocation > 0) {
                $journalLines[] = [
                    'accounting_account_id' => $liabilityAccountId,
                    'debit' => $costAllocation,
                    'party_type' => $payout->party_type,
                    'party_id' => $partyId,
                    'description' => 'دفعة تكلفة القطعة '.$item->item_code.' — '.$payment->payment_no,
                ];
            }
            if ($profitAllocation > 0) {
                $journalLines[] = [
                    'accounting_account_id' => $liabilityAccountId,
                    'debit' => $profitAllocation,
                    'party_type' => $payout->party_type,
                    'party_id' => $partyId,
                    'description' => 'دفعة نصيب ربح القطعة '.$item->item_code.' ('.number_format((float) $payoutLine->profit_share_percent, 2).'%)',
                ];
            }

            $unallocated = round($unallocated - $allocationAmount, 2);
            $this->logMovement($item, 'payout', 'customer_payout', $payout->id, $payment->payment_no, $payout->partyName(), $allocationAmount, $payment->payment_date);
        }

        if ($unallocated > 0.001) {
            throw ValidationException::withMessages(['amount' => 'تعذّر توزيع كامل مبلغ الدفعة على مستحقات السند.']);
        }

        $journalLines[] = [
            'accounting_account_id' => $cashLedgerId,
            'credit' => (float) $payment->amount,
        ];

        $entry = $this->posting->createDraft(
            'دفعة سند صرف العميل '.$payment->payment_no,
            $journalLines,
            $payment->payment_date->toDateString(),
            'customer_payout_payment',
            $payment->id,
        );
        $this->posting->post($entry);

        $payment->update([
            'journal_entry_id' => $entry->id,
            'status' => 'posted',
            'posted_at' => now(),
        ]);

        if ($payout->status === 'draft') {
            $payout->update([
                'journal_entry_id' => $entry->id,
                'status' => 'posted',
                'posted_at' => now(),
            ]);
        }

        foreach ($payout->lines as $payoutLine) {
            $linePaid = (float) $payoutLine->allocations()
                ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))
                ->sum('amount');
            $payoutLine->jewelryItem?->update([
                'payout_status' => OfferItemSettlement::status(
                    $linePaid,
                    max((float) $payoutLine->amount - $linePaid, 0),
                ),
            ]);
        }

        return $payment->fresh([
            'customerPayout', 'cashAccount', 'createdBy', 'journalEntry.lines.account',
            'allocations.payoutLine.jewelryItem.category',
        ]);
    }

    /**
     * يتحقق أن كل id سطر مُرسل يتبع هذا المستند بعينه ولا يتكرر، ويرجّع قائمة المعرّفات الباقية.
     * مشتركة بين كل المستندات القابلة للتصحيح بعد الترحيل — بدون التحقق هذا يصير التعديل
     * عابرًا للمستندات (سطر من فاتورة/سند آخر يُحدَّث من هنا).
     *
     * @param  array<int|string, array<string, mixed>>  $submitted
     * @return array<int, int>
     */
    private function assertSubmittedLinesBelongToDocument(array $submitted, Collection $existingLines, string $documentLabel): array
    {
        $ids = [];

        foreach ($submitted as $row) {
            if (empty($row['id'])) {
                continue;
            }

            $lineId = (int) $row['id'];

            if (! $existingLines->has($lineId)) {
                throw ValidationException::withMessages([
                    'lines' => 'أحد أسطر '.$documentLabel.' لا ينتمي لهذا المستند.',
                ]);
            }

            if (in_array($lineId, $ids, true)) {
                throw ValidationException::withMessages([
                    'lines' => 'تكرّر نفس سطر '.$documentLabel.' أكثر من مرة في الطلب.',
                ]);
            }

            $ids[] = $lineId;
        }

        return $ids;
    }

    /** @return array<string, mixed> */
    private function purchaseInvoiceHeaderAttributes(array $validated): array
    {
        return [
            'party_type' => $validated['party_type'] === 'cash_customer' ? 'customer' : $validated['party_type'],
            'customer_id' => $validated['party_type'] === 'customer' ? $validated['party_id'] : null,
            'supplier_id' => $validated['party_type'] === 'supplier' ? $validated['party_id'] : null,
            'walk_in_name' => $validated['party_type'] === 'cash_customer' ? $validated['walk_in_name'] : null,
            'walk_in_phone' => $validated['party_type'] === 'cash_customer' ? ($validated['walk_in_phone'] ?? null) : null,
            'walk_in_identity_number' => $validated['party_type'] === 'cash_customer' ? ($validated['walk_in_identity_number'] ?? null) : null,
            'walk_in_nationality_country_id' => $validated['party_type'] === 'cash_customer' ? ($validated['walk_in_nationality_country_id'] ?? null) : null,
            'walk_in_birth_date' => $validated['party_type'] === 'cash_customer' ? ($validated['walk_in_birth_date'] ?? null) : null,
            'invoice_date' => $validated['invoice_date'],
            'payment_timing' => $validated['payment_timing'],
            'cash_account_id' => $validated['cash_account_id'] ?? null,
            'tax_mode' => $validated['tax_mode'],
            'subtotal' => $validated['subtotal'],
            'tax_amount' => $validated['tax_amount'],
            'total' => $validated['total'],
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function applyPurchaseInvoiceHeader(PurchaseInvoice $invoice, array $headerAttributes): void
    {
        $invoice->update($headerAttributes);
    }

    /**
     * المستندات التي تجمّد جزءًا من رأس الفاتورة المُرحّلة. تُستخدم من الخدمة للإنفاذ ومن
     * الكنترولر لقفل الحقول بالواجهة — مصدر واحد حتى لا تنحرف الواجهة عن الخادم.
     *
     * - **مرتجع شراء مُرحّل:** postPurchaseReturn() يشتق من الفاتورة طرفها وطريقة سدادها
     *   وصندوقها ووضع ضريبتها ويجمّدها بقيد المرتجع. تغييرها بالفاتورة بعدها يجعل قيد الفاتورة
     *   على طرف/صندوق وقيد مرتجعها على طرف/صندوق آخر — رصيدان معلّقان بلا مقابل.
     *   المرتجع قد يشير للفاتورة بحقل purchase_invoice_id أو بأسطره فقط (المرتجع الواحد يجمع
     *   قطعًا من عدة فواتير)، فالفحص يغطي الاثنين.
     * - **سند شراء مقفل مرتبط:** مستند توثيق بهوية الطرف الذي بيع منه (بلا قيد)، فلا يُسمح
     *   بتغيير هوية طرف الفاتورة بعد ربطها به.
     *
     * @return array{return: ?PurchaseReturn, voucher: ?PurchaseVoucher}
     */
    public function postedPurchaseInvoiceHeaderLocks(PurchaseInvoice $invoice): array
    {
        return [
            'return' => PurchaseReturn::where('status', 'posted')
                ->where(fn ($query) => $query
                    ->where('purchase_invoice_id', $invoice->id)
                    ->orWhereHas('lines.purchaseInvoiceLine', fn ($line) => $line->where('purchase_invoice_id', $invoice->id)))
                ->orderBy('id')
                ->first(),
            'voucher' => PurchaseVoucher::where('purchase_invoice_id', $invoice->id)->orderBy('id')->first(),
        ];
    }

    private function assertPostedHeaderIsEditable(PurchaseInvoice $invoice, array $headerAttributes): void
    {
        $locks = $this->postedPurchaseInvoiceHeaderLocks($invoice);

        if ($locks['return']
            && $this->changedHeaderFields($invoice, $headerAttributes, self::RETURN_FROZEN_HEADER_FIELDS) !== []) {
            throw ValidationException::withMessages([
                'invoice' => 'مرتجع الشراء المُرحّل '.$locks['return']->return_no.' بُني قيده على طرف هذه الفاتورة'
                    .' وطريقة سدادها وصندوقها ووضع ضريبتها، فلا يمكن تغيير أي منها الآن.'
                    .' عدّل التاريخ أو بيانات الأسطر فقط، وللتغييرات الأخرى أنشئ قيد تصحيح محاسبي.',
            ]);
        }

        if ($locks['voucher']
            && $this->changedHeaderFields($invoice, $headerAttributes, self::VOUCHER_FROZEN_HEADER_FIELDS) !== []) {
            throw ValidationException::withMessages([
                'invoice' => 'هذه الفاتورة مرتبطة بسند الشراء '.$locks['voucher']->voucher_no
                    .' الذي يوثّق هوية الطرف الذي شُتريت منه القطع، فلا يمكن تغيير الطرف بعد الربط.',
            ]);
        }
    }

    /**
     * @param  array<int, string>  $fields
     * @return array<int, string>
     */
    private function changedHeaderFields(Model $document, array $headerAttributes, array $fields): array
    {
        $changed = [];

        foreach ($fields as $field) {
            if ((string) ($headerAttributes[$field] ?? '') !== (string) ($document->getOriginal($field) ?? '')) {
                $changed[] = $field;
            }
        }

        return $changed;
    }

    /**
     * وصف «قبل ← بعد» لحركة purchase_edit — بدونه يظهر صفّان بنفس القيمة بسجل حركة القطعة
     * بلا ما يفهم المستخدم ما الذي تغيّر.
     *
     * @param  array<string, mixed>  $changed
     */
    private function editMovementNote(array $changed, float $previousCost, int $previousWarehouseId, Model $line): ?string
    {
        $parts = [];

        if (array_key_exists('cost', $changed)) {
            $parts[] = 'التكلفة: '.number_format($previousCost, 2).' ← '.number_format((float) $line->cost, 2).' ر.س';
        }

        if (array_key_exists('warehouse_id', $changed)) {
            $parts[] = 'المستودع: '.$this->warehouseName($previousWarehouseId).' ← '.$this->warehouseName((int) $line->warehouse_id);
        }

        return $parts === [] ? null : implode(' | ', $parts);
    }

    /** @var array<int, string> */
    private array $warehouseNameCache = [];

    private function warehouseName(int $warehouseId): string
    {
        return $this->warehouseNameCache[$warehouseId]
            ??= (Warehouse::find($warehouseId)?->name ?? '#'.$warehouseId);
    }

    /**
     * نفس شكل الحقول المستخدم عند إنشاء السطر بـPurchaseInvoiceController::syncLines().
     *
     * @return array<string, mixed>
     */
    private function purchaseLineAttributes(array $row): array
    {
        return [
            'category_id' => $row['category_id'],
            'name' => $row['name'] ?? null,
            'extra_number' => $row['extra_number'] ?? null,
            'model_number' => $row['model_number'] ?? null,
            'warehouse_id' => $row['warehouse_id'],
            'karat' => $row['karat'] ?? null,
            'purity' => $row['purity'] ?? null,
            'color' => $row['color'] ?? null,
            'weight_g' => $row['weight_g'] ?? null,
            'cost' => $row['cost'],
            'additional_cost' => $row['additional_cost'] ?? 0,
            'sell_price' => $row['sell_price'] ?? 0,
            'card_price' => $row['card_price'] ?? null,
            'condition' => $row['condition'],
            'description' => $row['description'] ?? null,
        ];
    }

    /**
     * الحقول التي تغيّرت فعليًا بين السطر المحفوظ والقيم المُرسلة. المقارنة رقمية للحقول
     * الرقمية حتى لا يظهر "100" مقابل "100.00" كتغيير وهمي يدهس بيانات القطعة بلا داعٍ.
     *
     * @return array<string, mixed>
     */
    private function changedLineFields(Model $line, array $attributes): array
    {
        $decimals = ['weight_g' => 3, 'cost' => 2, 'additional_cost' => 2, 'sell_price' => 2, 'card_price' => 2];
        $changed = [];

        foreach ($attributes as $field => $value) {
            $current = $line->{$field};

            if (isset($decimals[$field])) {
                $bothNull = ($value === null || $value === '') && $current === null;
                $same = $bothNull || round((float) $value, $decimals[$field]) === round((float) $current, $decimals[$field]);
            } else {
                $same = (string) ($value ?? '') === (string) ($current ?? '');
            }

            if (! $same) {
                $changed[$field] = $value;
            }
        }

        return $changed;
    }

    /** بصمة متغيرات وصور السطر — تحدد هل نعيد نسخها للقطعة أم نترك ما عليها كما هو. */
    private function lineMediaSignature(Model $line): string
    {
        $variants = $line->variantValues
            ->map(fn ($value) => $value->variant_definition_id.':'.$value->value)
            ->sort()->values()->all();
        $images = $line->images->pluck('path')->sort()->values()->all();

        return json_encode([$variants, $images], JSON_UNESCAPED_UNICODE);
    }

    private function syncDocumentLineVariants(Model $line, array $variants): void
    {
        $line->variantValues()->delete();

        foreach ($variants as $row) {
            if (empty($row['variant_definition_id']) || ! isset($row['value']) || $row['value'] === '' || (float) $row['value'] <= 0) {
                continue;
            }

            $line->variantValues()->create([
                'variant_definition_id' => $row['variant_definition_id'],
                'value' => $row['value'],
            ]);
        }

        $line->unsetRelation('variantValues');
    }

    /**
     * حذف سطر من مستند مُرحّل: القطعة وتوابعها تُحذف معه. لا يُسمح بالحذف إلا لقطعة بلا
     * أي أثر لاحق — وإلا صارت سجلات مبيعات/مرتجعات تشير لقطعة اختفت. $returnDocumentLabel
     * هو المخرج الصحيح الذي نوجّه إليه (مرتجع شراء لفاتورة الشراء، مرتجع سند عرض للسند).
     */
    private function deletePostedDocumentLine(Model $line, string $returnDocumentLabel): void
    {
        $item = $line->jewelryItem;

        if ($item) {
            $blockedReason = $item->downstreamActivityReason();
            if ($blockedReason !== null) {
                throw ValidationException::withMessages([
                    'lines' => 'لا يمكن حذف القطعة "'.$item->item_code.'" من المستند: '.$blockedReason
                        .' أنشئ '.$returnDocumentLabel.' بدلًا من حذف السطر.',
                ]);
            }

            // صور القطعة ومتغيراتها وحركاتها تُحذف صراحةً لا اعتمادًا على cascade وحده، حتى
            // لا تبقى صفوف يتيمة لو عُطِّل إنفاذ المفاتيح الأجنبية على القاعدة.
            $item->variantValues()->delete();
            $item->images()->delete();
            ItemMovement::where('jewelry_item_id', $item->id)->delete();
            $item->delete();
        }

        $line->variantValues()->delete();
        $line->images()->delete();
        $line->delete();
    }

    /**
     * تحديث حركة الدخول الأصلية في مكانها — لا نضيف حركة دخول ثانية، وإلا بدت القطعة وكأنها
     * دخلت المخزون مرتين بسجل حركتها.
     */
    private function refreshDocumentEntryMovement(
        JewelryItem $item,
        string $movementType,
        string $refType,
        int $refId,
        string $refNo,
        string $partyName,
        float $cost,
        $movedAt,
    ): void {
        ItemMovement::where('jewelry_item_id', $item->id)
            ->where('ref_type', $refType)
            ->where('ref_id', $refId)
            ->where('movement_type', $movementType)
            ->orderBy('id')
            ->first()
            ?->update([
                'ref_no' => $refNo,
                'party_name' => $partyName,
                'amount' => $cost,
                'moved_at' => $movedAt,
            ]);
    }

    /** لقطة قبل/بعد تُحفظ بسجل النشاط عند تصحيح فاتورة مُرحّلة. */
    private function purchaseInvoiceSnapshot(PurchaseInvoice $invoice): array
    {
        return [
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'party_type' => $invoice->party_type,
            'customer_id' => $invoice->customer_id,
            'supplier_id' => $invoice->supplier_id,
            'walk_in_name' => $invoice->walk_in_name,
            'payment_timing' => $invoice->payment_timing,
            'cash_account_id' => $invoice->cash_account_id,
            'tax_mode' => $invoice->tax_mode,
            'subtotal' => (float) $invoice->subtotal,
            'tax_amount' => (float) $invoice->tax_amount,
            'total' => (float) $invoice->total,
            'lines' => $invoice->lines->map(fn ($line) => [
                'line_id' => $line->id,
                'jewelry_item_id' => $line->jewelry_item_id,
                'item_code' => $line->jewelryItem?->item_code,
                'category_id' => $line->category_id,
                'warehouse_id' => $line->warehouse_id,
                'name' => $line->name,
                'weight_g' => (float) $line->weight_g,
                'cost' => (float) $line->cost,
                'additional_cost' => (float) $line->additional_cost,
                'sell_price' => (float) $line->sell_price,
                'card_price' => $line->card_price === null ? null : (float) $line->card_price,
            ])->values()->all(),
        ];
    }

    private function materializeItem(int $categoryId, int $warehouseId, array $extra): JewelryItem
    {
        $category = ProductCategory::findOrFail($categoryId);
        $warehouse = Warehouse::findOrFail($warehouseId);

        $itemCode = JewelryItem::nextCode($category, $warehouse);
        $attributes = array_merge([
            'item_code' => $itemCode,
            'category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'status' => 'in_stock',
        ], $extra);
        // مفتاح «اسم القطعة = رقمها» (الإعدادات ← مميزات): القطعة الجديدة تُسمّى برقمها.
        if (\App\Support\DocumentEditFeatures::nameIsItemCode()) {
            $attributes['name'] = $itemCode;
        }

        return JewelryItem::create($attributes);
    }

    private function copyVariantsAndImages($line, JewelryItem $item): void
    {
        foreach ($line->variantValues as $variantValue) {
            $item->variantValues()->create([
                'variant_definition_id' => $variantValue->variant_definition_id,
                'value' => $variantValue->value,
            ]);
        }

        foreach ($line->images as $image) {
            $item->images()->create([
                'path' => $image->path,
                'sort_order' => $image->sort_order,
            ]);
        }
    }

    private function logMovement(JewelryItem $item, string $type, string $refType, int $refId, string $refNo, string $partyName, ?float $amount, $movedAt, ?string $note = null): void
    {
        ItemMovement::create([
            'jewelry_item_id' => $item->id,
            'movement_type' => $type,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'ref_no' => $refNo,
            'party_name' => $partyName,
            'amount' => $amount,
            'note' => $note,
            'created_by_employee_id' => current_employee()?->id,
            'moved_at' => $movedAt,
        ]);
    }

    /**
     * يوزّع مدين المخزون حسب مستودع كل سطر — الفرق التقريبي (إن وجد بسبب الضريبة الشاملة)
     * يُحمَّل على آخر مجموعة مستودع فقط، عشان المجموع يطابق subtotal الفاتورة تمامًا.
     *
     * @param  Collection  $invoiceLines
     * @return array<int, array>
     */
    private function inventoryDebitLinesByWarehouse($invoiceLines, float $totalSubtotal): array
    {
        $groups = $invoiceLines->groupBy(fn ($line) => $line->warehouse_id);
        $rawTotal = (float) $invoiceLines->sum('cost');
        $lastWarehouseId = $groups->keys()->last();

        $lines = [];
        $allocated = 0.0;

        foreach ($groups as $warehouseId => $groupLines) {
            $warehouse = Warehouse::findOrFail($warehouseId);

            if ($warehouseId == $lastWarehouseId || $rawTotal <= 0) {
                $groupSubtotal = round($totalSubtotal - $allocated, 2);
            } else {
                $groupSubtotal = round(((float) $groupLines->sum('cost')) / $rawTotal * $totalSubtotal, 2);
            }
            $allocated += $groupSubtotal;

            $lines[] = ['accounting_account_id' => $this->warehouseAccountId($warehouse, 'inventory'), 'debit' => $groupSubtotal];
        }

        return $lines;
    }

    private function warehouseAccountId(Warehouse $warehouse, string $kind): int
    {
        [$field, $relation, $label] = match ($kind) {
            'inventory' => ['inventory_account_id', 'inventoryAccount', 'مخزون'],
            'revenue' => ['revenue_account_id', 'revenueAccount', 'إيرادات'],
            'cost_of_sales' => ['cost_of_sales_account_id', 'costOfSalesAccount', 'تكلفة مبيعات'],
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

    /**
     * حساب التزام سند العرض تجاه مالك الأمانة: حساب أمانات مربوط **بمستودع سطر السند**،
     * يتفرّع على نوع الطرف المصدر. الطرف المدين واحد للحالتين (حساب حيازة المستودع)،
     * فسند عرض على «سجل أمانات المجوهرات» ينتج:
     *
     * - من عميل: مدين `12010001` سجل أمانات المجوهرات / دائن `22080001` سندات أمانات عملاء المجوهرات.
     * - من مورد: مدين `12010001` سجل أمانات المجوهرات / دائن `22080002` سندات أمانات موردي المجوهرات.
     *
     * فالحساب يتبع بُعدين معًا: نوع السند من المستودع (مجوهرات مقابل ساعات)، ونوع المصدر
     * من الطرف (عميل مقابل مورد). ويبقى الالتزام منفصلًا عن ذمم المالك العادية تحت
     * 2201 (المورد) أو 2203 (العميل).
     *
     * كشف حساب كل مالك يبقى مستقلًا ومفصّلًا رغم مشاركة الحساب، لأن PartyLedgerService
     * يبنيه من وسم party_type/party_id على السطر لا من الحساب.
     *
     * $warehouse لازم يكون **مستودع سطر سند العرض الأصلي**، لا مستودع القطعة الحالي —
     * مستودع القطعة قابل للتعديل لاحقًا (JewelryItemController::update)، فالاعتماد عليه
     * يقيّد الالتزام على نوع ويعكسه على نوع آخر.
     */
    /**
     * حساب التزام أمانات قطعة سند عرض (للقيود التي تسوّي مستحقها من خارج سند الصرف المخصص، مثل سند الصرف العادي المرتبط
     * بقطع مستحقة). يرجع null عند تعذّر تحديده (قطعة بلا سند عرض، أو مستودع غير مربوط بحساب الأمانات) ليقرّر المستدعي البديل.
     */
    public function offerItemLiabilityAccountId(JewelryItem $item): ?int
    {
        $voucher = $item->offerVoucherLine?->offerVoucher;
        if (! $voucher) {
            return null;
        }

        try {
            return $this->offerLiabilityAccountId($voucher, $this->offerLineWarehouse($item));
        } catch (ValidationException) {
            return null;
        }
    }

    private function offerLiabilityAccountId(?OfferVoucher $voucher, ?Warehouse $warehouse): int
    {
        if (! $voucher) {
            throw ValidationException::withMessages(['lines' => 'تعذر تحديد سند العرض المرتبط بالقطعة.']);
        }

        $party = $voucher->party();

        if (! $party) {
            throw ValidationException::withMessages(['lines' => 'سند العرض '.$voucher->voucher_no.' غير مرتبط بعميل أو مورد صالح.']);
        }

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'lines' => 'تعذر تحديد مستودع سند العرض '.$voucher->voucher_no.' لتحديد حساب سندات الأمانات.',
            ]);
        }

        return $this->warehouseAccountId(
            $warehouse,
            $party instanceof Customer ? 'offer_liability_customer' : 'offer_liability_supplier',
        );
    }

    /**
     * مستودع سطر سند العرض الذي دخلت منه القطعة — مصدر نوع السند لكل قيد لاحق يمسّ
     * التزامها (مرتجع، دفعة صرف، نصيب ربح).
     */
    private function offerLineWarehouse(JewelryItem $item): ?Warehouse
    {
        $warehouseId = $item->offerVoucherLine?->warehouse_id;

        return $warehouseId ? Warehouse::find($warehouseId) : null;
    }

    private function accountId(string $code): int
    {
        return AccountingAccount::where('code', $code)->firstOrFail()->id;
    }

    private function cashLedgerAccountId(?CashAccount $cashAccount): int
    {
        if (! $cashAccount || ! $cashAccount->ledger_account_id) {
            throw ValidationException::withMessages(['cash_account_id' => 'الصندوق غير مربوط بحساب بشجرة الحسابات بعد.']);
        }

        return $cashAccount->ledger_account_id;
    }

    /**
     * دفع نقدي (فوري) لازم رصيد الصندوق يكفي المبلغ فعليًا وقت الترحيل — بعكس الآجل اللي
     * ما يمس الصندوق إطلاقًا. الرصيد يُحسب من دفتر الأستاذ (يشمل التحويلات بين الصناديق
     * أيضًا، بعكس صيغة الإيرادات/المصروفات المبسّطة المستخدمة بأماكن ثانية بالنظام).
     *
     * $balanceAdjustment يُستخدم عند تصحيح فاتورة مُرحّلة فقط: مبلغها القديم ما زال مطروحًا
     * من رصيد الأستاذ لأن قيدها لم يُعد بناؤه بعد، فيُضاف للرصيد المتاح حتى لا تُرفض زيادة
     * بسيطة على فاتورة سبق أن استهلكت الرصيد نفسه.
     */
    private function assertSufficientCash(
        ?CashAccount $cashAccount,
        float $amount,
        string $asOfDate,
        string $documentLabel,
        float $balanceAdjustment = 0,
    ): void {
        if (\App\Support\DocumentEditFeatures::allowNegativeCash()) {
            return;
        }

        $balance = (float) $this->financialReport
            ->generalLedger($this->cashLedgerAccountId($cashAccount), null, $asOfDate)['closing_balance'];
        $available = $balance + $balanceAdjustment;

        if ($available < $amount - 0.01) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'رصيد صندوق "'.$cashAccount->name.'" الحالي ('.number_format($available, 2).' ر.س) أقل من إجمالي '.$documentLabel.' ('.number_format($amount, 2).' ر.س) — اختر صندوق آخر أو غيّر طريقة الدفع لآجل.',
            ]);
        }
    }
}
