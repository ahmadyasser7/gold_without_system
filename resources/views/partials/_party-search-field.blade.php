@php
    $fieldKey = $fieldKey ?? 'party';
    $allowTypeToggle = $allowTypeToggle ?? false;
    $allowCashCustomer = $allowCashCustomer ?? false;
    $initialType = old($hiddenTypeName ?? 'party_type', $selected['type'] ?? ($initialType ?? 'customer'));
    $singleType = $singleType ?? null;
    $selected = $selected ?? null;
    $required = $required ?? true;
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $activeType = $allowTypeToggle ? $initialType : $singleType;
    $activeLabel = $activeType === 'supplier' ? 'مورد' : 'عميل';
    // الإضافة السريعة متاحة للعميل والمورد معًا — النافذة نفسها تتبدل مع التاب المحدد.
    // عميل نقدي مستثنى: لا سجل طرف يُنشأ له أصلًا.
    $showQuickAdd = ($showQuickAdd ?? false) && in_array($activeType, ['customer', 'supplier'], true);
    // قفل حقيقي (لا بصري فقط): pointer-events-none يمنع الفأرة وحدها، والمستخدم يقدر يوصل
    // بـTab ويكتب ويبدّل نوع الطرف ثم يُرفض بعد تعبئة النموذج كله. disabled ممنوع هنا لأن
    // القيم لازم تُرسل كما هي، فالقفل = readonly + tabindex=-1 على الحقول و@disabled على
    // أزرار type=button (لا ترسل قيمًا).
    $locked = $locked ?? false;
@endphp

<div class="party-search-root contents" data-field-key="{{ $fieldKey }}" data-allow-type-toggle="{{ $allowTypeToggle ? '1' : '0' }}"
    data-allow-cash-customer="{{ $allowCashCustomer ? '1' : '0' }}"
    data-customer-url="{{ $customerSearchUrl ?? '' }}" data-supplier-url="{{ $supplierSearchUrl ?? '' }}">

    @if ($allowTypeToggle)
        <div class="mb-3 sm:col-span-2">
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع الطرف المصدر @if($required)<span class="text-red-500">*</span>@endif</label>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" data-party-type-group>
                <button type="button" data-party-type-btn="customer" @disabled($locked)
                    class="party-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $initialType === 'customer' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="user" class="h-3.5 w-3.5"></i> عميل
                </button>
                <button type="button" data-party-type-btn="supplier" @disabled($locked)
                    class="party-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $initialType === 'supplier' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="truck" class="h-3.5 w-3.5"></i> مورد
                </button>
                @if ($allowCashCustomer)
                    <button type="button" data-party-type-btn="cash_customer" @disabled($locked)
                        class="party-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $initialType === 'cash_customer' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                        <i data-lucide="banknote" class="h-3.5 w-3.5"></i> عميل نقدي
                    </button>
                @endif
            </div>
            <input type="hidden" name="{{ $hiddenTypeName }}" id="{{ $fieldKey }}_type" value="{{ $initialType }}">
        </div>
    @else
        <input type="hidden" name="{{ $hiddenTypeName }}" id="{{ $fieldKey }}_type" value="{{ $activeType }}">
    @endif

    <div class="relative {{ $initialType === 'cash_customer' ? 'hidden' : '' }}" data-party-search-container>
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <label for="{{ $fieldKey }}_search" class="block text-xs font-semibold text-slate-600" data-party-search-label>
                بحث عن {{ $activeLabel }} @if($required)<span class="text-red-500">*</span>@endif
            </label>
            @if ($showQuickAdd && ! $locked)
                <button type="button" data-open-quick-add-party="{{ $fieldKey }}" data-quick-add-trigger
                    title="إضافة {{ $activeLabel }} جديد"
                    class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#14532D]/[0.08] text-[#14532D] transition hover:bg-[#14532D] hover:text-white">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                </button>
            @endif
        </div>
        <div class="relative">
            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" id="{{ $fieldKey }}_search" autocomplete="off"
                @readonly($locked) @if ($locked) tabindex="-1" @endif
                placeholder="{{ $locked ? '' : 'ابحث بالاسم أو رقم الـID...' }}"
                value="{{ $selected['name'] ?? '' }}{{ isset($selected['number']) ? ' — '.$selected['number'] : '' }}"
                class="{{ $field }} ps-9">
        </div>
        <input type="hidden" name="{{ $hiddenIdName }}" id="{{ $fieldKey }}_id" value="{{ old($hiddenIdName, $selected['id'] ?? '') }}">

        <div id="{{ $fieldKey }}_dropdown" class="absolute inset-x-0 top-[calc(100%+6px)] z-30 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
            <div data-party-results class="max-h-64 overflow-y-auto p-1.5"></div>
        </div>

        <div id="{{ $fieldKey }}_selected_badge" class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B] {{ $selected ? '' : 'hidden' }}">
            <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
            <span data-party-selected-name>{{ $selected['name'] ?? '' }}</span>
        </div>
    </div>
</div>

@if ($showQuickAdd)
    @include('partials._quick-add-party-modal', ['fieldKey' => $fieldKey])
@endif

