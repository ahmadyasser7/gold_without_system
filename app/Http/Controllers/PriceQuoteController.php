<?php

namespace App\Http\Controllers;

use App\Support\IdentityTypes;
use App\Models\CountryRiskRating;
use App\Models\DocumentAttachment;
use App\Models\PriceQuote;
use App\Models\PriceQuoteLine;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\GoldPriceService;
use App\Services\PagePermissionService;
use App\Services\PriceQuoteAccountingService;
use App\Services\PriceQuoteService;
use App\Support\NoStockWorkspace;
use App\Support\PrintableLine;
use App\Support\PrintSummary;
use App\Support\SalesLineTaxCalculator;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** «عروض الأسعار» في مساحة «وزن بدون مخزون» — لها قيد بحسابات خاصة (PriceQuoteAccountingService) وبلا زاتكا ولا مخزون. */
class PriceQuoteController extends Controller
{
    public function index(Request $request, PriceQuoteService $service)
    {
        $search = trim((string) $request->query('search', ''));
        // «الترحيل» حالة فقط (مسودة/مُرحَّل) وتُعرض بدل حالة الوزن في قائمة V2؛ حالات الوزن (مفتوح/جزئي/مغلق) تبقى مقبولة بالرابط.
        $postable = \Illuminate\Support\Facades\Schema::hasColumn('price_quotes', 'posted_at');
        $allowed = array_merge(array_keys(PriceQuote::STATUSES), $postable ? ['draft', 'posted'] : []);
        $status = in_array((string) $request->query('status'), $allowed, true) ? (string) $request->query('status') : 'all';
        $byStatus = fn ($query, string $key) => match ($key) {
            'draft' => $query->whereNull('posted_at'),
            'posted' => $query->whereNotNull('posted_at'),
            'all' => $query,
            default => $query->withProgressStatus($key),
        };

        // فلاتر واجهة V2 (من/إلى تاريخ العرض + نوع العميل + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $kind = in_array($request->query('kind'), ['registered', 'walk_in'], true) ? (string) $request->query('kind') : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($query) use ($search, $dateFrom, $dateTo, $kind) {
            return $query
                ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                    $w->where('quote_no', 'like', "%{$search}%")
                        ->orWhere('walk_in_name', 'like', "%{$search}%")
                        ->orWhere('walk_in_phone', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                }))
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('quote_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('quote_date', '<=', $dateTo))
                ->when($kind === 'registered', fn ($q) => $q->whereNotNull('customer_id'))
                ->when($kind === 'walk_in', fn ($q) => $q->whereNull('customer_id'));
        };

        $quotes = $applyFilters(PriceQuote::with('customer'))
            ->when($status !== 'all', fn ($query) => $byStatus($query, $status))
            ->orderByDesc('id')->paginate($per)->withQueryString();

        $progress = $quotes->getCollection()->mapWithKeys(fn (PriceQuote $quote) => [$quote->id => $service->progress($quote)]);

        // أعداد تبويبات الحالة المحسوبة (تحترم البحث والتاريخ والنوع، لا الحالة نفسها).
        $statusCounts = ['all' => $applyFilters(PriceQuote::query())->count()];
        foreach ($allowed as $key) {
            $statusCounts[$key] = $byStatus($applyFilters(PriceQuote::query()), $key)->count();
        }
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'kind' => $kind, 'per' => $per];

        // العروض المرتبطة بفاتورة بيع غير ملغاة (لا تُحذف): تُحسب للصفحة الحالية فقط.
        $quoteIds = $quotes->getCollection()->pluck('id');
        $linkedIds = SalesInvoice::where('status', '!=', 'canceled')->where('source_type', 'price_quote')->whereIn('source_id', $quoteIds)->pluck('source_id')
            ->merge(PriceQuoteLine::whereIn('price_quote_id', $quoteIds)->whereIn('id', SalesInvoiceLine::whereHas('salesInvoice', fn ($q) => $q->where('status', '!=', 'canceled'))->whereNotNull('price_quote_line_id')->select('price_quote_line_id'))->pluck('price_quote_id'))
            ->unique()->values()->all();

        return view('price-quotes.index', compact('quotes', 'progress', 'search', 'status', 'statusCounts', 'filters', 'linkedIds'));
    }

    public function create()
    {
        return view('price-quotes.create', [
            'weightPoolCategories' => ProductCategory::where('tracking_mode', 'weight_pool')
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'karat']),
            'inventoryWarehouses' => collect([NoStockWorkspace::ensureWarehouse()]),
            'identityLabels' => IdentityTypes::labels(),
        ]);
    }
    /**
     * مرحلة التحقق والحساب المشتركة بين الحفظ (store) ومعاينة القيد (entryPreview): قراءة فقط — لا تكتب شيئًا.
     *
     * @return array{validated: array<string, mixed>, rows: array<int, array<string, mixed>>, totals: array<string, float>}
     */
    private function plan(Request $request, GoldPriceService $goldPrices, bool $linesOnly = false): array
    {
        $rules = [
            'customer_type' => ['required', 'in:registered,walk_in'],
            'payment_method' => ['required', 'in:cash,card,transfer'],
            'party_id' => ['nullable', 'integer', TenantRule::exists('customers'), 'required_if:customer_type,registered'],
            'walk_in_name' => ['nullable', 'string', 'max:150', 'required_if:customer_type,walk_in'],
            'walk_in_phone' => ['nullable', 'string', 'max:30'],
            'walk_in_identity_type' => ['nullable', IdentityTypes::rule()],
            'walk_in_identity_number' => ['nullable', 'string', 'max:50'],
            'walk_in_has_tax_number' => ['nullable', 'boolean'],
            'walk_in_national_address' => ['nullable', 'string', 'max:500', Rule::requiredIf(fn () => $this->walkInWithTax($request))],
            'walk_in_tax_number' => ['nullable', 'string', 'max:50', Rule::requiredIf(fn () => $this->walkInWithTax($request))],
            'walk_in_commercial_register' => ['nullable', 'string', 'max:50', Rule::requiredIf(fn () => $this->walkInWithTax($request))],
            'quote_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['nullable', 'integer'],
            'lines.*.product_category_id' => ['required', 'integer', TenantRule::exists('product_categories')],
            'lines.*.weight_g' => ['required', 'numeric', 'min:0.001'],
            'lines.*.stones_weight_g' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sale_price' => ['required', 'numeric', 'min:0.01'],
            'lines.*.gold_price_per_gram' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ];
        // معاينة القيد لا تحتاج بيانات العميل: تُتحقق الأسطر وحدها.
        $validated = $request->validate($linesOnly ? array_filter($rules, fn ($key) => str_starts_with($key, 'lines'), ARRAY_FILTER_USE_KEY) : $rules, [
            'lines.required' => 'أضف سطرًا واحدًا على الأقل لعرض السعر.',
        ]);

        $categories = ProductCategory::where('tracking_mode', 'weight_pool')->get()->keyBy('id');
        $rows = [];
        $totals = ['subtotal' => 0.0, 'tax' => 0.0, 'total' => 0.0];

        foreach ($validated['lines'] as $key => $line) {
            $category = $categories->get((int) $line['product_category_id']);
            if (! $category) {
                throw ValidationException::withMessages(["lines.$key.product_category_id" => 'التصنيف المختار ليس من نوع "ذهب بالوزن".']);
            }

            $rate = (float) ($line['gold_price_per_gram'] ?? 0) ?: (float) ($goldPrices->current()['prices'][(int) $category->karat] ?? 0);
            if ($rate <= 0) {
                throw ValidationException::withMessages(["lines.$key.gold_price_per_gram" => 'تعذّر جلب سعر الذهب اليومي لهذا العيار — أدخل سعر الجرام يدويًا في السطر.']);
            }

            // نفس قواعد فاتورة البيع: المصنعية = سعر البيع − قيمة الذهب، وعيار 24 بلا ضريبة وغيره شامل.
            $weight = round((float) $line['weight_g'], 3);
            $price = round((float) $line['sale_price'], 2);
            $taxMode = (int) $category->karat === 24 ? 'none' : 'inclusive';
            $amounts = SalesLineTaxCalculator::calculate($price, 0.0, 'new', $taxMode);
            foreach ($totals as $field => $value) {
                $totals[$field] = round($value + $amounts[$field], 2);
            }

            $rows[] = [
                '_id' => isset($line['id']) ? (int) $line['id'] : null,
                'product_category_id' => $category->id,
                'description' => filled($line['description'] ?? null) ? trim($line['description']) : null,
                'weight_g' => $weight,
                'stones_weight_g' => filled($line['stones_weight_g'] ?? null) && (float) $line['stones_weight_g'] > 0 ? round((float) $line['stones_weight_g'], 3) : null,
                'gold_price_per_gram' => $rate,
                'manufacturing_fee' => max(0.0, round($price - round($weight * $rate, 2), 2)),
                'price' => $price,
                'line_tax' => $amounts['tax'],
                'tax_mode' => $taxMode,
            ];
        }

        return ['validated' => $validated, 'rows' => $rows, 'totals' => $totals];
    }

    /**
     * معاينة قيد العرض (V2): تمرّ بنفس تحقق وحساب الحفظ ثم تبني أسطر القيد في الذاكرة فقط (DryRun) — لا صف يُكتب ولا حساب يُنشأ.
     * أخطاء التحقق 422 JSON.
     */
    public function entryPreview(Request $request, GoldPriceService $goldPrices, PriceQuoteAccountingService $accounting)
    {
        return \App\Support\DryRun::run(function () use ($request, $goldPrices, $accounting) {
            ['totals' => $totals] = $this->plan($request, $goldPrices, linesOnly: true);

            return response()->json(['lines' => $accounting->previewLines($totals['subtotal'], $totals['tax']), 'subtotal' => $totals['subtotal'], 'tax' => $totals['tax'], 'total' => $totals['total']]);
        });
    }

    public function store(Request $request, GoldPriceService $goldPrices)
    {
        ['validated' => $validated, 'rows' => $rows, 'totals' => $totals] = $this->plan($request, $goldPrices);

        $walkIn = $validated['customer_type'] === 'walk_in';
        $hasTax = $this->walkInWithTax($request);

        $quote = DB::transaction(function () use ($validated, $rows, $totals, $walkIn, $hasTax) {
            $quote = PriceQuote::create([
                'quote_no' => PriceQuote::nextNumber(),
                'quote_date' => $validated['quote_date'] ?? now()->toDateString(),
                'customer_id' => $walkIn ? null : $validated['party_id'],
                'walk_in_name' => $walkIn ? $validated['walk_in_name'] : null,
                'walk_in_phone' => $walkIn ? ($validated['walk_in_phone'] ?? null) : null,
                'walk_in_identity_type' => $walkIn ? ($validated['walk_in_identity_type'] ?? null) : null,
                'walk_in_identity_number' => $walkIn ? ($validated['walk_in_identity_number'] ?? null) : null,
                'walk_in_has_tax_number' => $hasTax,
                'walk_in_national_address' => $hasTax ? $validated['walk_in_national_address'] : null,
                'walk_in_tax_number' => $hasTax ? $validated['walk_in_tax_number'] : null,
                'walk_in_commercial_register' => $hasTax ? $validated['walk_in_commercial_register'] : null,
                ...$totals,
                'notes' => $validated['notes'] ?? null,
                'payment_method' => $validated['payment_method'],
                'created_by_employee_id' => current_employee()?->id,
            ]);
            foreach ($rows as $row) {
                $quote->lines()->create(\Illuminate\Support\Arr::except($row, '_id'));
            }
            // قيد العرض: ذمم عروض الأسعار / إيرادات عروض الأسعار (مؤقتة) / الضريبة.
            app(PriceQuoteAccountingService::class)->sync($quote);

            return $quote;
        });

        $redirect = redirect()->route('price-quotes.show', $quote)->with('status', 'تم حفظ عرض السعر رقم '.$quote->quote_no.($this->postIfSkippingDraft($quote) ? ' وترحيله' : ''));

        // واجهة V2 تحفظ بـfetch: النجاح JSON فيه الوجهة (رسالة الحالة بالجلسة للصفحة التالية)، وأخطاء التحقق 422 JSON تلقائيًا.
        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /** تعديل عرض سعر قائم: نفس صفحة الإنشاء مملوءة؛ الأسطر المستهلكة (مباعة/مرتجعة) لا يقل وزنها عن المستهلك ولا يتغير تصنيفها ولا تُحذف. */
    public function edit(PriceQuote $priceQuote, PriceQuoteService $service)
    {
        abort_unless(ui_v2(), 404); // صفحة التعديل بواجهة V2 فقط
        $priceQuote->load(['customer', 'lines.category']);
        $progress = $service->progress($priceQuote)['lines'];
        $referenced = $this->referencedLineIds($priceQuote);

        return view('v2.price-quotes.create', [
            'weightPoolCategories' => ProductCategory::where('tracking_mode', 'weight_pool')
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'karat']),
            'inventoryWarehouses' => collect([NoStockWorkspace::ensureWarehouse()]),
            'identityLabels' => IdentityTypes::labels(),
            'quote' => $priceQuote,
            'editLines' => $priceQuote->lines->map(fn (PriceQuoteLine $l) => [
                'id' => $l->id, 'cat' => (string) $l->product_category_id, 'd' => (string) $l->description,
                'w' => rtrim(rtrim(number_format((float) $l->weight_g, 3, '.', ''), '0'), '.'),
                'r' => (float) $l->gold_price_per_gram > 0 ? (string) (float) $l->gold_price_per_gram : '',
                'p' => (string) (float) $l->price,
                'min' => round($progress[$l->id]['sold'] + $progress[$l->id]['returned'], 3),
                'locked' => in_array($l->id, $referenced, true),
            ])->values(),
            'partyLocked' => $this->hasActiveInvoice($priceQuote),
        ]);
    }

    /** @return array<int, int> أسطر العرض المشار إليها بأي سطر فاتورة (أيًّا كانت حالتها) أو سطر مرتجع — لا تُحذف ولا يتغير تصنيفها. */
    private function referencedLineIds(PriceQuote $quote): array
    {
        $ids = $quote->lines()->pluck('id');

        return SalesInvoiceLine::whereIn('price_quote_line_id', $ids)->pluck('price_quote_line_id')
            ->merge(\App\Models\PriceQuoteReturnLine::whereIn('price_quote_line_id', $ids)->pluck('price_quote_line_id'))
            ->map(fn ($v) => (int) $v)->unique()->values()->all();
    }

    private function hasActiveInvoice(PriceQuote $quote): bool
    {
        return SalesInvoice::where('status', '!=', 'canceled')
            ->where(fn ($q) => $q->where(fn ($s) => $s->where('source_type', 'price_quote')->where('source_id', $quote->id))
                ->orWhereHas('lines', fn ($l) => $l->whereIn('price_quote_line_id', $quote->lines()->select('id'))))
            ->exists();
    }

    /** حفظ تعديل العرض: أسطر بمعرّف تُحدَّث، بلا معرّف تُضاف، والغائبة تُحذف إن لم تُستهلك؛ ثم تُحدَّث الإجماليات وقيد العرض بقيد فرق. */
    public function update(Request $request, PriceQuote $priceQuote, GoldPriceService $goldPrices, PriceQuoteService $service, PriceQuoteAccountingService $accounting)
    {
        // عميل عرض مرتبط بفاتورة بيع قائمة مقفل: تُعتمد بياناته المحفوظة بدل ما يُرسل.
        if ($this->hasActiveInvoice($priceQuote)) {
            $request->merge([
                'customer_type' => $priceQuote->customer_id ? 'registered' : 'walk_in', 'party_id' => $priceQuote->customer_id,
                'walk_in_name' => $priceQuote->walk_in_name, 'walk_in_phone' => $priceQuote->walk_in_phone,
                'walk_in_identity_type' => $priceQuote->walk_in_identity_type, 'walk_in_identity_number' => $priceQuote->walk_in_identity_number,
                'walk_in_has_tax_number' => $priceQuote->walk_in_has_tax_number, 'walk_in_tax_number' => $priceQuote->walk_in_tax_number,
                'walk_in_commercial_register' => $priceQuote->walk_in_commercial_register, 'walk_in_national_address' => $priceQuote->walk_in_national_address,
            ]);
        }
        ['validated' => $validated, 'rows' => $rows, 'totals' => $totals] = $this->plan($request, $goldPrices);

        DB::transaction(function () use ($request, $priceQuote, $validated, $rows, $totals, $service, $accounting) {
            $service->lock($priceQuote->id);
            $priceQuote->refresh();
            $existing = $priceQuote->lines()->get()->keyBy('id');
            $progress = $service->progress($priceQuote)['lines'];
            $referenced = $this->referencedLineIds($priceQuote);
            $before = ['total' => (float) $priceQuote->total, 'weight' => round((float) $existing->sum('weight_g'), 3), 'lines' => $existing->count()];

            $keep = [];
            foreach ($rows as $i => $row) {
                $id = $row['_id'];
                if ($id === null) {
                    continue;
                }
                $line = $existing->get($id);
                if (! $line || isset($keep[$id])) {
                    throw ValidationException::withMessages(["lines.$i.id" => 'أحد الأسطر لا يتبع هذا العرض.']);
                }
                $keep[$id] = true;
                $consumed = round($progress[$id]['sold'] + $progress[$id]['returned'], 3);
                if ($row['weight_g'] + PriceQuote::EPSILON < $consumed) {
                    throw ValidationException::withMessages(["lines.$i.weight_g" => 'لا يمكن تقليل وزن السطر عن '.number_format($consumed, 3).' جم: بيع منه '.number_format($progress[$id]['sold'], 3).' جم (بفواتير بيع بما فيها المسودات) وأُرجع '.number_format($progress[$id]['returned'], 3).' جم. ألغِ الفاتورة أو المرتجع أولًا.']);
                }
                if (in_array($id, $referenced, true) && (int) $row['product_category_id'] !== (int) $line->product_category_id) {
                    throw ValidationException::withMessages(["lines.$i.product_category_id" => 'لا يمكن تغيير تصنيف سطر مرتبط بفاتورة بيع أو مرتجع.']);
                }
            }
            foreach ($existing as $id => $line) {
                if (! isset($keep[$id]) && in_array($id, $referenced, true)) {
                    throw ValidationException::withMessages(['lines' => 'لا يمكن حذف سطر '.($line->description ?: 'التصنيف').' ('.number_format((float) $line->weight_g, 3).' جم) لأنه مرتبط بفاتورة بيع أو مرتجع.']);
                }
            }

            $added = 0;
            foreach ($rows as $row) {
                $data = \Illuminate\Support\Arr::except($row, '_id');
                if ($row['_id'] !== null) {
                    $existing[$row['_id']]->update($data);
                } else {
                    $priceQuote->lines()->create($data);
                    $added++;
                }
            }
            $removed = $existing->keys()->diff(array_keys($keep))->all();
            if ($removed) {
                PriceQuoteLine::whereIn('id', $removed)->delete();
            }

            $fields = [...$totals, 'quote_date' => $validated['quote_date'] ?? $priceQuote->quote_date, 'notes' => $validated['notes'] ?? null, 'payment_method' => $validated['payment_method']];
            if (! $this->hasActiveInvoice($priceQuote)) {
                $walkIn = $validated['customer_type'] === 'walk_in';
                $hasTax = $this->walkInWithTax($request);
                $fields += [
                    'customer_id' => $walkIn ? null : $validated['party_id'],
                    'walk_in_name' => $walkIn ? $validated['walk_in_name'] : null,
                    'walk_in_phone' => $walkIn ? ($validated['walk_in_phone'] ?? null) : null,
                    'walk_in_identity_type' => $walkIn ? ($validated['walk_in_identity_type'] ?? null) : null,
                    'walk_in_identity_number' => $walkIn ? ($validated['walk_in_identity_number'] ?? null) : null,
                    'walk_in_has_tax_number' => $hasTax,
                    'walk_in_national_address' => $hasTax ? $validated['walk_in_national_address'] : null,
                    'walk_in_tax_number' => $hasTax ? $validated['walk_in_tax_number'] : null,
                    'walk_in_commercial_register' => $hasTax ? $validated['walk_in_commercial_register'] : null,
                ];
            }
            $priceQuote->update($fields);

            // المسجَّل بقيد العرض = قيمة ما بقي لدى العميل بالأسطر الجديدة؛ الفرق يُرحَّل بقيد تسوية متوازن (لا تُمسّ قواعد المحاسبة).
            $priceQuote->unsetRelation('lines');
            $accounting->sync($priceQuote);

            ActivityLogger::log('updated', $priceQuote,
                'تعديل عرض السعر '.$priceQuote->quote_no.': الإجمالي '.number_format($before['total'], 2).' ← '.number_format((float) $totals['total'], 2)
                .'، الوزن '.number_format($before['weight'], 3).' ← '.number_format((float) collect($rows)->sum('weight_g'), 3)
                .'، أسطر مضافة '.$added.'، محذوفة '.count($removed),
                ['before' => $before, 'after' => ['total' => (float) $totals['total'], 'weight' => round((float) collect($rows)->sum('weight_g'), 3), 'lines' => count($rows)]],
            );
        });

        $redirect = redirect()->route('price-quotes.show', $priceQuote)->with('status', 'تم تعديل عرض السعر رقم '.$priceQuote->quote_no.($this->postIfSkippingDraft($priceQuote) ? ' وترحيله' : ''));

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    public function show(PriceQuote $priceQuote, PriceQuoteService $service)
    {
        $priceQuote->load(['customer', 'createdBy', 'lines.category', 'returns']);
        $lineIds = $priceQuote->lines->pluck('id');

        // الفواتير المرتبطة: ما أُنشئ بالتحويل (المصدر) أو أي فاتورة فيها سطر من أسطر العرض (مثلًا أضافه الموظف عند تعديل المسودة).
        $invoices = SalesInvoice::where(fn ($q) => $q
            ->where(fn ($s) => $s->where('source_type', 'price_quote')->where('source_id', $priceQuote->id))
            ->orWhereHas('lines', fn ($l) => $l->whereIn('price_quote_line_id', $lineIds)))
            ->orderBy('id')->get();
        $invoiceWeights = \App\Models\SalesInvoiceLine::whereIn('price_quote_line_id', $lineIds)->whereIn('sales_invoice_id', $invoices->pluck('id'))
            ->get()->groupBy('sales_invoice_id')->map(fn ($rows) => round((float) $rows->sum('weight_g'), 3));
        $salesReturns = \App\Models\SalesReturn::whereIn('sales_invoice_id', $invoices->pluck('id'))->where('status', 'posted')->orderBy('id')->get();

        // قيد العرض وقيود تسويته (يُحدَّث بقيد فرق عند كل فاتورة مرحّلة أو مرتجع عرض أو إلغائه).
        $entries = \App\Models\AccountingJournalEntry::with('lines')
            ->where(fn ($q) => $q
                ->where(fn ($s) => $s->where('source_type', 'price_quote')->where('source_id', $priceQuote->id))
                ->orWhere(fn ($s) => $s->where('source_type', 'price_quote_adjust')->whereIn('description', ['تسوية عرض سعر '.$priceQuote->quote_no, 'عرض سعر '.$priceQuote->quote_no])))
            ->orderBy('id')->get();
        [$outSub, $outTax] = app(PriceQuoteAccountingService::class)->outstanding($priceQuote);
        $entryAccounts = \App\Models\AccountingAccount::whereIn('code', [PriceQuoteAccountingService::RECEIVABLE_CODE, PriceQuoteAccountingService::REVENUE_CODE, '22090001'])->pluck('name_ar', 'code');

        $comments = $priceQuote->comments()->with('employee:id,name')->orderBy('id')->get();
        $attachments = $priceQuote->attachments()->with('employee:id,name')->orderBy('id')->get();
        $activity = \App\Models\ActivityLog::with('employee:id,name')
            ->where('subject_type', PriceQuote::class)->where('subject_id', $priceQuote->id)
            ->orderByDesc('id')->limit(50)->get();
        // السابق = الأحدث رقمًا (ترتيب القائمة تنازلي بالمعرّف)، التالي = الأقدم.
        $prevQuoteId = PriceQuote::where('id', '>', $priceQuote->id)->min('id');
        $nextQuoteId = PriceQuote::where('id', '<', $priceQuote->id)->max('id');

        return view('price-quotes.show', [
            'quote' => $priceQuote,
            'progress' => $service->progress($priceQuote),
            'invoices' => $invoices,
            'cashThreshold' => Setting::current()->cash_transaction_threshold,
            'countries' => CountryRiskRating::orderBy('country_name_ar')->get(['id', 'country_name_ar']),
            'invoiceWeights' => $invoiceWeights, 'salesReturns' => $salesReturns,
            'entries' => $entries, 'outstanding' => ['subtotal' => $outSub, 'tax' => $outTax], 'entryAccounts' => $entryAccounts,
            'comments' => $comments, 'attachments' => $attachments, 'activity' => $activity,
            'prevQuoteId' => $prevQuoteId, 'nextQuoteId' => $nextQuoteId,
            'hasActiveInvoice' => $invoices->contains(fn ($i) => $i->status !== 'canceled'),
        ]);
    }

    /** تعليق على العرض (V2). صلاحية العرض تكفي؛ التعليق لا يعدّل العرض. */
    public function addComment(Request $request, PriceQuote $priceQuote)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $priceQuote->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);
        ActivityLogger::log('commented', $priceQuote, 'تعليق على عرض السعر '.$priceQuote->quote_no);

        return redirect(route('price-quotes.show', $priceQuote).'#notes')->with('status', 'أُضيف التعليق.');
    }

    /** إرفاق ملف بالعرض (V2): قرص خاص، حتى 5 ميجا، أنواع محدودة. */
    public function addAttachment(Request $request, PriceQuote $priceQuote)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.DocumentAttachment::MAX_KB, 'mimes:'.DocumentAttachment::MIMES],
        ], [
            'file.max' => 'حجم الملف أكبر من 5 ميجا.',
            'file.mimes' => 'نوع الملف غير مدعوم.',
        ]);

        $file = $request->file('file');
        $path = $file->store('document-attachments/price-quotes/'.$priceQuote->id, DocumentAttachment::DISK);
        $priceQuote->attachments()->create([
            'employee_id' => current_employee()?->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);
        ActivityLogger::log('attached', $priceQuote, 'إرفاق ملف بعرض السعر '.$priceQuote->quote_no);

        return redirect(route('price-quotes.show', $priceQuote).'#notes')->with('status', 'أُرفق الملف.');
    }

    public function downloadAttachment(PriceQuote $priceQuote, DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PriceQuote::class && (int) $attachment->document_id === $priceQuote->id, 404);
        abort_unless(Storage::disk(DocumentAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(DocumentAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /** حذف مرفق: لمن رفعه أو للمدير فقط. */
    public function removeAttachment(PriceQuote $priceQuote, DocumentAttachment $attachment)
    {
        abort_unless($attachment->document_type === PriceQuote::class && (int) $attachment->document_id === $priceQuote->id, 404);
        $me = current_employee();
        abort_unless($me && ($me->is_admin || $attachment->employee_id === $me->id), 403);

        Storage::disk(DocumentAttachment::DISK)->delete($attachment->path);
        $attachment->delete();
        ActivityLogger::log('detached', $priceQuote, 'حذف مرفق من عرض السعر '.$priceQuote->quote_no);

        return redirect()->route('price-quotes.show', $priceQuote)->with('status', 'حُذف المرفق.');
    }

    /**
     * تحويل أوزان مختارة إلى فاتورة بيع مسودة بالسعر المعروض (بالتناسب). يمرّ عبر
     * SalesInvoiceController::store() نفسه، فتنطبق على الفاتورة كل قواعد البيع (الضريبة، هوية العميل النقدي...).
     */
    public function convert(Request $request, PriceQuote $priceQuote, PriceQuoteService $service)
    {
        // التحويل ينشئ فاتورة بيع، فيلزمه صلاحية إضافتها أيضًا.
        abort_unless(app(PagePermissionService::class)->canAccessRoute(current_employee(), 'sales-invoices.create'), 403, 'ليست لديك صلاحية إنشاء فاتورة بيع.');

        $validated = $request->validate([
            'weights' => ['required', 'array'],
            'weights.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($request, $priceQuote, $service, $validated) {
            $service->lock($priceQuote->id);

            $lines = array_map(fn (array $row) => [
                'line_type' => 'weight_pool',
                'price_quote_line_id' => $row['line']->id,
                'product_category_id' => $row['line']->product_category_id,
                'description' => $row['line']->description,
                'weight_g' => $row['weight'],
                'stones_weight_g' => (float) $row['line']->weight_g > 0 && (float) $row['line']->stones_weight_g > 0 ? round((float) $row['line']->stones_weight_g * $row['weight'] / (float) $row['line']->weight_g, 3) : null,
                'gold_price_per_gram' => (float) $row['line']->gold_price_per_gram,
                'sale_price' => $row['line']->priceForWeight($row['weight']),
            ], $service->selectWeights($priceQuote, $validated['weights']));

            $draft = Request::create($request->url(), 'POST', [
                'customer_type' => $priceQuote->customer_id ? 'registered' : 'walk_in',
                'party_id' => $priceQuote->customer_id,
                'walk_in_name' => $priceQuote->walk_in_name,
                'walk_in_phone' => $priceQuote->walk_in_phone,
                'walk_in_has_tax_number' => $priceQuote->walk_in_has_tax_number,
                'walk_in_national_address' => $priceQuote->walk_in_national_address,
                'walk_in_tax_number' => $priceQuote->walk_in_tax_number,
                'walk_in_commercial_register' => $priceQuote->walk_in_commercial_register,
                // وثيقة العرض تنتقل للفاتورة، وما يُدخل وقت التحويل يغلب عليها.
                'walk_in_identity_type' => $priceQuote->walk_in_identity_type,
                'walk_in_identity_number' => $priceQuote->walk_in_identity_number,
                ...array_filter($request->only(['walk_in_identity_type', 'walk_in_identity_number', 'walk_in_nationality_country_id']), 'filled'),
                'tax_mode' => 'inclusive',
                ...$this->paymentFor($priceQuote),
                'notes' => 'محوَّلة من عرض السعر '.$priceQuote->quote_no,
                'lines' => $lines,
            ]);
            $draft->setUserResolver($request->getUserResolver());
            $draft->setLaravelSession($request->session());
            // خاصية داخلية لا يقدر المتصفح على إرسالها: تربط الفاتورة بالعرض.
            $draft->attributes->set('price_quote', $priceQuote);

            return app()->call([app(SalesInvoiceController::class), 'store'], ['request' => $draft]);
        });
    }

    /** طريقة دفع العرض وصندوقها الافتراضي للفاتورة المسودة؛ بلا صندوق متاح لهذا الموظف تُترك الدفعة فارغة ليحددها عند التعديل. */
    private function paymentFor(PriceQuote $priceQuote): array
    {
        $method = $priceQuote->payment_method;
        if (! in_array($method, ['cash', 'card', 'transfer'], true)) {
            return [];
        }
        $allowed = app(\App\Services\EmployeeScopeService::class)->cashAccounts()->pluck('id');
        $accountId = Setting::paymentDefaults($allowed)[$method] ?? null;

        return $accountId ? ['payment_method' => $method, 'cash_account_id' => $accountId] : [];
    }

    /** «تخطي المسودة» (من المميزات): يُرحَّل العرض بعد حفظه مباشرة — حالة فقط مثل markPosted. */
    private function postIfSkippingDraft(PriceQuote $quote): bool
    {
        if ($quote->posted_at || ! \Illuminate\Support\Facades\Schema::hasColumn('price_quotes', 'posted_at') || ! \App\Support\DocumentEditFeatures::skipDraft('price_quote')) {
            return false;
        }
        $quote->forceFill(['posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id])->save();
        ActivityLogger::log('posted', $quote, 'ترحيل عرض السعر '.$quote->quote_no);

        return true;
    }

    /** «ترحيل» العرض: حالة فقط (مسودة ← مُرحَّل) — لا قيد ولا أثر محاسبي ولا منع للتعديل. */
    public function markPosted(PriceQuote $priceQuote)
    {
        abort_unless(\Illuminate\Support\Facades\Schema::hasColumn('price_quotes', 'posted_at'), 404);
        if (! $priceQuote->posted_at) {
            $priceQuote->forceFill(['posted_at' => now(), 'posted_by_employee_id' => current_employee()?->id])->save();
            ActivityLogger::log('posted', $priceQuote, 'ترحيل عرض السعر '.$priceQuote->quote_no);
        }

        return redirect()->route('price-quotes.show', $priceQuote)->with('status', 'تم ترحيل عرض السعر '.$priceQuote->quote_no);
    }

    /** حذف العرض ومرتجعاته؛ ممنوع ما دام منه فاتورة بيع غير ملغاة، حتى لا تبقى فاتورة بلا مصدرها. */
    public function destroy(PriceQuote $priceQuote, PriceQuoteService $service)
    {
        $this->deleteQuote($priceQuote, $service);

        return redirect()->route('price-quotes.index')->with('status', 'تم حذف عرض السعر رقم '.$priceQuote->quote_no);
    }

    /** حذف نهائي لعدة عروض محددة (قيودها تُمحى بلا أثر لا بقيد عاكس)؛ ما ارتبط بفاتورة بيع قائمة يُتخطى ويبقى كما هو. */
    public function bulkDestroy(Request $request, PriceQuoteService $service)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'حدّد عرضًا واحدًا على الأقل.']);

        $deleted = 0;
        $skipped = [];
        foreach (PriceQuote::whereIn('id', $data['ids'])->orderBy('id')->get() as $quote) {
            try {
                $this->deleteQuote($quote, $service, purgeEntries: true);
                $deleted++;
            } catch (ValidationException) {
                $skipped[] = $quote->quote_no;
            }
        }

        $message = 'تم حذف '.$deleted.' عرض'.($skipped ? '، وتُخطي '.count($skipped).' لارتباطها بفواتير بيع قائمة ('.implode('، ', $skipped).')' : '').'.';

        return redirect()->route('price-quotes.index')->with($deleted > 0 ? 'status' : 'error', $message);
    }

    private function deleteQuote(PriceQuote $priceQuote, PriceQuoteService $service, bool $purgeEntries = false): void
    {
        DB::transaction(function () use ($priceQuote, $service, $purgeEntries) {
            $service->lock($priceQuote->id);

            $lineIds = $priceQuote->lines()->pluck('id');
            $invoiceNo = SalesInvoice::where('status', '!=', 'canceled')
                ->where(fn ($query) => $query
                    ->where(fn ($source) => $source->where('source_type', 'price_quote')->where('source_id', $priceQuote->id))
                    ->orWhereHas('lines', fn ($lines) => $lines->whereIn('price_quote_line_id', $lineIds)))
                ->value('invoice_no');
            if ($invoiceNo) {
                throw ValidationException::withMessages([
                    'quote' => 'لا يمكن حذف العرض لأنه مرتبط بفاتورة البيع '.$invoiceNo.'. ألغِ الفاتورة أولًا إن كانت مسودة.',
                ]);
            }

            // عكس قيد العرض قبل حذفه (يبقى القيدان الأصلي والعاكس بالسجل).
            if ($purgeEntries) {
                app(PriceQuoteAccountingService::class)->purge($priceQuote);
            } else {
                app(PriceQuoteAccountingService::class)->sync($priceQuote, release: true);
            }

            // المرتجعات أولًا: قيدها على العرض وأسطره يمنع الحذف.
            $priceQuote->returns()->get()->each->delete();
            $priceQuote->delete();
        });
    }

    public function print(PriceQuote $priceQuote)
    {
        return $this->printView($priceQuote);
    }

    /** عرض السعر يُطبع بتخطيط فاتورة البيع (بترويسة الشركة) عبر فاتورة غير محفوظة مبنية منه، وبإعدادات قالبه «عرض السعر» المستقل. */
    private function printView(PriceQuote $priceQuote): \Illuminate\Contracts\View\View
    {
        $priceQuote->load(['customer', 'createdBy', 'lines.category']);

        $document = new SalesInvoice([
            'invoice_no' => $priceQuote->quote_no,
            'walk_in_name' => $priceQuote->walk_in_name,
            'walk_in_phone' => $priceQuote->walk_in_phone,
            'walk_in_has_tax_number' => $priceQuote->walk_in_has_tax_number,
            'walk_in_tax_number' => $priceQuote->walk_in_tax_number,
            'walk_in_national_address' => $priceQuote->walk_in_national_address,
            'walk_in_commercial_register' => $priceQuote->walk_in_commercial_register,
            'notes' => $priceQuote->notes,
            'payment_method' => $priceQuote->payment_method,
            'subtotal' => $priceQuote->subtotal,
            'tax' => $priceQuote->tax,
            'total' => $priceQuote->total,
        ]);
        $document->forceFill([
            'posted_at' => $priceQuote->quote_date,
            'status' => 'posted',
            'walk_in_identity_type' => $priceQuote->walk_in_identity_type,
            'walk_in_identity_number' => $priceQuote->walk_in_identity_number,
        ]);
        $document->setRelation('customer', $priceQuote->customer);
        $document->setRelation('createdBy', $priceQuote->createdBy);
        $document->setRelation('lines', $priceQuote->lines->map(function (PriceQuoteLine $line) {
            $invoiceLine = new SalesInvoiceLine();
            $invoiceLine->forceFill([
                'line_type' => 'weight_pool',
                'description' => $line->description,
                'weight_g' => $line->weight_g,
                'stones_weight_g' => $line->stones_weight_g,
                'line_total' => $line->price,
                'unit_price' => $line->price,
                'line_tax' => $line->line_tax,
                'tax_mode' => $line->tax_mode,
                'qty' => 1,
            ]);
            $invoiceLine->setRelation('category', $line->category);

            return $invoiceLine;
        }));

        $config = PrintTemplateController::mergeConfigFor('price_quote', PrintTemplate::resolveForType('price_quote')->config ?? []);
        $setting = Setting::current();
        $isQuote = true;
        $qrDataUri = ($config['show_qr_code'] ?? true)
            ? PrintTemplateController::generateQrPayloadDataUri(\App\Support\PriceQuotePhaseOneQr::payload($priceQuote))
            : null;

        return view('print.sales-invoice', compact('document', 'config', 'setting', 'qrDataUri', 'isQuote'));
    }

    /**
     * تصدير عروض محددة PDF: ملف لكل عرض بنفس شكل الطباعة؛ عرض واحد يُنزَّل PDF مباشرة وأكثر في ZIP.
     */
    public function exportPdf(Request $request, \App\Services\HtmlToPdfService $pdf)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'حدّد عرضًا واحدًا على الأقل.',
            'ids.max' => 'الحد الأقصى 50 عرضًا في الدفعة الواحدة.',
        ]);

        $quotes = PriceQuote::whereIn('id', $data['ids'])->orderBy('id')->get();
        abort_if($quotes->isEmpty(), 404);

        if (! $pdf->available()) {
            return back()->withErrors(['pdf' => 'توليد PDF غير متاح على هذا السيرفر حاليًا.']);
        }

        try {
            $files = $quotes->mapWithKeys(fn (PriceQuote $quote) => [
                preg_replace('/[^\p{L}\p{N}._-]+/u', '_', $quote->quote_no).'.pdf' => $pdf->render($this->printView($quote)->render()),
            ]);
        } catch (\RuntimeException $e) {
            report($e);

            return back()->withErrors(['pdf' => 'تعذّر توليد ملف PDF، حاول مرة أخرى.']);
        }

        if ($files->count() === 1) {
            return response($files->first(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$files->keys()->first().'"',
            ]);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'pqz');
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return response()->download($zipPath, 'price-quotes-'.now()->format('Ymd-His').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /** وثيقة العميل المطبوعة: من بطاقة العميل المسجّل، أو من العرض للعميل النقدي. */
    public static function partyDocument(PriceQuote $quote): ?string
    {
        return $quote->customer
            ? IdentityTypes::describe($quote->customer->identity_type, $quote->customer->identity_number)
            : IdentityTypes::describe($quote->walk_in_identity_type, $quote->walk_in_identity_number);
    }

    /** سطر طباعة لذهب بالوزن: البيان ثم العيار والوزن، بلا رقم قطعة. */
    public static function printableLine(PriceQuoteLine $line, float $weight, float $price): PrintableLine
    {
        $preTax = SalesLineTaxCalculator::calculate($price, 0.0, 'new', $line->tax_mode)['subtotal'];

        return new PrintableLine(
            jewelryItem: (object) [
                'item_code' => null,
                'name' => $line->description ?: $line->category?->name,
                'karat' => $line->category?->karat,
                'weight_g' => $weight,
                'pre_tax' => $preTax,
            ],
            unitPrice: $price,
            lineTotal: $price,
        );
    }

    /** @return array<string, mixed> */
    public static function printData(string $type, PrintSummary $summary, $lines): array
    {
        $config = PrintTemplateController::mergeConfigFor($type, PrintTemplate::resolveForType($type)->config ?? []);
        $setting = Setting::current();
        $qrDataUri = $config['show_qr_code']
            ? PrintTemplateController::generateQrDataUri($summary->docNo, $summary->partyName, $summary->total)
            : null;

        return compact('summary', 'lines', 'config', 'setting', 'qrDataUri');
    }

    private function walkInWithTax(Request $request): bool
    {
        return $request->input('customer_type') === 'walk_in' && $request->boolean('walk_in_has_tax_number');
    }
}
