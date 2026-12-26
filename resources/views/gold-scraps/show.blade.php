@extends('layouts.app')

@section('title', 'إتلاف ذهب '.$scrap->scrap_no)

@section('content')
<div class="mx-auto max-w-[900px] space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('gold-scraps.index') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div class="flex-1">
            <h1 class="text-lg font-extrabold text-slate-800">{{ $scrap->scrap_no }}</h1>
            <p class="text-xs text-slate-400">
                التاريخ: {{ $scrap->scrap_date->format('Y-m-d') }} — المستودع: {{ $scrap->warehouse->name ?? '—' }}
                @if ($scrap->createdByEmployee) — بواسطة: {{ $scrap->createdByEmployee->name }} @endif
            </p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ (float) $scrap->manufacturing_fee > 0 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">من {{ $scrap->sourceCategory->name ?? '—' }} (عيار {{ $scrap->source_karat }})</p>
            <p class="mt-1 text-xl font-extrabold text-slate-800 tabular-nums">{{ number_format((float) $scrap->source_weight_g, 3) }} <span class="text-xs font-semibold text-slate-400">جم</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إلى {{ $scrap->targetCategory->name ?? '—' }} (عيار 24)</p>
            <p class="mt-1 text-xl font-extrabold text-[#16856B] tabular-nums">{{ number_format((float) $scrap->target_weight_g, 3) }} <span class="text-xs font-semibold text-slate-400">جم</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">فرق العيار</p>
            <p class="mt-1 text-xl font-extrabold text-red-600 tabular-nums">{{ number_format((float) $scrap->karat_diff_g, 3) }} <span class="text-xs font-semibold text-slate-400">جم</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">التكلفة المنقولة</p>
            <p class="mt-1 text-xl font-extrabold text-slate-800 tabular-nums">{{ number_format((float) $scrap->cost_amount, 2) }}</p>
        </div>
        @if ((float) $scrap->manufacturing_fee > 0)
            <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">المصنعية (أُضيفت لتكلفة 24)</p>
                <p class="mt-1 text-xl font-extrabold text-amber-700 tabular-nums">{{ number_format((float) $scrap->manufacturing_fee, 2) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">تكلفة عيار 24 الجديدة</p>
                <p class="mt-1 text-xl font-extrabold text-slate-800 tabular-nums">{{ number_format((float) $scrap->cost_amount + (float) $scrap->manufacturing_fee, 2) }}</p>
            </div>
        @endif
    </section>

    @if ((float) $scrap->manufacturing_fee > 0)
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
            <span class="font-bold text-slate-700">ترحيل المصنعية: </span>
            @if ($scrap->fee_payment_type === 'cash' && $scrap->feePaymentVoucher)
                سند صرف
                <a href="{{ route('accounting.payment-vouchers.show', $scrap->feePaymentVoucher) }}" class="font-bold text-[#7F1D2D] hover:underline">{{ $scrap->feePaymentVoucher->voucher_no }}</a>
                (مدين مخزون الذهب / دائن الصندوق أو البنك)
            @elseif ($scrap->fee_payment_type === 'supplier')
                آجل على المورد <span class="font-bold text-slate-800">{{ $scrap->feeSupplier->name ?? '—' }}</span>
                (مدين مخزون الذهب / دائن المورد)
                @if ($scrap->fee_journal_entry_id)
                    — <a href="{{ route('accounting.journal-entries.show', $scrap->fee_journal_entry_id) }}" class="font-bold text-[#7F1D2D] hover:underline">القيد</a>
                @endif
            @else
                مُضافة لتكلفة عيار 24 بدون قيد (عملية قبل تفعيل ترحيل المصنعية).
            @endif
        </div>
    @endif

    @if ($scrap->notes)
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
            <span class="font-bold text-slate-700">ملاحظات: </span>{{ $scrap->notes }}
        </div>
    @endif
</div>
@endsection
