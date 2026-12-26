@extends('layouts.app')

@section('title', 'إتلاف الذهب')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="flame" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">إتلاف الذهب</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">حوّل وزنًا من عيار 18 أو 21 أو 22 إلى عيار 24 — يُخصم من العيار المصدر ويُضاف لرصيد 24، وفرق العيار يُحسب تلقائيًا.</p>
            </div>
            <a href="{{ route('gold-scraps.create') }}"
                class="inline-flex items-center gap-2 self-start rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#7F1D2D] shadow-sm transition hover:bg-[#F7F8FA] sm:self-auto">
                <i data-lucide="plus" class="h-4 w-4"></i>
                إتلاف جديد
            </a>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">عمليات الإتلاف</h2>
            <p class="mt-0.5 text-xs text-slate-400">{{ $scraps->isNotEmpty() ? 'آخر '.$scraps->count().' عملية' : 'لا توجد عمليات بعد' }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الرقم</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">المستودع</th>
                        <th class="px-5 py-3.5">من عيار</th>
                        <th class="px-5 py-3.5">الوزن المُتلَف (جم)</th>
                        <th class="px-5 py-3.5">الناتج عيار 24 (جم)</th>
                        <th class="px-5 py-3.5">فرق العيار (جم)</th>
                        <th class="px-5 py-3.5">المصنعية</th>
                        <th class="px-5 py-3.5">بواسطة</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($scraps as $scrap)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $scrap->scrap_no }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $scrap->scrap_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $scrap->warehouse->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $scrap->source_karat }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-700 tabular-nums">{{ number_format((float) $scrap->source_weight_g, 3) }}</td>
                            <td class="px-5 py-4 font-semibold text-[#16856B] tabular-nums">{{ number_format((float) $scrap->target_weight_g, 3) }}</td>
                            <td class="px-5 py-4 font-semibold text-red-600 tabular-nums">{{ number_format((float) $scrap->karat_diff_g, 3) }}</td>
                            <td class="px-5 py-4 text-slate-600 tabular-nums">{{ (float) $scrap->manufacturing_fee > 0 ? number_format((float) $scrap->manufacturing_fee, 2) : '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $scrap->createdByEmployee->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('gold-scraps.show', $scrap) }}" title="فتح"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                    <i data-lucide="arrow-left" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-10 text-center text-xs text-slate-400">لم تُسجَّل أي عملية إتلاف حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
