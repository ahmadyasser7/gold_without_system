@extends('layouts.app')

@section('title', ($balance->category->name ?? 'رصيد وزن').' — '.($balance->warehouse->name ?? ''))

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('gold-balances.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                أرصدة الذهب بالوزن
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">{{ $balance->category->name ?? '—' }}</h1>
                        @if ($balance->category?->karat)
                            <span class="rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold ring-1 ring-white/15">عيار {{ $balance->category->karat }}</span>
                        @endif
                    </div>
                    <p class="mt-1.5 text-sm text-white/65">مستودع: {{ $balance->warehouse->name ?? '—' }}</p>
                </div>

                <div class="grid grid-cols-3 gap-3 sm:min-w-[380px]">
                    <div class="rounded-xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/10">
                        <p class="text-[11px] font-semibold text-white/60">الوزن الحالي (جم)</p>
                        <p class="mt-1 text-lg font-extrabold tabular-nums">{{ number_format((float) $balance->weight_grams, 3) }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/10">
                        <p class="text-[11px] font-semibold text-white/60">متوسط التكلفة/جرام</p>
                        <p class="mt-1 text-lg font-extrabold tabular-nums">{{ number_format($balance->wacPerGram, 4) }}</p>
                    </div>
                    <div class="rounded-xl bg-white/10 px-4 py-3 text-center ring-1 ring-white/10">
                        <p class="text-[11px] font-semibold text-white/60">القيمة الإجمالية</p>
                        <p class="mt-1 text-lg font-extrabold tabular-nums">{{ number_format((float) $balance->total_cost, 2) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="history" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">سجل الحركة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $movements->count() }})</span>
        </div>

        @if ($movements->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="history" class="h-6 w-6"></i>
                </span>
                <p class="mt-3 text-sm text-slate-400">ما فيه حركات مسجلة على هذا الرصيد بعد.</p>
            </div>
        @else
            @php
                $movementColors = [
                    'in' => 'bg-emerald-50 text-[#16856B]',
                    'out' => 'bg-red-50 text-red-700',
                ];
            @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">نوع الحركة</th>
                            <th class="px-5 py-3">الوزن (جم)</th>
                            <th class="px-5 py-3">القيمة</th>
                            <th class="px-5 py-3">الطرف</th>
                            <th class="px-5 py-3">المستند</th>
                            <th class="px-5 py-3">بواسطة</th>
                            <th class="px-5 py-3">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($movements as $movement)
                            @php $direction = $movement->direction(); @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-lg px-2.5 py-1.5 text-xs font-bold {{ $movementColors[$direction] ?? 'bg-slate-100 text-slate-500' }}">
                                        {{ $movement->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-extrabold tabular-nums {{ $direction === 'in' ? 'text-[#16856B]' : ($direction === 'out' ? 'text-red-600' : 'text-slate-700') }}">
                                    {{ $direction === 'in' ? '+' : ($direction === 'out' ? '−' : '') }}{{ number_format((float) $movement->weight_g, 3) }}
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-700 tabular-nums">{{ number_format((float) $movement->cost_amount, 2) }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->party_name ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($movement->documentUrl())
                                        <a href="{{ $movement->documentUrl() }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">
                                            {{ $movement->ref_no }}
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->createdByEmployee->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $movement->moved_at?->format('Y/m/d h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
