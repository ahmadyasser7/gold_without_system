<?php

namespace App\Http\Controllers;

use App\Support\IdentityTypes;
use App\Models\CardType;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\CountryRiskRating;
use App\Models\Customer;
use App\Models\CustomerReservation;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Services\ActivityLogger;
use App\Services\CommissionService;
use App\Services\EmployeeScopeService;
use App\Services\GoldPriceService;
use App\Services\PriceQuoteService;
use App\Services\SaleLineExcelImportService;
use App\Services\SalesDocumentPostingService;
use App\Services\SanctionsScreeningService;
use App\Services\WalkInStructuringDetector;
use App\Support\DocumentEditFeatures;
use App\Support\NoStockWorkspace;
use App\Support\SalesLineTaxCalculator;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SalesInvoiceController extends Controller
{
    /** تسميات البطاقة الثابتة عند إلغاء تفعيل رسوم البطاقات (إعدادات → أنواع البطاقات). */
    public const CARD_LABELS = ['بطاقة', 'مدى', 'فيزا', 'ماستر كارد'];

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

        // فلاتر واجهة V2 (من/إلى تاريخ + طريقة الدفع + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $pay = in_array($request->query('pay'), ['cash', 'card', 'transfer', 'mixed', 'credit'], true) ? (string) $request->query('pay') : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $pay) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('invoice_no', 'like', "%{$search}%")
                        ->orWhere('walk_in_name', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('created_at', '<=', $dateTo);
            }
            if ($pay !== '') {
                $allocText = DB::connection($q->getModel()->getConnectionName())->getDriverName() === 'sqlite'
                    ? 'CAST(payment_allocations AS TEXT)' : 'CAST(payment_allocations AS CHAR)';
                $hasAlloc = fn ($w) => $w->whereNotNull('payment_allocations')->whereRaw("{$allocText} NOT IN ('[]', 'null', '')");
                $noAlloc = fn ($w) => $w->where(fn ($x) => $x->whereNull('payment_allocations')->orWhereRaw("{$allocText} IN ('[]', 'null', '')"));
                match ($pay) {
                    'mixed' => $q->where($hasAlloc),
                    'credit' => $q->where($noAlloc)->where(fn ($x) => $x->whereNull('payment_method')->orWhere('payment_method', '')),
                    default => $q->where($noAlloc)->where('payment_method', $pay),
                };
            }

            return $q;
        };

        $query = $applyFilters(SalesInvoice::with('customer')->withCount('lines'));
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $invoices = $query->paginate($per)->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والتاريخ والدفع، لا الحالة نفسها) + مجموع المُرحَّل في الصفحة الحالية.
        $statusCounts = $applyFilters(SalesInvoice::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')
            ->map(fn ($c) => (int) $c)->all();
        $statusCounts = [
            'draft' => $statusCounts['draft'] ?? 0,
            'posted' => $statusCounts['posted'] ?? 0,
            'canceled' => $statusCounts['canceled'] ?? 0,
        ];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'pay' => $pay, 'per' => $per];

        $selectedInvoices = $selectedIds->isNotEmpty()
            ? SalesInvoice::with('customer')->whereKey($selectedIds)->get()
                ->map(fn ($inv) => ['id' => $inv->id, 'number' => $inv->invoice_no, 'name' => $inv->partyName()])
            : collect();

        $summary = [
            'total' => SalesInvoice::count(),
            'draft' => SalesInvoice::where('status', 'draft')->count(),
            'posted_value' => (float) SalesInvoice::where('status', 'posted')->sum('total'),
        ];

        $warehouses = Warehouse::orderBy('name')->get();

        return view('sales-invoices.index', compact('invoices', 'search', 'status', 'sort', 'summary', 'selectedInvoices', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $invoices = SalesInvoice::query()
            ->with('customer')
            ->where(function ($q) use ($term) {
                $q->where('invoice_no', 'like', "%{$term}%")
                    ->orWhere('walk_in_name', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($inv) => ['id' => $inv->id, 'number' => $inv->invoice_no, 'name' => $inv->partyName()]);

        return response()->json($invoices);
    }

    /**
     * بيانات حجز عربون لربطه بفاتورة جديدة دون إعادة تحميل الصفحة (قراءة فقط). نفس شروط create?customer_reservation=
     * بالضبط: حجز نشط/جزئي الاسترداد، رصيد عربون متاح، وغير مرتبط بفاتورة مسودة/مرحّلة.
     */
    public function reservationData(CustomerReservation $reservation)
    {
        $reservation->load(['customer', 'jewelryItem.category', 'jewelryItem.images', 'jewelryItem.variantValues.definition']);
        abort_unless(in_array($reservation->status, ['active', 'partially_refunded'], true), 422, 'الحجز غير نشط ولا يمكن استخدام عربونه.');
        abort_if($reservation->remainingDeposit() <= 0, 422, 'لا يوجد رصيد عربون متاح لهذا الحجز.');
        abort_if($reservation->salesInvoice()->whereIn('status', ['draft', 'posted'])->exists(), 422, 'هذا الحجز مرتبط بفاتورة بيع بالفعل.');

        return response()->json([
            'id' => $reservation->id,
            'reservation_no' => $reservation->reservation_no,
            'customer' => $reservation->customer
                ? ['id' => $reservation->customer->id, 'number' => $reservation->customer->number, 'name' => $reservation->customer->name]
                : null,
            'walk_in_name' => $reservation->walk_in_name,
            'walk_in_phone' => $reservation->walk_in_phone,
            'agreed_price' => (float) $reservation->agreed_price,
            'deposit_applied' => (float) $reservation->remainingDeposit(),
            'expires_at' => optional($reservation->expires_at)->format('Y-m-d'),
            'item' => $this->initialItemForReservation($reservation),
        ]);
    }

    /**
     * معاينة القيد الآلي قبل الحفظ (V2) — محاكاة بحتة: لا حفظ ولا ترحيل ولا معاملات (لا يُكتب أي صف ولا يُستهلك رقم).
     * تمرّ بنفس مرحلة التحقق/الحساب للحفظ (buildInvoicePlan)، ثم تبني فاتورة وأسطرًا في الذاكرة فقط وتستدعي
     * SalesDocumentPostingService::previewSalesInvoiceEntry التي تستعمل نفس باني الأسطر الذي يستعمله الترحيل الفعلي.
     * رقم الفاتورة والقيد غير معيَّنين (يُعيَّنان عند الحفظ/الترحيل). تحتاج صلاحية الترحيل. أخطاء التحقق 422 JSON.
     */
    public function entryPreview(Request $request, SalesDocumentPostingService $posting)
    {
        abort_unless(current_employee_can_route('sales-invoices.post'), 403, 'معاينة القيد تحتاج صلاحية ترحيل الفواتير.');

        $request->merge(['post_after_save' => null, 'print_after_save' => null]);

        return \App\Support\DryRun::run(function () use ($request, $posting) {
            $plan = $this->buildInvoicePlan($request);
            ['validated' => $validated, 'items' => $items, 'lineAmounts' => $lineAmounts, 'reservation' => $reservation] = $plan;

            $invoice = new SalesInvoice($this->invoiceAttributes($plan) + ['invoice_no' => null, 'status' => 'draft']);
            $invoice->setRelation('customer', $invoice->customer_id ? Customer::find($invoice->customer_id) : null);
            $invoice->setRelation('cashAccount', $invoice->cash_account_id ? CashAccount::find($invoice->cash_account_id) : null);
            $invoice->setRelation('cardType', $invoice->card_type_id ? CardType::find($invoice->card_type_id) : null);
            $invoice->setRelation('customerReservation', $reservation);

            $items->load('offerVoucherLine.offerVoucher');
            $invoice->setRelation('lines', collect($validated['lines'])->map(function ($lineData, $index) use ($items, $lineAmounts, $invoice) {
                $line = new \App\Models\SalesInvoiceLine($this->lineCreateData($lineData, $items, $lineAmounts[$index]));
                $line->setRelation('salesInvoice', $invoice);
                if ($line->line_type === 'weight_pool') {
                    $line->setRelation('category', ProductCategory::find($line->product_category_id));
                    $line->setRelation('warehouse', Warehouse::find($line->warehouse_id));
                } else {
                    $line->setRelation('jewelryItem', $items->get($line->jewelry_item_id));
                }

                return $line;
            })->values());

            $raw = $posting->previewSalesInvoiceEntry($invoice, $reservation);

            $accounts = \App\Models\AccountingAccount::whereIn('id', collect($raw)->pluck('accounting_account_id')->filter())->get()->keyBy('id');
            $lines = collect($raw)->map(function ($l) use ($accounts) {
                $placeholder = (int) $l['accounting_account_id'] === SalesDocumentPostingService::PLACEHOLDER_ACCOUNT_ID;
                $account = $accounts->get($l['accounting_account_id']);

                return [
                    'code' => $account?->code,
                    'account' => $placeholder ? 'حساب العميل (يُنشأ تلقائيًا عند الترحيل)' : $account?->name_ar,
                    'account_id' => $placeholder ? null : (int) $l['accounting_account_id'],
                    'placeholder' => $placeholder,
                    'debit' => (float) ($l['debit'] ?? 0),
                    'credit' => (float) ($l['credit'] ?? 0),
                    'description' => $l['description'] ?? null,
                ];
            })->values();

            return response()->json([
                'description' => SalesDocumentPostingService::entryDescription('(رقمها يُحدَّد عند الحفظ)'),
                'invoice_no' => null,
                'lines' => $lines,
                'total_debit' => round($lines->sum('debit'), 2),
                'total_credit' => round($lines->sum('credit'), 2),
            ]);
        });
    }

    public function create(Request $request)
    {
        $data = $this->formData();

        $reservation = $request->filled('customer_reservation')
            ? CustomerReservation::with(['customer', 'jewelryItem.category', 'jewelryItem.images', 'jewelryItem.variantValues.definition'])
                ->whereIn('status', ['active', 'partially_refunded'])->findOrFail($request->integer('customer_reservation'))
            : null;
        if ($reservation) {
            abort_if($reservation->remainingDeposit() <= 0, 422, 'لا يوجد رصيد عربون متاح لهذا الحجز.');
            abort_if($reservation->salesInvoice()->whereIn('status', ['draft', 'posted'])->exists(), 422, 'هذا الحجز مرتبط بفاتورة بيع بالفعل.');
            $data['availableReservation'] = $reservation;
            $data['initialItems'] = [$this->initialItemForReservation($reservation)];
        }

        $importPayload = session('sales_invoice_import');
        session()->forget('sales_invoice_import');

        if ($importPayload && ! $reservation) {
            $data['initialItems'] = $importPayload['matched'];
        }

        return view('sales-invoices.create', $data);
    }

    public function importTemplate(Request $request, SaleLineExcelImportService $service)
    {
        $requestedType = (string) $request->query('identifier_type', '');
        $identifierType = array_key_exists($requestedType, SaleLineExcelImportService::IDENTIFIER_LABELS)
            ? $requestedType
            : 'item_code';

        $writer = new Xlsx($service->buildTemplate($identifierType));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'قالب-استيراد-فاتورة-بيع.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, SaleLineExcelImportService $service)
    {
        $validated = $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls'],
            'identifier_type' => ['required', 'in:item_code,extra_number'],
        ]);

        $result = $service->parse($request->file('excel_file'), $validated['identifier_type']);

        if (empty($result['matched'])) {
            return back()->with('error', 'الملف لا يحتوي على أي قطعة صالحة للبيع — تحقق من عمود المُعرِّف بالملف.');
        }

        session(['sales_invoice_import' => ['matched' => $result['matched']]]);

        ActivityLogger::log('excel_import', null, 'استورد ملف إكسل لفاتورة بيع ('.count($result['matched']).' قطعة)', [
            'file_name' => $request->file('excel_file')->getClientOriginalName(),
            'identifier_type' => $validated['identifier_type'],
            'matched_count' => count($result['matched']),
            'skipped_count' => count($result['skipped']),
        ]);

        $statusMsg = 'تم استيراد '.count($result['matched']).' قطعة من الملف وإضافتها أدناه — راجعها قبل الحفظ.';
        if (! empty($result['skipped'])) {
            $reasons = collect($result['skipped'])
                ->map(fn ($s) => 'صف '.$s['row'].' ("'.$s['identifier'].'"): '.$s['reason'])
                ->implode(' — ');
            $statusMsg = 'تم استيراد '.count($result['matched']).' قطعة، وتجاهل '.count($result['skipped']).' صف: '.$reasons;
        }

        return redirect()->route('sales-invoices.create')->with($result['skipped'] ? 'warning' : 'status', $statusMsg);
    }

    /**
     * مرحلة التحقق والحساب المشتركة بين الحفظ (store) ومعاينة القيد (entryPreview): قراءة فقط — لا تكتب شيئًا.
     * تُرجع كل ما يلزم لبناء الفاتورة وأسطرها بنفس القيم في الحالتين.
     *
     * @return array{validated: array, priceQuote: mixed, reservation: ?CustomerReservation, items: Collection, warnings: array, lineAmounts: Collection, subtotal: float, tax: float, total: float, depositApplied: float, payment: array}
     */
    private function buildInvoicePlan(Request $request): array
    {
        $validated = $this->validated($request);
        // تحويل من «عرض سعر»: خاصية يضبطها PriceQuoteController من الخادم فقط (ليست من مدخلات المتصفح).
        $priceQuote = $request->attributes->get('price_quote');
        $validated['lines'] = $this->keepAllowedQuoteLinks($validated['lines'], $priceQuote?->lines()->pluck('id') ?? collect());

        $reservation = $this->validateReservationSelection($validated);

        $itemIds = collect($validated['lines'])->where('line_type', 'serialized')->pluck('jewelry_item_id')->filter()->unique();
        $items = JewelryItem::whereIn('id', $itemIds)->get()->keyBy('id');
        foreach ($itemIds as $itemId) {
            $item = $items->get($itemId);
            abort_if(! $item, 422, 'إحدى القطع المختارة غير متوفرة للبيع حاليًا.');
            abort_if($item->status === 'store_reserved', 422, 'القطعة "'.$item->item_code.'" محجوزة حاليًا لعميل عبر المتجر الإلكتروني، ولا يمكن بيعها يدويًا الآن.');
            $reservedForThisInvoice = $reservation && (int) $reservation->jewelry_item_id === (int) $itemId;
            abort_if($item->status !== 'in_stock' && ! ($reservedForThisInvoice && $item->status === 'reserved'), 422, 'إحدى القطع المختارة غير متوفرة للبيع حاليًا.');
        }

        $warnings = $this->assertPricesNotBelowCost($validated['lines'], $items);

        $lineAmounts = collect($validated['lines'])->map(fn ($lineData) => $this->computeLineAmount($lineData, $items, $validated['tax_mode']));

        $subtotal = round($lineAmounts->sum('subtotal'), 2);
        $tax = round($lineAmounts->sum('tax'), 2);
        $total = round($lineAmounts->sum('total'), 2);
        if ($reservation && $total + 0.01 < $reservation->remainingDeposit()) {
            throw ValidationException::withMessages(['deposit_applied' => 'إجمالي الفاتورة أقل من رصيد العربون. استرد فرق العربون أولًا ثم أنشئ الفاتورة.']);
        }
        $depositApplied = $reservation ? $reservation->remainingDeposit() : 0;
        $payment = $this->resolvePayment($validated, round($total - $depositApplied, 2));

        return compact('validated', 'priceQuote', 'reservation', 'items', 'warnings', 'lineAmounts', 'subtotal', 'tax', 'total', 'depositApplied', 'payment');
    }

    /** حقول الفاتورة (بدون رقمها) كما تُحفظ — مصدر واحد للحفظ والمعاينة. */
    private function invoiceAttributes(array $plan): array
    {
        ['validated' => $validated, 'priceQuote' => $priceQuote, 'reservation' => $reservation, 'lineAmounts' => $lineAmounts, 'payment' => $payment] = $plan;

        return [
            'customer_id' => $validated['customer_type'] === 'registered' ? $validated['party_id'] : null,
            'walk_in_name' => $validated['customer_type'] === 'walk_in' ? $validated['walk_in_name'] : null,
            'walk_in_phone' => $validated['customer_type'] === 'walk_in' ? ($validated['walk_in_phone'] ?? null) : null,
            ...$this->walkInTaxData($validated),
            ...$this->walkInIdentityData($validated),
            'channel' => 'system',
            'seller_id' => current_employee()?->id,
            'source_type' => $priceQuote ? 'price_quote' : 'direct',
            'source_id' => $priceQuote?->id,
            'customer_reservation_id' => $reservation?->id,
            'tax_mode' => $this->invoiceTaxMode($validated['tax_mode'], $lineAmounts),
            'subtotal' => $plan['subtotal'],
            'tax' => $plan['tax'],
            'total' => $plan['total'],
            'deposit_applied' => $plan['depositApplied'],
            'payment_method' => $payment['payment_method'],
            'cash_account_id' => $payment['cash_account_id'],
            'card_type_id' => $payment['card_type_id'],
            'card_label' => $payment['card_label'],
            'payment_allocations' => $payment['payment_allocations'],
            'notes' => $validated['notes'] ?? null,
            'created_by_employee_id' => current_employee()?->id,
        ];
    }

    public function store(Request $request, WalkInStructuringDetector $structuringDetector, SanctionsScreeningService $screening)
    {
        $plan = $this->buildInvoicePlan($request);
        ['validated' => $validated, 'items' => $items, 'warnings' => $warnings, 'lineAmounts' => $lineAmounts] = $plan;

        $invoice = DB::transaction(function () use ($plan, $validated, $items, $lineAmounts) {
            app(PriceQuoteService::class)->assertInvoiceLines($validated['lines']);

            $invoice = SalesInvoice::create(['invoice_no' => SalesInvoice::nextNumber()] + $this->invoiceAttributes($plan));

            foreach ($validated['lines'] as $index => $lineData) {
                $invoice->lines()->create($this->lineCreateData($lineData, $items, $lineAmounts[$index]));
            }

            return $invoice;
        });

        if ($validated['customer_type'] === 'walk_in') {
            $warnings = array_merge($warnings, $this->structuringWarning($invoice, $structuringDetector));
            $this->screenWalkInIfExceedsThreshold($invoice, $request, $screening);
        }

        $response = redirect()->route('sales-invoices.show', $invoice)->with('status', 'تم حفظ فاتورة البيع كمسودة رقم '.$invoice->invoice_no);
        if ($warnings) {
            $response->with('warning', implode(' ', $warnings));
        }

        return $this->printAfterSave($request, $invoice, $this->postAfterSave($request, $invoice, $response));
    }

    /** «حفظ وطباعة» (V2): بعد الحفظ (والترحيل إن طُلب) يفتح صفحة الطباعة الحالية، وتبقى رسائل الحالة/التحذير للصفحة التالية. */
    private function printAfterSave(Request $request, SalesInvoice $invoice, \Illuminate\Http\RedirectResponse $response): \Illuminate\Http\RedirectResponse
    {
        if (! $request->boolean('print_after_save') || ! app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), 'sales-invoices.print')) {
            return $response;
        }
        session()->reflash();

        return redirect()->route('sales-invoices.print', $invoice->fresh());
    }

    public function edit(SalesInvoice $salesInvoice)
    {
        if ($salesInvoice->status !== 'draft') {
            return redirect()->route('sales-invoices.show', $salesInvoice);
        }

        $salesInvoice->load([
            'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.category', 'lines.warehouse',
        ]);

        $salesInvoice->load('customerReservation.customer');

        return view('sales-invoices.edit', array_merge(
            [
                'invoice' => $salesInvoice,
                'initialItems' => $this->initialItemsFor($salesInvoice),
                'initialWeightLines' => $this->initialWeightLinesFor($salesInvoice),
                'availableReservation' => $salesInvoice->customerReservation,
            ],
            $this->formData(),
        ));
    }

    public function update(Request $request, SalesInvoice $salesInvoice, WalkInStructuringDetector $structuringDetector, SanctionsScreeningService $screening)
    {
        $this->ensureDraft($salesInvoice);

        $validated = $this->validated($request);
        // ربط العرض يبقى فقط لأسطر كانت مرتبطة بهذه الفاتورة أصلًا.
        $validated['lines'] = $this->keepAllowedQuoteLinks($validated['lines'], $salesInvoice->lines()->whereNotNull('price_quote_line_id')->pluck('price_quote_line_id'));
        $validated['lines'] = $this->rescaleQuotedLines($validated['lines'], $salesInvoice);

        $reservation = $this->validateReservationSelection($validated, $salesInvoice);

        $itemIds = collect($validated['lines'])->where('line_type', 'serialized')->pluck('jewelry_item_id')->filter()->unique();
        $currentLineItemIds = $salesInvoice->lines()->pluck('jewelry_item_id');
        $items = JewelryItem::whereIn('id', $itemIds)->get()->keyBy('id');
        foreach ($itemIds as $itemId) {
            $item = $items->get($itemId);
            abort_if(! $item, 422, 'إحدى القطع المختارة غير متوفرة للبيع حاليًا.');
            $alreadyOnThisInvoice = $currentLineItemIds->contains($itemId);
            abort_if($item->status === 'store_reserved', 422, 'القطعة "'.$item->item_code.'" محجوزة حاليًا لعميل عبر المتجر الإلكتروني، ولا يمكن بيعها يدويًا الآن.');
            $reservedForThisInvoice = $reservation && (int) $reservation->jewelry_item_id === (int) $itemId;
            abort_if(! $alreadyOnThisInvoice && $item->status !== 'in_stock' && ! ($reservedForThisInvoice && $item->status === 'reserved'), 422, 'إحدى القطع المختارة غير متوفرة للبيع حاليًا.');
        }

        $warnings = $this->assertPricesNotBelowCost($validated['lines'], $items);

        $lineAmounts = collect($validated['lines'])->map(fn ($lineData) => $this->computeLineAmount($lineData, $items, $validated['tax_mode']));

        $subtotal = round($lineAmounts->sum('subtotal'), 2);
        $tax = round($lineAmounts->sum('tax'), 2);
        $total = round($lineAmounts->sum('total'), 2);
        if ($reservation && $total + 0.01 < $reservation->remainingDeposit()) {
            throw ValidationException::withMessages(['deposit_applied' => 'إجمالي الفاتورة أقل من رصيد العربون. استرد فرق العربون أولًا ثم حدّث الفاتورة.']);
        }
        $depositApplied = $reservation ? $reservation->remainingDeposit() : 0;
        $payment = $this->resolvePayment($validated, round($total - $depositApplied, 2));

        DB::transaction(function () use ($salesInvoice, $validated, $items, $subtotal, $tax, $total, $depositApplied, $lineAmounts, $payment, $reservation) {
            $salesInvoice->update([
                'customer_id' => $validated['customer_type'] === 'registered' ? $validated['party_id'] : null,
                'walk_in_name' => $validated['customer_type'] === 'walk_in' ? $validated['walk_in_name'] : null,
                'walk_in_phone' => $validated['customer_type'] === 'walk_in' ? ($validated['walk_in_phone'] ?? null) : null,
                ...$this->walkInTaxData($validated),
                ...$this->walkInIdentityData($validated),
                'tax_mode' => $this->invoiceTaxMode($validated['tax_mode'], $lineAmounts),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'customer_reservation_id' => $reservation?->id,
                'deposit_applied' => $depositApplied,
                'payment_method' => $payment['payment_method'],
                'cash_account_id' => $payment['cash_account_id'],
                'card_type_id' => $payment['card_type_id'],
                'card_label' => $payment['card_label'],
                'payment_allocations' => $payment['payment_allocations'],
                'notes' => $validated['notes'] ?? null,
            ]);

            app(PriceQuoteService::class)->assertInvoiceLines($validated['lines'], $salesInvoice->id);
            $salesInvoice->lines()->delete();

            foreach ($validated['lines'] as $index => $lineData) {
                $salesInvoice->lines()->create($this->lineCreateData($lineData, $items, $lineAmounts[$index]));
            }
        });

        if ($validated['customer_type'] === 'walk_in') {
            $warnings = array_merge($warnings, $this->structuringWarning($salesInvoice, $structuringDetector));
            $this->screenWalkInIfExceedsThreshold($salesInvoice, $request, $screening);
        }

        $response = redirect()->route('sales-invoices.show', $salesInvoice)->with('status', 'تم تحديث فاتورة البيع.');
        if ($warnings) {
            $response->with('warning', implode(' ', $warnings));
        }

        return $this->postAfterSave($request, $salesInvoice, $response);
    }

    public function show(SalesInvoice $salesInvoice)
    {
        $salesInvoice->load([
            'customer', 'seller', 'cashAccount', 'cardType', 'createdBy', 'quotation',
            'customerReservation',
            'lines.jewelryItem.category', 'lines.category', 'lines.warehouse', 'journalEntry.lines.account',
        ]);

        $splitCashAccountNames = collect($salesInvoice->payment_allocations ?? [])->isNotEmpty()
            ? CashAccount::whereIn('id', collect($salesInvoice->payment_allocations)->pluck('cash_account_id'))->pluck('name', 'id')
            : collect();

        $splitCardTypeNames = collect($salesInvoice->payment_allocations ?? [])->pluck('card_type_id')->filter()->isNotEmpty()
            ? CardType::whereIn('id', collect($salesInvoice->payment_allocations)->pluck('card_type_id')->filter())->pluck('name', 'id')
            : collect();

        // بيانات إضافية لصفحة العرض V2 (الصفحة القديمة لا تستعملها): المرتجعات وحركات المخزون والتعليقات والمرفقات وسجل الأنشطة.
        $postedBy = $salesInvoice->postedBy;
        $canceledBy = $salesInvoice->canceledBy;
        $returns = $salesInvoice->salesReturns()->with('lines')->orderByDesc('return_date')->orderByDesc('id')->get();
        $movements = \App\Models\ItemMovement::with('item:id,name,item_code')
            ->where('ref_type', 'sales_invoice')->where('ref_id', $salesInvoice->id)->orderBy('moved_at')->orderBy('id')->get();
        $comments = $salesInvoice->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $salesInvoice->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', SalesInvoice::class)->where('subject_id', $salesInvoice->id)
            ->orderByDesc('id')->limit(50)->get();

        // السابق = الأحدث رقمًا قبلها بالقائمة (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevInvoiceId = SalesInvoice::where('id', '>', $salesInvoice->id)->min('id');
        $nextInvoiceId = SalesInvoice::where('id', '<', $salesInvoice->id)->max('id');

        return view('sales-invoices.show', compact(
            'salesInvoice', 'splitCashAccountNames', 'splitCardTypeNames',
            'postedBy', 'canceledBy', 'returns', 'movements', 'comments', 'attachments', 'activity',
            'prevInvoiceId', 'nextInvoiceId',
        ));
    }

    /** تعليق على الفاتورة (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل الفاتورة. */
    public function addComment(Request $request, SalesInvoice $salesInvoice)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $salesInvoice->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $salesInvoice, 'تعليق على فاتورة البيع '.$salesInvoice->invoice_no);

        return redirect(route('sales-invoices.show', $salesInvoice).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالفاتورة (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, SalesInvoice $salesInvoice)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/sales-invoices/'.$salesInvoice->id, \App\Models\DocumentAttachment::DISK);
        $salesInvoice->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $salesInvoice, 'إرفاق ملف بفاتورة البيع '.$salesInvoice->invoice_no);

        return redirect(route('sales-invoices.show', $salesInvoice).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(SalesInvoice $salesInvoice, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === SalesInvoice::class && (int) $attachment->document_id === $salesInvoice->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(SalesInvoice $salesInvoice, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === SalesInvoice::class && (int) $attachment->document_id === $salesInvoice->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $salesInvoice, 'حذف مرفق من فاتورة البيع '.$salesInvoice->invoice_no);

        return redirect()->route('sales-invoices.show', $salesInvoice)->with('status', 'حُذف المرفق.');
    }

    /** قبل صدور رمز زاتكا (المرحلة الثانية) يُطبع رمز المرحلة الأولى القابل للمسح بدل الرمز النصي. */
    private function phaseOneQrDataUri(SalesInvoice $document): ?string
    {
        $payload = \App\Support\DocumentPhaseOneQr::payload(
            (int) $document->workspace_id,
            $document->posted_at ?? $document->created_at,
            (float) $document->total,
            (float) $document->tax,
        );

        return $payload ? PrintTemplateController::generateQrPayloadDataUri($payload) : null;
    }

    public function print(SalesInvoice $salesInvoice)
    {
        $salesInvoice->load([
            'customer.accountingAccount', 'customer.payableAccountingAccount', 'seller', 'createdBy', 'cashAccount', 'commissionEntries',
            'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.category', 'lines.warehouse',
        ]);

        $template = PrintTemplate::resolveForType('sales_invoice');
        $config = PrintTemplateController::mergeConfigFor('sales_invoice', $template->config ?? []);
        $setting = Setting::current();
        $document = $salesInvoice;
        // رمز المرحلة الثانية (زاتكا) إلزامي على الفاتورة المرسلة: يُطبع حتى لو أُخفي رمز القالب.
        if ($document->zatca_qr) {
            $config['show_qr_code'] = true;
        }
        $qrDataUri = $config['show_qr_code']
            ? ($document->zatca_qr
                ? PrintTemplateController::generateQrPayloadDataUri((string) $document->zatca_qr)
                : ($this->phaseOneQrDataUri($document)
                    ?? PrintTemplateController::generateQrDataUri($document->invoice_no, $document->partyName(), (float) $document->total)))
            : null;

        return view('print.sales-invoice', compact('document', 'config', 'setting', 'qrDataUri'));
    }

    /**
     * زر «حفظ وترحيل» في نافذة إتمام البيع (مساحات «وزن بدون مخزون» فقط): يرحّل الفاتورة بعد حفظها مباشرة.
     * إن تعذّر الترحيل (صندوق ناقص، نقص رصيد وزن...) تبقى مسودة ويُعرض السبب، ولا تضيع البيانات.
     */
    private function postAfterSave(Request $request, SalesInvoice $invoice, \Illuminate\Http\RedirectResponse $response): \Illuminate\Http\RedirectResponse
    {
        // قرار المالك 2026-12-22: «حفظ وترحيل» لكل المساحات (كان لمساحة «وزن بدون مخزون» فقط) بنفس منطق الترحيل والصلاحيات.
        if (! $request->boolean('post_after_save') && ($request->attributes->has('price_quote') || ! \App\Support\DocumentEditFeatures::skipDraft('sales_invoice'))) {
            return $response;
        }
        if (! app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), 'sales-invoices.post')) {
            return $response->with('warning', 'حُفظت كمسودة؛ ليست لديك صلاحية الترحيل.');
        }

        try {
            $posted = app(SalesDocumentPostingService::class)->postSalesInvoice($invoice->fresh());
        } catch (ValidationException $e) {
            return $response->with('warning', 'حُفظت كمسودة ولم تُرحَّل: '.collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $response->with('warning', 'حُفظت كمسودة ولم تُرحَّل. '.$this->missingSetupMessage($e));
        }
        app(CommissionService::class)->recordForInvoice($posted);

        return redirect()->route('sales-invoices.show', $posted)->with('status', 'تم حفظ فاتورة البيع وترحيلها رقم '.$posted->invoice_no);
    }

    /** رسالة مفهومة بدل صفحة 404 عندما ينقص الترحيلَ سجلٌّ أساسي (شجرة حسابات/صندوق/مستودع) في المساحة. */
    private function missingSetupMessage(\Illuminate\Database\Eloquent\ModelNotFoundException $e): string
    {
        return match (class_basename((string) $e->getModel())) {
            'AccountingAccount' => 'تعذّر الترحيل: شجرة الحسابات غير مُعدّة لهذه المساحة (حساب مطلوب غير موجود). أنشئ دليل الحسابات من المحاسبة ثم أعد المحاولة.',
            'CashAccount' => 'تعذّر الترحيل: الصندوق أو الحساب النقدي المختار غير موجود. اختر صندوقًا صحيحًا.',
            'Warehouse' => 'تعذّر الترحيل: المستودع غير موجود. راجع إعداد المستودعات.',
            default => 'تعذّر الترحيل: سجل مطلوب غير موجود ('.class_basename((string) $e->getModel()).'). راجع إعدادات المساحة.',
        };
    }

    public function post(SalesInvoice $salesInvoice, SalesDocumentPostingService $service, CommissionService $commissions)
    {
        try {
            $salesInvoice = $service->postSalesInvoice($salesInvoice);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        $commissions->recordForInvoice($salesInvoice);

        return redirect()->route('sales-invoices.show', $salesInvoice)->with('status', 'تم ترحيل فاتورة البيع.');
    }

    public function cancel(SalesInvoice $salesInvoice)
    {
        $this->ensureDraft($salesInvoice);

        $salesInvoice->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء الفاتورة.');
    }

    /**
     * "تحويل لعميل مسجّل" — المرحلة 3 من ميزة "سجل مخاطر العميل" (راجع
     * customer_risk_record_design_approved.md، القرار المعتمد رقم 3): يُنشئ سجل عميل جديد من
     * بيانات الزبون النقدي المُدخَلة أصلًا على هذه الفاتورة (بما فيها بيانات الهوية لو أُدخلت)،
     * ويربط **هذه الفاتورة فقط** بالعميل الجديد.
     *
     * حرج جدًا (قرار معتمد صراحة): يُسمح بهذا بغض النظر عن حالة ترحيل الفاتورة (draft أو
     * posted) — بدون أي قفل. لضمان عدم المساس بالقيد المحاسبي المُرحَّل: هذه الدالة **لا تستدعي
     * SalesDocumentPostingService إطلاقًا**، ولا تلمس journal_entry_id ولا أي AccountingJournalEntry
     * أو سطوره — التحديث الوحيد على الفاتورة نفسها هو عمود customer_id الوصفي (نوع العميل
     * "registered"/"walk_in" مُشتقّ بالكامل من كونه null أو لا، لا عمود مستقل بهذا المخطط).
     */
    public function convertToCustomer(SalesInvoice $salesInvoice)
    {
        abort_if($salesInvoice->customer_id !== null, 422, 'هذه الفاتورة مرتبطة بعميل مسجّل بالفعل.');
        abort_if(! $salesInvoice->walk_in_name, 422, 'لا توجد بيانات زبون نقدي على هذه الفاتورة لتحويلها.');

        $customer = DB::transaction(function () use ($salesInvoice) {
            $customer = Customer::create([
                'name' => $salesInvoice->walk_in_name,
                'phone' => $salesInvoice->walk_in_phone,
                'address' => $salesInvoice->walk_in_national_address,
                'tax_number' => $salesInvoice->walk_in_tax_number,
                'commercial_register' => $salesInvoice->walk_in_commercial_register,
                'identity_type' => $salesInvoice->walk_in_identity_type,
                'identity_number' => $salesInvoice->walk_in_identity_number,
                'nationality_country_id' => $salesInvoice->walk_in_nationality_country_id,
            ]);

            // التحديث الوحيد المسموح هنا: ربط party جديد على الفاتورة نفسها. ممنوع منعًا باتًا
            // إضافة أي حقل مالي/محاسبي لهذا التحديث — راجع تعليق الدالة أعلاه.
            $salesInvoice->update(['customer_id' => $customer->id]);

            return $customer;
        });

        return redirect()->route('customers.show', $customer)
            ->with('status', 'تم تحويل الزبون النقدي لعميل مسجّل ("'.$customer->name.'") وربط فاتورة البيع '.$salesInvoice->invoice_no.' به.');
    }

    /**
     * شاشة مراجعة "أنماط الزبائن النقديين المتكررة" — المرحلة 4 من ميزة "سجل مخاطر العميل"
     * (راجع customer_risk_record_design_approved.md). تعرض كل أنماط التكرار الحالية (3+ فواتير
     * نقدية بنفس الهاتف أو نفس رقم الهوية خلال آخر 30 يوم)، بدون أي فلترة إضافية.
     */
    public function walkInPatterns(WalkInStructuringDetector $structuringDetector)
    {
        $patterns = $structuringDetector->currentPatterns();

        return view('sales-invoices.walk-in-patterns', [
            'patterns' => $patterns,
            'windowDays' => WalkInStructuringDetector::WINDOW_DAYS,
            'threshold' => WalkInStructuringDetector::THRESHOLD,
        ]);
    }

    /**
     * تنبيه "تجزئة معاملات" غير مانع — المرحلة 4 من ميزة "سجل مخاطر العميل". يُستدعى بعد الحفظ
     * الناجح لفاتورة نقدية فقط (store()/update() أعلاه)، بنفس آلية التحذيرات غير المانعة
     * الموجودة فعليًا بـassertPricesNotBelowCost() (مصفوفة نصوص عربية تُدمج بـsession('warning')).
     * لا يمنع الحفظ إطلاقًا — مجرد إشارة داخلية.
     *
     * يُستدعى دائمًا بعد أن تكون بيانات الفاتورة (بما فيها هذه الفاتورة نفسها) محفوظة فعليًا
     * بقاعدة البيانات بقيمها النهائية — فتُحتسَب تلقائيًا ضمن نتيجة detect() دون حاجة لتمرير
     * excludeInvoiceId (ذاك مخصّص لاستخدام مستقبلي يستدعي الخدمة قبل الحفظ الفعلي).
     *
     * @return array<int, string>
     */
    private function structuringWarning(SalesInvoice $invoice, WalkInStructuringDetector $structuringDetector): array
    {
        $pattern = $structuringDetector->detect($invoice->walk_in_phone, $invoice->walk_in_identity_number);

        if (! $pattern) {
            return [];
        }

        return [
            'تنبيه: تكرر تسجيل '.$pattern['count'].' فواتير نقدية بنفس رقم الهاتف أو رقم الهوية خلال آخر '.$pattern['window_days'].
            ' يومًا (شاملة هذه الفاتورة) — قد يشير هذا لنمط "تجزئة معاملات" لتفادي تسجيل عميل رسمي أو تجاوز حد المعاملة النقدية. '.
            'راجع شاشة "أنماط الزبائن النقديين المتكررة" ضمن التقارير للتفاصيل.',
        ];
    }

    /**
     * فحص عقوبات تقريبي لزبون نقدي فوق حد المعاملة النقدية فقط — المرحلة 5 من ميزة "سجل
     * مخاطر العميل" (راجع customer_risk_record_design_approved.md). يُستدعى بعد الحفظ
     * الناجح، بنفس شرط تفعيل حقول الهوية أصلًا (exceedsCashThreshold()). لا يمنع الحفظ
     * إطلاقًا — راجع SanctionsScreeningService للتفاصيل (تطابق = "يحتاج مراجعة" فقط).
     */
    private function screenWalkInIfExceedsThreshold(SalesInvoice $invoice, Request $request, SanctionsScreeningService $screening): void
    {
        if (! $invoice->walk_in_name || ! $this->exceedsCashThreshold($request)) {
            return;
        }

        $screening->screenAndStore($invoice, $invoice->walk_in_name, $invoice->workspace_id);
    }

    private function ensureDraft(SalesInvoice $salesInvoice): void
    {
        abort_if($salesInvoice->status !== 'draft', 422, 'لا يمكن التعديل على فاتورة مُرحّلة.');
    }

    private function initialItemsFor(SalesInvoice $salesInvoice): array
    {
        // أسطر «الذهب بالوزن» لا قطعة مفردة لها (jewelry_item_id فارغ) وتُعرض بجدولها الخاص (initialWeightLinesFor):
        // معاملتها كقطعة كانت تسبب خطأ 500 عند فتح تعديل أي مسودة فيها سطر وزن.
        return $salesInvoice->lines->filter(fn ($line) => $line->line_type !== 'weight_pool' && $line->jewelryItem)->map(function ($line) {
            $item = $line->jewelryItem;
            $image = $item->images->first();

            return [
                'id' => $item->id,
                'warehouse_id' => $item->warehouse_id,
                'item_code' => $item->item_code,
                'name' => $item->name ?: optional($item->category)->name,
                'category' => optional($item->category)->name,
                'sell_price' => (float) $item->sell_price,
                'cost' => (float) $item->cost,
                'condition' => $item->condition,
                'card_price' => $item->card_price !== null ? (float) $item->card_price : null,
                'image' => $image ? Storage::url($image->path) : null,
                'extra_number' => $item->extra_number,
                'model_number' => $item->model_number,
                'karat' => $item->karat,
                'weight_g' => $item->weight_g ? number_format($item->weight_g, 3) : null,
                'variants' => $item->variantValues
                    ->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])
                    ->filter(fn ($v) => $v['label'])
                    ->values(),
                'unit_price' => (float) $line->unit_price,
            ];
        })->values()->all();
    }

    /**
     * المرحلة 3 (البيع) من ميزة "الذهب بالوزن": يبني أسطر الوزن الحالية لفاتورة قيد
     * التعديل، لتعبئة جدول "ذهب بالوزن" بالواجهة (نظير initialItemsFor لأسطر serialized).
     */
    private function initialWeightLinesFor(SalesInvoice $salesInvoice): array
    {
        return $salesInvoice->lines->where('line_type', 'weight_pool')->map(fn ($line) => [
            'key' => 'wp-existing-'.$line->id,
            'category_id' => $line->product_category_id,
            'category_name' => $line->category?->name,
            'karat' => $line->category?->karat,
            'warehouse_id' => $line->warehouse_id,
            'warehouse_name' => $line->warehouse?->name,
            'description' => $line->description,
            'weight_g' => (float) $line->weight_g,
            'stones_weight_g' => $line->stones_weight_g !== null ? (float) $line->stones_weight_g : null,
            'gold_price_per_gram' => (float) $line->gold_price_per_gram,
            'manufacturing_fee' => (float) $line->manufacturing_fee,
            'unit_price' => (float) $line->unit_price,
            'price_quote_line_id' => $line->price_quote_line_id,
        ])->values()->all();
    }

    /** @return array<int|string, array<string, int|null>> */
    private function warehousePaymentDefaults(Collection $allowedCashAccountIds, Collection $inventoryWarehouses): array
    {
        $pick = fn ($id) => $allowedCashAccountIds->contains($id) ? (int) $id : null;
        $byWarehouse = Warehouse::where('type', 'inventory')->get()->mapWithKeys(fn (Warehouse $warehouse) => [
            $warehouse->id => [
                'cash' => $pick($warehouse->default_cash_account_id),
                'transfer' => $pick($warehouse->default_transfer_account_id),
                'card' => $pick($warehouse->default_card_account_id),
            ],
        ])->all();

        $starterId = DocumentEditFeatures::defaultWeightWarehouseId()
            ?? ($inventoryWarehouses->count() === 1 ? (int) $inventoryWarehouses->first()->id : null);
        $starter = array_filter($byWarehouse[$starterId] ?? [], fn ($v) => $v !== null);

        return $byWarehouse + ['*' => array_merge(Setting::paymentDefaults($allowedCashAccountIds), $starter)];
    }

    private function formData(): array
    {
        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();
        $allowedCashAccountIds = $cashAccounts->pluck('id');
        $inventoryWarehouses = Warehouse::where('type', 'inventory')->orderBy('name')->get(['id', 'name']);

        return [
            'cashAccounts' => $cashAccounts,
            'cardFeesEnabled' => $cardFeesEnabled = (bool) Setting::current()->card_fees_enabled,
            'cardTypes' => $cardFeesEnabled ? CardType::where('is_active', true)->orderBy('name')->get() : collect(),
            'cardLabels' => self::CARD_LABELS,
            // مفتاح '*' = الافتراضي عند عدم تحديد مستودع بعد: افتراضيات «المستودع الافتراضي» (مستودع الذهب الافتراضي، أو المستودع
            // الوحيد) إن وُجدت، وإلا العامة لمساحة العمل (إعدادات → افتراضيات البيع). فيظهر الحساب الصحيح من فتح الفاتورة
            // قبل إضافة أي سطر، بدل «الصندوق الرئيسي» العام الذي تشاركه سندات القبض والصرف.
            'warehousePaymentDefaults' => $this->warehousePaymentDefaults($allowedCashAccountIds, $inventoryWarehouses),
            'availableReservations' => CustomerReservation::with(['customer', 'jewelryItem'])
                ->whereIn('status', ['active', 'partially_refunded'])
                ->whereDoesntHave('salesInvoice', fn ($q) => $q->whereIn('status', ['draft', 'posted']))
                ->orderBy('expires_at')
                ->limit(100)
                ->get(),
            // المرحلة 3 (البيع) من ميزة "الذهب بالوزن": تصنيفات weight_pool + مستودعات
            // المخزون + أرصدة الوزن الحالية (لعرضها كمساعدة بجانب كل خيار بالواجهة).
            'inventoryWarehouses' => $inventoryWarehouses,
            'weightPoolCategories' => ProductCategory::where('tracking_mode', 'weight_pool')
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'karat']),
            'weightPoolBalances' => CategoryWeightBalance::query()
                ->whereIn('warehouse_id', $inventoryWarehouses->pluck('id'))
                ->get(['product_category_id', 'warehouse_id', 'weight_grams'])
                ->map(fn ($b) => [
                    'category_id' => $b->product_category_id,
                    'warehouse_id' => $b->warehouse_id,
                    'weight_grams' => (float) $b->weight_grams,
                ])->values(),
            // المرحلة 3 من ميزة "سجل مخاطر العميل" (راجع customer_risk_record_design_approved.md):
            // حد المعاملة النقدية (null = الميزة معطّلة، لا تُظهر الواجهة أي حقل هوية) وقائمة
            // الدول لاختيار جنسية الزبون النقدي فوق الحد.
            'cashTransactionThreshold' => Setting::current()->cash_transaction_threshold,
            'countries' => CountryRiskRating::orderBy('country_name_ar')->get(['id', 'country_name_ar']),
        ];
    }

    private function validated(Request $request): array
    {
        // «وزن بدون مخزون»: المستودع ثابت يُعبَّأ من الخادم قبل التحقق، وما يرسله المتصفح يُتجاهل.
        $fixedWarehouseId = current_workspace_is_no_stock() ? NoStockWorkspace::ensureWarehouse()->id : null;
        if ($fixedWarehouseId !== null && is_array($request->input('lines'))) {
            $request->merge(['lines' => array_map(
                fn ($line) => is_array($line) ? array_merge($line, ['warehouse_id' => $fixedWarehouseId]) : $line,
                $request->input('lines'),
            )]);
        }

        $request->merge([
            'walk_in_phone' => $this->normalizeEnglishDigits($request->input('walk_in_phone')),
            'walk_in_tax_number' => $this->normalizeEnglishDigits($request->input('walk_in_tax_number')),
            'walk_in_commercial_register' => $this->normalizeEnglishDigits($request->input('walk_in_commercial_register')),
            'walk_in_has_tax_number' => $request->boolean('walk_in_has_tax_number'),
            'walk_in_identity_number' => $this->normalizeEnglishDigits($request->input('walk_in_identity_number')),
        ]);

        // المرحلة 3 من ميزة "سجل مخاطر العميل": تجاوز حد المعاملة النقدية يُحسب هنا مرة واحدة
        // بالكامل من جهة الخادم (Setting المخزَّن + تقدير إجمالي الفاتورة من بيانات الأسطر
        // الخام بنفس منطق SalesLineTaxCalculator) — لا يعتمد على أي حقل مخفي من الواجهة، ولا
        // يمكن تمريره أو تزويره من المتصفح. لو الحد فارغًا بالإعدادات يبقى false دائمًا (الميزة
        // معطّلة تلقائيًا). راجع customer_risk_record_design_approved.md.
        $exceedsCashThreshold = $this->exceedsCashThreshold($request);

        $validated = $request->validate([
            'customer_type' => ['required', 'in:registered,walk_in'],
            'party_id' => ['nullable', 'integer', TenantRule::exists('customers'), 'required_if:customer_type,registered'],
            'walk_in_name' => ['nullable', 'string', 'max:150', 'required_if:customer_type,walk_in'],
            'walk_in_phone' => ['nullable', 'string', 'max:30'],
            'walk_in_has_tax_number' => ['boolean'],
            'walk_in_national_address' => [
                'nullable', 'string', 'max:500',
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $request->boolean('walk_in_has_tax_number')),
            ],
            'walk_in_tax_number' => [
                'nullable', 'string', 'max:50',
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $request->boolean('walk_in_has_tax_number')),
            ],
            'walk_in_commercial_register' => [
                'nullable', 'string', 'max:50',
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $request->boolean('walk_in_has_tax_number')),
            ],
            'walk_in_identity_type' => [
                'nullable', IdentityTypes::rule(),
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $exceedsCashThreshold),
            ],
            'walk_in_identity_number' => [
                'nullable', 'string', 'max:50',
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $exceedsCashThreshold),
            ],
            'walk_in_nationality_country_id' => [
                'nullable', 'integer', Rule::exists('country_risk_ratings', 'id'),
                Rule::requiredIf(fn () => $request->input('customer_type') === 'walk_in' && $exceedsCashThreshold),
            ],
            'tax_mode' => ['required', 'in:none,exclusive,inclusive'],
            'customer_reservation_id' => ['nullable', 'integer', TenantRule::exists('customer_reservations')],
            'deposit_applied' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'in:single,split'],
            // طريقة الدفع إلزامية (قرار المالك 2026-12-30): نقدي/شبكة/تحويل/مختلط، أو «آجل» صريح (credit) للعميل المسجّل — لا حفظ بدون تحديد.
            'payment_method' => ['nullable', 'in:cash,transfer,card,credit', Rule::requiredIf(fn () => $request->input('payment_mode', 'single') !== 'split'
                // التحويل الداخلي من عرض سعر ينشئ مسودة قد تبقى بلا دفعة (لا صندوق افتراضي)؛ تُحدَّد عند تعديلها.
                && ! $request->attributes->has('price_quote'))],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts'), 'required_if:payment_method,cash,transfer,card'],
            'card_type_id' => ['nullable', TenantRule::exists('card_types')],
            'card_label' => ['nullable', Rule::in(self::CARD_LABELS)],
            'payment_splits' => ['nullable', 'array'],
            'payment_splits.*.method' => ['required_with:payment_splits', 'in:cash,transfer,card'],
            'payment_splits.*.cash_account_id' => ['required_with:payment_splits', TenantRule::exists('cash_accounts')],
            'payment_splits.*.card_type_id' => ['nullable', TenantRule::exists('card_types')],
            'payment_splits.*.card_label' => ['nullable', Rule::in(self::CARD_LABELS)],
            'payment_splits.*.amount' => ['required_with:payment_splits', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.line_type' => ['nullable', Rule::in(['serialized', 'weight_pool'])],
            'lines.*.jewelry_item_id' => ['nullable', 'integer', TenantRule::exists('jewelry_items'), 'required_if:lines.*.line_type,serialized'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0', 'required_if:lines.*.line_type,serialized'],
            'lines.*.product_category_id' => ['nullable', 'integer', TenantRule::exists('product_categories'), 'required_if:lines.*.line_type,weight_pool'],
            'lines.*.warehouse_id' => ['nullable', TenantRule::exists('warehouses')->where('type', 'inventory'), 'required_if:lines.*.line_type,weight_pool'],
            'lines.*.weight_g' => ['nullable', 'numeric', 'min:0.001', 'required_if:lines.*.line_type,weight_pool'],
            'lines.*.gold_price_per_gram' => ['nullable', 'numeric', 'min:0', 'required_if:lines.*.line_type,weight_pool'],
            'lines.*.manufacturing_fee' => ['nullable', 'numeric', 'min:0'],
            'lines.*.stones_weight_g' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.price_quote_line_id' => ['nullable', 'integer'],
        ], [
            'lines.required' => 'أضف قطعة واحدة على الأقل للفاتورة قبل الحفظ.',
            'lines.min' => 'أضف قطعة واحدة على الأقل للفاتورة قبل الحفظ.',
            'payment_method.required' => 'اختر طريقة الدفع: نقدي أو شبكة أو تحويل أو مختلط أو آجل.',
        ]);

        // نفس نمط PurchaseInvoiceController::validated(): تعبئة line_type الافتراضي (serialized
        // — كل الأسطر الحالية بدون هذا الحقل تبقى كما هي)، والتحقق أن تصنيف أي سطر weight_pool
        // فعلًا معلّم weight_pool (وإلا رسالة عربية واضحة بدل خطأ مبهم لاحقًا وقت الترحيل).
        $weightPoolCategoryIds = null;
        foreach ($validated['lines'] as $li => &$line) {
            if ($fixedWarehouseId !== null && ($line['line_type'] ?? 'serialized') !== 'weight_pool') {
                throw ValidationException::withMessages(["lines.$li.line_type" => 'مساحة «وزن بدون مخزون» تقبل أسطر الذهب بالوزن فقط.']);
            }

            if (! current_workspace_is_weight()) {
                unset($line['sale_price']);
            }
            $line['line_type'] = $line['line_type'] ?? 'serialized';

            if ($line['line_type'] === 'weight_pool') {
                $weightPoolCategoryIds ??= ProductCategory::where('tracking_mode', 'weight_pool')->pluck('id');
                if (! $weightPoolCategoryIds->contains((int) $line['product_category_id'])) {
                    throw ValidationException::withMessages([
                        "lines.$li.product_category_id" => 'التصنيف المختار ليس من نوع "ذهب بالوزن".',
                    ]);
                }

                if ($fixedWarehouseId === null && ! app(EmployeeScopeService::class)->canUseWarehouse((int) $line['warehouse_id'])) {
                    throw ValidationException::withMessages([
                        "lines.$li.warehouse_id" => 'هذا المستودع خارج نطاق صلاحياتك.',
                    ]);
                }

                // مساحة «وزن»: يُدخل المستخدم «سعر البيع» الإجمالي للسطر فقط، والخادم يستخرج منه تلقائيًا:
                // قيمة الذهب = الوزن × سعر جرام اليوم لعيار التصنيف، والمصنعية = سعر البيع − قيمة الذهب (ومنها مصنعية الجرام).
                // سعر البيع الأقل من قيمة الذهب يُقبل (التنبيه بالواجهة فقط) وتكون المصنعية صفرًا.
                if (current_workspace_is_weight() && ($line['sale_price'] ?? null) !== null && $line['sale_price'] !== '') {
                    $salePrice = round((float) $line['sale_price'], 2);
                    $rate = (float) ($line['gold_price_per_gram'] ?? 0);
                    if ($rate <= 0) {
                        $karat = (int) ProductCategory::whereKey((int) $line['product_category_id'])->value('karat');
                        $rate = (float) (app(GoldPriceService::class)->current()['prices'][$karat] ?? 0);
                    }
                    if ($rate <= 0) {
                        throw ValidationException::withMessages([
                            "lines.$li.gold_price_per_gram" => 'تعذّر جلب سعر الذهب اليومي لهذا العيار — أدخل سعر الجرام يدويًا في السطر.',
                        ]);
                    }
                    $goldValue = round((float) $line['weight_g'] * $rate, 2);
                    $line['sale_price'] = $salePrice;
                    $line['unit_price'] = $salePrice;
                    $line['gold_price_per_gram'] = $rate;
                    $line['manufacturing_fee'] = max(0.0, round($salePrice - $goldValue, 2));
                }
            }
        }
        unset($line);

        return $validated;
    }

    /** @param  Collection<int, mixed>  $allowed  معرّفات أسطر العروض المسموح ربط هذه الفاتورة بها */
    private function keepAllowedQuoteLinks(array $lines, Collection $allowed): array
    {
        $allowed = $allowed->map(fn ($id) => (int) $id);

        return array_map(function (array $line) use ($allowed) {
            if (isset($line['price_quote_line_id']) && ! $allowed->contains((int) $line['price_quote_line_id'])) {
                unset($line['price_quote_line_id']);
            }

            return $line;
        }, $lines);
    }

    /** سطر محوَّل من عرض سعر تغيّر وزنه ولم يُعدَّل سعره: يُعاد السعر بنسبة الوزن. */
    private function rescaleQuotedLines(array $lines, SalesInvoice $invoice): array
    {
        $current = $invoice->lines()->whereNotNull('price_quote_line_id')->get()->keyBy('price_quote_line_id');

        return array_map(function (array $line) use ($current) {
            $old = $current->get((int) ($line['price_quote_line_id'] ?? 0));
            if (! $old || (float) $old->weight_g <= 0 || ! isset($line['sale_price'])) {
                return $line;
            }

            $weight = round((float) $line['weight_g'], 3);
            if (abs($weight - (float) $old->weight_g) < 0.0005 || abs((float) $line['sale_price'] - (float) $old->unit_price) >= 0.005) {
                return $line;
            }

            $price = round((float) $old->unit_price * $weight / (float) $old->weight_g, 2);
            $line['sale_price'] = $line['unit_price'] = $price;
            $line['manufacturing_fee'] = max(0.0, round($price - round($weight * (float) $line['gold_price_per_gram'], 2), 2));

            return $line;
        }, $lines);
    }

    private function walkInTaxData(array $validated): array
    {
        $hasTaxNumber = $validated['customer_type'] === 'walk_in'
            && (bool) ($validated['walk_in_has_tax_number'] ?? false);

        return [
            'walk_in_has_tax_number' => $hasTaxNumber,
            'walk_in_national_address' => $hasTaxNumber ? $validated['walk_in_national_address'] : null,
            'walk_in_tax_number' => $hasTaxNumber ? $validated['walk_in_tax_number'] : null,
            'walk_in_commercial_register' => $hasTaxNumber ? $validated['walk_in_commercial_register'] : null,
        ];
    }

    /**
     * بيانات هوية الزبون النقدي فوق حد المعاملة النقدية — المرحلة 3 من ميزة "سجل مخاطر
     * العميل". تُحفظ فقط لو customer_type=walk_in (نفس نمط walkInTaxData() بالضبط)، وتبقى
     * null لو الميزة معطّلة أو المبلغ دون الحد (لا تُفرَض قيم فارغة على عميل مسجّل).
     */
    private function walkInIdentityData(array $validated): array
    {
        $isWalkIn = $validated['customer_type'] === 'walk_in';

        return [
            'walk_in_identity_type' => $isWalkIn ? ($validated['walk_in_identity_type'] ?? null) : null,
            'walk_in_identity_number' => $isWalkIn ? ($validated['walk_in_identity_number'] ?? null) : null,
            'walk_in_nationality_country_id' => $isWalkIn ? ($validated['walk_in_nationality_country_id'] ?? null) : null,
        ];
    }

    /**
     * تقدير إجمالي الفاتورة أثناء التحقق (قبل computeLineAmount() الفعلي بـstore()/update() —
     * الأسطر وقتها لسه غير مُتحقَّق منها ولا محمَّلة من قاعدة البيانات). يُستخدم فقط لتحديد هل
     * يتجاوز المبلغ حد المعاملة النقدية (exceedsCashThreshold())، بنفس منطق حساب الضريبة الفعلي
     * (SalesLineTaxCalculator) حتى يطابق القرار الإجمالي الحقيقي الذي سيُحفظ لاحقًا.
     */
    private function estimatedInvoiceTotal(Request $request): float
    {
        $lines = collect((array) $request->input('lines', []));
        $taxMode = (string) $request->input('tax_mode', 'exclusive');

        $itemIds = $lines->pluck('jewelry_item_id')->filter()->unique();
        $items = $itemIds->isNotEmpty()
            ? JewelryItem::whereIn('id', $itemIds)->get(['id', 'cost', 'condition'])->keyBy('id')
            : collect();

        return round($lines->sum(function ($line) use ($items, $taxMode) {
            $lineType = $line['line_type'] ?? 'serialized';

            if ($lineType === 'weight_pool') {
                $unitPrice = (current_workspace_is_weight() && isset($line['sale_price']) && $line['sale_price'] !== '')
                    ? (float) $line['sale_price']
                    : (float) ($line['weight_g'] ?? 0) * (float) ($line['gold_price_per_gram'] ?? 0) + (float) ($line['manufacturing_fee'] ?? 0);

                return SalesLineTaxCalculator::calculate($unitPrice, 0.0, 'new', $this->lineTaxMode($line, $taxMode))['total'];
            }

            $item = $items->get($line['jewelry_item_id'] ?? null);

            return SalesLineTaxCalculator::calculate(
                (float) ($line['unit_price'] ?? 0),
                (float) ($item->cost ?? 0),
                $item->condition ?? 'new',
                $taxMode,
            )['total'];
        }), 2);
    }

    /**
     * تجاوز حد المعاملة النقدية — محسوب بالكامل من جهة الخادم (Setting المخزَّن فعليًا +
     * estimatedInvoiceTotal() أعلاه). لو الحد فارغًا بالإعدادات (لسه ما عُبِّئ)، يرجع false
     * دائمًا: الميزة معطّلة تلقائيًا حتى يعبّئه المستخدم يدويًا من صفحة الإعدادات.
     */
    private function exceedsCashThreshold(Request $request): bool
    {
        $threshold = Setting::current()->cash_transaction_threshold;
        if ($threshold === null || $threshold === '') {
            return false;
        }

        return $this->estimatedInvoiceTotal($request) > (float) $threshold;
    }

    private function validateReservationSelection(array $validated, ?SalesInvoice $invoice = null): ?CustomerReservation
    {
        if (empty($validated['customer_reservation_id'])) {
            return null;
        }

        $reservation = CustomerReservation::with('customer')->findOrFail($validated['customer_reservation_id']);
        if (! in_array($reservation->status, ['active', 'partially_refunded'], true)) {
            throw ValidationException::withMessages(['customer_reservation_id' => 'الحجز غير نشط ولا يمكن استخدام عربونه.']);
        }
        if ($reservation->salesInvoice()->whereIn('status', ['draft', 'posted'])
            ->when($invoice, fn ($q) => $q->where('id', '!=', $invoice->id))->exists()) {
            throw ValidationException::withMessages(['customer_reservation_id' => 'الحجز مرتبط بفاتورة بيع أخرى بالفعل.']);
        }
        if (! collect($validated['lines'])->pluck('jewelry_item_id')->contains($reservation->jewelry_item_id)) {
            throw ValidationException::withMessages(['lines' => 'فاتورة الحجز يجب أن تحتوي على القطعة المحجوزة.']);
        }

        $registeredMatches = $validated['customer_type'] === 'registered'
            && (int) ($validated['party_id'] ?? 0) === (int) $reservation->customer_id;
        $walkInMatches = $validated['customer_type'] === 'walk_in' && ! $reservation->customer_id
            && trim((string) ($validated['walk_in_name'] ?? '')) === trim((string) $reservation->walk_in_name);
        if (! $registeredMatches && ! $walkInMatches) {
            throw ValidationException::withMessages(['customer_reservation_id' => 'عميل الفاتورة لا يطابق عميل الحجز.']);
        }

        $deposit = round((float) ($validated['deposit_applied'] ?? 0), 2);
        if ($deposit <= 0 || abs($deposit - $reservation->remainingDeposit()) > 0.01) {
            throw ValidationException::withMessages(['deposit_applied' => 'يجب استخدام كامل رصيد العربون المتاح في الفاتورة.']);
        }

        return $reservation;
    }

    private function initialItemForReservation(CustomerReservation $reservation): array
    {
        $item = $reservation->jewelryItem;
        $image = $item->images->first();

        return [
            'id' => $item->id,
            'warehouse_id' => $item->warehouse_id,
            'item_code' => $item->item_code,
            'name' => $item->name ?: optional($item->category)->name,
            'category' => optional($item->category)->name,
            'sell_price' => (float) $item->sell_price,
            'cost' => (float) $item->cost,
            'condition' => $item->condition,
            'card_price' => $item->card_price !== null ? (float) $item->card_price : null,
            'image' => $image ? Storage::url($image->path) : null,
            'extra_number' => $item->extra_number,
            'model_number' => $item->model_number,
            'karat' => $item->karat,
            'weight_g' => $item->weight_g ? number_format($item->weight_g, 3) : null,
            'variants' => $item->variantValues->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])->filter(fn ($v) => $v['label'])->values(),
            'unit_price' => (float) $reservation->agreed_price,
        ];
    }

    private function normalizeEnglishDigits(mixed $value): mixed
    {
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

    /**
     * يمنع بيع أي قطعة مفردة (serialized) بسعر أقل من تكلفتها — تحقق سيرفر إلزامي (الفرونت-إند
     * يعطي تنبيهًا فوريًا لكن يمكن تجاوزه). لسطر ذهب بالوزن (weight_pool): **لا منع** — قرار
     * صريح (راجع gold_weight_pool_design_approved.md) لأن COGS الفعلي يُحسب ويُقفَل فقط وقت
     * الترحيل بمتوسط التكلفة (WAC) حينها، وقد يختلف عن التقدير هنا وقت الحفظ كمسودة. بدلًا من
     * المنع، تُرجع مصفوفة نصوص تحذير عربية (فارغة إن لم يوجد تحذير) تُعرض للمستخدم بعد الحفظ.
     *
     * @return array<int, string>
     */
    private function assertPricesNotBelowCost(array $lines, Collection $items): array
    {
        $warnings = [];

        foreach ($lines as $lineData) {
            if (($lineData['line_type'] ?? 'serialized') === 'weight_pool') {
                $weightG = (float) ($lineData['weight_g'] ?? 0);
                $unitPrice = round($weightG * (float) ($lineData['gold_price_per_gram'] ?? 0) + (float) ($lineData['manufacturing_fee'] ?? 0), 2);

                $balance = CategoryWeightBalance::query()
                    ->where('product_category_id', $lineData['product_category_id'])
                    ->where('warehouse_id', $lineData['warehouse_id'])
                    ->first();
                $estimatedCost = $balance ? round($weightG * $balance->wacPerGram, 2) : 0.0;

                if ($estimatedCost > 0 && $unitPrice < $estimatedCost) {
                    $category = ProductCategory::find($lineData['product_category_id']);
                    $warnings[] = 'تنبيه: سعر بيع سطر الذهب بالوزن لتصنيف "'.($category->name ?? '').'" ('.number_format($unitPrice, 2).') أقل من التكلفة التقديرية الحالية ('.number_format($estimatedCost, 2).' بمتوسط التكلفة الحالي) — سيُحسب COGS الفعلي وقت الترحيل بمتوسط التكلفة وقتها.';
                }

                continue;
            }

            $item = $items->get($lineData['jewelry_item_id']);
            abort_if(
                (float) $lineData['unit_price'] < (float) $item->cost,
                422,
                'سعر بيع القطعة "'.$item->item_code.'" ('.number_format((float) $lineData['unit_price'], 2).') أقل من تكلفتها ('.number_format((float) $item->cost, 2).') — لازم يكون سعر البيع مساوي للتكلفة أو أعلى.'
            );
        }

        return $warnings;
    }

    /**
     * إجمالي وضريبة سطر واحد (بيع أو تعديل) — يتفرّع على line_type. لسطر weight_pool: السعر =
     * وزن × سعر_الجرام + مصنعية، والضريبة تُحسب كأنها قطعة "جديدة" (لا مفهوم "مستعمل" لذهب
     * بالوزن، فالضريبة على كامل السعر دائمًا، لا على هامش فقط).
     */
    private function computeLineAmount(array $lineData, Collection $items, string $taxMode): array
    {
        $taxMode = $this->lineTaxMode($lineData, $taxMode);

        if (($lineData['line_type'] ?? 'serialized') === 'weight_pool') {
            $unitPrice = isset($lineData['sale_price']) ? round((float) $lineData['sale_price'], 2) : round((float) $lineData['weight_g'] * (float) $lineData['gold_price_per_gram'] + (float) ($lineData['manufacturing_fee'] ?? 0), 2);

            return SalesLineTaxCalculator::calculate($unitPrice, 0.0, 'new', $taxMode) + ['mode' => $taxMode];
        }

        $item = $items->get($lineData['jewelry_item_id']);

        return SalesLineTaxCalculator::calculate(
            (float) $lineData['unit_price'],
            (float) $item->cost,
            $item->condition,
            $taxMode,
        ) + ['mode' => $taxMode];
    }

    /**
     * وضع ضريبة السطر. في مساحة «وزن» يُحدَّد سطر الذهب بالوزن تلقائيًا من عيار تصنيفه (لا يختاره المستخدم):
     * عيار 24 = بدون ضريبة، وأي عيار آخر (18/21/22…) = شامل الضريبة. غير ذلك (قطع مفردة، أو مساحات القطع)
     * يتبع وضع الفاتورة المختار كما كان.
     */
    private function lineTaxMode(array $lineData, string $invoiceMode): string
    {
        if (($lineData['line_type'] ?? 'serialized') !== 'weight_pool' || ! current_workspace_is_weight()) {
            return $invoiceMode;
        }

        $karat = (int) ProductCategory::whereKey($lineData['product_category_id'] ?? 0)->value('karat');

        if ($karat === 24) {
            return 'none';
        }

        // الوزن بدون مخزون: المستخدم يختار «شامل الضريبة» أو «مضافة للقيمة» لباقي العيارات (الافتراضي شامل).
        if (current_workspace_is_no_stock() && $invoiceMode === 'exclusive') {
            return 'exclusive';
        }

        return 'inclusive';
    }

    /** وضع الفاتورة العام: وضع أسطرها إن توحّد، وإلا «mixed» (مساحات الوزن فقط؛ غيرها كما اختار المستخدم). */
    private function invoiceTaxMode(string $chosen, Collection $lineAmounts): string
    {
        if (! current_workspace_is_weight() || $lineAmounts->isEmpty()) {
            return $chosen;
        }

        $modes = $lineAmounts->pluck('mode')->unique()->values();

        return $modes->count() === 1 ? (string) $modes->first() : 'mixed';
    }

    /**
     * بيانات إنشاء سطر فاتورة بيع واحد — يتفرّع على line_type. سطر weight_pool ما له
     * jewelry_item_id (يبقى null)؛ cogs_locked يُملأ لاحقًا فقط وقت الترحيل الفعلي
     * (CategoryWeightBalance::deduct() بـSalesDocumentPostingService)، لا هنا.
     */
    private function lineCreateData(array $lineData, Collection $items, array $lineAmount): array
    {
        if (($lineData['line_type'] ?? 'serialized') === 'weight_pool') {
            $unitPrice = isset($lineData['sale_price']) ? round((float) $lineData['sale_price'], 2) : round((float) $lineData['weight_g'] * (float) $lineData['gold_price_per_gram'] + (float) ($lineData['manufacturing_fee'] ?? 0), 2);

            return [
                'line_type' => 'weight_pool',
                'price_quote_line_id' => $lineData['price_quote_line_id'] ?? null,
                'product_category_id' => $lineData['product_category_id'],
                'warehouse_id' => $lineData['warehouse_id'],
                'description' => filled($lineData['description'] ?? null) ? trim((string) $lineData['description']) : null,
                'weight_g' => $lineData['weight_g'],
                'stones_weight_g' => filled($lineData['stones_weight_g'] ?? null) ? $lineData['stones_weight_g'] : null,
                'gold_price_per_gram' => $lineData['gold_price_per_gram'],
                'manufacturing_fee' => $lineData['manufacturing_fee'] ?? 0,
                'item_condition' => 'new',
                'qty' => 1,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice,
                'line_tax' => $lineAmount['tax'],
                'tax_mode' => current_workspace_is_weight() ? ($lineAmount['mode'] ?? null) : null,
            ];
        }

        $item = $items->get($lineData['jewelry_item_id']);

        return [
            'jewelry_item_id' => $item->id,
            'item_condition' => $item->condition,
            'qty' => 1,
            'unit_price' => $lineData['unit_price'],
            'line_total' => $lineData['unit_price'],
            'line_tax' => $lineAmount['tax'],
            'tax_mode' => current_workspace_is_weight() ? ($lineAmount['mode'] ?? null) : null,
        ];
    }

    /**
     * دفع مختلط (payment_mode=split): يبني payment_allocations من payment_splits، ويشترط
     * إن مجموعها يطابق إجمالي الفاتورة (بهامش قرش واحد). دفعة واحدة عادية: يترك
     * payment_allocations فاضي ويبقى على نفس سلوك payment_method/cash_account_id القديم
     * بدون أي تغيير — يضمن توافق كامل مع الفواتير الحالية.
     *
     * @return array{payment_method: ?string, cash_account_id: ?int, card_type_id: ?int, payment_allocations: ?array}
     */
    private function resolvePayment(array $validated, float $total): array
    {
        // تفعيل رسوم البطاقات: مفعّل = نوع بطاقة معرّف بالإعدادات برسومه، ملغى = تسمية ثابتة (بطاقة/مدى/فيزا...) بلا رسوم.
        $feesOn = Setting::current()->card_fees_enabled;

        if (($validated['payment_mode'] ?? 'single') !== 'split' || empty($validated['payment_splits'])) {
            // «آجل» اختيار صريح للبيع على حساب العميل المسجّل؛ يُخزَّن كما كان (payment_method = null) فلا يتغير الترحيل ولا التقارير.
            if (($validated['payment_method'] ?? null) === 'credit') {
                if (($validated['customer_type'] ?? null) === 'walk_in' && $total > 0.01) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'العميل النقدي لا يُباع له آجل — اختر نقدي أو شبكة أو تحويل أو مختلط.',
                    ]);
                }
                $validated['payment_method'] = null;
                $validated['cash_account_id'] = null;
            }

            if ($total > 0.01 && ! empty($validated['customer_reservation_id'])
                && ($validated['customer_type'] ?? null) === 'walk_in' && empty($validated['payment_method'])) {
                throw ValidationException::withMessages([
                    'payment_method' => 'حدد طريقة دفع المبلغ المتبقي للعميل النقدي ('.number_format($total, 2).' ر.س).',
                ]);
            }

            return [
                'payment_method' => $validated['payment_method'] ?? null,
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'card_type_id' => $feesOn && ($validated['payment_method'] ?? null) === 'card' ? ($validated['card_type_id'] ?? null) : null,
                'card_label' => ! $feesOn && ($validated['payment_method'] ?? null) === 'card' ? ($validated['card_label'] ?? null) : null,
                'payment_allocations' => null,
            ];
        }

        $splits = collect($validated['payment_splits'])->values();
        $sum = round((float) $splits->sum('amount'), 2);

        if (abs($sum - $total) > 0.01) {
            throw ValidationException::withMessages([
                'payment_splits' => 'مجموع مبالغ الدفع ('.number_format($sum, 2).') لازم يساوي إجمالي الفاتورة ('.number_format($total, 2).').',
            ]);
        }

        $first = $splits->first();

        return [
            'payment_method' => $first['method'],
            'cash_account_id' => (int) $first['cash_account_id'],
            'card_type_id' => $feesOn && $first['method'] === 'card' ? (int) ($first['card_type_id'] ?? 0) ?: null : null,
            'card_label' => ! $feesOn && $first['method'] === 'card' ? ($first['card_label'] ?? null) : null,
            'payment_allocations' => $splits->map(fn ($s) => [
                'method' => $s['method'],
                'cash_account_id' => (int) $s['cash_account_id'],
                'card_type_id' => $feesOn && $s['method'] === 'card' ? (int) ($s['card_type_id'] ?? 0) ?: null : null,
                'card_label' => ! $feesOn && $s['method'] === 'card' ? ($s['card_label'] ?? null) : null,
                'amount' => round((float) $s['amount'], 2),
            ])->all(),
        ];
    }
}
