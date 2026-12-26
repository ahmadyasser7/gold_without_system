@extends('layouts.app')

@section('title', 'الرصيد الافتتاحي')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "opening-balances-hero", "title": "الرصيد الافتتاحي", "description": "أنشئ أرصدة العملاء والموردين والموظفين الافتتاحية، وراجع المستندات قبل ترحيلها. اضغط \"مستند افتتاحي جديد\" للبدء."},
    {"id": "opening-balances-import", "title": "استيراد من إكسل", "description": "استورد أرصدة افتتاحية دفعة واحدة من ملف إكسل بدل إدخالها يدويًا لكل طرف."},
    {"id": "opening-balances-stats", "title": "ملخص المستندات", "description": "إجمالي المستندات، المسودات، المستندات المُرحّلة، والمستندات الملغاة."},
    {"id": "opening-balances-filters", "title": "البحث والفلترة", "description": "ابحث برقم المستند، وصفّي حسب نوع الطرف (عملاء/موردون/موظفون) أو الحالة، ورتّب النتائج."},
    {"id": "opening-balances-table", "title": "قائمة المستندات", "description": "قائمة المستندات الافتتاحية، مع إمكانية التبديل بين عرض الجدول والبطاقات. المستندات المسودة فقط تقدر ترحّلها أو تلغيها من هنا."}
]
</script>
@endpush
@php
    $hasActiveFilters = $search !== '' || $type !== 'all' || $status !== 'all' || $sort !== 'newest';
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
    ];
    $entryTypeStyles = [
        'customers' => ['label' => 'عملاء', 'icon' => 'users', 'class' => 'bg-sky-50 text-sky-700'],
        'suppliers' => ['label' => 'موردون', 'icon' => 'truck', 'class' => 'bg-violet-50 text-violet-700'],
        'employees' => ['label' => 'موظفون', 'icon' => 'user', 'class' => 'bg-amber-50 text-amber-700'],
    ];
@endphp

