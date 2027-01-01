@php
    $taxMode = $taxMode ?? 'exclusive';
    // مساحة «وزن»: ضريبة أسطر الذهب بالوزن تلقائية من العيار (24 بدون ضريبة، وغيره شامل) — لا اختيار للمستخدم.
    // وضع الفاتورة العام قد يكون «mixed» فيُستبدل هنا بوضع القطع المفردة (إن وُجدت) لتبقى أزرار الوضع صالحة.
    $autoTaxWorkspace = current_workspace_is_weight();
    // الوزن بدون مخزون: اختيار «شامل الضريبة» / «مضافة للقيمة» لغير عيار 24 (الافتراضي من إعدادات المبيعات).
    $nsTax = current_workspace_is_no_stock();
    if ($nsTax) {
        $nsDefault = \App\Models\Setting::current()->sales_default_tax_mode;
        $taxMode = in_array($nsDefault, ['inclusive', 'exclusive'], true) ? $nsDefault : 'inclusive';
        if (isset($invoice)) {
            $existingMode = $invoice->lines->where('line_type', 'weight_pool')->pluck('tax_mode')->first(fn ($m) => in_array($m, ['inclusive', 'exclusive'], true));
            $taxMode = $existingMode ?: $taxMode;
        }
        if (in_array(old('tax_mode'), ['inclusive', 'exclusive'], true)) {
            $taxMode = old('tax_mode');
        }
    }
    if ($taxMode === 'mixed') {
        $taxMode = (isset($invoice) ? $invoice->lines->where('line_type', '!=', 'weight_pool')->first()?->tax_mode : null) ?: 'none';
    }
    $saveLabel = $saveLabel ?? 'حفظ كمسودة';
    $cancelRoute = $cancelRoute ?? null;
    $checkoutLabel = $checkoutLabel ?? 'إتمام البيع';
    $depositApplied = (float) old('deposit_applied', isset($availableReservation)
        ? $availableReservation->remainingDeposit()
        : (isset($invoice) ? $invoice->deposit_applied : 0));
