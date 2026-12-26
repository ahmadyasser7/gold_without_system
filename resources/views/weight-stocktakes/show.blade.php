@extends('layouts.app')

@section('title', 'جلسة جرد الذهب بالوزن')

@section('content')
@php
    $totalPositive = $weightStocktake->lines->sum(fn ($l) => (float) $l->difference_grams > 0 ? (float) $l->difference_grams : 0);
    $totalNegative = $weightStocktake->lines->sum(fn ($l) => (float) $l->difference_grams < 0 ? (float) $l->difference_grams : 0);
@endphp

<div class="mx-auto max-w-[1200px] space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('weight-stocktakes.index') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div class="flex-1">
            <h1 class="text-lg font-extrabold text-slate-800">{{ $weightStocktake->weight_stocktake_no }}</h1>
            <p class="text-xs text-slate-400">
                التاريخ: {{ $weightStocktake->stocktake_date->format('Y-m-d') }}
                @if ($weightStocktake->createdByEmployee)
                    — بواسطة: {{ $weightStocktake->createdByEmployee->name }}
                @endif
            </p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-500">
            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
            سجل مقارنة/عرض فقط — بدون قيد محاسبي
        </span>
    </div>

    @if ($weightStocktake->notes)
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
            <span class="font-bold text-slate-700">ملاحظات: </span>{{ $weightStocktake->notes }}
        </div>
    @endif

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="tag" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الأصناف المعدودة</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($weightStocktake->lines->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="trending-up" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الفرق الموجب (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B] tabular-nums">{{ number_format($totalPositive, 3) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                <i data-lucide="trending-down" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الفرق السالب (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-red-600 tabular-nums">{{ number_format($totalNegative, 3) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">التصنيف</th>
                        <th class="px-5 py-3.5">المستودع</th>
                        <th class="px-5 py-3.5">الرصيد المتوقع وقتها (جم)</th>
                        <th class="px-5 py-3.5">الوزن الفعلي المعدود (جم)</th>
                        <th class="px-5 py-3.5">الفرق (جم)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($weightStocktake->lines as $line)
                        @php $diff = (float) $line->difference_grams; @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $line->category->name ?? '—' }}</p>
                                @if ($line->category?->karat)
                                    <p class="text-[11px] text-slate-400">عيار {{ $line->category->karat }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->warehouse->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700 tabular-nums">{{ number_format((float) $line->expected_weight_grams, 3) }}</td>
                            <td class="px-5 py-3.5 text-slate-600 tabular-nums">{{ number_format((float) $line->actual_weight_grams, 3) }}</td>
                            <td class="px-5 py-3.5 font-extrabold tabular-nums {{ $diff > 0 ? 'text-[#16856B]' : ($diff < 0 ? 'text-red-600' : 'text-slate-400') }}">
                                {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 3) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
