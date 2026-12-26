@php
    $existingLines = $existingLines ?? collect();
    // سند الشراء يمرّر true: المستودع مرحلة مستقلة تُختار عند إنشاء الفاتورة منه، فتُخفى حقوله من كل بطاقات القطع.
    $hideWarehouse = $hideWarehouse ?? false;
    $warehouses = $warehouses ?? collect();
    $linesPageSize = 50;
    // ميزة (الإعدادات ← مميزات): في التعديل تُخفى القطع المسجّلة سابقًا (تبقى في النموذج وتُحفظ كما هي) ويظهر مربع قطعة جديدة فقط.
    $hideExisting = ($editMode ?? false) && $existingLines->isNotEmpty()
        && \App\Support\DocumentEditFeatures::hideExistingLinesOnEdit();
    $linesPaginate = ! $hideExisting && $existingLines->count() > $linesPageSize;
    // خريطة [معرّف التصنيف => العيار] لتصنيفات "ذهب بالوزن" فقط — تُستخدم بجافاسكربت لعرض
    // سعر الذهب اليومي المرجعي بجانب حقل التكلفة (مرحلة 8)، بدون طلب إضافي لكل سطر.
    $weightPoolCategoryKarats = collect($categories)->where('tracking_mode', 'weight_pool')
        ->mapWithKeys(fn ($cat) => [(string) $cat->id => $cat->karat])
        ->all();
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <h3 class="flex items-center gap-2 text-sm font-bold text-slate-700">
        <i data-lucide="list" class="h-4 w-4 text-[#7F1D2D]"></i>
        القطع
    </h3>
    <div class="flex flex-wrap gap-2">
        <button type="button" data-collapse-all-lines class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">طي الكل</button>
        <button type="button" data-expand-all-lines class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">فتح الكل</button>
        <button type="button" id="apply-pricing-all-btn" title="يأخذ إعدادات حاسبة السعر من أول قطعة ويطبّقها على كل القطع" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">تطبيق نفس التسعير على الكل</button>
        <button type="button" id="add-line-btn" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-4 py-2 text-xs font-extrabold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i> إضافة قطعة
        </button>
    </div>
</div>

@if ($linesPaginate)
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/50 px-3.5 py-2.5 text-xs font-semibold text-amber-800" data-lines-pager>
        <span>
            <i data-lucide="info" class="-mt-0.5 inline h-3.5 w-3.5"></i>
            عدد القطع كبير ({{ $existingLines->count() }}) — مقسّمة لصفحات لتخفيف الحمل على المتصفح. كل القطع بكل الصفحات بتُحفظ عند الضغط "حفظ".
        </span>
        <div class="flex items-center gap-1.5">
            <button type="button" data-lines-page-prev class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 font-bold text-amber-800 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-40">السابق</button>
            <span data-lines-page-label class="px-1.5 font-extrabold"></span>
            <button type="button" data-lines-page-next class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 font-bold text-amber-800 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-40">التالي</button>
        </div>
    </div>
@endif

@if ($hideExisting)
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-3.5 py-2.5 text-xs font-semibold text-emerald-800" data-existing-lines-note>
        <span><i data-lucide="eye-off" class="-mt-0.5 inline h-3.5 w-3.5"></i>
            {{ $existingLines->count() }} قطعة مسجّلة سابقًا في هذا السند مخفية وتبقى محفوظة كما هي. أضف القطع الجديدة في المربع أدناه.</span>
        <button type="button" data-toggle-existing-lines class="rounded-lg border border-emerald-300 bg-white px-2.5 py-1.5 font-bold text-emerald-800 transition hover:bg-emerald-100">عرض القطع السابقة</button>
    </div>
@endif

<div id="lines-container" class="mt-3" data-category-karats="{{ json_encode($weightPoolCategoryKarats) }}" @if($linesPaginate) data-page-size="{{ $linesPageSize }}" @endif>
    @if ($hideExisting)
        <div id="existing-lines-wrap" style="display:none">
            @foreach ($existingLines as $li => $line)
                @include('purchases._line-card', ['li' => $li, 'line' => $line, 'categories' => $categories, 'warehouses' => $warehouses, 'variantDefinitions' => $variantDefinitions, 'lineImageUrl' => $lineImageUrl ?? null, 'withLineIds' => $withLineIds ?? false, 'hideWarehouse' => $hideWarehouse, 'page' => $linesPaginate ? intdiv($li, $linesPageSize) : 0])
            @endforeach
        </div>
        <div data-new-line-slot>
            @include('purchases._line-card', ['li' => $existingLines->count(), 'line' => null, 'categories' => $categories, 'warehouses' => $warehouses, 'variantDefinitions' => $variantDefinitions, 'lineImageUrl' => $lineImageUrl ?? null, 'withLineIds' => $withLineIds ?? false, 'hideWarehouse' => $hideWarehouse])
        </div>
    @else
    @forelse ($existingLines as $li => $line)
        @include('purchases._line-card', ['li' => $li, 'line' => $line, 'categories' => $categories, 'warehouses' => $warehouses, 'variantDefinitions' => $variantDefinitions, 'lineImageUrl' => $lineImageUrl ?? null, 'withLineIds' => $withLineIds ?? false, 'hideWarehouse' => $hideWarehouse, 'page' => $linesPaginate ? intdiv($li, $linesPageSize) : 0])
    @empty
        @include('purchases._line-card', ['li' => 0, 'line' => null, 'categories' => $categories, 'warehouses' => $warehouses, 'variantDefinitions' => $variantDefinitions, 'lineImageUrl' => $lineImageUrl ?? null, 'withLineIds' => $withLineIds ?? false, 'hideWarehouse' => $hideWarehouse])
    @endforelse
    @endif