@endphp
<div class="side-col">
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                <i data-lucide="calculator" class="h-4 w-4 text-[#1E3A5F]"></i>
                {{ $summaryTitle ?? 'ملخص الفاتورة' }}
            </h2>
        </div>
        <div class="space-y-3 px-5 py-4">
            @if ($autoTaxWorkspace)
                <div class="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] leading-5 text-slate-500" id="summary-auto-tax-note">
                    <span class="font-bold text-slate-600">{{ $nsTax ? 'ذهب عيار 24 «بدون ضريبة» دائمًا.' : 'الضريبة تلقائية حسب العيار:' }}</span>
                    {{ $nsTax ? 'أما باقي العيارات (18 / 21 / 22…) فحسب اختيارك أدناه.' : 'ذهب عيار 24 «بدون ضريبة»، وباقي العيارات (18 / 21 / 22…) «شامل الضريبة».' }}
                </div>
            @endif
            <div id="summary-tax-mode-box" @if ($autoTaxWorkspace && ! $nsTax) class="hidden" @endif>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $nsTax ? 'طريقة الضريبة (غير عيار 24)' : ($autoTaxWorkspace ? 'وضع الضريبة (للقطع المفردة)' : 'وضع الضريبة') }}</label>
                <input type="hidden" name="tax_mode" id="summary-tax-mode" value="{{ old('tax_mode', $taxMode) }}">
                <div class="grid {{ $nsTax ? 'grid-cols-2' : 'grid-cols-3' }} gap-2">
                    @unless ($nsTax)<button type="button" data-tax-mode-btn="none" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'none' ? 'border-[#1E3A5F] bg-[#1E3A5F] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">بدون ضريبة</button>@endunless
                    <button type="button" data-tax-mode-btn="exclusive" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'exclusive' ? 'border-[#1E3A5F] bg-[#1E3A5F] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">{{ $nsTax ? 'مضافة للقيمة (+15%)' : '+ ضريبة 15%' }}</button>
                    <button type="button" data-tax-mode-btn="inclusive" class="tax-mode-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ old('tax_mode', $taxMode) === 'inclusive' ? 'border-[#1E3A5F] bg-[#1E3A5F] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">شامل الضريبة</button>
                </div>
            </div>
            <div class="border-t border-slate-100"></div>

            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">عدد القطع</span>
                <span class="font-bold text-slate-700" id="summary-items-count">0</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-500">المجموع الفرعي</span>
                <span class="font-bold text-slate-700"><span id="summary-subtotal">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            <div class="flex items-center justify-between text-sm" id="summary-tax-row">
                <span class="text-slate-500">الضريبة <small>(15%)</small></span>
                <span class="font-bold text-slate-700"><span id="summary-tax">0.00</span> <small class="text-[10px] text-slate-400">ر.س</small></span>
            </div>
            <div class="border-t border-slate-100"></div>
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-700">الإجمالي</span>
                <span class="text-lg font-extrabold text-[#1E3A5F]"><span id="summary-total">0.00</span> <small class="text-xs text-slate-400">ر.س</small></span>
            </div>
            @if ($depositApplied > 0)
                <div class="flex items-center justify-between rounded-xl bg-amber-50 px-3 py-2 text-sm">
                    <span class="font-semibold text-amber-700">العربون المخصوم</span>
                    <span class="font-extrabold text-amber-900"><span id="summary-deposit">{{ number_format($depositApplied, 2, '.', '') }}</span> <small class="text-[10px]">ر.س</small></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-[#1E3A5F]/[0.06] px-3 py-2">
                    <span class="text-sm font-extrabold text-slate-700">المتبقي للدفع</span>
                    <span class="text-lg font-extrabold text-[#1E3A5F]"><span id="summary-payable">0.00</span> <small class="text-xs text-slate-400">ر.س</small></span>
                </div>
            @endif
        </div>
    </div>

    @if (! empty($checkout))
    <button type="button" data-open-checkout class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#162A44] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(30,58,95,.23)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(30,58,95,.3)] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-[0_10px_28px_rgba(30,58,95,.23)]">
        <i data-lucide="circle-check-big" class="h-4 w-4"></i>
        {{ $checkoutLabel }}
    </button>
    @else
    <button type="submit" id="invoice-submit-btn" data-invoice-submit class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#162A44] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(30,58,95,.23)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(30,58,95,.3)] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0 disabled:hover:shadow-[0_10px_28px_rgba(30,58,95,.23)]">
        <i data-lucide="save" class="h-4 w-4"></i>
        {{ $saveLabel }}
    </button>
    @endif
    @if ($cancelRoute)
        <a href="{{ $cancelRoute }}" class="mt-2 flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="x" class="h-4 w-4"></i>
            إلغاء
        </a>
    @endif
    <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400">
        <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
        {{ $saveHint ?? 'يتم حفظ المستند كمسودة، وتقدر تراجعه وترحّله لاحقًا.' }}
    </p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // مساحة «وزن بدون مخزون» وعروض الأسعار لا منتقي قطع فيهما — يكفي منتقي أسطر الوزن.
    var root = document.querySelector('[data-sale-item-picker]') || document.querySelector('[data-sale-weight-pool-picker]');
    var taxModeHidden = document.getElementById('summary-tax-mode');
    var taxRow = document.getElementById('summary-tax-row');
    var taxModeBox = document.getElementById('summary-tax-mode-box');
    var autoTax = {{ $autoTaxWorkspace ? 'true' : 'false' }};
    var nsTax = {{ $nsTax ? 'true' : 'false' }};
    if (!root || root.dataset.summaryBound === '1') return;
    root.dataset.summaryBound = '1';

    // الملخّص يجمع صفوف منتقي القطع المفردة (data-sale-item-picker) وصفوف أسطر الذهب بالوزن
    // (data-sale-weight-pool-picker) معًا — كلاهما يستخدم نفس اتفاقية tr[data-row] +
    // [data-unit-price] + dataset.cost/condition، فالحساب واحد بلا تفريق.
    function allRows() {
        return document.querySelectorAll('[data-sale-item-picker] tr[data-row], [data-sale-weight-pool-picker] tr[data-row]');
    }

    // يطابق App\Support\SalesLineTaxCalculator بالضبط: قطعة جديدة = ضريبة على كامل السعر،
    // قطعة مستعملة = ضريبة على الهامش فقط (سعر البيع - التكلفة)، بحد أدنى صفر.
    function calculateLineTax(unitPrice, cost, condition, mode) {
        unitPrice = Math.round(unitPrice * 100) / 100;
        cost = Math.round(cost * 100) / 100;
        var taxableBase = condition === 'used' ? Math.max(0, unitPrice - cost) : unitPrice;

        if (mode === 'none') {
            return { subtotal: unitPrice, tax: 0, total: unitPrice };
        }
        if (mode === 'inclusive') {
            var netTaxableBase = Math.round((taxableBase / 1.15) * 100) / 100;
            var tax = Math.round((taxableBase - netTaxableBase) * 100) / 100;
            return { subtotal: Math.round((unitPrice - tax) * 100) / 100, tax: tax, total: unitPrice };
        }
        var tax2 = Math.round(taxableBase * 0.15 * 100) / 100;
        return { subtotal: unitPrice, tax: tax2, total: Math.round((unitPrice + tax2) * 100) / 100 };
    }

    function recalc() {
        var rows = allRows();
        var mode = taxModeHidden ? taxModeHidden.value : 'none';
        var subtotal = 0, tax = 0, total = 0, allNone = true, hasPieces = false;

        rows.forEach(function (row) {
            var priceInput = row.querySelector('[data-unit-price]');
            if (!priceInput) return;
            var unitPrice = parseFloat(priceInput.value) || 0;
            var cost = parseFloat(row.dataset.cost) || 0;
            var condition = row.dataset.condition || 'new';
            if ((row.dataset.taxMode || mode) !== 'none') allNone = false;
            if (!row.dataset.taxMode) hasPieces = true;
            var line = calculateLineTax(unitPrice, cost, condition, row.dataset.taxMode || mode);
            subtotal += line.subtotal;
            tax += line.tax;
            total += line.total;
        });
        subtotal = Math.round(subtotal * 100) / 100;
        tax = Math.round(tax * 100) / 100;
        total = Math.round(total * 100) / 100;

        document.getElementById('summary-items-count').textContent = rows.length;
        document.getElementById('summary-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('summary-tax').textContent = tax.toFixed(2);
        document.getElementById('summary-total').textContent = total.toFixed(2);
        var depositInput = document.getElementById('deposit-applied-input');
        var payableOutput = document.getElementById('summary-payable');
        if (payableOutput) payableOutput.textContent = Math.max(0, total - (depositInput ? (parseFloat(depositInput.value) || 0) : 0)).toFixed(2);
        if (taxRow) taxRow.classList.toggle('hidden', rows.length ? allNone : mode === 'none');
        // مساحة الوزن: يظهر اختيار وضع الضريبة فقط حين توجد قطع مفردة بالفاتورة (أسطر الوزن تلقائية).
        if (autoTax && !nsTax && taxModeBox) taxModeBox.classList.toggle('hidden', !hasPieces);

        document.dispatchEvent(new CustomEvent('invoice-total:changed', { detail: { subtotal: subtotal, tax: tax, total: total } }));
    }

    document.querySelectorAll('[data-tax-mode-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            taxModeHidden.value = btn.dataset.taxModeBtn;
            if (nsTax) { // أسطر الوزن غير عيار 24 تتبع الاختيار الجديد
                document.querySelectorAll('[data-sale-weight-pool-picker] tr[data-row]').forEach(function (row) {
                    if (row.dataset.taxMode && row.dataset.taxMode !== 'none') {
                        row.dataset.taxMode = taxModeHidden.value;
                        var note = row.querySelector('[data-wp-tax-note]');
                        if (note) note.textContent = taxModeHidden.value === 'exclusive' ? 'مضافة للقيمة' : 'شامل الضريبة';
                    }
                });
            }
            document.querySelectorAll('[data-tax-mode-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('border-[#1E3A5F]', active);
                b.classList.toggle('bg-[#1E3A5F]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('border-slate-200', !active);
                b.classList.toggle('text-slate-500', !active);
            });
            recalc();
        });
    });

    document.addEventListener('items:changed', recalc);
    recalc();
});
</script>
