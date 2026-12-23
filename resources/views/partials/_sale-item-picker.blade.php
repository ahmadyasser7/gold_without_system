@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-300 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $searchUrl = $searchUrl ?? route('items.search', ['status' => 'in_stock']);
    $initialItems = $initialItems ?? [];
    $lockedItemIds = $lockedItemIds ?? [];
    $maxItems = $maxItems ?? null;
    $pickerLabel = $pickerLabel ?? 'أضف قطعة من المخزون (المتوفرة فقط)';
@endphp

<div data-sale-item-picker data-search-url="{{ $searchUrl }}" data-initial-items="{{ json_encode($initialItems) }}" data-locked-item-ids="{{ json_encode(array_values($lockedItemIds)) }}" data-max-items="{{ $maxItems }}">
    <div class="border-b border-slate-100 p-4">
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $pickerLabel }}</label>
        <div class="relative">
            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" autocomplete="off" data-item-search
                placeholder="اكتب كود القطعة أو الرقم الإضافي أو رقم الموديل..."
                class="{{ $field }} ps-9">
            <div data-item-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                <div data-item-results class="max-h-72 overflow-y-auto p-1.5"></div>
            </div>
        </div>
    </div>

    <div class="border-b border-slate-100 p-4" data-pricing-tool>
        <label class="mb-2 block text-xs font-semibold text-slate-600">طريقة تحديد سعر البيع</label>
        <div class="mb-3 inline-flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1">
            <button type="button" data-pricing-tab-btn="manual" class="pricing-tab-btn rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-[#CDD3DA] shadow-sm transition">يدوي</button>
            <button type="button" data-pricing-tab-btn="weight" class="pricing-tab-btn rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">حسب الوزن</button>
            <button type="button" data-pricing-tab-btn="margin" class="pricing-tab-btn rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">التكلفة + هامش</button>
            <button type="button" data-pricing-tab-btn="card" class="pricing-tab-btn rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">سعر الكرت</button>
        </div>

        <div class="mb-3 hidden items-center gap-2" data-apply-scope-toggle>
            <span class="text-[11px] font-semibold text-slate-500">نطاق التطبيق:</span>
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                <button type="button" data-apply-scope-btn="all" class="apply-scope-btn rounded-md bg-[#7F1D2D] px-2.5 py-1 text-[11px] font-bold text-[#CDD3DA] shadow-sm transition">كل القطع</button>
                <button type="button" data-apply-scope-btn="selected" class="apply-scope-btn rounded-md px-2.5 py-1 text-[11px] font-bold text-slate-500 transition hover:bg-slate-100">قطع محددة</button>
            </div>
        </div>

        <div data-pricing-panel="manual" class="text-[11px] text-slate-400">عدّل سعر كل قطعة مباشرة من عمود "{{ $priceLabel ?? 'سعر الوحدة' }}" بالجدول أدناه.</div>

        <div data-pricing-panel="weight" class="hidden space-y-3">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">سعر جرام الذهب</label>
                    <input type="number" step="0.01" min="0" data-weight-price-gold class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none transition focus:border-[#A8B0BB]">
                </div>
                <div data-variant-price-inputs class="contents"></div>
            </div>
            <button type="button" data-apply-weight-pricing class="rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#681825]">تطبيق على كل القطع</button>
            <p class="text-[11px] text-slate-400">السعر = (وزن الذهب × سعر الجرام) + مجموع (قيمة كل متغير × سعر وحدته). حقول المتغيرات تظهر تلقائيًا حسب القطع المضافة.</p>
        </div>

        <div data-pricing-panel="margin" class="hidden space-y-3">
            <div class="flex flex-wrap items-end gap-3">
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                    <button type="button" data-margin-type-btn="percentage" class="margin-type-btn rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-[#CDD3DA] shadow-sm transition">نسبة مئوية</button>
                    <button type="button" data-margin-type-btn="fixed" class="margin-type-btn rounded-lg px-3 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100">مبلغ ثابت</button>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500" data-margin-value-label>نسبة الهامش %</label>
                    <input type="number" step="0.01" data-margin-value class="w-32 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none transition focus:border-[#A8B0BB]">
                </div>
                <button type="button" data-apply-margin-pricing class="rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#681825]">تطبيق على كل القطع</button>
            </div>
            <p class="text-[11px] text-slate-400">السعر = تكلفة القطعة + (التكلفة × النسبة%) — أو تكلفة القطعة + مبلغ ثابت.</p>
        </div>

        <div data-pricing-panel="card" class="hidden space-y-2">
            <button type="button" data-apply-card-pricing class="rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#681825]">تطبيق سعر الكرت على كل القطع</button>
            <p class="text-[11px] text-slate-400">يستخدم سعر البطاقة المسجّل مسبقًا لكل قطعة (إن وُجد لها سعر كرت).</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[1300px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="hidden w-10 px-3 py-3" data-col="select"></th>
                    <th class="w-10 px-4 py-3"></th>
                    <th class="px-3 py-3">الصورة</th>
                    <th class="px-3 py-3">القطعة</th>
                    <th class="px-3 py-3">الصنف</th>
                    <th class="px-3 py-3">الرقم الإضافي</th>
                    <th class="px-3 py-3">رقم الموديل</th>
                    <th class="px-3 py-3">العيار / الوزن</th>
                    <th class="px-3 py-3">المتغيرات</th>
                    <th class="px-3 py-3">{{ $priceLabel ?? 'سعر الوحدة' }}</th>
                    <th class="px-3 py-3">الإجمالي</th>
                </tr>
            </thead>
            <tbody data-items-box class="divide-y divide-slate-100">
                <tr data-empty-row>
                    <td colspan="11" class="px-5 py-10 text-center text-xs text-slate-400">لم تُضف أي قطعة بعد — استخدم مربع البحث أعلاه.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="fixed inset-x-0 bottom-6 z-[1300] hidden justify-center" data-floating-apply-wrap>
    <button type="button" data-floating-apply-btn class="flex items-center gap-2 rounded-full bg-[#7F1D2D] px-6 py-3 text-sm font-extrabold text-[#CDD3DA] shadow-[0_10px_30px_rgba(0,0,0,.3)] transition hover:bg-[#681825]">
        <i data-lucide="check" class="h-4 w-4"></i>
        تطبيق على <span data-floating-apply-count>0</span> قطعة محددة
    </button>
</div>

<script>
(function () {
    document.querySelectorAll('[data-sale-item-picker]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var searchUrl = root.dataset.searchUrl;
        var maxItems = parseInt(root.dataset.maxItems || '0', 10) || null;
        var itemsBox = root.querySelector('[data-items-box]');
        var searchInput = root.querySelector('[data-item-search]');
        var dropdown = root.querySelector('[data-item-dropdown]');
        var resultsBox = root.querySelector('[data-item-results]');

        var addedItems = {};
        var lockedItemIds = [];
        try { lockedItemIds = JSON.parse(root.dataset.lockedItemIds || '[]').map(String); } catch (e) { lockedItemIds = []; }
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

        function notifyChanged() {
            renderVariantPriceInputs();
            var warehouseIds = Array.from(new Set(Object.values(addedItems)
                .map(function (item) { return parseInt(item.warehouse_id || '0', 10); })
                .filter(Boolean)));
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true, detail: { warehouseIds: warehouseIds } }));
        }

        // يمنع بيع القطعة بسعر أقل من تكلفتها — تنبيه فوري بالفرونت-إند فقط (تحقق السيرفر
        // بـSalesInvoiceController::assertPricesNotBelowCost() هو الإلزامي الفعلي).
        function updatePriceValidity(tr) {
            var priceInput = tr.querySelector('[data-unit-price]');
            var cost = parseFloat(tr.dataset.cost) || 0;
            var price = parseFloat(priceInput.value) || 0;
            var belowCost = price > 0 && price < cost;
            priceInput.classList.toggle('border-red-400', belowCost);
            priceInput.classList.toggle('text-red-600', belowCost);
            priceInput.title = belowCost ? 'السعر أقل من تكلفة القطعة (' + formatNumber(cost) + ')' : '';
        }

        function setLinePrice(id, value) {
            var tr = itemsBox.querySelector('tr[data-row="' + id + '"]');
            if (!tr) return;
            var priceInput = tr.querySelector('[data-unit-price]');
            var totalCell = tr.querySelector('[data-line-total]');
            var rounded = Math.round((value + Number.EPSILON) * 100) / 100;
            if (isNaN(rounded)) rounded = 0;
            priceInput.value = rounded.toFixed(2);
            updatePriceValidity(tr);
            totalCell.textContent = formatNumber(rounded);
        }

        var pricingTool = root.querySelector('[data-pricing-tool]');
        var pricingPanels = pricingTool.querySelectorAll('[data-pricing-panel]');
        var pricingTabBtns = pricingTool.querySelectorAll('[data-pricing-tab-btn]');
        var variantPriceInputsWrap = pricingTool.querySelector('[data-variant-price-inputs]');
        var marginTypeBtns = pricingTool.querySelectorAll('[data-margin-type-btn]');
        var marginValueInput = pricingTool.querySelector('[data-margin-value]');
        var marginValueLabel = pricingTool.querySelector('[data-margin-value-label]');
        var marginType = 'percentage';

        var scopeToggleWrap = pricingTool.querySelector('[data-apply-scope-toggle]');
        var scopeBtns = pricingTool.querySelectorAll('[data-apply-scope-btn]');
        var applyScope = 'all';
        var floatingApplyWrap = document.querySelector('[data-floating-apply-wrap]');
        var floatingApplyBtn = floatingApplyWrap ? floatingApplyWrap.querySelector('[data-floating-apply-btn]') : null;
        var floatingApplyCount = floatingApplyWrap ? floatingApplyWrap.querySelector('[data-floating-apply-count]') : null;
        if (floatingApplyWrap && floatingApplyWrap.parentElement !== document.body) {
            document.body.appendChild(floatingApplyWrap);
        }

        function setActiveButton(buttons, activeBtn) {
            buttons.forEach(function (b) {
                var active = b === activeBtn;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
                b.classList.toggle('hover:bg-slate-100', !active);
            });
        }

        function selectedItemIds() {
            return Array.prototype.slice.call(root.querySelectorAll('[data-row-select]:checked')).map(function (cb) { return cb.value; });
        }

        function updateFloatingApply() {
            if (!floatingApplyWrap) return;
            var count = selectedItemIds().length;
            if (floatingApplyCount) floatingApplyCount.textContent = count;
            var show = applyScope === 'selected' && count > 0;
            floatingApplyWrap.classList.toggle('hidden', !show);
            floatingApplyWrap.classList.toggle('flex', show);
        }

        function setApplyScope(scope) {
            applyScope = scope;
            scopeBtns.forEach(function (b) {
                var active = b.dataset.applyScopeBtn === scope;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            root.querySelectorAll('[data-col="select"]').forEach(function (el) {
                el.classList.toggle('hidden', scope !== 'selected');
            });
            ['[data-apply-weight-pricing]', '[data-apply-margin-pricing]', '[data-apply-card-pricing]'].forEach(function (sel) {
                var btn = pricingTool.querySelector(sel);
                if (btn) btn.classList.toggle('hidden', scope === 'selected');
            });
            updateFloatingApply();
        }

        scopeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setApplyScope(btn.dataset.applyScopeBtn);
            });
        });

        root.addEventListener('change', function (e) {
            if (e.target.matches('[data-row-select]')) updateFloatingApply();
        });

        pricingTabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tab = btn.dataset.pricingTabBtn;
                setActiveButton(pricingTabBtns, btn);
                pricingPanels.forEach(function (p) {
                    p.classList.toggle('hidden', p.dataset.pricingPanel !== tab);
                });
                if (scopeToggleWrap) scopeToggleWrap.classList.toggle('hidden', tab === 'manual');
                if (tab === 'manual') {
                    setApplyScope('all');
                }
                if (tab === 'weight') renderVariantPriceInputs();
            });
        });

        marginTypeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                marginType = btn.dataset.marginTypeBtn;
                setActiveButton(marginTypeBtns, btn);
                marginValueLabel.textContent = marginType === 'percentage' ? 'نسبة الهامش %' : 'المبلغ الثابت';
            });
        });

        function distinctVariantLabels() {
            var labels = {};
            Object.keys(addedItems).forEach(function (id) {
                (addedItems[id].variants || []).forEach(function (v) { labels[v.label] = true; });
            });
            return Object.keys(labels);
        }

        function renderVariantPriceInputs() {
            if (!variantPriceInputsWrap) return;
            var labels = distinctVariantLabels();
            var existingValues = {};
            variantPriceInputsWrap.querySelectorAll('[data-variant-price]').forEach(function (inp) {
                existingValues[inp.dataset.variantPrice] = inp.value;
            });
            variantPriceInputsWrap.innerHTML = labels.map(function (label) {
                var val = existingValues[label] || '';
                return '<div><label class="mb-1 block text-[11px] font-semibold text-slate-500">سعر وحدة ' + escapeHtml(label) + '</label>' +
                    '<input type="number" step="0.01" min="0" data-variant-price="' + escapeHtml(label) + '" value="' + escapeHtml(val) + '" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none transition focus:border-[#A8B0BB]"></div>';
            }).join('');
        }

        function applyWeightPricing(targetIds) {
            var goldPrice = parseFloat(pricingTool.querySelector('[data-weight-price-gold]').value) || 0;
            var variantPrices = {};
            variantPriceInputsWrap.querySelectorAll('[data-variant-price]').forEach(function (inp) {
                variantPrices[inp.dataset.variantPrice] = parseFloat(inp.value) || 0;
            });

            targetIds.forEach(function (id) {
                var item = addedItems[id];
                if (!item) return;
                var total = (parseFloat(item.weight_g) || 0) * goldPrice;
                (item.variants || []).forEach(function (v) {
                    total += (parseFloat(v.value) || 0) * (variantPrices[v.label] || 0);
                });
                setLinePrice(id, total);
            });
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true }));
        }

        function applyMarginPricing(targetIds) {
            var marginVal = parseFloat(marginValueInput.value) || 0;
            targetIds.forEach(function (id) {
                var item = addedItems[id];
                if (!item) return;
                var cost = parseFloat(item.cost) || 0;
                var total = marginType === 'percentage' ? cost + (cost * marginVal / 100) : cost + marginVal;
                setLinePrice(id, total);
            });
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true }));
        }

        function applyCardPricing(targetIds) {
            targetIds.forEach(function (id) {
                var item = addedItems[id];
                if (!item || item.card_price === null || item.card_price === undefined) return;
                setLinePrice(id, item.card_price);
            });
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true }));
        }

        function allItemIds() {
            return Object.keys(addedItems);
        }

        pricingTool.querySelector('[data-apply-weight-pricing]').addEventListener('click', function () {
            applyWeightPricing(allItemIds());
        });

        pricingTool.querySelector('[data-apply-margin-pricing]').addEventListener('click', function () {
            applyMarginPricing(allItemIds());
        });

        pricingTool.querySelector('[data-apply-card-pricing]').addEventListener('click', function () {
            applyCardPricing(allItemIds());
        });

        if (floatingApplyBtn) {
            floatingApplyBtn.addEventListener('click', function () {
                var ids = selectedItemIds();
                if (!ids.length) return;
                var activePanel = pricingTool.querySelector('[data-pricing-panel]:not(.hidden)');
                var tab = activePanel ? activePanel.dataset.pricingPanel : 'manual';
                if (tab === 'weight') applyWeightPricing(ids);
                else if (tab === 'margin') applyMarginPricing(ids);
                else if (tab === 'card') applyCardPricing(ids);
            });
        }

        function setDropdownOpen(open) {
            dropdown.classList.toggle('hidden', !open);
            if (!open) highlightedIndex = -1;
        }

        function resultButtons() {
            return Array.prototype.slice.call(resultsBox.querySelectorAll('button'));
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

        function renderDropdown(list) {
            resultsBox.replaceChildren();
            if (maxItems && Object.keys(addedItems).length >= maxItems) {
                var limitMessage = document.createElement('div');
                limitMessage.className = 'px-3 py-4 text-center text-xs font-bold text-amber-700';
                limitMessage.textContent = 'هذا المستند يقبل قطعة واحدة فقط — أزل القطعة الحالية لاستبدالها.';
                resultsBox.appendChild(limitMessage);
                setDropdownOpen(true);
                return;
            }
            currentResults = list.filter(function (item) { return !addedItems[item.id]; });
            highlightedIndex = -1;

            if (!currentResults.length) {
                var empty = document.createElement('div');
                empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
                empty.textContent = 'لا توجد نتائج مطابقة';
                resultsBox.appendChild(empty);
                setDropdownOpen(true);
                return;
            }

            currentResults.forEach(function (item) {
                var opt = document.createElement('button');
                opt.type = 'button';
                opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#7F1D2D]/[0.055]';
                var thumb = item.image
                    ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
                    : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';

                var weightBits = [];
                if (item.karat) weightBits.push(item.karat + ' عيار');
                if (item.weight_g) weightBits.push(item.weight_g + ' جم');
                var variantBits = (item.variants || []).map(function (v) {
                    return escapeHtml(v.label) + ': ' + escapeHtml(v.value);
                });
                var detailBits = weightBits.concat(variantBits);
                var detailLine = detailBits.length
                    ? '<span class="mt-0.5 block truncate text-[11px] text-slate-500">' + detailBits.join(' · ') + '</span>'
                    : '';

                opt.innerHTML = thumb +
                    '<span class="min-w-0 flex-1">' +
                        '<span class="flex items-center gap-2">' +
                            '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                            (item.condition === 'used' ? '<span class="shrink-0 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">مستعمل</span>' : '') +
                        '</span>' +
                        '<span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</span>' +
                        detailLine +
                    '</span>' +
                    '<span class="shrink-0 text-xs font-bold text-slate-600">' + formatNumber(item.sell_price) + '</span>';
                opt.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    addItem(item);
                });
                resultsBox.appendChild(opt);
            });
            setDropdownOpen(true);
            if (window.lucide) window.lucide.createIcons();
        }

        function addItem(item) {
            if (addedItems[item.id]) return;
            if (maxItems && Object.keys(addedItems).length >= maxItems) return;
            addedItems[item.id] = item;

            var emptyRow = itemsBox.querySelector('[data-empty-row]');
            if (emptyRow) emptyRow.remove();

            var thumb = item.image
                ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
                : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';
            var weightBits = [];
            if (item.karat) weightBits.push(item.karat + ' عيار');
            if (item.weight_g) weightBits.push(item.weight_g + ' جم');
            var variantsHtml = (item.variants || []).length
                ? '<div class="flex flex-wrap gap-1">' + item.variants.map(function (v) {
                    return '<span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">' + escapeHtml(v.label) + ': ' + escapeHtml(v.value) + '</span>';
                  }).join('') + '</div>'
                : '<span class="text-xs text-slate-400">—</span>';

            var tr = document.createElement('tr');
            var isLocked = lockedItemIds.indexOf(String(item.id)) !== -1;
            tr.dataset.row = item.id;
            tr.dataset.cost = item.cost || 0;
            tr.dataset.weight = String(item.weight_g || 0).replace(/,/g, '');
            tr.dataset.condition = item.condition || 'new';
            tr.innerHTML =
                '<td class="hidden px-3 py-3" data-col="select"><input type="checkbox" data-row-select value="' + item.id + '" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"></td>' +
                '<td class="px-4 py-3">' +
                    '<input type="hidden" name="lines[' + item.id + '][jewelry_item_id]" value="' + item.id + '">' +
                    (isLocked
                        ? '<span class="inline-flex h-7 items-center gap-1 rounded-lg bg-amber-50 px-2 text-[10px] font-bold text-amber-700" title="القطعة مرتبطة بالحجز"><i data-lucide="lock" class="h-3 w-3"></i> محجوزة</span>'
                        : '<button type="button" data-remove-item class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-500 transition hover:bg-red-100 hover:text-red-600" title="إزالة"><i data-lucide="x" class="h-4 w-4"></i></button>') +
                '</td>' +
                '<td class="px-3 py-3">' + thumb + '</td>' +
                '<td class="px-3 py-3">' +
                    '<p class="flex items-center gap-1.5 truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') +
                        (item.condition === 'used' ? '<span class="shrink-0 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">مستعمل</span>' : '') +
                    '</p>' +
                    '<p class="font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</p>' +
                '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600">' + escapeHtml(item.category || '—') + '</td>' +
                '<td class="px-3 py-3 font-mono text-xs text-slate-600">' + escapeHtml(item.extra_number || '—') + '</td>' +
                '<td class="px-3 py-3 font-mono text-xs text-slate-600">' + escapeHtml(item.model_number || '—') + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600">' + (weightBits.length ? escapeHtml(weightBits.join(' / ')) : '—') + '</td>' +
                '<td class="px-3 py-3">' + variantsHtml + '</td>' +
                '<td class="px-3 py-3">' +
                    '<input type="number" step="0.01" min="' + (parseFloat(item.cost) || 0) + '" name="lines[' + item.id + '][unit_price]" value="' + (parseFloat(item.sell_price) || 0).toFixed(2) + '" data-unit-price class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB]">' +
                '</td>' +
                '<td class="px-3 py-3 text-xs font-extrabold text-[#7F1D2D]" data-line-total>' + formatNumber(item.sell_price) + '</td>';

            itemsBox.appendChild(tr);

            var priceInput = tr.querySelector('[data-unit-price]');
            var totalCell = tr.querySelector('[data-line-total]');
            priceInput.addEventListener('input', function () {
                totalCell.textContent = formatNumber(parseFloat(priceInput.value) || 0);
                updatePriceValidity(tr);
                notifyChanged();
            });
            updatePriceValidity(tr);

            var removeButton = tr.querySelector('[data-remove-item]');
            if (removeButton) removeButton.addEventListener('click', function () {
                delete addedItems[item.id];
                tr.remove();
                if (!itemsBox.querySelector('tr')) {
                    itemsBox.innerHTML = '<tr data-empty-row><td colspan="11" class="px-5 py-10 text-center text-xs text-slate-400">لم تُضف أي قطعة بعد — استخدم مربع البحث أعلاه.</td></tr>';
                }
                updateFloatingApply();
                syncItemLimit();
                notifyChanged();
            });

            searchInput.value = '';
            setDropdownOpen(false);
            searchInput.focus();
            if (window.lucide) window.lucide.createIcons();
            syncItemLimit();
            notifyChanged();
        }

        function syncItemLimit() {
            if (!maxItems) return;
            var reached = Object.keys(addedItems).length >= maxItems;
            searchInput.disabled = reached;
            searchInput.placeholder = reached
                ? 'تم اختيار القطعة — أزلها لاستبدالها'
                : 'اكتب كود القطعة أو الرقم الإضافي أو رقم الموديل...';
            searchInput.classList.toggle('cursor-not-allowed', reached);
            searchInput.classList.toggle('opacity-60', reached);
            if (reached) setDropdownOpen(false);
        }

        try {
            var initialItems = JSON.parse(root.dataset.initialItems || '[]');
        } catch (e) {
            initialItems = [];
        }
        initialItems.forEach(function (item) {
            addItem(item);
            if (item.unit_price !== undefined && item.unit_price !== null) setLinePrice(item.id, item.unit_price);
        });

        var searchTimer, controller;
        searchInput.addEventListener('input', function () {
            var term = searchInput.value.trim();
            window.clearTimeout(searchTimer);
            if (controller) controller.abort();
            if (!term) { setDropdownOpen(false); return; }

            searchTimer = window.setTimeout(function () {
                controller = new AbortController();
                var url = new URL(searchUrl, window.location.origin);
                url.searchParams.set('q', term);
                fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
                    .then(function (r) { return r.json(); })
                    .then(renderDropdown)
                    .catch(function (e) { if (e.name !== 'AbortError') setDropdownOpen(false); });
            }, 250);
        });

        searchInput.addEventListener('focus', function () {
            if (searchInput.value.trim() && resultsBox.children.length) setDropdownOpen(true);
        });

        searchInput.addEventListener('keydown', function (e) {
            var isOpen = !dropdown.classList.contains('hidden');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                highlightOption(highlightedIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                highlightOption(highlightedIndex - 1);
            } else if (e.key === 'Enter') {
                // قارئ الباركود يرسل الكود ثم Enter خلال أجزاء من الثانية (قبل نتيجة البحث المؤجَّل 250ms)،
                // فلا تُترك القطعة بدون إضافة: Enter يبحث فورًا ويضيف القطعة المطابقة تمامًا بالكود/الرقم الإضافي/المودل
                e.preventDefault();
                if (isOpen && currentResults.length && highlightedIndex >= 0) {
                    addItem(currentResults[highlightedIndex]);
                    return;
                }
                var typed = searchInput.value.trim();
                if (!typed) return;
                window.clearTimeout(searchTimer);
                if (controller) controller.abort();
                controller = new AbortController();
                var enterUrl = new URL(searchUrl, window.location.origin);
                enterUrl.searchParams.set('q', typed);
                fetch(enterUrl, { headers: { Accept: 'application/json' }, signal: controller.signal })
                    .then(function (r) { return r.json(); })
                    .then(function (list) {
                        var needle = typed.toLowerCase();
                        var exact = list.filter(function (it) {
                            return [it.item_code, it.extra_number, it.model_number].some(function (v) { return v && String(v).toLowerCase() === needle; });
                        });
                        var pick = exact.length === 1 ? exact[0] : (list.length === 1 ? list[0] : null);
                        if (pick) {
                            addItem(pick);
                            searchInput.value = '';
                            setDropdownOpen(false);
                        } else {
                            renderDropdown(list);
                        }
                    })
                    .catch(function (err) { if (err.name !== 'AbortError') setDropdownOpen(false); });
            } else if (e.key === 'Escape') {
                setDropdownOpen(false);
            }
        });

        // لا إرسال بلا قطع: رسالة واضحة هنا بدل "حقل البنود مطلوب" من الخادم
        var ownerForm = root.closest('form');
        if (ownerForm) {
            ownerForm.addEventListener('submit', function (e) {
                if (ownerForm.querySelector('input[name^="lines["]')) return;
                e.preventDefault();
                var warn = root.querySelector('[data-no-lines-warning]');
                if (!warn) {
                    warn = document.createElement('p');
                    warn.setAttribute('data-no-lines-warning', '');
                    warn.className = 'mb-3 rounded-xl bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700';
                    warn.textContent = 'أضف قطعة واحدة على الأقل قبل الحفظ (ابحث بالكود ثم اختر القطعة من القائمة).';
                    root.insertBefore(warn, root.firstChild);
                }
                searchInput.focus();
                warn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        }

        root.addEventListener('picker:add-items', function (e) {
            ((e.detail && e.detail.items) || []).forEach(function (item) { addItem(item); });
        });

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && e.target !== searchInput) setDropdownOpen(false);
        });
    });
})();
</script>
