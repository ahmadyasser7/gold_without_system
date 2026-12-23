@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<form method="POST" action="{{ $storeUrl }}" data-stocktake-picker data-items-url="{{ $itemsUrl }}">
    @csrf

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
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="warehouse" class="h-4 w-4"></i></span>
                    بيانات الجرد
                </h2>

                <div class="mb-4">
                    <x-search-select name="warehouse_id" id="warehouse_id" label="المستودع *" :required="true"
                        :selected="old('warehouse_id')"
                        :options="$warehouses->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name.' ('.$wh->in_stock_items_count.' قطعة متوفرة)'])"
                        placeholder="اختر مستودع..." searchPlaceholder="ابحث..." />
                </div>

                <div class="mb-4">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الجرد <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="stocktake_date" value="{{ old('stocktake_date', now()->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="3" class="{{ $field }}">{{ old('notes') }}</textarea>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">القطع المضافة للجرد</span>
                    <span class="font-extrabold text-slate-800" data-selected-count>0</span>
                </div>
                <div class="mt-2 flex items-center justify-between text-sm">
                    <span class="text-slate-500">إجمالي وزن الذهب</span>
                    <span class="font-extrabold text-slate-800"><span data-selected-weight>0.000</span> جم</span>
                </div>
                <div class="mt-2 flex items-center justify-between text-sm">
                    <span class="text-slate-500">إجمالي المبلغ</span>
                    <span class="font-extrabold text-[#7F1D2D]" data-selected-total>0.00</span>
                </div>
                <button type="submit" data-submit-btn disabled
                    class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                    بدء الجرد
                </button>
                <a href="{{ $cancelUrl }}" class="mt-2 flex w-full items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-50">إلغاء</a>
            </section>
        </div>

        <section class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    قطع الجرد
                </h2>
                <span class="hidden items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600" data-available-badge>
                    <i data-lucide="package" class="h-3 w-3"></i>
                    <span data-available-count>0</span> قطعة متوفرة بالمستودع
                </span>
            </div>

            <div data-notice-box class="px-5 py-16 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="warehouse" class="h-7 w-7"></i>
                </span>
                <h3 class="mt-4 font-bold text-slate-700" data-notice-title>اختر مستودعًا أولًا</h3>
                <p class="mx-auto mt-1 max-w-xs text-xs text-slate-400" data-notice-text>هنا بتقدر تضيف قطع الجرد من القطع المتوفرة بهذا المستودع.</p>
            </div>

            <div class="hidden" data-picker-wrap>
                <div class="border-b border-slate-100 p-4">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">أضف قطعة</label>
                    <div class="relative">
                        <div class="relative">
                            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" autocomplete="off" data-item-search
                                placeholder="اكتب كود القطعة أو الموديل أو الرقم الإضافي أو وزن الذهب..."
                                class="{{ $field }} ps-9">
                        </div>
                        <div data-item-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                            <div data-item-results class="max-h-72 overflow-y-auto p-1.5"></div>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="w-10 px-4 py-3"></th>
                                <th class="px-3 py-3">القطعة</th>
                                <th class="px-3 py-3">الموديل / الإضافي</th>
                                <th class="px-3 py-3">المتغيرات</th>
                                <th class="px-3 py-3">العيار / الوزن</th>
                                <th class="px-3 py-3">سعر التكلفة</th>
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
</form>

