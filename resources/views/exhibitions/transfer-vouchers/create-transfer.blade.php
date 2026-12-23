@extends('layouts.app')

@section('title', 'سند نقل قطع — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-voucher-transfer-inventory", "title": "قطع المخزون الرئيسي", "description": "إلزامي: أضف قطعة واحدة على الأقل من المخزون، ولكل قطعة سعر معرض إلزامي (يدوي أو بالوزن أو تكلفة + هامش أو سعر الكرت). يمكنك أيضًا استيراد القطع دفعة واحدة من ملف Excel بعد تنزيل النموذج."},
    {"id": "exhibition-voucher-transfer-external", "title": "القطع الخارجية", "description": "إلزامي: أضف قطعة واحدة على الأقل بزر \"إضافة قطعة خارجية\". لكل قطعة يلزم: المورد والصنف والاسم وسعر المعرض والكمية. الباقي اختياري: العيار، الأوزان، التكلفة، القيمة المصرّحة، وحتى 5 صور للقطعة. تحتاج موردًا جديدًا؟ استخدم \"+ مورد جديد\"."},
    {"id": "exhibition-voucher-transfer-info", "title": "بيانات السند", "description": "رقم السند تلقائي. التاريخ إلزامي، والملاحظات اختيارية. في سند المخزون تحدد أيضًا القيمة المصرّحة للقطع (لخطابات الجمارك والمباحث فقط): بدون قيمة، أو تساوي سعر المعرض، أو نسبة منه."},
    {"id": "exhibition-voucher-transfer-summary", "title": "ملخص السند", "description": "يعرض عدد القطع وإجمالي الوزن والتكلفة وسعر المعرض والربح المتوقع، ويحذّرك لو سعر أي قطعة أقل من تكلفتها."},
    {"id": "exhibition-voucher-transfer-submit", "title": "حفظ سند النقل", "description": "الحفظ ينقل القطع فعليًا إلى المعرض ويسجّلها بالسند. أي خطأ في أي قطعة يلغي السند كله ولا يُحفظ شيء."}
]
</script>
@endpush
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-300 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $small = 'w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 outline-none focus:border-[#A8B0BB]';
@endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.vouchers.index', $exhibition),
        'title' => ($source === 'inventory' ? 'سند نقل من المخزون' : 'سند نقل قطع خارجية').' — '.$exhibition->name,
    ])

    @if (session('error'))
        <div class="mb-4 flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('exhibitions.vouchers.transfer.store', $exhibition) }}" id="voucher-form" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="source_kind" value="{{ $source }}">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-5">
                @if ($source === 'inventory')
                <div data-onboarding-id="exhibition-voucher-transfer-inventory" class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">قطع من المخزون الرئيسي</h2>
                            <p class="text-[11px] text-slate-400">ابحث عن القطع المتوفرة وسعّرها (يدوي، بالوزن، تكلفة + هامش، أو سعر الكرت)</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/40 px-4 py-3">
                        <span class="text-xs font-bold text-slate-600">استيراد من Excel:</span>
                        <a href="{{ route('exhibitions.vouchers.inventory-import.template', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-600 hover:bg-slate-50">تنزيل النموذج</a>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#681825]">
                            رفع ملف وإضافة القطع
                            <input type="file" id="inventory-import-file" accept=".xlsx,.xls" class="hidden">
                        </label>
                        <span id="inventory-import-status" class="text-[11px] text-slate-500"></span>
                    </div>
                    <div id="inventory-import-errors" class="hidden border-b border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800"></div>
                    @include('partials._sale-item-picker')
                </div>

                @endif

                @if ($source === 'external')
                <div data-onboarding-id="exhibition-voucher-transfer-external" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="package-plus" class="h-4 w-4"></i></span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-800">قطع خارجية</h2>
                                <p class="text-[11px] text-slate-400">قطع من موردي المعرض غير موجودة بمخزونك</p>
                            </div>
                        </div>
                        <button type="button" id="add-supplier" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">+ مورد جديد</button>
                        <button type="button" id="open-external-import" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                            <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i> استيراد من Excel
                        </button>
                        <button type="button" id="add-external" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white hover:bg-[#681825]">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i> إضافة قطعة خارجية
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1300px] text-sm">
                            <thead class="bg-slate-50/80 text-right text-[11px] font-bold text-slate-500">
                                <tr>
                                    <th class="px-3 py-3">المورد</th><th class="px-3 py-3">الصنف</th><th class="px-3 py-3">الاسم</th>
                                    <th class="px-3 py-3">العيار</th><th class="px-3 py-3">الوزن</th><th class="px-3 py-3">ألماس</th><th class="px-3 py-3">ملون</th><th class="px-3 py-3">كبير</th>
                                    <th class="px-3 py-3">التكلفة</th><th class="px-3 py-3">سعر المعرض</th><th class="px-3 py-3">القيمة المصرّحة @include('partials._help-tip', ['text' => 'القيمة اللي تُذكر عن القطعة في خطابات الجمارك والمباحث عند إخراجها للمعرض. تختلف عن سعر البيع، ولا تدخل في فواتير البيع ولا في المحاسبة. لو ما تسوي خطابات جمارك اتركها فاضية.'])</th><th class="px-3 py-3">الكمية</th><th class="px-3 py-3">صور القطعة</th><th class="px-3 py-3"></th>
                                </tr>
                            </thead>
                            <tbody id="external-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                        <p id="external-empty" class="px-5 py-6 text-center text-xs text-slate-400">لا توجد قطع خارجية مضافة.</p>
                    </div>
                </div>
                @endif
            </div>

            <div class="side-col space-y-4">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="mb-4 space-y-3" data-onboarding-id="exhibition-voucher-transfer-info">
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
                        @if ($source === 'external')
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">أصل القطع <span class="text-red-500">*</span> @include('partials._help-tip', ['text' => 'من السعودية: قطع أخذتها معك من عميل أو مورد بالسعودية للمعرض، وتُحسب بأرقام السعودية وخطابات الجمارك. استُلمت بالمعرض: قطع استلمتها من مورد بدولة المعرض، ولا تدخل أرقام السعودية ولا الجمارك.'])</label>
                            <select name="origin" class="{{ $field }}">
                                <option value="exhibition" @selected(old('origin', 'exhibition') === 'exhibition')>استُلمت بالمعرض</option>
                                <option value="saudi" @selected(old('origin') === 'saudi')>من السعودية</option>
                            </select>
                        </div>
                        @endif
                        @if ($source === 'inventory')
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة المصرّحة لقطع المخزون @include('partials._help-tip', ['text' => 'القيمة اللي تُذكر عن القطعة في خطابات الجمارك والمباحث عند إخراجها للمعرض. تختلف عن سعر البيع، ولا تدخل في فواتير البيع ولا في المحاسبة. لو ما تسوي خطابات جمارك اتركها فاضية.'])</label>
                            <select name="declared_mode" id="declared-mode" class="{{ $field }}">
                                <option value="keep">بدون قيمة مصرّحة</option>
                                <option value="match_price">تساوي سعر المعرض</option>
                                <option value="percent_of_price">نسبة من سعر المعرض</option>
                            </select>
                            <input type="number" step="0.01" min="0" max="100" name="declared_percent" id="declared-percent" value="100" placeholder="النسبة %" class="{{ $field }} mt-2 hidden">
                        </div>
                        @endif
                    </div>

                    <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800"><i data-lucide="calculator" class="h-4 w-4 text-[#7F1D2D]"></i> ملخص السند</h2>
                    <div class="space-y-2 text-sm" data-onboarding-id="exhibition-voucher-transfer-summary">
                        <div class="flex justify-between"><span class="text-slate-500">عدد القطع</span><b id="s-count">0</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي الوزن (جم)</span><b id="s-weight">0.000</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي التكلفة</span><b id="s-cost">0.00</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">إجمالي سعر المعرض</span><b id="s-price">0.00</b></div>
                        <div class="flex justify-between"><span class="text-slate-500">الربح المتوقع</span><b id="s-profit">0.00</b></div>
                        <p id="s-warn" class="hidden text-[11px] font-bold text-red-600">تنبيه: توجد قطع سعرها أقل من تكلفتها.</p>
                    </div>
                </div>
                <button type="submit" data-onboarding-id="exhibition-voucher-transfer-submit" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)]">
                    <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
                    حفظ سند النقل
                </button>
                <p class="flex items-start gap-1.5 text-[11px] leading-5 text-slate-400"><i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>الحفظ ينقل القطع فعليًا للمعرض ويسجّلها بالسند. أي خطأ بأي قطعة يلغي السند كله.</p>
            </div>
        </div>
    </form>
