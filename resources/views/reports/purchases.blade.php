@extends('layouts.app')

@section('title', 'تقرير المشتريات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-purchases-hero", "title": "تقرير المشتريات", "description": "فواتير الشراء المُرحّلة: القيمة الإجمالية، الوزن المُشترى، أثر المرتجعات، والصافي بعد خصمها."},
    {"id": "report-purchases-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة، مورد محدد، أو البحث برقم الفاتورة."},
    {"id": "report-purchases-tabs", "title": "أقسام التقرير", "description": "نظرة عامة على الإجماليات، تفاصيل كل فاتورة شراء، والتوزيع حسب كل مورد."},
    {"id": "report-purchases-export", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel باختيار الأعمدة والأقسام المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['supplier_id'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $selectedSupplierName = $filters['supplier_id'] ? optional($suppliers->firstWhere('id', (int) $filters['supplier_id']))->name : null;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-purchases-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير المشتريات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">فواتير الشراء المُرحّلة: القيمة، الوزن المُشترى، أثر المرتجعات، وأكبر الموردين.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                    @if ($selectedSupplierName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="truck" class="h-3 w-3"></i>
                            {{ $selectedSupplierName }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="receipt" class="h-3 w-3"></i>
                        {{ $summary['invoices_count'] }} فاتورة
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('reports.purchases.print', request()->query()) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة
                    </a>
                    <button type="button" data-open-purchasesExportModal data-onboarding-id="report-purchases-export"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        تصدير Excel
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-purchases-filters">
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
                <x-search-select name="supplier_id" label="المورد"
                    :selected="$filters['supplier_id']"
                    :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name])"
                    placeholder="كل الموردين" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم الفاتورة أو اسم المورد أو هاتفه..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.purchases') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-purchases-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="invoices" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="receipt" class="h-4 w-4"></i> الفواتير
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['rows']->count() }}</span>
                </button>
                <button type="button" data-report-tab="suppliers" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="truck" class="h-4 w-4"></i> حسب المورد
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['supplier_breakdown']->count() }}</span>
                </button>
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="print:block">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 print:grid-cols-6 print:gap-2">
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">عدد الفواتير</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['invoices_count']) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="receipt" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['items_count']) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">الوزن الإجمالي (جم)</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['weight_g'], 2) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="scale" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">الإجمالي</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['total'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة المرتجعات</p>
                            <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($summary['returned_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 print:hidden"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-[#A8B0BB]/40 bg-[#7F1D2D]/[0.04] p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-[#7F1D2D]">الصافي</p>
                            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['net_total'], 2) }} <small class="text-[11px] font-semibold text-[#7F1D2D]/50">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/10 text-[#7F1D2D] print:hidden"><i data-lucide="badge-percent" class="h-4 w-4"></i></span>
                    </div>
                </div>
            </section>

            <section data-report-panel="invoices" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="receipt" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">الفواتير ({{ $data['rows']->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">رقم الفاتورة</th>
                                <th class="px-5 py-3.5">التاريخ</th>
                                <th class="px-5 py-3.5">المورد</th>
                                <th class="px-5 py-3.5">عدد القطع</th>
                                <th class="px-5 py-3.5">الوزن</th>
                                <th class="px-5 py-3.5">الإجمالي</th>
                                <th class="px-5 py-3.5">قيمة المرتجع</th>
                                <th class="px-5 py-3.5">الصافي</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['rows'] as $row)
                                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $row['invoice_no'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['date'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $row['party'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $row['items_count'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['weight_g'], 2) }} جم</td>
                                    <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($row['total'], 2) }}</td>
                                    <td class="px-5 py-3.5 text-red-600">{{ $row['returned_value'] ? number_format($row['returned_value'], 2) : '—' }}</td>
                                    <td class="px-5 py-3.5 font-bold text-[#7F1D2D]">{{ number_format($row['net_total'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-12 text-center text-slate-400">لا توجد فواتير ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="suppliers" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="truck" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">حسب المورد</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">المورد</th>
                                <th class="px-5 py-3">عدد الفواتير</th>
                                <th class="px-5 py-3">القيمة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['supplier_breakdown'] as $s)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $s['name'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $s['invoices_count'] }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($s['value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

@include('partials._excel-export-modal', [
    'modalId' => 'purchasesExportModal',
    'exportAction' => route('reports.purchases.export'),
    'currentFilters' => $filters,
    'sections' => [
        ['key' => 'overview', 'label' => 'نظرة عامة', 'icon' => 'layout-grid'],
        ['key' => 'invoices', 'label' => 'الفواتير', 'icon' => 'receipt'],
        ['key' => 'suppliers', 'label' => 'حسب المورد', 'icon' => 'truck'],
        ['key' => 'daily', 'label' => 'الحركة اليومية', 'icon' => 'calendar-days'],
    ],
    'columnsTitle' => 'الفواتير',
    'columns' => [
        ['key' => 'invoice_no', 'label' => 'رقم الفاتورة', 'required' => true],
        ['key' => 'date', 'label' => 'التاريخ'],
        ['key' => 'party', 'label' => 'المورد', 'required' => true],
        ['key' => 'items_count', 'label' => 'عدد القطع'],
        ['key' => 'weight_g', 'label' => 'الوزن'],
        ['key' => 'subtotal', 'label' => 'المجموع الفرعي'],
        ['key' => 'tax', 'label' => 'الضريبة'],
        ['key' => 'total', 'label' => 'الإجمالي', 'required' => true],
        ['key' => 'returned_value', 'label' => 'قيمة المرتجع'],
        ['key' => 'net_total', 'label' => 'الصافي'],
    ],
])
@endsection
