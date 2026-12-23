@extends('layouts.app')

@section('title', 'الإدارة العامة')

@section('content')
@php
    $scopeLabel = $selectedBranches->isEmpty()
        ? 'كل الفروع'
        : ($selectedBranches->count() === 1 ? $selectedBranches->first()->name : number_format($selectedBranches->count()).' فروع محددة');
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>
        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                الإدارة العامة
                <span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-extrabold text-white/80">قراءة فقط</span>
            </div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">
                {{ 'نظرة عامة على '.$scopeLabel }}
            </h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">تجميع حي لأرقام مساحات العمل الفرعية، {{ now()->format('Y/m/d') }}.</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
        <form method="GET" action="{{ route('dashboard') }}" class="space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="mb-1.5 text-xs font-bold text-slate-500">نطاق العرض</p>
                    <p class="text-sm font-extrabold text-slate-800">{{ $scopeLabel }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-400">اترك كل الفروع بدون تحديد لعرضها جميعا.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#681825]">
                        <i data-lucide="filter" class="h-4 w-4"></i>
                        تطبيق
                    </button>
                    @if ($selectedBranchIds !== [])
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-50">
                            <i data-lucide="x" class="h-4 w-4"></i>
                            إلغاء الفلتر
                        </a>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($branches as $branch)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-bold text-slate-700 transition hover:border-[#A8B0BB] hover:bg-white">
                        <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedBranchIds, true))
                            class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
                        <span>{{ $branch->name }}</span>
                    </label>
                @endforeach
            </div>
        </form>
    </section>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الفروع النشطة</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totals['branches_count']) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="building-2" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">مبيعات اليوم</p>
                <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($totals['sales_today'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="receipt" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">مبيعات الشهر</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totals['sales_month'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">مشتريات الشهر</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totals['purchases_month'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="shopping-cart" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي رصيد الصناديق</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totals['cash_balance'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="wallet" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">قيمة المخزون (بالتكلفة)</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totals['inventory_value'], 0) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#A8B0BB]/10 text-[#7B8491]"><i data-lucide="gem" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-800">مقارنة الفروع</h2>
            <span class="text-xs font-semibold text-slate-400">{{ $scopeLabel }}</span>
        </div>

        @if ($rows->isEmpty())
            <div class="flex flex-col items-center gap-3 px-5 py-14 text-center">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="building-2" class="h-7 w-7"></i>
                </span>
                <p class="text-sm font-bold text-slate-700">ما فيه فروع بعد</p>
                <p class="max-w-xs text-xs text-slate-400">أنشئ أول مساحة عمل فرعية عشان تبدأ تشوف إحصائياتها هنا.</p>
                <a href="{{ route('workspaces.choose') }}" class="mt-1 inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    إنشاء مساحة عمل فرعية
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right">
                    <thead>
                        <tr class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <th class="px-5 py-3">الفرع</th>
                            <th class="px-4 py-3">مبيعات اليوم</th>
                            <th class="px-4 py-3">مبيعات الشهر</th>
                            <th class="px-4 py-3">مشتريات الشهر</th>
                            <th class="px-4 py-3">رصيد الصناديق</th>
                            <th class="px-4 py-3">قيمة المخزون (التكلفة)</th>
                            <th class="px-4 py-3">عملاء / موردون</th>
                            <th class="px-4 py-3">موظفون</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5">
                                    <span class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#082F1A] text-xs font-extrabold text-[#D1D6DD]">
                                            {{ mb_substr($row['workspace']->name, 0, 1) }}
                                        </span>
                                        <span class="text-sm font-bold text-slate-800">{{ $row['workspace']->name }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-sm font-semibold text-[#16856B]">{{ number_format($row['sales_today'], 0) }}</td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ number_format($row['sales_month'], 0) }}</td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ number_format($row['purchases_month'], 0) }}</td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ number_format($row['cash_balance'], 0) }}</td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">
                                    {{ number_format($row['inventory_value'], 0) }}
                                    <span class="text-[11px] font-semibold text-slate-400">/ {{ number_format($row['inventory_count']) }} قطعة</span>
                                </td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ number_format($row['customers']) }} / {{ number_format($row['suppliers']) }}</td>
                                <td class="px-4 py-3.5 text-sm text-slate-700">{{ number_format($row['employees']) }}</td>
                                <td class="px-4 py-3.5">
                                    <form method="POST" action="{{ route('workspaces.switch') }}">
                                        @csrf
                                        <input type="hidden" name="workspace_id" value="{{ $row['workspace']->id }}">
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                            دخول
                                            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
