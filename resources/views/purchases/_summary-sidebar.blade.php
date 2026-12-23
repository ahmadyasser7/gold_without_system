@php
    $taxMode = $taxMode ?? 'vat_15';
    $saveLabel = $saveLabel ?? 'حفظ كمسودة';
    $showTaxToggle = $showTaxToggle ?? true;
    $showPostToggle = $showPostToggle ?? false;
    $postSaveLabel = $postSaveLabel ?? 'حفظ وترحيل مباشرة';
    $saveFootnote = $saveFootnote ?? 'يتم حفظ المستند كمسودة، وتقدر تراجعه وترحّله لاحقًا.';
    // وضع الضريبة مقفل عند تصحيح فاتورة مُرحّلة جمّد مرتجعها المُرحّل ضريبتها: يُعرض كنص
    // والقيمة تبقى بحقل مخفي فتُرسل كما هي.
    $lockTaxMode = $lockTaxMode ?? false;
    $taxModeLabels = ['no_tax' => 'بدون ضريبة', 'vat_15' => '+ ضريبة 15%', 'vat_15_inclusive' => 'شامل الضريبة'];
@endphp
<div class="side-col lg:sticky lg:top-24 lg:self-start">
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i data-lucide="calculator" class="h-4 w-4 text-[#7F1D2D]"></i>
                ملخص الفاتورة
            </h2>
        </div>
        <div class="space-y-3 px-5 py-4">
            @if ($showTaxToggle)
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وضع الضريبة</label>
                    <input type="hidden" name="tax_mode" id="summary-tax-mode" value="{{ old('tax_mode', $taxMode) }}">
                    @if ($lockTaxMode)
                        <div class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800">
                            <i data-lucide="lock" class="h-3.5 w-3.5 shrink-0"></i>
                            {{ $taxModeLabels[old('tax_mode', $taxMode)] ?? old('tax_mode', $taxMode) }}
                            <span class="font-semibold text-amber-700/80">— مقفل بمرتجع مُرحّل</span>
                        </div>
                    @else
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" data-tax-mode-btn="no_tax" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'no_tax' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">بدون ضريبة</button>
                        <button type="button" data-tax-mode-btn="vat_15" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'vat_15' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">+ ضريبة 15%</button>
                        <button type="button" data-tax-mode-btn="vat_15_inclusive" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'vat_15_inclusive' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">شامل الضريبة</button>
                    </div>
                    @endif
                </div>
                <div class="border-t border-slate-100"></div>
            @endif

            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">عدد القطع</span>
                <span class="font-bold text-slate-700" id="summary-items-count">0</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">إجمالي مبالغ القطع</span>
                <span class="font-bold text-slate-700"><span id="summary-items-amount">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            @if (\App\Support\DocumentEditFeatures::showAdditionalCost())
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">إجمالي التكلفة الإضافية</span>
                <span class="font-bold text-amber-700"><span id="summary-additional-cost">0.00</span> <small class="text-[10px] text-amber-500/70">ر.س</small></span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm">
                <span class="font-semibold text-slate-600">تكلفة القطع شامل الإضافية</span>
                <span class="font-extrabold text-[#7F1D2D]"><span id="summary-landed-cost">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            @else
                {{-- مخفية بإعداد «مميزات»: العنصران يبقيان في الصفحة لأن حساب الملخص يكتب فيهما --}}
                <span id="summary-additional-cost" class="hidden">0.00</span><span id="summary-landed-cost" class="hidden">0.00</span>
            @endif
            <div class="border-t border-slate-100"></div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">مبلغ الفاتورة قبل الضريبة</span>
                <span class="font-bold text-slate-700"><span id="summary-subtotal">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            <div class="flex items-center justify-between text-sm" id="summary-tax-row">
                <span class="text-slate-500">الضريبة <small>(15%)</small></span>
                <span class="font-bold text-slate-700"><span id="summary-tax">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            <div class="border-t border-slate-100"></div>
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-700">الإجمالي</span>
                <span class="text-lg font-extrabold text-[#7F1D2D]"><span id="summary-total">0.00</span> <small class="text-xs text-slate-400">ر.س</small></span>
            </div>
        </div>
    </div>

    @if ($showPostToggle)
        <label class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
            <span class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <i data-lucide="check-circle" class="h-3.5 w-3.5 text-[#16856B]"></i>
                ترحيل المستند مباشرة بعد الحفظ
            </span>
            <input type="checkbox" name="post_immediately" value="1" id="summary-post-toggle" data-post-toggle
                class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
        </label>
    @endif

    <button type="submit" id="summary-save-btn" class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(127,29,45,.3)]">
        <i data-lucide="save" class="h-4 w-4"></i>
        <span data-save-label-text>{{ $saveLabel }}</span>
    </button>
    <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400" data-save-footnote>
        <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
        <span>{{ $saveFootnote }}</span>
    </p>
