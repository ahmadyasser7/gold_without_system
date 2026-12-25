<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Models\ProductVariantDefinition;
use App\Models\Quotation;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\VariantPrice;
use App\Services\ActivityLogger;
use App\Services\EmployeeScopeService;
use App\Services\QuotationEditService;
use App\Services\SaleLineExcelImportService;
use App\Services\SalesDocumentPostingService;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\QuotationProfit;
use App\Support\SalesLineTaxCalculator;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $requestedIds = $request->query('quotations', []);
        $selectedIds = collect(is_array($requestedIds) ? $requestedIds : [])
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $status = in_array($request->query('status'), ['draft', 'sent', 'converted', 'canceled'], true)
            ? $request->query('status')
            : 'all';

        // فلاتر واجهة V2 (من/إلى تاريخ + الصلاحية + الترتيب + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $validity = in_array($request->query('valid'), ['valid', 'overdue'], true) ? (string) $request->query('valid') : '';
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true) ? $request->query('sort') : 'newest';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $validity) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('quotation_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('created_at', '<=', $dateTo);
            }
            // قرار المالك: تاريخ الصلاحية للتذكير فقط (لا انتهاء تلقائي). «متجاوزة» = سند ساري تجاوز «صالح حتى» ويبقى فعّالًا.
            if ($validity === 'overdue') {
                $q->whereIn('status', ['sent', 'approved'])->whereNotNull('valid_until')->whereDate('valid_until', '<', now()->toDateString());
            } elseif ($validity === 'valid') {
                $q->whereIn('status', ['sent', 'approved'])
                    ->where(fn ($w) => $w->whereNull('valid_until')->orWhereDate('valid_until', '>=', now()->toDateString()));
            }

            return $q;
        };

        $query = $applyFilters(Quotation::with('customer')->withCount(['lines', 'lines as released_lines_count' => fn ($l) => $l->whereNotNull('released_at')]));
        if ($status !== 'all') {
            // «ساري» يشمل 'approved' القديم (لا مفهوم معتمد/غير معتمد بقرار المالك).
            $query->whereIn('status', $status === 'sent' ? ['sent', 'approved'] : [$status]);
        }
        $sort === 'oldest' ? $query->oldest()->orderBy('id') : $query->latest()->orderByDesc('id');

        $quotations = $query->paginate($per)->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والتاريخ والصلاحية، لا الحالة نفسها).
        $rawCounts = $applyFilters(Quotation::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c)->all();
        $statusCounts = [];
        foreach (['sent', 'converted', 'canceled'] as $st) {
            $statusCounts[$st] = ($rawCounts[$st] ?? 0) + ($st === 'sent' ? ($rawCounts['approved'] ?? 0) : 0);
        }
        $statusCounts['all'] = array_sum($rawCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'valid' => $validity, 'per' => $per];

        $selectedQuotations = $selectedIds->isNotEmpty()
            ? Quotation::with('customer')->whereKey($selectedIds)->get()
                ->map(fn ($q) => ['id' => $q->id, 'number' => $q->quotation_no, 'name' => $q->customer->name])
            : collect();

        $summary = [
            'total' => Quotation::count(),
            'active' => Quotation::whereIn('status', ['draft', 'sent', 'approved'])->count(),
            'converted' => Quotation::where('status', 'converted')->count(),
        ];

        return view('quotations.index', compact('quotations', 'search', 'status', 'summary', 'selectedQuotations', 'sort', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $quotations = Quotation::query()
            ->with('customer')
            ->where(function ($q) use ($term) {
                $q->where('quotation_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($q) => ['id' => $q->id, 'number' => $q->quotation_no, 'name' => $q->customer->name]);

        return response()->json($quotations);
    }

    public function create()
    {
        $data = $this->formData();

        $importPayload = session('quotation_import');
        session()->forget('quotation_import');

        if ($importPayload) {
            $data['initialItems'] = $importPayload['matched'];
        }

        return view('quotations.create', $data);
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
        }, 'قالب-استيراد-سند-أمانة.xlsx', [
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
            if ($request->expectsJson()) {
                return response()->json(['message' => 'الملف لا يحتوي على أي قطعة صالحة للحجز — تحقق من عمود المُعرِّف بالملف.'], 422);
            }

            return back()->with('error', 'الملف لا يحتوي على أي قطعة صالحة للحجز — تحقق من عمود المُعرِّف بالملف.');
        }

        // واجهة V2: تُضاف القطع داخل الصفحة نفسها بلا إعادة تحميل (لا تُحفظ بالجلسة)، فلا يضيع ما أدخله الموظف.
        if ($request->expectsJson()) {
            ActivityLogger::log('excel_import', null, 'استورد ملف إكسل لسند أمانة ('.count($result['matched']).' قطعة)', [
                'file_name' => $request->file('excel_file')->getClientOriginalName(),
                'identifier_type' => $validated['identifier_type'],
                'matched_count' => count($result['matched']),
                'skipped_count' => count($result['skipped']),
            ]);

            return response()->json(['lines' => array_values($result['matched']), 'skipped' => array_values($result['skipped'])]);
        }

        session(['quotation_import' => ['matched' => $result['matched']]]);

        ActivityLogger::log('excel_import', null, 'استورد ملف إكسل لسند أمانة ('.count($result['matched']).' قطعة)', [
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

        return redirect()->route('quotations.create')->with($result['skipped'] ? 'warning' : 'status', $statusMsg);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer', TenantRule::exists('customers')],
            'valid_until' => ['nullable', 'date'],
            'gold_rate_sar' => ['nullable', 'numeric', 'min:0'],
            'tax_mode' => ['required', 'in:none,exclusive,inclusive'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.jewelry_item_id' => ['required', 'integer', TenantRule::exists('jewelry_items')],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $itemIds = collect($validated['lines'])->pluck('jewelry_item_id')->unique();
        $items = JewelryItem::whereIn('id', $itemIds)->get()->keyBy('id');
        foreach ($itemIds as $itemId) {
            $item = $items->get($itemId);
            abort_if(! $item, 422, 'إحدى القطع المختارة غير متوفرة للحجز حاليًا.');
            abort_if($item->status === 'store_reserved', 422, 'القطعة "'.$item->item_code.'" محجوزة حاليًا لعميل عبر المتجر الإلكتروني، ولا يمكن حجزها يدويًا الآن.');
            abort_if($item->status !== 'in_stock', 422, 'إحدى القطع المختارة غير متوفرة للحجز حاليًا.');
        }

        // نفس منطق فاتورة البيع بالضبط (SalesInvoiceController::store()): القطعة المستعملة
        // تُحسب ضريبتها على هامش الربح فقط (سعر البيع − التكلفة)، لا على كامل السعر —
        // حتى يطابق سند الأمانة (المعاينة الحيّة بالواجهة تستخدم نفس المنطق أصلًا) الفاتورة
        // النهائية بعد التحويل، بدل حساب ضريبة مسطّحة 15% على كل شيء.
        $lineAmounts = collect($validated['lines'])->map(function ($lineData) use ($items, $validated) {
            $item = $items->get($lineData['jewelry_item_id']);

            return SalesLineTaxCalculator::calculate(
                (float) $lineData['unit_price'],
                (float) $item->cost,
                $item->condition,
                $validated['tax_mode'],
            );
        });

        $subtotal = round($lineAmounts->sum('subtotal'), 2);
        $tax = round($lineAmounts->sum('tax'), 2);
        $total = round($lineAmounts->sum('total'), 2);

        $variantPrices = VariantPrice::with('definition')->get()
            ->map(fn ($vp) => ['variant_definition_id' => $vp->variant_definition_id, 'name' => optional($vp->definition)->name, 'price_per_unit' => (float) $vp->price])
            ->values();

        $quotation = DB::transaction(function () use ($validated, $items, $subtotal, $tax, $total, $variantPrices) {
            $quotation = Quotation::create([
                'quotation_no' => Quotation::nextNumber(),
                'customer_id' => $validated['party_id'],
                'status' => 'sent',
                'valid_until' => $validated['valid_until'] ?? null,
                'gold_rate_sar' => $validated['gold_rate_sar'] ?? null,
                'pricing_data' => [
                    'gold_rate_sar' => $validated['gold_rate_sar'] ?? null,
                    'variant_prices_used' => $variantPrices,
                ],
                'tax_mode' => $validated['tax_mode'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($validated['lines'] as $lineData) {
                $item = $items->get($lineData['jewelry_item_id']);

                $quotation->lines()->create([
                    'jewelry_item_id' => $item->id,
                    'qty' => 1,
                    'unit_price' => $lineData['unit_price'],
                    'line_total' => $lineData['unit_price'],
                ]);

                $item->update(['status' => 'reserved']);
                $this->logReserved($item, $quotation);
            }

            return $quotation;
        });

        $redirect = redirect()->route('quotations.show', $quotation)->with('status', 'تم حجز القطع بسند أمانة رقم '.$quotation->quotation_no);

        // واجهة V2 تحفظ بـfetch: النجاح يرجع JSON فيه وجهة التحويل (رسالة الحالة مُخزَّنة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا.
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(Quotation $quotation, QuotationEditService $editor)
    {
        // لا توجد شاشة تعديل بالواجهة القديمة: التعديل متاح بواجهة V2 فقط.
        if (! ui_v2()) {
            return redirect()->route('quotations.show', $quotation)->with('error', 'تعديل سند الأمانة متاح في الواجهة الجديدة (V2) فقط.');
        }

        $quotation->load('customer');
        $states = $editor->lineStates($quotation);
        $editLines = $states->map(function ($s) {
            $line = $s['line'];
            $it = $line->jewelryItem;

            return [
                'id' => $it->id, 'code' => $it->item_code, 'name' => $it->name ?: optional($it->category)->name, 'karat' => $it->karat,
                'w' => (float) $it->weight_g, 'cur' => (float) $it->sell_price, 'cost' => (float) $it->cost, 'cond' => $it->condition ?: 'new',
                'pr' => (float) $line->unit_price, 'lr' => ! $s['can_remove'], 'lp' => ! $s['can_price'], 'why' => $s['reason'],
            ];
        })->values()->all();

        return view('quotations.edit', [
            'quotation' => $quotation,
            'editMode' => $editor->mode($quotation),
            'editLines' => $editLines,
            'linked' => $editor->linked($quotation),
            'releasedCount' => $quotation->lines->whereNotNull('released_at')->count(),
        ] + $this->formData());
    }

    /** تعديل سند الأمانة: مقارنة الأسطر (إضافة=حجز، حذف=تحرير، سعر=تحديث) + سجل النشاط. 422 JSON للواجهة الجديدة. */
    public function update(Request $request, Quotation $quotation, QuotationEditService $editor)
    {
        $full = $editor->mode($quotation) === 'full';
        $validated = $request->validate([
            'party_id' => [$full ? 'required' : 'nullable', 'integer', TenantRule::exists('customers')],
            'valid_until' => ['nullable', 'date'],
            'gold_rate_sar' => ['nullable', 'numeric', 'min:0'],
            'tax_mode' => [$full ? 'required' : 'nullable', 'in:none,exclusive,inclusive'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => $full ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'lines.*.jewelry_item_id' => ['required', 'integer', TenantRule::exists('jewelry_items')],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $summary = $editor->update($quotation, $validated);

        $msg = $summary['changed']
            ? 'تم حفظ تعديلات سند الأمانة '.$quotation->quotation_no.($summary['added'] ? ' — حُجزت '.count($summary['added']).' قطعة' : '').($summary['removed'] ? ' — حُرِّرت '.count($summary['removed']).' قطعة' : '')
            : 'لا توجد تغييرات لحفظها.';
        $redirect = redirect()->route('quotations.show', $quotation)->with('status', $msg);

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /** ربح السند (Ctrl+Q): صافي البيع قبل الضريبة − تكلفة القطع، للقطع النشطة (المحجوزة) فقط. صلاحية مستقلة (quotation_profit). */
    public function profit(Quotation $quotation)
    {
        $quotation->load('lines.jewelryItem');
        $lines = $quotation->lines->whereNull('released_at')->map(fn ($l) => [
            'code' => (string) $l->jewelryItem?->item_code, 'name' => $l->jewelryItem?->name, 'price' => (float) $l->unit_price,
            'cost' => (float) ($l->jewelryItem?->cost ?? 0), 'condition' => (string) ($l->jewelryItem?->condition ?: 'new'),
        ]);

        return response()->json(QuotationProfit::compute($lines, $quotation->tax_mode) + ['released' => $quotation->lines->whereNotNull('released_at')->count()]);
    }

    public function show(Quotation $quotation)
    {
        $quotation->load([
            'customer', 'returns',
            'lines.jewelryItem.category', 'lines.jewelryItem.warehouse',
            'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
        ]);

        $cashAccounts = app(EmployeeScopeService::class)->cashAccounts();

        // بيانات إضافية لصفحة العرض V2 (الصفحة القديمة لا تستعملها): الفاتورة المحوَّلة وحركات الحجز والتعليقات والمرفقات وسجل الأنشطة.
        $quotation->load(['returns.lines', 'createdBy:id,name', 'canceledBy:id,name']);
        $invoice = SalesInvoice::where('source_type', 'quotation')->where('source_id', $quotation->id)->latest('id')->first();
        $movements = \App\Models\ItemMovement::with('item:id,name,item_code')
            ->where('ref_type', 'quotation')->where('ref_id', $quotation->id)->orderBy('moved_at')->orderBy('id')->get();
        $comments = $quotation->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $quotation->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', Quotation::class)->where('subject_id', $quotation->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا قبلها بالقائمة (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevQuotationId = Quotation::where('id', '>', $quotation->id)->min('id');
        $nextQuotationId = Quotation::where('id', '<', $quotation->id)->max('id');

        return view('quotations.show', compact(
            'quotation', 'cashAccounts', 'invoice', 'movements', 'comments', 'attachments', 'activity', 'prevQuotationId', 'nextQuotationId',
        ));
    }

    /** تعليق على سند الأمانة (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل السند. */
    public function addComment(Request $request, Quotation $quotation)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $quotation->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $quotation, 'تعليق على سند الأمانة '.$quotation->quotation_no);

        return redirect(route('quotations.show', $quotation).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بسند الأمانة (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, Quotation $quotation)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/quotations/'.$quotation->id, \App\Models\DocumentAttachment::DISK);
        $quotation->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $quotation, 'إرفاق ملف بسند الأمانة '.$quotation->quotation_no);

        return redirect(route('quotations.show', $quotation).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(Quotation $quotation, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === Quotation::class && (int) $attachment->document_id === $quotation->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(Quotation $quotation, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === Quotation::class && (int) $attachment->document_id === $quotation->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $quotation, 'حذف مرفق من سند الأمانة '.$quotation->quotation_no);

        return redirect()->route('quotations.show', $quotation)->with('status', 'حُذف المرفق.');
    }

    public function print(Quotation $quotation)
    {
        $quotation->load(['customer', 'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition']);

        $template = PrintTemplate::resolveForType('quotation');
        $config = PrintTemplateController::mergeConfigFor('quotation', $template->config ?? []);
        $setting = Setting::current();

        $summary = new PrintSummary(
            docNo: $quotation->quotation_no,
            docDate: $quotation->created_at,
            status: $quotation->status,
            partyName: $quotation->customer->name,
            subtotal: (float) $quotation->subtotal,
            tax: (float) $quotation->tax,
            total: (float) $quotation->total,
            notes: $quotation->notes,
            taxMode: $quotation->tax_mode,
            partyPhone: $quotation->customer?->phone,
            partyAddress: $quotation->customer?->address,
            partyTaxNumber: $quotation->customer?->tax_number,
            partyCommercialRegister: $quotation->customer?->commercial_register,
            partyCode: $quotation->customer?->number,
        );

        $lines = $quotation->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem,
            unitPrice: (float) $line->unit_price,
            lineTotal: (float) $line->line_total,
        ));

        $title = 'سند أمانة';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.quotation', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function convert(Request $request, Quotation $quotation, SalesDocumentPostingService $service)
    {
        $validated = $request->validate([
            'tax_mode' => ['required', 'in:none,exclusive,inclusive'],
            'payment_method' => ['nullable', 'in:cash,transfer,card'],
            'cash_account_id' => ['nullable', TenantRule::exists('cash_accounts'), 'required_if:payment_method,cash'],
        ]);

        try {
            $invoice = $service->convertQuotationToInvoice($quotation, [
                ...$validated,
                'seller_id' => current_employee()?->id,
                'created_by_employee_id' => current_employee()?->id,
            ]);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('sales-invoices.show', $invoice)->with('status', 'تم تحويل السند لفاتورة بيع مسودة رقم '.$invoice->invoice_no.'، راجعها ورحّلها.');
    }

    public function cancel(Request $request, Quotation $quotation, SalesDocumentPostingService $service)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $return = $service->cancelQuotation($quotation, $validated['reason'] ?? null);
            // من ألغى ومتى (لسجل المستند V2) + مرتجع الإلغاء المُنشأ آليًا يُنسب لنفس الموظف.
            $quotation->update(['canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);
            $return->update(['posted_by_employee_id' => current_employee()?->id, 'created_by_employee_id' => $return->created_by_employee_id ?? current_employee()?->id]);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('quotations.show', $quotation)->with('status', 'تم إلغاء السند وتحرير القطع.');
    }

    private function formData(): array
    {
        return [
            'variantDefinitions' => ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get(),
        ];
    }

    private function logReserved(JewelryItem $item, Quotation $quotation): void
    {
        \App\Models\ItemMovement::create([
            'jewelry_item_id' => $item->id,
            'movement_type' => 'reserved',
            'ref_type' => 'quotation',
            'ref_id' => $quotation->id,
            'ref_no' => $quotation->quotation_no,
            'party_name' => $quotation->customer->name,
            'amount' => null,
            'moved_at' => now(),
        ]);
    }
}
