<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\Setting;
use App\Services\EmployeeScopeService;
use App\Services\SalesDocumentPostingService;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesReturnController extends Controller
{
    use \App\Http\Controllers\Concerns\ExplainsMissingSetup;

    /** طرق التسوية الأربع (مصدر واحد للتحقق والتصفية والعرض). */
    public const SETTLEMENTS = ['cash_refund', 'receivable_reversal', 'customer_credit', 'reopen_reservation'];

    /** أسباب الإرجاع الجاهزة بنموذج V2 (القيمة نص حر مخزَّن بسطر المرتجع؛ «أخرى» تقبل أي نص). */
    public const REASONS = ['تغيير رأي العميل', 'عيب في التصنيع', 'مقاس غير مناسب', 'خطأ في الطلب', 'زيادة عن المطلوب', 'أخرى'];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $requestedIds = $request->query('returns', []);
        $selectedIds = collect(is_array($requestedIds) ? $requestedIds : [])
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $status = in_array($request->query('status'), ['draft', 'posted', 'canceled'], true)
            ? $request->query('status')
            : 'all';

        // فلاتر واجهة V2 (من/إلى تاريخ المرتجع + طريقة التسوية + ترتيب + عدد الصفوف) — اختيارية ولا تغيّر الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $settle = in_array($request->query('settle'), self::SETTLEMENTS, true) ? (string) $request->query('settle') : '';
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true) ? $request->query('sort') : 'newest';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $settle) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('return_no', 'like', "%{$search}%")
                        ->orWhereHas('salesInvoice', fn ($iq) => $iq
                            ->where('invoice_no', 'like', "%{$search}%")
                            ->orWhere('walk_in_name', 'like', "%{$search}%")
                            ->orWhere('walk_in_phone', 'like', "%{$search}%"))
                        ->orWhereHas('salesInvoice.customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('return_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('return_date', '<=', $dateTo);
            }
            if ($settle !== '') {
                $q->where('settlement_type', $settle);
            }

            return $q;
        };

        $query = $applyFilters(SalesReturn::with(['salesInvoice.customer', 'journalEntry:id,entry_no', 'lines.salesInvoiceLine'])->withCount('lines'));
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $returns = ($sort === 'oldest' ? $query->oldest()->orderBy('id') : $query->latest()->orderByDesc('id'))->paginate($per)->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والتاريخ والتسوية، لا الحالة نفسها).
        $statusCounts = $applyFilters(SalesReturn::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')
            ->map(fn ($c) => (int) $c)->all();
        $statusCounts = [
            'draft' => $statusCounts['draft'] ?? 0,
            'posted' => $statusCounts['posted'] ?? 0,
            'canceled' => $statusCounts['canceled'] ?? 0,
        ];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'settle' => $settle, 'per' => $per];

        $selectedReturns = $selectedIds->isNotEmpty()
            ? SalesReturn::with('salesInvoice.customer')->whereKey($selectedIds)->get()
                ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->salesInvoice->partyName()])
            : collect();

        $summary = [
            'total' => SalesReturn::count(),
            'draft' => SalesReturn::where('status', 'draft')->count(),
            'posted' => SalesReturn::where('status', 'posted')->count(),
        ];

        return view('sales-returns.index', compact('returns', 'search', 'status', 'sort', 'summary', 'selectedReturns', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $returns = SalesReturn::query()
            ->with('salesInvoice.customer')
            ->where(function ($q) use ($term) {
                $q->where('return_no', 'like', "%{$term}%")
                    ->orWhereHas('salesInvoice', fn ($sq) => $sq
                        ->where('walk_in_name', 'like', "%{$term}%")
                        ->orWhere('walk_in_phone', 'like', "%{$term}%"))
                    ->orWhereHas('salesInvoice.customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->salesInvoice->partyName()]);

        return response()->json($returns);
    }

    /** بحث الفاتورة بنموذج V2: فواتير بيع مُرحَّلة فقط (المرتجع يخص فاتورة مُرحَّلة). */
    public function invoiceOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        $invoices = SalesInvoice::query()
            ->with('customer')
            ->where('status', 'posted')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sq) use ($term) {
                    $sq->where('invoice_no', 'like', "%{$term}%")
                        ->orWhere('walk_in_name', 'like', "%{$term}%")
                        ->orWhere('walk_in_phone', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id, 'number' => $inv->invoice_no, 'name' => $inv->partyName(),
                'date' => optional($inv->created_at)->format('Y/m/d'), 'total' => (float) $inv->total, 'pay' => $this->paymentLabel($inv),
            ]);

        return response()->json($invoices);
    }

    private function paymentLabel(SalesInvoice $invoice): string
    {
        if (is_array($invoice->payment_allocations) && count($invoice->payment_allocations)) {
            return 'مختلط';
        }
        if ($invoice->customer_reservation_id && (float) $invoice->deposit_applied > 0) {
            return 'بحجز وعربون';
        }

        return ['cash' => 'نقدًا', 'card' => 'بطاقة', 'transfer' => 'تحويل بنكي'][$invoice->payment_method] ?? 'آجل';
    }

    public function create(Request $request)
    {
        $sourceInvoice = null;
        if ($request->filled('invoice_id')) {
            $sourceInvoice = SalesInvoice::with(['customer', 'customerReservation'])
                ->where('status', 'posted')
                ->findOrFail((int) $request->query('invoice_id'));
        }

        $partyId = $request->query('party_id');
        $selectedParty = null;

        if ($partyId) {
            $customer = Customer::find($partyId);
            if ($customer) {
                $selectedParty = ['id' => $customer->id, 'name' => $customer->name, 'number' => $customer->number, 'type' => 'customer'];
            }
        }

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        $reasons = self::REASONS;

        return view('sales-returns.create', compact('selectedParty', 'sourceInvoice', 'cashAccounts', 'reasons'));
    }

    public function returnableItems(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => ['nullable', 'integer'],
            'party_id' => ['nullable', 'required_without:invoice_id', 'integer'],
        ]);

        $invoices = SalesInvoice::where('status', 'posted')
            ->when(isset($validated['invoice_id']), fn ($query) => $query->whereKey($validated['invoice_id']))
            ->when(! isset($validated['invoice_id']), fn ($query) => $query->where('customer_id', $validated['party_id']))
            ->with(['lines.jewelryItem.category', 'lines.category', 'lines.warehouse', 'customer', 'customerReservation'])
            ->orderByDesc('created_at')
            ->get();

        $items = $invoices->flatMap(function ($invoice) {
            return $invoice->lines
                ->filter(fn ($line) => $line->line_type !== 'weight_pool' && $line->jewelryItem && $line->jewelryItem->status === 'sold')
                ->map(function ($line) use ($invoice) {
                    return [
                        'line_id' => $line->id,
                        'invoice_id' => $invoice->id,
                        'invoice_no' => $invoice->invoice_no,
                        'item_code' => $line->jewelryItem->item_code,
                        'extra_number' => $line->jewelryItem->extra_number,
                        'model_number' => $line->jewelryItem->model_number,
                        'name' => $line->jewelryItem->name ?: optional($line->jewelryItem->category)->name,
                        'karat' => $line->jewelryItem->karat,
                        'weight_g' => (float) $line->jewelryItem->weight_g,
                        'cost' => $line->netAmount($invoice->tax_mode), // السعر بلا ضريبة: المرتجع يضيف ضريبته بنفسه
                        'tax' => (float) $line->line_tax,
                        'image' => null,
                    ];
                });
        })->values();

        // المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": أسطر weight_pool القابلة للإرجاع
        // (جزئيًا أو كليًا) من نفس الفواتير — الوزن المتبقي = وزن السطر الأصلي ناقص مجموع كل
        // المرتجعات المُرحَّلة (posted) السابقة لنفس sales_invoice_line_id، عبر أي مستند مرتجع.
        $weightPoolLines = $invoices->flatMap(fn ($invoice) => $invoice->lines->where('line_type', 'weight_pool'));

        $returnedByLine = SalesReturnLine::query()
            ->where('line_type', 'weight_pool')
            ->whereIn('sales_invoice_line_id', $weightPoolLines->pluck('id'))
            ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('sales_invoice_line_id, SUM(weight_g_returned) as total_returned')
            ->groupBy('sales_invoice_line_id')
            ->pluck('total_returned', 'sales_invoice_line_id');

        $weightLines = $invoices->flatMap(function ($invoice) use ($returnedByLine) {
            return $invoice->lines->where('line_type', 'weight_pool')->map(function ($line) use ($invoice, $returnedByLine) {
                $returned = (float) ($returnedByLine[$line->id] ?? 0);
                $remaining = round((float) $line->weight_g - $returned, 3);

                return [
                    'line_id' => $line->id,
                    'invoice_id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'category_id' => $line->product_category_id,
                    'category_name' => $line->category?->name,
                    'karat' => $line->category?->karat,
                    'warehouse_id' => $line->warehouse_id,
                    'warehouse_name' => $line->warehouse?->name,
                    'weight_g' => (float) $line->weight_g,
                    'weight_g_remaining' => max(0, $remaining),
                    'weight_g_returned_before' => max(0, round($returned, 3)),
                    'unit_price' => (float) $line->unit_price,
                    'net' => $line->netAmount($invoice->tax_mode),
                    'tax' => (float) $line->line_tax,
                ];
            })->filter(fn ($l) => $l['weight_g_remaining'] > 0.0005);
        })->values();

        // ملخّص الفواتير (لعرض بيانات الفاتورة بنموذج V2 وتفعيل «إعادة فتح الحجز» عند وجود حجز بعربون).
        $summaries = $invoices->map(function ($invoice) {
            $reservation = $invoice->customer_reservation_id ? $invoice->customerReservation : null;

            return [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'party' => $invoice->partyName(),
                'customer_id' => $invoice->customer_id,
                'date' => optional($invoice->created_at)->format('Y/m/d'),
                'total' => (float) $invoice->total,
                'tax_mode' => $invoice->tax_mode,
                'pay' => $this->paymentLabel($invoice),
                'paid_now' => (bool) ($invoice->cash_account_id || ! empty($invoice->payment_allocations)),
                'reservation' => $reservation && (float) $invoice->deposit_applied > 0
                    ? ['no' => $reservation->reservation_no, 'deposit' => (float) $invoice->deposit_applied]
                    : null,
                'lines_count' => $invoice->lines->count(),
            ];
        })->values();

        return response()->json([
            'invoices_count' => $invoices->count(),
            'invoices' => $summaries,
            'items' => $items,
            'weight_lines' => $weightLines,
        ]);
    }

    /**
     * مرحلة التحقق المشتركة بين الحفظ (store) ومعاينة القيد (entryPreview): قراءة فقط — لا تكتب شيئًا.
     * سبب الإرجاع إلزامي لكل بند بواجهة V2 فقط (الواجهة القديمة تبقى على سلوكها).
     *
     * @return array{validated: array, lines: \Illuminate\Support\Collection, weightEntries: \Illuminate\Support\Collection, weightSourceLines: \Illuminate\Support\Collection, sourceInvoice: ?SalesInvoice}
     */
    private function prepareReturn(Request $request): array
    {
        $validated = $request->validate([
            'source_invoice_id' => ['nullable', 'integer'],
            'party_id' => ['nullable', 'required_without:source_invoice_id', 'integer'],
            'return_date' => ['required', 'date'],
            'settlement_type' => ['required', Rule::in(self::SETTLEMENTS)],
            'cash_account_id' => ['nullable', 'required_if:settlement_type,cash_refund', 'integer', TenantRule::exists('cash_accounts')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', 'distinct', TenantRule::exists('sales_invoice_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.sales_invoice_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('sales_invoice_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $sourceInvoice = isset($validated['source_invoice_id'])
            ? SalesInvoice::where('status', 'posted')->findOrFail($validated['source_invoice_id'])
            : null;

        $lines = SalesInvoiceLine::with('jewelryItem', 'salesInvoice')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = SalesInvoiceLine::with('salesInvoice')
            ->whereIn('id', $weightEntries->pluck('sales_invoice_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        $allInvoiceIds = $lines->pluck('sales_invoice_id')->merge($weightSourceLines->pluck('sales_invoice_id'))->unique();
        abort_if($allInvoiceIds->count() !== 1, 422, 'يجب أن تكون كل قطع المرتجع من فاتورة بيع واحدة.');
        $this->validateSettlementSelection($validated, $lines->isNotEmpty() ? $lines : $weightSourceLines->values());

        foreach ($lines as $line) {
            $invoice = $line->salesInvoice;
            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : (int) $invoice->customer_id !== (int) $validated['party_id']),
                422,
                'إحدى القطع المختارة لا تنتمي لهذا العميل أو الفاتورة غير مُرحّلة.'
            );
            abort_if(
                ! $line->jewelryItem || $line->jewelryItem->status !== 'sold',
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
        }

        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $sourceInvoice, ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        return compact('validated', 'lines', 'weightEntries', 'weightSourceLines', 'sourceInvoice');
    }

    public function store(Request $request)
    {
        ['validated' => $validated, 'lines' => $lines, 'weightEntries' => $weightEntries, 'weightSourceLines' => $weightSourceLines] = $this->prepareReturn($request);

        $return = DB::transaction(function () use ($validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['sales_invoice_line_id']);

            $return = SalesReturn::create([
                'return_no' => SalesReturn::nextNumber(),
                'sales_invoice_id' => $firstSourceLine->sales_invoice_id,
                'return_date' => $validated['return_date'],
                'settlement_type' => $validated['settlement_type'],
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($lines as $line) {
                $return->lines()->create([
                    'sales_invoice_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $return->lines()->create([
                    'sales_invoice_line_id' => $entry['sales_invoice_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }

            return $return;
        });

        $response = redirect()->route('sales-returns.show', $return)->with('status', 'تم حفظ مرتجع البيع كمسودة رقم '.$return->return_no);

        return $this->storeResponse($request, $this->printAfterSave($request, $return, $this->postAfterSave($request, $return, $response)));
    }

    /** واجهة V2 تحفظ بـfetch: النجاح يرجع JSON فيه وجهة التحويل (رسالة الحالة مُخزَّنة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا. غير ذلك يبقى التحويل العادي. */
    private function storeResponse(Request $request, \Illuminate\Http\RedirectResponse $redirect)
    {
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /**
     * «حفظ وترحيل» (V2): يرحّل المرتجع بعد حفظه مباشرة بنفس منطق الترحيل والصلاحيات. إن تعذّر الترحيل يبقى مسودة
     * ويُعرض السبب (لا تضيع البيانات).
     */
    private function postAfterSave(Request $request, SalesReturn $return, \Illuminate\Http\RedirectResponse $response): \Illuminate\Http\RedirectResponse
    {
        if (! $request->boolean('post_after_save') && ! \App\Support\DocumentEditFeatures::skipDraft('sales_return')) {
            return $response;
        }
        if (! current_employee_can_route('sales-returns.post')) {
            return $response->with('warning', 'حُفظ كمسودة؛ ليست لديك صلاحية الترحيل.');
        }

        try {
            $posted = app(SalesDocumentPostingService::class)->postSalesReturn($return->fresh());
        } catch (ValidationException $e) {
            return $response->with('warning', 'حُفظ كمسودة ولم يُرحَّل: '.collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $response->with('warning', 'حُفظ كمسودة ولم يُرحَّل. '.$this->missingSetupMessage($e));
        }

        return redirect()->route('sales-returns.show', $posted)->with('status', 'تم حفظ مرتجع البيع وترحيله رقم '.$posted->return_no);
    }

    /** «حفظ وطباعة» (V2): بعد الحفظ (والترحيل إن طُلب) يفتح صفحة الطباعة، وتبقى رسائل الحالة/التحذير للصفحة التالية. */
    private function printAfterSave(Request $request, SalesReturn $return, \Illuminate\Http\RedirectResponse $response): \Illuminate\Http\RedirectResponse
    {
        if (! $request->boolean('print_after_save') || ! current_employee_can_route('sales-returns.print')) {
            return $response;
        }
        session()->reflash();

        return redirect()->route('sales-returns.print', $return->fresh());
    }

    /**
     * معاينة القيد الآلي قبل الحفظ (V2) — محاكاة بحتة: لا حفظ ولا ترحيل ولا معاملات (لا يُكتب أي صف ولا يُستهلك رقم).
     * تمرّ بنفس مرحلة التحقق للحفظ (prepareReturn) ثم تبني مرتجعًا وأسطرًا في الذاكرة فقط وتستدعي
     * SalesDocumentPostingService::previewSalesReturnEntry التي تستعمل نفس بانيّ الخطة الذي يستعمله الترحيل الفعلي.
     * تحتاج صلاحية الترحيل. أخطاء التحقق 422 JSON.
     */
    public function entryPreview(Request $request, SalesDocumentPostingService $posting)
    {
        abort_unless(current_employee_can_route('sales-returns.post'), 403, 'معاينة القيد تحتاج صلاحية ترحيل المرتجعات.');

        $request->merge(['post_after_save' => null, 'print_after_save' => null]);

        return \App\Support\DryRun::run(function () use ($request, $posting) {
            ['validated' => $validated, 'lines' => $lines, 'weightEntries' => $weightEntries, 'weightSourceLines' => $weightSourceLines] = $this->prepareReturn($request);

            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['sales_invoice_line_id']);
            $invoice = SalesInvoice::with(['customer', 'customerReservation', 'lines'])->findOrFail($firstSourceLine->sales_invoice_id);
            $lines->load('jewelryItem.offerVoucherLine.offerVoucher');

            $return = new SalesReturn([
                'return_no' => null,
                'sales_invoice_id' => $invoice->id,
                'return_date' => $validated['return_date'],
                'settlement_type' => $validated['settlement_type'],
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'draft',
            ]);
            $return->setRelation('salesInvoice', $invoice);

            $returnLines = collect();
            foreach ($lines as $line) {
                $rl = new SalesReturnLine(['sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $line->jewelryItem->id, 'line_type' => 'serialized', 'reason' => $validated['reasons'][$line->id] ?? null]);
                $rl->setRelation('salesInvoiceLine', $line);
                $rl->setRelation('jewelryItem', $line->jewelryItem);
                $returnLines->push($rl);
            }
            foreach ($weightEntries as $entry) {
                $source = $weightSourceLines->get($entry['sales_invoice_line_id']);
                $rl = new SalesReturnLine(['sales_invoice_line_id' => $source->id, 'jewelry_item_id' => null, 'line_type' => 'weight_pool', 'weight_g_returned' => $entry['weight_g_returned'], 'reason' => $entry['reason'] ?? null]);
                $rl->setRelation('salesInvoiceLine', $source);
                $returnLines->push($rl);
            }
            $return->setRelation('lines', $returnLines);

            $plan = $posting->previewSalesReturnEntry($return);

            $accounts = \App\Models\AccountingAccount::whereIn('id', collect($plan['lines'])->pluck('accounting_account_id')->filter())->get()->keyBy('id');
            $out = collect($plan['lines'])->map(function ($l) use ($accounts) {
                $placeholder = (int) $l['accounting_account_id'] === SalesDocumentPostingService::PLACEHOLDER_ACCOUNT_ID;
                $account = $accounts->get($l['accounting_account_id']);

                return [
                    'code' => $account?->code,
                    'account' => $placeholder ? 'حساب العميل/المستحقات (يُنشأ تلقائيًا عند الترحيل)' : $account?->name_ar,
                    'account_id' => $placeholder ? null : (int) $l['accounting_account_id'],
                    'placeholder' => $placeholder,
                    'debit' => (float) ($l['debit'] ?? 0),
                    'credit' => (float) ($l['credit'] ?? 0),
                    'description' => $l['description'] ?? null,
                ];
            })->values();

            return response()->json([
                'description' => SalesDocumentPostingService::returnEntryDescription('(رقمه يُحدَّد عند الحفظ)'),
                'return_no' => null,
                'lines' => $out,
                'subtotal' => $plan['subtotal'],
                'tax' => $plan['tax'],
                'total' => $plan['total'],
                'deposit_reopened' => $plan['depositReopened'],
                'total_debit' => round($out->sum('debit'), 2),
                'total_credit' => round($out->sum('credit'), 2),
            ]);
        });
    }
    /**
     * تحقق سيرفر صارم لأسطر مرتجع الوزن (weight_pool) قبل الحفظ كمسودة: السطر ينتمي
     * لنفس الطرف/الفاتورة، والوزن المطلوب إرجاعه لا يتجاوز المتاح فعليًا (وزن السطر
     * الأصلي ناقص مجموع كل المرتجعات المُرحّلة السابقة لنفس السطر). التحقق النهائي
     * القاطع يبقى بوقت الترحيل الفعلي (postSalesReturn) لأن مستندات أخرى قد تُرحّل
     * بينما هذا المرتجع لا يزال مسودة.
     *
     * @param  \Illuminate\Support\Collection  $weightEntries
     * @param  \Illuminate\Support\Collection  $weightSourceLines
     */
    private function validateWeightReturnEntries($weightEntries, $weightSourceLines, ?SalesInvoice $sourceInvoice, ?int $partyId): void
    {
        foreach ($weightEntries as $entry) {
            $sourceLine = $weightSourceLines->get($entry['sales_invoice_line_id']);
            $invoice = $sourceLine->salesInvoice;

            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : (int) $invoice->customer_id !== (int) $partyId),
                422,
                'أحد أسطر ذهب الوزن لا ينتمي لهذا العميل أو الفاتورة غير مُرحّلة.'
            );

            $alreadyReturned = (float) SalesReturnLine::where('sales_invoice_line_id', $sourceLine->id)
                ->where('line_type', 'weight_pool')
                ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))
                ->sum('weight_g_returned');
            $remaining = round((float) $sourceLine->weight_g - $alreadyReturned, 3);

            abort_if(
                (float) $entry['weight_g_returned'] > $remaining + 0.0005,
                422,
                'وزن المرتجع ('.number_format((float) $entry['weight_g_returned'], 3).' جم) أكبر من المتاح للإرجاع ('.number_format(max(0, $remaining), 3).' جم) لأحد أسطر ذهب الوزن.'
            );
        }
    }

    public function edit(SalesReturn $salesReturn)
    {
        if ($salesReturn->status !== 'draft') {
            return redirect()->route('sales-returns.show', $salesReturn);
        }

        $salesReturn->load([
            'salesInvoice.customer', 'salesInvoice.customerReservation',
            'lines.jewelryItem.category', 'lines.salesInvoiceLine.salesInvoice',
        ]);

        $customer = $salesReturn->salesInvoice->customer;
        $selectedParty = $customer
            ? ['id' => $customer->id, 'name' => $customer->name, 'number' => $customer->number, 'type' => 'customer']
            : null;

        $initialItems = $salesReturn->lines->where('line_type', '!=', 'weight_pool')->map(function ($line) {
            $item = $line->jewelryItem;
            $sourceLine = $line->salesInvoiceLine;

            return [
                'line_id' => $sourceLine->id,
                'invoice_id' => $sourceLine->sales_invoice_id,
                'invoice_no' => $sourceLine->salesInvoice->invoice_no,
                'item_code' => $item->item_code,
                'extra_number' => $item->extra_number,
                'model_number' => $item->model_number,
                'name' => $item->name ?: optional($item->category)->name,
                'karat' => $item->karat,
                'weight_g' => (float) $item->weight_g,
                'cost' => $sourceLine->netAmount($sourceLine->salesInvoice->tax_mode),
                'image' => null,
                'reason' => $line->reason,
            ];
        })->values()->all();

        // المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": أسطر مرتجع الوزن الحالية بهذا
        // المرتجع (لا تزال مسودة) — line_id هنا = sales_invoice_line_id (نفس مفتاح
        // returnableItems الأصلي لسطر الفاتورة)، عشان JS الواجهة يطابقها بنفس القائمة.
        $initialWeightLines = $salesReturn->lines->where('line_type', 'weight_pool')->map(fn ($line) => [
            'line_id' => $line->sales_invoice_line_id,
            'weight_g_returned' => (float) $line->weight_g_returned,
            'reason' => $line->reason,
        ])->values()->all();

        return view('sales-returns.edit', [
            'salesReturn' => $salesReturn,
            'selectedParty' => $selectedParty,
            'sourceInvoice' => $salesReturn->salesInvoice,
            'initialItems' => $initialItems,
            'initialWeightLines' => $initialWeightLines,
            'cashAccounts' => app(EmployeeScopeService::class)->cashAccounts(),
        ]);
    }

    public function update(Request $request, SalesReturn $salesReturn, SalesDocumentPostingService $posting)
    {
        if ($salesReturn->status === 'posted') {
            return $this->updatePosted($request, $salesReturn, $posting);
        }
        $this->ensureDraft($salesReturn);

        $validated = $request->validate([
            'source_invoice_id' => ['nullable', 'integer'],
            'party_id' => ['nullable', 'required_without:source_invoice_id', 'integer'],
            'return_date' => ['required', 'date'],
            'settlement_type' => ['required', Rule::in(['cash_refund', 'customer_credit', 'receivable_reversal', 'reopen_reservation'])],
            'cash_account_id' => ['nullable', 'required_if:settlement_type,cash_refund', 'integer', TenantRule::exists('cash_accounts')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', 'distinct', TenantRule::exists('sales_invoice_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.sales_invoice_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('sales_invoice_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $sourceInvoice = isset($validated['source_invoice_id'])
            ? SalesInvoice::where('status', 'posted')->findOrFail($validated['source_invoice_id'])
            : null;

        $lines = SalesInvoiceLine::with('jewelryItem', 'salesInvoice')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = SalesInvoiceLine::with('salesInvoice')
            ->whereIn('id', $weightEntries->pluck('sales_invoice_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        $allInvoiceIds = $lines->pluck('sales_invoice_id')->merge($weightSourceLines->pluck('sales_invoice_id'))->unique();
        abort_if($allInvoiceIds->count() !== 1, 422, 'يجب أن تكون كل قطع المرتجع من فاتورة بيع واحدة.');
        $this->validateSettlementSelection($validated, $lines->isNotEmpty() ? $lines : $weightSourceLines->values());

        $currentLineIds = $salesReturn->lines()->pluck('sales_invoice_line_id');

        foreach ($lines as $line) {
            $invoice = $line->salesInvoice;
            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : (int) $invoice->customer_id !== (int) $validated['party_id']),
                422,
                'إحدى القطع المختارة لا تنتمي لهذا العميل أو الفاتورة غير مُرحّلة.'
            );
            $alreadyOnThisReturn = $currentLineIds->contains($line->id);
            abort_if(
                ! $alreadyOnThisReturn && (! $line->jewelryItem || $line->jewelryItem->status !== 'sold'),
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
        }

        // نفس تحقق store()، والاستبعاد التلقائي لصفوف هذا المرتجع نفسه بالحساب سليم بدون
        // إضافة استثناء صريح: مصدر "الوزن المُرجَع سابقًا" مقصور على مرتجعات status=posted
        // فقط، وهذا المرتجع لا يزال draft (ensureDraft أعلاه)، فأسطره الحالية لا تُحتسب.
        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $sourceInvoice, ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        DB::transaction(function () use ($salesReturn, $validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['sales_invoice_line_id']);

            $salesReturn->update([
                'sales_invoice_id' => $firstSourceLine->sales_invoice_id,
                'return_date' => $validated['return_date'],
                'settlement_type' => $validated['settlement_type'],
                'cash_account_id' => $validated['cash_account_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $salesReturn->lines()->delete();

            foreach ($lines as $line) {
                $salesReturn->lines()->create([
                    'sales_invoice_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $salesReturn->lines()->create([
                    'sales_invoice_line_id' => $entry['sales_invoice_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }
        });

        $response = redirect()->route('sales-returns.show', $salesReturn)->with('status', 'تم تحديث المرتجع.');

        // «تخطي المسودة» (من المميزات): يُرحَّل بعد التعديل مباشرة.
        return $this->storeResponse($request, \App\Support\DocumentEditFeatures::skipDraft('sales_return') ? $this->postAfterSave($request, $salesReturn, $response) : $response);
    }

    /** تصحيح مرتجع مُرحَّل: التاريخ والملاحظات فقط (قرار المالك: مسموح ما لم يعتمد عليه مستند لاحق). */
    private function updatePosted(Request $request, SalesReturn $salesReturn, SalesDocumentPostingService $posting)
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'correction_reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $posting->correctPostedSalesReturn($salesReturn, $validated, $validated['correction_reason']);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('sales-returns.show', $salesReturn)->with('status', 'تم تصحيح المرتجع المُرحَّل '.$salesReturn->return_no.'.');
    }

    private function ensureDraft(SalesReturn $salesReturn): void
    {
        abort_if($salesReturn->status !== 'draft', 422, 'لا يمكن التعديل على مرتجع مُرحّل.');
    }

    private function validateSettlementSelection(array $validated, $lines): void
    {
        $invoice = $lines->first()?->salesInvoice;
        if (! $invoice) {
            return;
        }

        if (in_array($validated['settlement_type'], ['customer_credit', 'receivable_reversal'], true) && ! $invoice->customer_id) {
            throw ValidationException::withMessages([
                'settlement_type' => 'العميل النقدي لا يملك حساب ذمة؛ اختر رد المبلغ من صندوق أو بنك.',
            ]);
        }

        if ($validated['settlement_type'] !== 'reopen_reservation') {
            return;
        }

        $selectedLineIds = $lines->pluck('id')->sort()->values()->all();
        $invoiceLineIds = $invoice->lines()->pluck('id')->sort()->values()->all();
        if (! $invoice->customer_reservation_id || (float) $invoice->deposit_applied <= 0 || $selectedLineIds !== $invoiceLineIds) {
            throw ValidationException::withMessages([
                'settlement_type' => 'إعادة فتح الحجز متاحة فقط عند إرجاع كامل فاتورة مرتبطة بعربون.',
            ]);
        }

        $wasPaidImmediately = $invoice->cash_account_id || ! empty($invoice->payment_allocations);
        if ($wasPaidImmediately && empty($validated['cash_account_id'])) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر الحساب الذي سيُرد منه باقي مبلغ الفاتورة.']);
        }
    }

    public function show(SalesReturn $salesReturn)
    {
        $salesReturn->load([
            'salesInvoice.customer', 'lines.jewelryItem.category', 'lines.salesInvoiceLine.salesInvoice',
            'journalEntry.lines.account', 'cashAccount', 'paymentVoucher.cashAccount',
        ]);

        // بيانات إضافية لصفحة العرض V2 (الصفحة القديمة لا تستعملها): حركات المخزون والتعليقات والمرفقات وسجل الأنشطة والتنقل.
        $salesReturn->load(['salesInvoice.lines', 'lines.salesInvoiceLine', 'createdBy']);
        $postedBy = $salesReturn->postedBy;
        $canceledBy = $salesReturn->canceledBy;
        $totals = $salesReturn->computedTotals();
        $movements = \App\Models\ItemMovement::with('item:id,name,item_code')
            ->where('ref_type', 'sales_return')->where('ref_id', $salesReturn->id)->orderBy('moved_at')->orderBy('id')->get();
        $weightMovements = \App\Models\CategoryWeightMovement::with('category:id,name', 'warehouse:id,name')
            ->where('ref_type', 'sales_return')->where('ref_id', $salesReturn->id)->orderBy('id')->get();
        $comments = $salesReturn->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $salesReturn->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', SalesReturn::class)->where('subject_id', $salesReturn->id)
            ->orderByDesc('id')->limit(50)->get();

        // السابق = الأحدث رقمًا قبلها بالقائمة (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $blockReason = $salesReturn->status === 'posted' ? $salesReturn->blockingReason() : null;
        $prevReturnId = SalesReturn::where('id', '>', $salesReturn->id)->min('id');
        $nextReturnId = SalesReturn::where('id', '<', $salesReturn->id)->max('id');

        return view('sales-returns.show', compact(
            'salesReturn', 'postedBy', 'canceledBy', 'totals', 'movements', 'weightMovements', 'comments', 'attachments', 'activity',
            'prevReturnId', 'nextReturnId', 'blockReason',
        ));
    }

    /** تعليق على المرتجع (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل المرتجع. */
    public function addComment(Request $request, SalesReturn $salesReturn)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $salesReturn->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        \App\Services\ActivityLogger::log('commented', $salesReturn, 'تعليق على مرتجع البيع '.$salesReturn->return_no);

        return redirect(route('sales-returns.show', $salesReturn).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالمرتجع (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, SalesReturn $salesReturn)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/sales-returns/'.$salesReturn->id, \App\Models\DocumentAttachment::DISK);
        $salesReturn->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        \App\Services\ActivityLogger::log('attached', $salesReturn, 'إرفاق ملف بمرتجع البيع '.$salesReturn->return_no);

        return redirect(route('sales-returns.show', $salesReturn).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(SalesReturn $salesReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === SalesReturn::class && (int) $attachment->document_id === $salesReturn->id, 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return \Illuminate\Support\Facades\Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(SalesReturn $salesReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === SalesReturn::class && (int) $attachment->document_id === $salesReturn->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        \Illuminate\Support\Facades\Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        \App\Services\ActivityLogger::log('detached', $salesReturn, 'حذف مرفق من مرتجع البيع '.$salesReturn->return_no);

        return redirect()->route('sales-returns.show', $salesReturn)->with('status', 'حُذف المرفق.');
    }

    public function print(SalesReturn $salesReturn)
    {
        $salesReturn->load([
            'salesInvoice.customer', 'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.salesInvoiceLine',
        ]);

        $template = PrintTemplate::resolveForType('sales_return');
        $config = PrintTemplateController::mergeConfigFor('sales_return', $template->config ?? []);
        $setting = Setting::current();

        $lines = $salesReturn->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem,
            unitPrice: (float) $line->salesInvoiceLine->unit_price,
            lineTotal: $line->salesInvoiceLine->netAmount(),
        ));

        $summary = new PrintSummary(
            docNo: $salesReturn->return_no,
            docDate: $salesReturn->return_date,
            status: $salesReturn->status,
            partyName: $salesReturn->salesInvoice->partyName(),
            subtotal: (float) $lines->sum('lineTotal'),
            tax: round((float) $salesReturn->lines->sum(fn ($line) => (float) $line->salesInvoiceLine->line_tax), 2),
            total: round((float) $salesReturn->lines->sum(fn ($line) => $line->salesInvoiceLine->grossAmount()), 2),
            notes: $salesReturn->notes,
            partyPhone: $salesReturn->salesInvoice->customer?->phone ?: $salesReturn->salesInvoice->walk_in_phone,
        );

        $title = 'مرتجع بيع';
        // إشعار دائن مرسل لزاتكا: يُطبع رمز المرحلة الثانية (إلزامي) حتى لو أُخفي رمز القالب.
        if ($salesReturn->zatca_qr) {
            $config['show_qr_code'] = true;
        }
        $qrDataUri = $config['show_qr_code']
            ? ($salesReturn->zatca_qr
                ? PrintTemplateController::generateQrPayloadDataUri((string) $salesReturn->zatca_qr)
                : (($phaseOne = \App\Support\DocumentPhaseOneQr::payload((int) $salesReturn->workspace_id, $salesReturn->posted_at ?? $salesReturn->created_at, (float) $summary->total, (float) $summary->tax))
                    ? PrintTemplateController::generateQrPayloadDataUri($phaseOne)
                    : PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total)))
            : null;

        return view('print.sales-return', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(SalesReturn $salesReturn, SalesDocumentPostingService $service)
    {
        try {
            $service->postSalesReturn($salesReturn);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('sales-returns.show', $salesReturn)->with('status', 'تم ترحيل المرتجع.');
    }

    public function cancel(Request $request, SalesReturn $salesReturn, SalesDocumentPostingService $posting)
    {
        if ($salesReturn->status === 'posted') {
            $request->validate(['correction_reason' => ['required', 'string', 'min:5', 'max:500']]);
            try {
                $posting->cancelPostedSalesReturn($salesReturn, (string) $request->input('correction_reason'));
            } catch (ValidationException $e) {
                return back()->with('error', collect($e->errors())->flatten()->first());
            }

            return redirect()->route('sales-returns.show', $salesReturn)->with('status', 'أُلغي المرتجع '.$salesReturn->return_no.' بقيد عكسي.');
        }

        abort_if($salesReturn->status !== 'draft', 422, 'لا يمكن الإلغاء.');

        $salesReturn->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء المرتجع.');
    }
}