</div>

@if ($source === 'external')
<template id="external-row-template">
    <tr data-ext-row>
        <td class="px-2 py-2 min-w-[150px]">
            <select data-f="exhibition_supplier_id" required class="{{ $small }}">
                <option value="">اختر المورد</option>
                @foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach
            </select>
        </td>
        <td class="px-2 py-2 min-w-[130px]">
            <select data-f="category_id" required class="{{ $small }}">
                <option value="">الصنف</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
            </select>
        </td>
        <td class="px-2 py-2 min-w-[140px]"><input data-f="name" required maxlength="150" class="{{ $small }}"><input type="hidden" data-f="extra_number"><input type="hidden" data-f="model_number"></td>
        <td class="px-2 py-2 w-16"><input data-f="karat" maxlength="30" class="{{ $small }}"></td>
        <td class="px-2 py-2 w-20"><input data-f="weight_g" type="number" step="0.001" min="0" class="{{ $small }}" data-calc></td>
        <td class="px-2 py-2 w-16"><input data-f="diamond_weight" type="number" step="0.001" min="0" class="{{ $small }}"></td>
        <td class="px-2 py-2 w-16"><input data-f="colored_stone_weight" type="number" step="0.001" min="0" class="{{ $small }}"></td>
        <td class="px-2 py-2 w-16"><input data-f="large_stone_weight" type="number" step="0.001" min="0" class="{{ $small }}"></td>
        <td class="px-2 py-2 w-24"><input data-f="cost_price" type="number" step="0.01" min="0" value="0" class="{{ $small }}" data-calc></td>
        <td class="px-2 py-2 w-24"><input data-f="exhibition_price" type="number" step="0.01" min="0" required class="{{ $small }}" data-calc></td>
        <td class="px-2 py-2 w-24"><input data-f="declared_value" type="number" step="0.01" min="0" class="{{ $small }}" data-calc></td>
        <td class="px-2 py-2 w-16"><input data-f="quantity" type="number" value="1" readonly tabindex="-1" title="القطعة الخارجية كميتها دائمًا 1 — كرّر القطعة لو عندك نسخة ثانية" class="{{ $small }} cursor-not-allowed bg-slate-100 text-center font-bold text-slate-500" data-calc></td>
        <td class="px-2 py-2 min-w-[170px]"><input data-f="images" type="file" accept="image/*" multiple class="block w-full text-[11px] text-slate-500 file:me-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2 file:py-1.5 file:text-[11px] file:font-bold file:text-slate-600"></td>
        <td class="px-2 py-2"><button type="button" data-remove class="text-red-500 hover:text-red-700"><i data-lucide="trash-2" class="h-4 w-4"></i></button></td>
    </tr>
