<?php

namespace App\Http\Controllers;

use App\Models\DocumentAttachment;
use App\Models\PriceQuote;
use App\Models\PriceQuoteLine;
use App\Models\PriceQuoteReturn;
use App\Services\ActivityLogger;
use App\Services\PriceQuoteAccountingService;
use App\Services\PriceQuoteService;
use App\Support\PrintSummary;
use App\Support\SalesLineTaxCalculator;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** «مرتجع عروض الأسعار»: إعادة وزن من العرض (كله أو جزء) بلا أي أثر محاسبي. */
class PriceQuoteReturnController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['active', 'canceled'], true) ? $request->query('status') : 'all';

        // فلاتر واجهة V2 (من/إلى تاريخ المرتجع + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($query) use ($search, $dateFrom, $dateTo) {
            return $query
                ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                    $q->where('return_no', 'like', "%{$search}%")
                        ->orWhereHas('priceQuote', fn ($p) => $p->where(fn ($w) => $w->where('quote_no', 'like', "%{$search}%")
                            ->orWhere('walk_in_name', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"))));
                }))
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('return_date', '<=', $dateTo));
        };

        $returns = $applyFilters(PriceQuoteReturn::with(['priceQuote.customer', 'lines.quoteLine']))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')->paginate($per)->withQueryString();

        $counts = $applyFilters(PriceQuoteReturn::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c)->all();
        $statusCounts = ['active' => $counts['active'] ?? 0, 'canceled' => $counts['canceled'] ?? 0];
        $statusCounts['all'] = array_sum($statusCounts);
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'per' => $per];

        // القيمة (بالتناسب من سعر سطر العرض) والوزن لكل مرتجع في الصفحة.
        $amounts = $returns->getCollection()->mapWithKeys(fn (PriceQuoteReturn $r) => [$r->id => self::amountsOf($r)]);

        return view('price-quote-returns.index', compact('returns', 'search', 'status', 'statusCounts', 'filters', 'amounts'));
    }

    /**
     * قيمة المرتجع وضريبته ووزنه، بالتناسب من سعر سطر العرض (غير مخزّنة). يحتاج lines.quoteLine محمّلة.
     *
     * @return array{weight: float, subtotal: float, tax: float, total: float}
     */
    public static function amountsOf(PriceQuoteReturn $return): array
    {
        $weight = 0.0;
        $subtotal = 0.0;
        $tax = 0.0;
        $total = 0.0;
        foreach ($return->lines as $line) {
            $amounts = SalesLineTaxCalculator::calculate($line->quoteLine->priceForWeight((float) $line->weight_g), 0.0, 'new', $line->quoteLine->tax_mode);
            $weight += (float) $line->weight_g;
            $subtotal += $amounts['subtotal'];
            $tax += $amounts['tax'];
            $total += $amounts['total'];
        }

        return ['weight' => round($weight, 3), 'subtotal' => round($subtotal, 2), 'tax' => round($tax, 2), 'total' => round($total, 2)];
    }

    public function create(Request $request, PriceQuoteService $service)
    {
        $quote = $request->filled('price_quote_id')
            ? PriceQuote::with(['customer', 'lines.category'])->findOrFail((int) $request->query('price_quote_id'))
            : null;

        $openQuotes = PriceQuote::with('customer')
            ->withReturnableWeight()
            ->orderByDesc('id')->limit(300)->get();

        $v2Quotes = $this->v2Quotes($openQuotes, $quote, $service);

        return view('price-quote-returns.create', [
            'quote' => $quote,
            'progress' => $quote ? $service->progress($quote) : null,
            // العروض التي بقي منها شيء لدى العميل فقط.
            'openQuotes' => $openQuotes,
            'v2Quotes' => $v2Quotes,
            'editing' => null,
        ]);
    }

    /**
     * واجهة V2: العروض التي بقي منها وزن مع أسطرها وتقدّمها، لتُختار وتُحسب قيمها فوريًا في الصفحة (العرض المطلوب بالرابط يُضاف ولو لم يبقَ منه شيء ليظهر السبب).
     * «المباع» = بفواتير مرحّلة فقط؛ مسودة الفاتورة لا تحجب الإرجاع (تظهر كعدد «مسودة»). عند تعديل مرتجع تُستثنى أوزانه من «المرتجع سابقًا» ويُرسل ما أُرجع فعلًا (cur).
     *
     * @return array<int, array<string, mixed>>
     */
    private function v2Quotes($openQuotes, ?PriceQuote $quote, PriceQuoteService $service, ?PriceQuoteReturn $editing = null): array
    {
        $current = $editing ? $editing->lines->pluck('weight_g', 'price_quote_line_id') : collect();

        return $openQuotes->when($quote && ! $openQuotes->contains('id', $quote->id), fn ($c) => $c->prepend($quote))
            ->load('lines.category')
            ->map(function (PriceQuote $q) use ($service, $editing, $current) {
                $progress = $service->progress($q, null, $editing?->id);

                return [
                    'id' => $q->id, 'no' => $q->quote_no, 'party' => $q->partyName(), 'walkIn' => ! $q->customer_id,
                    'date' => $q->quote_date->format('Y/m/d'), 'status' => $progress['status'],
                    'remaining' => $progress['totals']['return_remaining'],
                    'lines' => $q->lines->map(fn (PriceQuoteLine $l) => [
                        'id' => $l->id, 'cat' => trim(($l->category?->name ?? '—').' — عيار '.($l->category?->karat ?? '—')), 'desc' => (string) $l->description,
                        'price' => (float) $l->price, 'weight' => (float) $l->weight_g, 'tax' => $l->tax_mode,
                        'sold' => $progress['lines'][$l->id]['sold_posted'], 'draft' => $progress['lines'][$l->id]['draft'],
                        'returned' => $progress['lines'][$l->id]['returned'], 'remaining' => $progress['lines'][$l->id]['return_remaining'],
                        'cur' => $current->has($l->id) ? (float) $current->get($l->id) : null,
                    ])->values()->all(),
                ];
            })->values()->all();
    }

    /**
     * مرحلة التحقق والحساب المشتركة بين الحفظ (store) ومعاينة الأثر (entryPreview): قراءة فقط — لا تكتب شيئًا.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'price_quote_id' => ['required', 'integer', TenantRule::exists('price_quotes')],
            'return_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'weights' => ['required', 'array'],
            'weights.*' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    /**
     * معاينة أثر المرتجع على قيد العرض (V2): تحقق الحفظ نفسه (الوزن لا يتجاوز المتبقي) ثم أسطر قيد التسوية في الذاكرة فقط — لا شيء يُكتب. 422 JSON عند الخطأ.
     */
    public function entryPreview(Request $request, PriceQuoteService $service, PriceQuoteAccountingService $accounting)
    {
        return \App\Support\DryRun::run(function () use ($request, $service, $accounting) {
            $validated = $this->validated($request);
            $quote = PriceQuote::findOrFail($validated['price_quote_id']);
            $subtotal = 0.0;
            $tax = 0.0;
            foreach ($service->selectWeights($quote, $validated['weights'], forReturn: true, excludeReturnId: $request->integer('return_id') ?: null) as $row) {
                $amounts = SalesLineTaxCalculator::calculate($row['line']->priceForWeight($row['weight']), 0.0, 'new', $row['line']->tax_mode);
                $subtotal += $amounts['subtotal'];
                $tax += $amounts['tax'];
            }

            return response()->json(['lines' => $accounting->previewLines(round($subtotal, 2), round($tax, 2), reverse: true)]);
        });
    }

    public function store(Request $request, PriceQuoteService $service)
    {
        $validated = $this->validated($request);

        $return = \Illuminate\Support\Facades\DB::transaction(function () use ($service, $validated) {
            $quote = PriceQuote::findOrFail($validated['price_quote_id']);
            $return = $service->createReturn(
                $quote,
                $validated['weights'],
                $validated['return_date'] ?? now()->toDateString(),
                $validated['notes'] ?? null,
            );
            app(\App\Services\PriceQuoteAccountingService::class)->sync($quote);

            return $return;
        });

        $redirect = redirect()->route('price-quote-returns.show', $return)->with('status', 'تم حفظ مرتجع عرض السعر رقم '.$return->return_no);

        // واجهة V2 تحفظ بـfetch: النجاح JSON فيه الوجهة (رسالة الحالة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا.
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /** تعديل مرتجع نشط (إضافة/حذف سطر أو تغيير وزن): نفس صفحة الإنشاء مملوءة بأوزانه؛ العرض ثابت. */
    public function edit(PriceQuoteReturn $priceQuoteReturn, PriceQuoteService $service)
    {
        abort_unless(ui_v2(), 404); // صفحة التعديل بواجهة V2 فقط
        abort_if($priceQuoteReturn->status !== 'active', 422, 'لا يمكن تعديل مرتجع ملغى.');
        $priceQuoteReturn->load('lines');
        $quote = PriceQuote::with(['customer', 'lines.category'])->findOrFail($priceQuoteReturn->price_quote_id);

        return view('v2.price-quote-returns.create', [
            'quote' => $quote,
            'progress' => null,
            'openQuotes' => collect(),
            'v2Quotes' => $this->v2Quotes(new \Illuminate\Database\Eloquent\Collection(), $quote, $service, $priceQuoteReturn),
            'editing' => $priceQuoteReturn,
        ]);
    }

    public function update(Request $request, PriceQuoteReturn $priceQuoteReturn, PriceQuoteService $service, PriceQuoteAccountingService $accounting)
    {
        $validated = $this->validated($request);
        abort_unless((int) $validated['price_quote_id'] === (int) $priceQuoteReturn->price_quote_id, 422, 'لا يمكن تغيير عرض السعر لمرتجع قائم.');

        $oldWeight = 0.0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($priceQuoteReturn, $validated, $service, $accounting, &$oldWeight) {
            $oldWeight = round((float) $priceQuoteReturn->lines()->sum('weight_g'), 3);
            $service->updateReturn($priceQuoteReturn, $validated['weights'], $validated['return_date'] ?? $priceQuoteReturn->return_date->toDateString(), $validated['notes'] ?? null);
            $quote = $priceQuoteReturn->priceQuote()->first();
            $accounting->sync($quote);
            $new = self::amountsOf($priceQuoteReturn->fresh('lines.quoteLine'));
            ActivityLogger::log('updated', $priceQuoteReturn,
                'تعديل مرتجع عرض السعر '.$priceQuoteReturn->return_no.': الوزن '.number_format($oldWeight, 3).' ← '.number_format($new['weight'], 3).' جم، القيمة '.number_format($new['total'], 2).' ر.س',
                ['before' => ['weight' => $oldWeight], 'after' => ['weight' => $new['weight'], 'total' => $new['total']]]);
        });

        $redirect = redirect()->route('price-quote-returns.show', $priceQuoteReturn)->with('status', 'تم تعديل مرتجع عرض السعر رقم '.$priceQuoteReturn->return_no);

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function show(PriceQuoteReturn $priceQuoteReturn)
    {
        $priceQuoteReturn->load(['priceQuote.customer', 'createdBy', 'canceledBy', 'lines.quoteLine.category']);
        $quote = $priceQuoteReturn->priceQuote;
        $amounts = self::amountsOf($priceQuoteReturn);

        // لا قيد للمرتجع نفسه: أثره قيد تسوية على قيد العرض الأصلي؛ نعرض القيد الأصلي وقيود تسوية العرض للرجوع إليها.
        $quoteEntry = \App\Models\AccountingJournalEntry::where('source_type', 'price_quote')->where('source_id', $quote->id)->first();
        $effect = app(PriceQuoteAccountingService::class)->previewLines($amounts['subtotal'], $amounts['tax'], reverse: true);

        $comments = $priceQuoteReturn->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $priceQuoteReturn->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', PriceQuoteReturn::class)->where('subject_id', $priceQuoteReturn->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevReturnId = PriceQuoteReturn::where('id', '>', $priceQuoteReturn->id)->min('id');
        $nextReturnId = PriceQuoteReturn::where('id', '<', $priceQuoteReturn->id)->max('id');

        return view('price-quote-returns.show', [
            'return' => $priceQuoteReturn, 'amounts' => $amounts, 'quoteEntry' => $quoteEntry, 'effect' => $effect,
            'comments' => $comments, 'attachments' => $attachments, 'activity' => $activity,
            'prevReturnId' => $prevReturnId, 'nextReturnId' => $nextReturnId,
        ]);
    }

    /** تعليق على المرتجع (V2). صلاحية العرض تكفي. */
    public function addComment(Request $request, PriceQuoteReturn $priceQuoteReturn)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $priceQuoteReturn->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $priceQuoteReturn, 'تعليق على مرتجع عرض السعر '.$priceQuoteReturn->return_no);

        return redirect(route('price-quote-returns.show', $priceQuoteReturn).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالمرتجع (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, PriceQuoteReturn $priceQuoteReturn)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.DocumentAttachment::MAX_KB, 'mimes:'.DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/price-quote-returns/'.$priceQuoteReturn->id, DocumentAttachment::DISK);
        $priceQuoteReturn->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $priceQuoteReturn, 'إرفاق ملف بمرتجع عرض السعر '.$priceQuoteReturn->return_no);

        return redirect(route('price-quote-returns.show', $priceQuoteReturn).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(PriceQuoteReturn $priceQuoteReturn, DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PriceQuoteReturn::class && (int) $attachment->document_id === $priceQuoteReturn->id, 404);
        abort_unless(Storage::disk(DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(PriceQuoteReturn $priceQuoteReturn, DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PriceQuoteReturn::class && (int) $attachment->document_id === $priceQuoteReturn->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $priceQuoteReturn, 'حذف مرفق من مرتجع عرض السعر '.$priceQuoteReturn->return_no);

        return redirect()->route('price-quote-returns.show', $priceQuoteReturn)->with('status', 'حُذف المرفق.');
    }

    /** إلغاء مرتجع أُدخل خطأً: يعود وزنه «لدى العميل» (لا يمكن أن يتجاوز المعروض). */
    public function cancel(PriceQuoteReturn $priceQuoteReturn)
    {
        abort_if($priceQuoteReturn->status !== 'active', 422, 'هذا المرتجع ملغى بالفعل.');
        \Illuminate\Support\Facades\DB::transaction(function () use ($priceQuoteReturn) {
            $priceQuoteReturn->update(['status' => 'canceled', 'canceled_at' => now(), 'canceled_by_employee_id' => current_employee()?->id]);
            app(\App\Services\PriceQuoteAccountingService::class)->sync($priceQuoteReturn->priceQuote);
        });

        return back()->with('status', 'تم إلغاء المرتجع وعاد وزنه لدى العميل.');
    }
    public function print(PriceQuoteReturn $priceQuoteReturn)
    {
        $priceQuoteReturn->load(['priceQuote.customer', 'createdBy', 'lines.quoteLine.category']);
        $quote = $priceQuoteReturn->priceQuote;
        $amounts = $priceQuoteReturn->lines->map(fn ($line) => SalesLineTaxCalculator::calculate(
            $line->quoteLine->priceForWeight((float) $line->weight_g), 0.0, 'new', $line->quoteLine->tax_mode,
        ));

        return view('print.price-quote-return', PriceQuoteController::printData('price_quote_return', new PrintSummary(
            docNo: $priceQuoteReturn->return_no,
            docDate: $priceQuoteReturn->return_date,
            status: $priceQuoteReturn->status,
            partyName: $quote->partyName(),
            subtotal: round((float) $amounts->sum('subtotal'), 2),
            tax: round((float) $amounts->sum('tax'), 2),
            total: round((float) $amounts->sum('total'), 2),
            notes: 'عرض السعر '.$quote->quote_no.($priceQuoteReturn->status === 'canceled' ? ' — مرتجع ملغى' : '').($priceQuoteReturn->notes ? ' — '.$priceQuoteReturn->notes : ''),
            partyPhone: $quote->customer?->phone ?? $quote->walk_in_phone,
            sellerName: $priceQuoteReturn->createdBy?->name,
            partyCode: $quote->customer?->number,
            partyDocument: PriceQuoteController::partyDocument($quote),
        ), $priceQuoteReturn->lines->map(fn ($line) => PriceQuoteController::printableLine(
            $line->quoteLine, (float) $line->weight_g, $line->quoteLine->priceForWeight((float) $line->weight_g),
        ))));
    }
}
