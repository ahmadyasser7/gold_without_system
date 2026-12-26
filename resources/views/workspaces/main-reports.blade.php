@extends('layouts.app')

@section('title', 'تقارير الفروع')

@section('content')
@php
    $scopeLabel = $selectedBranches->isEmpty()
        ? 'كل الفروع'
        : ($selectedBranches->count() === 1 ? $selectedBranches->first()->name : number_format($selectedBranches->count()).' فروع محددة');
    $reportSubsections = [
        'overview' => [
            '' => 'مقارنة الفروع',
        ],
        'operations' => [
            'sales' => 'المبيعات',
            'returns' => 'مرتجعات البيع',
            'purchases' => 'المشتريات',
            'profit' => 'الأرباح والخسائر',
        ],
        'financial' => [
            'trial_balance' => 'ميزان المراجعة المجمع',
            'balance_sheet' => 'الميزانية العمومية',
            'income_statement' => 'قائمة الدخل',
        ],
        'resources' => [
            'cash' => 'الصناديق',
            'inventory' => 'المخزون',
        ],
    ];
    $activeReportSection = $filters['report_section'] ?? 'overview';
@endphp
<style>
    .main-filter-layout {
        display: grid;
        gap: 1.25rem;
    }

    @media (min-width: 1024px) {
        .main-filter-layout {
            direction: ltr;
            grid-template-columns: minmax(0, 1fr) 340px;
            align-items: start;
        }

        .main-filter-sidebar {
            direction: rtl;
            grid-column: 2;
            position: sticky;
            top: 6rem;
            max-height: calc(100vh - 7.5rem);
            overflow-y: auto;
            scrollbar-gutter: stable;
        }

        .main-filter-content {
            direction: rtl;
            grid-column: 1;
            grid-row: 1;
            min-width: 0;
        }
    }

    .main-print-options-body {
        max-height: calc(100dvh - 7.5rem);
        overflow-y: scroll;
        overscroll-behavior: contain;
        scrollbar-gutter: stable;
    }

    .main-print-options-body::-webkit-scrollbar {
        width: 10px;
    }

    .main-print-options-body::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 999px;
    }

    .main-print-options-body::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border: 2px solid #f1f5f9;
        border-radius: 999px;
    }
