@extends('layouts.app')

@section('title', 'مرتجع جملة جديد — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-bulk-return-create-header", "title": "المورد والتاريخ", "description": "المورد وتاريخ المرتجع كلاهما إلزامي (التاريخ يبدأ بتاريخ اليوم). الملاحظات اختيارية. اختيار المورد يعرض قطعه المتوفرة بالمعرض."},
    {"id": "exhibition-bulk-return-create-products", "title": "قطع المورد المتوفرة", "description": "إلزامي: علّم قطعة واحدة على الأقل. تظهر هنا فقط قطع المورد المتوفرة بالمعرض بعد اختياره."},
    {"id": "exhibition-bulk-return-create-actions", "title": "حفظ المرتجع", "description": "يعرض عدد القطع المختارة، ويبقى زر الحفظ معطلًا حتى تعلّم قطعة واحدة على الأقل. بعد الحفظ تُسحب القطع من المعرض وتُعتبر مرتجعة للمورد."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[1200px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.bulk-returns.index', $exhibition),
        'title' => 'مرتجع جملة جديد',
    ])

    @if ($errors->any() || session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            @if (session('error'))
                {{ session('error') }}
            @else
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.bulk-returns.store', $exhibition) }}" id="bulkReturnForm">
        @csrf
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-1">
                <section data-onboarding-id="exhibition-bulk-return-create-header" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <x-search-select name="exhibition_supplier_id" id="supplier-select" label="المورد *" :required="true"
                            :options="$suppliers->map(fn ($supplier) => ['id' => $supplier->id, 'label' => $supplier->name])"
                            placeholder="اختر موردًا..." searchPlaceholder="ابحث..." />
                    </div>
                    <div class="mb-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ المرتجع <span class="text-red-500">*</span></label>
                        <input type="date" name="return_date" value="{{ now()->format('Y-m-d') }}" required class="{{ $field }}">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                        <textarea name="notes" rows="3" class="{{ $field }}"></textarea>
                    </div>
                </section>

                <section data-onboarding-id="exhibition-bulk-return-create-actions" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">القطع المختارة</span>
                        <span class="font-extrabold text-slate-800" id="selected-count">0</span>
                    </div>
                    <button type="submit" id="submit-btn" disabled class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ المرتجع
                    </button>
                </section>
            </div>

            <section data-onboarding-id="exhibition-bulk-return-create-products" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    <h2 class="text-sm font-bold text-slate-800">قطع المورد المتوفرة</h2>
                </div>
                <div id="products-box" class="px-5 py-16 text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="truck" class="h-7 w-7"></i></span>
                    <h3 class="mt-4 font-bold text-slate-700">اختر موردًا أولًا</h3>
                    <p class="mt-1 text-xs text-slate-400">هنا بتشوف كل قطعه المتوفرة بالمعرض.</p>
                </div>
            </section>
        </div>
    </form>
</div>

<script>
(function () {
    var supplierSelect = document.getElementById('supplier-select');
    var productsBox = document.getElementById('products-box');
    var submitBtn = document.getElementById('submit-btn');
    var selectedCountEl = document.getElementById('selected-count');
    var availableProductsUrl = '{{ route('exhibitions.bulk-returns.available-products', $exhibition) }}';

    function updateCount() {
        var checked = productsBox.querySelectorAll('input[type="checkbox"]:checked').length;
        selectedCountEl.textContent = checked;
        submitBtn.disabled = checked === 0;
    }

    function loadProducts() {
        var supplierId = supplierSelect.value;
        if (!supplierId) {
            productsBox.innerHTML = '<div class="px-5 py-16 text-center"><span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="truck" class="h-7 w-7"></i></span><h3 class="mt-4 font-bold text-slate-700">اختر موردًا أولًا</h3></div>';
            submitBtn.disabled = true;
            if (window.lucide) window.lucide.createIcons();
            return;
        }

        var url = new URL(availableProductsUrl, window.location.origin);
        url.searchParams.set('exhibition_supplier_id', supplierId);

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (products) {
                if (!products.length) {
                    productsBox.innerHTML = '<div class="px-5 py-16 text-center"><span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="package-x" class="h-7 w-7"></i></span><h3 class="mt-4 font-bold text-slate-700">لا توجد قطع متوفرة لهذا المورد</h3></div>';
                    if (window.lucide) window.lucide.createIcons();
                    updateCount();
                    return;
                }

                var rows = products.map(function (p) {
                    return '<label class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm transition hover:bg-slate-50">' +
                        '<input type="checkbox" name="exhibition_product_ids[]" value="' + p.id + '" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">' +
                        '<span class="font-mono text-xs font-bold text-[#7F1D2D]">' + p.item_code + '</span>' +
                        '<span class="flex-1 font-bold text-slate-700">' + p.name + '</span>' +
                        '<span class="text-xs text-slate-500">' + (p.karat ? p.karat + ' عيار' : '') + '</span>' +
                        '<span class="text-xs font-bold text-slate-700">' + Number(p.cost_price).toFixed(2) + '</span>' +
                        '</label>';
                }).join('');
                productsBox.innerHTML = '<div>' + rows + '</div>';
                productsBox.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                    cb.addEventListener('change', updateCount);
                });
                updateCount();
            });
    }

    supplierSelect.addEventListener('change', loadProducts);
})();
</script>
@endsection
