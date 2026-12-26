@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $singlePartyType = $singlePartyType ?? null;
    $costLabel = $costLabel ?? 'التكلفة';
    $initialItems = $initialItems ?? [];
    $method = $method ?? 'POST';
    $returnDate = $returnDate ?? null;
    $notes = $notes ?? null;
    $submitLabel = $submitLabel ?? 'حفظ المرتجع كمسودة';
    $sourceInvoice = $sourceInvoice ?? null;
    $sourcePartyPhone = $sourceInvoice?->walk_in_phone
        ?: $sourceInvoice?->customer?->phone
        ?: $sourceInvoice?->supplier?->phone;
    $oldLineIds = collect(old('line_ids', []))->map(fn ($id) => (int) $id)->values()->all();
    $oldReasons = old('reasons', []);
    $firstErrorKey = collect($errors->keys())->first();
    $showSettlement = $showSettlement ?? false;
    $cashAccounts = $cashAccounts ?? collect();
    $sourceCashAccountId = data_get($sourceInvoice, 'cash_account_id');
    $sourcePaymentAllocations = data_get($sourceInvoice, 'payment_allocations');
    $sourceDepositApplied = (float) data_get($sourceInvoice, 'deposit_applied', 0);
    $sourceReservationId = data_get($sourceInvoice, 'customer_reservation_id');
    $defaultSettlement = $sourceInvoice && ! $sourceCashAccountId
        && empty($sourcePaymentAllocations) && $sourceDepositApplied <= 0
            ? 'receivable_reversal'
            : 'cash_refund';
    $settlementType = old('settlement_type', $settlementType ?? $defaultSettlement);
    $selectedCashAccountId = old('cash_account_id', $selectedCashAccountId ?? $sourceCashAccountId);
@endphp