</div>

@if ($linesPaginate)
    <div class="mt-3 flex items-center justify-center gap-1.5" data-lines-pager>
        <button type="button" data-lines-page-prev class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">السابق</button>
        <span data-lines-page-label class="px-1.5 text-xs font-extrabold text-slate-600"></span>
        <button type="button" data-lines-page-next class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">التالي</button>
    </div>
@endif

<div class="mt-2 text-xs font-semibold text-slate-400" id="lines-count-footer"></div>

<template id="line-template">
    @include('purchases._line-card', ['li' => '__li__', 'line' => null, 'categories' => $categories, 'warehouses' => $warehouses, 'variantDefinitions' => $variantDefinitions, 'lineImageUrl' => $lineImageUrl ?? null, 'withLineIds' => $withLineIds ?? false, 'hideWarehouse' => $hideWarehouse])
</template>

{{-- مودال إضافة سريعة لتصنيف ذهب بالوزن جديد — واحد فقط بالصفحة، يُفتح من زر "+" بجانب حقل
     "تصنيف الذهب" بأي سطر (موجود أو مُضاف لاحقًا عبر add-line-btn). --}}
@include('partials._quick-add-weight-category-modal')

<script>
(function () {
    var linesContainer = document.getElementById('lines-container');
    var lineTemplate = document.getElementById('line-template');
    var addLineBtn = document.getElementById('add-line-btn');
    var collapseAllBtn = document.querySelector('[data-collapse-all-lines]');
    var expandAllBtn = document.querySelector('[data-expand-all-lines]');
    var applyPricingAllBtn = document.getElementById('apply-pricing-all-btn');
    var countFooter = document.getElementById('lines-count-footer');
    var lineCounter = {{ max($existingLines->count(), 1) }};
    var pageSize = parseInt(linesContainer.dataset.pageSize || '0', 10) || 0;
    var currentPage = 0;

    // سعر الذهب اليومي (مرحلة 8) — نص مرجعي فقط بجانب حقل التكلفة الإجمالية، بدون أي تأثير
    // على الحقل نفسه (التكلفة تبقى يدوية بالكامل). يُجلب مرة واحدة فقط لكل تحميل صفحة.
    var categoryKarats = {};
    try { categoryKarats = JSON.parse(linesContainer.dataset.categoryKarats || '{}'); } catch (e) {}
    var goldPricesPromise = null;
    function loadGoldPrices() {
        if (!goldPricesPromise) {
            goldPricesPromise = fetch('{{ route('gold-price.current') }}', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .catch(function () { return { prices: {}, stale: true, fetched_at: null }; });
        }
        return goldPricesPromise;
    }

    function updateGoldPriceHint(card) {
        var hint = card.querySelector('[data-wp-cost-hint]');
        if (!hint) return;

        var wrap = card.querySelector('.line-weight-category');
        var field = wrap ? wrap.querySelector('[data-ss-field]') : null;
        var categoryId = field ? field.value : '';
        var karat = categoryId ? categoryKarats[categoryId] : null;

        if (!karat) {
            hint.classList.add('hidden');
            return;
        }

        hint.textContent = 'جارِ جلب سعر اليوم لعيار ' + karat + '...';
        hint.classList.remove('hidden');

        loadGoldPrices().then(function (data) {
            // تحقق إن التصنيف المختار لسه نفسه (المستخدم ما بدّله وقت انتظار الطلب)
            var stillField = wrap ? wrap.querySelector('[data-ss-field]') : null;
            if (!stillField || stillField.value !== categoryId) return;

            var price = data && data.prices ? data.prices[karat] : null;
            if (!price) {
                hint.textContent = 'سعر اليوم لعيار ' + karat + ' غير متاح حاليًا.';
                hint.classList.remove('text-amber-600');
                hint.classList.add('text-slate-400');
                return;
            }

            var priceText = Number(price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            var text = 'سعر اليوم المقترح لعيار ' + karat + ': ' + priceText + ' ر.س/جرام (مرجعي فقط)';
            if (data.stale) text += ' — آخر سعر محفوظ، تعذّر التحديث اللحظي';

            hint.textContent = text;
            hint.classList.toggle('text-amber-600', !!data.stale);
            hint.classList.toggle('text-slate-400', !data.stale);
        });
    }

    function normalizeEnglishDigits(value) {
        return String(value ?? '')
            .replace(/[٠-٩]/g, function (digit) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)); })
            .replace(/[۰-۹]/g, function (digit) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)); });
    }

    function normalizeLineField(field) {
        if (!field || typeof field.value !== 'string' || field.type === 'file') return;
        var normalized = normalizeEnglishDigits(field.value);
        if (normalized !== field.value) field.value = normalized;
    }

    function insertNormalizedText(field, text) {
        try {
            if (typeof field.selectionStart === 'number' && typeof field.setRangeText === 'function') {
                field.setRangeText(text, field.selectionStart, field.selectionEnd, 'end');
            } else {
                field.value += text;
            }
        } catch (error) {
            field.value += text;
        }
        field.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function setActiveToggle(group, activeBtn) {
        group.querySelectorAll('button').forEach(function (btn) {
            var active = btn === activeBtn;
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-[#CDD3DA]', active);
        });
    }

    function clearManualPrice(calcRoot) {
        var card = calcRoot.closest('.line-card');
        if (!card) return;
        var targetInput = card.querySelector('input[data-price-target="' + calcRoot.dataset.priceTarget + '"]');
        if (targetInput) targetInput.dataset.manualPrice = '0';
    }

    // تنبيه بصري فقط (بلا منع): سعر بيع أو كرت أقل من التكلفة الإجمالية = خسارة على القطعة.
    function refreshPriceWarnings(card) {
        var cost = parseFloat(card.querySelector('.line-cost')?.value) || 0;
        var additionalCost = parseFloat(card.querySelector('.line-additional-cost')?.value) || 0;
        var totalCost = cost + additionalCost;
        card.querySelectorAll('[data-price-warning-for]').forEach(function (note) {
            var input = card.querySelector('input[data-price-target="' + note.dataset.priceWarningFor + '"]');
            var raw = input ? input.value : '';
            var price = parseFloat(raw);
            var below = raw !== '' && !isNaN(price) && totalCost > 0 && price < totalCost;
            note.classList.toggle('hidden', !below);
            if (input) input.classList.toggle('border-amber-400', below);
        });
    }

    // سعر كتبه المستخدم بيده لا تدهسه الحاسبة إلا لو لمس الحاسبة نفسها (force) — بدونها كان
    // تعديل التكلفة يستبدل السعر اليدوي بصمت.
    function recomputeMiniCalc(calcRoot, force) {
        var card = calcRoot.closest('.line-card');
        if (!card) return;

        var mode = calcRoot.dataset.mode || 'multiply';
        var valueInput = calcRoot.querySelector('.calc-value-input');
        var rawValue = valueInput.value;
        if (mode !== 'copy_sell' && rawValue === '') return;

        var sellPriceInput = card.querySelector('.line-sell-price');
        var target = calcRoot.dataset.priceTarget;
        var targetInput = card.querySelector('input[data-price-target="' + target + '"]');
        if (targetInput && targetInput.dataset.manualPrice === '1' && force !== true) return;
        if (mode === 'copy_sell' && (!sellPriceInput || sellPriceInput.value === '')) {
            if (targetInput) {
                targetInput.value = '';
                notifyChanged();
            }
            return;
        }

        var value = parseFloat(rawValue) || 0;
        var base = calcRoot.dataset.base || 'cost';

        var cost = parseFloat(card.querySelector('.line-cost')?.value) || 0;
        var additionalCost = parseFloat(card.querySelector('.line-additional-cost')?.value) || 0;
        var baseAmount = base === 'total_cost' ? (cost + additionalCost) : cost;

        var result = mode === 'copy_sell'
            ? (parseFloat(sellPriceInput.value) || 0)
            : (mode === 'percent' ? baseAmount * (1 + (value / 100)) : baseAmount * value);
        result = Math.round(result * 100) / 100;

        if (targetInput) {
            targetInput.value = result;
            refreshPriceWarnings(card);

            if (target === 'sell_price') {
                var cardCalc = card.querySelector('.price-mini-calc[data-price-target="card_price"]');
                if (cardCalc && cardCalc.dataset.mode === 'copy_sell') {
                    recomputeMiniCalc(cardCalc);
                }
            }

            notifyChanged();
        }
    }

    function syncCalcControls(calcRoot) {
        var copyingSellPrice = calcRoot.dataset.mode === 'copy_sell';
        var valueInput = calcRoot.querySelector('.calc-value-input');
        var baseGroup = calcRoot.querySelector('.calc-base-group');
        if (valueInput) {
            valueInput.disabled = copyingSellPrice;
            valueInput.classList.toggle('opacity-40', copyingSellPrice);
        }
        if (baseGroup) {
            baseGroup.classList.toggle('pointer-events-none', copyingSellPrice);
            baseGroup.classList.toggle('opacity-40', copyingSellPrice);
        }
    }

    function applyPricingToAllCards() {
        var cards = linesContainer.querySelectorAll('.line-card');
        if (cards.length < 2) return;

        var sourceCard = cards[0];
        ['sell_price', 'card_price'].forEach(function (target) {
            var sourceCalc = sourceCard.querySelector('.price-mini-calc[data-price-target="' + target + '"]');
            if (!sourceCalc) return;
            var value = sourceCalc.querySelector('.calc-value-input').value;

            var mode = sourceCalc.dataset.mode;
            if (mode !== 'copy_sell' && value === '') return;
            var base = sourceCalc.dataset.base;

            cards.forEach(function (card) {
                if (card === sourceCard) return;
                // بطاقة قطعة مقفلة ماليًا (تصحيح فاتورة مُرحّلة): أسعارها للقراءة فقط، فالتطبيق
                // الجماعي يتخطاها بدل ما يكتب فيها قيمة يرفضها الخادم بعدين.
                if (card.querySelector('.line-cost')?.readOnly) return;
                var calc = card.querySelector('.price-mini-calc[data-price-target="' + target + '"]');
                if (!calc) return;

                calc.dataset.mode = mode;
                calc.dataset.base = base;
                calc.querySelector('.calc-value-input').value = value;

                var modeBtn = calc.querySelector('.calc-mode-btn[data-mode="' + mode + '"]');
                if (modeBtn) setActiveToggle(modeBtn.parentElement, modeBtn);
                var baseBtn = calc.querySelector('.calc-base-btn[data-base="' + base + '"]');
                if (baseBtn) setActiveToggle(baseBtn.parentElement, baseBtn);

                syncCalcControls(calc);
                // «تطبيق نفس التسعير على الكل» طلب صريح من المستخدم، فيتجاوز علامة السعر اليدوي
                clearManualPrice(calc);
                recomputeMiniCalc(calc, true);
                refreshPriceWarnings(card);
            });
        });
    }

    function renumber() {
        linesContainer.querySelectorAll('.line-card').forEach(function (card, idx) {
            var span = card.querySelector('.line-index');
            if (span) span.textContent = idx + 1;
        });
        var count = linesContainer.querySelectorAll('.line-card').length;
        countFooter.textContent = count + ' قطعة';
    }

    function searchSelectLabel(wrap) {
        // wrap صارت wrapper لحقل ذكي (x-search-select) بدل select عادي — نقرأ القيمة من
        // حقل الـhidden ونقرأ الاسم الظاهر من data-ss-display بدل عناصر <option> الأصلية.
        if (!wrap) return '';
        var field = wrap.querySelector('[data-ss-field]');
        var display = wrap.querySelector('[data-ss-display]');
        return (field && field.value && display) ? display.textContent : '';
    }

    function updateSummaryChip(card) {
        var chip = card.querySelector('.line-summary-chip');
        var lineType = (card.querySelector('.line-type-input') || {}).value || 'serialized';

        if (lineType === 'weight_pool') {
            var weightCategoryName = searchSelectLabel(card.querySelector('.line-weight-category'));
            var weightG = parseFloat(card.querySelector('.line-weight-g')?.value) || 0;
            var weightCost = parseFloat(card.querySelector('.line-weight-cost')?.value) || 0;
            chip.textContent = weightCategoryName
                ? (weightCategoryName + ' — ' + weightG.toFixed(3) + ' جم — ' + weightCost.toFixed(2) + ' ر.س')
                : 'ذهب بالوزن — قطعة جديدة';
            return;
        }

        var nameInput = card.querySelector('.line-name');
        var cost = parseFloat(card.querySelector('.line-cost')?.value) || 0;
        var categoryName = searchSelectLabel(card.querySelector('.line-category'));
        var label = (nameInput.value || '').trim() || categoryName;
        chip.textContent = label ? (label + ' — ' + cost.toFixed(2) + ' ر.س') : 'قطعة جديدة';
    }

    // يبدّل بين قسم "قطعة مفردة" وقسم "ذهب بالوزن" بكل بطاقة سطر — يُعطّل (disabled) حقول
    // القسم غير النشط بدل مجرد إخفائها بصريًا، لأن حقلًا مخفيًا بـCSS يبقى يُرسَل مع الفورم
    // ما لم يكن disabled صراحة (وهذا يحل تعارض الاسم المشترك بين حقلي التصنيف بالقسمين).
    function setLineTypePanels(card, mode) {
        card.querySelectorAll('.line-type-btn').forEach(function (btn) {
            var active = btn.dataset.lineType === mode;
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-[#CDD3DA]', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-slate-500', !active);
        });

        card.querySelectorAll('.line-type-panel').forEach(function (panel) {
            var isActive = panel.dataset.lineTypePanel === mode;
            panel.classList.toggle('hidden', !isActive);
            panel.querySelectorAll('input, textarea, select').forEach(function (fieldEl) {
                fieldEl.disabled = !isActive;
            });
        });

        var typeInput = card.querySelector('.line-type-input');
        if (typeInput) typeInput.value = mode;

        updateSummaryChip(card);
    }

    function notifyChanged() {
        linesContainer.dispatchEvent(new CustomEvent('lines:changed', { bubbles: true }));
    }

    function toggleCard(card, forceOpen) {
        var body = card.querySelector('.line-card-body');
        var chevron = card.querySelector('.toggle-chevron');
        if (typeof forceOpen === 'boolean') {
            body.classList.toggle('hidden', !forceOpen);
            chevron.style.transform = forceOpen ? 'rotate(0deg)' : 'rotate(-90deg)';
        } else {
            var isHidden = body.classList.toggle('hidden');
            chevron.style.transform = isHidden ? 'rotate(-90deg)' : 'rotate(0deg)';
        }
    }

    function totalPages() {
        if (!pageSize) return 1;
        var count = linesContainer.querySelectorAll('.line-card').length;
        return Math.max(1, Math.ceil(count / pageSize));
    }

    function showPage(n) {
        if (!pageSize) return;
        var pages = totalPages();
        currentPage = Math.min(Math.max(n, 0), pages - 1);

        linesContainer.querySelectorAll('.line-card').forEach(function (card) {
            var cardPage = parseInt(card.dataset.page || '0', 10);
            card.style.display = cardPage === currentPage ? '' : 'none';
        });

        document.querySelectorAll('[data-lines-page-label]').forEach(function (el) {
            el.textContent = 'صفحة ' + (currentPage + 1) + ' من ' + pages;
        });
        document.querySelectorAll('[data-lines-page-prev]').forEach(function (btn) {
            btn.disabled = currentPage === 0;
        });
        document.querySelectorAll('[data-lines-page-next]').forEach(function (btn) {
            btn.disabled = currentPage >= pages - 1;
        });
    }

    if (pageSize) {
        document.querySelectorAll('[data-lines-page-prev]').forEach(function (btn) {
            btn.addEventListener('click', function () { showPage(currentPage - 1); });
        });
        document.querySelectorAll('[data-lines-page-next]').forEach(function (btn) {
            btn.addEventListener('click', function () { showPage(currentPage + 1); });
        });
        showPage(0);
    }

    function wireCard(card) {
        card.querySelectorAll('input, textarea').forEach(normalizeLineField);

        var initialLineType = (card.querySelector('.line-type-input') || {}).value || 'serialized';
        setLineTypePanels(card, initialLineType);
        if (initialLineType === 'weight_pool') updateGoldPriceHint(card);

        card.querySelectorAll('.price-mini-calc').forEach(function (calcRoot) {
            syncCalcControls(calcRoot);
            if (calcRoot.dataset.mode === 'copy_sell') recomputeMiniCalc(calcRoot);
        });
        refreshPriceWarnings(card);

        var profitShareToggle = card.querySelector('.profit-share-toggle');
        var profitShareFields = card.querySelector('.profit-share-fields');
        var profitShareInput = card.querySelector('.profit-share-percent');
        var profitShareStatus = card.querySelector('.profit-share-status');
        if (profitShareToggle && profitShareFields && profitShareInput) {
            var syncProfitShare = function () {
                var enabled = profitShareToggle.checked;
                profitShareFields.classList.toggle('hidden', !enabled);
                profitShareInput.disabled = !enabled;
                profitShareInput.required = enabled;
                if (profitShareStatus) {
                    profitShareStatus.textContent = enabled ? 'مفعّل' : 'غير مفعّل';
                    profitShareStatus.classList.toggle('text-[#16856B]', enabled);
                    profitShareStatus.classList.toggle('text-slate-500', !enabled);
                }
            };
            profitShareToggle.addEventListener('change', syncProfitShare);
            syncProfitShare();
        }

        var newPreviewsBox = card.querySelector('.line-images-new-preview');
        var fileInput = card.querySelector('.line-images-input');
        if (fileInput && newPreviewsBox) {
            fileInput.addEventListener('change', function () {
                newPreviewsBox.innerHTML = '';
                Array.from(fileInput.files).forEach(function (file) {
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        var img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'h-14 w-14 rounded-lg border-2 border-[#A8B0BB]/60 object-cover';
                        newPreviewsBox.appendChild(img);
                    };
                    reader.readAsDataURL(file);
                });
            });
        }

        // «اسحب صور المنتج هنا» تعمل فعلًا: الإفلات يُسند الملفات للـinput ويطلق change
        var dropZone = card.querySelector('.line-images-drop');
        if (dropZone && fileInput && dropZone.dataset.dropBound !== '1') {
            dropZone.dataset.dropBound = '1';
            ['dragenter', 'dragover'].forEach(function (ev) {
                dropZone.addEventListener(ev, function (e) {
                    e.preventDefault();
                    dropZone.classList.add('border-[#A8B0BB]', 'bg-[#A8B0BB]/[0.06]');
                });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                dropZone.addEventListener(ev, function (e) {
                    e.preventDefault();
                    dropZone.classList.remove('border-[#A8B0BB]', 'bg-[#A8B0BB]/[0.06]');
                });
            });
            dropZone.addEventListener('drop', function (e) {
                if (!e.dataTransfer || !e.dataTransfer.files.length) return;
                var dt = new DataTransfer();
                Array.prototype.forEach.call(e.dataTransfer.files, function (f) {
                    if (f.type && f.type.indexOf('image/') === 0) dt.items.add(f);
                });
                fileInput.files = dt.files;
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    }

    // إفلات ملف خارج مناطق الرفع يفتحه المتصفح مكان الصفحة ويضيّع كل ما أُدخل — يُمنع هنا
    if (!window.__lineFileDropGuard) {
        window.__lineFileDropGuard = true;
        ['dragover', 'drop'].forEach(function (ev) {
            window.addEventListener(ev, function (e) {
                var hasFiles = e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') !== -1;
                if (hasFiles && !e.defaultPrevented) e.preventDefault();
            });
        });
    }

    addLineBtn.addEventListener('click', function () {
        var html = lineTemplate.innerHTML.replaceAll('__li__', lineCounter++);
        var wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        var card = wrapper.firstElementChild;
        if (pageSize) card.dataset.page = String(currentPage);
        linesContainer.appendChild(card);
        wireCard(card);
        renumber();
        notifyChanged();
        if (window.lucide) window.lucide.createIcons();
        if (window.bindSearchSelects) window.bindSearchSelects();
    });

    linesContainer.querySelectorAll('.line-card').forEach(wireCard);

    // وضع «إخفاء القطع السابقة»: مربع القطعة الجديدة لا يُرسل ولا يُلزِم حقوله حتى يلمسه المستخدم،
    // فيُحفظ تعديل رأس السند وحده دون أن يطالبه المتصفح بتعبئة قطعة فارغة.
    var newSlot = linesContainer.querySelector('[data-new-line-slot]');
    if (newSlot) {
        var setSlotDisabled = function (off) {
            newSlot.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = off; });
        };
        setSlotDisabled(true);
        var armSlot = function () {
            setSlotDisabled(false);
            ['pointerdown', 'focusin', 'keydown'].forEach(function (ev) { newSlot.removeEventListener(ev, armSlot, true); });
            newSlot.querySelectorAll('.price-mini-calc').forEach(syncCalcControls);
            var pr = newSlot.querySelector('.profit-share-toggle');
            if (pr) pr.dispatchEvent(new Event('change'));
        };
        ['pointerdown', 'focusin', 'keydown'].forEach(function (ev) { newSlot.addEventListener(ev, armSlot, true); });
    }
    var toggleExisting = document.querySelector('[data-toggle-existing-lines]');
    var existingWrap = document.getElementById('existing-lines-wrap');
    if (toggleExisting && existingWrap) {
        toggleExisting.addEventListener('click', function () {
            var show = existingWrap.style.display === 'none';
            existingWrap.style.display = show ? '' : 'none';
            toggleExisting.textContent = show ? 'إخفاء القطع السابقة' : 'عرض القطع السابقة';
        });
    }

    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', function () {
            linesContainer.querySelectorAll('.line-card').forEach(function (card) { toggleCard(card, false); });
        });
    }
    if (expandAllBtn) {
        expandAllBtn.addEventListener('click', function () {
            linesContainer.querySelectorAll('.line-card').forEach(function (card) { toggleCard(card, true); });
        });
    }
    if (applyPricingAllBtn) {
        applyPricingAllBtn.addEventListener('click', applyPricingToAllCards);
    }

    linesContainer.addEventListener('click', function (e) {
        if (e.target.closest('[data-toggle-line-card]') && !e.target.closest('.remove-line-btn')) {
            toggleCard(e.target.closest('.line-card'));
        } else if (e.target.closest('.line-type-btn')) {
            var typeBtn = e.target.closest('.line-type-btn');
            var typeCard = typeBtn.closest('.line-card');
            setLineTypePanels(typeCard, typeBtn.dataset.lineType);
            if (typeBtn.dataset.lineType === 'weight_pool') updateGoldPriceHint(typeCard);
        } else if (e.target.classList.contains('remove-variant-btn')) {
            e.target.closest('tr').remove();
            notifyChanged();
        } else if (e.target.closest('.add-variant-btn')) {
            var card = e.target.closest('.line-card');
            var tmpl = card.querySelector('.variant-row-template');
            var body = card.querySelector('.variants-body');
            var vi = body.children.length;
            var html = tmpl.innerHTML.replaceAll('__vi__', vi);
            var wrapper = document.createElement('tbody');
            wrapper.innerHTML = html.trim();
            body.appendChild(wrapper.firstElementChild);
            if (window.lucide) window.lucide.createIcons();
            if (window.bindSearchSelects) window.bindSearchSelects();
        } else if (e.target.closest('.open-weight-category-quick-add')) {
            var quickAddCard = e.target.closest('.line-card');
            var targetWrap = quickAddCard ? quickAddCard.querySelector('.line-weight-category') : null;
            if (window.openWeightCategoryQuickAdd) {
                window.openWeightCategoryQuickAdd(function (category) {
                    var option = { id: category.id, label: category.name, sublabel: category.karat ? 'عيار ' + category.karat : null };
                    categoryKarats[String(category.id)] = category.karat;
                    linesContainer.querySelectorAll('.line-weight-category').forEach(function (wrap) {
                        if (wrap === targetWrap) {
                            if (window.addSearchSelectOption) window.addSearchSelectOption(wrap, option);
                        } else if (window.addSearchSelectOptionSilently) {
                            window.addSearchSelectOptionSilently(wrap, option);
                        }
                    });
                    document.querySelectorAll('[data-weight-pool-empty-warning]').forEach(function (el) { el.remove(); });
                    if (quickAddCard) {
                        updateSummaryChip(quickAddCard);
                        updateGoldPriceHint(quickAddCard);
                    }
                });
            }
        } else if (e.target.closest('.remove-line-btn')) {
            if (linesContainer.querySelectorAll('.line-card').length <= 1) {
                alert('لازم يبقى سطر واحد على الأقل.');
                return;
            }
            e.target.closest('.line-card').remove();
            renumber();
            notifyChanged();
        } else if (e.target.closest('.remove-existing-image-btn')) {
            e.target.closest('[data-existing-image-wrap]').remove();
        } else if (e.target.closest('.calc-mode-btn')) {
            var btn = e.target.closest('.calc-mode-btn');
            var calcRoot = btn.closest('.price-mini-calc');
            calcRoot.dataset.mode = btn.dataset.mode;
            setActiveToggle(btn.parentElement, btn);
            syncCalcControls(calcRoot);
            clearManualPrice(calcRoot);
            recomputeMiniCalc(calcRoot, true);
        } else if (e.target.closest('.calc-base-btn')) {
            var btn = e.target.closest('.calc-base-btn');
            var calcRoot = btn.closest('.price-mini-calc');
            calcRoot.dataset.base = btn.dataset.base;
            setActiveToggle(btn.parentElement, btn);
            clearManualPrice(calcRoot);
            recomputeMiniCalc(calcRoot, true);
        }
    });

    linesContainer.addEventListener('input', function (e) {
        var card = e.target.closest('.line-card');
        if (!card) return;
        normalizeLineField(e.target);
        if (e.target.classList.contains('line-cost') || e.target.classList.contains('line-name')
            || e.target.classList.contains('line-weight-g') || e.target.classList.contains('line-weight-cost')) {
            updateSummaryChip(card);
        }
        if (e.target.classList.contains('calc-value-input')) {
            var editedCalc = e.target.closest('.price-mini-calc');
            clearManualPrice(editedCalc);
            recomputeMiniCalc(editedCalc, true);
        }
        // الكتابة مباشرة بحقل السعر تعلّمه «يدوي» فتتوقف الحاسبة عن دهسه، وتفريغه يرجّعه للحاسبة.
        if (e.target.dataset.priceTarget) {
            e.target.dataset.manualPrice = e.target.value === '' ? '0' : '1';
        }
        if (e.target.classList.contains('line-cost') || e.target.classList.contains('line-additional-cost')) {
            // forEach يمرّر الفهرس كوسيط ثانٍ — تمريره مباشرة كان يجعل الحاسبة الثانية force
            card.querySelectorAll('.price-mini-calc').forEach(function (calcRoot) { recomputeMiniCalc(calcRoot); });
        }
        if (e.target.classList.contains('line-sell-price')) {
            var cardCalc = card.querySelector('.price-mini-calc[data-price-target="card_price"]');
            if (cardCalc && cardCalc.dataset.mode === 'copy_sell') recomputeMiniCalc(cardCalc);
        }
        refreshPriceWarnings(card);
        notifyChanged();
    });
    linesContainer.addEventListener('keydown', function (e) {
        if (!e.target.matches('input, textarea') || e.ctrlKey || e.metaKey || e.altKey) return;
        var normalized = normalizeEnglishDigits(e.key);
        if (normalized === e.key) return;
        e.preventDefault();
        insertNormalizedText(e.target, normalized);
    });
    linesContainer.addEventListener('paste', function (e) {
        if (!e.target.matches('input, textarea')) return;
        var pasted = e.clipboardData?.getData('text') ?? '';
        var normalized = normalizeEnglishDigits(pasted);
        if (normalized === pasted) return;
        e.preventDefault();
        insertNormalizedText(e.target, normalized);
    });
    linesContainer.addEventListener('change', function (e) {
        var card = e.target.closest('.line-card');
        if (!card) return;
        // .line-category بقت على الـwrapper مو على select نفسه (بعد التحويل لحقل ذكي)، والحدث المُطلَق
        // فعليًا مصدره حقل الـhidden جواها — closest() يطلع لأعلى ويلاقي الـwrapper، بعكس classList.contains
        // اللي كانت تتحقق من نفس العنصر المستهدف فقط.
        if (e.target.closest('.line-category') || e.target.closest('.line-weight-category')) updateSummaryChip(card);
        if (e.target.closest('.line-weight-category')) updateGoldPriceHint(card);
        notifyChanged();
    });

    renumber();
    notifyChanged();
})();
</script>

