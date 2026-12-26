@extends('layouts.app')

@section('title', 'فاتورة بيع '.$exhibitionSale->sale_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-sale-show-hero", "title": "رأس الفاتورة", "description": "رقم الفاتورة وحالتها (مُرحّل / ملغى) والعميل وتاريخها. الطباعة متاحة دائمًا، وللفاتورة المُرحّلة يظهر \"إنشاء مرتجع\" لإرجاع قطع منها، و\"إلغاء\" الذي يعيد كل القطع لحالتها السابقة."},
    {"id": "exhibition-sale-show-summary", "title": "ملخص الفاتورة", "description": "عدد القطع المباعة، والإجمالي، والموظف الذي أنشأ الفاتورة."},
    {"id": "exhibition-sale-show-lines", "title": "بنود الفاتورة", "description": "كل قطعة بكودها وكميتها وسعر وحدتها وإجماليها، وعمود \"مُرجع\" يبيّن كم رُجّع منها من الكمية المباعة."},
    {"id": "exhibition-sale-show-returns", "title": "مرتجعات الفاتورة", "description": "يظهر فقط لو رُجّعت قطع من هذه الفاتورة. اضغط على أي مرتجع لفتح تفاصيله."}
]
</script>
@endpush
@php
    $statusPill = [
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$exhibitionSale->status];

    $productStatusBadge = [
        'available' => 'bg-emerald-50 text-[#16856B]',
        'sold_out' => 'bg-slate-100 text-slate-500',
        'returned' => 'bg-amber-50 text-amber-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section data-onboarding-id="exhibition-sale-show-hero" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibitions.sales.index', $exhibitionSale->exhibition) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                مبيعات المعرض
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $exhibitionSale->sale_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5"><i data-lucide="user" class="h-3.5 w-3.5"></i> {{ $exhibitionSale->partyName() }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i> {{ $exhibitionSale->created_at->format('Y/m/d h:i A') }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="building-2" class="h-3.5 w-3.5"></i> {{ $exhibitionSale->exhibition->name }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('exhibition-sales.print', $exhibitionSale) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
                    @if ($exhibitionSale->status === 'posted')
                        <a href="{{ route('exhibition-returns.create', $exhibitionSale) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                            إنشاء مرتجع
                        </a>
                        @if (current_employee_can_route('exhibition-sales.cancel'))
                        <form method="POST" action="{{ route('exhibition-sales.cancel', $exhibitionSale) }}" data-confirm="إلغاء الفاتورة سيرجّع كل القطع لحالتها السابقة. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @endif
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

    <section data-onboarding-id="exhibition-sale-show-summary" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="list" class="h-5 w-5"></i></span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $exhibitionSale->lines->sum('qty') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]"><i data-lucide="wallet" class="h-5 w-5"></i></span>
            <div>
                <p class="text-xs font-medium text-slate-500">الإجمالي</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($exhibitionSale->total, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="user" class="h-5 w-5"></i></span>
            <div>
                <p class="text-xs font-medium text-slate-500">أنشأها</p>
                <p class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $exhibitionSale->createdBy->name ?? '—' }}</p>
            </div>
        </div>
    </section>

    <section data-onboarding-id="exhibition-sale-show-lines" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
            <h2 class="text-sm font-bold text-slate-800">بنود الفاتورة</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">الكمية</th>
                        <th class="px-5 py-3.5">سعر الوحدة</th>
                        <th class="px-5 py-3.5">الإجمالي</th>
                        <th class="px-5 py-3.5">مُرجع</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($exhibitionSale->lines as $line)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5"><span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D]">{{ $line->exhibitionProduct->item_code }}</span></td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $line->exhibitionProduct->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $line->exhibitionProduct->category->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $line->qty }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->unit_price, 2) }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->line_total, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $line->returnedQty() }} / {{ $line->qty }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($exhibitionSale->returns->isNotEmpty())
        <section data-onboarding-id="exhibition-sale-show-returns" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="undo-2" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">مرتجعات هذه الفاتورة</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($exhibitionSale->returns as $ret)
                    <a href="{{ route('exhibition-returns.show', $ret) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                        <span class="font-mono text-xs font-bold text-slate-700">{{ $ret->return_no }}</span>
                        <span class="text-xs text-slate-500">{{ $ret->refundMethodLabel() }}</span>
                        <span class="text-xs text-slate-400">{{ $ret->created_at->format('Y/m/d h:i A') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
