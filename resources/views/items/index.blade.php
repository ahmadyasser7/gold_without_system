@extends('layouts.app')

@section('title', 'القطع (المخزون)')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "items-hero", "title": "صفحة القطع (المخزون)", "description": "من هنا تتابع كل قطعة مجوهرات بمخزونك: كودها، عيارها، وزنها، وحالتها. تنبيه: القطع تُضاف فقط عبر فاتورة شراء أو سند عرض، لا يوجد زر إضافة مباشر بهذي الصفحة."},
    {"id": "items-stats", "title": "ملخص المخزون", "description": "نظرة سريعة على إجمالي عدد القطع، كم قطعة متوفرة فعليًا بالمخزون، وإجمالي قيمتها بسعر البيع."},
    {"id": "items-filters", "title": "البحث والفلترة", "description": "ابحث بكود القطعة أو الرقم الإضافي أو رقم الموديل، أو ضيّق النتائج بالحالة والمستودع والتصنيف والعيار وغيرها."},
    {"id": "items-toolbar", "title": "أدوات العرض", "description": "بدّل بين عرض جدول أو بطاقات، أضف أعمدة اختيارية للجدول (الصورة، الرقم الإضافي، رقم الموديل)، وتحكم بعدد الصفوف بكل صفحة."},
    {"id": "items-table", "title": "قائمة القطع", "description": "اضغط على أي عنوان عمود لترتيب النتائج حسبه. من عمود الإجراءات تقدر تعرض تفاصيل القطعة أو تعدّلها مباشرة."}
]
</script>
@endpush
@php
    $activeFilterKeys = ['search', 'status', 'warehouse_id', 'category_id', 'karat', 'condition', 'weight_min', 'weight_max', 'price_min', 'price_max', 'source_type', 'party_id'];
    $hasActiveFilters = collect($activeFilterKeys)->contains(fn ($key) => request()->filled($key));
    $statusOptions = collect(\App\Models\JewelryItem::STATUS_LABELS)->map(fn ($label, $value) => ['id' => $value, 'label' => $label])->values()->all();
    $warehouseOptions = $warehouses->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])->values()->all();
    $perPageOptions = collect([20, 50, 75, 100, 150, 200])->map(fn ($n) => ['id' => $n, 'label' => (string) $n])->values()->all();
    $categoryOptions = $categories->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])->values()->all();
    $karatOptions = $karats->map(fn ($k) => ['id' => $k, 'label' => $k.' عيار'])->values()->all();
    $conditionOptions = [['id' => 'new', 'label' => 'جديد'], ['id' => 'used', 'label' => 'مستعمل']];
    $sourceTypeOptions = [['id' => 'purchase_invoice', 'label' => 'فاتورة شراء'], ['id' => 'offer_voucher', 'label' => 'سند عرض']];
    $rangeField = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="items-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="gem" class="h-4 w-4"></i>
                إدارة المخزون
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">القطع (المخزون)</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">تابع كل قطعة مجوهرات على حدة: كودها، عيارها، وزنها، وحالتها بالمخزون. القطع تُضاف فقط عبر فاتورة شراء أو سند عرض.</p>
        </div>
    </section>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[340px_1fr]">
        <div class="space-y-5">
            {{-- الإحصائيات --}}
            <section class="grid grid-cols-2 gap-3" data-onboarding-id="items-stats">
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <i data-lucide="boxes" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">إجمالي القطع</p>
                        <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($stats['total']) }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                        <i data-lucide="circle-check-big" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">متوفرة بالمخزون</p>
                        <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($stats['in_stock']) }}</p>
                    </div>
                </div>
                <div class="col-span-2 flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                        <i data-lucide="wallet" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ hide_sell_price() ? 'قيمة المتوفر (التكلفة)' : 'قيمة المتوفر (سعر البيع)' }}</p>
                        <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($stats['in_stock_value'], 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                    </div>
                </div>
            </section>

            {{-- الفلترة --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="items-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">خصّص النتائج للوصول إلى القطعة المطلوبة بسرعة</p>
                    </div>
                </div>

                <form method="GET" class="space-y-3">
                    <div class="relative" data-item-search-root data-search-url="{{ route('items.search') }}">
                        <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-600">بحث ذكي بالقطعة</label>
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input id="search" type="text" name="search" value="{{ request('search') }}" autocomplete="off"
                                placeholder="اكتب كود القطعة أو الرقم الإضافي أو رقم الموديل..." data-item-search-input
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div data-item-search-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-30 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                            <div data-item-search-results class="max-h-80 overflow-y-auto p-1.5"></div>
                        </div>
                    </div>

                    <div>
                        <x-search-select name="status" label="الحالة"
                            :selected="request('status')"
                            :options="$statusOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <x-search-select name="warehouse_id" label="المستودع"
                            :selected="request('warehouse_id')"
                            :options="$warehouseOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <x-search-select name="category_id" label="التصنيف"
                            :selected="request('category_id')"
                            :options="$categoryOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <x-search-select name="karat" label="العيار"
                            :selected="request('karat')"
                            :options="$karatOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <x-search-select name="condition" label="حالة القطعة"
                            :selected="request('condition')"
                            :options="$conditionOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نطاق الوزن (جم)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" step="0.001" min="0" name="weight_min" value="{{ request('weight_min') }}" placeholder="من" class="{{ $rangeField }}">
                            <input type="number" step="0.001" min="0" name="weight_max" value="{{ request('weight_max') }}" placeholder="إلى" class="{{ $rangeField }}">
                        </div>
                    </div>

                    @unless (hide_sell_price())
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نطاق سعر البيع</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" step="0.01" min="0" name="price_min" value="{{ request('price_min') }}" placeholder="من" class="{{ $rangeField }}">
                            <input type="number" step="0.01" min="0" name="price_max" value="{{ request('price_max') }}" placeholder="إلى" class="{{ $rangeField }}">
                        </div>
                    </div>
                    @endunless

                    <div>
                        <x-search-select name="source_type" label="نوع الفاتورة المصدر"
                            :selected="request('source_type')"
                            :options="$sourceTypeOptions"
                            placeholder="الكل" searchPlaceholder="ابحث..." />
                    </div>

                    @include('partials._party-search-field', [
                        'fieldKey' => 'item_filter_party',
                        'allowTypeToggle' => true,
                        'customerSearchUrl' => route('customers.search'),
                        'supplierSearchUrl' => route('suppliers.search'),
                        'hiddenIdName' => 'party_id',
                        'hiddenTypeName' => 'party_type',
                        'selected' => $selectedParty,
                        'required' => false,
                    ])

                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('items.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </div>

        {{-- الجدول: العمود الرئيسي --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-800">قائمة القطع</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($items->total())
                            عرض {{ $items->firstItem() }}–{{ $items->lastItem() }} من أصل {{ $items->total() }} قطعة
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2" data-onboarding-id="items-toolbar">
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" data-items-view-group>
                        <button type="button" data-items-view-btn="table"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-[#CDD3DA] shadow-sm transition">
                            <i data-lucide="table-2" class="h-3.5 w-3.5"></i> جدول
                        </button>
                        <button type="button" data-items-view-btn="cards"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">
                            <i data-lucide="layout-grid" class="h-3.5 w-3.5"></i> بطاقات
                        </button>
                    </div>

                    <div class="relative" data-columns-root>
                        <button type="button" data-columns-toggle
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-100">
                            <i data-lucide="columns-3" class="h-3.5 w-3.5"></i> الأعمدة
                        </button>
                        <div data-columns-dropdown class="absolute inset-x-0 sm:inset-x-auto sm:left-0 top-[calc(100%+6px)] z-30 hidden w-56 overflow-hidden rounded-xl border border-slate-200 bg-white p-2 shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                            <p class="px-2 py-1 text-[11px] font-bold text-slate-400">أعمدة إضافية للجدول</p>
                            <label class="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <input type="checkbox" data-col-toggle="image" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                صورة القطعة
                            </label>
                            <label class="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <input type="checkbox" data-col-toggle="extra_number" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                الرقم الإضافي
                            </label>
                            <label class="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <input type="checkbox" data-col-toggle="model_number" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                رقم الموديل
                            </label>
                        </div>
                    </div>

                    <form method="GET" class="flex items-center gap-1.5">
                        @foreach (request()->except(['per_page', 'page']) as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <x-search-select name="per_page" label="عرض"
                            :selected="$perPage"
                            :options="$perPageOptions"
                            onchange="this.form.submit()"
                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                    </form>
                </div>
            </div>

            @php
                $badgeColors = [
                    'in_stock' => 'bg-emerald-50 text-[#16856B]',
                    'sold' => 'bg-slate-100 text-slate-500',
                    'missing' => 'bg-red-50 text-red-700',
                    'damaged' => 'bg-red-50 text-red-700',
                ];
            @endphp

            <div data-items-view-panel="cards" class="hidden">
                @if ($items->isEmpty())
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'gem' }}" class="h-7 w-7"></i>
                        </span>
                        <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد قطع بالمخزون بعد' }}</h3>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $hasActiveFilters ? 'جرّب تغيير الفلاتر أو إعادة تعيينها.' : 'القطع تُضاف فقط عبر فاتورة شراء أو سند عرض.' }}
                        </p>
                        @if ($hasActiveFilters)
                            <a href="{{ route('items.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                إعادة تعيين الفلاتر
                            </a>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($items as $item)
                            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-[#A8B0BB]/50 hover:shadow-md">
                                <label class="absolute right-2.5 top-2.5 z-10 flex h-6 w-6 items-center justify-center rounded-lg bg-white/90 shadow-sm">
                                    <input type="checkbox" data-item-select value="{{ $item->id }}" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                </label>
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
                                        <span class="rounded-lg px-2 py-1 text-[11px] font-bold {{ $badgeColors[$item->status] ?? 'bg-amber-50 text-amber-700' }}">{{ $item->statusLabel() }}</span>
                                    </div>
                                    <p class="mt-2 truncate font-bold text-slate-800">{{ $item->name ?: $item->category->name }}</p>
                                    <p class="truncate text-xs text-slate-400">{{ $item->category->name }} · {{ $item->warehouse->name }}</p>
                                    <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                                        <span>{{ $item->karat ? $item->karat.' عيار' : '—' }}</span>
                                        <span>{{ $item->weight_g ? number_format($item->weight_g, 3).' جم' : '—' }}</span>
                                    </div>
                                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                        <span class="font-extrabold text-[#7F1D2D]">{{ number_format(hide_sell_price() ? $item->cost : $item->sell_price, 2) }}</span>
                                        <div class="flex items-center gap-1">
                                            <a href="{{ route('items.show', $item) }}" title="عرض تفاصيل القطعة"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                                <i data-lucide="eye" class="h-4 w-4"></i>
                                            </a>
                                            @if ($item->status !== 'sold')
                                            <a href="{{ route('items.edit', $item) }}" title="تعديل القطعة"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div data-items-view-panel="table" class="overflow-x-auto" data-onboarding-id="items-table">
                <table class="w-full min-w-[950px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="w-10 px-3 py-3.5">
                                <input type="checkbox" data-items-select-all class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                            </th>
                            <th class="hidden px-5 py-3.5" data-col="image">الصورة</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', ['col' => 'item_code', 'label' => 'الكود'])</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', ['col' => 'name', 'label' => 'القطعة'])</th>
                            <th class="hidden px-5 py-3.5" data-col="extra_number">@include('partials._sort-link', ['col' => 'extra_number', 'label' => 'الرقم الإضافي'])</th>
                            <th class="hidden px-5 py-3.5" data-col="model_number">@include('partials._sort-link', ['col' => 'model_number', 'label' => 'رقم الموديل'])</th>
                            <th class="px-5 py-3.5">المستودع</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', ['col' => 'karat', 'label' => 'العيار'])</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', ['col' => 'weight_g', 'label' => 'الوزن'])</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', hide_sell_price() ? ['col' => 'cost', 'label' => 'التكلفة'] : ['col' => 'sell_price', 'label' => 'سعر البيع'])</th>
                            <th class="px-5 py-3.5">@include('partials._sort-link', ['col' => 'status', 'label' => 'الحالة'])</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $item)
                            @php
                                $variantsList = $item->variantValues
                                    ->map(fn ($v) => ['label' => optional($v->definition)->name, 'value' => $v->value])
                                    ->filter(fn ($v) => $v['label']);
                            @endphp
                            <tr class="group cursor-pointer transition hover:bg-[#A8B0BB]/[0.035]" data-item-row data-target="item-detail-{{ $item->id }}">
                                <td class="px-3 py-4" data-no-row-open>
                                    <input type="checkbox" data-item-select value="{{ $item->id }}" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                </td>
                                <td class="hidden px-5 py-4" data-col="image">
                                    @if ($item->images->first())
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($item->images->first()->path) }}" class="h-10 w-10 rounded-lg border border-slate-200 object-cover">
                                    @else
                                        <span class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300">
                                            <i data-lucide="image" class="h-4 w-4"></i>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="chevron-down" class="h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform" data-item-chevron></i>
                                        <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ $item->item_code }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-800">{{ $item->name ?: $item->category->name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $item->category->name }}</p>
                                </td>
                                <td class="hidden px-5 py-4 font-mono text-xs text-slate-600" data-col="extra_number">{{ $item->extra_number ?: '—' }}</td>
                                <td class="hidden px-5 py-4 font-mono text-xs text-slate-600" data-col="model_number">{{ $item->model_number ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $item->warehouse->name }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $item->karat ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $item->weight_g ? number_format($item->weight_g, 3).' جم' : '—' }}</td>
                                <td class="px-5 py-4 font-semibold text-slate-800">{{ number_format(hide_sell_price() ? $item->cost : $item->sell_price, 2) }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-lg px-2.5 py-1.5 text-xs font-bold {{ $badgeColors[$item->status] ?? 'bg-amber-50 text-amber-700' }}">
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="relative inline-block" data-no-row-open data-item-actions>
                                        <button type="button" data-item-actions-toggle
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100">
                                            <i data-lucide="ellipsis-vertical" class="h-[18px] w-[18px]"></i>
                                        </button>
                                        <div data-item-actions-menu class="absolute left-0 top-[calc(100%+4px)] z-20 hidden w-52 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                                            <a href="{{ route('items.show', $item) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                                <i data-lucide="eye" class="h-3.5 w-3.5"></i> عرض التفاصيل
                                            </a>
                                            @if ($item->status !== 'sold')
                                            <a href="{{ route('items.edit', $item) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i> تعديل
                                            </a>
                                            @endif
                                            <div class="my-1 border-t border-slate-100"></div>
                                            <button type="button" data-add-image-btn data-item-id="{{ $item->id }}"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                                <i data-lucide="image-plus" class="h-3.5 w-3.5"></i>
                                                {{ $item->images->isNotEmpty() ? 'إضافة صورة فرعية' : 'إضافة صورة' }}
                                            </button>
                                            @if ($item->images->isNotEmpty())
                                                <button type="button" data-ai-generate-btn data-item-id="{{ $item->id }}"
                                                    data-images="{{ $item->images->map(fn ($i) => ['id' => $i->id, 'url' => \Illuminate\Support\Facades\Storage::url($i->path)])->toJson() }}"
                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                                    <i data-lucide="sparkles" class="h-3.5 w-3.5"></i>
                                                    توليد صورة جديدة بالذكاء الاصطناعي
                                                </button>
                                            @endif
                                            <form method="POST" action="{{ route('items.toggle-store', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                                    <i data-lucide="{{ $item->show_in_store ? 'eye-off' : 'store' }}" class="h-3.5 w-3.5"></i>
                                                    {{ $item->show_in_store ? 'إخفاء من المتجر' : 'إضافة للمتجر' }}
                                                </button>
                                            </form>
                                        </div>
                                        <form method="POST" action="{{ route('items.add-images', $item) }}" enctype="multipart/form-data" class="hidden" data-add-image-form data-item-id="{{ $item->id }}">
                                            @csrf
                                            <input type="file" name="images[]" multiple accept="image/*" data-add-image-input>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr id="item-detail-{{ $item->id }}" class="hidden" data-item-detail-row>
                                <td colspan="12" class="border-t border-slate-100 bg-slate-50/60 px-5 py-5">
                                    <div class="flex flex-col gap-5 lg:flex-row">
                                        @if ($item->images->isNotEmpty())
                                            <div class="flex shrink-0 flex-wrap gap-2 lg:w-48">
                                                @foreach ($item->images as $img)
                                                    <button type="button" class="image-viewer-trigger group/img relative h-20 w-20 overflow-hidden rounded-lg border border-slate-200"
                                                        data-images="{{ $item->images->map(fn ($i) => \Illuminate\Support\Facades\Storage::url($i->path))->toJson() }}"
                                                        data-title="{{ $item->name ?: $item->category->name }}">
                                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" class="h-full w-full object-cover">
                                                        <span class="absolute inset-0 flex items-center justify-center bg-black/0 opacity-0 transition group-hover/img:bg-black/30 group-hover/img:opacity-100">
                                                            <i data-lucide="zoom-in" class="h-5 w-5 text-white"></i>
                                                        </span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif

                                        <div class="flex-1">
                                            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
                                                <div><dt class="text-[11px] text-slate-400">الرقم الإضافي</dt><dd class="font-bold text-slate-700">{{ $item->extra_number ?: '—' }}</dd></div>
                                                <div><dt class="text-[11px] text-slate-400">رقم الموديل</dt><dd class="font-bold text-slate-700">{{ $item->model_number ?: '—' }}</dd></div>
                                                <div><dt class="text-[11px] text-slate-400">حالة القطعة</dt><dd class="font-bold text-slate-700">{{ $item->condition === 'used' ? 'مستعمل' : 'جديد' }}</dd></div>
                                                <div><dt class="text-[11px] text-slate-400">التكلفة</dt><dd class="font-bold text-slate-700">{{ number_format($item->cost, 2) }}</dd></div>
                                                @if (\App\Support\DocumentEditFeatures::showAdditionalCost())
                                                <div><dt class="text-[11px] text-slate-400">تكلفة إضافية</dt><dd class="font-bold text-slate-700">{{ number_format($item->additional_cost, 2) }}</dd></div>
                                                @endif
                                                <div><dt class="text-[11px] text-slate-400">سعر البطاقة</dt><dd class="font-bold text-slate-700">{{ $item->card_price ? number_format($item->card_price, 2) : '—' }}</dd></div>
                                            </dl>

                                            @if ($variantsList->isNotEmpty())
                                                <div class="mt-4">
                                                    <p class="mb-1.5 text-[11px] font-semibold text-slate-500">المتغيرات</p>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach ($variantsList as $v)
                                                            <span class="rounded-lg bg-white px-2.5 py-1 text-xs font-bold text-slate-600 ring-1 ring-slate-200">{{ $v['label'] }}: {{ $v['value'] }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            @if ($item->description)
                                                <div class="mt-4">
                                                    <p class="mb-1.5 text-[11px] font-semibold text-slate-500">الوصف</p>
                                                    <p class="text-sm text-slate-600">{{ $item->description }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'gem' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد قطع بالمخزون بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $hasActiveFilters ? 'جرّب تغيير الفلاتر أو إعادة تعيينها.' : 'القطع تُضاف فقط عبر فاتورة شراء أو سند عرض.' }}
                                    </p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('items.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $items->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>

<div class="fixed inset-x-0 bottom-6 z-[1300] hidden justify-center px-3" data-items-bulk-bar>
    <div class="flex flex-wrap items-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] p-2 pe-3 text-sm shadow-[0_14px_35px_rgba(91,21,32,.35)] sm:rounded-full">
        <span class="flex items-center gap-2 whitespace-nowrap rounded-full bg-white/10 px-3 py-2 text-xs font-extrabold text-[#E8EBEF]">
            <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[#A8B0BB] px-1 text-[11px] font-extrabold text-[#5B1520]" data-items-bulk-count>0</span>
            قطعة محددة
        </span>

        <div class="h-6 w-px bg-white/15"></div>

        <div class="relative" data-bulk-category-root>
            <button type="button" data-bulk-category-toggle
                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2 text-xs font-bold text-white/85 transition hover:bg-white/10">
                <i data-lucide="tag" class="h-3.5 w-3.5"></i> تغيير الصنف
            </button>
            <div data-bulk-category-dropdown class="absolute bottom-[calc(100%+10px)] right-0 z-10 hidden w-60 overflow-hidden rounded-xl border border-slate-200 bg-white p-3 text-slate-700 shadow-[0_16px_38px_rgba(15,23,42,.25)]">
                <p class="mb-2 px-0.5 text-[11px] font-bold text-slate-400">اختر الصنف الجديد لكل القطع المحددة</p>
                <x-search-select name="" label="الصنف" :hideLabel="true" class="mb-2.5"
                    :inputAttributes="['data-bulk-category-select' => true]"
                    :options="$categories->map(fn ($cat) => ['id' => $cat->id, 'label' => $cat->name])"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
                <button type="button" data-bulk-category-confirm
                    class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#7F1D2D] px-3 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40" disabled>
                    <i data-lucide="check" class="h-3.5 w-3.5"></i> تطبيق
                </button>
            </div>
        </div>

        <div class="relative {{ hide_sell_price() ? 'hidden' : '' }}" data-bulk-price-root>
            <button type="button" data-bulk-price-toggle
                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-2 text-xs font-bold text-white/85 transition hover:bg-white/10">
                <i data-lucide="percent" class="h-3.5 w-3.5"></i> تغيير سعر البيع
            </button>
            <div data-bulk-price-dropdown class="absolute bottom-[calc(100%+10px)] right-0 z-10 hidden w-72 overflow-hidden rounded-xl border border-slate-200 bg-white p-3 text-slate-700 shadow-[0_16px_38px_rgba(15,23,42,.25)]">
                <p class="mb-2 px-0.5 text-[11px] font-bold text-slate-400">تعديل سعر البيع لكل القطع المحددة</p>

                <div class="mb-2.5 grid grid-cols-2 gap-1.5">
                    <button type="button" data-bulk-price-mode-btn="markup"
                        class="rounded-lg border border-[#7F1D2D] bg-[#7F1D2D] px-2 py-1.5 text-[11px] font-bold text-white transition">هامش على التكلفة</button>
                    <button type="button" data-bulk-price-mode-btn="fixed"
                        class="rounded-lg border border-slate-200 px-2 py-1.5 text-[11px] font-bold text-slate-500 transition hover:bg-slate-50">مبلغ ثابت</button>
                </div>

                <div data-bulk-price-markup-fields>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">نسبة الهامش فوق التكلفة الإجمالية (%)</label>
                    <input type="number" step="0.01" placeholder="مثال: 25" data-bulk-price-markup-input
                        class="mb-1 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <p class="mb-1.5 text-[10px] leading-4 text-slate-400">السعر الجديد = التكلفة الإجمالية للقطعة + النسبة المدخلة (يختلف السعر باختلاف تكلفة كل قطعة)</p>
                </div>

                <div data-bulk-price-fixed-fields class="hidden">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">سعر البيع الثابت لكل القطع</label>
                    <input type="number" step="0.01" min="0" placeholder="مثال: 1500" data-bulk-price-fixed-input
                        class="mb-1 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <p class="mb-1.5 text-[10px] leading-4 text-slate-400">يُطبَّق نفس السعر على كل القطع المحددة بغض النظر عن تكلفتها</p>
                </div>

                <button type="button" data-bulk-price-confirm
                    class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#7F1D2D] px-3 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40" disabled>
                    <i data-lucide="check" class="h-3.5 w-3.5"></i> تطبيق
                </button>
            </div>
        </div>

        <button type="button" data-bulk-add-store
            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-[#A8B0BB] px-4 py-2 text-xs font-extrabold text-[#5B1520] shadow-[0_6px_16px_rgba(168,176,187,.35)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
            <i data-lucide="store" class="h-3.5 w-3.5"></i> إضافة للمتجر الإلكتروني
        </button>

        <button type="button" data-items-bulk-clear title="إلغاء التحديد"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-white/70 transition hover:bg-white/10 hover:text-white">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
</div>

<form method="POST" action="{{ route('items.bulk.add-to-store') }}" class="hidden" data-bulk-form="add-to-store">
    @csrf
</form>
<form method="POST" action="{{ route('items.bulk.change-category') }}" class="hidden" data-bulk-form="change-category">
    @csrf
    <input type="hidden" name="category_id" data-bulk-category-input>
</form>
<form method="POST" action="{{ route('items.bulk.change-sell-price') }}" class="hidden" data-bulk-form="change-sell-price">
    @csrf
    <input type="hidden" name="mode" data-bulk-price-mode-input>
    <input type="hidden" name="markup_percent" data-bulk-price-markup-value-input>
    <input type="hidden" name="fixed_amount" data-bulk-price-fixed-value-input>
</form>

<script>
(function () {
    document.querySelectorAll('[data-item-search-root]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var url = root.dataset.searchUrl;
        var input = root.querySelector('[data-item-search-input]');
        var dropdown = root.querySelector('[data-item-search-dropdown]');
        var resultsBox = root.querySelector('[data-item-search-results]');
        var form = input.closest('form');
        var currentResults = [];
        var highlightedIndex = -1;

        function escapeHtml(str) {
            var div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function formatNumber(n) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function setOpen(open) {
            dropdown.classList.toggle('hidden', !open);
            if (!open) highlightedIndex = -1;
        }

        function optionButtons() {
            return Array.prototype.slice.call(resultsBox.querySelectorAll('button'));
        }

        function highlight(index) {
            var buttons = optionButtons();
            if (!buttons.length) { highlightedIndex = -1; return; }
            if (index < 0) index = buttons.length - 1;
            if (index >= buttons.length) index = 0;
            highlightedIndex = index;
            buttons.forEach(function (b, i) {
                b.classList.toggle('bg-[#7F1D2D]/[0.055]', i === highlightedIndex);
            });
            buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
        }

        function selectItem(item) {
            input.value = item.item_code;
            setOpen(false);
            form.submit();
        }

        function render(list) {
            resultsBox.replaceChildren();
            currentResults = list;
            highlightedIndex = -1;

            if (!list.length) {
                var empty = document.createElement('div');
                empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
                empty.textContent = 'لا توجد نتائج مطابقة';
                resultsBox.appendChild(empty);
                setOpen(true);
                return;
            }

            list.forEach(function (item) {
                var opt = document.createElement('button');
                opt.type = 'button';
                opt.className = 'flex w-full items-start gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#7F1D2D]/[0.055]';
                var thumb = item.image
                    ? '<img src="' + item.image + '" class="h-11 w-11 shrink-0 rounded-lg border border-slate-200 object-cover">'
                    : '<span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';

                var metaBits = [];
                if (item.extra_number) metaBits.push('إضافي: ' + item.extra_number);
                if (item.model_number) metaBits.push('موديل: ' + item.model_number);
                if (item.karat) metaBits.push(item.karat + ' عيار');
                if (item.weight_g) metaBits.push(item.weight_g + ' جم');

                var variantsLine = (item.variants || []).map(function (v) { return v.label + ': ' + v.value; }).join(' • ');

                opt.innerHTML = thumb +
                    '<span class="min-w-0 flex-1">' +
                        '<span class="flex items-center gap-2">' +
                            '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                            (@json(! hide_sell_price()) && item.sell_price ? '<span class="shrink-0 text-xs font-bold text-slate-600">' + formatNumber(item.sell_price) + '</span>' : '') +
                        '</span>' +
                        '<span class="mt-0.5 block font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</span>' +
                        (metaBits.length ? '<span class="mt-0.5 block text-[11px] text-slate-500">' + escapeHtml(metaBits.join(' • ')) + '</span>' : '') +
                        (variantsLine ? '<span class="mt-0.5 block text-[11px] text-[#7F1D2D]">' + escapeHtml(variantsLine) + '</span>' : '') +
                    '</span>';

                opt.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    selectItem(item);
                });
                resultsBox.appendChild(opt);
            });

            setOpen(true);
            if (window.lucide) window.lucide.createIcons();
        }

        var searchTimer, controller;
        input.addEventListener('input', function () {
            var term = input.value.trim();
            window.clearTimeout(searchTimer);
            if (controller) controller.abort();
            if (!term) { setOpen(false); return; }

            searchTimer = window.setTimeout(function () {
                controller = new AbortController();
                var u = new URL(url, window.location.origin);
                u.searchParams.set('q', term);
                fetch(u, { headers: { Accept: 'application/json' }, signal: controller.signal })
                    .then(function (r) { return r.json(); })
                    .then(render)
                    .catch(function (e) { if (e.name !== 'AbortError') setOpen(false); });
            }, 250);
        });

        input.addEventListener('focus', function () {
            if (input.value.trim() && resultsBox.children.length) setOpen(true);
        });

        input.addEventListener('keydown', function (e) {
            var isOpen = !dropdown.classList.contains('hidden');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                highlight(highlightedIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                highlight(highlightedIndex - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                var item = currentResults[highlightedIndex >= 0 ? highlightedIndex : 0];
                if (item) selectItem(item);
            } else if (e.key === 'Escape') {
                setOpen(false);
            }
        });

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && e.target !== input) setOpen(false);
        });
    });
})();
</script>

<script>
(function () {
    document.querySelectorAll('[data-item-row]').forEach(function (row) {
        if (row.dataset.bound === '1') return;
        row.dataset.bound = '1';

        row.addEventListener('click', function (e) {
            if (e.target.closest('[data-no-row-open]')) return;

            var detailRow = document.getElementById(row.dataset.target);
            var chevron = row.querySelector('[data-item-chevron]');
            if (!detailRow) return;

            var isOpen = !detailRow.classList.contains('hidden');
            detailRow.classList.toggle('hidden', isOpen);
            if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(-180deg)';
        });
    });
})();
</script>

<script>
(function () {
    var group = document.querySelector('[data-items-view-group]');
    if (!group || group.dataset.bound === '1') return;
    group.dataset.bound = '1';

    var panels = document.querySelectorAll('[data-items-view-panel]');
    var storageKey = 'items-index-view';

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

<script>
(function () {
    var root = document.querySelector('[data-columns-root]');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    var toggleBtn = root.querySelector('[data-columns-toggle]');
    var dropdown = root.querySelector('[data-columns-dropdown]');
    var checkboxes = root.querySelectorAll('[data-col-toggle]');
    var storageKey = 'items-index-columns';

    function applyColumn(col, visible) {
        document.querySelectorAll('[data-col="' + col + '"]').forEach(function (el) {
            el.classList.toggle('hidden', !visible);
        });
    }

    function save() {
        var state = {};
        checkboxes.forEach(function (cb) { state[cb.dataset.colToggle] = cb.checked; });
        try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (e) {}
    }

    var saved = {};
    try { saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}'); } catch (e) {}

    checkboxes.forEach(function (cb) {
        var visible = !!saved[cb.dataset.colToggle];
        cb.checked = visible;
        applyColumn(cb.dataset.colToggle, visible);
        cb.addEventListener('change', function () {
            applyColumn(cb.dataset.colToggle, cb.checked);
            save();
        });
    });

    toggleBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.toggle('hidden');
    });

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== toggleBtn) dropdown.classList.add('hidden');
    });
})();
</script>

