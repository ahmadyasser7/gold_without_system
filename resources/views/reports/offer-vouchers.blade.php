@extends('layouts.app')

@section('title', 'تقرير سندات العرض')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-offer-vouchers-hero", "title": "تقرير سندات العرض", "description": "قطع سندات العرض المستلمة من الموردين أو العملاء على سبيل الأمانة للبيع، حالة بيع كل قطعة، وحالة سداد قيمتها لصاحبها."},
    {"id": "report-offer-vouchers-filters", "title": "الفلاتر", "description": "فلترة حسب الفترة، نوع الطرف (عميل/مورد)، حالة السداد، أو البحث برقم السند."},
    {"id": "report-offer-vouchers-tabs", "title": "أقسام التقرير", "description": "نظرة عامة (القطع المستحقة حسب مدة الاستحقاق منذ تاريخ البيع)، القطع المستحقة السداد حاليًا، كل القطع، سندات العرض، وأرصدة الأطراف المفتوحة."},
    {"id": "report-offer-vouchers-print", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel باختيار الأقسام المطلوبة."}
]
</script>
@endpush
@php
    $summary = $data['summary'];
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '' || ($filters['party_type'] ?? '') !== '' || ($filters['payout_status'] ?? '') !== '' || ($filters['search'] ?? '') !== '';
    $voucherStatusLabels = \App\Services\OfferVoucherReportService::VOUCHER_STATUS_LABELS;
    $paymentTimingLabels = \App\Services\OfferVoucherReportService::VOUCHER_PAYMENT_TIMING_LABELS;
    $periodLabel = ($filters['date_from'] ?: $filters['date_to'])
        ? ($filters['date_from'] ?: '…') . ' → ' . ($filters['date_to'] ?: '…')
        : 'كل الفترات';
    $agingTotal = max(1, array_sum($data['aging_buckets']));
    $agingColors = ['≤7 أيام' => 'bg-emerald-400', '8-30 يوم' => 'bg-sky-400', '31-60 يوم' => 'bg-amber-400', 'أكثر من 60 يوم' => 'bg-red-500', 'غير معروف' => 'bg-slate-300'];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none" data-onboarding-id="report-offer-vouchers-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="gift" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير سندات العرض</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">قطع سندات العرض المستلمة من الموردين/العملاء، حالة بيعها، وحالة سداد قيمتها لأصحابها.</p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 print:mt-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="calendar-days" class="h-3 w-3"></i>
                        {{ $periodLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15 print:bg-slate-100 print:text-slate-600 print:ring-slate-200">
                        <i data-lucide="gift" class="h-3 w-3"></i>
                        {{ $summary['issued_count'] }} سند
                    </span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-2 print:hidden">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    <button type="button" data-open-offerVouchersPrintModal data-onboarding-id="report-offer-vouchers-print"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        طباعة أو تصدير
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden" data-onboarding-id="report-offer-vouchers-filters">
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
                <x-search-select name="party_type" label="نوع الطرف"
                    :selected="$filters['party_type']"
                    :options="[
                        ['id' => 'customer', 'label' => 'عملاء'],
                        ['id' => 'supplier', 'label' => 'موردون'],
                    ]"
                    placeholder="كل الأطراف" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[160px]">
                <x-search-select name="payout_status" label="حالة السداد"
                    :selected="$filters['payout_status']"
                    :options="[
                        ['id' => 'paid', 'label' => 'مسدد'],
                        ['id' => 'partial', 'label' => 'مسدد جزئيًا'],
                        ['id' => 'unpaid', 'label' => 'غير مسدد'],
                    ]"
                    placeholder="كل الحالات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم السند أو اسم الطرف أو هاتفه..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.offer-vouchers') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] print:block" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm" data-onboarding-id="report-offer-vouchers-tabs">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="unpaid-items" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="clock" class="h-4 w-4"></i> القطع المستحقة
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['unpaid_items']->count() }}</span>
                </button>
                <button type="button" data-report-tab="items" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="gem" class="h-4 w-4"></i> كل القطع
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['items']->count() }}</span>
                </button>
                <button type="button" data-report-tab="vouchers" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-4 w-4"></i> سندات العرض
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['vouchers']->count() }}</span>
                </button>
                <button type="button" data-report-tab="parties" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="users-round" class="h-4 w-4"></i> أرصدة الأطراف
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $data['parties_open']->count() }}</span>
                </button>
            </nav>
        </aside>

        <div class="space-y-5 print:space-y-3">
            <section data-report-panel="overview" class="space-y-5 print:block print:space-y-3">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 print:grid-cols-6 print:gap-2">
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
                            <p class="text-xs font-medium text-slate-500">قيمة القطع المباعة</p>
                            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['items_sold_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B] print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">قيمة المسدّد</p>
                            <p class="mt-1 text-lg font-extrabold text-sky-700">{{ number_format($summary['items_paid_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700 print:hidden"><i data-lucide="check-circle" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">مسدد جزئيًا</p>
                            <p class="mt-1 text-lg font-extrabold text-violet-700">{{ number_format($summary['items_partial_count']) }} <small class="text-[11px] font-semibold text-slate-400">قطعة</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-700 print:hidden"><i data-lucide="circle-dot-dashed" class="h-4 w-4"></i></span>
                    </div>
                    <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
                        <div>
                            <p class="text-xs font-medium text-slate-500">مستحق حاليًا ({{ $summary['parties_with_open'] }} طرف)</p>
                            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['payable_value'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                        </div>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 print:hidden"><i data-lucide="clock" class="h-4 w-4"></i></span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:border">
                    <h2 class="mb-1 text-sm font-bold text-slate-800">القطع المستحقة حسب مدة الاستحقاق</h2>
                    <p class="mb-3 text-xs text-slate-400">تحتسب من تاريخ ترحيل فاتورة البيع، لا من تاريخ السند — القطعة تستحق سدادها فقط بعد بيعها.</p>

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

            <section data-report-panel="unpaid-items" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="clock" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="font-bold text-slate-800">القطع المستحقة حاليًا</h2>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $data['unpaid_items']->count() }} قطعة مباعة عليها رصيد متبقٍ، وتشمل المسدد جزئيًا</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1160px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">رقم السند</th>
                                <th class="px-5 py-3.5">الطرف</th>
                                <th class="px-5 py-3.5">القطعة</th>
                                <th class="px-5 py-3.5">إجمالي الاستحقاق</th>
                                <th class="px-5 py-3.5">المدفوع</th>
                                <th class="px-5 py-3.5">المتبقي</th>
                                <th class="px-5 py-3.5">الحالة</th>
                                <th class="px-5 py-3.5">فاتورة البيع</th>
                                <th class="px-5 py-3.5">تاريخ البيع</th>
                                <th class="px-5 py-3.5">أيام الاستحقاق</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['unpaid_items'] as $item)
                                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $item['voucher_no'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $item['party'] }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $item['item_code'] }} — {{ $item['item_name'] }}</td>
                                    <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($item['cost'], 2) }}</td>
                                    <td class="px-5 py-3.5 font-bold text-sky-700">{{ number_format($item['paid_amount'], 2) }}</td>
                                    <td class="px-5 py-3.5 font-bold text-amber-700">{{ number_format($item['remaining_amount'], 2) }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-lg px-2 py-1 text-xs font-bold {{ $item['payout_status_label'] === 'مسدد جزئيًا' ? 'bg-violet-50 text-violet-700' : 'bg-amber-50 text-amber-700' }}">{{ $item['payout_status_label'] }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $item['sale_invoice_no'] ?? '—' }}</td>
                                    <td class="px-5 py-3.5 text-xs text-slate-500">{{ $item['sold_at'] ?? '—' }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-xs font-bold {{ $item['aging_bucket'] === 'أكثر من 60 يوم' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600' }}">{{ $item['days_open'] !== null ? $item['days_open'].' يوم' : '—' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="px-6 py-12 text-center text-slate-400">لا توجد قطع مستحقة حاليًا.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="items" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">كل القطع ({{ $data['items']->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1200px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">كود القطعة</th>
                                <th class="px-5 py-3">الاسم</th>
                                <th class="px-5 py-3">الطرف</th>
                                <th class="px-5 py-3">رقم السند</th>
                                <th class="px-5 py-3">التكلفة</th>
                                <th class="px-5 py-3">الاستحقاق</th>
                                <th class="px-5 py-3">المدفوع</th>
                                <th class="px-5 py-3">المتبقي</th>
                                <th class="px-5 py-3">حالة القطعة</th>
                                <th class="px-5 py-3">حالة السداد</th>
                                <th class="px-5 py-3">فاتورة البيع</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['items'] as $item)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">{{ $item['item_code'] }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item['item_name'] }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item['party'] }}</td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $item['voucher_no'] }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($item['cost'], 2) }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($item['total_due'], 2) }}</td>
                                    <td class="px-5 py-3 font-bold text-sky-700">{{ number_format($item['paid_amount'], 2) }}</td>
                                    <td class="px-5 py-3 font-bold text-amber-700">{{ number_format($item['remaining_amount'], 2) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $item['item_status'] }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-xs font-bold {{ $item['payout_status_label'] === 'مسدد' ? 'bg-emerald-50 text-[#16856B]' : ($item['payout_status_label'] === 'مسدد جزئيًا' ? 'bg-violet-50 text-violet-700' : ($item['payout_status_label'] === 'غير مسدد' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500')) }}">{{ $item['payout_status_label'] }}</span>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $item['sale_invoice_no'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="px-6 py-10 text-center text-slate-400">لا توجد قطع ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="vouchers" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="file-text" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">سندات العرض ({{ $data['vouchers']->count() }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الرقم</th>
                                <th class="px-5 py-3">الطرف</th>
                                <th class="px-5 py-3">التاريخ</th>
                                <th class="px-5 py-3">التوقيت</th>
                                <th class="px-5 py-3">عدد القطع</th>
                                <th class="px-5 py-3">الإجمالي</th>
                                <th class="px-5 py-3">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['vouchers'] as $v)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">
                                        <a href="{{ route('offer-vouchers.show', $v) }}" class="hover:underline">{{ $v->voucher_no }}</a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $v->partyName() }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $v->voucher_date->format('Y-m-d') }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $paymentTimingLabels[$v->payment_timing] ?? $v->payment_timing }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $v->lines_count }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($v->subtotal, 2) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $voucherStatusLabels[$v->status] ?? $v->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">لا توجد سندات ضمن الفلترة الحالية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section data-report-panel="parties" class="hidden overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mt-3 print:block">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="users-round" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">أرصدة الأطراف المفتوحة</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[500px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الطرف</th>
                                <th class="px-5 py-3">النوع</th>
                                <th class="px-5 py-3">القطع</th>
                                <th class="px-5 py-3">المدفوع</th>
                                <th class="px-5 py-3">المتبقي</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($data['parties_open'] as $p)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $p['party'] }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $p['party_type'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $p['count'] }}</td>
                                    <td class="px-5 py-3 font-bold text-sky-700">{{ number_format($p['paid'], 2) }}</td>
                                    <td class="px-5 py-3 font-bold text-amber-700">{{ number_format($p['value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400">لا يوجد أرصدة مفتوحة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

@include('partials._offer-vouchers-print-modal', [
    'filters' => $filters,
    'customers' => $customers,
    'suppliers' => $suppliers,
])
@endsection
