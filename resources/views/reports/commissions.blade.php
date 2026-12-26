@extends('layouts.app')

@section('title', 'تقرير عمولات المبيعات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-commissions-hero", "title": "تقرير عمولات المبيعات", "description": "عمولة كل موظف بيع، تُحتسب تلقائيًا عند ترحيل فاتورته حسب طريقة الاحتساب المفعّلة له."},
    {"id": "report-commissions-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة أو موظف محدد."},
    {"id": "report-commissions-breakdown", "title": "التفصيل", "description": "إجمالي العمولة لكل موظف على اليسار، وتفصيل كل فاتورة ساهمت بالعمولة مع طريقة احتسابها على اليمين."},
    {"id": "report-commissions-export", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel باختيار الأعمدة والأقسام المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['employee_id'] ?? '') !== '';
    $selectedEmployeeName = $filters['employee_id'] ? optional($employees->firstWhere('id', (int) $filters['employee_id']))->name : null;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1300px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-commissions-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="badge-percent" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير عمولات المبيعات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">عمولة كل موظف بيع محتسبة تلقائيًا عند ترحيل فاتورته، حسب طريقة احتساب العمولة المفعّلة له.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                    @if ($selectedEmployeeName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="user" class="h-3 w-3"></i>
                            {{ $selectedEmployeeName }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="receipt" class="h-3 w-3"></i>
                        {{ $summary['entries_count'] }} فاتورة
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden" data-onboarding-id="report-commissions-export">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('reports.commissions.print', request()->query()) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة
                    </a>
                    <button type="button" data-open-commissionsExportModal
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        تصدير Excel
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-commissions-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="min-w-[200px]">
                <x-search-select name="employee_id" label="الموظف"
                    :selected="$filters['employee_id']"
                    :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])"
                    placeholder="كل الموظفين" searchPlaceholder="ابحث..." />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.commissions') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الفواتير</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['entries_count']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="receipt" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الموظفين</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['employees_count']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="users-round" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-[#A8B0BB]/40 bg-[#7F1D2D]/[0.04] p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-[#7F1D2D]">إجمالي العمولات</p>
                <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['total_commission'], 2) }} <small class="text-[11px] font-semibold text-[#7F1D2D]/50">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/10 text-[#7F1D2D] print:hidden"><i data-lucide="badge-percent" class="h-4 w-4"></i></span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[280px_minmax(0,1fr)]" data-onboarding-id="report-commissions-breakdown">
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="users-round" class="h-4 w-4"></i>
                </span>
                <h2 class="font-bold text-slate-800">حسب الموظف</h2>
            </div>
            <div class="max-h-[420px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-slate-50/95 text-right text-xs font-bold text-slate-500">
                        <tr><th class="px-5 py-3">الموظف</th><th class="px-5 py-3">العمولة</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data['employee_breakdown'] as $e)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-700">{{ $e['employee'] }}<span class="mr-1 text-xs text-slate-400">({{ $e['invoices_count'] }})</span></td>
                                <td class="px-5 py-3 font-bold text-[#7F1D2D]">{{ number_format($e['total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-6 py-10 text-center text-slate-400">لا توجد عمولات.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="receipt" class="h-4 w-4"></i>
                </span>
                <h2 class="font-bold text-slate-800">تفاصيل العمولات ({{ $data['rows']->count() }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">الموظف</th>
                            <th class="px-5 py-3.5">رقم الفاتورة</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">طريقة الاحتساب</th>
                            <th class="px-5 py-3.5">إجمالي الفاتورة</th>
                            <th class="px-5 py-3.5">العمولة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data['rows'] as $row)
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5 text-slate-700">{{ $row['employee'] }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $row['invoice_no'] }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['date'] }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['method'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['invoice_total'], 2) }}</td>
                                <td class="px-5 py-3.5 font-bold text-[#7F1D2D]">{{ number_format($row['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">لا توجد عمولات ضمن الفلترة الحالية.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

@include('partials._excel-export-modal', [
    'modalId' => 'commissionsExportModal',
    'exportAction' => route('reports.commissions.export'),
    'currentFilters' => $filters,
    'sections' => [
        ['key' => 'entries', 'label' => 'العمولات', 'icon' => 'receipt'],
        ['key' => 'employees', 'label' => 'حسب الموظف', 'icon' => 'users-round'],
    ],
    'columnsTitle' => 'العمولات',
    'columns' => [
        ['key' => 'employee', 'label' => 'الموظف', 'required' => true],
        ['key' => 'invoice_no', 'label' => 'رقم الفاتورة', 'required' => true],
        ['key' => 'date', 'label' => 'التاريخ'],
        ['key' => 'method', 'label' => 'طريقة الاحتساب'],
        ['key' => 'invoice_total', 'label' => 'إجمالي الفاتورة'],
        ['key' => 'amount', 'label' => 'العمولة', 'required' => true],
    ],
])
@endsection