<dialog data-image-viewer class="w-full max-w-3xl rounded-2xl border-0 bg-transparent p-0 backdrop:bg-black/70">
    <div class="overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <h3 class="text-sm font-bold text-slate-800" data-image-viewer-title></h3>
            <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" data-image-viewer-close>
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div class="relative flex items-center justify-center bg-slate-900" style="min-height: 24rem;">
            <button type="button" class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow transition hover:bg-white" data-image-viewer-prev>
                <i data-lucide="chevron-right" class="h-5 w-5"></i>
            </button>
            <img src="" alt="" class="max-h-[28rem] max-w-full object-contain" data-image-viewer-img>
            <button type="button" class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow transition hover:bg-white" data-image-viewer-next>
                <i data-lucide="chevron-left" class="h-5 w-5"></i>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3" data-image-viewer-thumbs></div>
        <div class="flex items-center justify-end gap-2 px-5 py-3">
            <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50" data-image-viewer-close>إلغاء</button>
            <a href="#" download class="flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-[#CDD3DA] transition hover:bg-[#681825]" data-image-viewer-download>
                <i data-lucide="download" class="h-4 w-4"></i>
                تنزيل الصورة
            </a>
        </div>
    </div>
</dialog>

<script>
(function () {
    var viewerDialog = document.querySelector('[data-image-viewer]');
    if (!viewerDialog || viewerDialog.dataset.bound === '1') return;
    viewerDialog.dataset.bound = '1';
    document.body.appendChild(viewerDialog);

    var viewerImg = viewerDialog.querySelector('[data-image-viewer-img]');
    var viewerTitle = viewerDialog.querySelector('[data-image-viewer-title]');
    var viewerThumbs = viewerDialog.querySelector('[data-image-viewer-thumbs]');
    var viewerPrev = viewerDialog.querySelector('[data-image-viewer-prev]');
    var viewerNext = viewerDialog.querySelector('[data-image-viewer-next]');
    var viewerDownload = viewerDialog.querySelector('[data-image-viewer-download]');
    var viewerImages = [];
    var viewerIndex = 0;

    function renderViewer() {
        var src = viewerImages[viewerIndex];
        viewerImg.src = src;
        viewerDownload.href = src;
        var multi = viewerImages.length > 1;
        viewerPrev.classList.toggle('hidden', !multi);
        viewerNext.classList.toggle('hidden', !multi);
        viewerThumbs.classList.toggle('hidden', !multi);
        viewerThumbs.innerHTML = '';
        if (multi) {
            viewerImages.forEach(function (url, idx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'h-12 w-12 shrink-0 overflow-hidden rounded-lg border-2 transition ' + (idx === viewerIndex ? 'border-[#A8B0BB]' : 'border-transparent opacity-60 hover:opacity-100');
                var img = document.createElement('img');
                img.src = url;
                img.className = 'h-full w-full object-cover';
                btn.appendChild(img);
                btn.addEventListener('click', function () {
                    viewerIndex = idx;
                    renderViewer();
                });
                viewerThumbs.appendChild(btn);
            });
        }
        if (window.lucide) window.lucide.createIcons();
    }

    function openViewer(images, title) {
        viewerImages = images;
        viewerIndex = 0;
        viewerTitle.textContent = title || '';
        renderViewer();
        viewerDialog.showModal();
    }

    viewerPrev.addEventListener('click', function () {
        viewerIndex = (viewerIndex - 1 + viewerImages.length) % viewerImages.length;
        renderViewer();
    });
    viewerNext.addEventListener('click', function () {
        viewerIndex = (viewerIndex + 1) % viewerImages.length;
        renderViewer();
    });
    viewerDialog.querySelectorAll('[data-image-viewer-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            viewerDialog.close();
        });
    });
    viewerDialog.addEventListener('click', function (e) {
        if (e.target === viewerDialog) viewerDialog.close();
    });

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.image-viewer-trigger');
        if (!trigger) return;
        var images = [];
        try {
            images = JSON.parse(trigger.dataset.images || '[]');
        } catch (err) {
            images = [];
        }
        if (!images.length) return;
        openViewer(images, trigger.dataset.title);
    });
})();
</script>

