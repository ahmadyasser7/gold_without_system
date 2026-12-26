@extends('layouts.app')

@section('title', 'قطع معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-products-header", "title": "قطع معرض", "description": "كل القطع المنقولة لهذا المعرض. من هنا تنقل قطعًا من المخزون الرئيسي أو تضيف قطعة خارجية (من مورد فردي، بدون فاتورة رسمية)."},
    {"id": "exhibition-products-stats", "title": "ملخص القطع", "description": "إجمالي عدد القطع بالمعرض، كم منها متوفرة للبيع، وكم نفدت كميتها بالكامل."},
    {"id": "exhibition-products-filters", "title": "البحث والفلترة", "description": "ابحث بكود أو اسم القطعة، وضيّق النتائج بمصدرها (من المخزون أو خارجية) أو حالتها."},
    {"id": "exhibition-products-table", "title": "قائمة القطع", "description": "كل قطعة مع مصدرها وسعر المعرض والكمية المتبقية وحالتها. من هنا تسجّل أوزان الأحجار الكريمة (تُستخدم بالخطابات)، أو تسحب قطعة متوفرة بالكامل من المعرض."}
]
</script>
@endpush
@php
    $statusStyles = [
        'available' => ['class' => 'bg-emerald-50 text-[#16856B]'],
        'reserved' => ['class' => 'bg-sky-50 text-sky-700'],
        'sold_out' => ['class' => 'bg-slate-100 text-slate-500'],
        'returned' => ['class' => 'bg-amber-50 text-amber-700'],
        'damaged' => ['class' => 'bg-red-50 text-red-700'],
        'lost' => ['class' => 'bg-red-50 text-red-700'],
        'archived' => ['class' => 'bg-slate-100 text-slate-400'],
    ];
@endphp

<div class="mx-auto max-w-[1500px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-products-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">المنتجات والسندات — {{ $exhibition->name }}</h1>
                <p class="text-xs text-slate-400">{{ $exhibition->code }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('exhibitions.vouchers.return.create', $exhibition) }}" data-open-return-modal class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                سند مرتجع جديد
            </a>
            @if ($exhibition->status !== 'closed')
                <a href="{{ route('exhibitions.vouchers.transfer.create', $exhibition) }}" data-open-voucher-modal class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    سند جديد
                </a>
            @endif
        </div>
    </div>

    @include('exhibitions.transfer-vouchers._tabs')

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-onboarding-id="exhibition-products-stats">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي القطع</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">متوفرة</p>
            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['available']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">نفدت كميتها</p>
            <p class="mt-1 text-lg font-extrabold text-slate-500">{{ number_format($summary['sold_out']) }}</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/60 px-5 py-3" data-onboarding-id="exhibition-products-filters">
            <input type="text" name="search" value="{{ $search }}" placeholder="ابحث بالكود أو الاسم..." class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs outline-none transition focus:border-[#A8B0BB]">
            <x-search-select name="source_type" label="المصدر" :selected="$sourceType"
                :options="[
                    ['id' => 'all', 'label' => 'كل المصادر'],
                    ['id' => 'inventory', 'label' => 'من المخزون'],
                    ['id' => 'external', 'label' => 'خارجية'],
                ]"
                searchPlaceholder="ابحث..." />
            <x-search-select name="status" label="الحالة" :selected="$status"
                :options="collect(\App\Models\ExhibitionProduct::STATUS_LABELS)->map(fn ($label, $key) => ['id' => $key, 'label' => $label])->prepend(['id' => 'all', 'label' => 'كل الحالات'])"
                searchPlaceholder="ابحث..." />
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                تطبيق
            </button>
        </form>

        <div class="overflow-x-auto" data-onboarding-id="exhibition-products-table">
            <table class="w-full min-w-[980px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">المصدر</th>
                        <th class="px-5 py-3.5">السند</th>
                        <th class="px-5 py-3.5">سعر المعرض</th>
                        <th class="px-5 py-3.5">الكمية / المتبقي</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D]">{{ $product->item_code }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $product->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $product->category->name }}{{ $product->karat ? ' — '.$product->karat.' عيار' : '' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                @if ($product->source_type === 'inventory')
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600"><i data-lucide="warehouse" class="h-3 w-3"></i> من المخزون</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-violet-50 px-2 py-1 text-[11px] font-bold text-violet-700"><i data-lucide="truck" class="h-3 w-3"></i> {{ $product->exhibitionSupplier->name ?? 'خارجية' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-[11px] text-slate-600">
                                @if ($product->transferVoucher)
                                    <a href="{{ route('exhibitions.vouchers.show', [$exhibition, $product->transferVoucher]) }}" class="block font-mono font-bold text-[#7F1D2D] hover:underline">{{ $product->transferVoucher->voucher_no }}</a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                                @foreach ($product->voucherItems->filter(fn ($i) => $i->voucher && $i->voucher->voucher_type !== 'transfer') as $item)
                                    <a href="{{ route('exhibitions.vouchers.show', [$exhibition, $item->voucher]) }}" class="mt-0.5 block font-mono text-[10px] {{ $item->voucher->isReturn() ? 'text-amber-700' : 'text-sky-700' }} hover:underline">{{ $item->voucher->voucher_no }}</a>
                                @endforeach
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($product->exhibition_price, 2) }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $product->remaining_quantity }} / {{ $product->quantity }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusStyles[$product->status]['class'] ?? 'bg-slate-100 text-slate-500' }}">{{ $product->statusLabel() }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-1">
                                    @if ($exhibition->status !== 'closed' && $product->status !== 'archived')
                                        <button type="button" title="تعديل السعر" data-open-price-edit
                                            data-update-url="{{ route('exhibitions.products.price.update', [$exhibition, $product]) }}"
                                            data-product-code="{{ $product->item_code }}"
                                            data-product-name="{{ $product->name }}"
                                            data-current-price="{{ $product->exhibition_price }}"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </button>
                                    @endif
                                    <button type="button" title="سجل تعديلات السعر" data-open-price-log
                                        data-logs-url="{{ route('exhibitions.products.price.logs', [$exhibition, $product]) }}"
                                        data-product-code="{{ $product->item_code }}"
                                        data-product-name="{{ $product->name }}"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100">
                                        <i data-lucide="history" class="h-4 w-4"></i>
                                    </button>
                                    <a href="{{ route('exhibitions.products.edit-stones', [$exhibition, $product]) }}" title="أوزان الأحجار (للخطابات)" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100">
                                        <i data-lucide="gem" class="h-4 w-4"></i>
                                    </a>
                                    @if ($product->status === 'available' && $product->sold_quantity === 0 && $product->returned_quantity === 0)
                                        <form method="POST" action="{{ route('exhibitions.products.pull-back', [$exhibition, $product]) }}" data-confirm="سحب هذي القطعة من المعرض؟">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="سحب من المعرض" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-600">
                                                <i data-lucide="undo-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="gem" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد قطع بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">انقل قطعًا من المخزون أو أضف قطعًا خارجية.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $products->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>
@include('exhibitions.transfer-vouchers._type-modal')
@include('exhibitions.products._price-modals')
@endsection