<script>
(function () {
    var form = document.querySelector('[data-stocktake-picker]');
    if (!form || form.dataset.bound === '1') return;
    form.dataset.bound = '1';

    var itemsUrl = form.dataset.itemsUrl;
    var warehouseInput = document.getElementById('warehouse_id');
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
    var weightEl = form.querySelector('[data-selected-weight]');
    var totalEl = form.querySelector('[data-selected-total]');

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

    function normalize(str) {
        return (str || '').toString().toLowerCase();
    }

    function formatNumber(n, decimals) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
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
        var inputs = itemsBox.querySelectorAll('input[name="item_ids[]"]');
        var weight = 0, total = 0;
        inputs.forEach(function (i) {
            weight += parseFloat(i.dataset.weight || '0');
            total += parseFloat(i.dataset.cost || '0');
        });
        countEl.textContent = inputs.length;
        weightEl.textContent = formatNumber(weight, 3);
        totalEl.textContent = formatNumber(total, 2);
        submitBtn.disabled = inputs.length === 0;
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
            if (addedItems[item.id]) return false;
            return normalize(item.item_code).indexOf(q) !== -1
                || normalize(item.extra_number).indexOf(q) !== -1
                || normalize(item.model_number).indexOf(q) !== -1
                || normalize(item.name).indexOf(q) !== -1
                || normalize(item.weight_g).indexOf(q) !== -1;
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
            if (item.weight_g) idBits.push(item.weight_g + ' جم');

            opt.innerHTML = thumb +
                '<span class="min-w-0 flex-1">' +
                    '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                    '<span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + (idBits.length ? ' • ' + escapeHtml(idBits.join(' • ')) : '') + '</span>' +
                '</span>' +
                '<span class="shrink-0 text-xs font-bold text-slate-600">' + formatNumber(item.cost, 2) + '</span>';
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
        if (addedItems[item.id]) return;
        addedItems[item.id] = item;

        var emptyRow = itemsBox.querySelector('[data-empty-row]');
        if (emptyRow) emptyRow.remove();

        var thumb = item.image
            ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
            : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';
        var modelBits = [];
        if (item.model_number) modelBits.push(item.model_number);
        if (item.extra_number) modelBits.push(item.extra_number);
        var weightBits = [];
        if (item.karat) weightBits.push(item.karat + ' عيار');
        if (item.weight_g) weightBits.push(item.weight_g + ' جم');
        var variantsHtml = (item.variants || []).map(function (v) {
            return '<span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600">' + escapeHtml(v.label) + ': ' + escapeHtml(v.value) + '</span>';
        }).join(' ');

        var tr = document.createElement('tr');
        tr.dataset.row = item.id;
        tr.innerHTML =
            '<td class="px-4 py-3">' +
                '<input type="hidden" name="item_ids[]" value="' + item.id + '" data-cost="' + item.cost + '" data-weight="' + item.weight_g + '">' +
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
            '<td class="px-3 py-3 text-xs text-slate-600">' + (modelBits.length ? escapeHtml(modelBits.join(' / ')) : '—') + '</td>' +
            '<td class="px-3 py-3"><div class="flex flex-wrap gap-1">' + (variantsHtml || '<span class="text-xs text-slate-400">—</span>') + '</div></td>' +
            '<td class="px-3 py-3 text-xs text-slate-600">' + (weightBits.length ? escapeHtml(weightBits.join(' / ')) : '—') + '</td>' +
            '<td class="px-3 py-3 text-xs font-bold text-slate-700">' + formatNumber(item.cost, 2) + '</td>';

        itemsBox.appendChild(tr);
        tr.querySelector('[data-remove-item]').addEventListener('click', function () {
            delete addedItems[item.id];
            tr.remove();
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

    function loadItems() {
        var warehouseId = warehouseInput.value;
        resetAdded();

        if (!warehouseId) {
            currentPool = [];
            setNotice('اختر مستودعًا أولًا', 'هنا بتقدر تضيف قطع الجرد من القطع المتوفرة بهذا المستودع.', 'warehouse');
            return;
        }

        setNotice('جارِ البحث...', 'يتم تحميل القطع المتوفرة بهذا المستودع.', 'loader');

        var url = new URL(itemsUrl, window.location.origin);
        url.searchParams.set('warehouse_id', warehouseId);

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (warehouseInput.value !== warehouseId) return;
                currentPool = data.items || [];

                if (!currentPool.length) {
                    setNotice('لا توجد قطع متوفرة بهذا المستودع', 'كل القطع بهذا المستودع غير متوفرة حاليًا بحالة "متوفرة بالمخزون".', 'package-x');
                    return;
                }

                pickerWrap.classList.remove('hidden');
                noticeBox.classList.add('hidden');
                availableBadge.classList.remove('hidden');
                availableBadge.classList.add('inline-flex');
                availableCountEl.textContent = currentPool.length;
                if (window.lucide) window.lucide.createIcons();
                itemSearchInput.focus();
            })
            .catch(function () {
                currentPool = [];
                setNotice('حدث خطأ', 'تعذّر تحميل القطع، حاول مرة أخرى.', 'triangle-alert');
            });
    }

    form.addEventListener('submit', function (e) {
        if (!itemsBox.querySelectorAll('input[name="item_ids[]"]').length) {
            e.preventDefault();
        }
    });

    warehouseInput.addEventListener('change', loadItems);
    if (warehouseInput.value) loadItems();
})();
</script>
