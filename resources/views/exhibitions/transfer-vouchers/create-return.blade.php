@extends('layouts.app')

@php
    $isStocktake = $mode === 'stocktake';
    $isExternal = $source === 'external';
    $pageTitle = $isStocktake
        ? ($isExternal ? 'سند جرد بعد المعرض — قطع خارجية' : 'سند جرد بعد المعرض — مخزون')
        : ($isExternal ? 'سند مرتجع للمورد' : 'سند مرتجع للمخزون');
    $sectionTitle = $isStocktake ? 'القطع المتبقية بالمعرض' : ($isExternal ? 'قطع المورد الموجودة بالمعرض' : 'القطع المراد إرجاعها للمخزون');
    $sectionHint = $isStocktake
        ? 'تظهر القطع الموجودة بالمعرض حاليًا وغير المجرودة سابقًا. الجرد لا يحرّك القطع — تبقى داخل المعرض.'
        : ($isExternal ? 'تظهر قطع المورد المختار الموجودة بالمعرض من كل سنداته.' : 'تظهر قطع المخزون الموجودة بالمعرض وغير المباعة فقط.');
    $submitLabel = $isStocktake ? 'حفظ سند الجرد' : 'حفظ سند المرتجع';
    $formRoute = $isStocktake ? route('exhibitions.vouchers.stocktake.store', $exhibition) : route('exhibitions.vouchers.return.store', $exhibition);
@endphp