</div>

<div data-save-loading class="pointer-events-none fixed inset-0 z-[60] hidden items-center justify-center bg-white/85 opacity-0 backdrop-blur-[1px] transition-opacity duration-200">
    <div class="flex flex-col items-center gap-3">
        <span class="h-10 w-10 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#7F1D2D]"></span>
        <span class="text-sm font-bold text-slate-600">جارِ حفظ المستند، الرجاء الانتظار...</span>
    </div>
</div>

<script>
(function () {
    function initPurchaseSummary() {
    var linesContainer = document.getElementById('lines-container');
    if (!linesContainer || linesContainer.dataset.summaryBound === '1') return;
    linesContainer.dataset.summaryBound = '1';

    var taxModeHidden = document.getElementById('summary-tax-mode');
    var taxRow = document.getElementById('summary-tax-row');

    function recalc() {
        var cards = linesContainer.querySelectorAll('.line-card');
        var rawSum = 0;
        var additionalCostSum = 0;
        cards.forEach(function (card) {
            rawSum += parseFloat(card.querySelector('.line-cost')?.value) || 0;
            additionalCostSum += parseFloat(card.querySelector('.line-additional-cost')?.value) || 0;
        });
        rawSum = Math.round(rawSum * 100) / 100;
        additionalCostSum = Math.round(additionalCostSum * 100) / 100;
        var landedCost = Math.round((rawSum + additionalCostSum) * 100) / 100;

        var mode = taxModeHidden ? taxModeHidden.value : 'no_tax';
        var subtotal, tax, total;
        if (mode === 'vat_15') {
            subtotal = rawSum;
            tax = Math.round(subtotal * 0.15 * 100) / 100;
            total = Math.round((subtotal + tax) * 100) / 100;
        } else if (mode === 'vat_15_inclusive') {
            total = rawSum;
            subtotal = Math.round((rawSum / 1.15) * 100) / 100;
            tax = Math.round((rawSum - subtotal) * 100) / 100;
        } else {
            subtotal = rawSum;
            tax = 0;
            total = rawSum;
        }

        document.getElementById('summary-items-count').textContent = cards.length;
        document.getElementById('summary-items-amount').textContent = rawSum.toFixed(2);
        document.getElementById('summary-additional-cost').textContent = additionalCostSum.toFixed(2);
        document.getElementById('summary-landed-cost').textContent = landedCost.toFixed(2);
        document.getElementById('summary-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('summary-tax').textContent = tax.toFixed(2);
        document.getElementById('summary-total').textContent = total.toFixed(2);
        if (taxRow) taxRow.classList.toggle('hidden', mode === 'no_tax');
    }

    var postToggle = document.querySelector('[data-post-toggle]');
    var saveLabelText = document.querySelector('[data-save-label-text]');
    var saveFootnote = document.querySelector('[data-save-footnote] span');
    if (postToggle && saveLabelText && saveFootnote) {
        var draftLabel = saveLabelText.textContent;
        var draftFootnote = saveFootnote.textContent;
        postToggle.addEventListener('change', function () {
            if (postToggle.checked) {
                saveLabelText.textContent = @json($postSaveLabel);
                saveFootnote.textContent = 'يتم حفظ المستند وترحيله فورًا — يخرج تأثيره على المخزون والحسابات مباشرة.';
            } else {
                saveLabelText.textContent = draftLabel;
                saveFootnote.textContent = draftFootnote;
            }
        });
    }

    var saveBtn = document.getElementById('summary-save-btn');
    var saveLoading = document.querySelector('[data-save-loading]');
    var saveForm = saveBtn ? saveBtn.closest('form') : null;
    if (saveForm && saveLoading) {
        saveForm.addEventListener('submit', function () {
            saveLoading.classList.remove('hidden', 'opacity-0');
            saveLoading.classList.add('flex');
            saveBtn.disabled = true;
            saveBtn.classList.add('opacity-70');
        });
    }

    document.querySelectorAll('[data-tax-mode-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            taxModeHidden.value = btn.dataset.taxModeBtn;
            document.querySelectorAll('[data-tax-mode-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('border-[#7F1D2D]', active);
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('border-slate-200', !active);
                b.classList.toggle('text-slate-500', !active);
            });
            recalc();
        });
    });

    linesContainer.addEventListener('lines:changed', recalc);
    recalc();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPurchaseSummary, { once: true });
    } else {
        initPurchaseSummary();
    }
})();
</script>
