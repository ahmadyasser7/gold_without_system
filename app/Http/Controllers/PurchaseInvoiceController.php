<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JewelryItem;
use App\Models\LineImage;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherImage;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\VariantPrice;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\DailyClosingService;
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
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PurchaseInvoiceController extends Controller
{
    use \App\Http\Controllers\Concerns\ExplainsMissingSetup;

    /** صور سند الشراء المنسوخة للقرص العام بالطلب الحالي — تُحذف لو فشل الحفظ. */
    private array $copiedVoucherImagePaths = [];

    /** صور أسطر رُفعت خلال تصحيح فاتورة مُرحّلة — تُحذف لو تراجعت المعاملة. */
    private array $storedLineImagePaths = [];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $requestedIds = $request->query('invoices', []);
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

        // فلاتر واجهة V2 (من/إلى تاريخ الفاتورة + توقيت التسديد + حالة السداد + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $pay = in_array($request->query('pay'), ['immediate', 'deferred'], true) ? (string) $request->query('pay') : '';
        $ps = in_array($request->query('ps'), ['unpaid', 'partial', 'paid'], true) ? (string) $request->query('ps') : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $pay, $ps) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('walk_in_name', 'like', "%{$search}%")
                        ->orWhere('walk_in_phone', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('invoice_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('invoice_date', '<=', $dateTo);
            }
            if ($pay !== '') {
                $q->where('payment_timing', $pay);
            }
            // حالة السداد (مُرحّلة فقط) من الدفعات الفعلية، بنفس صيغة PurchaseInvoice::paymentSnapshot():
            // الفوري = مسدد دائمًا؛ الآجل بلا دفعات فعّالة ولا مرتجع مُرحّل = غير مسدد (SQL مباشر)؛
            // الآجل الذي له دفعات أو مرتجعات تُحسب حالته بالصيغة نفسها ثم يُفلتر بالمعرّفات (المرتجع يُحسب بمعادلة لا تُعبَّر بـSQL).
            if ($ps !== '') {
                $q->where('status', 'posted');
                if ($ps === 'unpaid') {
                    $q->where('payment_timing', '!=', 'immediate')
                        ->whereDoesntHave('payments', fn ($p) => $p->whereNull('canceled_at'))
                        ->whereDoesntHave('purchaseReturns', fn ($r) => $r->where('status', 'posted'));
                } else {
                    $ids = PurchaseInvoice::with('payments')
                        ->where('status', 'posted')->where('payment_timing', '!=', 'immediate')
                        ->where(fn ($w) => $w
                            ->whereHas('payments', fn ($p) => $p->whereNull('canceled_at'))
                            ->orWhereHas('purchaseReturns', fn ($r) => $r->where('status', 'posted')))
                        ->get()
                        ->filter(fn ($inv) => $inv->paymentSnapshot()[0] === $ps)
                        ->pluck('id')->all();
                    $q->where(function ($w) use ($ps, $ids) {
                        $w->whereIn('id', $ids);
                        if ($ps === 'paid') {
                            $w->orWhere('payment_timing', 'immediate');
                        }
                    });
                }
            }

            return $q;
        };

        $query = $applyFilters(PurchaseInvoice::with(['customer', 'supplier', 'purchaseVoucher:id,purchase_invoice_id,voucher_no', 'journalEntry:id,entry_no', 'payments:id,purchase_invoice_id,amount,canceled_at'])->withCount('lines'));

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $invoices = $query->paginate($per)->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والتاريخ والتسديد، لا الحالة نفسها).
        $statusCounts = $applyFilters(PurchaseInvoice::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')
            ->map(fn ($c) => (int) $c)->all();
        $statusCounts = [
            'draft' => $statusCounts['draft'] ?? 0,
            'posted' => $statusCounts['posted'] ?? 0,
            'canceled' => $statusCounts['canceled'] ?? 0,
        ];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'pay' => $pay, 'ps' => $ps, 'per' => $per];

        $selectedInvoices = $selectedIds->isNotEmpty()
            ? PurchaseInvoice::with(['customer', 'supplier'])->whereKey($selectedIds)->get()
                ->map(fn ($inv) => ['id' => $inv->id, 'number' => $inv->invoice_no, 'name' => $inv->partyName()])
            : collect();

        $summary = [
            'total' => PurchaseInvoice::count(),
            'draft' => PurchaseInvoice::where('status', 'draft')->count(),
            'posted_value' => (float) PurchaseInvoice::where('status', 'posted')->sum('total'),
        ];

        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();
        $warehouses = Warehouse::where('type', 'inventory')
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
            ->orderBy('name')
            ->get();

        return view('purchase-invoices.index', compact('invoices', 'search', 'status', 'sort', 'summary', 'selectedInvoices', 'warehouses', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $invoices = PurchaseInvoice::query()
            ->with(['customer', 'supplier'])
            ->where(function ($q) use ($term) {
                $q->where('invoice_no', 'like', "%{$term}%")
                    ->orWhere('walk_in_name', 'like', "%{$term}%")
                    ->orWhere('walk_in_phone', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($inv) => ['id' => $inv->id, 'number' => $inv->invoice_no, 'name' => $inv->partyName()]);

        return response()->json($invoices);
    }

    public function create(Request $request)
    {
        $data = $this->formData();

        if (old('lines')) {
            $data['existingLines'] = $this->oldLinesToLineObjects();
            if ($oldVoucherId = (int) old('purchase_voucher_id')) {
                $voucher = PurchaseVoucher::with(['customer', 'purchaseInvoice'])->find($oldVoucherId);

                // إرسال مزدوج: الطلب الأول أنشأ الفاتورة وربط السند، والثاني رُفض — لا نوهم الموظف بفشل الحفظ
                if ($voucher && ! $voucher->canCreatePurchaseInvoice()) {
                    return redirect()->route('purchase-vouchers.show', $voucher)
                        ->with('status', 'تم حفظ فاتورة الشراء '.$voucher->purchaseInvoice?->invoice_no.' من هذا السند.');
                }
                $data['fromVoucher'] = $voucher;
                $data['partyPrefill'] = $voucher ? $this->partyPrefillFromVoucher($voucher) : null;
            }

            return view('purchase-invoices.create', $this->withClientLines($data));
        }

        // «إنشاء فاتورة شراء» من سند شراء: الطرف والقطع وصورها معبّأة مسبقًا
        if ($request->filled('purchase_voucher')) {
            $voucher = PurchaseVoucher::with(['customer', 'purchaseInvoice', 'items.category', 'items.variantValues', 'items.images'])
                ->findOrFail((int) $request->query('purchase_voucher'));

            if (! $voucher->canCreatePurchaseInvoice()) {
                return redirect()->route('purchase-vouchers.show', $voucher)
                    ->with('error', 'هذا السند مرتبط بالفعل بفاتورة الشراء '.$voucher->purchaseInvoice?->invoice_no.'.');
            }

            // المستودع مرحلة مستقلة: يُختار بمودال صفحة السند ويصل بالرابط، ونتحقق منه هنا بالخادم ضمن
            // المستودعات المسموحة نفسها (لا نثق بإخفاء الحقل أو تعطيله بالواجهة — lessons #38).
            // سند قديم كل قطعه لها مستودع محفوظ يعمل بلا warehouse_id كما كان.
            $warehouseId = null;
            if ($request->filled('warehouse_id')) {
                $requested = filter_var($request->query('warehouse_id'), FILTER_VALIDATE_INT);
                $warehouseId = $requested === false ? null : $data['warehouses']->firstWhere('id', $requested)?->id;

                if ($warehouseId === null) {
                    return redirect()->route('purchase-vouchers.show', $voucher)
                        ->with('error', 'المستودع المحدد غير صالح — اختر مستودعًا من القائمة لإنشاء الفاتورة.');
                }
            } elseif ($voucher->items->contains(fn ($item) => ! $item->warehouse_id)) {
                return redirect()->route('purchase-vouchers.show', $voucher)
                    ->with('error', 'اختر المستودع أولًا لإنشاء الفاتورة.');
            }

            $data['fromVoucher'] = $voucher;
            $data['partyPrefill'] = $this->partyPrefillFromVoucher($voucher);
            $data['existingLines'] = $voucher->items->map(fn ($item) => $this->voucherItemToLineObject($item, $warehouseId));

            return view('purchase-invoices.create', $this->withClientLines($data));
        }

        $importPayload = session('purchase_invoice_import');
        session()->forget('purchase_invoice_import');

        if ($importPayload) {
            $data['importUnmatchedColumns'] = $importPayload['unmatched_columns'];
            $data['existingLines'] = collect($importPayload['rows'])->values()
                ->map(fn ($row) => $this->importRowToLineObject($row, $importPayload['warehouse_id'] ?? null));
        }

        return view('purchase-invoices.create', $this->withClientLines($data));
    }

    public function importTemplate(PurchaseLineExcelImportService $service)
    {
        $writer = new Xlsx($service->buildTemplate());

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-فاتورة-شراء.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, PurchaseLineExcelImportService $service)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', TenantRule::exists('warehouses')->where('type', 'inventory')],
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        $result = $service->parse($request->file('excel_file'));

        if (empty($result['rows'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.'], 422);
            }

            return back()->with('error', 'الملف لا يحتوي على أي صفوف صالحة للاستيراد.');
        }

        // واجهة V2: تُضاف الأسطر داخل الصفحة نفسها بلا إعادة تحميل (لا تُحفظ بالجلسة)، فلا يضيع ما أدخله الموظف
        if ($request->expectsJson()) {
            ActivityLogger::log('excel_import', null, 'استورد ملف إكسل لفاتورة شراء ('.count($result['rows']).' صف)', [
                'file_name' => $request->file('excel_file')->getClientOriginalName(),
                'rows_count' => count($result['rows']),
                'warehouse_id' => $validated['warehouse_id'],
            ]);

            return response()->json([
                'lines' => collect($result['rows'])->values()->map(fn ($row) => $this->lineToClient($this->importRowToLineObject($row, (int) $validated['warehouse_id'])))->all(),
                'unmatched_columns' => $result['unmatched_columns'],
            ]);
        }

        session([
            'purchase_invoice_import' => [
                'warehouse_id' => $validated['warehouse_id'],
                'rows' => $result['rows'],
                'unmatched_columns' => $result['unmatched_columns'],
            ],
        ]);

        ActivityLogger::log('excel_import', null, 'استورد ملف إكسل لفاتورة شراء ('.count($result['rows']).' صف)', [
            'file_name' => $request->file('excel_file')->getClientOriginalName(),
            'rows_count' => count($result['rows']),
            'warehouse_id' => $validated['warehouse_id'],
        ]);

        $errorCount = collect($result['rows'])->filter(fn ($r) => ! empty($r['errors']))->count();
        $statusMsg = 'تم رفع الملف: '.count($result['rows']).' صف. راجع القطع أدناه قبل الحفظ.';
        if ($errorCount > 0) {
            $statusMsg .= ' ('.$errorCount.' صف يحتاج تصحيح)';
        }

        return redirect()->route('purchase-invoices.create')->with('status', $statusMsg);
    }

    public function store(Request $request, PurchaseLineExcelImportService $importService, PurchaseDocumentPostingService $postingService)
    {
        $validated = $this->validated($request);
        [$subtotal, $taxAmount, $total] = $this->computeTotals($validated);

        try {
            $invoice = DB::transaction(function () use ($validated, $request, $subtotal, $taxAmount, $total) {
                $invoice = PurchaseInvoice::create([
                    'invoice_no' => PurchaseInvoice::nextNumber(),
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
                    'payment_method' => $validated['payment_method'] ?? null,
                    'tax_mode' => $validated['tax_mode'],
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total' => $total,
                    'notes' => $validated['notes'] ?? null,
                    'created_by_employee_id' => current_employee()?->id,
                ]);

                $this->syncLines($invoice, $validated['lines'], $request);

                if (! empty($validated['purchase_voucher_id'])) {
                    $this->linkPurchaseVoucher((int) $validated['purchase_voucher_id'], $invoice);
                }

                return $invoice;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($this->copiedVoucherImagePaths);

            throw $e;
        }

        $importService->cleanupTempDirs($validated['lines']);

        $afterSave = $request->boolean('print_after_save') ? 'purchase-invoices.print' : 'purchase-invoices.show';

        if (! empty($validated['post_immediately']) || \App\Support\DocumentEditFeatures::skipDraft('purchase_invoice')) {
            try {
                $postingService->postPurchaseInvoice($invoice->refresh());

                return $this->storeResponse($request, redirect()->route($afterSave, $invoice)->with('status', 'تم حفظ الفاتورة رقم '.$invoice->invoice_no.' وترحيلها مباشرة.'));
            } catch (ValidationException $e) {
                return $this->storeResponse($request, redirect()->route('purchase-invoices.show', $invoice)->with('error', 'تم حفظ الفاتورة كمسودة، لكن تعذّر ترحيلها تلقائيًا: '.collect($e->errors())->flatten()->first()));
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                return $this->storeResponse($request, redirect()->route('purchase-invoices.show', $invoice)->with('error', 'تم حفظ الفاتورة كمسودة، لكن لم تُرحَّل. '.$this->missingSetupMessage($e)));
            }
        }

        if ($request->boolean('print_after_save')) {
            return $this->storeResponse($request, redirect()->route('purchase-invoices.print', $invoice)->with('status', 'تم حفظ الفاتورة كمسودة رقم '.$invoice->invoice_no));
        }

        return $this->storeResponse($request, redirect()->route('purchase-invoices.show', $invoice)->with('status', 'تم حفظ الفاتورة كمسودة رقم '.$invoice->invoice_no));
    }

    /** واجهة V2 تحفظ بـfetch: النجاح يرجع JSON فيه وجهة التحويل (رسالة الحالة مُخزَّنة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا. غير ذلك يبقى التحويل العادي. */
    private function storeResponse(Request $request, \Illuminate\Http\RedirectResponse $redirect)
    {
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(PurchaseInvoice $purchaseInvoice, PurchaseDocumentPostingService $postingService)
    {
        if (! in_array($purchaseInvoice->status, ['draft', 'posted'], true)) {
            return redirect()->route('purchase-invoices.show', $purchaseInvoice);
        }

        if ($denial = \App\Support\DocumentEditFeatures::editDenial(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, (string) $purchaseInvoice->status)) {
            return redirect()->route('purchase-invoices.show', $purchaseInvoice)->with('error', $denial);
        }

        $isPosted = $purchaseInvoice->status === 'posted';

        // نفس شرط الخدمة: بلا قيد مرتبط لا يوجد ما يُعاد بناؤه — نمنع فتح الصفحة بدل ما يفشل
        // الحفظ بعد إدخال كل البيانات.
        if ($isPosted && ! $purchaseInvoice->journal_entry_id) {
            return redirect()->route('purchase-invoices.show', $purchaseInvoice)
                ->with('error', 'الفاتورة المُرحّلة بلا قيد محاسبي مرتبط — لا يمكن تصحيحها. راجع الحسابات أولًا.');
        }

        $purchaseInvoice->load(array_merge(
            ['lines.variantValues', 'lines.images', 'customer', 'supplier'],
            $isPosted ? ['lines.jewelryItem.purchaseInvoiceLine'] : [],
        ));

        // أسباب قفل الأسطر تُحسب دفعة واحدة باستعلام whereIn لكل جدول (لا استعلام لكل سطر:
        // فاتورة بـ150 سطرًا كانت تعني ~1800 استعلام على فتح الصفحة).
        $reasonsByItem = $isPosted
            ? JewelryItem::downstreamActivityReasonsFor($purchaseInvoice->lines->pluck('jewelry_item_id')->filter())
            : [];
        $lockedLineReasons = $isPosted
            ? $purchaseInvoice->lines
                ->mapWithKeys(fn ($line) => [$line->id => $reasonsByItem[$line->jewelry_item_id] ?? null])
                ->filter()
                ->all()
            : [];

        $headerLocks = $isPosted ? $postingService->postedPurchaseInvoiceHeaderLocks($purchaseInvoice) : ['return' => null, 'voucher' => null];

        return view('purchase-invoices.edit', $this->withClientLines(array_merge(
            [
                'invoice' => $purchaseInvoice,
                'existingLines' => $purchaseInvoice->lines,
                'withLineIds' => $isPosted,
                'lockExistingCategory' => $isPosted,
                'lockedLineReasons' => $lockedLineReasons,
                'lockParty' => (bool) ($headerLocks['return'] ?? $headerLocks['voucher']),
                'lockSettlement' => (bool) $headerLocks['return'],
                'headerLockNote' => $this->headerLockNote($headerLocks),
            ],
            $this->formData(),
        )));
    }

    /** نص واحد يشرح أي مستند جمّد أي جزء من الرأس — يطابق رسائل الخدمة. */
    private function headerLockNote(array $headerLocks): ?string
    {
        if ($headerLocks['return'] ?? null) {
            return 'مرتجع الشراء المُرحّل '.$headerLocks['return']->return_no.' بُني قيده على طرف هذه الفاتورة'
                .' وطريقة سدادها وصندوقها ووضع ضريبتها، فهي مقفلة. عدّل التاريخ أو بيانات الأسطر فقط.';
        }

        if ($headerLocks['voucher'] ?? null) {
            return 'الفاتورة مرتبطة بسند الشراء '.$headerLocks['voucher']->voucher_no
                .' الذي يوثّق هوية الطرف، فبيانات الطرف مقفلة.';
        }

        return null;
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice, PurchaseDocumentPostingService $postingService)
    {
        \App\Support\DocumentEditFeatures::abortUnlessEditable(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, (string) $purchaseInvoice->status);

        if ($purchaseInvoice->status === 'posted') {
            return $this->updatePosted($request, $purchaseInvoice, $postingService);
        }

        $this->ensureDraft($purchaseInvoice);

        $validated = $this->validated($request, $purchaseInvoice);
        [$subtotal, $taxAmount, $total] = $this->computeTotals($validated);

        DB::transaction(function () use ($purchaseInvoice, $validated, $request, $subtotal, $taxAmount, $total) {
            $purchaseInvoice->update([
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
                'payment_method' => $validated['payment_method'] ?? null,
                'tax_mode' => $validated['tax_mode'],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
            ]);

            $oldLineIds = $purchaseInvoice->lines()->pluck('id');
            $keepImageIds = collect($validated['lines'])->flatMap(fn ($l) => $l['keep_image_ids'] ?? [])->all();

            foreach ($purchaseInvoice->lines as $oldLine) {
                $oldLine->variantValues()->delete();
                $oldLine->images()->whereNotIn('id', $keepImageIds)->delete();
            }

            // syncLines يعيد ربط الصور المُبقاة (keep_image_ids) بالسطر الجديد قبل ما نحذف السطر القديم
            $this->syncLines($purchaseInvoice, $validated['lines'], $request);

            $purchaseInvoice->lines()->whereIn('id', $oldLineIds)->delete();
        });

        // «تخطي المسودة» (من المميزات): تُرحَّل بعد التعديل مباشرة؛ تعذّر الترحيل يُبقيها مسودة مع السبب.
        $skip = \App\Support\DocumentEditFeatures::postIfSkipping('purchase_invoice', fn () => $postingService->postPurchaseInvoice($purchaseInvoice->refresh()), fn ($e) => $this->missingSetupMessage($e));

        return $this->storeResponse($request, redirect()->route('purchase-invoices.show', $purchaseInvoice)->with(...match (true) {
            $skip === null => ['status', 'تم تحديث الفاتورة.'],
            $skip['posted'] => ['status', 'تم تحديث الفاتورة وترحيلها.'],
            default => ['error', 'تم حفظ التعديل والفاتورة ما زالت مسودة؛ تعذّر الترحيل: '.$skip['error']],
        }));
    }

    /**
     * تصحيح فاتورة مُرحّلة: الفاتورة تبقى مُرحّلة بنفس رقمها، ويُعاد بناء قيدها وأثرها على
     * المخزون داخل معاملة واحدة بـPurchaseDocumentPostingService. الصلاحية مفروضة من الخادم
     * عبر middleware `page-permission` (صفحة purchase_invoices، إجراء edit) على راوت update.
     */
    private function updatePosted(Request $request, PurchaseInvoice $purchaseInvoice, PurchaseDocumentPostingService $postingService)
    {
        $validated = $this->validated($request, $purchaseInvoice);
        [$validated['subtotal'], $validated['tax_amount'], $validated['total']] = $this->computeTotals($validated);

        $reason = trim((string) $request->input('correction_reason', ''));

        try {
            $postingService->updatePostedPurchaseInvoice(
                $purchaseInvoice,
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

        return $this->storeResponse($request, redirect()->route('purchase-invoices.show', $purchaseInvoice)
            ->with('status', 'تم تصحيح الفاتورة المُرحّلة '.$purchaseInvoice->invoice_no.' وإعادة بناء قيدها وأثرها على المخزون.'));
    }

    /**
     * مزامنة صور سطر داخل تصحيح فاتورة مُرحّلة — يملكها الكنترولر لأنها تحتاج ملفات الـRequest،
     * وتُستدعى من داخل معاملة الخدمة. السطر يحتفظ بمعرّفه، فالصور المُبقاة تبقى مربوطة كما هي
     * ولا تحتاج إعادة ربط مثل مسار المسودة.
     */
    private function syncPostedLineMedia($line, array $row, int $index, Request $request): void
    {
        $keepImageIds = array_map('intval', $row['keep_image_ids'] ?? []);

        $line->images()
            ->when($keepImageIds !== [], fn ($query) => $query->whereNotIn('id', $keepImageIds))
            ->delete();

        $order = (int) $line->images()->max('sort_order') + 1;

        foreach ($request->file("lines.$index.images", []) as $file) {
            $path = ImageCompressor::compressAndStoreUpload($file, 'purchase-invoice-lines');
            $this->storedLineImagePaths[] = $path;
            $line->images()->create(['path' => $path, 'sort_order' => $order++]);
        }
    }

    public function show(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice->load([
            'customer', 'supplier', 'cashAccount', 'createdBy',
            'lines.category', 'lines.warehouse', 'lines.jewelryItem', 'lines.images', 'lines.variantValues.definition',
            'journalEntry.lines.account', 'purchaseVoucher',
        ]);

        // بيانات إضافية لصفحة العرض V2 (الصفحة القديمة لا تستعملها): المرتجعات وحركات المخزون والتعليقات والمرفقات وسجل الأنشطة.
        $purchaseInvoice->load(['purchaseReturns.journalEntry.lines', 'purchaseReturns.lines', 'postedBy', 'canceledBy', 'purchaseVoucher']);
        // حركات المخزون: قطع (ItemMovement) + ذهب بالوزن (CategoryWeightMovement) كصفوف موحّدة [النوع، القطعة، المستودع، الكمية، التاريخ].
        $movements = \App\Models\ItemMovement::with('item.warehouse:id,name')
            ->where('ref_type', 'purchase_invoice')->where('ref_id', $purchaseInvoice->id)->get()
            ->map(fn ($m) => [
                'type' => $m->label(), 'name' => trim(($m->item?->name ?: '—').($m->item?->item_code ? ' · '.$m->item->item_code : '')),
                'warehouse' => $m->item?->warehouse?->name ?? '—', 'qty' => '+1', 'at' => $m->moved_at,
            ])
            ->concat(\App\Models\CategoryWeightMovement::with(['category:id,name', 'warehouse:id,name'])
                ->where('ref_type', 'purchase_invoice')->where('ref_id', $purchaseInvoice->id)->get()
                ->map(fn ($m) => [
                    'type' => $m->label(), 'name' => $m->category?->name ?? '—', 'warehouse' => $m->warehouse?->name ?? '—',
                    'qty' => ($m->direction() === 'out' ? '−' : '+').number_format((float) $m->weight_g, 3).' جم', 'at' => $m->moved_at,
                ]))
            ->sortBy('at')->values();
        // الدفعات (سندات صرف مربوطة بالفاتورة): تُحمَّل بعلاقة الفاتورة فتستعملها accessors المدفوع/المتبقي دون استعلامات إضافية.
        $purchaseInvoice->load(['payments' => fn ($q) => $q->orderBy('id'), 'payments.paymentVoucher.cashAccount:id,name', 'payments.createdBy:id,name', 'payments.canceledBy:id,name', 'payments.reversalReceiptVoucher:id,voucher_no']);
        $payments = $purchaseInvoice->payments;
        $canPay = $purchaseInvoice->status === 'posted' && ! $purchaseInvoice->isImmediate() && ! $purchaseInvoice->isCashCustomer()
            && in_array($purchaseInvoice->party_type, ['customer', 'supplier'], true)
            && current_employee_can_route('purchase-invoices.payments.store');
        $cashAccounts = $canPay ? app(\App\Services\EmployeeScopeService::class)->cashAccounts()->filter(fn ($a) => $a->ledger_account_id)->values() : collect();
        $nextPaymentNo = $canPay ? \App\Models\PaymentVoucher::nextNumber() : null;
        $comments = $purchaseInvoice->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $purchaseInvoice->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', PurchaseInvoice::class)->where('subject_id', $purchaseInvoice->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevInvoiceId = PurchaseInvoice::where('id', '>', $purchaseInvoice->id)->min('id');
        $nextInvoiceId = PurchaseInvoice::where('id', '<', $purchaseInvoice->id)->max('id');

        return view('purchase-invoices.show', [
            'purchaseInvoice' => $purchaseInvoice,
            'movements' => $movements, 'comments' => $comments, 'attachments' => $attachments, 'activity' => $activity,
            'payments' => $payments, 'canPay' => $canPay, 'cashAccounts' => $cashAccounts, 'nextPaymentNo' => $nextPaymentNo,
            'prevInvoiceId' => $prevInvoiceId, 'nextInvoiceId' => $nextInvoiceId,
            'cardPrintItemIds' => $this->cardPrintItemIds($purchaseInvoice->lines),
            'canEditPosted' => $purchaseInvoice->status === 'posted'
                && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'posted')
                && $purchaseInvoice->journal_entry_id
                && ! $purchaseInvoice->lines->contains(fn ($line) => $line->line_type === 'weight_pool')
                && $this->employeeCanEditInvoices(),
        ]);
    }

    /** تعليق على الفاتورة (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل الفاتورة. */
    public function addComment(Request $request, PurchaseInvoice $purchaseInvoice)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $purchaseInvoice->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $purchaseInvoice, 'تعليق على فاتورة الشراء '.$purchaseInvoice->invoice_no);

        return redirect(route('purchase-invoices.show', $purchaseInvoice).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالفاتورة (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, PurchaseInvoice $purchaseInvoice)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/purchase-invoices/'.$purchaseInvoice->id, \App\Models\DocumentAttachment::DISK);
        $purchaseInvoice->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $purchaseInvoice, 'إرفاق ملف بفاتورة الشراء '.$purchaseInvoice->invoice_no);

        return redirect(route('purchase-invoices.show', $purchaseInvoice).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(PurchaseInvoice $purchaseInvoice, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PurchaseInvoice::class && (int) $attachment->document_id === $purchaseInvoice->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(PurchaseInvoice $purchaseInvoice, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PurchaseInvoice::class && (int) $attachment->document_id === $purchaseInvoice->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $purchaseInvoice, 'حذف مرفق من فاتورة الشراء '.$purchaseInvoice->invoice_no);

        return redirect()->route('purchase-invoices.show', $purchaseInvoice)->with('status', 'حُذف المرفق.');
    }

    /**
     * للعرض فقط — الإنفاذ يبقى بـmiddleware `page-permission` على الراوت نفسه. القرار مشترك
     * مع الـmiddleware عبر PagePermissionService::allows() بلا تكرار منطق.
     */
    private function employeeCanEditInvoices(): bool
    {
        return app(PagePermissionService::class)->allows(current_employee(), 'purchase_invoices', 'edit');
    }

    public function print(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice->load(['customer', 'supplier', 'lines.category', 'lines.jewelryItem', 'lines.images', 'lines.variantValues.definition']);

        $template = PrintTemplate::resolveForType('purchase_invoice');
        $config = PrintTemplateController::mergeConfigFor('purchase_invoice', $template->config ?? []);
        $setting = Setting::current();
        $party = $purchaseInvoice->customer ?: $purchaseInvoice->supplier;

        $summary = new PrintSummary(
            docNo: $purchaseInvoice->invoice_no,
            docDate: $purchaseInvoice->invoice_date,
            status: $purchaseInvoice->status,
            partyName: $purchaseInvoice->partyName(),
            subtotal: (float) $purchaseInvoice->subtotal,
            tax: (float) $purchaseInvoice->tax_amount,
            total: (float) $purchaseInvoice->total,
            notes: $purchaseInvoice->notes,
            taxMode: $purchaseInvoice->tax_mode,
            partyPhone: $party?->phone,
            partyAddress: $party?->address,
            partyTaxNumber: $party?->tax_number,
            partyCommercialRegister: $party?->commercial_register,
            partyCode: $party?->number,
            partyIsSupplier: $party instanceof \App\Models\Supplier,
        );

        $lines = $purchaseInvoice->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem ?: $line,
            unitPrice: (float) $line->cost,
            lineTotal: (float) $line->cost,
        ));

        $title = 'فاتورة شراء';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.purchase-invoice', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(PurchaseInvoice $purchaseInvoice, PurchaseDocumentPostingService $service)
    {
        try {
            $service->postPurchaseInvoice($purchaseInvoice);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('purchase-invoices.show', $purchaseInvoice)->with('status', 'تم ترحيل الفاتورة وإضافة القطع للمخزون.');
    }

    public function cancel(PurchaseInvoice $purchaseInvoice)
    {
        $this->ensureDraft($purchaseInvoice);

        $purchaseInvoice->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء الفاتورة.');
    }

    private function ensureDraft(PurchaseInvoice $purchaseInvoice): void
    {
        abort_if($purchaseInvoice->status !== 'draft', 422, 'لا يمكن التعديل على فاتورة مُرحّلة.');
    }

    private function formData(): array
    {
        $scope = app(EmployeeScopeService::class);
        $allowedWarehouseIds = $scope->allowedWarehouseIds();

        return [
            'countries' => \App\Models\CountryRiskRating::orderBy('country_name_ar')->get(['id', 'country_name_ar']),
            'customers' => Customer::orderBy('name')->get(['id', 'number', 'name']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'number', 'name']),
            'categories' => ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'warehouses' => Warehouse::where('type', 'inventory')
                ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
                ->orderBy('name')
                ->get(),
            'variantDefinitions' => ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get(),
            'cashAccounts' => $scope->cashAccounts(),
            'paymentDefaults' => Setting::paymentDefaults($scope->cashAccounts()->pluck('id')),
            'variantPrices' => VariantPrice::pluck('price', 'variant_definition_id'),
        ];
    }

    /** يضيف إلى بيانات العرض أسطر الصفحة بصيغة JS (واجهة V2: old()/استيراد/سند شراء). */
    private function withClientLines(array $data): array
    {
        $data['initialLines'] = isset($data['existingLines'])
            ? collect($data['existingLines'])->map(fn ($line) => $this->lineToClient($line) + (! empty($data['withLineIds']) && ! empty($line->id)
                ? ['id' => $line->id, 'lock' => (($data['lockedLineReasons'] ?? [])[$line->id] ?? null)]
                : []))->values()->all()
            : [];

        return $data;
    }

    /** سطر (stdClass من old()/الاستيراد/السند) إلى الصيغة التي تستهلكها واجهة الإنشاء V2. */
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
            'purity' => (string) ($line->purity ?? ''),
            'color' => (string) ($line->color ?? ''),
            'cost' => $num($line->cost ?? null),
            'add' => $num($line->additional_cost ?? null),
            'sell' => $num($line->sell_price ?? null),
            'card' => $num($line->card_price ?? null),
            'wh' => (string) ($line->warehouse_id ?? ''),
            'cond' => ($line->condition ?? 'new') === 'used' ? 'used' : 'new',
            'extra' => (string) ($line->extra_number ?? ''),
            'model' => (string) ($line->model_number ?? ''),
            'desc' => (string) ($line->description ?? ''),
            'vars' => collect($line->variantValues ?? [])->map(fn ($v) => [
                'd' => (string) (is_array($v) ? ($v['variant_definition_id'] ?? '') : ($v->variant_definition_id ?? '')),
                'v' => (string) (is_array($v) ? ($v['value'] ?? '') : ($v->value ?? '')),
            ])->values()->all(),
            'imgs' => collect($line->images ?? [])->map(fn ($img) => ['id' => $img->id, 'src' => Storage::url($img->path)])->values()->all(),
            'pend' => $line->_pending_image_path ?? null,
            'pendSrc' => ! empty($line->_pending_image_path) ? Storage::url($line->_pending_image_path) : null,
            'vimgs' => collect($line->_voucher_images ?? [])->map(fn ($img) => [
                'id' => $img->id,
                'src' => route('purchase-vouchers.image', [$img->purchase_voucher_id, $img->id]),
            ])->values()->all(),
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
            'purity' => $row['purity'],
            'color' => $row['color'],
            'weight_g' => $row['weight_g'],
            'cost' => $row['cost'],
            'additional_cost' => $row['additional_cost'],
            'sell_price' => $row['sell_price'],
            'card_price' => $row['card_price'],
            'condition' => $row['condition'],
            'description' => $row['description'],
            'variantValues' => collect($row['variants'])->map(fn ($v) => (object) $v),
            'images' => collect(),
            '_import_errors' => $row['errors'],
            '_pending_image_path' => $row['image_path'],
        ];
    }

    /**
     * يعيد بناء سطور الفاتورة من `old('lines')` بعد فشل تحقّق عند الحفظ — بدونها تختفي كل القطع
     * (خصوصًا المستوردة من إكسل بأعداد كبيرة) وترجع الصفحة لسطر واحد فارغ فقط.
     */
    private function oldLinesToLineObjects(): Collection
    {
        $categoryNames = ProductCategory::pluck('name', 'id');
        $errorMessages = session('errors')?->getBag('default')->getMessages() ?? [];
        // سند حُذف بعد خطأ التحقق: لا نعيد صوره حتى لا تمنع الحفظ
        $voucherImages = old('purchase_voucher_id') && PurchaseVoucher::whereKey((int) old('purchase_voucher_id'))->exists()
            ? PurchaseVoucherImage::where('purchase_voucher_id', (int) old('purchase_voucher_id'))->where('kind', PurchaseVoucherImage::KIND_ITEM)->get()->keyBy('id')
            : collect();

        return collect(old('lines', []))->map(function ($line, $li) use ($categoryNames, $errorMessages, $voucherImages) {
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
                'purity' => $line['purity'] ?? null,
                'color' => $line['color'] ?? null,
                'weight_g' => $line['weight_g'] ?? null,
                'cost' => $line['cost'] ?? null,
                'additional_cost' => $line['additional_cost'] ?? null,
                'sell_price' => $line['sell_price'] ?? null,
                'card_price' => $line['card_price'] ?? null,
                'condition' => $line['condition'] ?? 'new',
                'description' => $line['description'] ?? null,
                'variantValues' => collect($line['variants'] ?? [])->map(fn ($v) => (object) [
                    'variant_definition_id' => $v['variant_definition_id'] ?? null,
                    'value' => $v['value'] ?? null,
                ]),
                'images' => collect(),
                '_import_errors' => $lineErrors,
                '_pending_image_path' => $line['pending_image_path'] ?? null,
                '_voucher_images' => $voucherImages->only(array_map('intval', $line['voucher_image_ids'] ?? []))->values(),
            ];
        })->values();
    }

    private function validated(Request $request, ?PurchaseInvoice $invoice = null): array
    {
        $request->merge([
            'lines' => $this->normalizeEnglishDigits($request->input('lines', [])),
            'walk_in_phone' => $this->normalizeEnglishDigits($request->input('walk_in_phone')),
            'walk_in_identity_number' => $this->normalizeEnglishDigits($request->input('walk_in_identity_number')),
        ]);

        // صور سند الشراء المسموح نقلها: صور قطع السند المحدد فقط (عند الإنشاء فقط)
        $voucherId = $invoice ? null : (int) $request->input('purchase_voucher_id');
        $voucherImageIds = $voucherId
            ? PurchaseVoucherImage::where('purchase_voucher_id', $voucherId)->where('kind', PurchaseVoucherImage::KIND_ITEM)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];

        $requireCashIdentity = $request->input('party_type') === 'cash_customer' && (! $invoice || $invoice->status === 'draft');

        $validated = $request->validate([
            'purchase_voucher_id' => $invoice ? ['prohibited'] : ['nullable', 'integer', TenantRule::exists('purchase_vouchers')->whereNull('deleted_at')],
            'lines.*.voucher_image_ids' => ['nullable', 'array'],
            'lines.*.voucher_image_ids.*' => ['integer', Rule::in($voucherImageIds)],
            'party_type' => ['required', 'in:customer,supplier,cash_customer'],
            'party_id' => ['nullable', 'integer', Rule::requiredIf(fn () => $request->input('party_type') !== 'cash_customer')],
            'walk_in_name' => ['nullable', 'string', 'max:150', 'required_if:party_type,cash_customer'],
            'walk_in_phone' => ['nullable', 'string', 'max:30'],
            // هوية العميل النقدي: الرقم والجنسية إلزاميان عند إنشاء فاتورة أو تعديل مسودة؛ الفواتير المُرحّلة القديمة لا تُلزَم بها
            'walk_in_identity_number' => ['nullable', 'string', 'max:50', Rule::requiredIf(fn () => $requireCashIdentity)],
            'walk_in_nationality_country_id' => ['nullable', 'integer', Rule::exists('country_risk_ratings', 'id'), Rule::requiredIf(fn () => $requireCashIdentity)],
            'walk_in_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'invoice_date' => ['required', 'date'],
            'payment_timing' => ['required', 'in:immediate,deferred'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts'), 'required_if:payment_timing,immediate'],
            'payment_method' => ['nullable', 'in:cash,transfer,card'],
            'tax_mode' => ['required', 'in:no_tax,vat_15,vat_15_inclusive'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'post_immediately' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1'],
            // تصحيح فاتورة مُرحّلة يطابق الأسطر بمعرّفاتها بدل إعادة إنشائها. تبعية كل معرّف
            // لهذه الفاتورة تحديدًا تُتحقق بالخدمة (PurchaseDocumentPostingService) لا هنا.
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.line_type' => ['nullable', Rule::in(['serialized', 'weight_pool'])],
            'lines.*.category_id' => ['required', TenantRule::exists('product_categories')],
            'lines.*.name' => ['nullable', 'string', 'max:150'],
            'lines.*.extra_number' => ['nullable', 'string', 'max:50'],
            'lines.*.model_number' => ['nullable', 'string', 'max:50'],
            'lines.*.warehouse_id' => ['required', TenantRule::exists('warehouses')->where('type', 'inventory')],
            'lines.*.karat' => ['nullable', 'string', 'max:20'],
            'lines.*.purity' => ['nullable', 'string', 'max:50'],
            'lines.*.color' => ['nullable', 'string', 'max:50'],
            'lines.*.weight_g' => ['required', 'numeric', 'min:0'],
            'lines.*.cost' => ['required', 'numeric', 'min:0'],
            'lines.*.additional_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sell_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.card_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.condition' => ['nullable', 'required_if:lines.*.line_type,serialized', 'in:new,used'],
            'lines.*.description' => ['nullable', 'string', 'max:2000'],
            'lines.*.variants' => ['nullable', 'array'],
            'lines.*.variants.*.variant_definition_id' => ['nullable', TenantRule::exists('product_variant_definitions')],
            'lines.*.variants.*.value' => ['nullable', 'string', 'max:100'],
            'lines.*.images.*' => ['nullable', 'image', 'max:5120'],
            'lines.*.keep_image_ids' => ['nullable', 'array'],
            'lines.*.keep_image_ids.*' => ['integer', Rule::in(PurchaseLineRules::keepableImageIds($invoice))],
            'lines.*.pending_image_path' => ['nullable', 'string', 'regex:'.PurchaseLineRules::PENDING_IMAGE_PATH_REGEX],
        ], [
            'lines.*.keep_image_ids.*.in' => 'صورة غير تابعة لهذه الفاتورة.',
            'lines.*.pending_image_path.regex' => 'مسار صورة الاستيراد غير صالح.',
        ]);

        if ($validated['party_type'] === 'cash_customer' && $validated['payment_timing'] !== 'immediate') {
            throw ValidationException::withMessages([
                'payment_timing' => 'الشراء من عميل نقدي يتطلب سدادًا فوريًا من الصندوق.',
            ]);
        }

        if ($validated['party_type'] === 'customer' && ! Customer::whereKey($validated['party_id'])->exists()) {
            throw ValidationException::withMessages(['party_id' => 'العميل المحدد غير موجود.']);
        }

        if ($validated['party_type'] === 'supplier' && ! Supplier::whereKey($validated['party_id'])->exists()) {
            throw ValidationException::withMessages(['party_id' => 'المورد المحدد غير موجود.']);
        }

        if ($validated['payment_timing'] === 'immediate') {
            app(DailyClosingService::class)->assertDateOpen($validated['invoice_date'], 'invoice_date');
            // طريقة السداد (نقدًا/تحويل/بطاقة): إن لم تصل (نداء قديم) فنقدًا كما كان الافتراضي.
            $validated['payment_method'] = $validated['payment_method'] ?? 'cash';
        } else {
            $validated['payment_method'] = null; // الآجل بلا طريقة سداد
        }

        $weightPoolCategoryIds = null;
        foreach ($validated['lines'] as $li => &$line) {
            $line['line_type'] = $line['line_type'] ?? 'serialized';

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

        return $validated;
    }

    private function normalizeEnglishDigits(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->normalizeEnglishDigits($item), $value);
        }

        if (! is_string($value)) {
            return $value;
        }

        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    private function computeTotals(array $validated): array
    {
        $rawSum = round(collect($validated['lines'])->sum(fn ($l) => (float) $l['cost']), 2);

        return match ($validated['tax_mode']) {
            'vat_15' => [$rawSum, round($rawSum * 0.15, 2), round($rawSum * 1.15, 2)],
            'vat_15_inclusive' => [
                round($rawSum / 1.15, 2),
                round($rawSum - round($rawSum / 1.15, 2), 2),
                $rawSum,
            ],
            default => [$rawSum, 0.0, $rawSum],
        };
    }

    private function syncLines(PurchaseInvoice $invoice, array $lines, Request $request): void
    {
        foreach ($lines as $i => $line) {
            $invoiceLine = $invoice->lines()->create([
                'category_id' => $line['category_id'],
                'line_type' => $line['line_type'] ?? 'serialized',
                'name' => $line['name'] ?? null,
                'extra_number' => $line['extra_number'] ?? null,
                'model_number' => $line['model_number'] ?? null,
                'warehouse_id' => $line['warehouse_id'],
                'karat' => $line['karat'] ?? null,
                'purity' => $line['purity'] ?? null,
                'color' => $line['color'] ?? null,
                'weight_g' => $line['weight_g'] ?? null,
                'cost' => $line['cost'],
                'additional_cost' => $line['additional_cost'] ?? 0,
                'sell_price' => $line['sell_price'] ?? 0,
                'card_price' => $line['card_price'] ?? null,
                'condition' => $line['condition'] ?? 'new',
                'description' => $line['description'] ?? null,
            ]);

            foreach ($line['variants'] ?? [] as $row) {
                if (empty($row['variant_definition_id']) || ! isset($row['value']) || $row['value'] === '' || (float) $row['value'] <= 0) {
                    continue;
                }
                $invoiceLine->variantValues()->create([
                    'variant_definition_id' => $row['variant_definition_id'],
                    'value' => $row['value'],
                ]);
            }

            if (! empty($line['keep_image_ids'])) {
                LineImage::whereIn('id', $line['keep_image_ids'])->update([
                    'lineable_id' => $invoiceLine->id,
                    'lineable_type' => $invoiceLine->getMorphClass(),
                ]);
            }

            $order = (int) $invoiceLine->images()->max('sort_order') + 1;

            if (! empty($line['pending_image_path']) && Storage::disk('public')->exists($line['pending_image_path'])) {
                $newPath = 'purchase-invoice-lines/'.basename($line['pending_image_path']);
                Storage::disk('public')->move($line['pending_image_path'], $newPath);
                $invoiceLine->images()->create(['path' => $newPath, 'sort_order' => $order++]);
            }

            foreach ($request->file("lines.$i.images", []) as $file) {
                $path = ImageCompressor::compressAndStoreUpload($file, 'purchase-invoice-lines');
                $invoiceLine->images()->create(['path' => $path, 'sort_order' => $order++]);
            }

            // صور سند الشراء: نسخة للقرص العام (صور القطع بالمخزون عامة)، والأصل يبقى خاصًا بالسند
            if (! empty($line['voucher_image_ids'])) {
                $voucherImages = PurchaseVoucherImage::whereIn('id', $line['voucher_image_ids'])->where('kind', PurchaseVoucherImage::KIND_ITEM)->get();
                foreach ($voucherImages as $voucherImage) {
                    $content = Storage::disk(PurchaseVoucherImage::DISK)->get($voucherImage->path);
                    if ($content === null) {
                        continue;
                    }
                    $newPath = 'purchase-invoice-lines/'.Str::uuid().'.jpg';
                    Storage::disk('public')->put($newPath, $content);
                    $this->copiedVoucherImagePaths[] = $newPath;
                    $invoiceLine->images()->create(['path' => $newPath, 'sort_order' => $order++]);
                }
            }
        }
    }

    /**
     * يربط سند الشراء بالفاتورة ويقفله داخل نفس الـtransaction. الشرط ضمن جملة UPDATE نفسها
     * (غير مرتبط، أو مرتبط بفاتورة ملغاة) يمنع إنشاء فاتورتين من نفس السند حتى مع إرسال مزدوج.
     */
    private function linkPurchaseVoucher(int $voucherId, PurchaseInvoice $invoice): void
    {
        $linked = PurchaseVoucher::whereKey($voucherId)
            ->where(fn ($q) => $q->whereNull('purchase_invoice_id')
                ->orWhereHas('purchaseInvoice', fn ($i) => $i->where('status', 'canceled')))
            ->update(['purchase_invoice_id' => $invoice->id]);

        if (! $linked) {
            throw ValidationException::withMessages([
                'purchase_voucher_id' => 'سند الشراء مرتبط بالفعل بفاتورة شراء أخرى — لم تُحفظ هذه الفاتورة.',
            ]);
        }

        PurchaseVoucher::whereKey($voucherId)->whereNull('locked_at')->update([
            'locked_at' => now(),
            'locked_by_employee_id' => current_employee()?->id,
        ]);
    }

    private function partyPrefillFromVoucher(PurchaseVoucher $voucher): array
    {
        return [
            'type' => $voucher->isCash() ? 'cash_customer' : 'customer',
            'selected' => ! $voucher->isCash() && $voucher->customer
                ? ['id' => $voucher->customer->id, 'name' => $voucher->customer->name, 'number' => $voucher->customer->number, 'type' => 'customer']
                : null,
            'walk_in_name' => $voucher->isCash() ? $voucher->customer_name : null,
            'walk_in_phone' => $voucher->isCash() ? $voucher->customer_phone : null,
            'walk_in_identity_number' => $voucher->isCash() ? $voucher->customer_id_number : null,
            'walk_in_nationality_country_id' => $voucher->isCash() ? $voucher->customer_nationality_country_id : null,
            'walk_in_birth_date' => $voucher->isCash() ? $voucher->customer_birth_date?->format('Y-m-d') : null,
            'notes' => 'من سند الشراء '.$voucher->voucher_no,
        ];
    }

    /** $warehouseId المختار بمودال السند له الأولوية على المستودع المحفوظ بقطعة السند (سندات قديمة). */
    private function voucherItemToLineObject($item, ?int $warehouseId = null): object
    {
        return (object) [
            'category_id' => $item->category_id,
            'category' => $item->category,
            'name' => $item->name,
            'extra_number' => $item->extra_number,
            'model_number' => $item->model_number,
            'warehouse_id' => $warehouseId ?? $item->warehouse_id,
            'karat' => $item->karat,
            'purity' => $item->purity,
            'color' => $item->color,
            'weight_g' => $item->weight_g,
            'cost' => $item->cost,
            'additional_cost' => $item->additional_cost,
            'sell_price' => $item->sell_price,
            'card_price' => $item->card_price,
            'condition' => $item->condition ?: 'new',
            'description' => $item->description,
            'variantValues' => $item->variantValues,
            'images' => collect(),
            '_import_errors' => [],
            '_pending_image_path' => null,
            '_voucher_images' => $item->images,
        ];
    }
}
