@extends('layouts.app')

@section('title', 'شجرة الحسابات المجمعة')

@section('content')
@php
    $scopeLabel = $selectedBranches->isEmpty()
        ? 'كل الفروع'
        : ($selectedBranches->count() === 1 ? $selectedBranches->first()->name : number_format($selectedBranches->count()).' فروع محددة');
    $rootAccountGroups = $accountGroups->where('level', 1)->values();
    $childAccountGroups = $accountGroups
        ->where('level', 2)
        ->when(($filters['account_parent_code'] ?? '') !== '', fn ($items) => $items->where('parent_code', $filters['account_parent_code']))
        ->values();
    $grandchildAccountGroups = $accountGroups
        ->where('level', 3)
        ->when(($filters['account_child_code'] ?? '') !== '', fn ($items) => $items->where('parent_code', $filters['account_child_code']))
        ->when(($filters['account_child_code'] ?? '') === '' && ($filters['account_parent_code'] ?? '') !== '', fn ($items) => $items->filter(fn ($item) => str_starts_with($item['code'], $filters['account_parent_code'])))
        ->values();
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
                    <i data-lucide="list-tree" class="h-4 w-4"></i>
                    الإدارة العامة
                    <span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-extrabold text-white/80">قراءة فقط</span>
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">شجرة الحسابات المجمعة</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">
                    عرض قراءة فقط لحسابات الفروع مع أرصدتها من القيود المرحلة.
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
    <aside class="main-filter-sidebar rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
        <form method="GET" action="{{ route('main.accounting.chart') }}" class="space-y-4">
            <div>
                <label for="mainChartReportType" class="mb-1.5 block text-xs font-bold text-slate-500">القسم</label>
                <select id="mainChartReportType" name="report_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="chart" @selected(($filters['report_type'] ?? 'chart') === 'chart')>شجرة الحسابات</option>
                    <option value="trial_balance" @selected(($filters['report_type'] ?? 'chart') === 'trial_balance')>ميزان المراجعة المجمع</option>
                    <option value="balance_sheet" @selected(($filters['report_type'] ?? 'chart') === 'balance_sheet')>الميزانية العمومية</option>
                    <option value="income_statement" @selected(($filters['report_type'] ?? 'chart') === 'income_statement')>قائمة الدخل</option>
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
                <label for="mainChartSearch" class="mb-1.5 block text-xs font-bold text-slate-500">بحث</label>
                <input id="mainChartSearch" type="search" name="q" value="{{ $filters['q'] }}" placeholder="الكود أو اسم الحساب"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
            </div>
            <div class="grid gap-3">
                <div>
                    <label for="mainChartParentCode" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الرئيسي</label>
                    <select id="mainChartParentCode" name="account_parent_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="">كل الأقسام الرئيسية</option>
                        @foreach ($rootAccountGroups as $group)
                            <option value="{{ $group['code'] }}" @selected(($filters['account_parent_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mainChartChildCode" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الفرعي</label>
                    <select id="mainChartChildCode" name="account_child_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="">كل الأقسام الفرعية</option>
                        @foreach ($childAccountGroups as $group)
                            <option value="{{ $group['code'] }}" @selected(($filters['account_child_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mainChartGrandchildCode" class="mb-1.5 block text-xs font-bold text-slate-500">فرع القسم</label>
                    <select id="mainChartGrandchildCode" name="account_grandchild_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                        <option value="">كل فروع الأقسام</option>
                        @foreach ($grandchildAccountGroups as $group)
                            <option value="{{ $group['code'] }}" @selected(($filters['account_grandchild_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="mainChartType" class="mb-1.5 block text-xs font-bold text-slate-500">نوع الحساب</label>
                <select id="mainChartType" name="type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الأنواع</option>
                    @foreach ($accountTypes as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mainChartActive" class="mb-1.5 block text-xs font-bold text-slate-500">الحالة</label>
                <select id="mainChartActive" name="active" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الحالات</option>
                    <option value="1" @selected($filters['active'] === '1')>نشط</option>
                    <option value="0" @selected($filters['active'] === '0')>متوقف</option>
                </select>
            </div>
            <div class="grid grid-cols-[1fr_auto] items-center gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($selectedBranchIds !== [] || $filters['q'] !== '' || $filters['type'] !== '' || $filters['active'] !== '' || ($filters['account_parent_code'] ?? '') !== '' || ($filters['account_child_code'] ?? '') !== '' || ($filters['account_grandchild_code'] ?? '') !== '')
                    <a href="{{ route('main.accounting.chart') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </aside>

    <div class="main-filter-content min-w-0 space-y-5">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">عدد الحسابات</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['accounts']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">الفروع ضمن العرض</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['branches']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">إجمالي مدين</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['debit'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">إجمالي دائن</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['credit'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-bold text-slate-500">الصافي</p>
            <p class="mt-1 text-lg font-extrabold {{ $summary['net'] < 0 ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ number_format($summary['net'], 2) }}</p>
        </div>
    </div>

    @if (($filters['report_type'] ?? 'chart') !== 'chart')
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
            <h2 class="text-sm font-bold text-slate-800">الحسابات حسب الفرع</h2>
            <span class="text-xs font-semibold text-slate-400">{{ $scopeLabel }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-right">
                <thead>
                    <tr class="bg-slate-50/80 text-xs font-bold text-slate-500">
                        <th class="px-5 py-3">الفرع</th>
                        <th class="px-4 py-3">الكود</th>
                        <th class="px-4 py-3">الحساب</th>
                        <th class="px-4 py-3">النوع</th>
                        <th class="px-4 py-3">طبيعة الرصيد</th>
                        <th class="px-4 py-3">الحالة</th>
                        <th class="px-4 py-3 text-left">مدين</th>
                        <th class="px-4 py-3 text-left">دائن</th>
                        <th class="px-5 py-3 text-left">الصافي</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($accounts as $account)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5 text-sm font-bold text-slate-700">{{ $account['workspace_name'] }}</td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-extrabold text-slate-600">{{ $account['code'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="{{ $account['is_group'] ? 'folder' : 'file-text' }}" class="h-4 w-4 text-slate-400"></i>
                                    <span class="text-sm font-semibold text-slate-800">{{ $account['name_ar'] }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-sm text-slate-600">{{ $accountTypes[$account['account_type']] ?? $account['account_type'] }}</td>
                            <td class="px-4 py-3.5 text-sm text-slate-600">{{ $account['normal_balance'] === 'debit' ? 'مدين' : 'دائن' }}</td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-full px-2 py-1 text-[11px] font-bold {{ $account['is_active'] ? 'bg-emerald-50 text-[#16856B]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $account['is_active'] ? 'نشط' : 'متوقف' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-left text-sm font-semibold text-slate-700">{{ number_format($account['debit'], 2) }}</td>
                            <td class="px-4 py-3.5 text-left text-sm font-semibold text-slate-700">{{ number_format($account['credit'], 2) }}</td>
                            <td class="px-5 py-3.5 text-left text-sm font-extrabold {{ $account['net'] < 0 ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ number_format($account['net'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-14 text-center">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="search-x" class="h-6 w-6"></i>
                                </span>
                                <p class="mt-3 text-sm font-bold text-slate-600">لا توجد حسابات مطابقة للفلاتر.</p>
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
    <form id="mainPrintOptionsForm" method="GET" action="{{ route('main.accounting.chart.print') }}" target="_blank" class="main-print-options-body space-y-4 px-5 py-5">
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
        <div>
            <label for="printMainChartReportType" class="mb-1.5 block text-xs font-bold text-slate-500">القسم</label>
            <select id="printMainChartReportType" name="report_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                <option value="chart" @selected(($filters['report_type'] ?? 'chart') === 'chart')>شجرة الحسابات</option>
                <option value="trial_balance" @selected(($filters['report_type'] ?? 'chart') === 'trial_balance')>ميزان المراجعة المجمع</option>
                <option value="balance_sheet" @selected(($filters['report_type'] ?? 'chart') === 'balance_sheet')>الميزانية العمومية</option>
                <option value="income_statement" @selected(($filters['report_type'] ?? 'chart') === 'income_statement')>قائمة الدخل</option>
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
            <label for="printMainChartSearch" class="mb-1.5 block text-xs font-bold text-slate-500">بحث</label>
            <input id="printMainChartSearch" type="search" name="q" value="{{ $filters['q'] }}" placeholder="الكود أو اسم الحساب"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
        </div>
        <div class="grid gap-3">
            <div>
                <label for="printMainChartParentCode" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الرئيسي</label>
                <select id="printMainChartParentCode" name="account_parent_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الأقسام الرئيسية</option>
                    @foreach ($rootAccountGroups as $group)
                        <option value="{{ $group['code'] }}" @selected(($filters['account_parent_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="printMainChartChildCode" class="mb-1.5 block text-xs font-bold text-slate-500">القسم الفرعي</label>
                <select id="printMainChartChildCode" name="account_child_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الأقسام الفرعية</option>
                    @foreach ($childAccountGroups as $group)
                        <option value="{{ $group['code'] }}" @selected(($filters['account_child_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="printMainChartGrandchildCode" class="mb-1.5 block text-xs font-bold text-slate-500">فرع القسم</label>
                <select id="printMainChartGrandchildCode" name="account_grandchild_code" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل فروع الأقسام</option>
                    @foreach ($grandchildAccountGroups as $group)
                        <option value="{{ $group['code'] }}" @selected(($filters['account_grandchild_code'] ?? '') === $group['code'])>{{ $group['code'] }} — {{ $group['name_ar'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="printMainChartType" class="mb-1.5 block text-xs font-bold text-slate-500">نوع الحساب</label>
                <select id="printMainChartType" name="type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الأنواع</option>
                    @foreach ($accountTypes as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="printMainChartActive" class="mb-1.5 block text-xs font-bold text-slate-500">الحالة</label>
                <select id="printMainChartActive" name="active" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/20">
                    <option value="">كل الحالات</option>
                    <option value="1" @selected($filters['active'] === '1')>نشط</option>
                    <option value="0" @selected($filters['active'] === '0')>متوقف</option>
                </select>
            </div>
        </div>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-3 text-base font-extrabold text-white transition hover:bg-[#681825]">
            <i data-lucide="printer" class="h-5 w-5"></i>
            طباعة
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var optionsModal = document.getElementById('mainPrintOptionsModal');
    var accountGroups = @json($accountGroups->values());

    function populateSelect(select, groups, placeholder) {
        if (!select) return;
        var current = select.value;
        select.innerHTML = '';
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.appendChild(empty);
        groups.forEach(function (group) {
            var option = document.createElement('option');
            option.value = group.code;
            option.textContent = group.code + ' — ' + group.name_ar;
            select.appendChild(option);
        });
        if (groups.some(function (group) { return group.code === current; })) {
            select.value = current;
        }
    }

    function wireAccountHierarchy(parentId, childId, grandchildId) {
        var parent = document.getElementById(parentId);
        var child = document.getElementById(childId);
        var grandchild = document.getElementById(grandchildId);
        if (!parent || !child || !grandchild) return;

        parent.addEventListener('change', function () {
            var children = accountGroups.filter(function (group) {
                return group.level === 2 && (!parent.value || group.parent_code === parent.value);
            });
            populateSelect(child, children, 'كل الأقسام الفرعية');
            child.value = '';
            populateSelect(grandchild, [], 'كل فروع الأقسام');
        });

        child.addEventListener('change', function () {
            var grandchildren = accountGroups.filter(function (group) {
                if (group.level !== 3) return false;
                if (child.value) return group.parent_code === child.value;
                return !parent.value || group.code.indexOf(parent.value) === 0;
            });
            populateSelect(grandchild, grandchildren, 'كل فروع الأقسام');
            grandchild.value = '';
        });
    }

    wireAccountHierarchy('mainChartParentCode', 'mainChartChildCode', 'mainChartGrandchildCode');
    wireAccountHierarchy('printMainChartParentCode', 'printMainChartChildCode', 'printMainChartGrandchildCode');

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