<script>
(function () {
    function closeAllMenus(except) {
        document.querySelectorAll('[data-item-actions-menu]').forEach(function (menu) {
            if (menu !== except) menu.classList.add('hidden');
        });
    }

    document.querySelectorAll('[data-item-actions]').forEach(function (wrap) {
        if (wrap.dataset.bound === '1') return;
        wrap.dataset.bound = '1';

        var toggleBtn = wrap.querySelector('[data-item-actions-toggle]');
        var menu = wrap.querySelector('[data-item-actions-menu]');

        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = menu.classList.contains('hidden');
            closeAllMenus();
            if (willOpen) {
                var rect = toggleBtn.getBoundingClientRect();
                var spaceBelow = window.innerHeight - rect.bottom;
                var flipUp = spaceBelow < 240;
                menu.classList.toggle('top-[calc(100%+4px)]', !flipUp);
                menu.classList.toggle('bottom-[calc(100%+4px)]', flipUp);
            }
            menu.classList.toggle('hidden', !willOpen);
        });
    });

    document.addEventListener('click', function () {
        closeAllMenus();
    });

    document.querySelectorAll('[data-add-image-btn]').forEach(function (btn) {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';

        btn.addEventListener('click', function () {
            var form = document.querySelector('[data-add-image-form][data-item-id="' + btn.dataset.itemId + '"]');
            if (form) form.querySelector('[data-add-image-input]').click();
        });
    });

    document.querySelectorAll('[data-add-image-input]').forEach(function (input) {
        if (input.dataset.bound === '1') return;
        input.dataset.bound = '1';

        input.addEventListener('change', function () {
            if (input.files.length) input.closest('form').submit();
        });
    });
})();
</script>

