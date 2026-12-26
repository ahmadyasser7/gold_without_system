@extends('layouts.app')

@section('title', 'تقرير ضريبة القيمة المضافة')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-vat-hero", "title": "تقرير ضريبة القيمة المضافة", "description": "ضريبة المخرجات (على المبيعات) وضريبة المدخلات (على المشتريات) وصافي الضريبة المستحقة، محسوبة مباشرة من القيود المحاسبية المرحّلة على حسابي الضريبة."},
    {"id": "report-vat-filters", "title": "الفلاتر", "description": "فلترة حسب فترة تاريخية محددة."},
    {"id": "report-vat-tabs", "title": "أقسام التقرير", "description": "نظرة عامة على الإجماليات، تفاصيل قيود ضريبة المبيعات، وتفاصيل قيود ضريبة المشتريات."},
    {"id": "report-vat-export", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '';
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-vat-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="percent" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير ضريبة القيمة المضافة</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">ضريبة المخرجات (المبيعات) وضريبة المدخلات (المشتريات) وصافي الضريبة المستحقة، مبنية مباشرة من القيود المرحّلة على حسابي الضريبة.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden" data-onboarding-id="report-vat-export">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('reports.vat.print', request()->query()) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة
                    </a>
                    <a href="{{ route('reports.vat.export', request()->query()) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        تصدير Excel
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-vat-filters">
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
                    <a href="{{ route('reports.vat') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-vat-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="sales" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="receipt" class="h-4 w-4"></i> ضريبة المبيعات
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $summary['sales_entries_count'] }}</span>
                </button>
                <button type="button" data-report-tab="purchases" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="shopping-cart" class="h-4 w-4"></i> ضريبة المشتريات
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $summary['purchase_entries_count'] }}</span>
                </button>
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="print:block">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 print:grid-cols-3 print:gap-2">
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">ضريبة المبيعات (مخرجات)</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['output_vat'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">ضريبة المشتريات (مدخلات)</p>
                            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['input_vat'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B] print:hidden"><i data-lucide="arrow-down-left" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-[#A8B0BB]/40 bg-[#7F1D2D]/[0.04] p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-[#7F1D2D]">صافي الضريبة المستحقة</p>
                            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['net_vat'], 2) }} <small class="text-[11px] font-semibold text-[#7F1D2D]/50">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/10 text-[#7F1D2D] print:hidden"><i data-lucide="percent" class="h-4 w-4"></i></span>
                    </div>
                </div>
                <p class="mt-3 text-xs leading-6 text-slate-400">صافي موجب = ضريبة مستحقة الدفع لمصلحة الزكاة والضريبة. صافي سالب = ضريبة قابلة للاسترداد.</p>
            </section>

            @foreach ([['key' => 'sales', 'title' => 'ضريبة المبيعات (مخرجات)', 'rows' => $data['sales_rows'], 'icon' => 'receipt'], ['key' => 'purchases', 'title' => 'ضريبة المشتريات (مدخلات)', 'rows' => $data['purchase_rows'], 'icon' => 'shopping-cart']] as $panel)
                <section data-report-panel="{{ $panel['key'] }}" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                            <i data-lucide="{{ $panel['icon'] }}" class="h-4 w-4"></i>
                        </span>
                        <h2 class="font-bold text-slate-800">{{ $panel['title'] }} ({{ $panel['rows']->count() }})</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[800px] text-sm">
                            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="px-5 py-3.5">التاريخ</th>
                                    <th class="px-5 py-3.5">رقم القيد</th>
                                    <th class="px-5 py-3.5">المستند</th>
                                    <th class="px-5 py-3.5">مدين</th>
                                    <th class="px-5 py-3.5">دائن</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($panel['rows'] as $row)
                                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                        <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['date'] }}</td>
                                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $row['entry_no'] }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">{{ $row['description'] }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">{{ $row['debit'] ? number_format($row['debit'], 2) : '—' }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">{{ $row['credit'] ? number_format($row['credit'], 2) : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">لا توجد قيود بهذه الفترة</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
