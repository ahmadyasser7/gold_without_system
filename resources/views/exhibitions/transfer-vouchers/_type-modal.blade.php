@php
    $optionClass = 'flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 transition hover:border-[#14532D]/40 hover:bg-[#14532D]/[0.03]';
    $iconClass = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#14532D]/[0.07] text-[#14532D]';
@endphp

{{-- سند جديد: مودل واحد بتبويب (قبل المعرض | بعد المعرض) --}}
<dialog id="voucherTypeModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#14532D]/[0.055] to-white px-5 py-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-800">سند جديد</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">اختر متى السند، ثم نوع القطع</p>
        </div>
        <button type="button" data-close-voucher-modal class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>

    <div class="px-5 pt-4">
        <div class="grid grid-cols-2 gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1">
            <button type="button" data-voucher-phase-tab="before" class="rounded-lg bg-[#14532D] px-3 py-2 text-xs font-bold text-white transition">قبل المعرض</button>
            <button type="button" data-voucher-phase-tab="after" class="rounded-lg px-3 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-100">بعد المعرض</button>
        </div>
    </div>

    <div class="space-y-3 p-5" data-voucher-phase-panel="before">
        <p class="text-[11px] leading-5 text-slate-500">سند نقل: القطع تنتقل فعليًا للمعرض وتُسعَّر.</p>
        <a href="{{ route('exhibitions.vouchers.transfer.create', [$exhibition, 'source' => 'inventory']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="gem" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">من المخزون</p>
                <p class="text-[11px] text-slate-400">قطع متوفرة بمخزونك الرئيسي</p>
            </div>
        </a>
        <a href="{{ route('exhibitions.vouchers.transfer.create', [$exhibition, 'source' => 'external']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="package-plus" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">قطع خارجية</p>
                <p class="text-[11px] text-slate-400">من السعودية أو مستلمة بالمعرض، بإدخال يدوي أو Excel</p>
            </div>
        </a>
    </div>

    <div class="hidden space-y-3 p-5" data-voucher-phase-panel="after">
        <p class="text-[11px] leading-5 text-slate-500">سند جرد: تثبّت القطع المتبقية داخل المعرض بدون أي حركة مخزون.</p>
        <a href="{{ route('exhibitions.vouchers.stocktake.create', [$exhibition, 'source' => 'inventory']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="gem" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">من المخزون</p>
                <p class="text-[11px] text-slate-400">اختر من قطع المخزون الموجودة بالمعرض</p>
            </div>
        </a>
        <a href="{{ route('exhibitions.vouchers.stocktake.create', [$exhibition, 'source' => 'external']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="package-plus" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">قطع خارجية</p>
                <p class="text-[11px] text-slate-400">اختر من القطع الخارجية الموجودة بالمعرض</p>
            </div>
        </a>
    </div>
</dialog>

{{-- سند مرتجع جديد: زر ومودل مستقلان --}}
<dialog id="returnTypeModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-amber-50 to-white px-5 py-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-800">سند مرتجع جديد</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">حركة مخزون فعلية — القطع تخرج من المعرض</p>
        </div>
        <button type="button" data-close-return-modal class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>
    <div class="space-y-3 p-5">
        <a href="{{ route('exhibitions.vouchers.return.create', [$exhibition, 'source' => 'inventory']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="gem" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">إلى المخزون</p>
                <p class="text-[11px] text-slate-400">قطع المخزون ترجع للمخزون الرئيسي</p>
            </div>
        </a>
        <a href="{{ route('exhibitions.vouchers.return.create', [$exhibition, 'source' => 'external']) }}" class="{{ $optionClass }}">
            <span class="{{ $iconClass }}"><i data-lucide="truck" class="h-5 w-5"></i></span>
            <div>
                <p class="text-sm font-bold text-slate-800">إلى المورد</p>
                <p class="text-[11px] text-slate-400">تختار المورد ثم قطعه من كل سنداته</p>
            </div>
        </a>
    </div>
</dialog>

<script>
(function () {
    function bindModal(id, openSelector, closeSelector, autoOpen) {
        var modal = document.getElementById(id);
        if (!modal) return null;
        function open() { if (!modal.open) modal.showModal(); }
        document.querySelectorAll(openSelector).forEach(function (el) {
            el.addEventListener('click', function (e) { e.preventDefault(); open(); });
        });
        modal.querySelectorAll(closeSelector).forEach(function (btn) {
            btn.addEventListener('click', function () { modal.close(); });
        });
        modal.addEventListener('click', function (e) {
            var r = modal.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) modal.close();
        });
        if (autoOpen) open();
        return modal;
    }

    var voucherModal = bindModal('voucherTypeModal', '[data-open-voucher-modal]', '[data-close-voucher-modal]', @json(request()->boolean('choose')));
    bindModal('returnTypeModal', '[data-open-return-modal]', '[data-close-return-modal]', @json(request()->boolean('choose_return')));

    if (voucherModal) {
        var tabs = voucherModal.querySelectorAll('[data-voucher-phase-tab]');
        var panels = voucherModal.querySelectorAll('[data-voucher-phase-panel]');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var phase = tab.dataset.voucherPhaseTab;
                tabs.forEach(function (t) {
                    var active = t === tab;
                    t.classList.toggle('bg-[#14532D]', active);
                    t.classList.toggle('text-white', active);
                    t.classList.toggle('text-slate-500', !active);
                    t.classList.toggle('hover:bg-slate-100', !active);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.voucherPhasePanel !== phase);
                });
            });
        });
    }
})();
</script>