<dialog id="ai-generate-modal" class="customer-dialog w-full max-w-lg rounded-2xl border-0 p-0 backdrop:bg-slate-900/50">
    <div class="max-h-[85vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h3 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i data-lucide="sparkles" class="h-4 w-4 text-[#7F1D2D]"></i>
                توليد صورة جديدة بالذكاء الاصطناعي
            </h3>
            <button type="button" data-ai-close class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="p-5">
            {{-- خطوة 1: اختيار الصورة المرجعية --}}
            <div data-ai-step="pick">
                <p class="mb-3 text-xs font-semibold text-slate-500">اختر صورة القطعة اللي تبي الذكاء الاصطناعي يستخدمها كمرجع:</p>
                <div data-ai-images-grid class="grid grid-cols-3 gap-2 sm:grid-cols-4"></div>
                <button type="button" data-ai-start class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5 disabled:cursor-not-allowed disabled:opacity-40" disabled>
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    ابدأ التوليد
                </button>
            </div>

            {{-- خطوة 2: التقدم --}}
            <div data-ai-step="progress" class="hidden py-2 text-center">
                <div class="relative mx-auto mb-5 flex aspect-square w-44 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-slate-100 via-[#A8B0BB]/10 to-slate-100 bg-[length:200%_200%] [animation:ai-shimmer_2.5s_ease-in-out_infinite]">
                    <span class="absolute inset-0 flex items-center justify-center">
                        <i data-lucide="image" class="h-12 w-12 text-slate-300"></i>
                    </span>
                    <span class="relative flex h-14 w-14 items-center justify-center rounded-full bg-white/90 shadow-lg">
                        <span class="h-8 w-8 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#7F1D2D]"></span>
                    </span>
                </div>

                <div class="mb-3 flex items-center justify-center gap-1.5" data-ai-stage-dots>
                    <span class="h-1.5 w-6 rounded-full bg-slate-200 transition-colors duration-300" data-ai-dot="analyzing"></span>
                    <span class="h-1.5 w-6 rounded-full bg-slate-200 transition-colors duration-300" data-ai-dot="prompting"></span>
                    <span class="h-1.5 w-6 rounded-full bg-slate-200 transition-colors duration-300" data-ai-dot="generating"></span>
                    <span class="h-1.5 w-6 rounded-full bg-slate-200 transition-colors duration-300" data-ai-dot="reviewing"></span>
                </div>

                <p data-ai-progress-text class="text-sm font-bold text-slate-700 opacity-100 transition-opacity duration-300">جاري تحليل الصورة...</p>
                <p class="mt-1.5 text-xs text-slate-400">قد تستغرق هذي العملية دقيقة أو أكثر، لا تغلق النافذة.</p>
            </div>

            {{-- خطوة 3: النتيجة --}}
            <div data-ai-step="result" class="hidden">
                <img data-ai-result-image class="mb-4 w-full rounded-xl border border-slate-200 object-cover" style="aspect-ratio:3/4">
                <div class="flex gap-2">
                    <form method="POST" data-ai-apply-form="replace" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">استبدال الصورة المرجعية</button>
                    </form>
                    <form method="POST" data-ai-apply-form="add" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">إضافة كصورة جديدة</button>
                    </form>
                </div>
            </div>

            {{-- خطوة 4: رفض المراجعة --}}
            <div data-ai-step="rejected" class="hidden">
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    <p class="mb-1 flex items-center gap-1.5 font-bold"><i data-lucide="triangle-alert" class="h-3.5 w-3.5"></i> رفض مراقب الجودة النتيجة:</p>
                    <p data-ai-rejected-notes></p>
                </div>
                <button type="button" data-ai-retry class="w-full rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">إعادة المحاولة</button>
            </div>

            {{-- خطوة 5: خطأ --}}
            <div data-ai-step="error" class="hidden">
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                    <p class="mb-1 flex items-center gap-1.5 font-bold"><i data-lucide="circle-alert" class="h-3.5 w-3.5"></i> حصل خطأ:</p>
                    <p data-ai-error-text></p>
                </div>
                <button type="button" data-ai-retry class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">إعادة المحاولة</button>
            </div>
        </div>
    </div>
</dialog>

<script>
(function () {
    var modal = document.getElementById('ai-generate-modal');
    if (!modal) return;

    var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    var currentItemId = null;
    var selectedImageId = null;
    var pollTimer = null;

    function showStep(name) {
        modal.querySelectorAll('[data-ai-step]').forEach(function (el) {
            el.classList.toggle('hidden', el.dataset.aiStep !== name);
        });
    }

    function stopPolling() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    }

    var stageOrder = ['analyzing', 'prompting', 'generating', 'reviewing'];

    function setProgressStatus(status, label) {
        var textEl = modal.querySelector('[data-ai-progress-text]');
        textEl.style.opacity = '0';
        setTimeout(function () {
            textEl.textContent = label;
            textEl.style.opacity = '1';
        }, 180);

        var currentIndex = stageOrder.indexOf(status);
        modal.querySelectorAll('[data-ai-dot]').forEach(function (dot) {
            var dotIndex = stageOrder.indexOf(dot.dataset.aiDot);
            dot.classList.toggle('bg-[#7F1D2D]', dotIndex <= currentIndex && currentIndex > -1);
            dot.classList.toggle('bg-slate-200', !(dotIndex <= currentIndex && currentIndex > -1));
        });
    }

    function openModal(itemId, images) {
        currentItemId = itemId;
        selectedImageId = null;
        stopPolling();
        showStep('pick');
        modal.querySelectorAll('[data-ai-dot]').forEach(function (dot) {
            dot.classList.remove('bg-[#7F1D2D]');
            dot.classList.add('bg-slate-200');
        });

        var grid = modal.querySelector('[data-ai-images-grid]');
        grid.innerHTML = '';
        images.forEach(function (img) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ai-ref-thumb h-20 w-full overflow-hidden rounded-lg border-2 border-transparent';
            btn.dataset.imageId = img.id;
            var image = document.createElement('img');
            image.src = img.url;
            image.className = 'h-full w-full object-cover';
            btn.appendChild(image);
            btn.addEventListener('click', function () {
                grid.querySelectorAll('.ai-ref-thumb').forEach(function (b) { b.classList.remove('border-[#A8B0BB]'); });
                btn.classList.add('border-[#A8B0BB]');
                selectedImageId = img.id;
                modal.querySelector('[data-ai-start]').disabled = false;
            });
            grid.appendChild(btn);
        });

        modal.showModal();
        if (window.lucide) window.lucide.createIcons();
    }

    function startGeneration() {
        if (!selectedImageId) return;
        showStep('progress');

        fetch('/items/' + currentItemId + '/ai-images', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ reference_image_id: selectedImageId }),
        }).then(function (res) {
            if (!res.ok) return res.json().then(function (data) { throw new Error(data.message || 'تعذّر بدء التوليد.'); });
            return res.json();
        }).then(function (data) {
            pollStatus(data.id);
        }).catch(function (err) {
            showError(err.message);
        });
    }

    function pollStatus(generationId) {
        pollTimer = setInterval(function () {
            fetch('/items/' + currentItemId + '/ai-images/' + generationId, {
                headers: { 'Accept': 'application/json' },
            }).then(function (res) { return res.json(); }).then(function (data) {
                setProgressStatus(data.status, data.status_label);

                if (!data.finished) return;
                stopPolling();

                if (data.status === 'completed') {
                    modal.querySelector('[data-ai-result-image]').src = data.generated_image_url;
                    modal.querySelectorAll('[data-ai-apply-form]').forEach(function (form) {
                        form.action = '/items/' + currentItemId + '/ai-images/' + generationId + '/apply';
                        var modeInput = form.querySelector('input[name="mode"]') || document.createElement('input');
                        modeInput.type = 'hidden';
                        modeInput.name = 'mode';
                        modeInput.value = form.dataset.aiApplyForm;
                        if (!form.contains(modeInput)) form.appendChild(modeInput);
                    });
                    showStep('result');
                } else if (data.status === 'rejected') {
                    modal.querySelector('[data-ai-rejected-notes]').textContent = data.review_notes || 'ما طابقت النتيجة معايير الجودة المطلوبة.';
                    showStep('rejected');
                } else {
                    showError(data.error_message || 'فشل التوليد لسبب غير معروف.');
                }
            }).catch(function () {
                stopPolling();
                showError('انقطع الاتصال أثناء متابعة حالة التوليد — حدّث الصفحة وتأكد من حالة القطعة.');
            });
        }, 2500);
    }

    function showError(message) {
        stopPolling();
        modal.querySelector('[data-ai-error-text]').textContent = message;
        showStep('error');
    }

    document.querySelectorAll('[data-ai-generate-btn]').forEach(function (btn) {
        if (btn.dataset.bound === '1') return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', function () {
            var images = [];
            try { images = JSON.parse(btn.dataset.images || '[]'); } catch (e) { images = []; }
            openModal(btn.dataset.itemId, images);
        });
    });

    modal.querySelector('[data-ai-start]').addEventListener('click', startGeneration);
    modal.querySelectorAll('[data-ai-retry]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            showStep('pick');
            modal.querySelectorAll('[data-ai-dot]').forEach(function (dot) {
                dot.classList.remove('bg-[#7F1D2D]');
                dot.classList.add('bg-slate-200');
            });
        });
    });
    modal.querySelector('[data-ai-close]').addEventListener('click', function () {
        stopPolling();
        modal.close();
    });
    modal.addEventListener('cancel', stopPolling);
})();
</script>

