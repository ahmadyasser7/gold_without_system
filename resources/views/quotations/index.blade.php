@extends('layouts.app')

@section('title', 'سندات الأمانة')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "quotations-hero", "title": "سندات الأمانة", "description": "احجز قطعًا لعميل وثبّت سعر الذهب وقت الحجز، دون إخراجها من المخزون فعليًا. اضغط \"سند أمانة جديد\" للبدء، ثم حوّل السند لاحقًا لفاتورة بيع أو ألغِه."},
    {"id": "quotations-stats", "title": "ملخص السندات", "description": "إجمالي عدد سندات الأمانة، كم منها لسه نشط (مسودة/مُرسل/موافَق عليه)، وكم سند تم تحويله فعليًا لفاتورة بيع."},
    {"id": "quotations-filters", "title": "البحث والفلترة", "description": "ابحث برقم السند أو اسم العميل، وضيّق النتائج بالحالة (مسودة، مُرسل، موافَق عليه، منتهي، مُحوَّل لفاتورة، ملغى)."},
    {"id": "quotations-table", "title": "قائمة السندات", "description": "كل سندات الأمانة مع تاريخ الصلاحية والحالة. اضغط على أي سند لعرض تفاصيله أو تحويله لفاتورة بيع."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'sent' => ['label' => 'مُرسل', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'approved' => ['label' => 'موافَق عليه', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'expired' => ['label' => 'منتهي', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
        'converted' => ['label' => 'مُحوَّل لفاتورة', 'class' => 'bg-[#7F1D2D]/10 text-[#7F1D2D] ring-[#7F1D2D]/15', 'dot' => 'bg-[#7F1D2D]'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-red-50 text-red-600 ring-red-100', 'dot' => 'bg-red-400'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all' || $selectedQuotations->isNotEmpty();
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]" data-onboarding-id="quotations-hero">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                        إدارة المبيعات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">سندات الأمانة</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">احجز قطعًا لعميل مع تثبيت سعر الذهب، ثم حوّلها لفاتورة بيع أو ألغِها.</p>

                    <a href="{{ route('quotations.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        سند أمانة جديد
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="quotations-stats">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="shield-check" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي السندات</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-sky-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 transition group-hover:scale-105">
                        <i data-lucide="clock" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">سندات نشطة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-sky-700">{{ number_format($summary['active']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-emerald-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B] transition group-hover:scale-105">
                        <i data-lucide="circle-check-big" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">مُحوَّلة لفواتير</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-[#16856B]">{{ number_format($summary['converted']) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="quotations-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">اعثر على السند المطلوب بحسب رقمه أو حالته</p>
                    </div>
                </div>

                <form method="GET" id="qFiltersForm" class="space-y-3">
                    @include('partials._multi-search-field', [
                        'fieldKey' => 'q',
                        'label' => 'رقم السند أو العميل',
                        'placeholder' => 'اكتب رقم السند أو اسم العميل...',
                        'searchUrl' => route('quotations.search'),
                        'arrayParamName' => 'quotations',
                        'search' => $search,
                        'selectedItems' => $selectedQuotations,
                        'formId' => 'qFiltersForm',
                    ])

                    <x-search-select id="q_status" name="status" label="الحالة"
                        :selected="$status"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الحالات'],
                            ['id' => 'draft', 'label' => 'مسودة'],
                            ['id' => 'sent', 'label' => 'مُرسل'],
                            ['id' => 'approved', 'label' => 'موافَق عليه'],
                            ['id' => 'expired', 'label' => 'منتهي'],
                            ['id' => 'converted', 'label' => 'مُحوَّل لفاتورة'],
                            ['id' => 'canceled', 'label' => 'ملغى'],
                        ]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                    <div class="flex gap-2 pt-1">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('quotations.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="quotations-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة سندات الأمانة</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($quotations->total())
                            عرض {{ $quotations->firstItem() }}–{{ $quotations->lastItem() }} من أصل {{ $quotations->total() }} سند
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
                            <th class="px-5 py-3.5">رقم السند</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">العميل</th>
                            <th class="px-5 py-3.5">صالح حتى</th>
                            <th class="px-5 py-3.5">عدد القطع</th>
                            <th class="px-5 py-3.5">الإجمالي</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($quotations as $q)
                            @php $st = $statusStyles[$q->status]; @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="shield-check" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $q->quotation_no }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $q->created_at?->format('Y/m/d') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-xs font-extrabold text-[#D1D6DD]">
                                            {{ mb_substr($q->customer->name, 0, 1) }}
                                        </span>
                                        <span class="font-bold text-slate-700">{{ $q->customer->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $q->valid_until?->format('Y/m/d') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $q->lines_count }}</span>
                                </td>
                                <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($q->total, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                        {{ $st['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('quotations.show', $q) }}" title="عرض التفاصيل"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                        <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'shield-check' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد سندات أمانة بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول سند أمانة.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('quotations.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <a href="{{ route('quotations.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء سند أمانة جديد
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($quotations->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $quotations->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
