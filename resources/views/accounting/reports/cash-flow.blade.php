@extends('layouts.app')

@section('title', 'قائمة التدفقات النقدية')

@section('content')
@php
    $isBalanced = abs($data['difference']) <= 0.01;
    $sections = [$data['operating'], $data['investing'], $data['financing']];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">قائمة التدفقات النقدية</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">حركة النقد الفعلية الداخلة والخارجة خلال الفترة المحددة، مصنّفة لأنشطة تشغيلية واستثمارية وتمويلية.</p>
            </div>
            <a href="{{ route('accounting.reports.cash-flow.print', ['from' => $from, 'to' => $to]) }}" target="_blank"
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

    @unless ($isBalanced)
        <div class="flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50/60 px-5 py-4 text-sm text-red-700">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700"><i data-lucide="triangle-alert" class="h-4 w-4"></i></span>
            <span>تنبيه: فرق بين رصيد النقدية الفعلي والمحسوب من الحركات = <strong>{{ number_format($data['difference'], 2) }}</strong> — يحتاج مراجعة القيود اللي تمسّ الصناديق.</span>
        </div>
    @endunless

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 print:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">رصيد النقدية أول المدة</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($data['opening_cash'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="wallet" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['net_change'] >= 0 ? 'border-emerald-200 bg-emerald-50/40' : 'border-red-200 bg-red-50/40' }} p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium {{ $data['net_change'] >= 0 ? 'text-[#16856B]' : 'text-red-700' }}">صافي التغيّر بالنقدية</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['net_change'] >= 0 ? 'text-[#16856B]' : 'text-red-700' }}">{{ number_format($data['net_change'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['net_change'] >= 0 ? 'bg-emerald-100 text-[#16856B]' : 'bg-red-100 text-red-700' }} print:hidden"><i data-lucide="trending-up" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:border print:shadow-none">
            <div>
                <p class="text-xs font-medium text-slate-500">رصيد النقدية آخر المدة</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($data['closing_cash_actual'], 2) }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 print:hidden"><i data-lucide="landmark" class="h-4 w-4"></i></span>
        </div>
    </div>

    <section class="mx-auto max-w-2xl overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mx-0 print:max-w-none print:border print:shadow-none">
        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 print:hidden">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="wallet" class="h-4 w-4"></i></span>
            <h2 class="font-bold text-slate-800">تفاصيل التدفقات النقدية</h2>
        </div>

        <table class="w-full text-sm">
            <tbody class="divide-y divide-slate-100">
                @foreach ($sections as $section)
                    <tr class="bg-slate-50/80">
                        <td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D]">{{ $section['label'] }}</td>
                    </tr>
                    @forelse ($section['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3 text-slate-700">{{ $row['label'] }}</td>
                            <td class="px-5 py-3 text-left font-bold {{ $row['amount'] < 0 ? 'text-red-700' : 'text-slate-800' }}"><span dir="ltr">{{ $row['amount'] < 0 ? '('.number_format(abs($row['amount']), 2).')' : number_format($row['amount'], 2) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-5 py-3 text-xs text-slate-400">لا توجد حركات نقدية بهذا القسم خلال الفترة.</td>
                        </tr>
                    @endforelse
                    <tr class="bg-slate-50/50 font-extrabold text-slate-700">
                        <td class="px-5 py-3">صافي التدفق من {{ $section['label'] }}</td>
                        <td class="px-5 py-3 text-left"><span dir="ltr">{{ number_format($section['total'], 2) }}</span></td>
                    </tr>
                @endforeach

                <tr class="border-t-2 border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.04] font-extrabold text-[#7F1D2D]">
                    <td class="px-5 py-4">صافي التغيّر بالنقدية</td>
                    <td class="px-5 py-4 text-left"><span dir="ltr">{{ number_format($data['net_change'], 2) }}</span></td>
                </tr>
                <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                    <td class="px-5 py-3 text-slate-700">(+) رصيد النقدية أول المدة</td>
                    <td class="px-5 py-3 text-left font-bold text-slate-800"><span dir="ltr">{{ number_format($data['opening_cash'], 2) }}</span></td>
                </tr>
                <tr class="border-t-2 border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.04] font-extrabold text-[#7F1D2D]">
                    <td class="px-5 py-4">رصيد النقدية آخر المدة</td>
                    <td class="px-5 py-4 text-left"><span dir="ltr">{{ number_format($data['closing_cash_actual'], 2) }}</span></td>
                </tr>
            </tbody>
        </table>
    </section>
</div>
@endsection
