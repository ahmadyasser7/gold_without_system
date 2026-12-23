@extends('layouts.app')

@section('title', $voucher->voucher_no.' — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-voucher-show-header", "title": "رأس السند", "description": "نوع السند ورقمه وتاريخه ومن أنشأه. زرّا الطباعة يطبعان السند بالشكل العادي أو المصوّر (بصور القطع)."},
    {"id": "exhibition-voucher-show-summary", "title": "ملخص السند", "description": "عدد القطع وإجمالي الوزن والتكلفة وسعر المعرض والقيمة المصرّحة (المستخدمة في خطابات الجمارك والمباحث فقط)."},
    {"id": "exhibition-voucher-show-lines", "title": "قطع السند", "description": "كل قطعة بصورتها وكودها ومصدرها (مخزون أو خارجية) وأوزانها وأسعارها، وعمود \"الحالة الآن\" يبيّن وضعها الحالي بالمعرض."}
]
</script>
@endpush
@php
    $lines = $voucher->lines;
    $products = $lines->map->exhibitionProduct;
    $qty = fn ($p) => $voucher->isTransfer() ? max(1, (int) $p->quantity) : 1;
    $totalCount = $products->sum($qty);
    $totalWeight = $products->sum(fn ($p) => (float) $p->weight_g * $qty($p));
    $totalCost = $products->sum(fn ($p) => (float) $p->cost_price * $qty($p));
    $totalPrice = $lines->sum(fn ($l) => (float) $l->exhibition_price * $qty($l->exhibitionProduct));
    $totalDeclared = $lines->sum(fn ($l) => (float) $l->declared_value * $qty($l->exhibitionProduct));
@endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-voucher-show-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.vouchers.index', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">{{ $voucher->typeLabel() }} <span class="font-mono text-base">{{ $voucher->voucher_no }}</span></h1>
                <p class="text-xs text-slate-400">{{ $exhibition->name }} — {{ $voucher->voucher_date->format('Y/m/d') }} — أنشأه {{ $voucher->createdBy?->name ?? '—' }} — {{ $voucher->originLabel() }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                طباعة سند عادي
            </a>
            <a href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher, 'style' => 'illustrated']) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="image" class="h-3.5 w-3.5"></i>
                طباعة سند مصوّر
            </a>
            <button type="button" data-open-print-snapshots class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                سجل النسخ المعتمدة
            </button>
        </div>
    </div>

    @include('exhibitions.transfer-vouchers._print-snapshots-modal')

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5" data-onboarding-id="exhibition-voucher-show-summary">
        @foreach ([['عدد القطع', number_format($totalCount)], ['إجمالي الوزن (جم)', number_format($totalWeight, 3)], ['إجمالي التكلفة', number_format($totalCost, 2)], ['إجمالي سعر المعرض', number_format($totalPrice, 2)], ['إجمالي القيمة المصرّحة', number_format($totalDeclared, 2)]] as [$label, $value])
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if ($voucher->notes)
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 text-sm text-slate-600 shadow-sm"><span class="font-bold text-slate-700">ملاحظات:</span> {{ $voucher->notes }}</div>
    @endif

    <section data-onboarding-id="exhibition-voucher-show-lines" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">الصورة</th>
                        <th class="px-4 py-3.5">كود القطعة</th>
                        <th class="px-4 py-3.5">الاسم</th>
                        <th class="px-4 py-3.5">المصدر</th>
                        <th class="px-4 py-3.5">العيار</th>
                        <th class="px-4 py-3.5">الوزن</th>
                        <th class="px-4 py-3.5">الكمية</th>
                        <th class="px-4 py-3.5">التكلفة</th>
                        <th class="px-4 py-3.5">سعر المعرض</th>
                        <th class="px-4 py-3.5">القيمة المصرّحة</th>
                        <th class="px-4 py-3.5">الحالة الآن</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($lines as $line)
                        @php $p = $line->exhibitionProduct; @endphp
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-4 py-3.5">
                                @php $thumb = $p->images->first(); @endphp
                                @if ($thumb)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($thumb->path) }}" alt="" class="h-12 w-12 rounded-lg border border-slate-200 object-cover">
                                @else
                                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 text-[10px] text-slate-400">بدون</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $p->item_code }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-700">{{ $p->name }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $p->source_type === 'inventory' ? 'المخزون' : 'خارجية — '.($p->exhibitionSupplier?->name ?? '—') }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $p->karat ?: '—' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $p->weight_g !== null ? number_format((float) $p->weight_g, 3) : '—' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $qty($p) }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ number_format((float) $p->cost_price, 2) }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-800">{{ number_format((float) $line->exhibition_price, 2) }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $line->declared_value !== null ? number_format((float) $line->declared_value, 2) : '—' }}</td>
                            <td class="px-4 py-3.5"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">{{ $p->statusLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