</template>

<dialog id="externalImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i></span>
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">استيراد قطع خارجية من Excel</h2>
                <p class="mt-0.5 text-[11px] text-slate-400">تُضاف القطع لجدول السند وتراجعها قبل الحفظ</p>
            </div>
        </div>
        <button type="button" data-close-external-import class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>

    <div class="space-y-4 p-5">
        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <p class="text-xs font-bold text-slate-700">1) حمّل النموذج وعبّئه</p>
            <p class="mt-1 text-[11px] leading-5 text-slate-500">في كل سطر: الصنف، اسم القطعة، اسم المورد (مسجّل بالمعرض)، وسعر البيع بالمعرض. باقي الأعمدة اختيارية. كل سطر = قطعة واحدة.</p>
            <a href="{{ route('exhibitions.products.import.template', $exhibition) }}" class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل النموذج
            </a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <p class="text-xs font-bold text-slate-700">2) ارفع الملف</p>
            <input type="file" id="external-import-file" accept=".xlsx,.xls" class="mt-3 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs">
            <button type="button" id="external-import-submit" class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="cloud-upload" class="h-3.5 w-3.5"></i>
                رفع وإضافة القطع
            </button>
            <p id="external-import-status" class="mt-2 text-[11px] text-slate-500"></p>
            <div id="external-import-errors" class="mt-2 hidden rounded-lg bg-amber-50 px-3 py-2 text-[11px] text-amber-800"></div>
        </div>
    </div>
</dialog>
@endif