{{-- شريط عائم: «إضافة قطعة» + «حفظ كمسودة» مع خانة «ترحيل»؛ يظهر حين يخرج الزر الثابت من الشاشة (بعد النزول) ويختفي عند رجوعه،
     فلا يصعد المستخدم لكل قطعة ولا ليحفظ. الحفظ والترحيل يمرّان من زر الملخص وخانته نفسيهما (نفس التحقق والتحميل). --}}
<div id="floating-actions" style="display:none" class="fixed bottom-6 left-6 z-40 flex flex-wrap items-center gap-2">
    <button type="button" id="add-line-fab" aria-label="إضافة قطعة" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_12px_28px_rgba(127,29,45,.38)] transition hover:-translate-y-0.5">
        <i data-lucide="plus" class="h-4 w-4"></i> إضافة قطعة
    </button>
    <div id="save-fab-group" style="display:none" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white p-1 shadow-[0_12px_28px_rgba(15,23,42,.18)]">
        <label id="save-fab-post" style="display:none" class="flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-2 text-xs font-bold text-slate-700">
            <input type="checkbox" id="save-fab-post-chk" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
            ترحيل
        </label>
        <button type="button" id="save-fab" class="inline-flex items-center gap-2 rounded-full bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] transition hover:opacity-95">
            <i data-lucide="save" class="h-4 w-4"></i> <span id="save-fab-text">حفظ</span>
        </button>
    </div>
