@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<form method="POST" action="{{ $storeUrl }}" data-checklist data-items-url="{{ $itemsUrl }}">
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

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-4">
        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-1">
            <x-search-select name="warehouse_id" id="warehouse_id" label="المستودع *" :required="true"
                :selected="old('warehouse_id')"
                :options="$warehouses->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name.' ('.$wh->in_stock_items_count.' قطعة متوفرة)'])"
                placeholder="اختر مستودع..." searchPlaceholder="ابحث..." />

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الجرد <span class="text-red-500">*</span></label>
                <input type="date" name="stocktake_date" value="{{ old('stocktake_date', now()->format('Y-m-d')) }}" required class="{{ $field }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="3" class="{{ $field }}">{{ old('notes') }}</textarea>
            </div>

            <div class="space-y-1.5 rounded-xl bg-slate-50 p-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">كل القطع</span><b data-total-count>0</b></div>
                <div class="flex justify-between"><span class="text-slate-500">المجرودة</span><b class="text-[#7F1D2D]" data-done-count>0</b></div>
                <div class="flex justify-between"><span class="text-slate-500">المتبقية</span><b class="text-amber-600" data-left-count>0</b></div>
            </div>

            <button type="submit" data-submit-btn disabled
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ الجرد
            </button>
            <a href="{{ $cancelUrl }}" class="flex w-full items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-bold text-slate-500 transition hover:bg-slate-50">إلغاء</a>
        </section>

        <div class="space-y-5 lg:col-span-3">
            <div data-notice class="rounded-2xl border border-slate-200/80 bg-white px-5 py-16 text-center text-sm text-slate-400 shadow-sm">اختر مستودعًا لعرض قطعه.</div>

            <div class="hidden space-y-5" data-wrap>
                <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم القطعة / الباركود — اضغط Enter لتحديدها كمجرودة</label>
                    <div class="relative">
                        <i data-lucide="barcode" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" autocomplete="off" data-scan placeholder="امسح الباركود أو ابدأ بكتابة الكود / الاسم / الموديل..." class="{{ $field }} ps-9">
                        <div data-suggest class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_16px_38px_rgba(15,23,42,.16)]"></div>
                    </div>
                    <p data-scan-msg class="mt-2 hidden rounded-lg px-3 py-2 text-xs font-bold"></p>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                        <h2 class="text-sm font-bold text-slate-800">كل القطع المتوفرة</h2>
                        <label class="flex items-center gap-2 text-xs text-slate-500">عدد الصفوف
                            <select data-page-size class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs">
                                <option value="20">20</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="150">150</option>
                            </select>
                        </label>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-sm">
                            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">الكود</th>
                                    <th class="px-4 py-3">القطعة</th>
                                    <th class="px-4 py-3">الموديل / الإضافي</th>
                                    <th class="px-4 py-3">العيار / الوزن</th>
                                    <th class="px-4 py-3">الحالة</th>
                                </tr>
                            </thead>
                            <tbody data-all-body class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                        <button type="button" data-next class="rounded-lg border border-slate-200 px-3 py-1.5 font-bold hover:bg-slate-50 disabled:opacity-40">السابق</button>
                        <span data-page-info></span>
                        <button type="button" data-prev class="rounded-lg border border-slate-200 px-3 py-1.5 font-bold hover:bg-slate-50 disabled:opacity-40">التالي</button>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-3.5">
                        <h2 class="text-sm font-bold text-slate-800">القطع المجرودة</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-sm">
                            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                                <tr>
                                    <th class="w-10 px-4 py-3"></th>
                                    <th class="px-4 py-3">الكود</th>
                                    <th class="px-4 py-3">القطعة</th>
                                    <th class="px-4 py-3">الموديل / الإضافي</th>
                                    <th class="px-4 py-3">العيار / الوزن</th>
                                </tr>
                            </thead>
                            <tbody data-done-body class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    var form = document.querySelector('[data-checklist]');
    if (!form || form.dataset.bound === '1') return;
    form.dataset.bound = '1';

    var q = function (s) { return form.querySelector(s); };
    var warehouseInput = document.getElementById('warehouse_id');
    var notice = q('[data-notice]'), wrap = q('[data-wrap]');
    var scan = q('[data-scan]'), msg = q('[data-scan-msg]');
    var allBody = q('[data-all-body]'), doneBody = q('[data-done-body]');
    var pageSizeSel = q('[data-page-size]'), pageInfo = q('[data-page-info]');
    var prevBtn = q('[data-prev]'), nextBtn = q('[data-next]'), submitBtn = q('[data-submit-btn]');

    var pool = [], done = {}, order = [], page = 0, msgTimer = null;

    function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }
    function bits(a) { return a.filter(Boolean).join(' / ') || '—'; }
    function modelOf(i) { return bits([i.model_number, i.extra_number]); }
    function weightOf(i) { return bits([i.karat ? i.karat + ' عيار' : '', i.weight_g ? i.weight_g + ' جم' : '']); }

    function flash(text, tone) {
        var tones = { ok: 'bg-emerald-50 text-emerald-700', warn: 'bg-amber-50 text-amber-700', err: 'bg-red-50 text-red-700' };
        msg.className = 'mt-2 rounded-lg px-3 py-2 text-xs font-bold ' + tones[tone];
        msg.textContent = text;
        clearTimeout(msgTimer);
        msgTimer = setTimeout(function () { msg.classList.add('hidden'); }, 4000);
    }

    function renderAll() {
        var size = parseInt(pageSizeSel.value, 10);
        var pages = Math.max(1, Math.ceil(pool.length / size));
        if (page >= pages) page = pages - 1;
        var slice = pool.slice(page * size, page * size + size);
        allBody.innerHTML = slice.map(function (i) {
            var d = !!done[i.id];
            return '<tr class="' + (d ? 'bg-emerald-50/50 text-slate-400 line-through' : '') + '">' +
                '<td class="px-4 py-2.5 font-mono text-xs">' + esc(i.item_code) + '</td>' +
                '<td class="px-4 py-2.5 font-bold">' + esc(i.name || '—') + '</td>' +
                '<td class="px-4 py-2.5 text-xs">' + esc(modelOf(i)) + '</td>' +
                '<td class="px-4 py-2.5 text-xs">' + esc(weightOf(i)) + '</td>' +
                '<td class="px-4 py-2.5 text-xs font-bold no-underline">' + (d ? '<span class="text-[#7F1D2D]">تم الجرد</span>' : '<span class="text-amber-600">لم تُجرد</span>') + '</td></tr>';
        }).join('');
        pageInfo.textContent = 'صفحة ' + (page + 1) + ' من ' + pages;
        nextBtn.disabled = page === 0;
        prevBtn.disabled = page >= pages - 1;
    }

    function renderDone() {
        doneBody.innerHTML = order.length ? order.slice().reverse().map(function (id) {
            var i = done[id];
            return '<tr>' +
                '<td class="px-4 py-2.5"><input type="hidden" name="item_ids[]" value="' + i.id + '">' +
                '<button type="button" data-remove="' + i.id + '" class="text-slate-400 hover:text-red-500" title="إزالة">✕</button></td>' +
                '<td class="px-4 py-2.5 font-mono text-xs">' + esc(i.item_code) + '</td>' +
                '<td class="px-4 py-2.5 font-bold">' + esc(i.name || '—') + '</td>' +
                '<td class="px-4 py-2.5 text-xs">' + esc(modelOf(i)) + '</td>' +
                '<td class="px-4 py-2.5 text-xs">' + esc(weightOf(i)) + '</td></tr>';
        }).join('') : '<tr><td colspan="5" class="px-5 py-8 text-center text-xs text-slate-400">لم تُجرد أي قطعة بعد.</td></tr>';
        q('[data-total-count]').textContent = pool.length;
        q('[data-done-count]').textContent = order.length;
        q('[data-left-count]').textContent = pool.length - order.length;
        submitBtn.disabled = order.length === 0;
    }

    function refresh() { renderAll(); renderDone(); }

    function mark(code) {
        var c = code.trim().toLowerCase();
        if (!c) return;
        var item = pool.find(function (i) {
            return String(i.item_code || '').toLowerCase() === c || String(i.extra_number || '').toLowerCase() === c;
        });
        if (!item) { flash('القطعة "' + code + '" غير موجودة ضمن قطع هذا المستودع.', 'err'); return; }
        if (done[item.id]) { flash('القطعة ' + item.item_code + ' مجرودة مسبقًا!', 'warn'); return; }
        done[item.id] = item;
        order.push(item.id);
        var size = parseInt(pageSizeSel.value, 10);
        page = Math.floor(pool.indexOf(item) / size);
        flash('تم جرد القطعة ' + item.item_code + ' — ' + (item.name || ''), 'ok');
        refresh();
    }

    var suggest = q('[data-suggest]'), hits = [], hi = -1;

    function closeSuggest() { suggest.classList.add('hidden'); hits = []; hi = -1; }

    function paintHi() {
        Array.prototype.forEach.call(suggest.children, function (el, i) {
            el.classList.toggle('bg-emerald-50', i === hi);
            if (i === hi) el.scrollIntoView({ block: 'nearest' });
        });
    }

    function openSuggest() {
        var t = scan.value.trim().toLowerCase();
        if (!t) { closeSuggest(); return; }
        hits = pool.filter(function (i) {
            return !done[i.id] && [i.item_code, i.extra_number, i.model_number, i.name].some(function (v) {
                return String(v || '').toLowerCase().indexOf(t) !== -1;
            });
        }).slice(0, 8);
        hi = hits.length ? 0 : -1;
        if (!hits.length) {
            suggest.innerHTML = '<div class="px-3 py-3 text-center text-xs text-slate-400">لا توجد قطع مطابقة</div>';
        } else {
            suggest.innerHTML = hits.map(function (i, n) {
                return '<button type="button" data-n="' + n + '" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-right hover:bg-emerald-50">' +
                    '<span class="min-w-0"><span class="block truncate text-sm font-bold text-slate-700">' + esc(i.name || '—') + '</span>' +
                    '<span class="block truncate font-mono text-[11px] text-slate-400">' + esc(i.item_code) + ' • ' + esc(modelOf(i)) + '</span></span>' +
                    '<span class="shrink-0 text-xs text-slate-500">' + esc(weightOf(i)) + '</span></button>';
            }).join('');
        }
        suggest.classList.remove('hidden');
        paintHi();
    }

    function pick(item) { closeSuggest(); scan.value = ''; mark(item.item_code); }

    scan.addEventListener('input', openSuggest);
    scan.addEventListener('focus', function () { if (scan.value.trim()) openSuggest(); });
    suggest.addEventListener('mousedown', function (e) {
        var b = e.target.closest('[data-n]');
        if (!b) return;
        e.preventDefault();
        pick(hits[parseInt(b.dataset.n, 10)]);
    });
    document.addEventListener('click', function (e) { if (!suggest.contains(e.target) && e.target !== scan) closeSuggest(); });

    scan.addEventListener('keydown', function (e) {
        var open = !suggest.classList.contains('hidden') && hits.length;
        if (e.key === 'ArrowDown' && open) { e.preventDefault(); hi = (hi + 1) % hits.length; paintHi(); }
        else if (e.key === 'ArrowUp' && open) { e.preventDefault(); hi = (hi - 1 + hits.length) % hits.length; paintHi(); }
        else if (e.key === 'Escape') { closeSuggest(); }
        else if (e.key === 'Enter') {
            e.preventDefault();
            var t = scan.value.trim().toLowerCase();
            var exact = pool.find(function (i) {
                return String(i.item_code || '').toLowerCase() === t || String(i.extra_number || '').toLowerCase() === t;
            });
            // باركود كامل (سكانر) له أولوية على الاقتراح المظلّل
            if (exact) { closeSuggest(); scan.value = ''; mark(exact.item_code); }
            else if (open && hi >= 0) { pick(hits[hi]); }
            else { closeSuggest(); mark(scan.value); scan.value = ''; }
        }
    });

    doneBody.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove]');
        if (!btn) return;
        var id = btn.dataset.remove;
        delete done[id];
        order = order.filter(function (x) { return String(x) !== String(id); });
        refresh();
    });

    pageSizeSel.addEventListener('change', function () { page = 0; renderAll(); });
    nextBtn.addEventListener('click', function () { page--; renderAll(); });
    prevBtn.addEventListener('click', function () { page++; renderAll(); });

    function load() {
        var id = warehouseInput.value;
        pool = []; done = {}; order = []; page = 0;
        if (!id) { wrap.classList.add('hidden'); notice.classList.remove('hidden'); notice.textContent = 'اختر مستودعًا لعرض قطعه.'; return; }
        notice.classList.remove('hidden'); wrap.classList.add('hidden'); notice.textContent = 'جارِ تحميل القطع...';
        var url = new URL(form.dataset.itemsUrl, window.location.origin);
        url.searchParams.set('warehouse_id', id);
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (warehouseInput.value !== id) return;
                pool = data.items || [];
                if (!pool.length) { notice.textContent = 'لا توجد قطع متوفرة بهذا المستودع.'; return; }
                notice.classList.add('hidden'); wrap.classList.remove('hidden');
                refresh();
                if (window.lucide) window.lucide.createIcons();
                scan.focus();
            })
            .catch(function () { notice.textContent = 'تعذّر تحميل القطع، حاول مرة أخرى.'; });
    }

    form.addEventListener('submit', function (e) { if (!order.length) e.preventDefault(); });
    warehouseInput.addEventListener('change', load);
    if (warehouseInput.value) load();
})();
</script>
