@extends('layouts.app')

@section('title', 'تقرير المعارض')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-exhibitions-hero", "title": "تقرير المعارض", "description": "أداء كل معرض: عدد القطع المرسلة إليه والمباعة والمرتجعة منه، إجمالي مبيعاته، مصاريفه، وصافي ربحه."},
    {"id": "report-exhibitions-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة، حالة المعرض، أو البحث بالاسم/الكود/المدينة."},
    {"id": "report-exhibitions-stats", "title": "الملخص", "description": "عدد المعارض، القطع المباعة مقابل المرسلة، إجمالي المبيعات والمصاريف، وصافي الربح لكل المعارض ضمن الفلتر."},
    {"id": "report-exhibitions-table", "title": "المعارض", "description": "أداء كل معرض على حدة بنفس المؤشرات، مع رابط طباعة أو تصدير Excel أعلى الصفحة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $statusLabels = \App\Models\Exhibition::STATUS_LABELS;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-exhibitions-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير المعارض</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">أداء كل معرض: القطع المرسلة والمباعة والمرتجعة، المبيعات، المصاريف، وصافي الربح.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="building-2" class="h-3 w-3"></i>
                        {{ $summary['exhibitions_count'] }} معرض
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('reports.exhibitions.print', request()->query()) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة
                    </a>
                    <a href="{{ route('reports.exhibitions.export', request()->query()) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        تصدير Excel
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-exhibitions-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="min-w-[160px]">
                <x-search-select name="status" label="الحالة"
                    :selected="$filters['status']"
                    :options="collect($statusLabels)->map(fn ($label, $value) => ['id' => $value, 'label' => $label])"
                    placeholder="كل الحالات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="اسم المعرض، الكود، أو المدينة..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.exhibitions') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 print:grid-cols-5 print:gap-2" data-onboarding-id="report-exhibitions-stats">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد المعارض</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['exhibitions_count']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="building-2" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">قطع مباعة / مرسلة</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['items_sold']) }} / {{ number_format($summary['items_sent']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="gem" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">المبيعات</p>
                <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['revenue'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">المصاريف</p>
                <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($summary['expenses'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 print:hidden"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-[#A8B0BB]/40 bg-[#7F1D2D]/[0.04] p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-[#7F1D2D]">صافي الربح</p>
                <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['profit'], 2) }} <small class="text-[11px] font-semibold text-[#7F1D2D]/50">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/10 text-[#7F1D2D] print:hidden"><i data-lucide="badge-percent" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="report-exhibitions-table">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="building-2" class="h-4 w-4"></i>
            </span>
            <h2 class="font-bold text-slate-800">المعارض ({{ $data['rows']->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">المعرض</th>
                        <th class="px-5 py-3.5">المدينة</th>
                        <th class="px-5 py-3.5">الفترة</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">مرسلة</th>
                        <th class="px-5 py-3.5">مباعة</th>
                        <th class="px-5 py-3.5">مرتجعة</th>
                        <th class="px-5 py-3.5">المبيعات</th>
                        <th class="px-5 py-3.5">المصاريف</th>
                        <th class="px-5 py-3.5">صافي الربح</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-700">{{ $row['name'] }}</p>
                                <p class="font-mono text-[11px] text-slate-400">{{ $row['code'] }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['city'] ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['start_date'] }} → {{ $row['end_date'] }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['status'] }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['items_sent']) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['items_sold']) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['items_returned']) }}</td>
                            <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($row['revenue'], 2) }}</td>
                            <td class="px-5 py-3.5 text-red-600">{{ number_format($row['expenses'], 2) }}</td>
                            <td class="px-5 py-3.5 font-bold {{ $row['profit'] >= 0 ? 'text-[#7F1D2D]' : 'text-red-600' }}">{{ number_format($row['profit'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">لا توجد معارض ضمن الفلترة الحالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