<script>
(function () {
    var body = document.getElementById('external-body') || document.createElement('tbody');
    var tpl = document.getElementById('external-row-template');
    var emptyMsg = document.getElementById('external-empty') || document.createElement('p');
    var picker = document.querySelector('[data-sale-item-picker]');
    var counter = 0;

    function num(v) { return parseFloat(v) || 0; }

    function reindex() {
        var rows = body.querySelectorAll('[data-ext-row]');
        rows.forEach(function (tr, i) {
            tr.querySelectorAll('[data-f]').forEach(function (el) { el.name = 'external_lines[' + i + '][' + el.dataset.f + ']' + (el.multiple ? '[]' : ''); });
        });
        emptyMsg.classList.toggle('hidden', rows.length > 0);
    }

    function recalc() {
        var count = 0, weight = 0, cost = 0, price = 0, warn = false;
        if (picker) picker.querySelectorAll('tr[data-row]').forEach(function (tr) {
            var priceInput = tr.querySelector('[data-unit-price]');
            if (!priceInput) return;
            var p = num(priceInput.value), c = num(tr.dataset.cost);
            count++; weight += num(tr.dataset.weight); cost += c; price += p;
            if (p < c) warn = true;
        });
        body.querySelectorAll('[data-ext-row]').forEach(function (tr) {
            var g = function (f) { return tr.querySelector('[data-f="' + f + '"]'); };
            var q = Math.max(1, parseInt(g('quantity').value, 10) || 1);
            var p = num(g('exhibition_price').value), c = num(g('cost_price').value);
            count += q; weight += num(g('weight_g').value) * q; cost += c * q; price += p * q;
            if (p < c) warn = true;
        });
        document.getElementById('s-count').textContent = count;
        document.getElementById('s-weight').textContent = weight.toFixed(3);
        document.getElementById('s-cost').textContent = cost.toFixed(2);
        document.getElementById('s-price').textContent = price.toFixed(2);
        document.getElementById('s-profit').textContent = (price - cost).toFixed(2);
        document.getElementById('s-warn').classList.toggle('hidden', !warn);
    }

    function addExternalRow(values) {
        body.appendChild(tpl.content.cloneNode(true));
        var tr = body.querySelector('[data-ext-row]:last-child');
        Object.keys(values || {}).forEach(function (field) {
            var el = tr.querySelector('[data-f="' + field + '"]');
            if (el && values[field] !== null && values[field] !== undefined) el.value = values[field];
        });
        reindex();
        return tr;
    }

    var addExternal = document.getElementById('add-external');
    if (addExternal) addExternal.addEventListener('click', function () {
        body.appendChild(tpl.content.cloneNode(true));
        reindex();
        if (window.lucide) window.lucide.createIcons();
        recalc();
    });
    body.addEventListener('input', recalc);
    body.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (!btn) return;
        btn.closest('[data-ext-row]').remove();
        reindex();
        recalc();
    });
    if (picker) picker.addEventListener('items:changed', recalc);


    var importModal = document.getElementById('externalImportModal');
    var openImport = document.getElementById('open-external-import');
    if (importModal && openImport) {
        openImport.addEventListener('click', function () { importModal.showModal(); });
        importModal.querySelectorAll('[data-close-external-import]').forEach(function (b) { b.addEventListener('click', function () { importModal.close(); }); });
        importModal.addEventListener('click', function (e) {
            var r = importModal.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) importModal.close();
        });
        document.getElementById('external-import-submit').addEventListener('click', function () {
            var input = document.getElementById('external-import-file');
            var status = document.getElementById('external-import-status');
            var errorsBox = document.getElementById('external-import-errors');
            if (!input.files[0]) { status.textContent = 'اختر ملف Excel أولًا.'; return; }
            var csrf = document.querySelector('meta[name="csrf-token"]');
            var fd = new FormData();
            fd.append('excel_file', input.files[0]);
            status.textContent = 'جاري قراءة الملف...';
            errorsBox.classList.add('hidden');
            fetch('{{ route('exhibitions.vouchers.external-import.parse', $exhibition) }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '' },
                body: fd,
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
              .then(function (res) {
                  input.value = '';
                  if (!res.ok) { status.textContent = ''; alert((res.d && res.d.message) || 'تعذر قراءة الملف — تأكد أنه ملف Excel.'); return; }
                  var rows = res.d.rows || [];
                  rows.forEach(function (row) { addExternalRow(row); });
                  if (window.lucide) window.lucide.createIcons();
                  recalc();
                  status.textContent = 'أُضيفت ' + rows.length + ' قطعة من ' + res.d.total_rows + ' سطر.';
                  var errs = res.d.errors || [];
                  if (errs.length) {
                      errorsBox.innerHTML = '<p class="mb-1 font-bold">' + errs.length + ' سطر لم يُضف:</p><ul class="list-inside list-disc space-y-0.5">'
                          + errs.map(function (e) { return '<li>سطر ' + e.row + ': ' + String(e.message).replace(/</g, '&lt;') + '</li>'; }).join('') + '</ul>';
                      errorsBox.classList.remove('hidden');
                  }
                  if (rows.length && !errs.length) importModal.close();
              })
              .catch(function () { status.textContent = ''; alert('تعذر رفع الملف.'); });
        });
    }

    var addSupplier = document.getElementById('add-supplier');
    if (addSupplier) addSupplier.addEventListener('click', function () {
        var name = window.prompt('اسم المورد الجديد');
        if (!name || !name.trim()) return;
        var csrf = document.querySelector('meta[name="csrf-token"]');
        var fd = new FormData();
        fd.append('name', name.trim());
        fetch('{{ route('exhibition-suppliers.store', $exhibition) }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '' },
            body: fd,
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.status === 201, d: d }; }); })
          .then(function (res) {
              if (!res.ok) { alert('تعذر إضافة المورد.'); return; }
              var opt = '<option value="' + res.d.id + '">' + res.d.name.replace(/</g, '&lt;') + '</option>';
              tpl.content.querySelector('[data-f="exhibition_supplier_id"]').insertAdjacentHTML('beforeend', opt);
              body.querySelectorAll('[data-f="exhibition_supplier_id"]').forEach(function (sel) { sel.insertAdjacentHTML('beforeend', opt); });
          });
    });

    var importedDeclared = {};
    var importInput = document.getElementById('inventory-import-file');
    if (importInput && picker) importInput.addEventListener('change', function () {
        var file = importInput.files[0];
        if (!file) return;
        var status = document.getElementById('inventory-import-status');
        var errorsBox = document.getElementById('inventory-import-errors');
        var csrf = document.querySelector('meta[name="csrf-token"]');
        var fd = new FormData();
        fd.append('excel_file', file);
        status.textContent = 'جاري قراءة الملف...';
        errorsBox.classList.add('hidden');
        fetch('{{ route('exhibitions.vouchers.inventory-import.parse', $exhibition) }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '' },
            body: fd,
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (res) {
              importInput.value = '';
              if (!res.ok) { status.textContent = ''; alert((res.d && res.d.message) || 'تعذر قراءة الملف — تأكد أنه ملف Excel.'); return; }
              var items = res.d.items || [];
              items.forEach(function (it) { if (it.declared_value !== null && it.declared_value !== undefined) importedDeclared[it.id] = it.declared_value; });
              picker.dispatchEvent(new CustomEvent('picker:add-items', { detail: { items: items } }));
              status.textContent = 'أُضيفت ' + items.length + ' قطعة من ' + res.d.total_rows + ' سطر.';
              var errs = res.d.errors || [];
              if (errs.length) {
                  errorsBox.innerHTML = '<p class="mb-1 font-bold">' + errs.length + ' سطر لم يُضف:</p><ul class="list-inside list-disc space-y-0.5">'
                      + errs.map(function (e) { return '<li>سطر ' + e.row + (e.code ? ' (' + String(e.code).replace(/</g, '&lt;') + ')' : '') + ': ' + e.message + '</li>'; }).join('') + '</ul>';
                  errorsBox.classList.remove('hidden');
              }
              recalc();
          })
          .catch(function () { status.textContent = ''; alert('تعذر رفع الملف.'); });
    });

    var mode = document.getElementById('declared-mode');
    var percent = document.getElementById('declared-percent');
    if (mode) mode.addEventListener('change', function () { percent.classList.toggle('hidden', mode.value !== 'percent_of_price'); });

    document.getElementById('voucher-form').addEventListener('submit', function () {
        var form = this;
        form.querySelectorAll('input[data-imported-declared]').forEach(function (el) { el.remove(); });
        if (!picker) return;
        picker.querySelectorAll('tr[data-row]').forEach(function (tr) {
            var id = tr.dataset.row;
            if (importedDeclared[id] === undefined) return;
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'declared_values[' + id + ']';
            input.value = importedDeclared[id];
            input.setAttribute('data-imported-declared', '1');
            form.appendChild(input);
        });
    });

    document.getElementById('voucher-form').addEventListener('submit', function (e) {
        var hasInventory = picker && picker.querySelectorAll('tr[data-row]').length > 0;
        if (!hasInventory && body.querySelectorAll('[data-ext-row]').length === 0) {
            e.preventDefault();
            alert('أضف قطعة واحدة على الأقل للسند.');
        }
    });

    reindex();
    recalc();
})();
</script>
@endsection
