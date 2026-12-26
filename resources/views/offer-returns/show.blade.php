@extends('layouts.app')

@section('title', 'مرتجع سند عرض '.$offerReturn->return_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$offerReturn->status];

    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];

    // المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": سطر weight_pool ما له
    // jewelryItem أصلًا — تكلفته تُحسب بنسبة الوزن المرتجع من تكلفة سطر سند العرض الأصلي
    // (نفس معادلة PurchaseDocumentPostingService::postOfferReturn() بالضبط)، بدل القراءة
    // المباشرة من jewelryItem->cost.
    $weightLineCost = function ($l) {
        $original = $l->offerVoucherLine;

        return $original && (float) $original->weight_g > 0
            ? round((float) $original->cost * ((float) $l->weight_g_returned / (float) $original->weight_g), 2)
            : 0.0;
    };
    $totalCost = $offerReturn->lines->sum(fn ($l) => $l->line_type === 'weight_pool' ? $weightLineCost($l) : (float) $l->jewelryItem->cost);
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('offer-returns.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                مرتجعات سندات العرض
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $offerReturn->return_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="{{ $offerReturn->offerVoucher->party_type === 'customer' ? 'user' : 'truck' }}" class="h-3.5 w-3.5"></i>
                            {{ $offerReturn->offerVoucher->partyName() }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $offerReturn->return_date->format('Y/m/d') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="gift" class="h-3.5 w-3.5"></i>
                            <a href="{{ route('offer-vouchers.show', $offerReturn->offerVoucher) }}" class="hover:underline">سند {{ $offerReturn->offerVoucher->voucher_no }}</a>
                        </span>
                        @if ($offerReturn->notes)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($offerReturn->notes, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($offerReturn->status === 'draft')
                        <form method="POST" action="{{ route('offer-returns.post', $offerReturn) }}" data-confirm="ترحيل المرتجع سيرحّل القيد المحاسبي، ولا يمكن التراجع. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                ترحيل المرتجع
                            </button>
                        </form>
                        @if (\App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'draft'))
                        @if (current_employee_can_route('offer-returns.edit'))
                        <a href="{{ route('offer-returns.edit', $offerReturn) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @endif
                        @if (current_employee_can_route('offer-returns.cancel'))
                        <form method="POST" action="{{ route('offer-returns.cancel', $offerReturn) }}" data-confirm="إلغاء هذا المرتجع؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @elseif (($canEditPosted ?? false))
                        @if (current_employee_can_route('offer-returns.edit'))
                        <a href="{{ route('offer-returns.edit', $offerReturn) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15" title="تصحيح تاريخ المرتجع وملاحظاته وأسباب قطعه، وإعادة بناء قيده">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل المرتجع المرحّل
                        </a>
                        @endif
                    @endif

                    @if ($offerReturn->journalEntry)
                        <a href="#journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                            القيد المحاسبي
                        </a>
                    @endif
                    <a href="{{ route('offer-returns.print', $offerReturn) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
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
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $offerReturn->lines->count() }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي التكلفة المرتجعة</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($totalCost, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="calendar-clock" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">تاريخ الترحيل</p>
                <p class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $offerReturn->posted_at?->format('Y/m/d h:i A') ?? '—' }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="package" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">القطع المرتجعة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $offerReturn->lines->count() }} قطعة)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">رقم السند</th>
                        <th class="px-5 py-3.5">التكلفة</th>
                        <th class="px-5 py-3.5">السبب</th>
                        <th class="px-5 py-3.5">حالة القطعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($offerReturn->lines as $line)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            @if ($line->line_type === 'weight_pool')
                                @php($original = $line->offerVoucherLine)
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
                                        <i data-lucide="scale" class="h-3 w-3"></i> ذهب بالوزن
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $original?->category?->name ?? '—' }}{{ $original?->category?->karat ? ' (عيار '.$original->category->karat.')' : '' }}</p>
                                    <p class="text-[11px] text-slate-400">{{ number_format((float) $line->weight_g_returned, 3) }} جم مرتجعة</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($original?->offerVoucher)
                                        <a href="{{ route('offer-vouchers.show', $original->offerVoucher) }}" class="font-mono text-xs font-bold text-[#7F1D2D] hover:underline">{{ $original->offerVoucher->voucher_no }}</a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($weightLineCost($line), 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $line->reason ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-500">—</span>
                                </td>
                            @else
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">{{ $line->jewelryItem->item_code }}</a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $line->jewelryItem->name ?: $line->jewelryItem->category->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $line->jewelryItem->category->name }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($line->offerVoucherLine?->offerVoucher)
                                        <a href="{{ route('offer-vouchers.show', $line->offerVoucherLine->offerVoucher) }}" class="font-mono text-xs font-bold text-[#7F1D2D] hover:underline">{{ $line->offerVoucherLine->offerVoucher->voucher_no }}</a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->jewelryItem->cost, 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $line->reason ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($offerReturn->journalEntry)
        <section id="journal-entry" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">القيد المحاسبي {{ $offerReturn->journalEntry->entry_no }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الحساب</th>
                            <th class="px-5 py-3">مدين</th>
                            <th class="px-5 py-3">دائن</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($offerReturn->journalEntry->lines as $jl)
                            <tr>
                                <td class="px-5 py-2.5 text-slate-700">{{ $jl->account->code }} — {{ $jl->account->name_ar }}</td>
                                <td class="px-5 py-2.5 font-semibold text-slate-700">{{ $jl->debit > 0 ? number_format($jl->debit, 2) : '—' }}</td>
                                <td class="px-5 py-2.5 font-semibold text-slate-700">{{ $jl->credit > 0 ? number_format($jl->credit, 2) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
