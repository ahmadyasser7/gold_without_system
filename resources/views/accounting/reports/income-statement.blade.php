@extends('layouts.app')

@section('title', 'قائمة الدخل')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="trending-up" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">قائمة الدخل</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">الإيرادات والمصروفات وصافي الربح خلال الفترة المحددة.</p>
            </div>
            <a href="{{ route('accounting.reports.income-statement.print', ['from' => $from, 'to' => $to]) }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15 print:hidden">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </a>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[160px]">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="from" value="{{ $from }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="min-w-[160px]">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="to" value="{{ $to }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="filter" class="h-4 w-4"></i>
                تحديث
            </button>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 print:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">مجمل الربح</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($data['gross_profit'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="scale" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">ربح التشغيل</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($data['operating_profit'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="landmark" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['net_profit'] >= 0 ? 'border-emerald-200 bg-emerald-50/40' : 'border-red-200 bg-red-50/40' }} p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium {{ $data['net_profit'] >= 0 ? 'text-[#16856B]' : 'text-red-700' }}">صافي الربح</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['net_profit'] >= 0 ? 'text-[#16856B]' : 'text-red-700' }}">{{ number_format($data['net_profit'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['net_profit'] >= 0 ? 'bg-emerald-100 text-[#16856B]' : 'bg-red-100 text-red-700' }} print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="mx-auto max-w-2xl overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mx-0 print:max-w-none print:border print:shadow-none">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 print:hidden">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
            <h2 class="font-bold text-slate-800">تفاصيل قائمة الدخل</h2>
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-slate-100">
                <tr class="bg-slate-50/80"><td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D]">نتائج النشاط</td></tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">الإيرادات</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">{{ number_format($data['revenue'], 2) }}</span></td></tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) تكلفة الإيرادات</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['cost_of_sales'], 2) }})</span></td></tr>
                <tr class="bg-slate-50/80 font-extrabold text-slate-800"><td class="px-5 py-3.5">مجمل الدخل</td><td class="px-5 py-3.5 text-left"><span dir="ltr">{{ number_format($data['gross_profit'], 2) }}</span></td></tr>

                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) مصروفات النشاط</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['activity_expenses'], 2) }})</span></td></tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) المصاريف العمومية والإدارية</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['administrative_expenses'], 2) }})</span></td></tr>
                <tr class="bg-slate-50/80 font-extrabold text-slate-800"><td class="px-5 py-3.5">مجموع المصاريف التشغيلية</td><td class="px-5 py-3.5 text-left"><span dir="ltr">({{ number_format($data['expenses'], 2) }})</span></td></tr>
                <tr class="bg-slate-50/80 font-extrabold text-slate-800"><td class="px-5 py-3.5">صافي الدخل من النشاط</td><td class="px-5 py-3.5 text-left"><span dir="ltr">{{ number_format($data['operating_profit'], 2) }}</span></td></tr>

                <tr class="bg-slate-50/80"><td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D]">بنود أخرى</td></tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(+) إيرادات أخرى</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">{{ number_format($data['other_income'], 2) }}</span></td></tr>
                @if (abs($data['other_expense']) > 0.001)
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) مصروفات أخرى</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['other_expense'], 2) }})</span></td></tr>
                @endif
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) التكاليف التمويلية</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['finance_costs'], 2) }})</span></td></tr>
                <tr class="bg-slate-50/80 font-extrabold text-slate-800"><td class="px-5 py-3.5">صافي الدخل قبل الزكاة</td><td class="px-5 py-3.5 text-left"><span dir="ltr">{{ number_format($data['profit_before_zakat'], 2) }}</span></td></tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]"><td class="px-5 py-3 text-slate-700">(-) مخصص الزكاة</td><td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">({{ number_format($data['zakat'], 2) }})</span></td></tr>
                <tr class="border-t-2 border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.04] font-extrabold text-[#7F1D2D]"><td class="px-5 py-4">صافي دخل السنة</td><td class="px-5 py-4 text-left"><span dir="ltr">{{ number_format($data['net_profit'], 2) }}</span></td></tr>
            </tbody>
        </table>

        @php
            $detailLabels = [
                'revenue' => 'تفاصيل الإيرادات',
                'cost_of_sales' => 'تفاصيل تكلفة الإيرادات',
                'activity_expenses' => 'تفاصيل مصروفات النشاط',
                'administrative_expenses' => 'تفاصيل المصاريف العمومية والإدارية',
                'other_income' => 'تفاصيل الإيرادات الأخرى',
                'finance_costs' => 'تفاصيل التكاليف التمويلية',
                'other_expense' => 'تفاصيل المصروفات الأخرى',
                'zakat' => 'تفاصيل الزكاة',
            ];
        @endphp
        <div class="space-y-2 border-t border-slate-100 bg-slate-50/40 p-4 print:hidden">
            @foreach ($detailLabels as $key => $label)
                @if ($data['details'][$key]->isNotEmpty())
                    <details class="group rounded-xl border border-slate-200/80 bg-white px-4 py-2.5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-xs font-bold text-slate-600">
                            <span class="flex items-center gap-2"><i data-lucide="chevron-left" class="h-3.5 w-3.5 transition group-open:-rotate-90"></i>{{ $label }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-slate-400">{{ $data['details'][$key]->count() }}</span>
                        </summary>
                        <div class="mt-2 divide-y divide-slate-100 border-t border-slate-100">
                            @foreach ($data['details'][$key] as $row)
                                <div class="flex items-center justify-between gap-4 py-2 text-xs">
                                    <span class="text-slate-500"><span class="me-2 font-mono text-[10px] text-slate-400">{{ $row['account']->code }}</span>{{ $row['account']->name_ar }}</span>
                                    <span dir="ltr" class="shrink-0 font-bold text-slate-600">{{ number_format($row['balance'], 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
        </div>
    </section>
</div>
@endsection
