@extends('layouts.app')

@section('title', 'أرصدة الذهب بالوزن')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "gold-balances-hero", "title": "أرصدة الذهب بالوزن", "description": "شاشة عرض مستقلة لرصيد كل تصنيف ذهب بالوزن بكل مستودع — الوزن الحالي، متوسط التكلفة، والقيمة الإجمالية. اضغط أي صف لعرض سجل الحركة التفصيلي الكامل."},
    {"id": "gold-balances-stats", "title": "ملخص سريع", "description": "عدد الأصناف (تصنيف×مستودع)، إجمالي الوزن الحالي بكل المستودعات، وإجمالي القيمة الإجمالية بالتكلفة."},
    {"id": "gold-balances-table", "title": "جدول الأرصدة", "description": "اضغط على أي صف لفتح سجل الحركة الكامل لهذا التصنيف بهذا المستودع — كل عملية شراء/بيع/مرتجع صارت عليه بالترتيب الزمني."}
]
</script>
@endpush

<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="gold-balances-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="coins" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">أرصدة الذهب بالوزن</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">رصيد كل تصنيف ذهب بالوزن الحالي بكل مستودع — الوزن، متوسط التكلفة، والقيمة الإجمالية. اضغط أي صف لعرض سجل الحركة الكامل.</p>
            </div>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="gold-balances-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="tag" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الأصناف (تصنيف×مستودع)</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($balances->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="scale" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الوزن الحالي (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800 tabular-nums">{{ number_format($totalWeight, 3) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="coins" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي القيمة الإجمالية</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B] tabular-nums">{{ number_format($totalValue, 2) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="gold-balances-table">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="coins" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">جدول الأرصدة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $balances->count() }})</span>
        </div>

        @if ($balances->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="coins" class="h-7 w-7"></i>
                </span>
                <h3 class="mt-4 font-bold text-slate-700">لا يوجد أي رصيد وزن مسجّل بعد</h3>
                <p class="mt-1 text-xs text-slate-400">رصيد الوزن يُنشأ تلقائيًا أول ما تسجّل شراء أو استلام سند عرض لتصنيف ذهب بالوزن.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">التصنيف</th>
                            <th class="px-5 py-3.5">العيار</th>
                            <th class="px-5 py-3.5">المستودع</th>
                            <th class="px-5 py-3.5">الوزن الحالي (جم)</th>
                            <th class="px-5 py-3.5">متوسط التكلفة/جرام</th>
                            <th class="px-5 py-3.5">القيمة الإجمالية</th>
                            <th class="px-5 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($balances as $balance)
                            <tr class="cursor-pointer transition hover:bg-[#A8B0BB]/[0.035]" onclick="window.location='{{ route('gold-balances.show', $balance) }}'">
                                <td class="px-5 py-3.5 font-bold text-slate-800">{{ $balance->category->name ?? '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $balance->category?->karat ? 'عيار '.$balance->category->karat : '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $balance->warehouse->name ?? '—' }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-700 tabular-nums">{{ number_format((float) $balance->weight_grams, 3) }}</td>
                                <td class="px-5 py-3.5 text-slate-600 tabular-nums">{{ number_format($balance->wacPerGram, 4) }}</td>
                                <td class="px-5 py-3.5 font-semibold text-[#16856B] tabular-nums">{{ number_format((float) $balance->total_cost, 2) }}</td>
                                <td class="px-5 py-3.5 text-left">
                                    <a href="{{ route('gold-balances.show', $balance) }}" title="سجل الحركة"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="arrow-left" class="h-[17px] w-[17px]"></i>
                                    </a>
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
