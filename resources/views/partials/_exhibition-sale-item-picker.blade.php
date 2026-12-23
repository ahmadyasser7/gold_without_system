@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<div data-exhibition-sale-picker data-search-url="{{ $searchUrl }}">
    <div class="border-b border-slate-100 p-4">
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">أضف قطعة (المتوفرة بالمعرض فقط)</label>
        <div class="relative">
            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" autocomplete="off" data-item-search
                placeholder="اكتب كود القطعة أو الاسم..."
                class="{{ $field }} ps-9">
            <div data-item-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                <div data-item-results class="max-h-72 overflow-y-auto p-1.5"></div>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="w-10 px-4 py-3"></th>
                    <th class="px-3 py-3">القطعة</th>
                    <th class="px-3 py-3">المتوفر</th>
                    <th class="px-3 py-3">الكمية</th>
                    <th class="px-3 py-3">سعر الوحدة</th>
                    <th class="px-3 py-3">الإجمالي</th>
                </tr>
            </thead>
            <tbody data-items-box class="divide-y divide-slate-100">
                <tr data-empty-row>
                    <td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لم تُضف أي قطعة بعد — استخدم مربع البحث أعلاه.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('[data-exhibition-sale-picker]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var searchUrl = root.dataset.searchUrl;
        var itemsBox = root.querySelector('[data-items-box]');
        var searchInput = root.querySelector('[data-item-search]');
        var dropdown = root.querySelector('[data-item-dropdown]');
        var resultsBox = root.querySelector('[data-item-results]');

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

        function notifyChanged() {
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true }));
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

            list.forEach(function (item) {
                if (addedItems[item.id]) return;
                var opt = document.createElement('button');
                opt.type = 'button';
                opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#7F1D2D]/[0.055]';
                var thumb = item.image
                    ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
                    : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';

                opt.innerHTML = thumb +
                    '<span class="min-w-0 flex-1">' +
                        '<span class="flex items-center gap-2">' +
                            '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                        '</span>' +
                        '<span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + ' — متوفر: ' + item.remaining_quantity + '</span>' +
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
            addedItems[item.id] = item;

            var emptyRow = itemsBox.querySelector('[data-empty-row]');
            if (emptyRow) emptyRow.remove();

            var thumb = item.image
                ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
                : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';

            var tr = document.createElement('tr');
            tr.dataset.row = item.id;
            tr.innerHTML =
                '<td class="px-4 py-3">' +
                    '<input type="hidden" name="lines[][exhibition_product_id]" value="' + item.id + '">' +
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
                '<td class="px-3 py-3 text-xs text-slate-500" data-remaining>' + item.remaining_quantity + '</td>' +
                '<td class="px-3 py-3">' +
                    '<input type="number" min="1" max="' + item.remaining_quantity + '" step="1" name="lines[][qty]" value="1" data-qty class="w-20 rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB]">' +
                '</td>' +
                '<td class="px-3 py-3">' +
                    '<input type="number" step="0.01" name="lines[][unit_price]" value="' + (parseFloat(item.sell_price) || 0).toFixed(2) + '" data-unit-price class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-700 outline-none transition focus:border-[#A8B0BB]">' +
                '</td>' +
                '<td class="px-3 py-3 text-xs font-extrabold text-[#7F1D2D]" data-line-total>' + formatNumber(item.sell_price) + '</td>';

            itemsBox.appendChild(tr);

            var qtyInput = tr.querySelector('[data-qty]');
            var priceInput = tr.querySelector('[data-unit-price]');
            var totalCell = tr.querySelector('[data-line-total]');

            function updateLineTotal() {
                var qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
                totalCell.textContent = formatNumber((parseFloat(priceInput.value) || 0) * qty);
                notifyChanged();
            }

            qtyInput.addEventListener('input', updateLineTotal);
            priceInput.addEventListener('input', updateLineTotal);

            tr.querySelector('[data-remove-item]').addEventListener('click', function () {
                delete addedItems[item.id];
                tr.remove();
                if (!itemsBox.querySelector('tr')) {
                    itemsBox.innerHTML = '<tr data-empty-row><td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لم تُضف أي قطعة بعد — استخدم مربع البحث أعلاه.</td></tr>';
                }
                notifyChanged();
            });

            searchInput.value = '';
            setDropdownOpen(false);
            searchInput.focus();
            if (window.lucide) window.lucide.createIcons();
            notifyChanged();
        }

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
                e.preventDefault();
                if (!isOpen || !currentResults.length) return;
                var item = currentResults[highlightedIndex >= 0 ? highlightedIndex : 0];
                if (item) addItem(item);
            } else if (e.key === 'Escape') {
                setDropdownOpen(false);
            }
        });

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && e.target !== searchInput) setDropdownOpen(false);
        });
    });
})();
</script>
