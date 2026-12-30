<?php

namespace App\Http\Controllers;

use App\Models\CategoryWeightMovement;
use App\Models\Customer;
use App\Models\OfferReturn;
use App\Models\OfferReturnLine;
use App\Models\OfferVoucher;
use App\Models\OfferVoucherLine;
use App\Models\PrintTemplate;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\PagePermissionService;
use App\Services\PurchaseDocumentPostingService;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OfferReturnController extends Controller
{
    use \App\Http\Controllers\Concerns\ExplainsMissingSetup;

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
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true) ? $request->query('sort') : 'newest';

        // فلاتر واجهة V2 (اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها).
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
                    $sq->where('return_no', 'like', "%{$search}%")
                        ->orWhereHas('offerVoucher', fn ($vq) => $vq->where('voucher_no', 'like', "%{$search}%"))
                        ->orWhereHas('offerVoucher.customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('offerVoucher.supplier', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('return_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('return_date', '<=', $dateTo);
            }
            if ($kind !== '') {
                $q->whereHas('offerVoucher', fn ($vq) => $vq->where('party_type', $kind));
            }

            return $q;
        };

        $query = $applyFilters(OfferReturn::with(['offerVoucher.customer', 'offerVoucher.supplier', 'journalEntry:id,entry_no', 'lines.offerVoucherLine.offerVoucher:id,voucher_no'])->withCount('lines'));
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $returns = $query->paginate($per)->withQueryString();

        $statusCounts = $applyFilters(OfferReturn::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')
            ->map(fn ($c) => (int) $c)->all();
        $statusCounts = [
            'draft' => $statusCounts['draft'] ?? 0,
            'posted' => $statusCounts['posted'] ?? 0,
            'canceled' => $statusCounts['canceled'] ?? 0,
        ];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'kind' => $kind, 'per' => $per];

        $selectedReturns = $selectedIds->isNotEmpty()
            ? OfferReturn::with('offerVoucher.customer', 'offerVoucher.supplier')->whereKey($selectedIds)->get()
                ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->offerVoucher->partyName()])
            : collect();

        $summary = [
            'total' => OfferReturn::count(),
            'draft' => OfferReturn::where('status', 'draft')->count(),
            'posted' => OfferReturn::where('status', 'posted')->count(),
        ];

        return view('offer-returns.index', compact('returns', 'search', 'status', 'sort', 'summary', 'selectedReturns', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $returns = OfferReturn::query()
            ->with('offerVoucher.customer', 'offerVoucher.supplier')
            ->where(function ($q) use ($term) {
                $q->where('return_no', 'like', "%{$term}%")
                    ->orWhereHas('offerVoucher.customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('offerVoucher.supplier', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->offerVoucher->partyName()]);

        return response()->json($returns);
    }

    public function create(Request $request)
    {
        $partyType = in_array($request->query('party_type'), ['customer', 'supplier'], true)
            ? $request->query('party_type')
            : null;
        $partyId = $request->query('party_id');
        $selectedParty = null;

        if ($partyType && $partyId) {
            $model = $partyType === 'customer' ? Customer::find($partyId) : Supplier::find($partyId);
            if ($model) {
                $selectedParty = ['id' => $model->id, 'name' => $model->name, 'number' => $model->number, 'type' => $partyType];
            }
        }

        return view('offer-returns.create', compact('selectedParty'));
    }

    public function returnableItems(Request $request)
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
            'return_id' => ['nullable', 'integer'],
        ]);

        // عند تصحيح مرتجع مُرحّل: تُضمَّن أسطره الحالية (قطعها بحالة «مرتجعة») ويُستثنى وزنه من المحسوب سابقًا
        $currentReturn = ! empty($validated['return_id'])
            ? OfferReturn::with('lines')->find($validated['return_id'])
            : null;
        $onReturnLineIds = $currentReturn ? $currentReturn->lines->pluck('offer_voucher_line_id')->all() : [];

        $partyColumn = $validated['party_type'] === 'customer' ? 'customer_id' : 'supplier_id';

        $vouchers = OfferVoucher::where('status', 'posted')
            ->where('party_type', $validated['party_type'])
            ->where($partyColumn, $validated['party_id'])
            ->with(['lines.jewelryItem.category', 'lines.images', 'lines.category', 'lines.warehouse'])
            ->orderByDesc('voucher_date')
            ->get();

        $items = $vouchers->flatMap(function ($voucher) use ($onReturnLineIds) {
            return $voucher->lines
                ->filter(fn ($line) => $line->line_type !== 'weight_pool'
                    && $line->jewelryItem
                    && (($line->jewelryItem->status === 'in_stock'
                        && $line->jewelryItem->payout_status !== 'paid'
                        && ! $line->jewelryItem->hasPostedCustomerPayoutPayments())
                        || (in_array($line->id, $onReturnLineIds, true) && $line->jewelryItem->status === 'returned')))
                ->map(function ($line) use ($voucher, $onReturnLineIds) {
                    $image = $line->images->first();

                    return [
                        'line_id' => $line->id,
                        'invoice_id' => $voucher->id,
                        'invoice_no' => $voucher->voucher_no,
                        'item_code' => $line->jewelryItem->item_code,
                        'extra_number' => $line->extra_number,
                        'model_number' => $line->model_number,
                        'name' => $line->name ?: optional($line->category)->name,
                        'karat' => $line->karat,
                        'weight_g' => (float) $line->weight_g,
                        'cost' => (float) $line->cost,
                        'image' => $image ? Storage::url($image->path) : null,
                        'on_return' => in_array($line->id, $onReturnLineIds, true),
                    ];
                });
        })->values();

        // المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": أسطر weight_pool
        // القابلة للإرجاع (جزئيًا أو كليًا) من نفس سندات العرض — نفس نمط
        // PurchaseReturnController::returnableItems() بالضبط. لا فحص payout_status هنا
        // (تسوية/دفع أمانة الذهب بالوزن مؤجّلة بالكامل — راجع مذكرة التصميم).
        $weightPoolLines = $vouchers->flatMap(fn ($voucher) => $voucher->lines->where('line_type', 'weight_pool'));

        $returnedByLine = OfferReturnLine::query()
            ->where('line_type', 'weight_pool')
            ->whereIn('offer_voucher_line_id', $weightPoolLines->pluck('id'))
            ->when($currentReturn, fn ($q) => $q->where('offer_return_id', '!=', $currentReturn->id))
            ->whereHas('offerReturn', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('offer_voucher_line_id, SUM(weight_g_returned) as total_returned')
            ->groupBy('offer_voucher_line_id')
            ->pluck('total_returned', 'offer_voucher_line_id');

        $weightLines = $vouchers->flatMap(function ($voucher) use ($returnedByLine) {
            return $voucher->lines->where('line_type', 'weight_pool')->map(function ($line) use ($voucher, $returnedByLine) {
                $returned = (float) ($returnedByLine[$line->id] ?? 0);
                $remaining = round((float) $line->weight_g - $returned, 3);

                return [
                    'line_id' => $line->id,
                    'invoice_id' => $voucher->id,
                    'invoice_no' => $voucher->voucher_no,
                    'category_id' => $line->category_id,
                    'category_name' => $line->category?->name,
                    'karat' => $line->category?->karat,
                    'warehouse_id' => $line->warehouse_id,
                    'warehouse_name' => $line->warehouse?->name,
                    'weight_g' => (float) $line->weight_g,
                    'weight_g_remaining' => max(0, $remaining),
                    'unit_price' => (float) $line->cost,
                ];
            })->filter(fn ($l) => $l['weight_g_remaining'] > 0.0005);
        })->values();

        return response()->json([
            'invoices_count' => $vouchers->count(),
            'items' => $items,
            'weight_lines' => $weightLines,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', TenantRule::exists('offer_voucher_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.offer_voucher_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('offer_voucher_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $partyColumn = $validated['party_type'] === 'customer' ? 'customer_id' : 'supplier_id';

        $lines = OfferVoucherLine::with('jewelryItem', 'offerVoucher')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = OfferVoucherLine::with('offerVoucher')
            ->whereIn('id', $weightEntries->pluck('offer_voucher_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        foreach ($lines as $line) {
            $voucher = $line->offerVoucher;
            abort_if(
                ! $voucher
                    || $voucher->status !== 'posted'
                    || $voucher->party_type !== $validated['party_type']
                    || (int) $voucher->{$partyColumn} !== (int) $validated['party_id'],
                422,
                'إحدى القطع المختارة لا تنتمي لهذا الطرف أو السند غير مُرحّل.'
            );
            abort_if(
                ! $line->jewelryItem || $line->jewelryItem->status !== 'in_stock',
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
            abort_if(
                $line->jewelryItem->payout_status === 'paid' || $line->jewelryItem->hasPostedCustomerPayoutPayments(),
                422,
                'القطعة "'.$line->jewelryItem->item_code.'" بدأ تسديد قيمتها لصاحبها، لا يمكن إرجاعها.'
            );
        }

        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $validated['party_type'], ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        $return = DB::transaction(function () use ($validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['offer_voucher_line_id']);

            $return = OfferReturn::create([
                'return_no' => OfferReturn::nextNumber(),
                'offer_voucher_id' => $firstSourceLine->offer_voucher_id,
                'return_date' => $validated['return_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($lines as $line) {
                $return->lines()->create([
                    'offer_voucher_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $return->lines()->create([
                    'offer_voucher_line_id' => $entry['offer_voucher_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }

            return $return;
        });

        $redirect = redirect()->route('offer-returns.show', $return)->with('status', 'تم حفظ مرتجع سند العرض كمسودة رقم '.$return->return_no);

        // حفظ وترحيل (V2): تُحفظ المسودة أولًا ثم تُرحَّل؛ فشل الترحيل يترك المسودة ويعرض السبب في صفحة المرتجع.
        if (($request->boolean('post_immediately') || \App\Support\DocumentEditFeatures::skipDraft('offer_return')) && current_employee_can_route('offer-returns.post')) {
            try {
                app(PurchaseDocumentPostingService::class)->postOfferReturn($return->refresh());
                $redirect = redirect()->route('offer-returns.show', $return)->with('status', 'تم حفظ مرتجع سند العرض وترحيله — '.$return->return_no);
            } catch (ValidationException $e) {
                $redirect = redirect()->route('offer-returns.show', $return)
                    ->with('error', 'حُفظت المسودة '.$return->return_no.' لكن تعذّر الترحيل: '.collect($e->errors())->flatten()->first());
            }
        }

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /**
     * تحقق سيرفر صارم لأسطر مرتجع الوزن (weight_pool) قبل الحفظ كمسودة — نفس نمط
     * PurchaseReturnController::validateWeightReturnEntries() بالضبط. التحقق النهائي
     * القاطع (بما فيه كفاية الرصيد الفعلي) يبقى بوقت الترحيل الفعلي (postOfferReturn).
     *
     * @param  \Illuminate\Support\Collection  $weightEntries
     * @param  \Illuminate\Support\Collection  $weightSourceLines
     */
    private function validateWeightReturnEntries($weightEntries, $weightSourceLines, string $partyType, int $partyId): void
    {
        $partyColumn = $partyType === 'customer' ? 'customer_id' : 'supplier_id';

        foreach ($weightEntries as $entry) {
            $sourceLine = $weightSourceLines->get($entry['offer_voucher_line_id']);
            $voucher = $sourceLine->offerVoucher;

            abort_if(
                ! $voucher
                    || $voucher->status !== 'posted'
                    || $voucher->party_type !== $partyType
                    || (int) $voucher->{$partyColumn} !== (int) $partyId,
                422,
                'أحد أسطر ذهب الوزن لا ينتمي لهذا الطرف أو السند غير مُرحّل.'
            );

            $alreadyReturned = (float) OfferReturnLine::where('offer_voucher_line_id', $sourceLine->id)
                ->where('line_type', 'weight_pool')
                ->whereHas('offerReturn', fn ($q) => $q->where('status', 'posted'))
                ->sum('weight_g_returned');
            $remaining = round((float) $sourceLine->weight_g - $alreadyReturned, 3);

            abort_if(
                (float) $entry['weight_g_returned'] > $remaining + 0.0005,
                422,
                'وزن المرتجع ('.number_format((float) $entry['weight_g_returned'], 3).' جم) أكبر من المتاح للإرجاع ('.number_format(max(0, $remaining), 3).' جم) لأحد أسطر ذهب الوزن.'
            );
        }
    }

    public function edit(OfferReturn $offerReturn)
    {
        if (! in_array($offerReturn->status, ['draft', 'posted'], true)) {
            return redirect()->route('offer-returns.show', $offerReturn);
        }

        if ($denial = \App\Support\DocumentEditFeatures::editDenial(\App\Support\DocumentEditFeatures::FAMILY_OFFER, (string) $offerReturn->status)) {
            return redirect()->route('offer-returns.show', $offerReturn)->with('error', $denial);
        }

        // نفس شرط الخدمة: بلا قيد مرتبط لا يوجد ما يُعاد بناؤه.
        if ($offerReturn->status === 'posted' && ! $offerReturn->journal_entry_id) {
            return redirect()->route('offer-returns.show', $offerReturn)
                ->with('error', 'المرتجع المُرحّل بلا قيد محاسبي مرتبط — لا يمكن تصحيحه. راجع الحسابات أولًا.');
        }

        $offerReturn->load([
            'offerVoucher.customer', 'offerVoucher.supplier',
            'lines.jewelryItem.images', 'lines.offerVoucherLine.category', 'lines.offerVoucherLine.offerVoucher',
        ]);

        $voucher = $offerReturn->offerVoucher;
        $selectedParty = $voucher->party_type === 'customer'
            ? ($voucher->customer ? ['id' => $voucher->customer->id, 'name' => $voucher->customer->name, 'number' => $voucher->customer->number, 'type' => 'customer'] : null)
            : ($voucher->supplier ? ['id' => $voucher->supplier->id, 'name' => $voucher->supplier->name, 'number' => $voucher->supplier->number, 'type' => 'supplier'] : null);

        $initialItems = $offerReturn->lines->where('line_type', '!=', 'weight_pool')->map(function ($line) {
            $item = $line->jewelryItem;
            $sourceLine = $line->offerVoucherLine;
            $image = $item->images->first();

            return [
                'line_id' => $sourceLine->id,
                'invoice_no' => $sourceLine->offerVoucher->voucher_no,
                'item_code' => $item->item_code,
                'extra_number' => $sourceLine->extra_number,
                'model_number' => $sourceLine->model_number,
                'name' => $sourceLine->name ?: optional($sourceLine->category)->name,
                'karat' => $sourceLine->karat,
                'weight_g' => (float) $sourceLine->weight_g,
                'cost' => (float) $sourceLine->cost,
                'image' => $image ? Storage::url($image->path) : null,
                'reason' => $line->reason,
            ];
        })->values()->all();

        // المرحلة 6 من ميزة "الذهب بالوزن": أسطر مرتجع الوزن الحالية بهذا المرتجع (لا يزال
        // مسودة) — line_id هنا = offer_voucher_line_id (نفس مفتاح returnableItems الأصلي).
        $initialWeightLines = $offerReturn->lines->where('line_type', 'weight_pool')->map(fn ($line) => [
            'line_id' => $line->offer_voucher_line_id,
            'weight_g_returned' => (float) $line->weight_g_returned,
            'reason' => $line->reason,
        ])->values()->all();

        return view('offer-returns.edit', [
            'offerReturn' => $offerReturn,
            'selectedParty' => $selectedParty,
            'initialItems' => $initialItems,
            'initialWeightLines' => $initialWeightLines,
        ]);
    }

    public function update(Request $request, OfferReturn $offerReturn, PurchaseDocumentPostingService $postingService)
    {
        \App\Support\DocumentEditFeatures::abortUnlessEditable(\App\Support\DocumentEditFeatures::FAMILY_OFFER, (string) $offerReturn->status);

        if ($offerReturn->status === 'posted') {
            return $this->updatePosted($request, $offerReturn, $postingService);
        }

        $this->ensureDraft($offerReturn);

        $validated = $request->validate([
            'party_type' => ['required', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', TenantRule::exists('offer_voucher_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.offer_voucher_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('offer_voucher_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $partyColumn = $validated['party_type'] === 'customer' ? 'customer_id' : 'supplier_id';

        $lines = OfferVoucherLine::with('jewelryItem', 'offerVoucher')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = OfferVoucherLine::with('offerVoucher')
            ->whereIn('id', $weightEntries->pluck('offer_voucher_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        $currentLineIds = $offerReturn->lines()->pluck('offer_voucher_line_id');

        foreach ($lines as $line) {
            $voucher = $line->offerVoucher;
            abort_if(
                ! $voucher
                    || $voucher->status !== 'posted'
                    || $voucher->party_type !== $validated['party_type']
                    || (int) $voucher->{$partyColumn} !== (int) $validated['party_id'],
                422,
                'إحدى القطع المختارة لا تنتمي لهذا الطرف أو السند غير مُرحّل.'
            );
            $alreadyOnThisReturn = $currentLineIds->contains($line->id);
            abort_if(
                ! $alreadyOnThisReturn && (! $line->jewelryItem || $line->jewelryItem->status !== 'in_stock'),
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
            abort_if(
                ! $alreadyOnThisReturn && ($line->jewelryItem->payout_status === 'paid' || $line->jewelryItem->hasPostedCustomerPayoutPayments()),
                422,
                'القطعة "'.$line->jewelryItem->item_code.'" بدأ تسديد قيمتها لصاحبها، لا يمكن إرجاعها.'
            );
        }

        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $validated['party_type'], ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        DB::transaction(function () use ($offerReturn, $validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['offer_voucher_line_id']);

            $offerReturn->update([
                'offer_voucher_id' => $firstSourceLine->offer_voucher_id,
                'return_date' => $validated['return_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $offerReturn->lines()->delete();

            foreach ($lines as $line) {
                $offerReturn->lines()->create([
                    'offer_voucher_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $offerReturn->lines()->create([
                    'offer_voucher_line_id' => $entry['offer_voucher_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }
        });

        if ($request->expectsJson()) {
            session()->flash('status', 'تم تحديث المرتجع.');

            return response()->json(['redirect' => route('offer-returns.show', $offerReturn)]);
        }

        // «تخطي المسودة» (من المميزات): يُرحَّل بعد التعديل مباشرة؛ تعذّر الترحيل يُبقيه مسودة مع السبب.
        $skip = \App\Support\DocumentEditFeatures::postIfSkipping('offer_return', fn () => $postingService->postOfferReturn($offerReturn->refresh()), fn ($e) => $this->missingSetupMessage($e));

        return redirect()->route('offer-returns.show', $offerReturn)->with(...match (true) {
            $skip === null => ['status', 'تم تحديث المرتجع.'],
            $skip['posted'] => ['status', 'تم تحديث المرتجع وترحيله.'],
            default => ['error', 'تم حفظ التعديل والمرتجع ما زال مسودة؛ تعذّر الترحيل: '.$skip['error']],
        });
    }

    /**
     * تصحيح مرتجع مُرحّل: التاريخ والملاحظات وأسباب الأسطر فقط — مجموعة القطع المرتجعة غير
     * قابلة للتغيير بعد الترحيل (راجع decisions.md). الصلاحية مفروضة بـmiddleware
     * `page-permission` (صفحة offer_returns، إجراء edit) على نفس الراوت.
     */
    private function updatePosted(Request $request, OfferReturn $offerReturn, PurchaseDocumentPostingService $postingService)
    {
        // تصحيح عام (V2): يغيّر مجموعة القطع/الأوزان أيضًا، بقيد مُعاد البناء وحركات تصحيح
        if ($request->boolean('correct_lines')) {
            $validated = $request->validate([
                'return_date' => ['required', 'date'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'line_ids' => ['nullable', 'array'],
                'line_ids.*' => ['required', 'integer', TenantRule::exists('offer_voucher_lines')],
                'reasons' => ['nullable', 'array'],
                'reasons.*' => ['nullable', 'string', 'max:500'],
                'weight_lines' => ['nullable', 'array'],
                'weight_lines.*.offer_voucher_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('offer_voucher_lines')],
                'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
                'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
            ]);

            $postingService->correctPostedOfferReturn($offerReturn, $validated, trim((string) $request->input('correction_reason', '')));

            $url = route('offer-returns.show', $offerReturn);
            $msg = 'تم تصحيح المرتجع المُرحّل '.$offerReturn->return_no.' وإعادة بناء قيده.';

            if ($request->expectsJson()) {
                session()->flash('status', $msg);

                return response()->json(['redirect' => $url]);
            }

            return redirect($url)->with('status', $msg);
        }

        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reasons' => ['nullable', 'array'],
            'reasons.*' => ['nullable', 'string', 'max:500'],
        ]);

        $postingService->updatePostedOfferReturn(
            $offerReturn,
            $validated,
            trim((string) $request->input('correction_reason', '')),
        );

        return redirect()->route('offer-returns.show', $offerReturn)
            ->with('status', 'تم تصحيح المرتجع المُرحّل '.$offerReturn->return_no.' وإعادة بناء قيده.');
    }

    private function ensureDraft(OfferReturn $offerReturn): void
    {
        abort_if($offerReturn->status !== 'draft', 422, 'لا يمكن التعديل على مرتجع مُرحّل.');
    }

    public function show(OfferReturn $offerReturn)
    {
        $offerReturn->load([
            'offerVoucher.customer', 'offerVoucher.supplier', 'createdBy', 'postedBy', 'canceledBy',
            'lines.jewelryItem.category', 'lines.offerVoucherLine.offerVoucher', 'lines.offerVoucherLine.category', 'lines.offerVoucherLine.warehouse',
            'journalEntry.lines.account',
        ]);

        // بيانات صفحة العرض V2: حركات المخزون (قطع + ذهب بالوزن) والتعليقات والمرفقات وسجل الأنشطة.
        $movements = \App\Models\ItemMovement::with('item.warehouse:id,name')
            ->where('ref_type', 'offer_return')->where('ref_id', $offerReturn->id)->get()
            ->map(fn ($m) => [
                'type' => $m->label(), 'name' => trim(($m->item?->name ?: '—').($m->item?->item_code ? ' · '.$m->item->item_code : '')),
                'warehouse' => $m->item?->warehouse?->name ?? '—', 'qty' => '−1', 'at' => $m->moved_at,
            ])
            ->concat(CategoryWeightMovement::with(['category:id,name', 'warehouse:id,name'])
                ->where('ref_type', 'offer_return')->where('ref_id', $offerReturn->id)->get()
                ->map(fn ($m) => [
                    'type' => $m->label(), 'name' => $m->category?->name ?? '—', 'warehouse' => $m->warehouse?->name ?? '—',
                    'qty' => ($m->direction() === 'out' ? '−' : '+').number_format((float) $m->weight_g, 3).' جم', 'at' => $m->moved_at,
                ]))
            ->sortBy('at')->values();
        $comments = $offerReturn->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $offerReturn->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', OfferReturn::class)->where('subject_id', $offerReturn->id)
            ->orderByDesc('id')->limit(50)->get();
        $prevId = OfferReturn::where('id', '>', $offerReturn->id)->min('id');
        $nextId = OfferReturn::where('id', '<', $offerReturn->id)->max('id');

        return view('offer-returns.show', [
            'offerReturn' => $offerReturn,
            'movements' => $movements, 'comments' => $comments, 'attachments' => $attachments, 'activity' => $activity,
            'prevReturnId' => $prevId, 'nextReturnId' => $nextId,
            'canEditPosted' => $offerReturn->status === 'posted'
                && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'posted')
                && $offerReturn->journal_entry_id
                && app(PagePermissionService::class)->allows(current_employee(), 'offer_returns', 'edit'),
        ]);
    }

    /** تعليق على المرتجع (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل المرتجع. */
    public function addComment(Request $request, OfferReturn $offerReturn)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $offerReturn->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $offerReturn, 'تعليق على مرتجع العرض '.$offerReturn->return_no);

        return redirect(route('offer-returns.show', $offerReturn).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالمرتجع (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, OfferReturn $offerReturn)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/offer-returns/'.$offerReturn->id, \App\Models\DocumentAttachment::DISK);
        $offerReturn->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $offerReturn, 'إرفاق ملف بمرتجع العرض '.$offerReturn->return_no);

        return redirect(route('offer-returns.show', $offerReturn).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(OfferReturn $offerReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === OfferReturn::class && (int) $attachment->document_id === $offerReturn->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(OfferReturn $offerReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === OfferReturn::class && (int) $attachment->document_id === $offerReturn->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $offerReturn, 'حذف مرفق من مرتجع العرض '.$offerReturn->return_no);

        return redirect()->route('offer-returns.show', $offerReturn)->with('status', 'حُذف المرفق.');
    }

    public function print(OfferReturn $offerReturn)
    {
        $offerReturn->load([
            'offerVoucher.customer', 'offerVoucher.supplier',
            'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.offerVoucherLine',
        ]);

        $template = PrintTemplate::resolveForType('offer_return');
        $config = PrintTemplateController::mergeConfigFor('offer_return', $template->config ?? []);
        $setting = Setting::current();
        $party = $offerReturn->offerVoucher->customer ?: $offerReturn->offerVoucher->supplier;

        $lines = $offerReturn->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem,
            unitPrice: (float) $line->offerVoucherLine->cost,
            lineTotal: (float) $line->offerVoucherLine->cost,
        ));

        $summary = new PrintSummary(
            docNo: $offerReturn->return_no,
            docDate: $offerReturn->return_date,
            status: $offerReturn->status,
            partyName: $offerReturn->offerVoucher->partyName(),
            subtotal: (float) $lines->sum('lineTotal'),
            tax: 0,
            total: (float) $lines->sum('lineTotal'),
            notes: $offerReturn->notes,
            partyPhone: $party?->phone,
            partyAddress: $party?->address,
            partyTaxNumber: $party?->tax_number,
            partyCommercialRegister: $party?->commercial_register,
            partyCode: $party?->number,
            partyIsSupplier: $party instanceof \App\Models\Supplier,
        );

        $title = 'مرتجع سند عرض';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.offer-return', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(OfferReturn $offerReturn, PurchaseDocumentPostingService $service)
    {
        try {
            $service->postOfferReturn($offerReturn);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('offer-returns.show', $offerReturn)->with('status', 'تم ترحيل مرتجع سند العرض.');
    }

    public function cancel(OfferReturn $offerReturn)
    {
        abort_if($offerReturn->status !== 'draft', 422, 'لا يمكن الإلغاء.');

        $offerReturn->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء المرتجع.');
    }
}