</div>
<script>
(function () {
    var wrap = document.getElementById('floating-actions'), fab = document.getElementById('add-line-fab'), main = document.getElementById('add-line-btn');
    if (!wrap || !fab || !main) return;
    fab.addEventListener('click', function () { main.click(); });

    // الحفظ/الترحيل: يعكس زر الملخص وخانته (إن وُجدا) ويضغطهما فعليًا.
    var mainSave = document.getElementById('summary-save-btn'), mainPost = document.getElementById('summary-post-toggle');
    var saveGroup = document.getElementById('save-fab-group'), saveBtn = document.getElementById('save-fab');
    var saveText = document.getElementById('save-fab-text'), postLabel = document.getElementById('save-fab-post'), postChk = document.getElementById('save-fab-post-chk');
    var mainLabel = document.querySelector('[data-save-label-text]');
    if (mainSave && saveGroup) {
        saveGroup.style.display = 'inline-flex';
        var syncLabel = function () { if (mainLabel) saveText.textContent = mainLabel.textContent.trim(); };
        syncLabel();
        saveBtn.addEventListener('click', function () { mainSave.click(); });
        if (mainPost) {
            postLabel.style.display = 'flex';
            postChk.checked = mainPost.checked;
            postChk.addEventListener('change', function () {
                mainPost.checked = postChk.checked;
                mainPost.dispatchEvent(new Event('change', { bubbles: true }));
                syncLabel();
            });
            mainPost.addEventListener('change', function () { postChk.checked = mainPost.checked; syncLabel(); });
        }
    }

    function sync() {
        var r = main.getBoundingClientRect();
        // الزر الثابت فوق الشاشة (تم النزول عنه) ⇒ أظهر الشريط العائم.
        wrap.style.display = r.bottom < 0 ? 'flex' : 'none';
    }
    window.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync);
    sync();
    if (window.lucide && lucide.createIcons) lucide.createIcons();
})();
</script>
