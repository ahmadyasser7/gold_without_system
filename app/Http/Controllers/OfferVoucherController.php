<?php

namespace App\Http\Controllers;

use App\Models\CategoryWeightMovement;
use App\Models\Customer;
use App\Models\CustomerPayoutLine;
use App\Models\JewelryItem;
use App\Models\LineImage;
use App\Models\OfferVoucher;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\SalesInvoiceLine;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\VariantPrice;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\EmployeeScopeService;
use App\Services\PagePermissionService;
use App\Services\PurchaseDocumentPostingService;
use App\Services\PurchaseLineExcelImportService;
use App\Support\ImageCompressor;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\PurchaseLineRules;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class OfferVoucherController extends Controller
{
    use \App\Http\Controllers\Concerns\ExplainsMissingSetup;

    /** صور أسطر رُفعت خلال تصحيح سند مُرحّل — تُحذف لو تراجعت المعاملة. */
    private array $storedLineImagePaths = [];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $requestedIds = $request->query('vouchers', []);
        $selectedIds = collect(is_array($requestedIds) ? $requestedIds : [])
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true)
            ? $request->query('sort')
            : 'newest';

        // فلاتر واجهة V2 (من/إلى تاريخ السند + نوع الطرف + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $kind = in_array($request->query('kind'), ['supplier', 'customer'], true) ? (string) $request->query('kind') : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $kind) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('voucher_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('voucher_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('voucher_date', '<=', $dateTo);
            }
            if ($kind !== '') {
                $q->where('party_type', $kind);
            }

            return $q;
        };

        $query = $applyFilters(OfferVoucher::with(['customer', 'supplier', 'journalEntry:id,entry_no'])->withCount('lines'));
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $vouchers = $query->paginate($per)->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والتاريخ ونوع الطرف، لا الحالة نفسها).
        $statusCounts = $applyFilters(OfferVoucher::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')
            ->map(fn ($c) => (int) $c)->all();
        $statusCounts = [
            'draft' => $statusCounts['draft'] ?? 0,
            'posted' => $statusCounts['posted'] ?? 0,
            'canceled' => $statusCounts['canceled'] ?? 0,
        ];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'kind' => $kind, 'per' => $per];

        $selectedVouchers = $selectedIds->isNotEmpty()
            ? OfferVoucher::with(['customer', 'supplier'])->whereKey($selectedIds)->get()
                ->map(fn ($v) => ['id' => $v->id, 'number' => $v->voucher_no, 'name' => $v->partyName()])
            : collect();

        $summary = [
            'total' => OfferVoucher::count(),
            'draft' => OfferVoucher::where('status', 'draft')->count(),
            'posted_value' => (float) OfferVoucher::where('status', 'posted')->sum('subtotal'),
        ];

        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();
        $warehouses = Warehouse::where('type', 'offer')
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
            ->orderBy('name')
            ->get();

        return view('offer-vouchers.index', compact('vouchers', 'search', 'status', 'sort', 'summary', 'selectedVouchers', 'warehouses', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $vouchers = OfferVoucher::query()
            ->with(['customer', 'supplier'])
            ->where(function ($q) use ($term) {
                $q->where('voucher_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($v) => ['id' => $v->id, 'number' => $v->voucher_no, 'name' => $v->partyName()]);

        return response()->json($vouchers);
    }

    public function create()
    {
        $data = $this->formData();

        // أسطر السند الجديدة تبدأ بحالة "مستعمل" ومستودع العرض (تلقائيًا لو كان مستودع عرض واحد فقط)؛ تبقى قابلة للتغيير لكل سطر
        $data['defaultLineCondition'] = 'used';
        $data['defaultLineWarehouseId'] = $data['warehouses']->count() === 1 ? $data['warehouses']->first()->id : null;

        if (old('lines')) {
            $data['existingLines'] = $this->oldLinesToLineObjects();

            return view('offer-vouchers.create', $this->withClientLines($data));
        }

        $importPayload = session('offer_voucher_import');
        session()->forget('offer_voucher_import');

        if ($importPayload) {
            $data['importUnmatchedColumns'] = $importPayload['unmatched_columns'];
            $data['existingLines'] = collect($importPayload['rows'])->values()
                ->map(fn ($row) => $this->importRowToLineObject($row, $importPayload['warehouse_id'] ?? null));
        }

        return view('offer-vouchers.create', $this->withClientLines($data));
    }

    public function importTemplate(PurchaseLineExcelImportService $service)
    {
        $writer = new Xlsx($service->buildTemplate(withProfitShare: true));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-سند-عرض.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, PurchaseLineExcelImportService $service)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', TenantRule::exists('warehouses')->where('type', 'offer')],
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $result = $service->parse($request->file('excel_file'));

        if (empty($result['rows'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.'], 422);
            }

            return back()->with('error', 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.');
        }

        // واجهة V2: تُضاف الأسطر داخل الصفحة نفسها بلا إعادة تحميل (لا تُحفظ بالجلسة)
        if ($request->expectsJson()) {
            return response()->json([
                'lines' => collect($result['rows'])->values()->map(fn ($row) => $this->lineToClient($this->importRowToLineObject($row, (int) $validated['warehouse_id'])))->all(),
                'unmatched_columns' => $result['unmatched_columns'],
            ]);
        }

        session([
            'offer_voucher_import' => [
                'warehouse_id' => $validated['warehouse_id'],
                'rows' => $result['rows'],
                'unmatched_columns' => $result['unmatched_columns'],
            ],
        ]);

        $errorCount = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->count();
        $statusMsg = 'تم رفع الملف: '.count($result['rows']).' صف. راجع القطع أدناه قبل الحفظ.';
        if ($errorCount > 0) {
            $statusMsg .= ' ('.$errorCount.' صف يحتاج تصحيح)';
        }

        return redirect()->route('offer-vouchers.create')->with('status', $statusMsg);
    }

    public function store(Request $request, PurchaseLineExcelImportService $importService, PurchaseDocumentPostingService $postingService)
    {
        $validated = $this->validated($request);
        $warnings = $this->assertNoPartyMixingWarning($validated);
        $subtotal = round(collect($validated['lines'])->sum(fn ($l) => (float) $l['cost']), 2);

        $voucher = DB::transaction(function () use ($validated, $request, $subtotal) {
            $voucher = OfferVoucher::create([
                'voucher_no' => OfferVoucher::nextNumber(),
                'party_type' => $validated['party_type'],
                'customer_id' => $validated['party_type'] === 'customer' ? $validated['party_id'] : null,
                'supplier_id' => $validated['party_type'] === 'supplier' ? $validated['party_id'] : null,
                'voucher_date' => $validated['voucher_date'],
                'payment_timing' => $validated['payment_timing'],
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'subtotal' => $subtotal,
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $this->syncLines($voucher, $validated['lines'], $request);

            return $voucher;
        });

        $importService->cleanupTempDirs($validated['lines']);

        $afterSave = $request->boolean('print_after_save') ? 'offer-vouchers.print' : 'offer-vouchers.show';

        if (! empty($validated['post_immediately']) || \App\Support\DocumentEditFeatures::skipDraft('offer_voucher')) {
            try {
                $postingService->postOfferVoucher($voucher->refresh());

                $response = redirect()->route($afterSave, $voucher)->with('status', 'تم حفظ سند العرض رقم '.$voucher->voucher_no.' وترحيله مباشرة.');
                if ($warnings) {
                    $response->with('warning', implode(' ', $warnings));
                }

                return $this->storeResponse($request, $response);
            } catch (ValidationException $e) {
                return $this->storeResponse($request, redirect()->route('offer-vouchers.show', $voucher)->with('error', 'تم حفظ السند كمسودة، لكن تعذّر ترحيله تلقائيًا: '.collect($e->errors())->flatten()->first()));
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                return $this->storeResponse($request, redirect()->route('offer-vouchers.show', $voucher)->with('error', 'تم حفظ السند كمسودة، لكن لم يُرحَّل. '.$this->missingSetupMessage($e)));
            }
        }

        $response = $request->boolean('print_after_save')
            ? redirect()->route('offer-vouchers.print', $voucher)->with('status', 'تم حفظ سند العرض كمسودة رقم '.$voucher->voucher_no)
            : redirect()->route('offer-vouchers.show', $voucher)->with('status', 'تم حفظ سند العرض كمسودة رقم '.$voucher->voucher_no);
        if ($warnings) {
            $response->with('warning', implode(' ', $warnings));
        }

        return $this->storeResponse($request, $response);
    }

    /** واجهة V2 تحفظ بـfetch: النجاح يرجع JSON فيه وجهة التحويل (رسالة الحالة مُخزَّنة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا. غير ذلك يبقى التحويل العادي. */
    private function storeResponse(Request $request, \Illuminate\Http\RedirectResponse $redirect)
    {
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(OfferVoucher $offerVoucher, PurchaseDocumentPostingService $postingService)
    {
        if (! in_array($offerVoucher->status, ['draft', 'posted'], true)) {
            return redirect()->route('offer-vouchers.show', $offerVoucher);
        }

        if ($denial = \App\Support\DocumentEditFeatures::editDenial(\App\Support\DocumentEditFeatures::FAMILY_OFFER, (string) $offerVoucher->status)) {
            return redirect()->route('offer-vouchers.show', $offerVoucher)->with('error', $denial);
        }

        $isPosted = $offerVoucher->status === 'posted';

        // نفس شرط الخدمة: بلا قيد مرتبط لا يوجد ما يُعاد بناؤه.
        if ($isPosted && ! $offerVoucher->journal_entry_id) {
            return redirect()->route('offer-vouchers.show', $offerVoucher)
                ->with('error', 'سند العرض المُرحّل بلا قيد محاسبي مرتبط — لا يمكن تصحيحه. راجع الحسابات أولًا.');
        }

        $offerVoucher->load(array_merge(
            ['lines.variantValues', 'lines.images', 'customer', 'supplier'],
            $isPosted ? ['lines.jewelryItem.offerVoucherLine'] : [],
        ));

        // أسباب قفل الأسطر تُحسب دفعة واحدة باستعلام whereIn لكل جدول (لا استعلام لكل سطر:
        // سند بـ150 سطرًا كان يعني ~1800 استعلام على فتح الصفحة).
        $itemIds = $offerVoucher->lines->pluck('jewelry_item_id')->filter();
        $reasonsByItem = $isPosted ? JewelryItem::downstreamActivityReasonsFor($itemIds) : [];
        $lockedLineReasons = $isPosted
            ? $offerVoucher->lines
                ->mapWithKeys(fn ($line) => [$line->id => $reasonsByItem[$line->jewelry_item_id] ?? null])
                ->filter()
                ->all()
            : [];

        $headerLocks = $isPosted
            ? $postingService->postedOfferVoucherHeaderLocks($offerVoucher)
            : ['return' => null, 'payout' => null, 'sold_item_code' => null];

        // نسبة الربح تُجمَّد بواقعة **البيع** أولًا (قيد الفاتورة يثبّت النصيب كالتزام ويخصمه
        // من الإيراد بالنسبة السائدة وقتها)، ثم بسند الصرف لقطعة غير مباعة. استعلامان للسند
        // كله لا استعلام لكل سطر.
        $frozenProfitShareItemIds = $isPosted
            ? SalesInvoiceLine::whereIn('jewelry_item_id', $itemIds)
                ->whereHas('salesInvoice', fn ($query) => $query->where('status', 'posted'))
                ->pluck('jewelry_item_id')
                ->merge(
                    CustomerPayoutLine::whereIn('jewelry_item_id', $itemIds)
                        ->whereHas('customerPayout', fn ($query) => $query->where('status', '!=', 'canceled'))
                        ->pluck('jewelry_item_id')
                )
                ->unique()
                : collect();
        $lockedProfitShareLines = $offerVoucher->lines
            ->filter(fn ($line) => $frozenProfitShareItemIds->contains($line->jewelry_item_id))
            ->pluck('id')
            ->values()
            ->all();

        return view('offer-vouchers.edit', $this->withClientLines(array_merge(
            [
                'voucher' => $offerVoucher,
                'existingLines' => $offerVoucher->lines,
                'withLineIds' => $isPosted,
                'lockExistingCategory' => $isPosted,
                'lockedLineReasons' => $lockedLineReasons,
                'lockedProfitShareLines' => $lockedProfitShareLines,
                'lockParty' => (bool) ($headerLocks['return'] ?? $headerLocks['payout'] ?? $headerLocks['sold_item_code']),
                'headerLockNote' => $this->headerLockNote($headerLocks),
            ],
            $this->formData(),
        )));
    }

    /** نص واحد يشرح أي مستند لاحق جمّد هوية الطرف — يطابق رسائل الخدمة. */
    private function headerLockNote(array $headerLocks): ?string
    {
        if ($headerLocks['return'] ?? null) {
            return 'مرتجع سند العرض المُرحّل '.$headerLocks['return']->return_no
                .' قُيّد على حساب أمانات هذا الطرف، فبيانات الطرف مقفلة. عدّل التاريخ أو بيانات الأسطر فقط.';
        }

        if ($headerLocks['payout'] ?? null) {
            return 'سند صرف المستحق '.$headerLocks['payout']->payout_no
                .' أُنشئ على هذا الطرف ونسخ بياناته، فبيانات الطرف مقفلة.';
        }

        if ($headerLocks['sold_item_code'] ?? null) {
            return 'القطعة "'.$headerLocks['sold_item_code'].'" من هذا السند انباعت، وقيد فاتورة بيعها يحمل التزامًا'
                .' لمالك الأمانة مشتقًا من طرف السند — فبيانات الطرف مقفلة.';
        }

        return null;
    }

    public function update(Request $request, OfferVoucher $offerVoucher, PurchaseDocumentPostingService $postingService)
    {
        \App\Support\DocumentEditFeatures::abortUnlessEditable(\App\Support\DocumentEditFeatures::FAMILY_OFFER, (string) $offerVoucher->status);

        if ($offerVoucher->status === 'posted') {
            return $this->updatePosted($request, $offerVoucher, $postingService);
        }

        $this->ensureDraft($offerVoucher);

        $validated = $this->validated($request, $offerVoucher);
        $warnings = $this->assertNoPartyMixingWarning($validated);
        $subtotal = round(collect($validated['lines'])->sum(fn ($l) => (float) $l['cost']), 2);

        DB::transaction(function () use ($offerVoucher, $validated, $request, $subtotal) {
            $offerVoucher->update([
                'party_type' => $validated['party_type'],
                'customer_id' => $validated['party_type'] === 'customer' ? $validated['party_id'] : null,
                'supplier_id' => $validated['party_type'] === 'supplier' ? $validated['party_id'] : null,
                'voucher_date' => $validated['voucher_date'],
                'payment_timing' => $validated['payment_timing'],
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'subtotal' => $subtotal,
                'notes' => $validated['notes'] ?? null,
            ]);

            $oldLineIds = $offerVoucher->lines()->pluck('id');
            $keepImageIds = collect($validated['lines'])->flatMap(fn ($l) => $l['keep_image_ids'] ?? [])->all();

            foreach ($offerVoucher->lines as $oldLine) {
                $oldLine->variantValues()->delete();
                $oldLine->images()->whereNotIn('id', $keepImageIds)->delete();
            }

            // syncLines يعيد ربط الصور المُبقاة (keep_image_ids) بالسطر الجديد قبل ما نحذف السطر القديم
            $this->syncLines($offerVoucher, $validated['lines'], $request);

            $offerVoucher->lines()->whereIn('id', $oldLineIds)->delete();
        });

        // «تخطي المسودة» (من المميزات): يُرحَّل بعد التعديل مباشرة؛ تعذّر الترحيل يُبقيه مسودة مع السبب.
        $skip = \App\Support\DocumentEditFeatures::postIfSkipping('offer_voucher', fn () => $postingService->postOfferVoucher($offerVoucher->refresh()), fn ($e) => $this->missingSetupMessage($e));
        $response = redirect()->route('offer-vouchers.show', $offerVoucher)->with(...match (true) {
            $skip === null => ['status', 'تم تحديث سند العرض.'],
            $skip['posted'] => ['status', 'تم تحديث سند العرض وترحيله.'],
            default => ['error', 'تم حفظ التعديل والسند ما زال مسودة؛ تعذّر الترحيل: '.$skip['error']],
        });
        if ($warnings) {
            $response->with('warning', implode(' ', $warnings));
        }

        return $this->storeResponse($request, $response);
    }

    /**
     * تصحيح سند عرض مُرحّل: يبقى مُرحّلًا بنفس رقمه ويُعاد بناء قيده وأثره المخزوني داخل
     * معاملة واحدة بـPurchaseDocumentPostingService. الصلاحية مفروضة من الخادم عبر
     * middleware `page-permission` (صفحة offer_vouchers، إجراء edit) على راوت update.
     */
    private function updatePosted(Request $request, OfferVoucher $offerVoucher, PurchaseDocumentPostingService $postingService)
    {
        $validated = $this->validated($request, $offerVoucher);
        $reason = trim((string) $request->input('correction_reason', ''));

        try {
            $postingService->updatePostedOfferVoucher(
                $offerVoucher,
                $validated,
                $reason,
                fn ($line, array $row, int $index) => $this->syncPostedLineMedia($line, $row, $index, $request),
            );
        } catch (Throwable $e) {
            // المعاملة تراجعت، فصور رُفعت للقرص خلالها تصير يتيمة — تُحذف قبل إعادة الخطأ.
            Storage::disk('public')->delete($this->storedLineImagePaths);
            $this->storedLineImagePaths = [];

            throw $e;
        }

        return $this->storeResponse($request, redirect()->route('offer-vouchers.show', $offerVoucher)
            ->with('status', 'تم تصحيح سند العرض المُرحّل '.$offerVoucher->voucher_no.' وإعادة بناء قيده وأثره على المخزون.'));
    }

    /**
     * مزامنة صور سطر داخل تصحيح سند مُرحّل — يملكها الكنترولر لأنها تحتاج ملفات الـRequest،
     * وتُستدعى من داخل معاملة الخدمة. السطر يحتفظ بمعرّفه فالصور المُبقاة تبقى مربوطة كما هي.
     * الفهرس هو **مفتاح السطر كما أرسله النموذج** لا ترتيبه — راجع lessons-learned.md #41.
     */
    private function syncPostedLineMedia($line, array $row, int $index, Request $request): void
    {
        $keepImageIds = array_map('intval', $row['keep_image_ids'] ?? []);

        $line->images()
            ->when($keepImageIds !== [], fn ($query) => $query->whereNotIn('id', $keepImageIds))
            ->delete();

        $order = (int) $line->images()->max('sort_order') + 1;

        foreach ($request->file("lines.$index.images", []) as $file) {
            $path = ImageCompressor::compressAndStoreUpload($file, 'offer-voucher-lines');
            $this->storedLineImagePaths[] = $path;
            $line->images()->create(['path' => $path, 'sort_order' => $order++]);
        }
    }

    public function show(OfferVoucher $offerVoucher)
    {
        $offerVoucher->load([
            'customer', 'supplier', 'cashAccount', 'createdBy', 'postedBy', 'canceledBy',
            'lines.category', 'lines.warehouse', 'lines.jewelryItem', 'lines.images', 'lines.variantValues.definition',
            'journalEntry.lines.account', 'offerReturns.journalEntry.lines', 'offerReturns.lines',
        ]);

        // بيانات إضافية لصفحة العرض V2: حركات المخزون (قطع + ذهب بالوزن) والتعليقات والمرفقات وسجل الأنشطة.
        $movements = \App\Models\ItemMovement::with('item.warehouse:id,name')
            ->where('ref_type', 'offer_voucher')->where('ref_id', $offerVoucher->id)->get()
            ->map(fn ($m) => [
                'type' => $m->label(), 'name' => trim(($m->item?->name ?: '—').($m->item?->item_code ? ' · '.$m->item->item_code : '')),
                'warehouse' => $m->item?->warehouse?->name ?? '—', 'qty' => '+1', 'at' => $m->moved_at,
            ])
            ->concat(CategoryWeightMovement::with(['category:id,name', 'warehouse:id,name'])
                ->where('ref_type', 'offer_voucher')->where('ref_id', $offerVoucher->id)->get()
                ->map(fn ($m) => [
                    'type' => $m->label(), 'name' => $m->category?->name ?? '—', 'warehouse' => $m->warehouse?->name ?? '—',
                    'qty' => ($m->direction() === 'out' ? '−' : '+').number_format((float) $m->weight_g, 3).' جم', 'at' => $m->moved_at,
                ]))
            ->sortBy('at')->values();
        $comments = $offerVoucher->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $offerVoucher->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', OfferVoucher::class)->where('subject_id', $offerVoucher->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevVoucherId = OfferVoucher::where('id', '>', $offerVoucher->id)->min('id');
        $nextVoucherId = OfferVoucher::where('id', '<', $offerVoucher->id)->max('id');

        return view('offer-vouchers.show', [
            'offerVoucher' => $offerVoucher,
            'movements' => $movements, 'comments' => $comments, 'attachments' => $attachments, 'activity' => $activity,
            'prevVoucherId' => $prevVoucherId, 'nextVoucherId' => $nextVoucherId,
            'cardPrintItemIds' => $this->cardPrintItemIds($offerVoucher->lines),
            'canEditPosted' => $offerVoucher->status === 'posted'
                && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'posted')
                && $offerVoucher->journal_entry_id
                && ! $offerVoucher->lines->contains(fn ($line) => $line->line_type === 'weight_pool')
                && app(PagePermissionService::class)->allows(current_employee(), 'offer_vouchers', 'edit'),
        ]);
    }

    /** تعليق على السند (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل السند. */
    public function addComment(Request $request, OfferVoucher $offerVoucher)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $offerVoucher->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $offerVoucher, 'تعليق على سند العرض '.$offerVoucher->voucher_no);

        return redirect(route('offer-vouchers.show', $offerVoucher).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالسند (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, OfferVoucher $offerVoucher)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/offer-vouchers/'.$offerVoucher->id, \App\Models\DocumentAttachment::DISK);
        $offerVoucher->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $offerVoucher, 'إرفاق ملف بسند العرض '.$offerVoucher->voucher_no);

        return redirect(route('offer-vouchers.show', $offerVoucher).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(OfferVoucher $offerVoucher, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === OfferVoucher::class && (int) $attachment->document_id === $offerVoucher->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(OfferVoucher $offerVoucher, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === OfferVoucher::class && (int) $attachment->document_id === $offerVoucher->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $offerVoucher, 'حذف مرفق من سند العرض '.$offerVoucher->voucher_no);

        return redirect()->route('offer-vouchers.show', $offerVoucher)->with('status', 'حُذف المرفق.');
    }

    public function print(OfferVoucher $offerVoucher)
    {
        $offerVoucher->load(['customer', 'supplier', 'lines.category', 'lines.jewelryItem', 'lines.images', 'lines.variantValues.definition']);

        $template = PrintTemplate::resolveForType('offer_voucher');
        $config = PrintTemplateController::mergeConfigFor('offer_voucher', $template->config ?? []);
        $setting = Setting::current();
        $party = $offerVoucher->customer ?: $offerVoucher->supplier;

        $summary = new PrintSummary(
            docNo: $offerVoucher->voucher_no,
            docDate: $offerVoucher->voucher_date,
            status: $offerVoucher->status,
            partyName: $offerVoucher->partyName(),
            subtotal: (float) $offerVoucher->subtotal,
            tax: 0,
            total: (float) $offerVoucher->subtotal,
            notes: $offerVoucher->notes,
            partyPhone: $party?->phone,
            partyAddress: $party?->address,
            partyTaxNumber: $party?->tax_number,
            partyCommercialRegister: $party?->commercial_register,
            partyCode: $party?->number,
            partyIsSupplier: $party instanceof \App\Models\Supplier,
        );

        $lines = $offerVoucher->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem ?: $line,
            unitPrice: (float) $line->cost,
            lineTotal: (float) $line->cost,
        ));

        $title = 'سند عرض';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.offer-voucher', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(OfferVoucher $offerVoucher, PurchaseDocumentPostingService $service)
    {
        try {
            $service->postOfferVoucher($offerVoucher);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('offer-vouchers.show', $offerVoucher)->with('status', 'تم ترحيل سند العرض وإضافة القطع للمخزون.');
    }

    public function cancel(OfferVoucher $offerVoucher)
    {
        $this->ensureDraft($offerVoucher);

        $offerVoucher->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء سند العرض.');
    }

    private function ensureDraft(OfferVoucher $offerVoucher): void
    {
        abort_if($offerVoucher->status !== 'draft', 422, 'لا يمكن التعديل على سند مُرحّل.');
    }

    private function formData(): array
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        return [
            'customers' => Customer::orderBy('name')->get(['id', 'number', 'name']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'number', 'name']),
            'categories' => ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'warehouses' => Warehouse::where('type', 'offer')
                ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
                ->orderBy('name')
                ->get(),
            'variantDefinitions' => ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get(),
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
            'variantPrices' => VariantPrice::pluck('price', 'variant_definition_id'),
        ];
    }

    /** يضيف إلى بيانات العرض أسطر الصفحة بصيغة JS (واجهة V2: old()/استيراد). */
    private function withClientLines(array $data): array
    {
        $data['initialLines'] = isset($data['existingLines'])
            ? collect($data['existingLines'])->map(fn ($line) => $this->lineToClient($line) + (! empty($data['withLineIds']) && ! empty($line->id)
                ? ['id' => $line->id, 'lock' => (($data['lockedLineReasons'] ?? [])[$line->id] ?? null), 'psLock' => in_array($line->id, $data['lockedProfitShareLines'] ?? [], true)]
                : []))->values()->all()
            : [];

        return $data;
    }

    /** سطر (stdClass من old()/الاستيراد) إلى الصيغة التي تستهلكها واجهة الإنشاء V2. */
    private function lineToClient(object $line): array
    {
        $isPool = ($line->line_type ?? 'serialized') === 'weight_pool';
        $num = fn ($v) => $v === null || $v === '' ? 0 : (float) $v;

        return [
            't' => $isPool ? 'pool' : 'item',
            'cat' => (string) ($line->category_id ?? ''),
            'name' => (string) ($line->name ?? ''),
            'karat' => (string) ($line->karat ?? ''),
            'w' => $num($line->weight_g ?? null),
            'cost' => $num($line->cost ?? null),
            'add' => $num($line->additional_cost ?? null),
            'sell' => $num($line->sell_price ?? null),
            'card' => $num($line->card_price ?? null),
            'wh' => (string) ($line->warehouse_id ?? ''),
            'cond' => ($line->condition ?? 'used') === 'new' ? 'new' : 'used',
            'extra' => (string) ($line->extra_number ?? ''),
            'model' => (string) ($line->model_number ?? ''),
            'desc' => (string) ($line->description ?? ''),
            'ps' => ! empty($line->profit_share_enabled),
            'psp' => $line->profit_share_percent === null || $line->profit_share_percent === '' ? '' : (string) $line->profit_share_percent,
            'vars' => collect($line->variantValues ?? [])->map(fn ($v) => [
                'd' => (string) (is_array($v) ? ($v['variant_definition_id'] ?? '') : ($v->variant_definition_id ?? '')),
                'v' => (string) (is_array($v) ? ($v['value'] ?? '') : ($v->value ?? '')),
            ])->values()->all(),
            'imgs' => collect($line->images ?? [])->map(fn ($img) => ['id' => $img->id, 'src' => Storage::url($img->path)])->values()->all(),
            'pend' => $line->_pending_image_path ?? null,
            'pendSrc' => ! empty($line->_pending_image_path) ? Storage::url($line->_pending_image_path) : null,
            'vimgs' => [],
            'err' => array_values((array) ($line->_import_errors ?? [])),
        ];
    }

    private function importRowToLineObject(array $row, ?int $defaultWarehouseId): object
    {
        return (object) [
            'category_id' => $row['category_id'],
            'category' => $row['category_id'] ? (object) ['name' => $row['category_text']] : null,
            'line_type' => 'serialized',
            'name' => $row['name'],
            'extra_number' => $row['extra_number'],
            'model_number' => $row['model_number'],
            'warehouse_id' => $defaultWarehouseId,
            'karat' => $row['karat'],
            'weight_g' => $row['weight_g'],
            'cost' => $row['cost'],
            'additional_cost' => $row['additional_cost'],
            'sell_price' => $row['sell_price'],
            'card_price' => $row['card_price'],
            'profit_share_enabled' => $row['profit_share_percent'] !== null,
            'profit_share_percent' => $row['profit_share_percent'],
            'condition' => $row['condition'],
            'description' => $row['description'],
            'variantValues' => collect($row['variants'])->map(fn ($v) => (object) $v),
            'images' => collect(),
            '_import_errors' => $row['errors'],
            '_pending_image_path' => $row['image_path'],
        ];
    }

    /**
     * يعيد بناء سطور السند من `old('lines')` بعد فشل تحقّق عند الحفظ — بدونها تختفي كل القطع
     * (خصوصًا المستوردة من إكسل بأعداد كبيرة) وترجع الصفحة لسطر واحد فارغ فقط.
     */
    private function oldLinesToLineObjects(): Collection
    {
        $categoryNames = ProductCategory::pluck('name', 'id');
        $errorMessages = session('errors')?->getBag('default')->getMessages() ?? [];

        return collect(old('lines', []))->map(function ($line, $li) use ($categoryNames, $errorMessages) {
            $lineErrors = [];
            foreach ($errorMessages as $field => $messages) {
                if (str_starts_with($field, "lines.{$li}.")) {
                    $lineErrors = array_merge($lineErrors, $messages);
                }
            }

            $categoryId = $line['category_id'] ?? null;

            return (object) [
                'category_id' => $categoryId,
                'category' => $categoryId && $categoryNames->has($categoryId) ? (object) ['name' => $categoryNames[$categoryId]] : null,
                'line_type' => $line['line_type'] ?? 'serialized',
                'name' => $line['name'] ?? null,
                'extra_number' => $line['extra_number'] ?? null,
                'model_number' => $line['model_number'] ?? null,
                'warehouse_id' => $line['warehouse_id'] ?? null,
                'karat' => $line['karat'] ?? null,
                'weight_g' => $line['weight_g'] ?? null,
                'cost' => $line['cost'] ?? null,
                'additional_cost' => $line['additional_cost'] ?? null,
                'sell_price' => $line['sell_price'] ?? null,
                'card_price' => $line['card_price'] ?? null,
                'profit_share_enabled' => (bool) ($line['profit_share_enabled'] ?? false),
                'profit_share_percent' => $line['profit_share_percent'] ?? null,
                'condition' => $line['condition'] ?? 'new',
                'description' => $line['description'] ?? null,
                'variantValues' => collect($line['variants'] ?? [])->map(fn ($v) => (object) [
                    'variant_definition_id' => $v['variant_definition_id'] ?? null,
                    'value' => $v['value'] ?? null,
                ]),
                'images' => collect(),
                '_import_errors' => $lineErrors,
                '_pending_image_path' => $line['pending_image_path'] ?? null,
            ];
        })->values();
    }

    private function validated(Request $request, ?OfferVoucher $voucher = null): array
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer', TenantRule::exists($request->input('party_type') === 'customer' ? 'customers' : 'suppliers')],
            'voucher_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'post_immediately' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1'],
            // تصحيح سند مُرحّل يطابق الأسطر بمعرّفاتها بدل إعادة إنشائها. تبعية كل معرّف لهذا
            // السند تحديدًا تُتحقق بالخدمة (PurchaseDocumentPostingService) لا هنا.
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.line_type' => ['nullable', Rule::in(['serialized', 'weight_pool'])],
            'lines.*.category_id' => ['required', TenantRule::exists('product_categories')],
            'lines.*.name' => ['nullable', 'string', 'max:150'],
            'lines.*.extra_number' => ['nullable', 'string', 'max:50'],
            'lines.*.model_number' => ['nullable', 'string', 'max:50'],
            'lines.*.warehouse_id' => ['required', TenantRule::exists('warehouses')->where('type', 'offer')],
            'lines.*.karat' => ['nullable', 'string', 'max:20'],
            'lines.*.weight_g' => ['required', 'numeric', 'min:0'],
            'lines.*.cost' => ['required', 'numeric', 'min:0'],
            'lines.*.additional_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sell_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.card_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.profit_share_enabled' => ['nullable', 'boolean'],
            'lines.*.profit_share_percent' => ['nullable', 'required_if:lines.*.profit_share_enabled,1', 'numeric', 'min:0', 'max:100'],
            'lines.*.condition' => ['nullable', 'required_if:lines.*.line_type,serialized', 'in:new,used'],
            'lines.*.description' => ['nullable', 'string', 'max:2000'],
            'lines.*.variants' => ['nullable', 'array'],
            'lines.*.variants.*.variant_definition_id' => ['nullable', TenantRule::exists('product_variant_definitions')],
            'lines.*.variants.*.value' => ['nullable', 'string', 'max:100'],
            'lines.*.images.*' => ['nullable', 'image', 'max:5120'],
            'lines.*.keep_image_ids' => ['nullable', 'array'],
            'lines.*.keep_image_ids.*' => ['integer', Rule::in(PurchaseLineRules::keepableImageIds($voucher))],
            'lines.*.pending_image_path' => ['nullable', 'string', 'regex:'.PurchaseLineRules::PENDING_IMAGE_PATH_REGEX],
        ], [
            'lines.*.keep_image_ids.*.in' => 'صورة غير تابعة لهذا السند.',
            'lines.*.pending_image_path.regex' => 'مسار صورة الاستيراد غير صالح.',
        ]);

        $weightPoolCategoryIds = null;
        foreach ($validated['lines'] as $li => &$line) {
            $line['line_type'] = $line['line_type'] ?? 'serialized';

            // "نصيب الربح" مفهوم خاص بالقطعة المفردة (يُحسب من ربحها الفعلي بعد بيعها) —
            // لا معنى له لسطر ذهب بالوزن (رصيد مجمّع بلا هوية قطعة). الحقل مخفي/معطّل بالواجهة
            // لهذا السطر أصلًا، لكن نصفّره هنا صراحة أيضًا بدل حفظ أي قيمة مُرسَلة بصمت
            // (راجع "فجوة الأمانة" بـgold_weight_pool_design_approved.md).
            $enabled = $line['line_type'] === 'serialized' && (bool) ($line['profit_share_enabled'] ?? false);
            $line['profit_share_percent'] = $enabled ? (float) $line['profit_share_percent'] : null;
            unset($line['profit_share_enabled']);

            // التطابق في الاتجاهين: سطر الوزن بتصنيف وزني فقط، والقطعة المفردة بتصنيف غير وزني
            // (وإلا تُنشأ قطعة مفردة داخل تصنيف رصيده بالوزن ولا يدخل رصيد الذهب).
            $weightPoolCategoryIds ??= ProductCategory::where('tracking_mode', 'weight_pool')->pluck('id');
            $isWeightCategory = $weightPoolCategoryIds->contains((int) $line['category_id']);
            if ($line['line_type'] === 'weight_pool' && ! $isWeightCategory) {
                throw ValidationException::withMessages([
                    "lines.$li.category_id" => 'التصنيف المختار ليس من نوع "ذهب بالوزن".',
                ]);
            }
            if ($line['line_type'] === 'serialized' && $isWeightCategory) {
                throw ValidationException::withMessages([
                    "lines.$li.category_id" => 'هذا التصنيف "ذهب بالوزن" — اختر نوع السطر "ذهب بالوزن" بدل القطعة المفردة.',
                ]);
            }
        }
        unset($line);

        // سند العرض دائمًا آجل — لا يدعم تسديد فوري (بعكس فاتورة الشراء)
        $validated['payment_timing'] = 'deferred';
        $validated['cash_account_id'] = null;

        return $validated;
    }

    /**
     * فجوة الأمانة (المرحلة 5 من ميزة "الذهب بالوزن"): مستودع الأمانة الواحد يقبل موردين/عملاء
     * مختلفين بحرية، ورصيد CategoryWeightBalance مفتاحه (تصنيف×مستودع) بدون بُعد "طرف" —
     * فاختلاط طرفين بنفس المستودع يفقد القدرة على معرفة أي جرام لمين. القرار المعتمد (راجع
     * gold_weight_pool_design_approved.md، قسم "فجوة الأمانة"): تنبيه غير مانع فقط، بدون قيد
     * تقني صارم أو FIFO — نفس فلسفة assertPricesNotBelowCost بـSalesInvoiceController.
     *
     * حركات الوزن (CategoryWeightMovement) تُنشأ فقط وقت ترحيل سند العرض (postOfferVoucher)
     * وليس وقت الحفظ كمسودة، فهذا الفحص يقارن بحركات سندات عرض أخرى مُرحّلة سابقًا (بنفس
     * التصنيف×المستودع) — نربط ref_id بسند العرض الأصلي ونقرأ party_type/customer_id/
     * supplier_id منه مباشرة (أدق من الاعتماد على نص party_name المخزّن بالحركة، لأنه عرضة
     * للتكرار أو تغيّر اسم الطرف لاحقًا).
     *
     * @return array<int, string>
     */
    private function assertNoPartyMixingWarning(array $validated): array
    {
        $warnings = [];
        $currentPartyType = $validated['party_type'];
        $currentPartyId = (int) $validated['party_id'];
        $checkedCombos = [];

        foreach ($validated['lines'] as $line) {
            if (($line['line_type'] ?? 'serialized') !== 'weight_pool') {
                continue;
            }

            $categoryId = (int) $line['category_id'];
            $warehouseId = (int) $line['warehouse_id'];
            $comboKey = $categoryId.':'.$warehouseId;
            if (isset($checkedCombos[$comboKey])) {
                continue;
            }
            $checkedCombos[$comboKey] = true;

            $refIds = CategoryWeightMovement::query()
                ->where('product_category_id', $categoryId)
                ->where('warehouse_id', $warehouseId)
                ->where('ref_type', 'offer_voucher')
                ->pluck('ref_id')
                ->unique();

            if ($refIds->isEmpty()) {
                continue;
            }

            $partyColumn = $currentPartyType === 'customer' ? 'customer_id' : 'supplier_id';

            $conflictingVoucher = OfferVoucher::query()
                ->whereKey($refIds)
                ->where(function ($q) use ($currentPartyType, $partyColumn, $currentPartyId) {
                    $q->where('party_type', '!=', $currentPartyType)
                        ->orWhere(fn ($q2) => $q2->where('party_type', $currentPartyType)
                            ->where($partyColumn, '!=', $currentPartyId));
                })
                ->first();

            if ($conflictingVoucher) {
                $category = ProductCategory::find($categoryId);
                $warehouse = Warehouse::find($warehouseId);
                $warnings[] = 'تنبيه: هذا المستودع "'.($warehouse->name ?? '').'" فيه أصلًا أمانة ذهب بالوزن (تصنيف "'.($category->name ?? '').'") من طرف آخر ('.$conflictingVoucher->partyName().') — يُفضَّل استخدام مستودع منفصل لكل مورد/عميل لتفادي اختلاط الأرصدة.';
            }
        }

        return $warnings;
    }

    private function syncLines(OfferVoucher $voucher, array $lines, Request $request): void
    {
        foreach ($lines as $i => $line) {
            $voucherLine = $voucher->lines()->create([
                'category_id' => $line['category_id'],
                'line_type' => $line['line_type'] ?? 'serialized',
                'name' => $line['name'] ?? null,
                'extra_number' => $line['extra_number'] ?? null,
                'model_number' => $line['model_number'] ?? null,
                'warehouse_id' => $line['warehouse_id'],
                'karat' => $line['karat'] ?? null,
                'weight_g' => $line['weight_g'] ?? null,
                'cost' => $line['cost'],
                'additional_cost' => $line['additional_cost'] ?? 0,
                'sell_price' => $line['sell_price'] ?? 0,
                'card_price' => $line['card_price'] ?? null,
                'profit_share_percent' => $line['profit_share_percent'] ?? null,
                'condition' => $line['condition'] ?? 'new',
                'description' => $line['description'] ?? null,
            ]);

            foreach ($line['variants'] ?? [] as $row) {
                if (empty($row['variant_definition_id']) || ! isset($row['value']) || $row['value'] === '' || (float) $row['value'] <= 0) {
                    continue;
                }
                $voucherLine->variantValues()->create([
                    'variant_definition_id' => $row['variant_definition_id'],
                    'value' => $row['value'],
                ]);
            }

            if (! empty($line['keep_image_ids'])) {
                LineImage::whereIn('id', $line['keep_image_ids'])->update([
                    'lineable_id' => $voucherLine->id,
                    'lineable_type' => $voucherLine->getMorphClass(),
                ]);
            }

            $order = (int) $voucherLine->images()->max('sort_order') + 1;

            if (! empty($line['pending_image_path']) && Storage::disk('public')->exists($line['pending_image_path'])) {
                $newPath = 'offer-voucher-lines/'.basename($line['pending_image_path']);
                Storage::disk('public')->move($line['pending_image_path'], $newPath);
                $voucherLine->images()->create(['path' => $newPath, 'sort_order' => $order++]);
            }

            foreach ($request->file("lines.$i.images", []) as $file) {
                $path = ImageCompressor::compressAndStoreUpload($file, 'offer-voucher-lines');
                $voucherLine->images()->create(['path' => $path, 'sort_order' => $order++]);
            }
        }
    }
}
