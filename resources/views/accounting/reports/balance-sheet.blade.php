@extends('layouts.app')

@section('title', 'الميزانية العمومية')

@section('content')
@php
    $isBalanced = abs($data['difference']) <= 0.01;
    $statement = $data['statement'];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="landmark" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">الميزانية العمومية</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">الأصول مقابل الالتزامات وحقوق الملكية كما بتاريخ محدد.</p>
            </div>
            <a href="{{ route('accounting.reports.balance-sheet.print', ['as_of' => $asOf]) }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15 print:hidden">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </a>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[180px]">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">كما بتاريخ</label>
                <input type="date" name="as_of" value="{{ $asOf }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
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
            <span>تنبيه: فرق بين الأصول والالتزامات + حقوق الملكية = <strong>{{ number_format($data['difference'], 2) }}</strong> — يحتاج مراجعة القيود.</span>
        </div>
    @endunless

    <section class="mx-auto max-w-5xl overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:max-w-none print:border print:shadow-none">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-7">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D] print:hidden"><i data-lucide="list-tree" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة المركز المالي</h2>
                    <p class="mt-0.5 text-[11px] text-slate-400 print:hidden">اضغط «عرض التفاصيل» لمراجعة الحسابات المكوّنة لكل بند</p>
                </div>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-500">{{ $asOf }}</span>
        </div>

        <table class="w-full text-sm">
            <tbody class="divide-y divide-slate-100">
                <tr class="bg-emerald-50/60">
                    <td colspan="2" class="px-5 py-3.5 text-base font-extrabold text-emerald-800 sm:px-7">الموجودات</td>
                </tr>

                @foreach ($statement['assets'] as $section)
                    <tr class="bg-slate-50/80">
                        <td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D] sm:px-7">{{ $section['label'] }}</td>
                    </tr>
                    @foreach ($section['groups'] as $group)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="py-3 pe-5 ps-9 text-slate-700 sm:ps-12">{{ $group['label'] }}</td>
                            <td class="w-40 px-5 py-3 text-left font-bold text-slate-800 sm:px-7"><span dir="ltr">{{ number_format($group['total'], 2) }}</span></td>
                        </tr>
                        @foreach ($group['assets'] ?? [] as $registeredAsset)
                            <tr>
                                <td class="py-2 pe-5 ps-14 text-xs font-bold text-slate-700 sm:ps-20">{{ $registeredAsset['name'] }}</td>
                                <td class="px-5 py-2 text-left text-xs font-bold text-slate-700 sm:px-7"><span dir="ltr">{{ number_format($registeredAsset['cost'], 2) }}</span></td>
                            </tr>
                            <tr>
                                <td class="py-2 pe-5 ps-14 text-xs text-amber-700 sm:ps-20">(-) مجمع إهلاك {{ $registeredAsset['name'] }}</td>
                                <td class="px-5 py-2 text-left text-xs font-bold text-amber-700 sm:px-7"><span dir="ltr">({{ number_format($registeredAsset['accumulated_depreciation'], 2) }})</span></td>
                            </tr>
                            <tr class="border-b border-slate-300 bg-slate-50/40">
                                <td class="py-2.5 pe-5 ps-14 text-xs font-extrabold text-[#7F1D2D] sm:ps-20">صافي قيمة {{ $registeredAsset['name'] }}</td>
                                <td class="px-5 py-2.5 text-left text-xs font-extrabold text-[#7F1D2D] sm:px-7"><span dir="ltr">{{ number_format($registeredAsset['net_book_value'], 2) }}</span></td>
                            </tr>
                        @endforeach
                        @if ($group['rows']->isNotEmpty())
                            <tr class="print:hidden">
                                <td colspan="2" class="px-5 pb-2 sm:px-7">
                                    <details class="group rounded-xl bg-slate-50/70 px-4 py-2">
                                        <summary class="flex cursor-pointer list-none items-center gap-2 text-xs font-bold text-slate-500">
                                            <i data-lucide="chevron-left" class="h-3.5 w-3.5 transition group-open:-rotate-90"></i>
                                            عرض التفاصيل ({{ $group['rows']->count() }})
                                        </summary>
                                        <div class="mt-2 divide-y divide-slate-200/70 border-t border-slate-200/70">
                                            @foreach ($group['rows'] as $row)
                                                <div class="flex items-center justify-between gap-4 py-2 text-xs">
                                                    <span class="text-slate-500"><span class="me-2 font-mono text-[10px] text-slate-400">{{ $row['account']->code }}</span>{{ $row['account']->name_ar }}</span>
                                                    <span dir="ltr" class="shrink-0 font-bold text-slate-600">{{ number_format($row['balance'], 2) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    <tr class="bg-slate-50/50 font-extrabold text-slate-700">
                        <td class="px-5 py-3 sm:px-7">مجموع {{ $section['label'] }}</td>
                        <td class="px-5 py-3 text-left sm:px-7"><span dir="ltr">{{ number_format($section['total'], 2) }}</span></td>
                    </tr>
                @endforeach

                <tr class="border-y-2 border-emerald-200 bg-emerald-50 font-extrabold text-emerald-800">
                    <td class="px-5 py-4 text-base sm:px-7">إجمالي الموجودات</td>
                    <td class="px-5 py-4 text-left text-base sm:px-7"><span dir="ltr">{{ number_format($statement['assets_total'], 2) }}</span></td>
                </tr>

                <tr class="bg-red-50/60">
                    <td colspan="2" class="px-5 py-3.5 text-base font-extrabold text-red-800 sm:px-7">المطلوبات وحقوق الملكية</td>
                </tr>

                @foreach ($statement['liabilities'] as $section)
                    <tr class="bg-slate-50/80">
                        <td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D] sm:px-7">{{ $section['label'] }}</td>
                    </tr>
                    @foreach ($section['groups'] as $group)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="py-3 pe-5 ps-9 text-slate-700 sm:ps-12">{{ $group['label'] }}</td>
                            <td class="px-5 py-3 text-left font-bold text-slate-800 sm:px-7"><span dir="ltr">{{ number_format($group['total'], 2) }}</span></td>
                        </tr>
                        @if ($group['rows']->isNotEmpty())
                            <tr class="print:hidden">
                                <td colspan="2" class="px-5 pb-2 sm:px-7">
                                    <details class="group rounded-xl bg-slate-50/70 px-4 py-2">
                                        <summary class="flex cursor-pointer list-none items-center gap-2 text-xs font-bold text-slate-500"><i data-lucide="chevron-left" class="h-3.5 w-3.5 transition group-open:-rotate-90"></i>عرض التفاصيل ({{ $group['rows']->count() }})</summary>
                                        <div class="mt-2 divide-y divide-slate-200/70 border-t border-slate-200/70">
                                            @foreach ($group['rows'] as $row)
                                                <div class="flex items-center justify-between gap-4 py-2 text-xs"><span class="text-slate-500"><span class="me-2 font-mono text-[10px] text-slate-400">{{ $row['account']->code }}</span>{{ $row['account']->name_ar }}</span><span dir="ltr" class="shrink-0 font-bold text-slate-600">{{ number_format($row['balance'], 2) }}</span></div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    <tr class="bg-slate-50/50 font-extrabold text-slate-700">
                        <td class="px-5 py-3 sm:px-7">مجموع {{ $section['label'] }}</td>
                        <td class="px-5 py-3 text-left sm:px-7"><span dir="ltr">{{ number_format($section['total'], 2) }}</span></td>
                    </tr>
                @endforeach

                <tr class="bg-slate-50/80">
                    <td colspan="2" class="px-5 py-2.5 font-extrabold text-[#7F1D2D] sm:px-7">{{ $statement['equity']['label'] }}</td>
                </tr>
                @foreach ($statement['equity']['groups'] as $group)
                    <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                        <td class="py-3 pe-5 ps-9 text-slate-700 sm:ps-12">{{ $group['label'] }}</td>
                        <td class="px-5 py-3 text-left font-bold text-slate-800 sm:px-7"><span dir="ltr">{{ number_format($group['total'], 2) }}</span></td>
                    </tr>
                @endforeach
                <tr class="bg-slate-50/50 font-extrabold text-slate-700">
                    <td class="px-5 py-3 sm:px-7">مجموع حقوق الملكية</td>
                    <td class="px-5 py-3 text-left sm:px-7"><span dir="ltr">{{ number_format($statement['equity']['total'], 2) }}</span></td>
                </tr>
            </tbody>
            <tfoot class="border-t-2 border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.05] text-base font-extrabold text-[#7F1D2D]">
                <tr>
                    <td class="px-5 py-4 sm:px-7">إجمالي المطلوبات وحقوق الملكية</td>
                    <td class="px-5 py-4 text-left sm:px-7"><span dir="ltr">{{ number_format($statement['liabilities_and_equity_total'], 2) }}</span></td>
                </tr>
            </tfoot>
        </table>
    </section>
</div>
@endsection
