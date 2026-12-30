<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintTemplate;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\QuotationReturn;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\SalesDocumentPostingService;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuotationReturnController extends Controller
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

        // فلاتر واجهة V2 (من/إلى تاريخ المرتجع + النوع كامل/جزئي + الترتيب + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $kind = in_array($request->query('kind'), ['full', 'part'], true) ? (string) $request->query('kind') : '';
        $sort = in_array($request->query('sort'), ['newest', 'oldest'], true) ? $request->query('sort') : 'newest';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($q) use ($selectedIds, $search, $dateFrom, $dateTo, $kind) {
            if ($selectedIds->isNotEmpty()) {
                $q->whereKey($selectedIds);
            }
            if ($search !== '') {
                $q->where(function ($sq) use ($search) {
                    $sq->where('return_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('quotation', fn ($qq) => $qq->where('quotation_no', 'like', "%{$search}%"));
                });
            }
            if ($dateFrom !== '') {
                $q->whereDate('return_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $q->whereDate('return_date', '<=', $dateTo);
            }
            // «كامل السند» = عدد أسطر المرتجع يساوي عدد أسطر سند الأمانة؛ «جزئي» = أقل منه.
            if ($kind !== '') {
                $op = $kind === 'full' ? '>=' : '<';
                $q->whereRaw('(select count(*) from quotation_return_lines where quotation_return_lines.quotation_return_id = quotation_returns.id) '.$op.' (select count(*) from quotation_lines where quotation_lines.quotation_id = quotation_returns.quotation_id)');
            }

            return $q;
        };

        $query = $applyFilters(QuotationReturn::with(['customer', 'quotation' => fn ($q) => $q->withCount('lines'), 'lines.quotationLine:id,line_total'])->withCount('lines'));
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $sort === 'oldest' ? $query->oldest()->orderBy('id') : $query->latest()->orderByDesc('id');

        $returns = $query->paginate($per)->withQueryString();

        $rawCounts = $applyFilters(QuotationReturn::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c)->all();
        $statusCounts = ['draft' => $rawCounts['draft'] ?? 0, 'posted' => $rawCounts['posted'] ?? 0, 'canceled' => $rawCounts['canceled'] ?? 0];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'kind' => $kind, 'per' => $per];

        $selectedReturns = $selectedIds->isNotEmpty()
            ? QuotationReturn::with('customer')->whereKey($selectedIds)->get()
                ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->customer->name])
            : collect();

        $summary = [
            'total' => QuotationReturn::count(),
            'draft' => QuotationReturn::where('status', 'draft')->count(),
            'posted' => QuotationReturn::where('status', 'posted')->count(),
        ];

        return view('quotation-returns.index', compact('returns', 'search', 'status', 'summary', 'selectedReturns', 'sort', 'statusCounts', 'filters'));
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json([]);
        }

        $returns = QuotationReturn::query()
            ->with('customer')
            ->where(function ($q) use ($term) {
                $q->where('return_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'number' => $r->return_no, 'name' => $r->customer->name]);

        return response()->json($returns);
    }

    public function create(Request $request)
    {
        $partyId = $request->query('party_id');
        $selectedParty = null;

        if ($partyId) {
            $customer = Customer::find($partyId);
            if ($customer) {
                $selectedParty = ['id' => $customer->id, 'name' => $customer->name, 'number' => $customer->number, 'type' => 'customer'];
            }
        }

        // واجهة V2: «مرتجع أمانة جديد» من صفحة السند تمرّر quotation_id لاختيار السند مسبقًا.
        $selectedQuotation = null;
        if ($request->filled('quotation_id')) {
            $q = Quotation::whereIn('status', ['draft', 'sent', 'approved'])->find($request->query('quotation_id'));
            $selectedQuotation = $q ? $this->quotationOption($q) : null;
            if ($selectedQuotation && $selectedQuotation['lines'] === []) {
                $selectedQuotation = null;
            }
        }

        return view('quotation-returns.create', compact('selectedParty', 'selectedQuotation'));
    }

    /**
     * بحث سندات الأمانة السارية التي فيها قطع قابلة للإرجاع (لواجهة V2): كل سند مع أسطره القابلة للإرجاع.
     * القطعة المخفية = سبق تحريرها أو ضمن مرتجع مسودة/مرحَّل آخر (نفس شرط returnableItems).
     */
    public function quotationOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        $quotations = Quotation::query()
            ->whereIn('status', ['draft', 'sent', 'approved'])
            ->with(['customer', 'lines.jewelryItem.category', 'lines.returnLines.quotationReturn'])
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                $w->where('quotation_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            }))
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn ($q) => $this->quotationOption($q, $request->integer('except') ?: null))
            ->filter(fn ($o) => $o['lines'] !== [])
            ->take(12)
            ->values();

        return response()->json($quotations);
    }

    /** @return array{id:int,no:string,customer_id:int,customer:string,date:?string,until:?string,status:string,hidden:int,lines:array} */
    private function quotationOption(Quotation $quotation, ?int $exceptReturnId = null): array
    {
        $quotation->loadMissing(['customer', 'lines.jewelryItem.category', 'lines.returnLines.quotationReturn']);
        $statusLabels = ['draft' => 'مسودة', 'sent' => 'ساري', 'approved' => 'ساري'];

        // $exceptReturnId: عند تعديل مسودة نتجاهل مرتجعها نفسه حتى تبقى قطعه القديمة قابلة للاختيار.
        $returnable = $quotation->lines->filter(function ($line) use ($exceptReturnId) {
            if ($line->released_at !== null || ! $line->jewelryItem || $line->jewelryItem->status !== 'reserved') {
                return false;
            }

            return ! $line->returnLines->contains(
                fn ($rl) => $rl->quotationReturn && (int) $rl->quotation_return_id !== (int) $exceptReturnId && in_array($rl->quotationReturn->status, ['draft', 'posted'], true)
            );
        })->values();

        return [
            'id' => $quotation->id,
            'no' => $quotation->quotation_no,
            'customer_id' => $quotation->customer_id,
            'customer' => $quotation->customer?->name ?? '—',
            'date' => $quotation->created_at?->format('Y/m/d'),
            'until' => $quotation->valid_until?->format('Y/m/d'),
            'status' => $statusLabels[$quotation->status] ?? $quotation->status,
            'hidden' => $quotation->lines->count() - $returnable->count(),
            'lines' => $returnable->map(fn ($line) => [
                'id' => $line->id,
                'code' => $line->jewelryItem->item_code,
                'name' => $line->jewelryItem->name ?: optional($line->jewelryItem->category)->name,
                'cat' => optional($line->jewelryItem->category)->name,
                'karat' => $line->jewelryItem->karat,
                'w' => (float) $line->jewelryItem->weight_g,
                'price' => (float) $line->line_total,
            ])->all(),
        ];
    }

    public function returnableItems(Request $request)
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
        ]);

        $quotations = Quotation::whereIn('status', ['draft', 'sent', 'approved'])
            ->where('customer_id', $validated['party_id'])
            ->with(['lines.jewelryItem.category', 'lines.returnLines.quotationReturn'])
            ->orderByDesc('created_at')
            ->get();

        $items = $quotations->flatMap(function ($quotation) {
            return $quotation->lines
                ->filter(function ($line) {
                    if ($line->released_at !== null || ! $line->jewelryItem || $line->jewelryItem->status !== 'reserved') {
                        return false;
                    }

                    return ! $line->returnLines->contains(
                        fn ($rl) => $rl->quotationReturn && in_array($rl->quotationReturn->status, ['draft', 'posted'], true)
                    );
                })
                ->map(function ($line) use ($quotation) {
                    return [
                        'line_id' => $line->id,
                        'invoice_no' => $quotation->quotation_no,
                        'item_code' => $line->jewelryItem->item_code,
                        'extra_number' => $line->jewelryItem->extra_number,
                        'model_number' => $line->jewelryItem->model_number,
                        'name' => $line->jewelryItem->name ?: optional($line->jewelryItem->category)->name,
                        'karat' => $line->jewelryItem->karat,
                        'weight_g' => (float) $line->jewelryItem->weight_g,
                        'cost' => (float) $line->line_total,
                        'image' => null,
                    ];
                });
        })->values();

        return response()->json([
            'invoices_count' => $quotations->count(),
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['required', 'integer', TenantRule::exists('quotation_lines')],
        ]);

        $lines = QuotationLine::with('jewelryItem', 'quotation', 'returnLines.quotationReturn')
            ->whereIn('id', $validated['line_ids'])
            ->get();

        foreach ($lines as $line) {
            $quotation = $line->quotation;
            abort_if(
                ! $quotation
                    || ! in_array($quotation->status, ['draft', 'sent', 'approved'], true)
                    || (int) $quotation->customer_id !== (int) $validated['party_id'],
                422,
                'إحدى القطع المختارة لا تنتمي لهذا العميل أو السند غير نشط.'
            );
            abort_if(
                ! $line->jewelryItem || $line->jewelryItem->status !== 'reserved' || $line->released_at !== null,
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد محجوزة لهذا العميل.'
            );
            $alreadyReturned = $line->returnLines->contains(
                fn ($rl) => $rl->quotationReturn && in_array($rl->quotationReturn->status, ['draft', 'posted'], true)
            );
            abort_if($alreadyReturned, 422, 'القطعة "'.$line->jewelryItem->item_code.'" عليها مرتجع سابق قائم.');
        }


        $return = DB::transaction(function () use ($validated, $lines) {
            $return = QuotationReturn::create([
                'return_no' => QuotationReturn::nextNumber(),
                'customer_id' => $validated['party_id'],
                'quotation_id' => $lines->first()->quotation_id,
                'return_date' => $validated['return_date'],
                'reason' => $validated['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($lines as $line) {
                $return->lines()->create([
                    'quotation_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                ]);
            }

            return $return;
        });

        $redirect = redirect()->route('quotation-returns.show', $return)->with('status', 'تم حفظ مرتجع سند الأمانة كمسودة رقم '.$return->return_no);

        // «حفظ وترحيل» (V2): بعد الحفظ يُرحَّل مباشرة بنفس منطق الترحيل؛ تعذّر الترحيل يُبقي المسودة مع رسالة الخطأ.
        if (($request->boolean('post_after_save') || \App\Support\DocumentEditFeatures::skipDraft('quotation_return')) && app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), 'quotation-returns.post')) {
            try {
                app(SalesDocumentPostingService::class)->postQuotationReturn($return->refresh());
                $return->update(['posted_by_employee_id' => current_employee()?->id]);
                $redirect = redirect()->route('quotation-returns.show', $return)->with('status', 'تم حفظ المرتجع '.$return->return_no.' وترحيله وتحرير القطع.');
            } catch (ValidationException $e) {
                $redirect = redirect()->route('quotation-returns.show', $return)->with('error', 'تم حفظ المرتجع كمسودة، لكن تعذّر ترحيله: '.collect($e->errors())->flatten()->first());
            }
        }

        // واجهة V2 تحفظ بـfetch: النجاح يرجع JSON فيه وجهة التحويل، وأخطاء التحقق 422 JSON تلقائيًا.
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function edit(QuotationReturn $quotationReturn)
    {
        if ($quotationReturn->status !== 'draft') {
            return redirect()->route('quotation-returns.show', $quotationReturn);
        }

        $quotationReturn->load([
            'customer',
            'lines.jewelryItem.category', 'lines.quotationLine.quotation',
        ]);

        $selectedParty = $quotationReturn->customer
            ? ['id' => $quotationReturn->customer->id, 'name' => $quotationReturn->customer->name, 'number' => $quotationReturn->customer->number, 'type' => 'customer']
            : null;

        $initialItems = $quotationReturn->lines->map(function ($line) {
            $item = $line->jewelryItem;
            $sourceLine = $line->quotationLine;

            return [
                'line_id' => $sourceLine->id,
                'invoice_no' => $sourceLine->quotation->quotation_no,
                'item_code' => $item->item_code,
                'extra_number' => $item->extra_number,
                'model_number' => $item->model_number,
                'name' => $item->name ?: optional($item->category)->name,
                'karat' => $item->karat,
                'weight_g' => (float) $item->weight_g,
                'cost' => (float) $sourceLine->line_total,
                'image' => null,
                'reason' => $line->reason,
            ];
        })->values()->all();

        $selectedQuotation = $quotationReturn->quotation ? $this->quotationOption($quotationReturn->quotation, $quotationReturn->id) : null;

        return view('quotation-returns.edit', [
            'quotationReturn' => $quotationReturn,
            'selectedParty' => $selectedParty,
            'initialItems' => $initialItems,
            'selectedQuotation' => $selectedQuotation,
            'selectedReasons' => $quotationReturn->lines->pluck('reason', 'quotation_line_id')->all(),
        ]);
    }

    public function update(Request $request, QuotationReturn $quotationReturn)
    {
        $this->ensureDraft($quotationReturn);

        $validated = $request->validate([
            'party_id' => ['required', 'integer'],
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['required', 'integer', TenantRule::exists('quotation_lines')],
        ]);

        $lines = QuotationLine::with('jewelryItem', 'quotation', 'returnLines.quotationReturn')
            ->whereIn('id', $validated['line_ids'])
            ->get();

        foreach ($lines as $line) {
            $quotation = $line->quotation;
            abort_if(
                ! $quotation
                    || ! in_array($quotation->status, ['draft', 'sent', 'approved'], true)
                    || (int) $quotation->customer_id !== (int) $validated['party_id'],
                422,
                'إحدى القطع المختارة لا تنتمي لهذا العميل أو السند غير نشط.'
            );
            abort_if(
                ! $line->jewelryItem || $line->jewelryItem->status !== 'reserved' || $line->released_at !== null,
                422,
                'القطعة "'.($line->jewelryItem->item_code ?? '').'" لم تعد محجوزة لهذا العميل.'
            );
            // نتجاهل مرتجع القطعة نفسها (المرتجع الجاري تعديله) عند فحص "هل عليها مرتجع سابق قائم"،
            // وإلا كل حفظ للتعديل يرفض قطعه الخاصة لأنها مرتبطة بهذا المرتجع نفسه
            $alreadyReturned = $line->returnLines
                ->where('quotation_return_id', '!=', $quotationReturn->id)
                ->contains(fn ($rl) => $rl->quotationReturn && in_array($rl->quotationReturn->status, ['draft', 'posted'], true));
            abort_if($alreadyReturned, 422, 'القطعة "'.$line->jewelryItem->item_code.'" عليها مرتجع سابق قائم.');
        }


        DB::transaction(function () use ($quotationReturn, $validated, $lines) {
            $quotationReturn->update([
                'customer_id' => $validated['party_id'],
                'quotation_id' => $lines->first()->quotation_id,
                'return_date' => $validated['return_date'],
                'reason' => $validated['notes'] ?? null,
            ]);

            $quotationReturn->lines()->delete();

            foreach ($lines as $line) {
                $quotationReturn->lines()->create([
                    'quotation_line_id' => $line->id,
                    'jewelry_item_id' => $line->jewelryItem->id,
                ]);
            }
        });

        $redirect = redirect()->route('quotation-returns.show', $quotationReturn)->with('status', 'تم تحديث المرتجع.');

        if (($request->boolean('post_after_save') || \App\Support\DocumentEditFeatures::skipDraft('quotation_return')) && app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), 'quotation-returns.post')) {
            try {
                app(SalesDocumentPostingService::class)->postQuotationReturn($quotationReturn->refresh());
                $quotationReturn->update(['posted_by_employee_id' => current_employee()?->id]);
                $redirect = redirect()->route('quotation-returns.show', $quotationReturn)->with('status', 'تم تحديث المرتجع وترحيله وتحرير القطع.');
            } catch (ValidationException $e) {
                $redirect = redirect()->route('quotation-returns.show', $quotationReturn)->with('error', 'تم حفظ التعديل، لكن تعذّر الترحيل: '.collect($e->errors())->flatten()->first());
            }
        }

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    private function ensureDraft(QuotationReturn $quotationReturn): void
    {
        abort_if($quotationReturn->status !== 'draft', 422, 'لا يمكن التعديل على مرتجع مُرحّل.');
    }

    public function show(QuotationReturn $quotationReturn)
    {
        $quotationReturn->load([
            'customer', 'quotation',
            'lines.jewelryItem.category', 'lines.quotationLine.quotation',
        ]);

        // بيانات إضافية لصفحة العرض V2 (الصفحة القديمة لا تستعملها): الموظفون والحركات والتعليقات والمرفقات وسجل الأنشطة.
        $quotationReturn->load(['createdBy:id,name', 'postedBy:id,name', 'canceledBy:id,name', 'quotation.lines']);
        $movements = \App\Models\ItemMovement::with('item:id,name,item_code')
            ->where('ref_type', 'quotation')->where('ref_no', $quotationReturn->return_no)->where('movement_type', 'released')->orderBy('moved_at')->orderBy('id')->get();
        $comments = $quotationReturn->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $quotationReturn->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', QuotationReturn::class)->where('subject_id', $quotationReturn->id)
            ->orderByDesc('id')->limit(50)->get();
        $prevReturnId = QuotationReturn::where('id', '>', $quotationReturn->id)->min('id');
        $nextReturnId = QuotationReturn::where('id', '<', $quotationReturn->id)->max('id');

        return view('quotation-returns.show', compact('quotationReturn', 'movements', 'comments', 'attachments', 'activity', 'prevReturnId', 'nextReturnId'));
    }

    /** تعليق على مرتجع سند الأمانة (V2). */
    public function addComment(Request $request, QuotationReturn $quotationReturn)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $quotationReturn->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $quotationReturn, 'تعليق على مرتجع سند الأمانة '.$quotationReturn->return_no);

        return redirect(route('quotation-returns.show', $quotationReturn).'#notes')->with('status', 'أُضيف التعليق.');
    }

    public function addAttachment(Request $request, QuotationReturn $quotationReturn)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.\App\Models\DocumentAttachment::MAX_KB, 'mimes:'.\App\Models\DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/quotation-returns/'.$quotationReturn->id, \App\Models\DocumentAttachment::DISK);
        $quotationReturn->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $quotationReturn, 'إرفاق ملف بمرتجع سند الأمانة '.$quotationReturn->return_no);

        return redirect(route('quotation-returns.show', $quotationReturn).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(QuotationReturn $quotationReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === QuotationReturn::class && (int) $attachment->document_id === $quotationReturn->id, 404);
        abort_unless(Storage::disk(\App\Models\DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(\App\Models\DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    public function removeAttachment(QuotationReturn $quotationReturn, \App\Models\DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === QuotationReturn::class && (int) $attachment->document_id === $quotationReturn->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(\App\Models\DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $quotationReturn, 'حذف مرفق من مرتجع سند الأمانة '.$quotationReturn->return_no);

        return redirect()->route('quotation-returns.show', $quotationReturn)->with('status', 'حُذف المرفق.');
    }

    public function print(QuotationReturn $quotationReturn)
    {
        $quotationReturn->load([
            'customer', 'lines.jewelryItem.category', 'lines.jewelryItem.images', 'lines.jewelryItem.variantValues.definition',
            'lines.quotationLine',
        ]);

        $template = PrintTemplate::resolveForType('quotation_return');
        $config = PrintTemplateController::mergeConfigFor('quotation_return', $template->config ?? []);
        $setting = Setting::current();

        $lines = $quotationReturn->lines->map(fn ($line) => new PrintableLine(
            jewelryItem: $line->jewelryItem,
            unitPrice: (float) $line->quotationLine->unit_price,
            lineTotal: (float) $line->quotationLine->line_total,
        ));

        $summary = new PrintSummary(
            docNo: $quotationReturn->return_no,
            docDate: $quotationReturn->return_date,
            status: $quotationReturn->status,
            partyName: $quotationReturn->customer->name,
            subtotal: (float) $lines->sum('lineTotal'),
            tax: 0,
            total: (float) $lines->sum('lineTotal'),
            notes: $quotationReturn->reason,
            partyPhone: $quotationReturn->customer?->phone,
            partyAddress: $quotationReturn->customer?->address,
            partyTaxNumber: $quotationReturn->customer?->tax_number,
            partyCommercialRegister: $quotationReturn->customer?->commercial_register,
            partyCode: $quotationReturn->customer?->number,
        );

        $title = 'مرتجع سند أمانة';
        $qrDataUri = $config['show_qr_code'] ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total) : null;

        return view('print.quotation-return', compact('summary', 'lines', 'config', 'setting', 'qrDataUri', 'title'));
    }

    public function post(QuotationReturn $quotationReturn, SalesDocumentPostingService $service)
    {
        try {
            $service->postQuotationReturn($quotationReturn);
            $quotationReturn->update(['posted_by_employee_id' => current_employee()?->id]);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', $this->missingSetupMessage($e));
        }

        return redirect()->route('quotation-returns.show', $quotationReturn)->with('status', 'تم ترحيل المرتجع وتحرير القطع.');
    }

    public function cancel(QuotationReturn $quotationReturn)
    {
        abort_if($quotationReturn->status !== 'draft', 422, 'لا يمكن الإلغاء.');

        $quotationReturn->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);

        return back()->with('status', 'تم إلغاء المرتجع.');
    }
}
