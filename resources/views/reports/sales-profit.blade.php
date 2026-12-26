@extends('layouts.app')

@section('title', 'تقرير المبيعات والأرباح')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-sales-profit-hero", "title": "تقرير المبيعات والأرباح", "description": "أداء فواتير البيع المُرحّلة: المجموع الفرعي، التكلفة، الضريبة (العادية وضريبة الهامش للقطع المستعملة)، مجمل الربح، وصافي الربح بعد خصم قيمة المرتجعات."},
    {"id": "report-sales-profit-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة، العميل، المستودع، مصدر الفاتورة (مباشر أو من سند أمانة)، أو البحث برقم الفاتورة."},
    {"id": "report-sales-profit-tabs", "title": "أقسام التقرير", "description": "نظرة عامة على الإجماليات، تفاصيل ربح كل فاتورة على حدة، والحركة اليومية المجمّعة."},
    {"id": "report-sales-profit-print", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel بعد اختيار الفلاتر المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['customer_id'] ?? '') !== '' || ($filters['warehouse_id'] ?? '') !== '' || ($filters['source_type'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $selectedCustomerName = $filters['customer_id'] ? optional($customers->firstWhere('id', (int) $filters['customer_id']))->name : null;
    $selectedWarehouseName = $filters['warehouse_id'] ? optional($warehouses->firstWhere('id', (int) $filters['warehouse_id']))->name : null;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-sales-profit-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="trending-up" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير المبيعات والأرباح</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">أداء فواتير البيع المُرحّلة: التكلفة، مجمل الربح، أثر المرتجعات، وصافي الربح.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                    @if ($selectedCustomerName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="user" class="h-3 w-3"></i>
                            {{ $selectedCustomerName }}
                        </span>
                    @endif
                    @if ($selectedWarehouseName)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                            <i data-lucide="warehouse" class="h-3 w-3"></i>
                            {{ $selectedWarehouseName }}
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
                    <button type="button" data-open-salesProfitPrintModal data-onboarding-id="report-sales-profit-print"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة أو تصدير
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-sales-profit-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="min-w-[180px]">
                <x-search-select name="customer_id" label="العميل"
                    :selected="$filters['customer_id']"
                    :options="$customers->map(fn ($customer) => ['id' => $customer->id, 'label' => $customer->name])"
                    placeholder="كل العملاء" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[180px]">
                <x-search-select name="warehouse_id" label="المبيعات حسب المستودع"
                    :selected="$filters['warehouse_id']"
                    :options="$warehouses->map(fn ($warehouse) => ['id' => $warehouse->id, 'label' => $warehouse->name.' ('.$warehouse->code.')'])"
                    placeholder="كل المستودعات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[160px]">
                <x-search-select name="source_type" label="المصدر"
                    :selected="$filters['source_type']"
                    :options="[
                        ['id' => 'direct', 'label' => 'مباشر'],
                        ['id' => 'quotation', 'label' => 'من سند أمانة'],
                    ]"
                    placeholder="كل المصادر" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم الفاتورة أو اسم العميل..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.sales-profit') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-sales-profit-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="invoices" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="receipt" class="h-4 w-4"></i> الفواتير
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['rows']->count() }}</span>
                </button>
                <button type="button" data-report-tab="daily" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="calendar-days" class="h-4 w-4"></i> الحركة اليومية
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['daily_movement']->count() }}</span>
                </button>
                <button type="button" data-report-tab="returns" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i> مرتجع المبيعات
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['returns']->count() }}</span>
                </button>
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="print:block">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 print:grid-cols-4 print:gap-2">
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">عدد الفواتير</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['invoices_count']) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="receipt" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">المجموع الفرعي</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['subtotal'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">التكلفة</p>
                            <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($summary['cost'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 print:hidden"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">الضريبة</p>
                            <p class="mt-1 text-lg font-extrabold text-purple-700">{{ number_format($summary['tax'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                            <p class="mt-0.5 text-[11px] text-slate-400">عادية {{ number_format($summary['standard_tax'], 2) }} + هامش {{ number_format($summary['margin_tax'], 2) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700 print:hidden"><i data-lucide="landmark" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">مجمل الربح ({{ $summary['margin_percent'] }}%)</p>
                            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['gross_profit'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B] print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة المرتجعات</p>
                            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['returned_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 print:hidden"><i data-lucide="rotate-ccw" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-[#A8B0BB]/40 bg-[#7F1D2D]/[0.04] p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-[#7F1D2D]">صافي الربح</p>
                            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['net_profit'], 2) }} <small class="text-[11px] font-semibold text-[#7F1D2D]/50">ر.س</small></p>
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
                                <th class="px-5 py-3.5">العميل</th>
                                <th class="px-5 py-3.5">المصدر</th>
                                <th class="px-5 py-3.5">المستودع</th>
                                <th class="px-5 py-3.5">التكلفة</th>
                                <th class="px-5 py-3.5">الضريبة</th>
                                <th class="px-5 py-3.5">الإجمالي</th>
                                <th class="px-5 py-3.5">مجمل الربح</th>
                                <th class="px-5 py-3.5">صافي الربح</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['rows'] as $row)
                                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $row['invoice_no'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['date'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $row['party'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['source_type'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $row['warehouse'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['cost'], 2) }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">
                                        {{ number_format($row['tax'], 2) }}
                                        @if ($row['margin_tax'] > 0)
                                            <span class="mr-1 inline-flex rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700" title="ضريبة هامش قطع مستعملة">هامش {{ number_format($row['margin_tax'], 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($row['total'], 2) }}</td>
                                    <td class="px-5 py-3.5 font-bold text-[#16856B]">{{ number_format($row['gross_profit'], 2) }} <span class="text-[11px] font-normal text-slate-400">({{ $row['margin_percent'] }}%)</span></td>
                                    <td class="px-5 py-3.5 font-bold {{ $row['net_profit'] >= 0 ? 'text-[#7F1D2D]' : 'text-red-600' }}">{{ number_format($row['net_profit'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">لا توجد فواتير ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="daily" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="calendar-days" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">الحركة اليومية</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">التاريخ</th>
                                <th class="px-5 py-3">عدد الفواتير</th>
                                <th class="px-5 py-3">المجموع الفرعي</th>
                                <th class="px-5 py-3">مجمل الربح</th>
                                <th class="px-5 py-3">صافي الربح</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['daily_movement'] as $d)
                                <tr>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $d['date'] }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $d['invoices_count'] }}</td>
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ number_format($d['subtotal'], 2) }}</td>
                                    <td class="px-5 py-3 font-semibold text-[#16856B]">{{ number_format($d['gross_profit'], 2) }}</td>
                                    <td class="px-5 py-3 font-semibold text-[#7F1D2D]">{{ number_format($d['net_profit'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400">لا توجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @php $rs = $data['returns_summary']; @endphp
            <section data-report-panel="returns" class="hidden space-y-4 print:mt-3 print:block">
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 print:grid-cols-4 print:gap-2">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <p class="text-xs font-medium text-slate-500">عدد المرتجعات</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($rs['returns_count']) }} <small class="text-[11px] font-semibold text-slate-400">({{ number_format($rs['items_count']) }} قطعة)</small></p>
                    </div>
                    <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-4 shadow-sm print:border print:shadow-none">
                        <p class="text-xs font-medium text-slate-500">قيمة المرتجعات</p>
                        <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($rs['value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <p class="text-xs font-medium text-slate-500">ضريبة المرتجعات</p>
                        <p class="mt-1 text-lg font-extrabold text-purple-700">{{ number_format($rs['tax'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                    </div>
                    <div class="rounded-2xl border border-red-100 bg-red-50/60 p-4 shadow-sm print:border print:shadow-none">
                        <p class="text-xs font-medium text-slate-500">الربح المعكوس (القيمة − التكلفة)</p>
                        <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($rs['profit_reversed'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="rotate-ccw" class="h-4 w-4"></i></span>
                        <h2 class="font-bold text-slate-800">مرتجع المبيعات ({{ $data['returns']->count() }})</h2>
                        <span class="text-xs text-slate-400">حسب تاريخ المرتجع</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1000px] text-sm">
                            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="px-5 py-3.5">رقم المرتجع</th>
                                    <th class="px-5 py-3.5">التاريخ</th>
                                    <th class="px-5 py-3.5">الفاتورة</th>
                                    <th class="px-5 py-3.5">العميل</th>
                                    <th class="px-5 py-3.5">المستودع</th>
                                    <th class="px-5 py-3.5">القطع</th>
                                    <th class="px-5 py-3.5">طريقة التسوية</th>
                                    <th class="px-5 py-3.5">القيمة</th>
                                    <th class="px-5 py-3.5">التكلفة</th>
                                    <th class="px-5 py-3.5">الربح المعكوس</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data['returns'] as $r)
                                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $r['return_no'] }}</td>
                                        <td class="px-5 py-3.5 text-xs text-slate-500">{{ $r['date'] }}</td>
                                        <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $r['invoice_no'] }}</td>
                                        <td class="px-5 py-3.5 text-slate-700">{{ $r['party'] }}</td>
                                        <td class="px-5 py-3.5 text-xs text-slate-500">{{ $r['warehouse'] }}</td>
                                        <td class="px-5 py-3.5 text-slate-600">{{ $r['items_count'] }}</td>
                                        <td class="px-5 py-3.5 text-xs text-slate-500">{{ $r['settlement'] }}@if ($r['reason'] !== '—')<span class="block text-[11px] text-slate-400">{{ $r['reason'] }}</span>@endif</td>
                                        <td class="px-5 py-3.5 font-bold text-amber-700">{{ number_format($r['value'], 2) }}</td>
                                        <td class="px-5 py-3.5 text-slate-600">{{ number_format($r['cost'], 2) }}</td>
                                        <td class="px-5 py-3.5 font-bold text-red-600">{{ number_format($r['profit_reversed'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">لا توجد مرتجعات ضمن الفلترة الحالية.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

@include('partials._sales-profit-print-modal', [
    'filters' => $filters,
    'customers' => $customers,
    'warehouses' => $warehouses,
])
@endsection
