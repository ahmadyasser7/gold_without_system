<section class="mb-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-add-items-widget
    data-items-url="{{ route('stocktakes.pickable-items') }}"
    data-warehouse-id="{{ $stocktake->warehouse_id }}"
    data-exclude-ids="{{ json_encode($excludeIds) }}">
    <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#14532D]/[0.08] text-[#14532D]"><i data-lucide="plus" class="h-4 w-4"></i></span>
        إضافة قطعة وُجدت أثناء الجرد
    </h2>

    <div class="relative">
        <div class="relative">
            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" autocomplete="off" data-item-search
                placeholder="اكتب كود القطعة أو الموديل أو الرقم الإضافي أو وزن الذهب..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 ps-9 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
        </div>
        <div data-item-dropdown class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
            <div data-item-results class="max-h-72 overflow-y-auto p-1.5"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('stocktakes.add-lines', $stocktake) }}" data-staged-form class="mt-3 hidden">
        @csrf
        <div data-staged-list class="mb-3 flex flex-wrap gap-2"></div>
        <button type="submit"
            class="inline-flex items-center gap-2 rounded-xl bg-[#14532D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#0F4427]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            إضافة <span data-staged-count>0</span> قطعة للجرد
        </button>
    </form>
    <p data-empty-note class="mt-2 text-xs text-slate-400">اكتب بالمربع أعلاه للبحث عن قطعة متوفرة بنفس المستودع وإضافتها للجرد.</p>
</section>

<script>
(function () {
    var widget = document.querySelector('[data-add-items-widget]');
    if (!widget || widget.dataset.bound === '1') return;
    widget.dataset.bound = '1';

    var itemsUrl = widget.dataset.itemsUrl;
    var warehouseId = widget.dataset.warehouseId;
    var excludeIds = JSON.parse(widget.dataset.excludeIds || '[]').map(Number);

    var searchInput = widget.querySelector('[data-item-search]');
    var dropdown = widget.querySelector('[data-item-dropdown]');
    var resultsBox = widget.querySelector('[data-item-results]');
    var stagedForm = widget.querySelector('[data-staged-form]');
    var stagedList = widget.querySelector('[data-staged-list]');
    var stagedCount = widget.querySelector('[data-staged-count]');
    var emptyNote = widget.querySelector('[data-empty-note]');

    var pool = [];
    var staged = {};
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
            btn.classList.toggle('bg-[#14532D]/[0.055]', i === highlightedIndex);
        });
        buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
    }

    function searchPool(q) {
        q = normalize(q).trim();
        if (!q) return [];
        return pool.filter(function (item) {
            if (excludeIds.indexOf(item.id) !== -1) return false;
            if (staged[item.id]) return false;
            return normalize(item.item_code).indexOf(q) !== -1
                || normalize(item.extra_number).indexOf(q) !== -1
                || normalize(item.model_number).indexOf(q) !== -1
                || normalize(item.name).indexOf(q) !== -1
                || normalize(item.weight_g).indexOf(q) !== -1;
        }).slice(0, 8);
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
            var opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#14532D]/[0.055]';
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
                '</span>';
            opt.addEventListener('mousedown', function (e) {
                e.preventDefault();
                addStaged(item);
            });
            resultsBox.appendChild(opt);
        });
        setDropdownOpen(true);
        if (window.lucide) window.lucide.createIcons();
    }

    function updateStagedUI() {
        var count = Object.keys(staged).length;
        stagedCount.textContent = count;
        stagedForm.classList.toggle('hidden', count === 0);
        emptyNote.classList.toggle('hidden', count > 0);
    }

    function addStaged(item) {
        if (staged[item.id]) return;
        staged[item.id] = item;

        var chip = document.createElement('span');
        chip.className = 'inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 py-1.5 pe-1.5 ps-3 text-xs font-bold text-slate-700';
        chip.dataset.chip = item.id;
        chip.innerHTML = '<input type="hidden" name="item_ids[]" value="' + item.id + '">' +
            escapeHtml(item.item_code) + (item.name ? ' — ' + escapeHtml(item.name) : '') +
            '<button type="button" data-remove-chip class="flex h-5 w-5 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-500"><i data-lucide="x" class="h-3 w-3"></i></button>';
        stagedList.appendChild(chip);
        chip.querySelector('[data-remove-chip]').addEventListener('click', function () {
            delete staged[item.id];
            chip.remove();
            updateStagedUI();
        });

        searchInput.value = '';
        setDropdownOpen(false);
        searchInput.focus();
        if (window.lucide) window.lucide.createIcons();
        updateStagedUI();
    }

    searchInput.addEventListener('input', function () {
        var q = searchInput.value.trim();
        if (!q) { setDropdownOpen(false); return; }
        renderDropdown(searchPool(q));
    });

    searchInput.addEventListener('focus', function () {
        var q = searchInput.value.trim();
        if (q) renderDropdown(searchPool(q));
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
            if (item) addStaged(item);
        } else if (e.key === 'Escape') {
            setDropdownOpen(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== searchInput) setDropdownOpen(false);
    });

    function loadPool() {
        var url = new URL(itemsUrl, window.location.origin);
        url.searchParams.set('warehouse_id', warehouseId);

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) { pool = data.items || []; })
            .catch(function () { pool = []; });
    }

    loadPool();
})();
</script>
