@php
    // كلا القسمين (قطعة مفردة / ذهب بالوزن) يحتفظان بحالتهما دائمًا — التبويب هنا بصري فقط
    // (يُظهر/يُخفي أيّ قسم حاليًا)، بعكس نمط بطاقة سطر الشراء اللي يبدّل نوع سطر واحد. أسطر
    // كل قسم تُضاف بحقول hidden مسمّاة (name="lines[...]") بمجرد الضغط "إضافة" — فتبقى تُرسل
    // مع الفورم دائمًا بغض النظر عن التبويب الظاهر حاليًا، فما فيه داعٍ لتعطيل (disabled) أي
    // حقل عند التبديل (بعكس بطاقة سطر الشراء اللي فيها نموذج واحد يبدّل نوعه).
@endphp
@php $noStock = current_workspace_is_no_stock(); @endphp
<div @if ($noStock) hidden @endif class="flex items-center gap-1.5 border-b border-slate-100 bg-white px-5 pt-3" data-sale-line-type-tabs @if (current_workspace_is_weight() && empty($initialItems ?? [])) data-default-tab="weight_pool" @endif>
    <button type="button" class="sale-line-type-tab-btn rounded-t-xl border-x border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold text-[#7F1D2D]" data-sale-line-type-tab="serialized">
        <i data-lucide="gem" class="-mt-0.5 me-1 inline h-3.5 w-3.5"></i> قطعة مفردة
    </button>
    <button type="button" class="sale-line-type-tab-btn rounded-t-xl border-x border-t border-transparent px-4 py-2.5 text-xs font-bold text-slate-500 hover:text-slate-700" data-sale-line-type-tab="weight_pool">
        <i data-lucide="scale" class="-mt-0.5 me-1 inline h-3.5 w-3.5"></i> ذهب بالوزن
    </button>
</div>

@unless ($noStock)
<div data-sale-line-type-panel="serialized">
    @include('partials._sale-item-picker', [
        'initialItems' => $initialItems ?? [],
        'priceLabel' => 'سعر البيع',
        'lockedItemIds' => isset($availableReservation) ? [$availableReservation->jewelry_item_id] : [],
    ])
</div>
@endunless

<div data-sale-line-type-panel="weight_pool" class="{{ $noStock ? '' : 'hidden' }}">
    @include('partials._sale-weight-pool-lines', [
        'initialWeightLines' => $initialWeightLines ?? [],
        'weightPoolCategories' => $weightPoolCategories ?? collect(),
        'inventoryWarehouses' => $inventoryWarehouses ?? collect(),
        'weightPoolBalances' => $weightPoolBalances ?? collect(),
    ])
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-sale-line-type-tabs]').forEach(function (tabs) {
        if (tabs.dataset.bound === '1') return;
        tabs.dataset.bound = '1';

        var buttons = tabs.querySelectorAll('[data-sale-line-type-tab]');
        var panels = document.querySelectorAll('[data-sale-line-type-panel]');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.dataset.saleLineTypeTab;
                buttons.forEach(function (b) {
                    var active = b === btn;
                    b.classList.toggle('bg-slate-50', active);
                    b.classList.toggle('border-slate-200', active);
                    b.classList.toggle('text-[#7F1D2D]', active);
                    b.classList.toggle('border-transparent', !active);
                    b.classList.toggle('text-slate-500', !active);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.saleLineTypePanel !== mode);
                });
            });
        });

        // مساحة نوع «وزن»: تُفتح على تبويب الوزن، إلا إن كانت الفاتورة فيها قطع مفردة أصلًا.
        if (tabs.dataset.defaultTab === 'weight_pool') {
            var weightBtn = tabs.querySelector('[data-sale-line-type-tab="weight_pool"]');
            if (weightBtn) weightBtn.click();
        }
    });
});
</script>
