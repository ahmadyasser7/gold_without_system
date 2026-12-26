@extends('layouts.app')

@section('title', 'تقرير سندات الأمانة')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-consignment-hero", "title": "تقرير سندات الأمانة", "description": "دورة حياة القطع المُخرجة كسندات أمانة: قيمة الصادر، المُرجع، المُحوّل لبيع فعلي، والمحجوز حاليًا لدى العملاء."},
    {"id": "report-consignment-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة، عميل محدد، أو البحث برقم السند."},
    {"id": "report-consignment-tabs", "title": "أقسام التقرير", "description": "نظرة عامة (توزيع القطع المحجوزة حسب مدة الحجز)، القطع المحجوزة التفصيلية، سندات الأمانة، وأرصدة العملاء المفتوحة."},
    {"id": "report-consignment-print", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel باختيار الأقسام المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['customer_id'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $quotationStatusLabels = \App\Services\ConsignmentReportService::QUOTATION_STATUS_LABELS;
    $selectedCustomerName = $filters['customer_id'] ? optional($customers->firstWhere('id', (int) $filters['customer_id']))->name : null;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-consignment-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير سندات الأمانة</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">دورة حياة القطع المُخرجة كسندات أمانة: الصادر، المُرجع، المُباع، والمحجوز حاليًا لدى العملاء.</p>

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
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="clipboard-list" class="h-3 w-3"></i>
                        {{ $summary['issued_count'] }} سند
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <button type="button" data-open-consignmentPrintModal data-onboarding-id="report-consignment-print"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة أو تصدير
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-consignment-filters">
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
                <x-search-select name="customer_id" label="العميل"
                    :selected="$filters['customer_id']"
                    :options="$customers->map(fn ($customer) => ['id' => $customer->id, 'label' => $customer->name])"
                    placeholder="كل العملاء" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم السند أو اسم العميل..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.consignment') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @php
        $agingTotal = max(1, array_sum($data['aging_buckets']));
        $agingColors = ['≤7 أيام' => 'bg-emerald-400', '8-30 يوم' => 'bg-sky-400', '31-60 يوم' => 'bg-amber-400', 'أكثر من 60 يوم' => 'bg-red-500'];
    @endphp

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-consignment-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="open-items" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="clock" class="h-4 w-4"></i> القطع المحجوزة
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['open_items']->count() }}</span>
                </button>
                <button type="button" data-report-tab="quotations" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-4 w-4"></i> سندات الأمانة
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['quotations']->count() }}</span>
                </button>
                <button type="button" data-report-tab="customers" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="users-round" class="h-4 w-4"></i> أرصدة العملاء
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['customers_open']->count() }}</span>
                </button>
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="space-y-5 print:block print:space-y-3">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 print:grid-cols-5 print:gap-2">
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">عدد السندات</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['issued_count']) }}</p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="file-text" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة القطع الصادرة</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['items_issued_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 print:hidden"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة القطع المُرجعة</p>
                            <p class="mt-1 text-lg font-extrabold text-red-600">{{ number_format($summary['items_returned_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 print:hidden"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة المُحوّل لبيع</p>
                            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['items_sold_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B] print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">محجوز حاليًا ({{ $summary['customers_with_open'] }} عميل)</p>
                            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['open_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 print:hidden"><i data-lucide="clock" class="h-4 w-4"></i></span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:border">
                    <h2 class="mb-3 text-sm font-bold text-slate-800">القطع المحجوزة حسب مدة الحجز</h2>

                    <div class="mb-4 flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        @foreach ($data['aging_buckets'] as $bucket => $count)
                            @if ($count > 0)
                                <span class="{{ $agingColors[$bucket] }}" style="width: {{ $count / $agingTotal * 100 }}%" title="{{ $bucket }}: {{ $count }}"></span>
                            @endif
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($data['aging_buckets'] as $bucket => $count)
                            <div class="rounded-xl bg-slate-50/70 p-3 text-center">
                                <p class="flex items-center justify-center gap-1.5 text-xs text-slate-500"><span class="h-2 w-2 rounded-full {{ $agingColors[$bucket] }}"></span> {{ $bucket }}</p>
                                <p class="mt-1 text-lg font-extrabold {{ $bucket === 'أكثر من 60 يوم' && $count > 0 ? 'text-red-600' : 'text-slate-700' }}">{{ $count }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section data-report-panel="open-items" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="clock" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="font-bold text-slate-800">القطع المحجوزة حاليًا</h2>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $data['open_items']->count() }} قطعة لم تُرجع أو تُباع بعد</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[880px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">رقم السند</th>
                                <th class="px-5 py-3.5">العميل</th>
                                <th class="px-5 py-3.5">القطعة</th>
                                <th class="px-5 py-3.5">القيمة</th>
                                <th class="px-5 py-3.5">تاريخ الإصدار</th>
                                <th class="px-5 py-3.5">أيام الحجز</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['open_items'] as $item)
                                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $item['quotation_no'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $item['customer'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $item['item_code'] }} — {{ $item['item_name'] }}</td>
                                    <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($item['unit_price'], 2) }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $item['issued_at'] }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-xs font-bold {{ $item['aging_bucket'] === 'أكثر من 60 يوم' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600' }}">{{ $item['days_open'] }} يوم</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">لا توجد قطع محجوزة حاليًا.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="quotations" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="file-text" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">سندات الأمانة ({{ $data['quotations']->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الرقم</th>
                                <th class="px-5 py-3">العميل</th>
                                <th class="px-5 py-3">الإجمالي</th>
                                <th class="px-5 py-3">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['quotations'] as $q)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">
                                        <a href="{{ route('quotations.show', $q) }}" class="hover:underline">{{ $q->quotation_no }}</a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $q->customer->name }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($q->total, 2) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $quotationStatusLabels[$q->status] ?? $q->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-10 text-center text-slate-400">لا توجد سندات ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="customers" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="users-round" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">أرصدة العملاء المفتوحة</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[500px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">العميل</th>
                                <th class="px-5 py-3">القطع</th>
                                <th class="px-5 py-3">القيمة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['customers_open'] as $c)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $c['customer'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $c['count'] }}</td>
                                    <td class="px-5 py-3 font-bold text-amber-700">{{ number_format($c['value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">لا يوجد أرصدة مفتوحة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

@include('partials._consignment-print-modal', [
    'filters' => $filters,
    'customers' => $customers,
])
@endsection