<script>
(function () {
    var root = document.querySelector('.party-search-root[data-field-key="{{ $fieldKey }}"]');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    var fieldKey = '{{ $fieldKey }}';
    var allowToggle = root.dataset.allowTypeToggle === '1';
    var allowCashCustomer = root.dataset.allowCashCustomer === '1';
    var customerUrl = root.dataset.customerUrl;
    var supplierUrl = root.dataset.supplierUrl;
    var singleUrl = @json($allowTypeToggle ? null : ($singleType === 'supplier' ? ($supplierSearchUrl ?? null) : ($customerSearchUrl ?? null)));

    var input = document.getElementById(fieldKey + '_search');
    var hiddenId = document.getElementById(fieldKey + '_id');
    var typeHidden = document.getElementById(fieldKey + '_type');
    var dropdown = document.getElementById(fieldKey + '_dropdown');
    var resultsBox = dropdown.querySelector('[data-party-results]');
    var badge = document.getElementById(fieldKey + '_selected_badge');
    var badgeName = badge.querySelector('[data-party-selected-name]');
    var label = root.querySelector('[data-party-search-label]');
    var searchContainer = root.querySelector('[data-party-search-container]');

    function currentType() {
        return allowToggle ? (typeHidden.value || 'customer') : null;
    }

    function currentUrl() {
        if (!allowToggle) return singleUrl;
        return currentType() === 'supplier' ? supplierUrl : customerUrl;
    }

    function currentLabel() {
        if (currentType() === 'cash_customer') return 'عميل نقدي';
        return currentType() === 'supplier' ? 'مورد' : 'عميل';
    }

    var currentResults = [];
    var highlightedIndex = -1;

    function setDropdownOpen(open) {
        dropdown.classList.toggle('hidden', !open);
        if (!open) highlightedIndex = -1;
    }

    function optionButtons() {
        return Array.prototype.slice.call(resultsBox.querySelectorAll('button'));
    }

    function highlightOption(index) {
        var buttons = optionButtons();
        if (!buttons.length) { highlightedIndex = -1; return; }
        if (index < 0) index = buttons.length - 1;
        if (index >= buttons.length) index = 0;
        highlightedIndex = index;
        buttons.forEach(function (btn, i) {
            btn.classList.toggle('bg-[#14532D]/[0.055]', i === highlightedIndex);
        });
        buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
    }

    function clearSelection() {
        hiddenId.value = '';
        badge.classList.add('hidden');
        hiddenId.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function selectParty(party) {
        hiddenId.value = party.id;
        input.value = party.name + ' — ' + party.number;
        badgeName.textContent = party.name;
        badge.classList.remove('hidden');
        setDropdownOpen(false);
        if (window.lucide) window.lucide.createIcons();
        hiddenId.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // يتيح لكود خارجي (مثل مودل إضافة عميل سريع) تحديد الطرف مباشرة بدون المرور بالبحث
    root.selectPartyExternally = selectParty;

    function renderResults(list) {
        resultsBox.replaceChildren();
        currentResults = list;
        highlightedIndex = -1;
        if (!list.length) {
            var empty = document.createElement('div');
            empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
            empty.textContent = 'لا توجد نتائج مطابقة';
            resultsBox.appendChild(empty);
            setDropdownOpen(true);
            return;
        }
        list.forEach(function (party) {
            var opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#14532D]/[0.055]';
            opt.innerHTML =
                '<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-xs font-extrabold text-[#A8B0BB]">' + party.name.charAt(0) + '</span>' +
                '<span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold text-slate-700">' + party.name + '</span>' +
                '<span class="mt-0.5 block text-[10px] text-slate-400">ID: ' + party.id + '  •  رقم: ' + party.number + '</span></span>';
            opt.addEventListener('mousedown', function (e) {
                e.preventDefault();
                selectParty(party);
            });
            resultsBox.appendChild(opt);
        });
        setDropdownOpen(true);
    }

    var searchTimer, controller;
    input.addEventListener('input', function () {
        clearSelection();
        var term = input.value.trim();
        window.clearTimeout(searchTimer);
        if (controller) controller.abort();
        if (!term) { setDropdownOpen(false); return; }

        searchTimer = window.setTimeout(function () {
            controller = new AbortController();
            var url = new URL(currentUrl(), window.location.origin);
            url.searchParams.set('q', term);
            fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
                .then(function (r) { return r.json(); })
                .then(renderResults)
                .catch(function (e) { if (e.name !== 'AbortError') setDropdownOpen(false); });
        }, 250);
    });

    input.addEventListener('focus', function () {
        if (input.value.trim() && resultsBox.children.length) setDropdownOpen(true);
    });

    input.addEventListener('keydown', function (e) {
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
            e.preventDefault();
            if (!isOpen || !currentResults.length) return;
            var party = currentResults[highlightedIndex >= 0 ? highlightedIndex : 0];
            if (party) selectParty(party);
        } else if (e.key === 'Escape') {
            setDropdownOpen(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== input) setDropdownOpen(false);
    });

    if (allowToggle) {
        root.querySelectorAll('[data-party-type-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.dataset.partyTypeBtn;
                typeHidden.value = type;
                root.querySelectorAll('[data-party-type-btn]').forEach(function (b) {
                    var active = b.dataset.partyTypeBtn === type;
                    b.classList.toggle('bg-[#14532D]', active);
                    b.classList.toggle('text-[#CDD3DA]', active);
                    b.classList.toggle('shadow-sm', active);
                    b.classList.toggle('text-slate-500', !active);
                });
                input.value = '';
                clearSelection();
                var isCashCustomer = allowCashCustomer && type === 'cash_customer';
                searchContainer.classList.toggle('hidden', isCashCustomer);
                if (!isCashCustomer) label.childNodes[0].textContent = 'بحث عن ' + currentLabel() + ' ';

                // زر الإضافة السريعة يتبع التاب: عنوانه يتغير، ويختفي مع العميل النقدي
                // (لا سجل طرف يُنشأ له). النافذة نفسها تقرأ النوع وقت الفتح.
                var quickAddBtn = root.querySelector('[data-quick-add-trigger]');
                if (quickAddBtn) {
                    quickAddBtn.classList.toggle('hidden', isCashCustomer);
                    quickAddBtn.title = 'إضافة ' + currentLabel() + ' جديد';
                }
                typeHidden.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }
})();
</script>
