<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingPostingService
{
    /**
     * أنواع مصادر القيود التي تدعم إعادة بناء قيدها من خدمة مستندها (rebuildDocumentEntry).
     * النوع يُضاف هنا فقط بعد ما تصير خدمة مستنده تعيد بناء أثره المخزوني والمالي كاملًا
     * بنفس العملية — لأن القائمة تسمح بتغيير قيد مُرحّل في مكانه.
     */
    private const REBUILDABLE_SOURCE_TYPES = [
        'purchase_invoice',
        'purchase_return',
        'sales_return', // تصحيح مرتجعات الضريبة الشاملة المُرحَّلة قبل إصلاح 2026-10-30 (أمر sales-returns:fix-inclusive-double-tax)
        'offer_voucher',
        'offer_return',
        'receipt_voucher',
        'payment_voucher',
    ];

    public function __construct(private DailyClosingService $dailyClosing) {}

    /**
     * إنشاء قيد كمسودة من مجموعة أسطر (حساب/مدين/دائن).
     *
     * @param  array<int, array{accounting_account_id:int, debit?:float, credit?:float, description?:string, party_type?:string, party_id?:int, cost_center_id?:int}>  $lines
     */
    public function createDraft(string $description, array $lines, ?string $entryDate = null, ?string $sourceType = null, ?int $sourceId = null): AccountingJournalEntry
    {
        $entryDate ??= now()->toDateString();
        $this->validateLines($lines);

        return DB::transaction(function () use ($description, $lines, $entryDate, $sourceType, $sourceId) {
            $period = AccountingPeriod::forDate(new \DateTime($entryDate));

            $entry = AccountingJournalEntry::create([
                'entry_no' => AccountingJournalEntry::nextNumber(),
                'entry_date' => $entryDate,
                'description' => $description,
                'fiscal_year_id' => $period->fiscal_year_id,
                'period_id' => $period->id,
                'status' => 'draft',
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach (array_values($lines) as $index => $line) {
                $entry->lines()->create([
                    'accounting_account_id' => $line['accounting_account_id'],
                    'line_no' => $index + 1,
                    'description' => $line['description'] ?? null,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'party_type' => $line['party_type'] ?? null,
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                ]);
            }

            return $entry;
        });
    }

    /**
     * يحفظ قيدًا يدويًا غير مكتمل كمسودة عمل. لا يشترط التوازن هنا لأن الغرض منع
     * فقدان الإدخال أثناء العمل؛ التوازن يبقى إلزاميًا عند الحفظ النهائي والترحيل.
     *
     * @param  array{entry_date:string, description?:string|null}  $attributes
     * @param  array<int, array{accounting_account_id:int, description?:string|null, debit?:float, credit?:float}>  $lines
     */
    public function autosaveManualDraft(?AccountingJournalEntry $entry, array $attributes, array $lines): AccountingJournalEntry
    {
        return DB::transaction(function () use ($entry, $attributes, $lines) {
            if ($entry) {
                $entry = AccountingJournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
                if ($entry->status !== 'draft' || ! $entry->isManualEntry() || $entry->reversal_of_entry_id) {
                    throw ValidationException::withMessages([
                        'autosave_entry_id' => 'لا يمكن استخدام هذا القيد للحفظ التلقائي.',
                    ]);
                }
            }

            $entryDate = new \DateTimeImmutable($attributes['entry_date']);
            $period = AccountingPeriod::forDate($entryDate);
            $description = filled($attributes['description'] ?? null)
                ? trim((string) $attributes['description'])
                : 'قيد يدوي غير مكتمل';

            if (! $entry) {
                $entry = AccountingJournalEntry::create([
                    'entry_no' => AccountingJournalEntry::nextNumber(),
                    'entry_date' => $entryDate->format('Y-m-d'),
                    'description' => $description,
                    'fiscal_year_id' => $period->fiscal_year_id,
                    'period_id' => $period->id,
                    'status' => 'draft',
                    'created_by_employee_id' => current_employee()?->id,
                ]);
            } else {
                $entry->update([
                    'entry_date' => $entryDate->format('Y-m-d'),
                    'description' => $description,
                    'fiscal_year_id' => $period->fiscal_year_id,
                    'period_id' => $period->id,
                ]);
                $entry->lines()->delete();
            }

            foreach (array_values($lines) as $index => $line) {
                $entry->lines()->create([
                    'accounting_account_id' => (int) $line['accounting_account_id'],
                    'line_no' => $index + 1,
                    'description' => filled($line['description'] ?? null) ? trim((string) $line['description']) : null,
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                ]);
            }

            return $entry->fresh('lines');
        });
    }

    /**
     * ترحيل قيد مسودة: يتحقق من الأرصدة والفترة، ثم يقفله نهائيًا.
     */
    public function post(AccountingJournalEntry $entry): AccountingJournalEntry
    {
        return DB::transaction(function () use ($entry) {
            $entry = AccountingJournalEntry::where('id', $entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status === 'canceled') {
                throw ValidationException::withMessages(['entry' => 'لا يمكن ترحيل قيد ملغى.']);
            }

            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages(['entry' => 'هذا القيد مُرحّل بالفعل.']);
            }

            $this->validateLines($this->entryLinesArray($entry));

            $period = $entry->period;
            if ($period->status !== 'open' || $entry->fiscalYear->status !== 'open') {
                throw ValidationException::withMessages(['entry' => 'الفترة المحاسبية مقفلة.']);
            }

            // نقطة الإنفاذ الوحيدة والملزمة للإقفال الشهري: أي قيد يمس حساب صندوق (سواء جاء من
            // سند قبض/صرف/تحويل، فاتورة شراء/عرض، مصروف معرض، أو حتى قيد يدوي) يُرفض هنا لو
            // تاريخه ضمن فترة مُقفلة أو بالمستقبل — بغض النظر عن أي تحقق مبكر بالكنترولر الأصلي.
            if ($this->dailyClosing->entryTouchesCash($entry)) {
                $this->dailyClosing->assertDateOpen($entry->entry_date->toDateString());
            }

            $entry->update([
                'status' => 'posted',
                'posted_by_employee_id' => current_employee()?->id,
                'posted_at' => now(),
            ]);

            return $entry->fresh('lines');
        });
    }

    /**
     * إنشاء قيد عكسي لقيد مُرحّل (يقلب كل سطر مدين↔دائن) ويرحّله فورًا.
     */
    public function reverse(AccountingJournalEntry $entry, ?string $description = null): AccountingJournalEntry
    {
        if (! $entry->isManualEntry()) {
            throw ValidationException::withMessages([
                'entry' => 'عكس القيد متاح للقيود اليدوية فقط. استخدم مستند العملية الأصلي لإنشاء الأثر العكسي.',
            ]);
        }

        if ($entry->status !== 'posted') {
            throw ValidationException::withMessages(['entry' => 'لا يمكن عكس قيد غير مُرحّل.']);
        }

        if (AccountingJournalEntry::where('reversal_of_entry_id', $entry->id)->exists()) {
            throw ValidationException::withMessages(['entry' => 'تم عكس هذا القيد مسبقًا.']);
        }

        $difference = round((float) $entry->lines->sum('debit') - (float) $entry->lines->sum('credit'), 2);
        if (abs($difference) > 0.01) {
            throw ValidationException::withMessages([
                'entry' => 'لا يمكن إنشاء قيد عكسي غير متوازن. عالج القيد من تقرير الرقابة أولًا.',
            ]);
        }

        $lines = $entry->lines->map(fn ($line) => [
            'accounting_account_id' => $line->accounting_account_id,
            'debit' => (float) $line->credit,
            'credit' => (float) $line->debit,
            'description' => $line->description,
            'party_type' => $line->party_type,
            'party_id' => $line->party_id,
        ])->all();

        $reversal = $this->createDraft(
            $description ?? 'عكس قيد '.$entry->entry_no,
            $lines,
            now()->toDateString(),
        );
        $reversal->update(['reversal_of_entry_id' => $entry->id]);

        return $this->post($reversal);
    }

    /**
     * إلغاء مسودة قيد مع حفظ السبب والمستخدم والتاريخ.
     */
    public function cancelDraft(AccountingJournalEntry $entry, string $reason): AccountingJournalEntry
    {
        return DB::transaction(function () use ($entry, $reason) {
            $entry = AccountingJournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages([
                    'entry' => 'الإلغاء متاح للقيود المسودة فقط. يمكن استخدام عكس القيد للقيد المرحّل.',
                ]);
            }

            $reason = trim($reason);
            if (mb_strlen($reason) < 5) {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'اكتب سبب إلغاء واضحًا لا يقل عن 5 أحرف.',
                ]);
            }

            $entry->update([
                'status' => 'canceled',
                'cancellation_reason' => $reason,
                'canceled_by_employee_id' => current_employee()?->id,
                'canceled_at' => now(),
            ]);

            ActivityLogger::log(
                'journal_cancellation',
                $entry,
                'ألغى مسودة القيد المحاسبي '.$entry->entry_no,
                ['reason' => $reason],
            );

            return $entry->fresh(['lines', 'canceledBy']);
        });
    }

    /**
     * اعتماد مشكلة عدم توازن اكتشفها تقرير الرقابة على قيد مُرحّل موجود.
     * لا ينشئ هذا المسار قيدًا جديدًا ولا يغيّر أسطر القيد أو أثره المالي.
     */
    public function approveDetectedImbalanceException(AccountingJournalEntry $entry, string $reason): AccountingJournalEntry
    {
        return DB::transaction(function () use ($entry, $reason) {
            $entry = AccountingJournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== 'posted') {
                throw ValidationException::withMessages(['entry' => 'الاعتماد الرقابي متاح للقيود المُرحّلة الموجودة فقط.']);
            }

            if ($entry->is_imbalance_exception) {
                throw ValidationException::withMessages(['entry' => 'تم اعتماد هذا القيد كاستثناء رقابي مسبقًا.']);
            }

            $reason = trim($reason);
            if (mb_strlen($reason) < 10) {
                throw ValidationException::withMessages(['exception_reason' => 'اكتب سببًا واضحًا للاستثناء لا يقل عن 10 أحرف.']);
            }

            $lines = $this->entryLinesArray($entry);
            $difference = round(collect($lines)->sum('debit') - collect($lines)->sum('credit'), 2);

            if (abs($difference) <= 0.01) {
                throw ValidationException::withMessages(['entry' => 'القيد متوازن ولا توجد مشكلة رقابية لاعتمادها كاستثناء.']);
            }

            $entry->update([
                'is_imbalance_exception' => true,
                'imbalance_exception_reason' => $reason,
                'imbalance_exception_difference' => $difference,
                'imbalance_exception_approved_by_employee_id' => current_employee()?->id,
                'imbalance_exception_approved_at' => now(),
            ]);

            ActivityLogger::log(
                'journal_imbalance_exception_approval',
                $entry,
                'اعتمد مشكلة عدم توازن القيد '.$entry->entry_no.' كاستثناء رقابي',
                ['reason' => $reason, 'difference' => $difference],
            );

            return $entry->fresh(['lines', 'imbalanceExceptionApprovedBy']);
        });
    }

    /**
     * تصحيح قيد مُرحّل تالف وغير متوازن. هذا المسار استثنائي ومقصور على القيود التي
     * يكتشفها تقرير المراقبة، ويُغلق تلقائيًا بمجرد عودة القيد للتوازن.
     *
     * @param  array<int, array{line_id?:int|null, accounting_account_id:int, debit?:float, credit?:float}>  $lines
     */
    public function correctUnbalancedEntry(AccountingJournalEntry $entry, array $lines): AccountingJournalEntry
    {
        return DB::transaction(function () use ($entry, $lines) {
            $entry = AccountingJournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $existingLines = $entry->lines()->get()->keyBy('id');
            $difference = (float) $existingLines->sum('debit') - (float) $existingLines->sum('credit');

            if ($entry->status !== 'posted' || $entry->is_imbalance_exception || abs($difference) <= 0.01) {
                throw ValidationException::withMessages([
                    'entry' => 'التعديل المباشر متاح فقط للقيد المُرحّل غير المتوازن.',
                ]);
            }

            $this->validateLines($lines);

            foreach ($lines as $line) {
                $lineId = isset($line['line_id']) ? (int) $line['line_id'] : null;
                if ($lineId && ! $existingLines->has($lineId)) {
                    throw ValidationException::withMessages([
                        'lines' => 'أحد أسطر القيد لا ينتمي لهذا القيد.',
                    ]);
                }
            }

            // نحفظ بيانات الطرف/مركز التكلفة والوصف للأسطر الأصلية حتى لا تضيع روابط التقارير.
            $rebuiltLines = collect($lines)->map(function (array $line) use ($existingLines) {
                $original = isset($line['line_id']) ? $existingLines->get((int) $line['line_id']) : null;

                return [
                    'accounting_account_id' => $line['accounting_account_id'],
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                    'description' => $original?->description,
                    'party_type' => $original?->party_type,
                    'party_id' => $original?->party_id,
                    'cost_center_id' => $original?->cost_center_id,
                ];
            })->all();

            $entry->lines()->delete();

            foreach ($rebuiltLines as $index => $line) {
                $entry->lines()->create($line + ['line_no' => $index + 1]);
            }

            return $entry->fresh('lines.account');
        });
    }

    /**
     * تعديل قيد **يدوي** قائم مع الحفاظ على التوازن والروابط التفصيلية للأسطر الأصلية.
     * القيود المرحلة تحتاج سبب تصحيح صريح ويُسجل قبل/بعد في سجل النشاط.
     *
     * هذا هو المسار الوحيد المسموح لشاشة القيود (JournalEntryController) — قيود المستندات
     * تُرفض هنا صراحةً وتُعاد بناؤها من خدمة مستندها عبر rebuildDocumentEntry().
     *
     * @param  array{entry_date:string, description?:string|null, correction_reason?:string|null}  $attributes
     * @param  array<int, array{line_id?:int|null, accounting_account_id:int, description?:string|null, debit?:float, credit?:float, party_type?:string|null, party_id?:int|null}>  $lines
     */
    public function updateEntry(AccountingJournalEntry $entry, array $attributes, array $lines): AccountingJournalEntry
    {
        return $this->applyEntryRevision($entry, $attributes, $lines, 'manual');
    }

    /**
     * إعادة بناء قيد **مستند** مُرحّل في مكانه (نفس رقم القيد ونفس الروابط) بعد تصحيح المستند
     * نفسه. تُستدعى من خدمات المستندات فقط — ممنوع استدعاؤها من شاشة القيود، لأن أسطر القيد
     * هنا مشتقّة من المستند لا من إدخال المستخدم.
     *
     * $expectedSourceType/$expectedSourceId يمنعان تعديلًا عابرًا للمستندات: خدمة فاتورة الشراء
     * لا تقدر تعيد بناء قيد سند قبض ولا قيد فاتورة أخرى حتى لو مُرِّر لها.
     *
     * @param  array{entry_date:string, description?:string|null, correction_reason?:string|null}  $attributes
     * @param  array<int, array{accounting_account_id:int, description?:string|null, debit?:float, credit?:float, party_type?:string|null, party_id?:int|null}>  $lines
     */
    public function rebuildDocumentEntry(
        AccountingJournalEntry $entry,
        array $attributes,
        array $lines,
        string $expectedSourceType,
        int $expectedSourceId,
    ): AccountingJournalEntry {
        return $this->applyEntryRevision($entry, $attributes, $lines, 'document', $expectedSourceType, $expectedSourceId);
    }

    /**
     * نواة التعديل المشتركة: كل الحمايات المحاسبية (قيد ملغى/عكسي/معكوس، فترة أو سنة مقفلة
     * للقيد الحالي وللتاريخ الجديد، توازن الأسطر، سبب تصحيح للمرحّل، اليوم النقدي للتاريخين،
     * وتسجيل قبل/بعد) تعيش هنا مرة واحدة، والوضع (manual / document) يحدد من يملك القيد.
     *
     * @param  array{entry_date:string, description?:string|null, correction_reason?:string|null}  $attributes
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function applyEntryRevision(
        AccountingJournalEntry $entry,
        array $attributes,
        array $lines,
        string $mode,
        ?string $expectedSourceType = null,
        ?int $expectedSourceId = null,
    ): AccountingJournalEntry {
        return DB::transaction(function () use ($entry, $attributes, $lines, $mode, $expectedSourceType, $expectedSourceId) {
            $entry = AccountingJournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $entry->load(['lines', 'period.fiscalYear']);

            if ($entry->status === 'canceled') {
                throw ValidationException::withMessages(['entry' => 'لا يمكن تعديل قيد ملغى.']);
            }

            if ($mode === 'manual') {
                if (! $entry->isManualEntry()) {
                    throw ValidationException::withMessages([
                        'entry' => 'تعديل القيد متاح للقيود اليدوية فقط. عدّل أو اعكس العملية من مستندها الأصلي حتى تبقى الروابط والمخزون والأرصدة متطابقة.',
                    ]);
                }
            } else {
                $this->assertRebuildableDocumentEntry($entry, $expectedSourceType, $expectedSourceId);
            }

            if ($entry->reversal_of_entry_id || AccountingJournalEntry::where('reversal_of_entry_id', $entry->id)->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'لا يمكن تعديل قيد عكسي أو قيد تم عكسه. أنشئ قيد تصحيح جديدًا بدلًا منه.',
                ]);
            }

            if ($mode === 'manual' && $entry->source_type === 'asset_depreciation') {
                throw ValidationException::withMessages([
                    'entry' => 'قيد إهلاك الأصل يُعدّل من سجل الأصل حتى تبقى قيمة الأصل ومجمع الإهلاك متطابقين.',
                ]);
            }

            if ($entry->status === 'posted'
                && ($entry->period?->status !== 'open' || $entry->period?->fiscalYear?->status !== 'open')) {
                throw ValidationException::withMessages([
                    'entry' => 'لا يمكن تعديل قيد مرحّل داخل فترة محاسبية مقفلة.',
                ]);
            }

            $reason = trim((string) ($attributes['correction_reason'] ?? ''));
            if ($entry->status === 'posted' && mb_strlen($reason) < 10) {
                throw ValidationException::withMessages([
                    'correction_reason' => 'اكتب سببًا واضحًا لتعديل القيد المرحّل لا يقل عن 10 أحرف.',
                ]);
            }

            $this->validateLines($lines);

            $existingLines = $entry->lines->keyBy('id');
            foreach ($lines as $line) {
                $lineId = isset($line['line_id']) ? (int) $line['line_id'] : null;
                if ($lineId && ! $existingLines->has($lineId)) {
                    throw ValidationException::withMessages([
                        'lines' => 'أحد أسطر القيد لا ينتمي لهذا القيد.',
                    ]);
                }
            }

            $entryDate = new \DateTimeImmutable($attributes['entry_date']);
            $period = AccountingPeriod::forDate($entryDate);
            if ($period->status !== 'open' || $period->fiscalYear->status !== 'open') {
                throw ValidationException::withMessages(['entry_date' => 'الفترة المحاسبية المحددة مقفلة.']);
            }

            $before = [
                'entry_date' => $entry->entry_date->toDateString(),
                'description' => $entry->description,
                'lines' => $entry->lines->map(fn ($line) => [
                    'line_id' => $line->id,
                    'accounting_account_id' => $line->accounting_account_id,
                    'description' => $line->description,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                    'party_type' => $line->party_type,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                ])->values()->all(),
            ];

            $touchesCashBefore = $this->dailyClosing->entryTouchesCash($entry);
            if ($touchesCashBefore) {
                $this->dailyClosing->assertDateOpen($entry->entry_date->toDateString(), 'entry_date');
            }
            $rebuiltLines = collect($lines)->map(function (array $line) use ($existingLines) {
                $original = isset($line['line_id']) ? $existingLines->get((int) $line['line_id']) : null;

                return [
                    'accounting_account_id' => (int) $line['accounting_account_id'],
                    'description' => array_key_exists('description', $line)
                        ? (filled($line['description']) ? trim((string) $line['description']) : null)
                        : $original?->description,
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                    'party_type' => array_key_exists('party_type', $line) ? $line['party_type'] : $original?->party_type,
                    'party_id' => array_key_exists('party_id', $line) ? $line['party_id'] : $original?->party_id,
                    'cost_center_id' => $original?->cost_center_id,
                ];
            })->values();

            $entry->lines()->delete();
            foreach ($rebuiltLines as $index => $line) {
                $entry->lines()->create($line + ['line_no' => $index + 1]);
            }

            $entry->update([
                'entry_date' => $entryDate->format('Y-m-d'),
                'description' => filled($attributes['description'] ?? null)
                    ? trim((string) $attributes['description'])
                    : null,
                'fiscal_year_id' => $period->fiscal_year_id,
                'period_id' => $period->id,
            ]);

            $entry->unsetRelation('lines')->load('lines');
            if ($touchesCashBefore || $this->dailyClosing->entryTouchesCash($entry)) {
                $this->dailyClosing->assertDateOpen($entryDate->format('Y-m-d'), 'entry_date');
            }

            $after = [
                'entry_date' => $entry->entry_date->toDateString(),
                'description' => $entry->description,
                'lines' => $entry->lines->map(fn ($line) => [
                    'line_id' => $line->id,
                    'accounting_account_id' => $line->accounting_account_id,
                    'description' => $line->description,
                    'debit' => (float) $line->debit,
                    'credit' => (float) $line->credit,
                    'party_type' => $line->party_type,
                    'party_id' => $line->party_id,
                    'cost_center_id' => $line->cost_center_id,
                ])->values()->all(),
            ];

            ActivityLogger::log(
                $mode === 'document' ? 'document_entry_rebuild' : 'journal_correction',
                $entry,
                $mode === 'document'
                    ? 'أعاد بناء قيد المستند '.$entry->entry_no
                    : 'عدّل القيد المحاسبي '.$entry->entry_no,
                ['reason' => $reason ?: null, 'before' => $before, 'after' => $after],
            );

            return $entry->fresh('lines.account');
        });
    }

    private function assertRebuildableDocumentEntry(
        AccountingJournalEntry $entry,
        ?string $expectedSourceType,
        ?int $expectedSourceId,
    ): void {
        if ($entry->isManualEntry()) {
            throw ValidationException::withMessages([
                'entry' => 'إعادة بناء القيد متاحة لقيود المستندات فقط — القيد اليدوي يُعدّل من شاشة القيود.',
            ]);
        }

        if (! in_array((string) $entry->source_type, self::REBUILDABLE_SOURCE_TYPES, true)) {
            throw ValidationException::withMessages([
                'entry' => 'هذا النوع من قيود المستندات لا يدعم التعديل بعد الترحيل — استخدم مرتجعًا أو قيد تصحيح.',
            ]);
        }

        if ($entry->source_type !== $expectedSourceType || (int) $entry->source_id !== (int) $expectedSourceId) {
            throw ValidationException::withMessages([
                'entry' => 'القيد المحاسبي لا يتبع هذا المستند.',
            ]);
        }
    }

    /**
     * محاكاة بحتة لشروط createDraft() + post() على مجموعة أسطر: نفس تحقق الأسطر/التوازن، ونفس فحص إقفال الفترة
     * والإقفال النقدي — لكن بقراءة فقط (لا يُنشأ عام مالي ولا فترات ولا قيد). الحساب رقم 0 هو «حساب يُنشأ عند الترحيل»
     * (طرف بلا حساب بعد) فلا يُبحث عنه.
     *
     * @param  array<int, array{accounting_account_id:int, debit?:float, credit?:float}>  $lines
     */
    public function assertPostableDryRun(array $lines, string $entryDate): void
    {
        $this->validateLines($lines, true);

        $date = new \DateTime($entryDate);
        $fiscalYear = AccountingFiscalYear::where('name', $date->format('Y'))->first();
        if ($fiscalYear) {
            $period = $fiscalYear->periods()
                ->whereDate('starts_on', '<=', $date->format('Y-m-d'))
                ->whereDate('ends_on', '>=', $date->format('Y-m-d'))
                ->first();
            if ($fiscalYear->status !== 'open' || ($period && $period->status !== 'open')) {
                throw ValidationException::withMessages(['entry' => 'الفترة المحاسبية مقفلة.']);
            }
        }

        $cashIds = $this->dailyClosing->cashLedgerAccountIds();
        if ($cashIds && collect($lines)->contains(fn ($line) => in_array($line['accounting_account_id'], $cashIds, true))) {
            $this->dailyClosing->assertDateOpen($entryDate);
        }
    }

    /**
     * @param  array<int, array{accounting_account_id:int, debit?:float, credit?:float}>  $lines
     */
    private function validateLines(array $lines, bool $allowPlaceholderAccount = false): void
    {
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['lines' => 'القيد يحتاج سطرين على الأقل.']);
        }

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $line) {
            $debit = (float) ($line['debit'] ?? 0);
            $credit = (float) ($line['credit'] ?? 0);

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages(['lines' => 'كل سطر يجب أن يكون مدين أو دائن، مو الاثنين معًا.']);
            }

            if ($debit <= 0 && $credit <= 0) {
                throw ValidationException::withMessages(['lines' => 'كل سطر يحتاج قيمة مدين أو دائن أكبر من صفر.']);
            }

            if (! ($allowPlaceholderAccount && (int) $line['accounting_account_id'] === 0)) {
                $account = AccountingAccount::findOrFail($line['accounting_account_id']);
                if (! $account->canAcceptPostings()) {
                    throw ValidationException::withMessages(['lines' => 'الحساب "'.$account->name_ar.'" لا يقبل الترحيل مباشرة.']);
                }
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw ValidationException::withMessages(['lines' => 'مجموع المدين ('.number_format($totalDebit, 2).') لا يساوي مجموع الدائن ('.number_format($totalCredit, 2).').']);
        }
    }

    private function entryLinesArray(AccountingJournalEntry $entry): array
    {
        return $entry->lines()->get()->map(fn ($line) => [
            'accounting_account_id' => $line->accounting_account_id,
            'debit' => (float) $line->debit,
            'credit' => (float) $line->credit,
        ])->all();
    }
}
