{{--
    نافذة «إتمام البيع/العرض» لمساحات «وزن بدون مخزون» فقط: تحوي بيانات المشتري (تبويب نقدي/مسجّل) والدفع،
    وأزرار الحفظ. تُوضع داخل <form> الصفحة ليرسل حقولها مع الأسطر.
    المعاملات: $innerView (الجزئية الحاملة للحقول)، $dialogTitle، $buttons (مصفوفة: label, name?, value?, variant).
--}}
<dialog id="checkoutDialog" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if ($errors->any()) data-open-on-load @endif>
    <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-l from-[#14532D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#14532D] text-[#A8B0BB]"><i data-lucide="circle-check-big" class="h-5 w-5"></i></span>
            <h2 class="text-base font-extrabold text-slate-800">{{ $dialogTitle }}</h2>
        </div>
        <button type="button" data-close-checkout aria-label="إغلاق" class="flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>
    <div class="max-h-[68vh] overflow-y-auto px-5 py-4">
        @include($innerView)
    </div>
    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
        <span class="ml-auto text-sm font-bold text-slate-500">الإجمالي <span class="mr-1 text-base font-extrabold text-[#14532D]" data-checkout-total>0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
        @foreach ($buttons as $button)
            <button type="submit" data-invoice-submit
                @if (! empty($button['name'])) name="{{ $button['name'] }}" value="{{ $button['value'] ?? '1' }}" @endif
                class="inline-flex items-center justify-center gap-1.5 rounded-xl px-5 py-2.5 text-sm font-extrabold transition disabled:cursor-not-allowed disabled:opacity-50 {{ ($button['primary'] ?? false) ? 'bg-[#14532D] text-[#E8EBEF] hover:bg-[#0B3D21]' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $button['label'] }}
            </button>
        @endforeach
        <button type="button" data-close-checkout class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-50">إلغاء</button>
    </div>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var dlg = document.getElementById('checkoutDialog');
    if (!dlg) return;
    document.querySelectorAll('[data-open-checkout]').forEach(function (b) { b.addEventListener('click', function () { dlg.showModal(); document.dispatchEvent(new CustomEvent('items:changed')); }); });
    dlg.querySelectorAll('[data-close-checkout]').forEach(function (b) { b.addEventListener('click', function () { dlg.close(); }); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    document.addEventListener('invoice-total:changed', function (e) {
        var t = dlg.querySelector('[data-checkout-total]');
        if (t) t.textContent = (e.detail.total || 0).toFixed(2);
    });
    if (dlg.hasAttribute('data-open-on-load')) { dlg.showModal(); document.dispatchEvent(new CustomEvent('items:changed')); }
});
</script>
