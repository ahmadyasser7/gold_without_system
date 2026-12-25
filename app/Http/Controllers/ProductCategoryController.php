<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductCategoryController extends Controller
{
    public function index()
    {
        $query = ProductCategory::withCount('jewelryItems');
        if (current_workspace_is_no_stock()) {
            // «وزن بدون مخزون»: لا قطع مخزون، فعدد القطع = بنود فواتير البيع المباعة من التصنيف (غير الملغاة)
            $query->withCount(['salesInvoiceLines as sold_lines_count' => fn ($q) => $q->whereHas('salesInvoice', fn ($i) => $i->where('status', '!=', 'canceled'))]);
        }
        $categories = $query->orderBy('sort_order')->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    /** ملف التصنيف: تفاصيله + بنود فواتير البيع المباعة منه (رقم الفاتورة/العميل/التاريخ/المبلغ). */
    public function show(Request $request, ProductCategory $category)
    {
        $lineScope = fn ($q) => $q->where(function ($w) use ($category) {
            $w->where('product_category_id', $category->id)
                ->orWhereHas('jewelryItem', fn ($j) => $j->where('category_id', $category->id));
        })->whereHas('salesInvoice', fn ($i) => $i->where('status', '!=', 'canceled'));

        $base = \App\Models\SalesInvoiceLine::query()->where($lineScope);
        $stats = [
            'lines' => (clone $base)->count(),
            'weight' => (float) (clone $base)->sum('weight_g'),
            'amount' => (float) (clone $base)->sum('line_total'),
        ];

        // تصفية قائمة المبيعات (GET): search / status / from / to / per
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['draft', 'posted'], true) ? $request->query('status') : 'all';
        $parseDate = function ($v) {
            $v = str_replace('/', '-', trim((string) $v));

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        };
        $from = $parseDate($request->query('from'));
        $to = $parseDate($request->query('to'));
        $per = in_array((int) $request->query('per'), [25, 50, 100, 250], true) ? (int) $request->query('per') : 25;

        $filtered = (clone $base)->whereHas('salesInvoice', function ($i) use ($search, $from, $to) {
            if ($search !== '') {
                $i->where(fn ($w) => $w->where('invoice_no', 'like', '%'.$search.'%')
                    ->orWhere('walk_in_name', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')));
            }
            if ($from) {
                $i->whereRaw('date(coalesce(posted_at, created_at)) >= ?', [$from]);
            }
            if ($to) {
                $i->whereRaw('date(coalesce(posted_at, created_at)) <= ?', [$to]);
            }
        });
        $statusCounts = [
            'all' => (clone $filtered)->count(),
            'draft' => (clone $filtered)->whereHas('salesInvoice', fn ($i) => $i->where('status', 'draft'))->count(),
            'posted' => (clone $filtered)->whereHas('salesInvoice', fn ($i) => $i->where('status', 'posted'))->count(),
        ];
        if ($status !== 'all') {
            $filtered->whereHas('salesInvoice', fn ($i) => $i->where('status', $status));
        }
        $lines = $filtered->with(['salesInvoice.customer', 'jewelryItem'])
            ->orderByDesc('id')->paginate($per)->withQueryString();
        $filters = ['search' => $search, 'status' => $status, 'from' => $from, 'to' => $to, 'per' => $per];
        $itemsCount = current_workspace_is_no_stock() ? 0 : $category->jewelryItems()->count();

        return view('categories.show', compact('category', 'stats', 'lines', 'itemsCount', 'filters', 'statusCounts'));
    }

    public function store(Request $request)
    {
        if (current_workspace_is_no_stock()) {
            $request->merge(['tracking_mode' => 'weight_pool']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('product_categories', 'code_prefix')->where('workspace_id', current_workspace()->id)],
            'sort_order' => ['nullable', 'integer'],
            'tracking_mode' => ['nullable', Rule::in(ProductCategory::TRACKING_MODES)],
            'karat' => ['required_if:tracking_mode,weight_pool', 'nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $validated['code_prefix'] = strtoupper($validated['code_prefix']);
        // «وزن بدون مخزون»: التصنيفات بالوزن دائمًا (لا قطع مفردة)
        $validated['tracking_mode'] = current_workspace_is_no_stock() ? 'weight_pool' : ($validated['tracking_mode'] ?? 'serialized');
        $validated['karat'] = $validated['tracking_mode'] === 'weight_pool' ? $validated['karat'] : null;

        $category = ProductCategory::create($validated + ['sort_order' => $validated['sort_order'] ?? 0]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $category->id,
                'name' => $category->name,
                'karat' => $category->karat,
                'tracking_mode' => $category->tracking_mode,
            ], 201);
        }

        return redirect()->route('categories.index')->with('status', 'تمت إضافة التصنيف.');
    }

    public function edit(ProductCategory $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, ProductCategory $category)
    {
        if (current_workspace_is_no_stock()) {
            $request->merge(['tracking_mode' => 'weight_pool']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('product_categories', 'code_prefix')->ignore($category->id)->where('workspace_id', current_workspace()->id)],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'tracking_mode' => ['nullable', Rule::in(ProductCategory::TRACKING_MODES)],
            'karat' => ['required_if:tracking_mode,weight_pool', 'nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $validated['code_prefix'] = strtoupper($validated['code_prefix']);
        $validated['is_active'] = $request->boolean('is_active', true);
        // «وزن بدون مخزون»: التصنيفات بالوزن دائمًا (لا قطع مفردة)
        $validated['tracking_mode'] = current_workspace_is_no_stock() ? 'weight_pool' : ($validated['tracking_mode'] ?? 'serialized');
        $validated['karat'] = $validated['tracking_mode'] === 'weight_pool' ? $validated['karat'] : null;

        $category->update($validated);

        return redirect()->route('categories.index')->with('status', 'تم تحديث التصنيف.');
    }

    public function destroy(ProductCategory $category)
    {
        if ($category->jewelryItems()->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بقطع مخزون.');
        }

        if (\App\Models\PriceQuoteLine::where('product_category_id', $category->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بعروض أسعار.');
        }

        $category->delete();

        return back()->with('status', 'تم حذف التصنيف.');
    }
}
