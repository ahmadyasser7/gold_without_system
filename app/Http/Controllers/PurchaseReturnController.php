<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnLine;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\PagePermissionService;
use App\Services\PurchaseDocumentPostingService;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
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

        $query = PurchaseReturn::with('purchaseInvoice.customer', 'purchaseInvoice.supplier')->withCount('lines');
        if ($selectedIds->isNotEmpty()) {
            $query->whereKey($selectedIds);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('return_no', 'like', "%{$search}%")
                    ->orWhereHas('purchaseInvoice', fn ($sq) => $sq
                        ->where('walk_in_name', 'like', "%{$search}%")
                        ->orWhere('walk_in_phone', 'like', "%{$search}%"))
                    ->orWhereHas('purchaseInvoice.customer', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('purchaseInvoice.supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $returns = $query->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        $selectedReturns = $selectedIds->isNotEmpty()
            ? PurchaseReturn::with('purchaseInvoice.customer', 'purchaseInvoice.supplier')->whereKey($selectedIds)->get()
                ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->purchaseInvoice->partyName()])
            : collect();

        $summary = [
            'total' => PurchaseReturn::count(),
            'draft' => PurchaseReturn::where('status', 'draft')->count(),
            'posted' => PurchaseReturn::where('status', 'posted')->count(),
        ];

        return view('purchase-returns.index', compact('returns', 'search', 'status', 'summary', 'selectedReturns'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $returns = PurchaseReturn::query()
            ->with('purchaseInvoice.customer', 'purchaseInvoice.supplier')
            ->where(function ($q) use ($term) {
                $q->where('return_no', 'like', "%{$term}%")
                    ->orWhereHas('purchaseInvoice', fn ($sq) => $sq
                        ->where('walk_in_name', 'like', "%{$term}%")
                        ->orWhere('walk_in_phone', 'like', "%{$term}%"))
                    ->orWhereHas('purchaseInvoice.customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                    ->orWhereHas('purchaseInvoice.supplier', fn ($sq) => $sq->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->purchaseInvoice->partyName()]);

        return response()->json($returns);
    }

    public function create(Request $request)
    {
        $sourceInvoice = null;
        if ($request->filled('invoice_id')) {
            $sourceInvoice = PurchaseInvoice::with(['customer', 'supplier'])
                ->where('status', 'posted')
                ->findOrFail((int) $request->query('invoice_id'));
        }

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

        return view('purchase-returns.create', compact('selectedParty', 'sourceInvoice'));
    }

    public function returnableItems(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => ['nullable', 'integer'],
            'party_type' => ['nullable', 'required_without:invoice_id', 'in:customer,supplier'],
            'party_id' => ['nullable', 'required_without:invoice_id', 'integer'],
        ]);

        $invoices = PurchaseInvoice::where('status', 'posted')
            ->when(isset($validated['invoice_id']), fn ($query) => $query->whereKey($validated['invoice_id']))
            ->when(! isset($validated['invoice_id']), function ($query) use ($validated) {
                $partyColumn = $validated['party_type'] === 'customer' ? 'customer_id' : 'supplier_id';

                $query->where('party_type', $validated['party_type'])
                    ->where($partyColumn, $validated['party_id']);
            })
            ->with(['lines.jewelryItem.category', 'lines.images', 'lines.category', 'lines.warehouse'])
            ->orderByDesc('invoice_date')
            ->get();

        $items = $invoices->flatMap(function ($invoice) {
            return $invoice->lines
                ->filter(fn ($line) => $line->line_type !== 'weight_pool' && $line->jewelryItem && $line->jewelryItem->status === 'in_stock')
                ->map(function ($line) use ($invoice) {
                    $image = $line->images->first();

                    return [
                        'line_id' => $line->id,
                        'invoice_no' => $invoice->invoice_no,
                        'item_code' => $line->jewelryItem->item_code,
                        'extra_number' => $line->extra_number,
                        'model_number' => $line->model_number,
                        'name' => $line->name ?: optional($line->category)->name,
                        'karat' => $line->karat,
                        'weight_g' => (float) $line->weight_g,
                        'cost' => (float) $line->cost,
                        'image' => $image ? Storage::url($image->path) : null,
                    ];
                });
        })->values();

        // المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": أسطر weight_pool
        // القابلة للإرجاع (جزئيًا أو كليًا) من نفس الفواتير — نفس نمط SalesReturnController
        // بالضبط (راجع weight_lines هناك)، فقط المصدر هنا purchase_invoice_lines/
        // purchase_return_lines بدل sales.
        $weightPoolLines = $invoices->flatMap(fn ($invoice) => $invoice->lines->where('line_type', 'weight_pool'));

        $returnedByLine = PurchaseReturnLine::query()
            ->where('line_type', 'weight_pool')
            ->whereIn('purchase_invoice_line_id', $weightPoolLines->pluck('id'))
            ->whereHas('purchaseReturn', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('purchase_invoice_line_id, SUM(weight_g_returned) as total_returned')
            ->groupBy('purchase_invoice_line_id')
            ->pluck('total_returned', 'purchase_invoice_line_id');

        $weightLines = $invoices->flatMap(function ($invoice) use ($returnedByLine) {
            return $invoice->lines->where('line_type', 'weight_pool')->map(function ($line) use ($invoice, $returnedByLine) {
                $returned = (float) ($returnedByLine[$line->id] ?? 0);
                $remaining = round((float) $line->weight_g - $returned, 3);

                return [
                    'line_id' => $line->id,
                    'invoice_id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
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
            'invoices_count' => $invoices->count(),
            'items' => $items,
            'weight_lines' => $weightLines,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'source_invoice_id' => ['nullable', 'integer'],
            'party_type' => ['nullable', 'required_without:source_invoice_id', 'in:customer,supplier'],
            'party_id' => ['nullable', 'required_without:source_invoice_id', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', 'distinct', TenantRule::exists('purchase_invoice_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.purchase_invoice_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('purchase_invoice_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $sourceInvoice = isset($validated['source_invoice_id'])
            ? PurchaseInvoice::where('status', 'posted')->findOrFail($validated['source_invoice_id'])
            : null;
        $partyColumn = ($validated['party_type'] ?? null) === 'customer' ? 'customer_id' : 'supplier_id';

        $lines = PurchaseInvoiceLine::with('jewelryItem', 'purchaseInvoice')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = PurchaseInvoiceLine::with('purchaseInvoice')
            ->whereIn('id', $weightEntries->pluck('purchase_invoice_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        foreach ($lines as $line) {
            $invoice = $line->purchaseInvoice;
            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : ($invoice->party_type !== $validated['party_type']
                            || (int) $invoice->{$partyColumn} !== (int) $validated['party_id'])),
                422,
                'إحدى القطع المختارة لا تنتمي لهذا الطرف أو الفاتورة غير مُرحّلة.'
            );
            abort_if(
                ! $line->jewelryItem || $line->jewelryItem->status !== 'in_stock',
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
        }

        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $sourceInvoice, $validated['party_type'] ?? null, ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        $return = DB::transaction(function () use ($validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['purchase_invoice_line_id']);

            $return = PurchaseReturn::create([
                'return_no' => PurchaseReturn::nextNumber(),
                'purchase_invoice_id' => $firstSourceLine->purchase_invoice_id,
                'return_date' => $validated['return_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($lines as $line) {
                $return->lines()->create([
                    'purchase_invoice_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $return->lines()->create([
                    'purchase_invoice_line_id' => $entry['purchase_invoice_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }

            return $return;
        });

        // «تخطي المسودة» (من المميزات): يُرحَّل بعد الحفظ مباشرة؛ تعذّر الترحيل يُبقيه مسودة مع السبب.
        $skip = \App\Support\DocumentEditFeatures::postIfSkipping('purchase_return', fn () => app(PurchaseDocumentPostingService::class)->postPurchaseReturn($return->refresh()), fn ($e) => $this->missingSetupMessage($e));

        return redirect()->route('purchase-returns.show', $return)->with(...match (true) {
            $skip === null => ['status', 'تم حفظ المرتجع كمسودة رقم '.$return->return_no],
            $skip['posted'] => ['status', 'تم حفظ المرتجع وترحيله رقم '.$return->return_no],
            default => ['error', 'تم حفظ المرتجع كمسودة رقم '.$return->return_no.'، لكن تعذّر ترحيله: '.$skip['error']],
        });
    }

    /**
     * تحقق سيرفر صارم لأسطر مرتجع الوزن (weight_pool) قبل الحفظ كمسودة — نفس نمط
     * SalesReturnController::validateWeightReturnEntries() بالضبط، مع فرق واحد: الطرف
     * هنا قد يكون عميلًا أو موردًا (مرتجع الشراء يخدم الاثنين). التحقق النهائي القاطع
     * (بما فيه كفاية الرصيد الفعلي) يبقى بوقت الترحيل الفعلي (postPurchaseReturn) لأن
     * مستندات أخرى قد تُرحّل بينما هذا المرتجع لا يزال مسودة.
     *
     * @param  \Illuminate\Support\Collection  $weightEntries
     * @param  \Illuminate\Support\Collection  $weightSourceLines
     */
    private function validateWeightReturnEntries($weightEntries, $weightSourceLines, ?PurchaseInvoice $sourceInvoice, ?string $partyType, ?int $partyId): void
    {
        $partyColumn = $partyType === 'customer' ? 'customer_id' : 'supplier_id';

        foreach ($weightEntries as $entry) {
            $sourceLine = $weightSourceLines->get($entry['purchase_invoice_line_id']);
            $invoice = $sourceLine->purchaseInvoice;

            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : ($invoice->party_type !== $partyType || (int) $invoice->{$partyColumn} !== (int) $partyId)),
                422,
                'أحد أسطر ذهب الوزن لا ينتمي لهذا الطرف أو الفاتورة غير مُرحّلة.'
            );

            $alreadyReturned = (float) PurchaseReturnLine::where('purchase_invoice_line_id', $sourceLine->id)
                ->where('line_type', 'weight_pool')
                ->whereHas('purchaseReturn', fn ($q) => $q->where('status', 'posted'))
                ->sum('weight_g_returned');
            $remaining = round((float) $sourceLine->weight_g - $alreadyReturned, 3);

            abort_if(
                (float) $entry['weight_g_returned'] > $remaining + 0.0005,
                422,
                'وزن المرتجع ('.number_format((float) $entry['weight_g_returned'], 3).' جم) أكبر من المتاح للإرجاع ('.number_format(max(0, $remaining), 3).' جم) لأحد أسطر ذهب الوزن.'
            );
        }
    }

    public function edit(PurchaseReturn $purchaseReturn)
    {
        if (! in_array($purchaseReturn->status, ['draft', 'posted'], true)) {
            return redirect()->route('purchase-returns.show', $purchaseReturn);
        }

        if ($denial = \App\Support\DocumentEditFeatures::editDenial(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, (string) $purchaseReturn->status)) {
            return redirect()->route('purchase-returns.show', $purchaseReturn)->with('error', $denial);
        }

        // نفس شرط الخدمة: بلا قيد مرتبط لا يوجد ما يُعاد بناؤه.
        if ($purchaseReturn->status === 'posted' && ! $purchaseReturn->journal_entry_id) {
            return redirect()->route('purchase-returns.show', $purchaseReturn)
                ->with('error', 'المرتجع المُرحّل بلا قيد محاسبي مرتبط — لا يمكن تصحيحه. راجع الحسابات أولًا.');
        }

        $purchaseReturn->load([
            'purchaseInvoice.customer', 'purchaseInvoice.supplier',
            'lines.jewelryItem.images', 'lines.purchaseInvoiceLine.category', 'lines.purchaseInvoiceLine.purchaseInvoice',
        ]);

        // الفاتورة المصدر قد تكون مفقودة ببيانات قديمة (المرتجع يشير لأسطر فواتير عبر أسطره)،
        // ففكّها بلا حارس كان يعطي 500 على فتح صفحة التعديل.
        $invoice = $purchaseReturn->purchaseInvoice;
        $selectedParty = match (true) {
            $invoice?->party_type === 'customer' => $invoice->customer
                ? ['id' => $invoice->customer->id, 'name' => $invoice->customer->name, 'number' => $invoice->customer->number, 'type' => 'customer']
                : null,
            $invoice?->party_type === 'supplier' => $invoice->supplier
                ? ['id' => $invoice->supplier->id, 'name' => $invoice->supplier->name, 'number' => $invoice->supplier->number, 'type' => 'supplier']
                : null,
            default => null,
        };

        $initialItems = $purchaseReturn->lines->where('line_type', '!=', 'weight_pool')->map(function ($line) {
            $item = $line->jewelryItem;
            $sourceLine = $line->purchaseInvoiceLine;
            $image = $item->images->first();

            return [
                'line_id' => $sourceLine->id,
                'invoice_no' => $sourceLine->purchaseInvoice->invoice_no,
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

        // المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": أسطر مرتجع الوزن
        // الحالية بهذا المرتجع (لا يزال مسودة) — line_id هنا = purchase_invoice_line_id
        // (نفس مفتاح returnableItems الأصلي لسطر الفاتورة)، عشان JS الواجهة يطابقها بنفس القائمة.
        $initialWeightLines = $purchaseReturn->lines->where('line_type', 'weight_pool')->map(fn ($line) => [
            'line_id' => $line->purchase_invoice_line_id,
            'weight_g_returned' => (float) $line->weight_g_returned,
            'reason' => $line->reason,
        ])->values()->all();

        return view('purchase-returns.edit', [
            'purchaseReturn' => $purchaseReturn,
            'selectedParty' => $selectedParty,
            'sourceInvoice' => $invoice,
            'initialItems' => $initialItems,
            'initialWeightLines' => $initialWeightLines,
        ]);
    }

    public function update(Request $request, PurchaseReturn $purchaseReturn, PurchaseDocumentPostingService $postingService)
    {
        \App\Support\DocumentEditFeatures::abortUnlessEditable(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, (string) $purchaseReturn->status);

        if ($purchaseReturn->status === 'posted') {
            return $this->updatePosted($request, $purchaseReturn, $postingService);
        }

        $this->ensureDraft($purchaseReturn);

        $validated = $request->validate([
            'source_invoice_id' => ['nullable', 'integer'],
            'party_type' => ['nullable', 'required_without:source_invoice_id', 'in:customer,supplier'],
            'party_id' => ['nullable', 'required_without:source_invoice_id', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['nullable', 'array'],
            'line_ids.*' => ['required', 'integer', 'distinct', TenantRule::exists('purchase_invoice_lines')],
            'reasons' => ['nullable', 'array'],
            'weight_lines' => ['nullable', 'array'],
            'weight_lines.*.purchase_invoice_line_id' => ['required_with:weight_lines', 'integer', 'distinct', TenantRule::exists('purchase_invoice_lines')],
            'weight_lines.*.weight_g_returned' => ['required_with:weight_lines', 'numeric', 'min:0.001'],
            'weight_lines.*.reason' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_if(empty($validated['line_ids']) && empty($validated['weight_lines']), 422, 'المرتجع يحتاج سطر واحد على الأقل.');

        $sourceInvoice = isset($validated['source_invoice_id'])
            ? PurchaseInvoice::where('status', 'posted')->findOrFail($validated['source_invoice_id'])
            : null;
        $partyColumn = ($validated['party_type'] ?? null) === 'customer' ? 'customer_id' : 'supplier_id';

        $lines = PurchaseInvoiceLine::with('jewelryItem', 'purchaseInvoice')
            ->whereIn('id', $validated['line_ids'] ?? [])
            ->get();

        $weightEntries = collect($validated['weight_lines'] ?? []);
        $weightSourceLines = PurchaseInvoiceLine::with('purchaseInvoice')
            ->whereIn('id', $weightEntries->pluck('purchase_invoice_line_id'))
            ->where('line_type', 'weight_pool')
            ->get()
            ->keyBy('id');

        abort_if($weightEntries->count() !== $weightSourceLines->count(), 422, 'أحد أسطر ذهب الوزن المختارة غير صالح.');

        $currentLineIds = $purchaseReturn->lines()->pluck('purchase_invoice_line_id');

        foreach ($lines as $line) {
            $invoice = $line->purchaseInvoice;
            abort_if(
                ! $invoice
                    || $invoice->status !== 'posted'
                    || ($sourceInvoice
                        ? (int) $invoice->id !== (int) $sourceInvoice->id
                        : ($invoice->party_type !== $validated['party_type']
                            || (int) $invoice->{$partyColumn} !== (int) $validated['party_id'])),
                422,
                'إحدى القطع المختارة لا تنتمي لهذا الطرف أو الفاتورة غير مُرحّلة.'
            );
            $alreadyOnThisReturn = $currentLineIds->contains($line->id);
            abort_if(
                ! $alreadyOnThisReturn && (! $line->jewelryItem || $line->jewelryItem->status !== 'in_stock'),
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد متاحة للإرجاع.'
            );
        }

        // نفس تحقق store()؛ أسطر هذا المرتجع الحالية لا تزال draft فلا تُحتسب ضمن
        // "المُرجَع سابقًا" (مصدره مقصور على مرتجعات status=posted فقط).
        $this->validateWeightReturnEntries($weightEntries, $weightSourceLines, $sourceInvoice, $validated['party_type'] ?? null, ($validated['party_id'] ?? '') !== '' ? (int) $validated['party_id'] : null);

        DB::transaction(function () use ($purchaseReturn, $validated, $lines, $weightEntries, $weightSourceLines) {
            $firstSourceLine = $lines->first() ?? $weightSourceLines->get($weightEntries->first()['purchase_invoice_line_id']);

            $purchaseReturn->update([
                'purchase_invoice_id' => $firstSourceLine->purchase_invoice_id,
                'return_date' => $validated['return_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchaseReturn->lines()->delete();

            foreach ($lines as $line) {
                $purchaseReturn->lines()->create([
                    'purchase_invoice_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                    'line_type' => 'serialized',
                    'reason' => $validated['reasons'][$line->id] ?? null,
                ]);
            }

            foreach ($weightEntries as $entry) {
                $purchaseReturn->lines()->create([
                    'purchase_invoice_line_id' => $entry['purchase_invoice_line_id'],
                    'jewelry_item_id' => null,
                    'line_type' => 'weight_pool',
                    'weight_g_returned' => $entry['weight_g_returned'],
                    'reason' => $entry['reason'] ?? null,
                ]);
            }
        });

        $skip = \App\Support\DocumentEditFeatures::postIfSkipping('purchase_return', fn () => $postingService->postPurchaseReturn($purchaseReturn->refresh()), fn ($e) => $this->missingSetupMessage($e));

        return redirect()->route('purchase-returns.show', $purchaseReturn)->with(...match (true) {
            $skip === null => ['status', 'تم تحديث المرتجع.'],
            $skip['posted'] => ['status', 'تم تحديث المرتجع وترحيله.'],
            default => ['error', 'تم حفظ التعديل والمرتجع ما زال مسودة؛ تعذّر الترحيل: '.$skip['error']],
        });
    }

    /**
     * تصحيح مرتجع مُرحّل: التاريخ والملاحظات وأسباب الأسطر فقط — مجموعة القطع المرتجعة غير
     * قابلة للتغيير بعد الترحيل (راجع decisions.md). الصلاحية مفروضة بـmiddleware
     * `page-permission` (صفحة purchase_returns، إجراء edit) على نفس الراوت.
     */
    private function updatePosted(Request $request, PurchaseReturn $purchaseReturn, PurchaseDocumentPostingService $postingService)
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reasons' => ['nullable', 'array'],
            'reasons.*' => ['nullable', 'string', 'max:500'],
        ]);

        $postingService->updatePostedPurchaseReturn(
            $purchaseReturn,
            $validated,
            trim((string) $request->input('correction_reason', '')),
        );

        return redirect()->route('purchase-returns.show', $purchaseReturn)
            ->with('status', 'تم تصحيح المرتجع المُرحّل '.$purchaseReturn->return_no.' وإعادة بناء قيده.');
    }

    private function ensureDraft(PurchaseReturn $purchaseReturn): void
    {
        abort_if($purchaseReturn->status !== 'draft', 422, 'لا يمكن التعديل على مرتجع مُرحّل.');
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load([
            'purchaseInvoice.customer', 'purchaseInvoice.supplier',
            'lines.jewelryItem.category', 'lines.purchaseInvoiceLine.purchaseInvoice', 'lines.purchaseInvoiceLine.category',
            'journalEntry.lines.account',
        ]);

        return view('purchase-returns.show', [
            'purchaseReturn' => $purchaseReturn,
            'canEditPosted' => $purchaseReturn->status === 'posted'
                && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'posted')
                && $purchaseReturn->journal_entry_id
                && ! $purchaseReturn->lines->contains(fn ($line) => $line->line_type === 'weight_pool')
                && app(PagePermissionService::class)->allows(current_employee(), 'purchase_returns', 'edit'),
        ]);
    }

    public function print(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load([
            'purchaseInvoice.customer', 'purchaseInvoice.supplier',
            'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.purchaseInvoiceLine',
        ]);

        $template = PrintTemplate::resolveForType('purchase_return');
        $config = PrintTemplateController::mergeConfigFor('purchase_return', $template->config ?? []);
        $setting = Setting::current();
        $party = $purchaseReturn->purchaseInvoice->customer ?: $purchaseReturn->purchaseInvoice->supplier;

        $lines = $purchaseReturn->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem,
            unitPrice: (float) $line->purchaseInvoiceLine->cost,
            lineTotal: (float) $line->purchaseInvoiceLine->cost,
        ));

        $summary = new PrintSummary(
            docNo: $purchaseReturn->return_no,
            docDate: $purchaseReturn->return_date,
            status: $purchaseReturn->status,
            partyName: $purchaseReturn->purchaseInvoice->partyName(),
            subtotal: (float) $lines->sum('lineTotal'),
            tax: 0,
            total: (float) $lines->sum('lineTotal'),
            notes: $purchaseReturn->notes,
            partyPhone: $party?->phone ?: $purchaseReturn->purchaseInvoice->walk_in_phone,
            partyAddress: $party?->address,
            partyTaxNumber: $party?->tax_number,
            partyCommercialRegister: $party?->commercial_register,
            partyCode: $party?->number,
            partyIsSupplier: $party instanceof \App\Models\Supplier,
        );

        $title = 'مرتجع شراء';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.purchase-return', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(PurchaseReturn $purchaseReturn, PurchaseDocumentPostingService $service)
    {
        try {
            $service->postPurchaseReturn($purchaseReturn);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('purchase-returns.show', $purchaseReturn)->with('status', 'تم ترحيل المرتجع.');
    }

    public function cancel(PurchaseReturn $purchaseReturn)
    {
        abort_if($purchaseReturn->status !== 'draft', 422, 'لا يمكن الإلغاء.');

        $purchaseReturn->update(['status' => 'canceled']);

        return back()->with('status', 'تم إلغاء المرتجع.');
    }
}
