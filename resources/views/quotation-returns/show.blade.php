@extends('layouts.app')

@section('title', 'مرتجع سند أمانة '.$quotationReturn->return_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$quotationReturn->status];

    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'reserved' => 'bg-sky-50 text-sky-700',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];

    $totalValue = $quotationReturn->lines->sum(fn ($l) => (float) optional($l->quotationLine)->line_total);
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('quotation-returns.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                مرتجعات سند الأمانة
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $quotationReturn->return_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i>
                            {{ $quotationReturn->customer->name }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $quotationReturn->return_date->format('Y/m/d') }}
                        </span>
                        @if ($quotationReturn->reason)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($quotationReturn->reason, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($quotationReturn->status === 'draft')
                        <form method="POST" action="{{ route('quotation-returns.post', $quotationReturn) }}" data-confirm="ترحيل المرتجع سيحرّر القطع المختارة لتعود متوفرة للبيع، ولا يمكن التراجع. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                ترحيل المرتجع
                            </button>
                        </form>
                        @if (current_employee_can_route('quotation-returns.edit'))
                        <a href="{{ route('quotation-returns.edit', $quotationReturn) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @if (current_employee_can_route('quotation-returns.cancel'))
                        <form method="POST" action="{{ route('quotation-returns.cancel', $quotationReturn) }}" data-confirm="إلغاء هذا المرتجع؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @endif
                    <a href="{{ route('quotation-returns.print', $quotationReturn) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if (session('error'))
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="list" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $quotationReturn->lines->count() }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي قيمة الحجز المرتجعة</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($totalValue, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="calendar-clock" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">تاريخ الترحيل</p>
                <p class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $quotationReturn->posted_at?->format('Y/m/d h:i A') ?? '—' }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="package" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">القطع المرتجعة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $quotationReturn->lines->count() }} قطعة)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">سند الأمانة</th>
                        <th class="px-5 py-3.5">قيمة الحجز</th>
                        <th class="px-5 py-3.5">السبب</th>
                        <th class="px-5 py-3.5">حالة القطعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($quotationReturn->lines as $line)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">{{ $line->jewelryItem->item_code }}</a>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $line->jewelryItem->name ?: $line->jewelryItem->category->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $line->jewelryItem->category->name }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($line->quotationLine?->quotation)
                                    <a href="{{ route('quotations.show', $line->quotationLine->quotation) }}" class="font-mono text-xs font-bold text-[#7F1D2D] hover:underline">{{ $line->quotationLine->quotation->quotation_no }}</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format(optional($line->quotationLine)->line_total ?? 0, 2) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->reason ?: '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
