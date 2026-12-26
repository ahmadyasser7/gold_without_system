@extends('layouts.app')

@section('title', $meta['title'])

@section('content')
@php
    $columns = $data['columns'];
    $totals = $data['totals'];
    $routeBase = 'reports.weight-'.$report;
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '';
    $showsPeriod = $report !== 'balances';
    $periodLabel = ($filters['date_from'] || $filters['date_to'])
        ? (($filters['date_from'] ?: '…').' → '.($filters['date_to'] ?: '…'))
        : 'كل الفترات';
    $cell = function (string $key, $value) use ($service) {
        if ($key === 'karat') {
            return $value ? $value.' عيار' : '—';
        }
        if (in_array($key, ['category', 'warehouse'], true)) {
            return $value;
        }

        return number_format((float) $value, $service->isWeightKey($key) ? 3 : 2);
    };
    $textKeys = ['category', 'karat', 'warehouse'];
@endphp

<div class="mx-auto max-w-[1200px] space-y-5 print:max-w-none print:space-y-3">
    {{-- رصيد الأوزان: بلا overflow-hidden كي لا تُقصّ قائمة الطباعة المنسدلة --}}
    <section class="relative {{ $report === 'balances' ? 'z-10' : 'overflow-hidden' }} rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="{{ $meta['icon'] }}" class="h-4 w-4"></i>
                    تقارير الأوزان
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">{{ $meta['title'] }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">{{ $meta['description'] }}</p>
                @if ($showsPeriod)
                    <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="calendar-days" class="h-3 w-3"></i>
                            {{ $periodLabel }}
                        </span>
                    </div>
                @endif
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    @if ($report === 'balances')
                        {{-- رصيد الأوزان: قائمة منسدلة تختار نوع الطباعة (إجمالي / تفصيلي) --}}
                        <details class="relative" data-testid="weight-print-menu">
                            <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15 [&::-webkit-details-marker]:hidden">
                                <i data-lucide="printer" class="h-4 w-4"></i>
                                طباعة
                                <i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>
                            </summary>
                            <div class="absolute end-0 z-20 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white text-right shadow-lg">
                                <a href="{{ route($routeBase.'.print', array_merge(request()->query(), ['mode' => 'summary'])) }}" target="_blank" class="flex items-center gap-2 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                                    <i data-lucide="list" class="h-4 w-4 text-[#7F1D2D]"></i>
                                    إجمالي
                                </a>
                                <a href="{{ route($routeBase.'.print', array_merge(request()->query(), ['mode' => 'detailed'])) }}" target="_blank" class="flex items-center gap-2 border-t border-slate-100 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                                    <i data-lucide="list-tree" class="h-4 w-4 text-[#7F1D2D]"></i>
                                    تفصيلي
                                    <span class="text-[11px] font-semibold text-slate-400">(الحركات والأرصدة الافتتاحية)</span>
                                </a>
                            </div>
                        </details>
                    @else
                        <a href="{{ route($routeBase.'.print', request()->query()) }}" target="_blank"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="printer" class="h-4 w-4"></i>
                            طباعة
                        </a>
                    @endif
                    <a href="{{ route($routeBase.'.export', request()->query()) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        تصدير Excel
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if ($showsPeriod)
        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        تطبيق
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route($routeBase) }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-testid="weight-report-table">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        @foreach ($columns as $key => $label)
                            <th class="px-5 py-3.5">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]" data-testid="weight-report-row">
                            @foreach ($columns as $key => $label)
                                <td class="px-5 py-3.5 {{ in_array($key, $textKeys, true) ? 'font-bold text-slate-700' : 'tabular-nums text-slate-700' }}">{{ $cell($key, $row[$key] ?? null) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="px-6 py-12 text-center text-slate-400">لا توجد بيانات وزن ضمن الفلترة الحالية.</td></tr>
                    @endforelse
                </tbody>
                @if ($data['rows']->isNotEmpty())
                    <tfoot>
                        <tr class="border-t-2 border-slate-100 bg-slate-50/60 font-extrabold text-slate-900" data-testid="weight-report-totals">
                            @foreach ($columns as $key => $label)
                                <td class="px-5 py-3.5 tabular-nums">
                                    @if ($loop->first)
                                        الإجمالي
                                    @elseif (array_key_exists($key, $totals))
                                        {{ $cell($key, $totals[$key]) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</div>
@endsection
