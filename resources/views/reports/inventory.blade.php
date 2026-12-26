@extends('layouts.app')

@section('title', 'تقرير المخزون')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-inventory-hero", "title": "تقرير المخزون", "description": "نظرة شاملة على كل قطع المخزون: قيمة التكلفة وقيمة البيع المتوقعة، الربح المتوقع، إجمالي الوزن، وعدد مشاكل التسعير المكتشفة."},
    {"id": "report-inventory-filters", "title": "الفلاتر", "description": "ضيّق النتائج حسب التصنيف، المستودع، حالة القطعة (متاح/مباع/مفقود/تالف)، أو ابحث بكود القطعة أو اسمها."},
    {"id": "report-inventory-tabs", "title": "أقسام التقرير", "description": "نظرة عامة (توزيع القيمة حسب التصنيف والمستودع)، قائمة القطع التفصيلية، ومشاكل التسعير (قطع بدون سعر بيع أو سعرها أقل من التكلفة)."},
    {"id": "report-inventory-print", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel بعد اختيار الأقسام والفلاتر المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['category_id'] ?? '') !== '' || ($filters['warehouse_id'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $statusLabels = \App\Models\JewelryItem::STATUS_LABELS;
    $selectedCategoryName = $filters['category_id'] ? optional($categories->firstWhere('id', (int) $filters['category_id']))->name : null;
    $selectedWarehouseName = $filters['warehouse_id'] ? optional($warehouses->firstWhere('id', (int) $filters['warehouse_id']))->name : null;
    $selectedStatusLabel = $filters['status'] ? ($statusLabels[$filters['status']] ?? $filters['status']) : null;
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-inventory-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="boxes" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير المخزون</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">نظرة شاملة على قطع المخزون: القيمة، التوزيع حسب الصنف والمستودع، ومشاكل التسعير.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    @if ($selectedCategoryName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="tag" class="h-3 w-3"></i>
                            {{ $selectedCategoryName }}
                        </span>
                    @endif
                    @if ($selectedWarehouseName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="warehouse" class="h-3 w-3"></i>
                            {{ $selectedWarehouseName }}
                        </span>
                    @endif
                    @if ($selectedStatusLabel)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="circle-check-big" class="h-3 w-3"></i>
                            {{ $selectedStatusLabel }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="package" class="h-3 w-3"></i>
                        {{ $summary['total_items'] }} قطعة
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <button type="button" data-open-inventoryPrintModal data-onboarding-id="report-inventory-print"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة أو تصدير
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-inventory-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[180px]">
                <x-search-select name="category_id" label="التصنيف"
                    :selected="$filters['category_id']"
                    :options="$categories->map(fn ($category) => ['id' => $category->id, 'label' => $category->name])"
                    placeholder="كل التصنيفات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[180px]">
                <x-search-select name="warehouse_id" label="المستودع"
                    :selected="$filters['warehouse_id']"
                    :options="$warehouses->map(fn ($warehouse) => ['id' => $warehouse->id, 'label' => $warehouse->name])"
                    placeholder="كل المستودعات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[160px]">
                <x-search-select name="status" label="الحالة"
                    :selected="$filters['status']"
                    :options="collect($statusLabels)->map(fn ($label, $value) => ['id' => $value, 'label' => $label])"
                    placeholder="كل الحالات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="كود القطعة أو الاسم..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.inventory') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @php $issuesCount = $data['no_price_issues']->count() + $data['below_cost_issues']->count(); @endphp

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-inventory-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="items" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="package" class="h-4 w-4"></i> القطع
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['items']->total() }}</span>
                </button>
                @unless (hide_sell_price())
                <button type="button" data-report-tab="issues" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="triangle-alert" class="h-4 w-4"></i> مشاكل التسعير
                    <span class="mr-auto rounded-md {{ $issuesCount ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-500' }} px-1.5 py-0.5 text-[11px] font-bold">{{ $issuesCount }}</span>
                </button>
                @endunless
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="space-y-5 print:block print:space-y-3">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 print:grid-cols-6 print:gap-2">
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total_items']) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="package" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة التكلفة</p>
                            <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($summary['total_cost_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 print:hidden"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
                    </div>
                    @unless (hide_sell_price())
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة البيع المتوقعة</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['total_sell_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
                    </div>
                    @endunless
                    @unless (hide_sell_price())
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">الربح المتوقع ({{ $summary['expected_margin_percent'] }}%)</p>
                            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['expected_profit'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B] print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
                    </div>
                    @endunless
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">إجمالي الوزن (جم)</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total_weight_g'], 2) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    </div>
                    @unless (hide_sell_price())
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-red-200 bg-red-50/40 p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-red-700">مشاكل تسعير</p>
                            <p class="mt-1 text-lg font-extrabold text-red-700">{{ $issuesCount }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700 print:hidden"><i data-lucide="triangle-alert" class="h-4 w-4"></i></span>
                    </div>
                    @endunless
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                <i data-lucide="tag" class="h-4 w-4"></i>
                            </span>
                            <h2 class="font-bold text-slate-800">حسب التصنيف</h2>
                        </div>
                        <div class="max-h-[280px] overflow-y-auto">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 bg-slate-50/95 text-right text-xs font-bold text-slate-500">
                                    <tr><th class="px-5 py-3">التصنيف</th><th class="px-5 py-3">العدد</th><th class="px-5 py-3">القيمة</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($data['category_breakdown'] as $c)
                                        <tr><td class="px-5 py-3 font-semibold text-slate-700">{{ $c['name'] }}</td><td class="px-5 py-3 text-slate-500">{{ $c['count'] }}</td><td class="px-5 py-3 font-bold text-slate-700">{{ number_format($c['value'], 2) }}</td></tr>
                                    @empty
                                        <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                <i data-lucide="warehouse" class="h-4 w-4"></i>
                            </span>
                            <h2 class="font-bold text-slate-800">حسب المستودع</h2>
                        </div>
                        <div class="max-h-[280px] overflow-y-auto">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 bg-slate-50/95 text-right text-xs font-bold text-slate-500">
                                    <tr><th class="px-5 py-3">المستودع</th><th class="px-5 py-3">العدد</th><th class="px-5 py-3">القيمة</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($data['warehouse_breakdown'] as $w)
                                        <tr><td class="px-5 py-3 font-semibold text-slate-700">{{ $w['name'] }}</td><td class="px-5 py-3 text-slate-500">{{ $w['count'] }}</td><td class="px-5 py-3 font-bold text-slate-700">{{ number_format($w['value'], 2) }}</td></tr>
                                    @empty
                                        <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            @php
                $itemBadgeColors = [
                    'in_stock' => 'bg-emerald-50 text-[#16856B]',
                    'sold' => 'bg-slate-100 text-slate-500',
                    'missing' => 'bg-red-50 text-red-700',
                    'damaged' => 'bg-red-50 text-red-700',
                ];
            @endphp
            <section data-report-panel="items" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block" data-items-view-group>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-bold text-slate-800">القطع</h2>
                        <p class="mt-0.5 text-xs text-slate-400">
                            @if ($data['items']->total())
                                عرض {{ $data['items']->firstItem() }}–{{ $data['items']->lastItem() }} من أصل {{ $data['items']->total() }} قطعة
                            @else
                                لا توجد نتائج للعرض
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 print:hidden">
                        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                            <button type="button" data-items-view-btn="table"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-[#CDD3DA] shadow-sm transition">
                                <i data-lucide="table-2" class="h-3.5 w-3.5"></i> جدول
                            </button>
                            <button type="button" data-items-view-btn="cards"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">
                                <i data-lucide="layout-grid" class="h-3.5 w-3.5"></i> بطاقات
                            </button>
                        </div>

                        <form method="GET" class="flex items-center gap-1.5">
                            @foreach (request()->except(['per_page', 'page']) as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <x-search-select name="per_page" label="عرض" id="report_per_page"
                                :selected="$data['items']->perPage()"
                                :options="collect([20, 50, 75, 100, 150, 200])->map(fn ($n) => ['id' => $n, 'label' => $n])"
                                onchange="this.form.submit()" searchPlaceholder="ابحث..." />
                        </form>
                    </div>
                </div>

                <div data-items-view-panel="cards" class="hidden">
                    @if ($data['items']->isEmpty())
                        <div class="px-6 py-16 text-center">
                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <i data-lucide="package-x" class="h-7 w-7"></i>
                            </span>
                            <h3 class="mt-4 font-bold text-slate-700">لا توجد قطع ضمن الفلترة الحالية</h3>
                        </div>
                    @else
                        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($data['items'] as $item)
                                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-[#A8B0BB]/50 hover:shadow-md">
                                    <div class="flex h-40 items-center justify-center overflow-hidden bg-slate-50">
                                        @if ($item->images->first())
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($item->images->first()->path) }}" class="h-full w-full object-cover">
                                        @else
                                            <i data-lucide="gem" class="h-9 w-9 text-slate-300"></i>
                                        @endif
                                    </div>
                                    <div class="p-4">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-600">{{ $item->item_code }}</span>
                                            <span class="rounded-lg px-2 py-1 text-[11px] font-bold {{ $itemBadgeColors[$item->status] ?? 'bg-amber-50 text-amber-700' }}">{{ $item->statusLabel() }}</span>
                                        </div>
                                        <p class="mt-2 truncate font-bold text-slate-800">{{ $item->name ?: optional($item->category)->name }}</p>
                                        <p class="truncate text-xs text-slate-400">{{ optional($item->category)->name ?? '—' }} · {{ optional($item->warehouse)->name ?? '—' }}</p>
                                        <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                                            <span>{{ $item->karat ? $item->karat.' عيار' : '—' }}</span>
                                            <span>{{ $item->weight_g ? number_format($item->weight_g, 3).' جم' : '—' }}</span>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                            <span class="font-extrabold text-[#7F1D2D]">{{ number_format(hide_sell_price() ? $item->cost : $item->sell_price, 2) }}</span>
                                            <a href="{{ route('items.show', $item) }}" title="عرض تفاصيل القطعة"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                                <i data-lucide="eye" class="h-4 w-4"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div data-items-view-panel="table" class="overflow-x-auto">
                    <table class="w-full min-w-[980px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">الصورة</th>
                                <th class="px-5 py-3.5">كود القطعة</th>
                                <th class="px-5 py-3.5">الاسم</th>
                                <th class="px-5 py-3.5">التصنيف</th>
                                <th class="px-5 py-3.5">المستودع</th>
                                <th class="px-5 py-3.5">الوزن</th>
                                <th class="px-5 py-3.5">التكلفة</th>
                                @unless (hide_sell_price())<th class="px-5 py-3.5">سعر البيع</th>@endunless
                                <th class="px-5 py-3.5">الحالة</th>
                                <th class="px-5 py-3.5">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['items'] as $item)
                                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                    <td class="px-5 py-3">
                                        @if ($item->images->first())
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($item->images->first()->path) }}" class="h-10 w-10 rounded-lg border border-slate-200 object-cover">
                                        @else
                                            <span class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300">
                                                <i data-lucide="image" class="h-4 w-4"></i>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">{{ $item->item_code }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ $item->name ?: optional($item->category)->name }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ optional($item->category)->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ optional($item->warehouse)->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->weight_g ? number_format($item->weight_g, 2).' جم' : '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ number_format($item->cost, 2) }}</td>
                                    @unless (hide_sell_price())<td class="px-5 py-3 font-bold text-slate-700">{{ number_format($item->sell_price, 2) }}</td>@endunless
                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-lg px-2.5 py-1.5 text-xs font-bold {{ $itemBadgeColors[$item->status] ?? 'bg-amber-50 text-amber-700' }}">{{ $item->statusLabel() }}</span>
                                    </td>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('items.show', $item) }}" title="عرض تفاصيل القطعة"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                            <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">لا توجد قطع ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($data['items']->hasPages())
                    <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5 print:hidden">
                        {{ $data['items']->onEachSide(1)->links() }}
                    </div>
                @endif
            </section>

            @unless (hide_sell_price())
            <section data-report-panel="issues" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700">
                        <i data-lucide="triangle-alert" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">مشاكل التسعير ({{ $issuesCount }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[500px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr><th class="px-5 py-3">كود القطعة</th><th class="px-5 py-3">الاسم</th><th class="px-5 py-3">المشكلة</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['no_price_issues']->concat($data['below_cost_issues']) as $i)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">{{ $i->item_code }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $i->name }}</td>
                                    <td class="px-5 py-3 text-red-600">{{ $data['no_price_issues']->contains('id', $i->id) ? 'بدون سعر بيع' : 'سعر البيع أقل من التكلفة' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">لا توجد مشاكل تسعير حاليًا.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            @endunless
        </div>
    </div>
</div>

<script>
(function () {
    var group = document.querySelector('[data-items-view-group]');
    if (!group || group.dataset.bound === '1') return;
    group.dataset.bound = '1';

    var panels = group.querySelectorAll('[data-items-view-panel]');
    var storageKey = 'inventory-report-view';

    function setView(view) {
        group.querySelectorAll('[data-items-view-btn]').forEach(function (btn) {
            var active = btn.dataset.itemsViewBtn === view;
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-[#CDD3DA]', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-slate-500', !active);
        });
        panels.forEach(function (p) {
            p.classList.toggle('hidden', p.dataset.itemsViewPanel !== view);
        });
        try { window.localStorage.setItem(storageKey, view); } catch (e) {}
        if (window.lucide) window.lucide.createIcons();
    }

    group.querySelectorAll('[data-items-view-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setView(btn.dataset.itemsViewBtn);
        });
    });

    var saved = null;
    try { saved = window.localStorage.getItem(storageKey); } catch (e) {}
    if (saved === 'cards' || saved === 'table') setView(saved);
})();
</script>

@include('partials._inventory-print-modal', [
    'filters' => $filters,
    'categories' => $categories,
    'warehouses' => $warehouses,
    'customers' => $customers,
    'suppliers' => $suppliers,
])
@endsection