<script>
(function () {
    var bar = document.querySelector('[data-items-bulk-bar]');
    if (!bar || bar.dataset.bound === '1') return;
    bar.dataset.bound = '1';

    var countEl = bar.querySelector('[data-items-bulk-count]');
    var selectAllBoxes = document.querySelectorAll('[data-items-select-all]');
    var categoryRoot = bar.querySelector('[data-bulk-category-root]');
    var categoryDropdown = bar.querySelector('[data-bulk-category-dropdown]');
    var categorySelect = bar.querySelector('[data-bulk-category-select]');
    var categoryConfirmBtn = bar.querySelector('[data-bulk-category-confirm]');

    function allCheckboxesFor(id) {
        return document.querySelectorAll('[data-item-select][value="' + id + '"]');
    }

    function selectedIds() {
        var seen = {};
        document.querySelectorAll('[data-item-select]:checked').forEach(function (cb) { seen[cb.value] = true; });
        return Object.keys(seen);
    }

    function refresh() {
        var ids = selectedIds();
        countEl.textContent = ids.length;
        bar.classList.toggle('hidden', ids.length === 0);
        bar.classList.toggle('flex', ids.length > 0);
        categoryConfirmBtn.disabled = !categorySelect.value;
    }

    document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-item-select]')) return;
        allCheckboxesFor(e.target.value).forEach(function (cb) { cb.checked = e.target.checked; });
        refresh();
    });

    selectAllBoxes.forEach(function (box) {
        box.addEventListener('change', function () {
            document.querySelectorAll('[data-item-select]').forEach(function (cb) { cb.checked = box.checked; });
            refresh();
        });
    });

    bar.querySelector('[data-items-bulk-clear]').addEventListener('click', function () {
        document.querySelectorAll('[data-item-select]').forEach(function (cb) { cb.checked = false; });
        selectAllBoxes.forEach(function (box) { box.checked = false; });
        refresh();
    });

    function submitBulkForm(formSelector, extra) {
        var ids = selectedIds();
        if (!ids.length) return;
        var form = document.querySelector(formSelector);
        form.querySelectorAll('[data-bulk-item-input]').forEach(function (el) { el.remove(); });
        ids.forEach(function (id) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'item_ids[]';
            input.value = id;
            input.setAttribute('data-bulk-item-input', '1');
            form.appendChild(input);
        });
        if (extra) extra(form);
        form.submit();
    }

    bar.querySelector('[data-bulk-add-store]').addEventListener('click', async function () {
        var ids = selectedIds();
        if (!ids.length) return;
        if (!(await window.appConfirm('إضافة ' + ids.length + ' قطعة للمتجر الإلكتروني؟ (سيتم تجاهل أي قطعة غير متوفرة بالمخزون)'))) return;
        submitBulkForm('[data-bulk-form="add-to-store"]');
    });

    categoryRoot.querySelector('[data-bulk-category-toggle]').addEventListener('click', function (e) {
        e.stopPropagation();
        categoryDropdown.classList.toggle('hidden');
    });
    document.addEventListener('click', function (e) {
        if (!categoryRoot.contains(e.target)) categoryDropdown.classList.add('hidden');
    });
    categorySelect.addEventListener('change', function () {
        categoryConfirmBtn.disabled = !categorySelect.value;
    });
    categoryConfirmBtn.addEventListener('click', async function () {
        var ids = selectedIds();
        if (!ids.length || !categorySelect.value) return;
        // categorySelect صار حقل hidden جوّا حقل ذكي (x-search-select) بدل select عادي —
        // النص الظاهر نقرأه من data-ss-display بدل خاصية options/selectedIndex الأصلية.
        var categoryWrap = categorySelect.closest('[data-search-select]');
        var categoryDisplay = categoryWrap ? categoryWrap.querySelector('[data-ss-display]') : null;
        var categoryLabel = categoryDisplay ? categoryDisplay.textContent : '';
        if (!(await window.appConfirm('تغيير صنف ' + ids.length + ' قطعة إلى "' + categoryLabel + '"؟'))) return;
        submitBulkForm('[data-bulk-form="change-category"]', function (form) {
            form.querySelector('[data-bulk-category-input]').value = categorySelect.value;
        });
    });

    var priceRoot = bar.querySelector('[data-bulk-price-root]');
    var priceDropdown = bar.querySelector('[data-bulk-price-dropdown]');
    var priceModeBtns = bar.querySelectorAll('[data-bulk-price-mode-btn]');
    var priceMarkupFields = bar.querySelector('[data-bulk-price-markup-fields]');
    var priceFixedFields = bar.querySelector('[data-bulk-price-fixed-fields]');
    var priceMarkupInput = bar.querySelector('[data-bulk-price-markup-input]');
    var priceFixedInput = bar.querySelector('[data-bulk-price-fixed-input]');
    var priceConfirmBtn = bar.querySelector('[data-bulk-price-confirm]');
    var priceMode = 'markup';

    function currentPriceValue() {
        return priceMode === 'markup' ? priceMarkupInput.value : priceFixedInput.value;
    }

    function refreshPriceConfirmState() {
        var value = currentPriceValue();
        priceConfirmBtn.disabled = value === '' || isNaN(parseFloat(value));
    }

    priceRoot.querySelector('[data-bulk-price-toggle]').addEventListener('click', function (e) {
        e.stopPropagation();
        priceDropdown.classList.toggle('hidden');
    });
    document.addEventListener('click', function (e) {
        if (!priceRoot.contains(e.target)) priceDropdown.classList.add('hidden');
    });

    priceModeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            priceMode = btn.dataset.bulkPriceModeBtn;
            priceModeBtns.forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('border-[#7F1D2D]', active);
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('border-slate-200', !active);
                b.classList.toggle('text-slate-500', !active);
            });
            priceMarkupFields.classList.toggle('hidden', priceMode !== 'markup');
            priceFixedFields.classList.toggle('hidden', priceMode !== 'fixed');
            refreshPriceConfirmState();
        });
    });

    priceMarkupInput.addEventListener('input', refreshPriceConfirmState);
    priceFixedInput.addEventListener('input', refreshPriceConfirmState);

    priceConfirmBtn.addEventListener('click', async function () {
        var ids = selectedIds();
        var value = currentPriceValue();
        if (!ids.length || value === '' || isNaN(parseFloat(value))) return;

        var confirmMsg = priceMode === 'markup'
            ? 'تحديث سعر بيع ' + ids.length + ' قطعة بهامش ' + value + '% فوق التكلفة الإجمالية لكل قطعة؟'
            : 'تحديث سعر بيع ' + ids.length + ' قطعة ليصبح ' + value + ' لكل القطع؟';
        if (!(await window.appConfirm(confirmMsg))) return;

        submitBulkForm('[data-bulk-form="change-sell-price"]', function (form) {
            form.querySelector('[data-bulk-price-mode-input]').value = priceMode;
            form.querySelector('[data-bulk-price-markup-value-input]').value = priceMode === 'markup' ? value : '';
            form.querySelector('[data-bulk-price-fixed-value-input]').value = priceMode === 'fixed' ? value : '';
        });
    });

    refresh();
})();
</script>
@endsection