<form method="POST" action="{{ $storeUrl }}" data-return-picker data-voucher-mode="{{ ($voucherMode ?? false) ? 1 : 0 }}" data-items-url="{{ $itemsUrl }}" data-document-label="{{ $documentLabel }}" data-source-invoice-id="{{ $sourceInvoice?->id }}" data-initial-items="{{ json_encode($initialItems) }}" data-old-line-ids="{{ json_encode($oldLineIds) }}" data-old-reasons="{{ json_encode($oldReasons) }}" data-first-error="{{ $firstErrorKey }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-1">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="user-search" class="h-4 w-4"></i></span>
                    {{ $sourceInvoice ? 'الفاتورة والطرف' : 'اختر الطرف' }}
                </h2>

                @if ($sourceInvoice)
                    <input type="hidden" name="source_invoice_id" value="{{ $sourceInvoice->id }}">
                    <input type="hidden" id="party_id" name="party_id" value="{{ $sourceInvoice->customer_id ?? $sourceInvoice->supplier_id }}">
                    <input type="hidden" id="party_type" name="party_type" value="{{ $sourceInvoice->party_type ?? 'customer' }}">
                    <div class="rounded-xl border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.035] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold text-slate-400">الفاتورة الأصلية</p>
                                <a href="{{ route(str_contains(class_basename($sourceInvoice), 'Purchase') ? 'purchase-invoices.show' : 'sales-invoices.show', $sourceInvoice) }}" class="mt-1 inline-flex font-mono text-xs font-extrabold text-[#7F1D2D] hover:underline">{{ $sourceInvoice->invoice_no }}</a>
                            </div>
                            @if (! $sourceInvoice->customer_id && ! ($sourceInvoice->supplier_id ?? null))
                                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-[#16856B]">عميل نقدي</span>
                            @endif
                        </div>
                        <div class="mt-4 border-t border-slate-200/70 pt-3">
                            <p class="text-sm font-extrabold text-slate-800">{{ $sourceInvoice->partyName() }}</p>
                            @if ($sourcePartyPhone)
                                <p dir="ltr" class="mt-1 text-right text-xs font-semibold tabular-nums text-slate-500">{{ $sourcePartyPhone }}</p>
                            @endif
                        </div>
                        <p class="mt-3 text-[11px] leading-5 text-slate-400">سيتم عرض القطع القابلة للإرجاع من هذه الفاتورة فقط.</p>
                    </div>
                @else
                    @include('partials._party-search-field', [
                        'fieldKey' => 'party',
                        'allowTypeToggle' => ! $singlePartyType,
                        'singleType' => $singlePartyType,
                        'initialType' => old('party_type', $selectedParty['type'] ?? $singlePartyType ?? 'supplier'),
                        'customerSearchUrl' => route('customers.search'),
                        'supplierSearchUrl' => route('suppliers.search'),
                        'hiddenIdName' => 'party_id',
                        'hiddenTypeName' => 'party_type',
                        'selected' => $selectedParty,
                        'showQuickAdd' => true,
                    ])
                @endif
            </section>

            @if ($showSettlement)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-return-settlement>
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="hand-coins" class="h-4 w-4"></i></span>
                        تسوية مبلغ المرتجع
                    </h2>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة التسوية <span class="text-red-500">*</span></label>
                    <select name="settlement_type" required data-settlement-type class="{{ $field }}">
                        <option value="cash_refund" @selected($settlementType === 'cash_refund')>رد المبلغ الآن من صندوق أو بنك</option>
                        <option value="receivable_reversal" @selected($settlementType === 'receivable_reversal')>إلغاء مديونية قائمة على العميل</option>
                        <option value="customer_credit" @selected($settlementType === 'customer_credit')>إبقاؤه مبلغاً مستحقاً للعميل</option>
                        <option value="reopen_reservation" @selected($settlementType === 'reopen_reservation') @disabled(! $sourceReservationId)>إعادة فتح الحجز والعربون ورد الباقي</option>
                    </select>
                    <p class="mt-2 text-[11px] leading-5 text-slate-400" data-settlement-help></p>

                    <div class="mt-4" data-refund-account>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">حساب رد المبلغ</label>
                        <select name="cash_account_id" class="{{ $field }}">
                            <option value="">اختر الصندوق أو الحساب البنكي...</option>
                            @foreach ($cashAccounts as $cashAccount)
                                <option value="{{ $cashAccount->id }}" @selected((string) $selectedCashAccountId === (string) $cashAccount->id)>{{ $cashAccount->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ المرتجع <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="return_date" value="{{ old('return_date', $returnDate ? \Illuminate\Support\Carbon::parse($returnDate)->format('Y-m-d') : now()->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="3" class="{{ $field }}">{{ old('notes', $notes) }}</textarea>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">القطع المضافة</span>
                    <span class="font-extrabold text-slate-800" data-selected-count>0</span>
                </div>
                <div class="mt-2 flex items-center justify-between text-sm">
                    <span class="text-slate-500">إجمالي {{ $costLabel }}</span>
                    <span class="font-extrabold text-[#7F1D2D]" data-selected-total>0.00</span>
                </div>
                <button type="submit" data-submit-btn disabled
                    class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    {{ $submitLabel }}
                </button>
                <a href="{{ $cancelUrl }}" class="mt-2 flex w-full items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-50">إلغاء</a>
            </section>
        </div>

        <section class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    قطع المرتجع
                </h2>
                <span class="hidden items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600" data-available-badge>
                    <i data-lucide="package" class="h-3 w-3"></i>
                    <span data-available-count>0</span> قطعة متاحة للإرجاع
                </span>
            </div>

            <div data-notice-box class="px-5 py-16 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="user-search" class="h-7 w-7"></i>
                </span>
                <h3 class="mt-4 font-bold text-slate-700" data-notice-title>اختر عميلًا أو موردًا أولًا</h3>
                <p class="mx-auto mt-1 max-w-xs text-xs text-slate-400" data-notice-text>هنا بتقدر تضيف قطع للمرتجع من كل {{ $documentLabel }} مُرحّلة لهذا الطرف.</p>
            </div>

            <div class="hidden" data-picker-wrap>
                @if ($voucherMode ?? false)
                    <div class="space-y-3 border-b border-slate-100 p-4" data-voucher-block>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اختر {{ $documentLabel }} لعرض قطعه</label>
                            <select data-voucher-select class="{{ $field }}"></select>
                        </div>
                        <div class="hidden overflow-hidden rounded-xl border border-slate-200" data-voucher-list-wrap>
                            <div class="max-h-72 overflow-y-auto">
                                <table class="w-full text-sm">
                                    <thead class="sticky top-0 bg-slate-50 text-right text-xs font-bold text-slate-500">
                                        <tr>
                                            <th class="w-10 px-4 py-2.5"><input type="checkbox" data-voucher-check-all class="h-4 w-4 rounded border-slate-300"></th>
                                            <th class="px-3 py-2.5">القطعة</th>
                                            <th class="px-3 py-2.5">العيار / الوزن</th>
                                            <th class="px-3 py-2.5">{{ $costLabel }}</th>
                                        </tr>
                                    </thead>
                                    <tbody data-voucher-list class="divide-y divide-slate-100"></tbody>
                                </table>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
                                <span class="text-xs font-semibold text-slate-500">المحدد: <b data-voucher-checked-count>0</b></span>
                                <button type="button" data-voucher-add disabled class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-50">
                                    <i data-lucide="plus" class="h-4 w-4"></i> إضافة إلى سند المرتجع
                                </button>
                            </div>
                        </div>
                        <p class="hidden text-xs text-slate-400" data-voucher-empty>لا توجد قطع متبقية للإرجاع في هذا السند.</p>
                    </div>
                @endif
                <div class="border-b border-slate-100 p-4">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">أضف قطعة</label>
                    <div class="relative">
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" autocomplete="off" data-item-search
                                placeholder="اكتب كود القطعة أو الرقم الإضافي أو رقم الموديل..."
                                class="{{ $field }} ps-9">
                        </div>
                        <div data-item-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                            <div data-item-results class="max-h-72 overflow-y-auto p-1.5"></div>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="w-10 px-4 py-3"></th>
                                <th class="px-3 py-3">القطعة</th>
                                <th class="px-3 py-3">{{ $documentLabel }}</th>
                                <th class="px-3 py-3">العيار / الوزن</th>
                                <th class="px-3 py-3">{{ $costLabel }}</th>
                                <th class="px-3 py-3">سبب الإرجاع</th>
                            </tr>
                        </thead>
                        <tbody data-items-box class="divide-y divide-slate-100">
                            <tr data-empty-row>
                                <td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لم تتم إضافة أي قطعة بعد — استخدم مربع البحث أعلاه.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    @if ($supportsWeightPool ?? false)
        {{-- المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن" — قسم إضافي اختياري (opt-in
        عبر $supportsWeightPool)، لا يظهر إلا بالمسارات اللي تُفعّله صراحة (لم يُمرَّر
        لباقي المسارات، فتبقى بلا أي تغيير). يجب أن يبقى داخل نفس <form> عشان حقوله
        hidden ترسل مع بقية المرتجع بطلب واحد. $weightPoolPartial يحدد أي نسخة من قسم
        الوزن تُستخدم — كل مسار عنده نسخته الخاصة لأن اسم حقل السطر الأصلي يختلف
        (sales_invoice_line_id / purchase_invoice_line_id / offer_voucher_line_id)،
        راجع المرحلة 6 (مرتجع الشراء/الأمانة) لتفاصيل التعميم. --}}
        @include($weightPoolPartial ?? 'partials._sales-return-weight-pool-lines', ['initialWeightLines' => $initialWeightLines ?? []])
    @endif
</form>

<script>
(function () {
    var form = document.querySelector('[data-return-picker]');
    if (!form || form.dataset.bound === '1') return;
    form.dataset.bound = '1';

    var itemsUrl = form.dataset.itemsUrl;
    var documentLabel = form.dataset.documentLabel;
    var sourceInvoiceId = form.dataset.sourceInvoiceId || '';
    var initialItems = [];
    var oldLineIds = [];
    var oldReasons = {};
    try { initialItems = JSON.parse(form.dataset.initialItems || '[]'); } catch (e) { initialItems = []; }
    try { oldLineIds = JSON.parse(form.dataset.oldLineIds || '[]').map(Number); } catch (e) { oldLineIds = []; }
    try { oldReasons = JSON.parse(form.dataset.oldReasons || '{}'); } catch (e) { oldReasons = {}; }
    var initialItemsApplied = false;
    var partyIdInput = document.getElementById('party_id');
    var partyTypeInput = document.getElementById('party_type');
    var noticeBox = form.querySelector('[data-notice-box]');
    var noticeTitle = form.querySelector('[data-notice-title]');
    var noticeText = form.querySelector('[data-notice-text]');
    var noticeIcon = noticeBox.querySelector('i[data-lucide]');
    var pickerWrap = form.querySelector('[data-picker-wrap]');
    var itemsBox = form.querySelector('[data-items-box]');
    var availableBadge = form.querySelector('[data-available-badge]');
    var availableCountEl = form.querySelector('[data-available-count]');
    var submitBtn = form.querySelector('[data-submit-btn]');
    var countEl = form.querySelector('[data-selected-count]');
    var totalEl = form.querySelector('[data-selected-total]');
    var settlementType = form.querySelector('[data-settlement-type]');
    var refundAccount = form.querySelector('[data-refund-account]');
    var settlementHelp = form.querySelector('[data-settlement-help]');

    function updateSettlementFields() {
        if (!settlementType) return;
        var needsAccount = settlementType.value === 'cash_refund' || settlementType.value === 'reopen_reservation';
        if (refundAccount) refundAccount.classList.toggle('hidden', !needsAccount);
        var refundAccountSelect = refundAccount ? refundAccount.querySelector('select') : null;
        if (refundAccountSelect) refundAccountSelect.required = settlementType.value === 'cash_refund';
        var help = {
            cash_refund: 'يُدائن الحساب المختار بكامل مبلغ المرتجع.',
            receivable_reversal: 'يُخفض رصيد المديونية القائمة على العميل، ولا يُستخدم للمبالغ المسددة.',
            customer_credit: 'يُثبت التزاماً على الشركة باسم العميل حتى يتم صرفه لاحقاً.',
            reopen_reservation: 'متاح للمرتجع الكامل؛ يعيد العربون ويحجز القطعة، ويرد الباقي إن كان مدفوعاً أو يلغي مديونيته.'
        };
        if (settlementHelp) settlementHelp.textContent = help[settlementType.value] || '';
    }

    if (settlementType) settlementType.addEventListener('change', updateSettlementFields);
    updateSettlementFields();

    var voucherMode = form.dataset.voucherMode === '1';
    var itemSearchInput = form.querySelector('[data-item-search]');
    var itemDropdown = form.querySelector('[data-item-dropdown]');
    var itemResultsBox = form.querySelector('[data-item-results]');

    var currentPool = [];
    var addedItems = {};
    var currentResults = [];
    var highlightedIndex = -1;

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function formatNumber(n) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function normalize(str) {
        return (str || '').toString().toLowerCase();
    }

    function setNotice(title, text, icon) {
        pickerWrap.classList.add('hidden');
        noticeBox.classList.remove('hidden');
        availableBadge.classList.add('hidden');
        noticeTitle.textContent = title;
        noticeText.textContent = text;
        if (icon) noticeIcon.setAttribute('data-lucide', icon);
        if (window.lucide) window.lucide.createIcons();
    }

    function resetAdded() {
        addedItems = {};
        itemsBox.innerHTML = '<tr data-empty-row><td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لم تتم إضافة أي قطعة بعد — استخدم مربع البحث أعلاه.</td></tr>';
        itemSearchInput.value = '';
        setDropdownOpen(false);
        updateSummary();
    }

    function updateSummary() {
        var inputs = itemsBox.querySelectorAll('input[name="line_ids[]"]');
        var total = 0;
        inputs.forEach(function (i) { total += parseFloat(i.dataset.cost || '0'); });

        // المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": أسطر مرتجع الوزن (إن وُجدت —
        // فقط لو $supportsWeightPool مفعّل) تُحتسب أيضًا بعدّاد/إجمالي القطع المضافة وبتفعيل
        // زر الحفظ — بدون أسطر وزن (باقي أنواع المرتجعات) القيم الإضافية = صفر دائمًا، فلا
        // أثر على سلوكها الحالي. data-weight-return-cost تحمل القيمة المالية المحسوبة
        // (وليس الوزن نفسه) — تُحدَّث من _sales-return-weight-pool-lines.blade.php.
        var weightAmounts = form.querySelectorAll('[data-weight-return-amount]');
        var weightCount = 0;
        var weightTotal = 0;
        weightAmounts.forEach(function (i) {
            var val = parseFloat(i.value) || 0;
            if (val > 0) { weightCount++; weightTotal += parseFloat(i.dataset.cost || '0'); }
        });

        countEl.textContent = inputs.length + weightCount;
        totalEl.textContent = formatNumber(total + weightTotal);
        submitBtn.disabled = (inputs.length + weightCount) === 0;
    }

    function setDropdownOpen(open) {
        itemDropdown.classList.toggle('hidden', !open);
        if (!open) highlightedIndex = -1;
    }

    function resultButtons() {
        return Array.prototype.slice.call(itemResultsBox.querySelectorAll('button'));
    }

    function highlightOption(index) {
        var buttons = resultButtons();
        if (!buttons.length) { highlightedIndex = -1; return; }
        if (index < 0) index = buttons.length - 1;
        if (index >= buttons.length) index = 0;
        highlightedIndex = index;
        buttons.forEach(function (btn, i) {
            btn.classList.toggle('bg-[#7F1D2D]/[0.055]', i === highlightedIndex);
        });
        buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
    }

    function searchPool(q) {
        q = normalize(q).trim();
        if (!q) return [];
        return currentPool.filter(function (item) {
            if (addedItems[item.line_id]) return false;
            var firstAdded = Object.values(addedItems)[0];
            if (!voucherMode && firstAdded && Number(firstAdded.invoice_id) !== Number(item.invoice_id)) return false;
            return normalize(item.item_code).indexOf(q) !== -1
                || normalize(item.extra_number).indexOf(q) !== -1
                || normalize(item.model_number).indexOf(q) !== -1
                || normalize(item.name).indexOf(q) !== -1;
        }).slice(0, 8);
    }

    function renderDropdown(list) {
        itemResultsBox.replaceChildren();
        currentResults = list;
        highlightedIndex = -1;

        if (!list.length) {
            var empty = document.createElement('div');
            empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
            empty.textContent = 'لا توجد نتائج مطابقة';
            itemResultsBox.appendChild(empty);
            setDropdownOpen(true);
            return;
        }

        list.forEach(function (item) {
            var opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#7F1D2D]/[0.055]';
            var thumb = item.image
                ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
                : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';
            var idBits = [];
            if (item.extra_number) idBits.push('إضافي: ' + item.extra_number);
            if (item.model_number) idBits.push('موديل: ' + item.model_number);

            opt.innerHTML = thumb +
                '<span class="min-w-0 flex-1">' +
                    '<span class="flex items-center gap-2">' +
                        '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                        '<span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-500">' + escapeHtml(item.invoice_no) + '</span>' +
                    '</span>' +
                    '<span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + (idBits.length ? ' • ' + escapeHtml(idBits.join(' • ')) : '') + '</span>' +
                '</span>' +
                '<span class="shrink-0 text-xs font-bold text-slate-600">' + formatNumber(item.cost) + '</span>';
            opt.addEventListener('mousedown', function (e) {
                e.preventDefault();
                addItem(item);
            });
            itemResultsBox.appendChild(opt);
        });
        setDropdownOpen(true);
        if (window.lucide) window.lucide.createIcons();
    }

    function addItem(item) {
        if (addedItems[item.line_id]) return;
        var firstAdded = Object.values(addedItems)[0];
        if (!voucherMode && firstAdded && Number(firstAdded.invoice_id) !== Number(item.invoice_id)) return;
        addedItems[item.line_id] = item;

        var emptyRow = itemsBox.querySelector('[data-empty-row]');
        if (emptyRow) emptyRow.remove();

        var thumb = item.image
            ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
            : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';
        var weightBits = [];
        if (item.karat) weightBits.push(item.karat + ' عيار');
        if (item.weight_g) weightBits.push(item.weight_g + ' جم');

        var tr = document.createElement('tr');
        tr.dataset.row = item.line_id;
        tr.innerHTML =
            '<td class="px-4 py-3">' +
                '<input type="hidden" name="line_ids[]" value="' + item.line_id + '" data-cost="' + item.cost + '">' +
                '<button type="button" data-remove-item class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-500" title="إزالة"><i data-lucide="x" class="h-4 w-4"></i></button>' +
            '</td>' +
            '<td class="px-3 py-3">' +
                '<div class="flex items-center gap-2.5">' + thumb +
                    '<div class="min-w-0">' +
                        '<p class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</p>' +
                        '<p class="font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</p>' +
                    '</div>' +
                '</div>' +
            '</td>' +
            '<td class="px-3 py-3"><span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">' + escapeHtml(item.invoice_no) + '</span></td>' +
            '<td class="px-3 py-3 text-xs text-slate-600">' + (weightBits.length ? escapeHtml(weightBits.join(' / ')) : '—') + '</td>' +
            '<td class="px-3 py-3 text-xs font-bold text-slate-700">' + formatNumber(item.cost) + '</td>' +
            '<td class="px-3 py-3"><input type="text" name="reasons[' + item.line_id + ']" placeholder="اختياري" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs outline-none transition focus:border-[#A8B0BB]"></td>';

        itemsBox.appendChild(tr);
        tr.querySelector('[data-remove-item]').addEventListener('click', function () {
            delete addedItems[item.line_id];
            tr.remove();
            if (voucherMode) renderVoucherSelect();
            if (!itemsBox.querySelector('tr')) {
                itemsBox.innerHTML = '<tr data-empty-row><td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لم تتم إضافة أي قطعة بعد — استخدم مربع البحث أعلاه.</td></tr>';
            }
            updateSummary();
        });

        itemSearchInput.value = '';
        setDropdownOpen(false);
        itemSearchInput.focus();
        if (window.lucide) window.lucide.createIcons();
        updateSummary();
    }

    itemSearchInput.addEventListener('input', function () {
        var q = itemSearchInput.value.trim();
        if (!q) { setDropdownOpen(false); return; }
        renderDropdown(searchPool(q));
    });

    itemSearchInput.addEventListener('focus', function () {
        var q = itemSearchInput.value.trim();
        if (q) renderDropdown(searchPool(q));
    });

    itemSearchInput.addEventListener('keydown', function (e) {
        var isOpen = !itemDropdown.classList.contains('hidden');

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen || !currentResults.length) return;
            highlightOption(highlightedIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen || !currentResults.length) return;
            highlightOption(highlightedIndex - 1);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (!isOpen || !currentResults.length) return;
            var item = currentResults[highlightedIndex >= 0 ? highlightedIndex : 0];
            if (item) addItem(item);
        } else if (e.key === 'Escape') {
            setDropdownOpen(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (!itemDropdown.contains(e.target) && e.target !== itemSearchInput) setDropdownOpen(false);
    });

    // وضع «السند ثم القطع»: اختيار سند → علامات صح → إضافة للجدول السفلي → سند آخر لنفس الطرف.
    var voucherSelect = form.querySelector('[data-voucher-select]');
    var voucherListWrap = form.querySelector('[data-voucher-list-wrap]');
    var voucherList = form.querySelector('[data-voucher-list]');
    var voucherCheckAll = form.querySelector('[data-voucher-check-all]');
    var voucherAddBtn = form.querySelector('[data-voucher-add]');
    var voucherCheckedCount = form.querySelector('[data-voucher-checked-count]');
    var voucherEmpty = form.querySelector('[data-voucher-empty]');

    function voucherGroups() {
        var groups = {};
        var order = [];
        currentPool.forEach(function (item) {
            if (addedItems[item.line_id]) return;
            var key = String(item.invoice_id);
            if (!groups[key]) { groups[key] = { id: key, no: item.invoice_no, items: [] }; order.push(key); }
            groups[key].items.push(item);
        });
        return order.map(function (k) { return groups[k]; });
    }

    function renderVoucherSelect() {
        if (!voucherMode || !voucherSelect) return;
        var previous = voucherSelect.value;
        var groups = voucherGroups();
        voucherSelect.innerHTML = '<option value="">اختر ' + escapeHtml(documentLabel) + '...</option>' + groups.map(function (g) {
            return '<option value="' + escapeHtml(g.id) + '">' + escapeHtml(g.no) + ' — ' + g.items.length + ' قطعة</option>';
        }).join('');
        if (previous && groups.some(function (g) { return g.id === previous; })) voucherSelect.value = previous;
        renderVoucherList();
    }

    function updateVoucherChecked() {
        var boxes = voucherList.querySelectorAll('input[type="checkbox"]');
        var checked = voucherList.querySelectorAll('input[type="checkbox"]:checked').length;
        voucherCheckedCount.textContent = checked;
        voucherAddBtn.disabled = checked === 0;
        voucherCheckAll.checked = boxes.length > 0 && checked === boxes.length;
    }

    function renderVoucherList() {
        voucherList.innerHTML = '';
        voucherCheckAll.checked = false;
        var id = voucherSelect.value;
        var group = voucherGroups().filter(function (g) { return g.id === id; })[0];
        voucherListWrap.classList.toggle('hidden', !group);
        voucherEmpty.classList.toggle('hidden', !(id && !group));
        if (!group) { updateVoucherChecked(); return; }
        group.items.forEach(function (item) {
            var bits = [];
            if (item.karat) bits.push(item.karat + ' عيار');
            if (item.weight_g) bits.push(item.weight_g + ' جم');
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td class="px-4 py-2.5"><input type="checkbox" value="' + item.line_id + '" class="h-4 w-4 rounded border-slate-300"></td>' +
                '<td class="px-3 py-2.5"><p class="text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</p><p class="font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</p></td>' +
                '<td class="px-3 py-2.5 text-xs text-slate-600">' + (bits.length ? escapeHtml(bits.join(' / ')) : '—') + '</td>' +
                '<td class="px-3 py-2.5 text-xs font-bold text-slate-700">' + formatNumber(item.cost) + '</td>';
            tr.querySelector('input').addEventListener('change', updateVoucherChecked);
            voucherList.appendChild(tr);
        });
        updateVoucherChecked();
    }

    if (voucherMode && voucherSelect) {
        voucherSelect.addEventListener('change', renderVoucherList);
        voucherCheckAll.addEventListener('change', function () {
            voucherList.querySelectorAll('input[type="checkbox"]').forEach(function (c) { c.checked = voucherCheckAll.checked; });
            updateVoucherChecked();
        });
        voucherAddBtn.addEventListener('click', function () {
            var ids = Array.prototype.map.call(voucherList.querySelectorAll('input[type="checkbox"]:checked'), function (c) { return Number(c.value); });
            currentPool.filter(function (item) { return ids.indexOf(Number(item.line_id)) !== -1; }).forEach(addItem);
            renderVoucherSelect();
        });
    }

    function loadItems() {
        var partyId = partyIdInput.value;
        resetAdded();

        if (!sourceInvoiceId && !partyId) {
            currentPool = [];
            form.dispatchEvent(new CustomEvent('return-picker:weight-lines', { detail: { weightLines: [] } }));
            setNotice('اختر عميلًا أو موردًا أولًا', 'هنا بتقدر تضيف قطع للمرتجع من كل ' + documentLabel + ' مُرحّلة لهذا الطرف.', 'user-search');
            return;
        }

        setNotice('جارِ البحث...', 'يتم تحميل القطع المتاحة للإرجاع لهذا الطرف.', 'loader');

        var url = new URL(itemsUrl, window.location.origin);
        if (sourceInvoiceId) {
            url.searchParams.set('invoice_id', sourceInvoiceId);
        } else {
            url.searchParams.set('party_type', partyTypeInput.value);
            url.searchParams.set('party_id', partyId);
        }

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!sourceInvoiceId && partyIdInput.value !== partyId) return;
                currentPool = data.items || [];

                // المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": يُبَث دائمًا (حتى لو ما فيه
                // قطع قطعة مفردة قابلة للإرجاع أصلًا) — قسم الوزن مستقل تمامًا عن noticeBox/
                // pickerWrap أدناه، فلا يتأثر بأي return مبكر تحته.
                form.dispatchEvent(new CustomEvent('return-picker:weight-lines', { detail: { weightLines: data.weight_lines || [] } }));

                var pendingItems = oldLineIds.length
                    ? currentPool.filter(function (item) { return oldLineIds.indexOf(Number(item.line_id)) !== -1; })
                    : initialItems;
                var hasPendingInitial = !initialItemsApplied && pendingItems.length > 0;

                if (!data.invoices_count && !hasPendingInitial) {
                    setNotice('لا توجد ' + documentLabel + ' مُرحّلة لهذا الطرف', 'رحّل ' + documentLabel + ' لهذا الطرف أولًا قبل ما تقدر تنشئ مرتجع منه.', 'file-x');
                    return;
                }
                if (!currentPool.length && !hasPendingInitial) {
                    setNotice('لا توجد قطع متاحة للإرجاع', 'كل قطع هذا الطرف تم بيعها أو إرجاعها أو تسديد قيمتها مسبقًا.', 'package-x');
                    return;
                }

                pickerWrap.classList.remove('hidden');
                noticeBox.classList.add('hidden');
                availableBadge.classList.toggle('hidden', !currentPool.length);
                availableBadge.classList.toggle('inline-flex', !!currentPool.length);
                availableCountEl.textContent = currentPool.length;
                renderVoucherSelect();

                if (hasPendingInitial) {
                    initialItemsApplied = true;
                    pendingItems.forEach(function (item) {
                        addItem(item);
                        var reason = oldLineIds.length ? oldReasons[item.line_id] : item.reason;
                        if (reason) {
                            var reasonInput = itemsBox.querySelector('input[name="reasons[' + item.line_id + ']"]');
                            if (reasonInput) reasonInput.value = reason;
                        }
                    });
                }

                renderVoucherSelect();
                if (window.lucide) window.lucide.createIcons();
                if (firstError) focusFirstError();
                else itemSearchInput.focus();
            })
            .catch(function () {
                currentPool = [];
                form.dispatchEvent(new CustomEvent('return-picker:weight-lines', { detail: { weightLines: [] } }));
                setNotice('حدث خطأ', 'تعذّر تحميل القطع، حاول مرة أخرى.', 'triangle-alert');
            });
    }

    form.addEventListener('submit', function (e) {
        var hasItems = itemsBox.querySelectorAll('input[name="line_ids[]"]').length > 0;
        var hasWeightLines = form.querySelectorAll('[data-weight-return-amount]').length
            && Array.prototype.some.call(form.querySelectorAll('[data-weight-return-amount]'), function (i) { return (parseFloat(i.value) || 0) > 0; });
        if (!hasItems && !hasWeightLines) {
            e.preventDefault();
        }
    });

    form.addEventListener('weight-return-lines:changed', updateSummary);

    var firstError = form.dataset.firstError || '';
    function focusFirstError() {
        if (!firstError) return;
        var baseError = firstError.split('.')[0];
        var errorTarget = baseError === 'line_ids'
            ? itemSearchInput
            : (['party_id', 'party_type'].indexOf(baseError) !== -1
                ? document.getElementById('party_search')
                : form.querySelector('[name="' + baseError + '"]'));
        if (errorTarget) {
            errorTarget.classList.add('border-red-400', 'ring-4', 'ring-red-100');
            window.setTimeout(function () {
                errorTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (!errorTarget.disabled && errorTarget.type !== 'hidden') errorTarget.focus({ preventScroll: true });
            }, 120);
        }
    }

    partyIdInput.addEventListener('change', loadItems);
    loadItems();
    focusFirstError();
})();
</script>