@section('title', $pageTitle.' — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-voucher-return-products", "title": "{{ $sectionTitle }}", "description": "إلزامي: علّم قطعة واحدة على الأقل. تظهر هنا القطع الموجودة فعليًا بالمعرض فقط، ويمكنك البحث بالكود أو الاسم أو تعليم الكل دفعة واحدة."},
    {"id": "exhibition-voucher-return-info", "title": "بيانات السند", "description": "رقم السند تلقائي. التاريخ إلزامي، والملاحظات اختيارية."},
    {"id": "exhibition-voucher-return-summary", "title": "ملخص السند", "description": "يتحدّث فورًا مع تعليم القطع: عددها وإجمالي وزنها وتكلفتها وسعر المعرض لها."},
    {"id": "exhibition-voucher-return-submit", "title": "{{ $submitLabel }}", "description": "{{ $isStocktake ? 'بعد الحفظ تُثبَّت القطع المعلّمة كمتبقية بالمعرض دون أي حركة مخزون.' : ($isExternal ? 'بعد الحفظ تُسحب القطع المعلّمة من المعرض وتُسجَّل مُرجعة للمورد.' : 'بعد الحفظ تُسحب القطع المعلّمة من المعرض وتعود للمخزون الرئيسي.') }}"}
]
</script>
@endpush
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-300 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $needsSupplier = ! $isStocktake && $isExternal;
@endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.vouchers.index', $exhibition),
        'title' => $pageTitle.' — '.$exhibition->name,
    ])

    @if (session('error'))
        <div class="mb-4 flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    @if ($needsSupplier)
        <form method="GET" action="{{ route('exhibitions.vouchers.return.create', $exhibition) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <input type="hidden" name="source" value="external">
            <div class="min-w-[240px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المورد الذي ستُرجَع له القطع</label>
                <select name="supplier" class="{{ $field }}" onchange="this.form.submit()">
                    <option value="">— اختر المورد —</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected($supplierId === $supplier->id)>{{ $supplier->name }} ({{ $supplier->present_count }} قطعة بالمعرض)</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-xs font-bold text-white">عرض</button></noscript>
        </form>
    @endif

    @if ($isStocktake && $countedBefore > 0)
        <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800">{{ $countedBefore }} قطعة جُردت سابقًا بسندات جرد أخرى ولا تظهر هنا.</div>
    @endif

    <form method="POST" action="{{ $formRoute }}">
        @csrf
        <input type="hidden" name="source_kind" value="{{ $source }}">
        @if ($needsSupplier && $supplierId)
            <input type="hidden" name="exhibition_supplier_id" value="{{ $supplierId }}">
        @endif
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div data-onboarding-id="exhibition-voucher-return-products" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">{{ $sectionTitle }}</h2>
                        <p class="text-[11px] text-slate-400">{{ $sectionHint }}</p>
                    </div>
                    <input type="text" id="return-search" placeholder="بحث بالكود أو الاسم..." class="{{ $field }} max-w-[240px]">
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="w-10 px-4 py-3"><input type="checkbox" id="select-all"></th>
                                <th class="px-4 py-3">الكود</th>
                                <th class="px-4 py-3">الاسم</th>
                                <th class="px-4 py-3">العيار</th>
                                <th class="px-4 py-3">الوزن</th>
                                <th class="px-4 py-3">التكلفة</th>
                                <th class="px-4 py-3">سعر المعرض</th>
                                @if ($isExternal)
                                    <th class="px-4 py-3">سند النقل</th>
                                    <th class="px-4 py-3">أصل القطعة</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($products as $product)
                                <tr data-row data-search="{{ mb_strtolower($product->item_code.' '.$product->name) }}">
                                    <td class="px-4 py-3"><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="row-check"
                                        data-weight="{{ (float) $product->weight_g }}" data-cost="{{ (float) $product->cost_price }}" data-price="{{ (float) $product->exhibition_price }}"
                                        @checked(in_array($product->id, old('product_ids', [])))></td>
                                    <td class="px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $product->item_code }}</td>
                                    <td class="px-4 py-3 font-bold text-slate-700">{{ $product->name }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ $product->karat ?: '—' }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ number_format((float) $product->weight_g, 3) }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ number_format((float) $product->cost_price, 2) }}</td>
                                    <td class="px-4 py-3 text-xs font-bold text-slate-700">{{ number_format((float) $product->exhibition_price, 2) }}</td>
                                    @if ($isExternal)
                                        <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $product->transferVoucher?->voucher_no ?? '—' }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-500">{{ $product->origin === 'saudi' ? 'من السعودية' : 'استُلمت بالمعرض' }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $isExternal ? 9 : 7 }}" class="px-5 py-10 text-center text-sm text-slate-400">
                                    @if ($needsSupplier && ! $supplierId)
                                        اختر المورد أولًا لتظهر قطعه الموجودة بالمعرض.
                                    @else
                                        لا توجد قطع موجودة بالمعرض لهذا السند.
                                    @endif
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="side-col space-y-4">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="mb-4 space-y-3" data-onboarding-id="exhibition-voucher-return-info">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم السند</label>
                            <input type="text" value="{{ $nextNumber }}" disabled class="{{ $field }} bg-slate-100 font-mono">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ</label>
                            <input type="date" name="voucher_date" value="{{ old('voucher_date', now()->toDateString()) }}" required class="{{ $field }}">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                            <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                    <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800"><i data-lucide="calculator" class="h-4 w-4 text-[#7F1D2D]"></i> الملخص</h2>
                    <div class="space-y-2 text-sm" data-onboarding-id="exhibition-voucher-return-summary">
                        <div class="flex justify-between"><span class="text-slate-500">عدد القطع</span><b id="s-count">0</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي الوزن (جم)</span><b id="s-weight">0.000</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي التكلفة</span><b id="s-cost">0.00</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي سعر المعرض</span><b id="s-price">0.00</b></div>
                    </div>
                </div>
                <button type="submit" data-onboarding-id="exhibition-voucher-return-submit" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)]">
                    <i data-lucide="{{ $isStocktake ? 'clipboard-check' : 'undo-2' }}" class="h-4 w-4"></i>
                    {{ $submitLabel }}
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var checks = Array.prototype.slice.call(document.querySelectorAll('.row-check'));
    function recalc() {
        var c = 0, w = 0, k = 0, p = 0;
        checks.forEach(function (el) {
            if (!el.checked) return;
            c++; w += parseFloat(el.dataset.weight) || 0; k += parseFloat(el.dataset.cost) || 0; p += parseFloat(el.dataset.price) || 0;
        });
        document.getElementById('s-count').textContent = c;
        document.getElementById('s-weight').textContent = w.toFixed(3);
        document.getElementById('s-cost').textContent = k.toFixed(2);
        document.getElementById('s-price').textContent = p.toFixed(2);
    }
    checks.forEach(function (el) { el.addEventListener('change', recalc); });
    var all = document.getElementById('select-all');
    if (all) all.addEventListener('change', function () {
        checks.forEach(function (el) { if (!el.closest('tr').classList.contains('hidden')) el.checked = all.checked; });
        recalc();
    });
    var search = document.getElementById('return-search');
    if (search) search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase();
        document.querySelectorAll('[data-row]').forEach(function (tr) {
            tr.classList.toggle('hidden', q !== '' && tr.dataset.search.indexOf(q) === -1);
        });
    });
    recalc();
})();
</script>
@endsection