<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="opening-balances-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    التأسيس المالي
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الرصيد الافتتاحي</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أنشئ أرصدة العملاء والموردين الافتتاحية، وراجع المستندات قبل ترحيلها.</p>
            </div>

            <div class="flex shrink-0 flex-col gap-2 sm:items-end">
                <button type="button" data-open-opening-balance-modal
                    class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                    </span>
                    مستند افتتاحي جديد
                </button>
                <button type="button" data-open-opening-balance-import-modal data-onboarding-id="opening-balances-import"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                    استيراد من إكسل
                </button>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" data-onboarding-id="opening-balances-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="file-text" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي المستندات</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['count']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <i data-lucide="circle-alert" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">المسودات</p>
                <p class="mt-0.5 text-xl font-extrabold text-amber-700">{{ number_format($summary['draft']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">المستندات المُرحّلة</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($summary['posted']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-500">
                <i data-lucide="x" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">المستندات الملغاة</p>
                <p class="mt-0.5 text-xl font-extrabold text-red-600">{{ number_format($summary['canceled']) }}</p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="opening-balances-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                <p class="text-[11px] text-slate-400">اعثر على المستند المطلوب بحسب رقمه أو نوعه أو حالته</p>
            </div>
        </div>

        <form id="openingBalanceFiltersForm" method="GET" action="{{ route('opening-balances.index') }}"
            class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(240px,1.4fr)_minmax(150px,.65fr)_minmax(150px,.65fr)_minmax(150px,.65fr)_auto]">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            <div>
                <label for="opening_balance_search" class="mb-1.5 block text-xs font-semibold text-slate-600">رقم المستند</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="opening_balance_search" type="search" name="search" value="{{ $search }}"
                        placeholder="اكتب رقم المستند للبحث..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
            </div>

            <div>
                <x-search-select name="type" label="نوع الطرف"
                    :selected="$type"
                    :options="[
                        ['id' => 'all', 'label' => 'الكل'],
                        ['id' => 'customers', 'label' => 'العملاء'],
                        ['id' => 'suppliers', 'label' => 'الموردون'],
                        ['id' => 'employees', 'label' => 'الموظفون'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div>
                <x-search-select name="status" label="حالة المستند"
                    :selected="$status"
                    :options="[
                        ['id' => 'all', 'label' => 'كل الحالات'],
                        ['id' => 'draft', 'label' => 'مسودة'],
                        ['id' => 'posted', 'label' => 'مُرحّل'],
                        ['id' => 'canceled', 'label' => 'ملغى'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div>
                <x-search-select name="sort" label="ترتيب حسب"
                    :selected="$sort"
                    :options="[
                        ['id' => 'newest', 'label' => 'الأحدث أولًا'],
                        ['id' => 'oldest', 'label' => 'الأقدم أولًا'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 md:flex-none">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('opening-balances.index') }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="opening-balances-table">
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">مستندات الرصيد الافتتاحي</h2>
                <p class="mt-0.5 text-xs text-slate-400">
                    @if ($entries->total())
                        عرض {{ $entries->firstItem() }}–{{ $entries->lastItem() }} من أصل {{ $entries->total() }} مستند
                    @else
                        لا توجد نتائج للعرض
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-search-select name="per_page" label="عدد الصفوف"
                    :selected="$perPage"
                    :options="[
                        ['id' => 20, 'label' => '20'],
                        ['id' => 50, 'label' => '50'],
                        ['id' => 100, 'label' => '100'],
                        ['id' => 150, 'label' => '150'],
                    ]"
                    formId="openingBalanceFiltersForm"
                    onchange="document.getElementById('openingBalanceFiltersForm').requestSubmit()"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />

                <span class="mx-0.5 h-7 w-px bg-slate-200"></span>

                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" aria-label="طريقة العرض">
                    <a href="{{ route('opening-balances.index', array_merge(request()->except('page'), ['view' => 'table'])) }}"
                        title="عرض كجدول" aria-label="عرض كجدول"
                        class="inline-flex h-8 w-9 items-center justify-center rounded-lg transition {{ $viewMode === 'table' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'bg-[#7F1D2D]/[0.06] text-[#7F1D2D] hover:bg-[#7F1D2D]/10' }}">
                        <i data-lucide="list" class="h-4 w-4"></i>
                    </a>
                    <a href="{{ route('opening-balances.index', array_merge(request()->except('page'), ['view' => 'cards'])) }}"
                        title="عرض كبطاقات" aria-label="عرض كبطاقات"
                        class="inline-flex h-8 w-9 items-center justify-center rounded-lg transition {{ $viewMode === 'cards' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'bg-[#7F1D2D]/[0.06] text-[#7F1D2D] hover:bg-[#7F1D2D]/10' }}">
                        <i data-lucide="layout-grid" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>
        </div>

        @if ($viewMode === 'table')
            <div class="overflow-x-auto" data-view-mode="table">
                <table class="w-full min-w-[1050px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم المستند</th>
                            <th class="px-5 py-3.5">النوع</th>
                            <th class="px-5 py-3.5">تاريخ الإنشاء</th>
                            <th class="px-5 py-3.5">عدد الأسطر</th>
                            <th class="px-5 py-3.5">إجمالي المبالغ</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entries as $entry)
                            @php
                                $entryStatus = $statusStyles[$entry->status];
                                $totalAmount = (float) ($entry->lines_sum_debit ?? 0) + (float) ($entry->lines_sum_credit ?? 0);
                            @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="file-text" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $entry->entry_no }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold {{ $entryTypeStyles[$entry->entry_type]['class'] }}">
                                        <i data-lucide="{{ $entryTypeStyles[$entry->entry_type]['icon'] }}" class="h-3.5 w-3.5"></i>
                                        {{ $entryTypeStyles[$entry->entry_type]['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $entry->created_at->format('Y/m/d - h:i A') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $entry->lines_count }}</span>
                                </td>
                                <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($totalAmount, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $entryStatus['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $entryStatus['dot'] }}"></span>
                                        {{ $entryStatus['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($entry->status === 'draft')
                                        <div class="flex items-center gap-1.5">
                                            <form method="POST" action="{{ route('opening-balances.post', $entry) }}" data-confirm="هل تريد ترحيل هذا المستند؟ لا يمكن تعديله بعد الترحيل.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="ترحيل المستند"
                                                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#7F1D2D]/[0.07] px-3 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white">
                                                    <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                                    ترحيل
                                                </button>
                                            </form>
                                            @if (current_employee_can_route('opening-balances.cancel'))
                                            <form method="POST" action="{{ route('opening-balances.cancel', $entry) }}" data-confirm="هل تريد إلغاء هذا المستند؟">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="إلغاء المستند"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                                    <i data-lucide="x" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'file-text' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد مستندات افتتاحية بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول مستند رصيد افتتاحي.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('opening-balances.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <button type="button" data-open-opening-balance-modal class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء مستند جديد
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="bg-slate-50/60 p-4 sm:p-5" data-view-mode="cards">
                @if ($entries->isNotEmpty())
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($entries as $entry)
                            @php
                                $entryStatus = $statusStyles[$entry->status];
                                $totalAmount = (float) ($entry->lines_sum_debit ?? 0) + (float) ($entry->lines_sum_credit ?? 0);
                            @endphp
                            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-[#A8B0BB]/50 hover:shadow-[0_12px_28px_rgba(15,23,42,.08)]">
                                <div class="flex items-start justify-between border-b border-slate-100 p-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]">
                                            <i data-lucide="file-text" class="h-5 w-5"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate font-mono text-sm font-extrabold text-slate-800">{{ $entry->entry_no }}</h3>
                                            <p class="mt-1 text-[11px] text-slate-400">{{ $entry->created_at->format('Y/m/d - h:i A') }}</p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $entryStatus['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $entryStatus['dot'] }}"></span>
                                        {{ $entryStatus['label'] }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 divide-x divide-x-reverse divide-slate-100 p-4 text-center">
                                    <div>
                                        <p class="text-[10px] text-slate-400">النوع</p>
                                        <p class="mt-1 text-xs font-bold text-slate-700">{{ $entryTypeStyles[$entry->entry_type]['label'] }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-slate-400">عدد الأسطر</p>
                                        <p class="mt-1 text-xs font-bold text-slate-700">{{ $entry->lines_count }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-slate-400">إجمالي المبلغ</p>
                                        <p class="mt-1 text-xs font-bold text-slate-700">{{ number_format($totalAmount, 2) }}</p>
                                    </div>
                                </div>

                                <div class="flex min-h-14 items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
                                    @if ($entry->status === 'draft')
                                        <form method="POST" action="{{ route('opening-balances.post', $entry) }}" data-confirm="هل تريد ترحيل هذا المستند؟ لا يمكن تعديله بعد الترحيل.">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">
                                                <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                                ترحيل المستند
                                            </button>
                                        </form>
                                        @if (current_employee_can_route('opening-balances.cancel'))
                                        <form method="POST" action="{{ route('opening-balances.cancel', $entry) }}" data-confirm="هل تريد إلغاء هذا المستند؟">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                                                <i data-lucide="x" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">{{ $entry->status === 'posted' ? 'تم ترحيل هذا المستند' : 'تم إلغاء هذا المستند' }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm">
                            <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'file-text' }}" class="h-7 w-7"></i>
                        </span>
                        <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد مستندات افتتاحية بعد' }}</h3>
                        <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول مستند رصيد افتتاحي.' }}</p>
                    </div>
                @endif
            </div>
        @endif

        @if ($entries->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $entries->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>

@include('opening-balances._modal')
@include('opening-balances._import-modal')
@endsection
