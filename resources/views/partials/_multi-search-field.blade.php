@php
    $selectedItems = $selectedItems ?? collect();
@endphp
<div class="relative" data-multi-search-root data-field-key="{{ $fieldKey }}" data-search-url="{{ $searchUrl }}" data-form-id="{{ $formId }}" data-array-name="{{ $arrayParamName }}">
    <label for="{{ $fieldKey }}_search" class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $label }}</label>
    <div class="relative">
        <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
        <input id="{{ $fieldKey }}_search" type="search" name="search" autocomplete="off" value="{{ $search ?? '' }}"
            placeholder="{{ $placeholder }}"
            aria-autocomplete="list" aria-expanded="false"
            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
    </div>

    <div id="{{ $fieldKey }}_dropdown" class="absolute inset-x-0 top-[calc(100%+6px)] z-40 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
        <div data-multi-search-results class="max-h-72 overflow-y-auto p-1.5"></div>
    </div>

    <div id="{{ $fieldKey }}_hidden_inputs">
        @foreach ($selectedItems as $item)
            <input type="hidden" name="{{ $arrayParamName }}[]" value="{{ $item['id'] }}">
        @endforeach
    </div>

    @if ($selectedItems->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-1.5">
            @foreach ($selectedItems as $item)
                <button type="button" data-remove-multi-search="{{ $item['id'] }}" data-field-key="{{ $fieldKey }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#14532D]/10 bg-[#14532D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#14532D] transition hover:bg-red-50">
                    <span>{{ $item['name'] }}</span>
                    <span class="font-mono text-[10px] text-[#14532D]/55">{{ $item['number'] }}</span>
                    <i data-lucide="x" class="h-3.5 w-3.5"></i>
                </button>
            @endforeach
        </div>
    @endif
</div>

<script>
(function () {
    var root = document.querySelector('[data-multi-search-root][data-field-key="{{ $fieldKey }}"]');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    var fieldKey = '{{ $fieldKey }}';
    var searchUrl = root.dataset.searchUrl;
    var arrayName = root.dataset.arrayName;
    var form = document.getElementById(root.dataset.formId);
    var input = document.getElementById(fieldKey + '_search');
    var dropdown = document.getElementById(fieldKey + '_dropdown');
    var resultsBox = dropdown.querySelector('[data-multi-search-results]');
    var hiddenBox = document.getElementById(fieldKey + '_hidden_inputs');

    if (!form || !input || !dropdown || !resultsBox || !hiddenBox) return;

    var searchTimer, controller;
    var selectedIds = new Set(
        Array.from(hiddenBox.querySelectorAll('input[name="' + arrayName + '[]"]')).map(function (f) { return String(f.value); })
    );

    function setOpen(open) {
        dropdown.classList.toggle('hidden', !open);
        input.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function statusMessage(message, className) {
        resultsBox.replaceChildren();
        var el = document.createElement('div');
        el.className = className || 'px-3 py-4 text-center text-xs text-slate-400';
        el.textContent = message;
        resultsBox.appendChild(el);
        setOpen(true);
    }

    function selectItem(item) {
        var id = String(item.id);
        if (selectedIds.has(id)) return;
        selectedIds.add(id);
        var field = document.createElement('input');
        field.type = 'hidden';
        field.name = arrayName + '[]';
        field.value = id;
        hiddenBox.appendChild(field);
        input.value = '';
        input.disabled = true;
        statusMessage('جارٍ تحديث النتائج...', 'px-3 py-4 text-center text-xs font-semibold text-[#14532D]');
        form.requestSubmit();
    }

    function renderResults(items) {
        resultsBox.replaceChildren();
        if (!items.length) {
            statusMessage('لا توجد نتائج مطابقة.');
            return;
        }
        items.forEach(function (item) {
            var isSelected = selectedIds.has(String(item.id));
            var option = document.createElement('button');
            option.type = 'button';
            option.disabled = isSelected;
            option.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition ' +
                (isSelected ? 'cursor-default bg-slate-50 opacity-55' : 'hover:bg-[#14532D]/[0.055]');

            var avatar = document.createElement('span');
            avatar.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-xs font-extrabold text-[#A8B0BB]';
            avatar.textContent = (item.name || '?').charAt(0);

            var details = document.createElement('span');
            details.className = 'min-w-0 flex-1';
            var numberEl = document.createElement('span');
            numberEl.className = 'block truncate font-mono text-xs font-bold text-slate-700';
            numberEl.textContent = item.number;
            var nameEl = document.createElement('span');
            nameEl.className = 'mt-0.5 block truncate text-[11px] text-slate-400';
            nameEl.textContent = item.name;
            details.append(numberEl, nameEl);

            var state = document.createElement('span');
            state.className = isSelected
                ? 'shrink-0 text-[10px] font-bold text-[#16856B]'
                : 'shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500';
            state.textContent = isSelected ? 'محدد' : 'اختيار';

            option.append(avatar, details, state);
            option.addEventListener('mousedown', function (e) { e.preventDefault(); selectItem(item); });
            resultsBox.appendChild(option);
        });
        setOpen(true);
    }

    input.addEventListener('input', function () {
        var term = input.value.trim();
        window.clearTimeout(searchTimer);
        if (controller) controller.abort();
        if (!term) { setOpen(false); return; }

        statusMessage('جارٍ البحث...');
        searchTimer = window.setTimeout(function () {
            controller = new AbortController();
            var url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('q', term);
            fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
                .then(function (r) { if (!r.ok) throw new Error('failed'); return r.json(); })
                .then(renderResults)
                .catch(function (e) { if (e.name !== 'AbortError') statusMessage('تعذر تحميل النتائج، حاول مرة أخرى.'); });
        }, 250);
    });

    input.addEventListener('focus', function () { if (input.value.trim()) input.dispatchEvent(new Event('input')); });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { setOpen(false); input.blur(); }
    });

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== input) setOpen(false);
    });

    document.querySelectorAll('[data-remove-multi-search][data-field-key="' + fieldKey + '"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = String(btn.dataset.removeMultiSearch);
            var field = Array.from(hiddenBox.querySelectorAll('input[name="' + arrayName + '[]"]')).find(function (f) { return String(f.value) === id; });
            if (field) field.remove();
            btn.disabled = true;
            form.requestSubmit();
        });
    });
})();
</script>