</style>
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="git-branch" class="h-4 w-4"></i>
                    الإدارة العامة
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-extrabold text-white/80">قراءة فقط</span>
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقارير الفروع</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">
                    تقارير مجمعة قراءة فقط للمبيعات والمشتريات والصناديق والمخزون حسب الفرع.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-open-main-print-options
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-3 py-2 text-sm font-bold text-white transition hover:bg-white/15">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 shadow-sm">
                        <i data-lucide="printer" class="h-6 w-6"></i>
                    </span>
                    الطباعة
                </button>
                <a href="{{ route('dashboard', $selectedBranchQuery) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                لوحة الإدارة
                </a>
            </div>
        </div>
    </section>

    <div class="main-filter-layout">
    <section class="main-filter-sidebar rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
        <form method="GET" action="{{ route('main.reports.index') }}" class="space-y-4">
            <div class="grid gap-3">
                <div>
                    <label for="mainReportSection" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الرئيسي</label>
                    <select id="mainReportSection" name="report_section" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="overview" @selected($activeReportSection === 'overview')>نظرة عامة</option>
                        <option value="operations" @selected($activeReportSection === 'operations')>التشغيل</option>
                        <option value="financial" @selected($activeReportSection === 'financial')>القوائم المالية</option>
                        <option value="resources" @selected($activeReportSection === 'resources')>الصناديق والمخزون</option>
                    </select>
                </div>
                <div>
                    <label for="mainReportSubsection" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الفرعي</label>
                    <select id="mainReportSubsection" name="report_subsection" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        @foreach (($reportSubsections[$activeReportSection] ?? $reportSubsections['overview']) as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['report_subsection'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="mainReportType" class="mb-1.5 block text-xs font-bold text-slate-500">القسم</label>
                <select id="mainReportType" name="report_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="branch_comparison" @selected(($filters['report_type'] ?? 'branch_comparison') === 'branch_comparison')>مقارنة الفروع</option>
                    <option value="trial_balance" @selected(($filters['report_type'] ?? 'branch_comparison') === 'trial_balance')>ميزان المراجعة المجمع</option>
                    <option value="balance_sheet" @selected(($filters['report_type'] ?? 'branch_comparison') === 'balance_sheet')>الميزانية العمومية</option>
                    <option value="income_statement" @selected(($filters['report_type'] ?? 'branch_comparison') === 'income_statement')>قائمة الدخل</option>
                </select>
            </div>
            <div>
                <p class="mb-1.5 text-xs font-bold text-slate-500">الفروع</p>
                <div class="max-h-36 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2">
                    @foreach ($branches as $branch)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-bold text-slate-700 transition hover:bg-white">
                            <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedBranchIds, true))
                                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                            <span>{{ $branch->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs font-semibold text-slate-400">{{ $scopeLabel }}</p>
            </div>
            <div>
                <label for="mainReportPeriod" class="mb-1.5 block text-xs font-bold text-slate-500">الفترة</label>
                <select id="mainReportPeriod" name="period"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="today" @selected(($filters['period'] ?? 'this_month') === 'today')>اليوم</option>
                    <option value="this_month" @selected(($filters['period'] ?? 'this_month') === 'this_month')>الشهر الحالي</option>
                    <option value="last_month" @selected(($filters['period'] ?? 'this_month') === 'last_month')>الشهر السابق</option>
                    <option value="custom" @selected(($filters['period'] ?? 'this_month') === 'custom')>فترة مخصصة</option>
                </select>
            </div>
            <div>
                <label for="mainReportFrom" class="mb-1.5 block text-xs font-bold text-slate-500">من تاريخ</label>
                <input id="mainReportFrom" type="date" name="date_from" value="{{ $filters['date_from'] }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
            </div>
            <div>
                <label for="mainReportTo" class="mb-1.5 block text-xs font-bold text-slate-500">إلى تاريخ</label>
                <input id="mainReportTo" type="date" name="date_to" value="{{ $filters['date_to'] }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
            </div>
            <div>
                <label for="mainReportActivity" class="mb-1.5 block text-xs font-bold text-slate-500">نوع النشاط</label>
                <select id="mainReportActivity" name="activity"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="all" @selected(($filters['activity'] ?? 'all') === 'all')>كل النشاطات</option>
                    <option value="sales" @selected(($filters['activity'] ?? 'all') === 'sales')>فروع لديها مبيعات</option>
                    <option value="returns" @selected(($filters['activity'] ?? 'all') === 'returns')>فروع لديها مرتجعات</option>
                    <option value="purchases" @selected(($filters['activity'] ?? 'all') === 'purchases')>فروع لديها مشتريات</option>
                    <option value="cash" @selected(($filters['activity'] ?? 'all') === 'cash')>فروع لديها رصيد صناديق</option>
                    <option value="inventory" @selected(($filters['activity'] ?? 'all') === 'inventory')>فروع لديها مخزون</option>
                    <option value="profit" @selected(($filters['activity'] ?? 'all') === 'profit')>فروع لديها ربح أو خسارة</option>
                </select>
            </div>
            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-white">
                <input type="checkbox" name="only_with_activity" value="1" @checked($filters['only_with_activity'] ?? false)
                    class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                <span>إخفاء الفروع بدون حركة</span>
            </label>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="mainReportSortBy" class="mb-1.5 block text-xs font-bold text-slate-500">ترتيب حسب</label>
                    <select id="mainReportSortBy" name="sort_by"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="branch" @selected(($filters['sort_by'] ?? 'branch') === 'branch')>الفرع</option>
                        <option value="sales_total" @selected(($filters['sort_by'] ?? 'branch') === 'sales_total')>إجمالي البيع</option>
                        <option value="returned_value" @selected(($filters['sort_by'] ?? 'branch') === 'returned_value')>المرتجعات</option>
                        <option value="purchases_total" @selected(($filters['sort_by'] ?? 'branch') === 'purchases_total')>المشتريات</option>
                        <option value="cash_balance" @selected(($filters['sort_by'] ?? 'branch') === 'cash_balance')>الصناديق</option>
                        <option value="inventory_cost" @selected(($filters['sort_by'] ?? 'branch') === 'inventory_cost')>المخزون</option>
                        <option value="net_profit" @selected(($filters['sort_by'] ?? 'branch') === 'net_profit')>صافي الربح</option>
                    </select>
                </div>
                <div>
                    <label for="mainReportSortDirection" class="mb-1.5 block text-xs font-bold text-slate-500">الاتجاه</label>
                    <select id="mainReportSortDirection" name="sort_direction"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="asc" @selected(($filters['sort_direction'] ?? 'asc') === 'asc')>تصاعدي</option>
                        <option value="desc" @selected(($filters['sort_direction'] ?? 'asc') === 'desc')>تنازلي</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-[1fr_auto] items-center gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                <a href="{{ route('main.reports.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                </a>
            </div>
        </form>
    </section>

    <div class="main-filter-content min-w-0 space-y-5">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">المبيعات</p>
            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['sales_total'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">مرتجعات البيع</p>
            <p class="mt-1 text-lg font-extrabold text-red-700">{{ number_format($summary['returned_value'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">المشتريات</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['purchases_total'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">رصيد الصناديق</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['cash_balance'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">صافي الربح</p>
            <p class="mt-1 text-lg font-extrabold {{ $summary['net_profit'] < 0 ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ number_format($summary['net_profit'], 2) }}</p>
        </div>
    </div>

    @if (($filters['report_type'] ?? 'branch_comparison') !== 'branch_comparison')
        @php
            $statementType = $filters['report_type'] ?? 'trial_balance';
            $statementLabels = [
                'trial_balance' => 'ميزان المراجعة المجمع',
                'balance_sheet' => 'الميزانية العمومية',
                'income_statement' => 'قائمة الدخل',
            ];
            $statementGroups = [
                'asset' => 'الأصول',
                'liability' => 'الالتزامات',
                'equity' => 'حقوق الملكية',
                'revenue' => 'الإيرادات',
                'cost_of_sales' => 'تكلفة المبيعات',
                'expense' => 'المصروفات',
                'other_income' => 'إيرادات أخرى',
                'other_expense' => 'مصروفات أخرى',
            ];
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">{{ $statementLabels[$statementType] ?? 'القائمة المالية' }}</h2>
                <span class="text-xs font-semibold text-slate-400">{{ $scopeLabel }}</span>
            </div>
            <div class="overflow-x-auto">
                @if ($statementType === 'trial_balance')
                    @php
                        $trialBalanceRows = collect($financialStatements['trial_balance']);
                        $trialBalanceDebitTotal = round((float) $trialBalanceRows->sum('debit'), 2);
                        $trialBalanceCreditTotal = round((float) $trialBalanceRows->sum('credit'), 2);
                        $trialBalanceDifference = round($trialBalanceDebitTotal - $trialBalanceCreditTotal, 2);
                    @endphp
                    <table class="w-full min-w-[900px] text-right">
                        <thead>
                            <tr class="bg-slate-50/80 text-xs font-bold text-slate-500">
                                <th class="px-5 py-3">الكود</th>
                                <th class="px-4 py-3">الحساب</th>
                                <th class="px-4 py-3 text-left">مدين</th>
                                <th class="px-4 py-3 text-left">دائن</th>
                                <th class="px-5 py-3 text-left">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($financialStatements['trial_balance'] as $row)
                                <tr>
                                    <td class="px-5 py-3.5 text-sm font-bold text-slate-700">{{ $row['code'] }}</td>
                                    <td class="px-4 py-3.5 text-sm text-slate-700">{{ $row['name_ar'] }}</td>
                                    <td class="px-4 py-3.5 text-left text-sm">{{ number_format($row['debit'], 2) }}</td>
                                    <td class="px-4 py-3.5 text-left text-sm">{{ number_format($row['credit'], 2) }}</td>
                                    <td class="px-5 py-3.5 text-left text-sm font-extrabold">{{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-sm font-bold text-slate-500">لا توجد بيانات.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="border-t border-slate-100 bg-slate-50/50 p-5">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <table class="w-full min-w-[760px] text-right">
                                <thead>
                                    <tr class="bg-slate-50 text-xs font-bold text-slate-500">
                                        <th class="px-5 py-3">البند</th>
                                        <th class="px-4 py-3 text-left">مدين</th>
                                        <th class="px-4 py-3 text-left">دائن</th>
                                        <th class="px-5 py-3 text-left">الفرق</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="px-5 py-3 text-sm font-extrabold text-slate-800">إجماليات ميزان المراجعة</td>
                                        <td class="px-4 py-3 text-left text-sm font-extrabold text-slate-900">{{ number_format($trialBalanceDebitTotal, 2) }}</td>
                                        <td class="px-4 py-3 text-left text-sm font-extrabold text-slate-900">{{ number_format($trialBalanceCreditTotal, 2) }}</td>
                                        <td class="px-5 py-3 text-left text-sm font-extrabold {{ abs($trialBalanceDifference) > 0.01 ? 'text-red-600' : 'text-[#7F1D2D]' }}">{{ number_format($trialBalanceDifference, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @elseif ($statementType === 'balance_sheet')
                    @php
                        $assetRows = collect($financialStatements['balance_sheet']->get('asset', collect()));
                        $nonCurrentAssets = $assetRows->filter(fn ($row) => str_starts_with((string) $row['code'], '11') || str_contains((string) $row['name_ar'], 'غير المتداولة') || str_contains((string) $row['name_ar'], 'غير متداولة') || str_contains((string) $row['name_ar'], 'الثابت') || str_contains((string) $row['name_ar'], 'ثابتة'))->values();
                        $currentAssets = $assetRows->reject(fn ($row) => $nonCurrentAssets->contains('code', $row['code']))->values();
                        $liabilityRows = collect($financialStatements['balance_sheet']->get('liability', collect()));
                        $nonCurrentLiabilities = $liabilityRows->filter(fn ($row) => str_contains((string) $row['name_ar'], 'غير المتداولة') || str_contains((string) $row['name_ar'], 'غير متداولة') || str_contains((string) $row['name_ar'], 'طويلة الأجل') || str_contains((string) $row['name_ar'], 'طويل الأجل') || str_contains((string) $row['name_ar'], 'قروض طويلة') || str_contains((string) $row['name_ar'], 'قرض طويل'))->values();
                        $currentLiabilities = $liabilityRows->reject(fn ($row) => $nonCurrentLiabilities->contains('code', $row['code']))->values();
                        $equityRows = collect($financialStatements['balance_sheet']->get('equity', collect()));
                        $periodProfit = round((float) data_get($financialStatements, 'income_statement.totals.net_profit', 0), 2);
                        if (abs($periodProfit) > 0.001) {
                            $equityRows->push([
                                'code' => '',
                                'name_ar' => $periodProfit >= 0 ? 'صافي ربح الفترة' : 'صافي خسارة الفترة',
                                'balance' => $periodProfit,
                            ]);
                        }
                        $liabilityEquityTotal = round($liabilityRows->sum('balance') + $equityRows->sum('balance'), 2);
                        $balanceDifference = round($assetRows->sum('balance') - $liabilityEquityTotal, 2);
                    @endphp
                    @include('workspaces.partials.main-balance-sheet-tables')
                @else
                    @php
                        $groupsToShow = $statementType === 'balance_sheet'
                            ? $financialStatements['balance_sheet']
                            : $financialStatements['income_statement']['rows'];
                    @endphp
                    <div class="divide-y divide-slate-100">
                        @foreach ($groupsToShow as $groupType => $rows)
                            <div class="p-5">
                                <h3 class="mb-3 text-sm font-extrabold text-slate-800">{{ $statementGroups[$groupType] ?? $groupType }}</h3>
                                <table class="w-full min-w-[760px] text-right">
                                    <thead>
                                        <tr class="bg-slate-50/80 text-xs font-bold text-slate-500">
                                            <th class="px-4 py-3">الكود</th>
                                            <th class="px-4 py-3">البند</th>
                                            <th class="px-4 py-3 text-left">الرصيد</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($rows as $row)
                                            <tr>
                                                <td class="px-4 py-3.5 text-sm font-bold text-slate-700">{{ $row['code'] }}</td>
                                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ $row['name_ar'] }}</td>
                                                <td class="px-4 py-3.5 text-left text-sm font-extrabold">{{ number_format($row['balance'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                        @if ($statementType === 'income_statement')
                            <div class="grid gap-3 p-5 sm:grid-cols-2">
                                <div class="rounded-xl bg-slate-50 p-4">
                                    <p class="text-xs font-bold text-slate-500">مجمل الربح</p>
                                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($financialStatements['income_statement']['totals']['gross_profit'], 2) }}</p>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-4">
                                    <p class="text-xs font-bold text-slate-500">صافي الربح</p>
                                    <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($financialStatements['income_statement']['totals']['net_profit'], 2) }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    @else
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-800">مقارنة الفروع</h2>
            <span class="text-xs font-semibold text-slate-400">{{ $scopeLabel }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1250px] text-right">
                <thead>
                    <tr class="bg-slate-50/80 text-xs font-bold text-slate-500">
                        <th class="px-5 py-3">الفرع</th>
                        <th class="px-4 py-3 text-left">فواتير البيع</th>
                        <th class="px-4 py-3 text-left">إجمالي البيع</th>
                        <th class="px-4 py-3 text-left">الضريبة</th>
                        <th class="px-4 py-3 text-left">مرتجعات</th>
                        <th class="px-4 py-3 text-left">مشتريات</th>
                        <th class="px-4 py-3 text-left">المخزون (التكلفة)</th>
                        <th class="px-4 py-3 text-left">الصناديق</th>
                        <th class="px-4 py-3 text-left">عملاء/موردون</th>
                        <th class="px-5 py-3 text-left">صافي الربح</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5">
                                <span class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-xs font-extrabold text-[#D1D6DD]">
                                        {{ mb_substr($row['workspace']->name, 0, 1) }}
                                    </span>
                                    <span class="text-sm font-bold text-slate-800">{{ $row['workspace']->name }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['sales_count']) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm font-bold text-[#7F1D2D]">{{ number_format($row['sales_total'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['sales_tax'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-red-700">{{ number_format($row['returned_value'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['purchases_total'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['inventory_cost'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['cash_balance'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm text-slate-700">{{ number_format($row['customers']) }} / {{ number_format($row['suppliers']) }}</td>
                            <td class="px-5 py-3.5 text-left text-sm font-extrabold {{ $row['net_profit'] < 0 ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ number_format($row['net_profit'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-14 text-center">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="search-x" class="h-6 w-6"></i>
                                </span>
                                <p class="mt-3 text-sm font-bold text-slate-600">لا توجد بيانات ضمن الفلاتر الحالية.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
    </div>
    </div>
</div>

<dialog id="mainPrintOptionsModal" class="m-auto max-h-[calc(100dvh-2rem)] w-[min(680px,calc(100%-2rem))] overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-900/45">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#7F1D2D] text-white shadow-md">
                <i data-lucide="printer" class="h-6 w-6"></i>
            </span>
            <div>
            <h2 class="text-xl font-extrabold text-slate-800">خيارات الطباعة</h2>
            <p class="mt-0.5 text-xs font-semibold text-slate-400">هذه الفلاتر للطباعة فقط ولا تغير بيانات الصفحة.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" form="mainPrintOptionsForm" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 text-sm font-extrabold text-white shadow-sm transition hover:bg-[#681825]">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </button>
            <a href="{{ route('settings.printing') }}" title="تخصيص الطباعة"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-[#7F1D2D]">
                <i data-lucide="settings-2" class="h-4 w-4"></i>
            </a>
            <button type="button" data-main-print-options-close class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    </div>
    <form id="mainPrintOptionsForm" method="GET" action="{{ route('main.reports.print') }}" target="_blank" class="main-print-options-body space-y-4 px-5 py-5">
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ([
                'all' => ['title' => 'كل المستويات', 'description' => 'الشجرة الكاملة، كل الحسابات مع بعض حسب التسلسل', 'icon' => 'list-tree'],
                '1' => ['title' => 'الحسابات الرئيسية', 'description' => 'المستوى الأول فقط — كود برقم واحد مثل الأصول والالتزامات', 'icon' => 'square'],
                '2' => ['title' => 'الحسابات الزوجية', 'description' => 'المستوى الثاني فقط — كود برقمين', 'icon' => 'columns-2'],
                '3' => ['title' => 'حسابات أربع أرقام', 'description' => 'المستوى الثالث فقط — كود أربع أرقام', 'icon' => 'grid-2x2'],
                '4' => ['title' => 'الحسابات التفصيلية', 'description' => 'المستوى الرابع فقط — الحسابات التفصيلية', 'icon' => 'list'],
            ] as $value => $option)
                <label class="flex min-h-[72px] cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 transition hover:border-[#7F1D2D]/40 has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-emerald-50/40">
                    <input type="radio" name="account_level_scope" value="{{ $value }}" @checked(($filters['account_level_scope'] ?? 'all') === $value) class="h-5 w-5 border-slate-300 text-blue-600 focus:ring-blue-500">
                    <i data-lucide="{{ $option['icon'] }}" class="h-4 w-4 text-slate-500"></i>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-extrabold text-slate-800">{{ $option['title'] }}</span>
                        <span class="mt-0.5 block text-xs font-semibold leading-5 text-slate-400">{{ $option['description'] }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <div class="grid gap-3">
            <div>
                <label for="printMainReportSection" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الرئيسي</label>
                <select id="printMainReportSection" name="report_section" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="overview" @selected($activeReportSection === 'overview')>نظرة عامة</option>
                    <option value="operations" @selected($activeReportSection === 'operations')>التشغيل</option>
                    <option value="financial" @selected($activeReportSection === 'financial')>القوائم المالية</option>
                    <option value="resources" @selected($activeReportSection === 'resources')>الصناديق والمخزون</option>
                </select>
            </div>
            <div>
                <label for="printMainReportSubsection" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الفرعي</label>
                <select id="printMainReportSubsection" name="report_subsection" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    @foreach (($reportSubsections[$activeReportSection] ?? $reportSubsections['overview']) as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['report_subsection'] ?? '') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="printMainReportType" class="mb-1.5 block text-xs font-bold text-slate-500">القسم</label>
            <select id="printMainReportType" name="report_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                <option value="branch_comparison" @selected(($filters['report_type'] ?? 'branch_comparison') === 'branch_comparison')>مقارنة الفروع</option>
                <option value="trial_balance" @selected(($filters['report_type'] ?? 'branch_comparison') === 'trial_balance')>ميزان المراجعة المجمع</option>
                <option value="balance_sheet" @selected(($filters['report_type'] ?? 'branch_comparison') === 'balance_sheet')>الميزانية العمومية</option>
                <option value="income_statement" @selected(($filters['report_type'] ?? 'branch_comparison') === 'income_statement')>قائمة الدخل</option>
            </select>
        </div>
        <div>
            <p class="mb-1.5 text-xs font-bold text-slate-500">الفروع</p>
            <div class="max-h-36 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2">
                @foreach ($branches as $branch)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-bold text-slate-700 transition hover:bg-white">
                        <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedBranchIds, true))
                            class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                        <span>{{ $branch->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div>
            <label for="printMainReportPeriod" class="mb-1.5 block text-xs font-bold text-slate-500">الفترة</label>
            <select id="printMainReportPeriod" name="period" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                <option value="today" @selected(($filters['period'] ?? 'this_month') === 'today')>اليوم</option>
                <option value="this_month" @selected(($filters['period'] ?? 'this_month') === 'this_month')>الشهر الحالي</option>
                <option value="last_month" @selected(($filters['period'] ?? 'this_month') === 'last_month')>الشهر السابق</option>
                <option value="custom" @selected(($filters['period'] ?? 'this_month') === 'custom')>فترة مخصصة</option>
            </select>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="printMainReportFrom" class="mb-1.5 block text-xs font-bold text-slate-500">من تاريخ</label>
                <input id="printMainReportFrom" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
            </div>
            <div>
                <label for="printMainReportTo" class="mb-1.5 block text-xs font-bold text-slate-500">إلى تاريخ</label>
                <input id="printMainReportTo" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
            </div>
        </div>
        <div>
            <label for="printMainReportActivity" class="mb-1.5 block text-xs font-bold text-slate-500">نوع النشاط</label>
            <select id="printMainReportActivity" name="activity" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                <option value="all" @selected(($filters['activity'] ?? 'all') === 'all')>كل النشاطات</option>
                <option value="sales" @selected(($filters['activity'] ?? 'all') === 'sales')>فروع لديها مبيعات</option>
                <option value="returns" @selected(($filters['activity'] ?? 'all') === 'returns')>فروع لديها مرتجعات</option>
                <option value="purchases" @selected(($filters['activity'] ?? 'all') === 'purchases')>فروع لديها مشتريات</option>
                <option value="cash" @selected(($filters['activity'] ?? 'all') === 'cash')>فروع لديها رصيد صناديق</option>
                <option value="inventory" @selected(($filters['activity'] ?? 'all') === 'inventory')>فروع لديها مخزون</option>
                <option value="profit" @selected(($filters['activity'] ?? 'all') === 'profit')>فروع لديها ربح أو خسارة</option>
            </select>
        </div>
        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-white">
            <input type="checkbox" name="only_with_activity" value="1" @checked($filters['only_with_activity'] ?? false)
                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            <span>إخفاء الفروع بدون حركة</span>
        </label>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-3 text-base font-extrabold text-white transition hover:bg-[#681825]">
            <i data-lucide="printer" class="h-5 w-5"></i>
            طباعة
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var optionsModal = document.getElementById('mainPrintOptionsModal');
    var reportSubsections = @json($reportSubsections);

    function populateReportSubsections(sectionSelect, subsectionSelect) {
        if (!sectionSelect || !subsectionSelect) return;
        var items = reportSubsections[sectionSelect.value] || reportSubsections.overview || {};
        subsectionSelect.innerHTML = '';
        Object.keys(items).forEach(function (key) {
            var option = document.createElement('option');
            option.value = key;
            option.textContent = items[key];
            subsectionSelect.appendChild(option);
        });
    }

    function wireReportSections(sectionId, subsectionId) {
        var section = document.getElementById(sectionId);
        var subsection = document.getElementById(subsectionId);
        if (!section || !subsection) return;
        section.addEventListener('change', function () {
            populateReportSubsections(section, subsection);
        });
    }

    wireReportSections('mainReportSection', 'mainReportSubsection');
    wireReportSections('printMainReportSection', 'printMainReportSubsection');

    document.querySelectorAll('[data-open-main-print-options]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (optionsModal && !optionsModal.open) optionsModal.showModal();
        });
    });

    if (optionsModal) {
        optionsModal.querySelector('[data-main-print-options-close]').addEventListener('click', function () {
            optionsModal.close();
        });
    }

});
</script>
@endsection
