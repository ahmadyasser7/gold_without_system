@extends('layouts.app')

@section('title', 'فواتير البيع')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "si-hero", "title": "فواتير البيع", "description": "بيع مباشر لعميل مسجّل أو عميل نقدي. اضغط \"فاتورة بيع جديدة\" هنا لبدء فاتورة، وتذكّر أن الترحيل هو ما يُخرج القطع فعليًا من المخزون."},
    {"id": "si-stats", "title": "ملخص الفواتير", "description": "إجمالي عدد الفواتير، كم منها لسه مسودة (غير مرحّلة)، وإجمالي قيمة الفواتير المُرحّلة فعليًا."},
    {"id": "si-filters", "title": "البحث والفلترة", "description": "ابحث برقم الفاتورة أو اسم العميل، وضيّق النتائج بالحالة (مسودة/مُرحّل/ملغى) أو رتّبها بالأحدث/الأقدم."},
    {"id": "si-table", "title": "قائمة الفواتير", "description": "كل فواتير البيع مرتبة هنا مع حالتها. اضغط على أي فاتورة لعرض تفاصيلها أو طباعتها."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all' || $selectedInvoices->isNotEmpty();
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]" data-onboarding-id="si-hero">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="receipt" class="h-4 w-4"></i>
                        إدارة المبيعات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">فواتير البيع</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">بيع مباشر لعميل مسجّل أو عميل نقدي، وترحيل يُخرج القطع من المخزون.</p>

                    <a href="{{ route('sales-invoices.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        فاتورة بيع جديدة
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="si-stats">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="receipt" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي الفواتير</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-amber-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition group-hover:scale-105">
                        <i data-lucide="circle-alert" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">فواتير مسودة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-amber-700">{{ number_format($summary['draft']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-emerald-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B] transition group-hover:scale-105">
                        <i data-lucide="wallet" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">قيمة المُرحّل</p>
                    </div>
                    <p class="shrink-0 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['posted_value'], 2) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="si-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">اعثر على الفاتورة المطلوبة بحسب رقمها أو حالتها</p>
                    </div>
                </div>

                <form method="GET" id="siFiltersForm" class="space-y-3">
                    @include('partials._multi-search-field', [
                        'fieldKey' => 'si',
                        'label' => 'رقم الفاتورة أو العميل',
                        'placeholder' => 'اكتب رقم الفاتورة أو اسم العميل...',
                        'searchUrl' => route('sales-invoices.search'),
                        'arrayParamName' => 'invoices',
                        'search' => $search,
                        'selectedItems' => $selectedInvoices,
                        'formId' => 'siFiltersForm',
                    ])

                    <x-search-select id="si_status" name="status" label="الحالة"
                        :selected="$status"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الحالات'],
                            ['id' => 'draft', 'label' => 'مسودة'],
                            ['id' => 'posted', 'label' => 'مُرحّل'],
                            ['id' => 'canceled', 'label' => 'ملغى'],
                        ]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                    <x-search-select id="si_sort" name="sort" label="الترتيب"
                        :selected="$sort"
                        :options="[
                            ['id' => 'newest', 'label' => 'الأحدث أولًا'],
                            ['id' => 'oldest', 'label' => 'الأقدم أولًا'],
                        ]"
                        placeholder="الأحدث أولًا" searchPlaceholder="ابحث..." />

                    <div class="flex gap-2 pt-1">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('sales-invoices.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="si-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة فواتير البيع</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($invoices->total())
                            عرض {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} من أصل {{ $invoices->total() }} فاتورة
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[880px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم الفاتورة</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">العميل</th>
                            <th class="px-5 py-3.5">المصدر</th>
                            <th class="px-5 py-3.5">عدد القطع</th>
                            <th class="px-5 py-3.5">الإجمالي</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invoices as $inv)
                            @php $st = $statusStyles[$inv->status]; @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="receipt" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $inv->invoice_no }}</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs font-semibold text-slate-600 tabular-nums">{{ $inv->created_at?->format('Y/m/d') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-xs font-extrabold text-[#D1D6DD]">
                                            {{ mb_substr($inv->partyName(), 0, 1) }}
                                        </span>
                                        <span class="font-bold text-slate-700">{{ $inv->partyName() }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">
                                        <i data-lucide="{{ $inv->source_type === 'quotation' ? 'shield-check' : 'zap' }}" class="h-3 w-3"></i>
                                        {{ $inv->source_type === 'quotation' ? 'من سند أمانة' : 'مباشر' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $inv->lines_count }}</span>
                                </td>
                                <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($inv->total, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                        {{ $st['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('sales-invoices.show', $inv) }}" title="عرض التفاصيل"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                        <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'receipt' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد فواتير بيع بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول فاتورة بيع.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('sales-invoices.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <a href="{{ route('sales-invoices.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء فاتورة بيع جديدة
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $invoices->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
