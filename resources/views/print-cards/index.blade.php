@extends('layouts.app')

@section('title', 'طباعة باركود')

@section('content')
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="printer" class="h-4 w-4"></i>
                إدارة المخزون
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">طباعة باركود</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">ابحث عن القطع أو اختر فواتير كاملة، أضفها للقائمة، اختر التصميم، ثم اطبع — كل بطاقة تُطبع بحجمها بالضبط لطابعة الليبل.</p>
        </div>
    </section>

    @if ($cardDesigns->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-800">
            ما فيه أي تصميم بطاقة مفعّل بعد. أنشئ تصميمًا أولًا من
            <a href="{{ route('settings.card-designs.index') }}" class="font-bold underline">إعدادات تصميم الكروت</a>.
        </div>
    @else
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_260px]">
                <div class="relative">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ابحث عن قطعة</label>
                    <input type="text" id="itemSearchInput" autocomplete="off" placeholder="كود القطعة أو الاسم أو الرقم الإضافي أو رقم الموديل..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <div id="itemSearchResults" class="absolute inset-x-0 top-[calc(100%+6px)] z-[1200] hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_16px_38px_rgba(15,23,42,.16)]"></div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">التصميم</label>
                    <select id="designSelect" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none focus:border-[#A8B0BB]">
                        @foreach ($cardDesigns as $design)
                            <option value="{{ $design->id }}" @selected($design->id === $defaultDesignId)>{{ $design->name }} ({{ rtrim(rtrim(number_format($design->width_mm, 2), '0'), '.') }}×{{ rtrim(rtrim(number_format($design->height_mm, 2), '0'), '.') }} مم)</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">اختيار القطع من الفواتير</h2>
                    <p class="mt-0.5 text-xs text-slate-400">حدّد فاتورة أو أكثر (يظهر عدد قطع كل فاتورة)، ثم أضف قطعها لقائمة الطباعة.</p>
                </div>
                <input type="text" id="docSearchInput" autocomplete="off" placeholder="رقم الفاتورة أو اسم العميل/المورد..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 sm:w-72">
            </div>
            <div id="docTabs" class="flex flex-wrap gap-2 border-b border-slate-100 px-5 py-2.5">
                <button type="button" data-doc-tab="all" class="doc-tab rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition">الكل <span class="doc-tab-count font-mono opacity-70"></span></button>
                <button type="button" data-doc-tab="offer" class="doc-tab rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition">سندات العرض <span class="doc-tab-count font-mono opacity-70"></span></button>
                <button type="button" data-doc-tab="invoice" class="doc-tab rounded-lg px-3.5 py-1.5 text-xs font-extrabold transition">فواتير الشراء <span class="doc-tab-count font-mono opacity-70"></span></button>
            </div>
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/40 px-5 py-2.5 text-xs">
                <button type="button" id="docSelectAllBtn" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-extrabold text-slate-700 transition hover:bg-slate-50">تحديد الكل</button>
                <button type="button" id="docClearBtn" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-extrabold text-slate-700 transition hover:bg-slate-50">إلغاء التحديد</button>
                <span class="mx-1 h-5 w-px bg-slate-200"></span>
                <span class="font-semibold text-slate-500">من رقم</span>
                <input type="text" id="docRangeFrom" inputmode="numeric" autocomplete="off" class="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center font-mono text-slate-700 outline-none focus:border-[#A8B0BB]">
                <span class="font-semibold text-slate-500">إلى رقم</span>
                <input type="text" id="docRangeTo" inputmode="numeric" autocomplete="off" class="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center font-mono text-slate-700 outline-none focus:border-[#A8B0BB]">
                <button type="button" id="docRangeBtn" class="rounded-lg bg-[#7F1D2D] px-3 py-1.5 font-extrabold text-white transition hover:bg-[#681825]">تحديد النطاق</button>
            </div>
            <div id="docMessage" class="hidden border-t border-slate-100 px-5 py-2.5 text-xs font-semibold leading-6"></div>
            <div id="docList" class="max-h-72 divide-y divide-slate-100 overflow-y-auto"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                <p class="text-sm text-slate-600">المحدد: <b id="docSelectedCount">0</b> مستند — <b id="docPiecesCount">0</b> قطعة</p>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-slate-500">
                        <input type="checkbox" id="docOnlyInStock" checked class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D]">
                        المتاحة بالمخزون فقط
                    </label>
                    <button type="button" id="docAddBtn" disabled
                        class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-extrabold text-white opacity-40 transition hover:bg-[#681825] disabled:cursor-not-allowed">
                        <i data-lucide="plus" class="h-4 w-4"></i> إضافة القطع إلى قائمة الطباعة
                    </button>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">قائمة الطباعة</h2>
                    <p class="mt-0.5 text-xs text-slate-400"><span id="selectedCount">0</span> قطعة مضافة</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="printBtn" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-extrabold text-white opacity-40 transition pointer-events-none hover:bg-[#681825]">
                        <i data-lucide="printer" class="h-4 w-4"></i> طباعة الكروت
                    </button>
                    <button type="button" id="zplPrintBtn" disabled
                        class="inline-flex items-center gap-2 rounded-xl border-2 border-[#7F1D2D] bg-white px-5 py-2.5 text-sm font-extrabold text-[#7F1D2D] opacity-40 transition hover:bg-[#7F1D2D]/5 disabled:cursor-not-allowed">
                        <i data-lucide="zap" class="h-4 w-4"></i> طباعة مباشرة (Zebra)
                    </button>
                    <button type="button" id="clearListBtn" disabled
                        class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-extrabold text-red-600 opacity-40 transition hover:bg-red-50 disabled:cursor-not-allowed">
                        <i data-lucide="trash-2" class="h-4 w-4"></i> مسح القائمة
                    </button>
                </div>
            </div>
            <div id="zplStatus" class="hidden border-b border-slate-100 px-5 py-3 text-xs font-semibold leading-6"></div>
            <div id="selectedItemsList" class="divide-y divide-slate-100">
                <p class="px-5 py-10 text-center text-sm text-slate-400">ابحث وأضف قطعًا للطباعة</p>
            </div>
        </section>
    @endif
</div>

<script src="{{ asset('vendor/browserprint/BrowserPrint.js') }}"></script>

<script>
(function () {
    var searchInput = document.getElementById('itemSearchInput');
    var resultsBox = document.getElementById('itemSearchResults');
    var listBox = document.getElementById('selectedItemsList');
    var countLabel = document.getElementById('selectedCount');
    var designSelect = document.getElementById('designSelect');
    var printBtn = document.getElementById('printBtn');
    var zplPrintBtn = document.getElementById('zplPrintBtn');
    var clearListBtn = document.getElementById('clearListBtn');
    var zplStatus = document.getElementById('zplStatus');
    if (!searchInput) return;

    var selectedItems = @json($preselectedItems ?? []);
    var currentResults = [];
    var highlightedIndex = -1;
    var searchTimer = null;
    var searchController = null;

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function formatNumber(n) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function detailLine(item) {
        var bits = [];
        if (item.karat) bits.push(item.karat + ' عيار');
        if (item.weight_g) bits.push(item.weight_g + ' جم');
        (item.variants || []).forEach(function (v) { bits.push(escapeHtml(v.label) + ': ' + escapeHtml(v.value)); });
        return bits.join(' · ');
    }

    function thumbHtml(item) {
        return item.image
            ? '<img src="' + item.image + '" class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">'
            : '<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-4 w-4"></i></span>';
    }

    function setDropdownOpen(open) {
        resultsBox.classList.toggle('hidden', !open);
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
        buttons.forEach(function (btn, i) { btn.classList.toggle('bg-[#A8B0BB]/[0.09]', i === highlightedIndex); });
        buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
    }

    function renderDropdown(items) {
        resultsBox.innerHTML = '';
        currentResults = items.filter(function (item) { return !selectedItems.some(function (i) { return i.id === item.id; }); });
        highlightedIndex = -1;

        if (!currentResults.length) {
            resultsBox.innerHTML = '<div class="px-3 py-4 text-center text-xs text-slate-400">لا توجد نتائج مطابقة</div>';
            setDropdownOpen(true);
            return;
        }

        currentResults.forEach(function (item) {
            var line = detailLine(item);
            var opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition hover:bg-[#A8B0BB]/[0.09]';
            opt.innerHTML = thumbHtml(item) +
                '<span class="min-w-0 flex-1">' +
                    '<span class="flex items-center gap-2">' +
                        '<span class="truncate text-sm font-bold text-slate-700">' + escapeHtml(item.name || '—') + '</span>' +
                        (item.condition === 'used' ? '<span class="shrink-0 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">مستعمل</span>' : '') +
                    '</span>' +
                    '<span class="mt-0.5 block truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</span>' +
                    (line ? '<span class="mt-0.5 block truncate text-[11px] text-slate-500">' + line + '</span>' : '') +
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

    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        if (searchController) searchController.abort();
        var term = searchInput.value.trim();
        if (term.length < 2) { setDropdownOpen(false); return; }
        searchTimer = window.setTimeout(function () {
            searchController = new AbortController();
            fetch('{{ route('items.search') }}?q=' + encodeURIComponent(term) + '&status=in_stock', { headers: { Accept: 'application/json' }, signal: searchController.signal })
                .then(function (res) { return res.json(); })
                .then(renderDropdown)
                .catch(function (e) { if (e.name !== 'AbortError') setDropdownOpen(false); });
        }, 250);
    });

    searchInput.addEventListener('focus', function () {
        if (searchInput.value.trim() && currentResults.length) setDropdownOpen(true);
    });

    searchInput.addEventListener('keydown', function (e) {
        var isOpen = !resultsBox.classList.contains('hidden');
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
            var scanned = searchInput.value.trim();
            if (!scanned) return;
            if (isOpen && currentResults.length) {
                var item = currentResults[highlightedIndex >= 0 ? highlightedIndex : 0];
                if (item) addItem(item);
                return;
            }
            // ماسح الباركود يضغط Enter خلال أجزاء من الثانية قبل أن يرجع البحث (debounce 250ms + السيرفر)،
            // فكان الـEnter يُتجاهل ويبقى الكود بالخانة والمسح التالي يلتصق به. نبحث فورًا هنا ونضيف
            // المطابق التام لكود القطعة (أو النتيجة الوحيدة)، وإلا نعرض النتائج للاختيار.
            window.clearTimeout(searchTimer);
            if (searchController) searchController.abort();
            searchController = new AbortController();
            fetch('{{ route('items.search') }}?q=' + encodeURIComponent(scanned) + '&status=in_stock', { headers: { Accept: 'application/json' }, signal: searchController.signal })
                .then(function (res) { return res.json(); })
                .then(function (results) {
                    var exact = results.filter(function (r) { return String(r.item_code).toLowerCase() === scanned.toLowerCase(); });
                    var pick = exact[0] || (results.length === 1 ? results[0] : null);
                    if (pick) { addItem(pick); } else { renderDropdown(results); }
                })
                .catch(function (err) { if (err.name !== 'AbortError') setDropdownOpen(false); });
        } else if (e.key === 'Escape') {
            setDropdownOpen(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (!resultsBox.contains(e.target) && e.target !== searchInput) setDropdownOpen(false);
    });

    function addItem(item) {
        // نفرّغ الخانة دائمًا حتى لو القطعة مضافة أصلًا؛ وإلا بقي الكود بالخانة والتصق به المسح التالي
        searchInput.value = '';
        setDropdownOpen(false);
        searchInput.focus();
        if (selectedItems.some(function (i) { return i.id === item.id; })) return;
        selectedItems.push(item);
        renderList();
    }

    function removeItem(id) {
        selectedItems = selectedItems.filter(function (i) { return i.id !== id; });
        renderList();
    }

    function renderList() {
        countLabel.textContent = selectedItems.length;
        if (!selectedItems.length) {
            listBox.innerHTML = '<p class="px-5 py-10 text-center text-sm text-slate-400">ابحث وأضف قطعًا للطباعة</p>';
        } else {
            listBox.innerHTML = '';
            selectedItems.forEach(function (item, index) {
                var line = detailLine(item);
                var row = document.createElement('div');
                row.className = 'flex items-center gap-3 px-5 py-3';
                row.innerHTML = '<span class="w-8 shrink-0 text-center font-mono text-xs font-bold text-slate-400">' + (index + 1) + '</span>' + thumbHtml(item) +
                    '<div class="min-w-0 flex-1">' +
                        '<p class="flex items-center gap-2 truncate text-sm font-bold text-slate-800">' + escapeHtml(item.name || item.item_code) +
                            (item.condition === 'used' ? '<span class="shrink-0 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">مستعمل</span>' : '') +
                        '</p>' +
                        '<p class="truncate font-mono text-[11px] text-slate-400">' + escapeHtml(item.item_code) + '</p>' +
                        (line ? '<p class="truncate text-[11px] text-slate-500">' + line + '</p>' : '') +
                    '</div>';
                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600';
                removeBtn.innerHTML = '<i data-lucide="x" class="h-4 w-4"></i>';
                removeBtn.addEventListener('click', function () { removeItem(item.id); });
                row.appendChild(removeBtn);
                listBox.appendChild(row);
            });
            if (window.lucide) window.lucide.createIcons();
        }
        updatePrintLink();
    }

    if (clearListBtn) {
        clearListBtn.addEventListener('click', function () {
            if (!selectedItems.length) return;
            if (!window.confirm('مسح قائمة الطباعة؟ سيتم حذف ' + selectedItems.length + ' قطعة من القائمة (لا يتأثر المخزون).')) return;
            selectedItems = [];
            renderList();
        });
    }

    function updatePrintLink() {
        if (clearListBtn) {
            clearListBtn.disabled = !selectedItems.length;
            clearListBtn.classList.toggle('opacity-40', !selectedItems.length);
        }
        if (!selectedItems.length) {
            printBtn.classList.add('opacity-40', 'pointer-events-none');
            if (zplPrintBtn) { zplPrintBtn.disabled = true; zplPrintBtn.classList.add('opacity-40'); }
            return;
        }
        printBtn.classList.remove('opacity-40', 'pointer-events-none');
        if (zplPrintBtn) { zplPrintBtn.disabled = false; zplPrintBtn.classList.remove('opacity-40'); }
    }

    // المعاينة بـPOST بتبويب جديد: مئات القطع (فواتير كاملة) تتجاوز حدّ طول الرابط بـGET، وصفحة الطباعة هذي تبقى مفتوحة.
    // _allow_duplicate: إعادة فتح المعاينة بنفس القطع مقبولة (حماية التكرار بالخادم لا تطبَّق عليها).
    printBtn.addEventListener('click', function () {
        if (!selectedItems.length) return;
        var form = document.createElement('form');
        form.method = 'post';
        form.action = '{{ route('print-cards.preview.post') }}';
        form.target = '_blank';
        form.style.display = 'none';
        function field(name, value) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }
        field('_token', '{{ csrf_token() }}');
        field('_allow_duplicate', '1');
        field('design_id', designSelect.value);
        selectedItems.forEach(function (item) { field('item_ids[]', item.id); });
        document.body.appendChild(form);
        form.submit();
        window.setTimeout(function () { form.remove(); }, 1000);
    });

    function showZplStatus(message, tone) {
        if (!zplStatus) return;
        zplStatus.textContent = message;
        zplStatus.classList.remove('hidden', 'bg-emerald-50', 'text-[#16856B]', 'bg-red-50', 'text-red-700', 'bg-slate-50', 'text-slate-600');
        var toneClasses = tone === 'success' ? ['bg-emerald-50', 'text-[#16856B]']
            : tone === 'error' ? ['bg-red-50', 'text-red-700']
            : ['bg-slate-50', 'text-slate-600'];
        zplStatus.classList.add(toneClasses[0], toneClasses[1]);
    }

    if (zplPrintBtn) {
        zplPrintBtn.addEventListener('click', function () {
            if (!selectedItems.length) return;

            if (typeof window.BrowserPrint === 'undefined') {
                showZplStatus('أداة Zebra Browser Print غير مثبّتة على هذا الجهاز. ثبّتها من موقع Zebra الرسمي (Browser Print) ثم أعد تحميل الصفحة.', 'error');
                return;
            }

            showZplStatus('جاري البحث عن الطابعة المتصلة بجهازك...', 'info');

            window.BrowserPrint.getDefaultDevice('printer', function (device) {
                if (device && device.name) { sendToDevice(device); return; }
                pickFromLocalDevices();
            }, function () {
                pickFromLocalDevices();
            });
        });
    }

    function pickFromLocalDevices() {
        window.BrowserPrint.getLocalDevices(function (devices) {
            var list = (devices && devices.printer) ? devices.printer : [];
            if (!list.length) {
                showZplStatus('ما فيه طابعة متصلة تقدر Browser Print تكتشفها. تأكد إن الطابعة موصولة وشغّالة.', 'error');
                return;
            }
            sendToDevice(list[0]);
        }, function () {
            showZplStatus('تعذّر الاتصال بأداة Browser Print. تأكد إنها شغّالة بالجهاز.', 'error');
        }, 'printer');
    }

    function sendToDevice(device) {
        showZplStatus('جاري تجهيز بيانات الطباعة...', 'info');

        var formData = new FormData();
        formData.append('design_id', designSelect.value);
        selectedItems.forEach(function (item) { formData.append('item_ids[]', item.id); });

        fetch('{{ route('print-cards.zpl.post') }}', {
            method: 'POST',
            body: formData,
            headers: { Accept: 'text/plain', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (res) {
                if (!res.ok) throw new Error('server');
                return res.text();
            })
            .then(function (zpl) {
                showZplStatus('جاري الإرسال للطابعة "' + (device.name || '') + '"...', 'info');
                device.send(zpl, function () {
                    showZplStatus('تم إرسال ' + selectedItems.length + ' بطاقة للطابعة "' + (device.name || '') + '" بنجاح.', 'success');
                }, function (error) {
                    showZplStatus('فشل الإرسال للطابعة: ' + error, 'error');
                });
            })
            .catch(function () {
                showZplStatus('تعذّر تجهيز بيانات الطباعة، حاول مرة أخرى.', 'error');
            });
    }

    designSelect.addEventListener('change', updatePrintLink);

    // ===== اختيار القطع من الفواتير / سندات العرض =====
    var docList = document.getElementById('docList');
    var docSearch = document.getElementById('docSearchInput');
    var docAddBtn = document.getElementById('docAddBtn');
    var docOnly = document.getElementById('docOnlyInStock');
    var docSelCount = document.getElementById('docSelectedCount');
    var docPieces = document.getElementById('docPiecesCount');
    var docMsg = document.getElementById('docMessage');
    var docRows = [];
    var docTab = 'all';
    var chosenDocs = {};
    var docTimer = null;

    function docKey(d) { return d.type + ':' + d.id; }
    function rowPieces(d) { return docOnly && docOnly.checked ? d.in_stock : d.total; }

    function refreshDocSummary() {
        var keys = Object.keys(chosenDocs);
        var pieces = 0;
        keys.forEach(function (k) { pieces += rowPieces(chosenDocs[k]); });
        docSelCount.textContent = keys.length;
        docPieces.textContent = pieces;
        docAddBtn.disabled = !keys.length || pieces === 0;
        docAddBtn.classList.toggle('opacity-40', docAddBtn.disabled);
    }

    function showDocMessage(text, tone) {
        docMsg.textContent = text;
        docMsg.classList.remove('hidden', 'bg-emerald-50', 'text-[#16856B]', 'bg-red-50', 'text-red-700', 'bg-slate-50', 'text-slate-600');
        var tones = tone === 'success' ? ['bg-emerald-50', 'text-[#16856B]']
            : tone === 'error' ? ['bg-red-50', 'text-red-700']
            : ['bg-slate-50', 'text-slate-600'];
        docMsg.classList.add(tones[0], tones[1]);
    }

    function renderDocTabs() {
        var counts = { all: docRows.length, offer: 0, invoice: 0 };
        docRows.forEach(function (d) { counts[d.type] = (counts[d.type] || 0) + 1; });
        document.querySelectorAll('#docTabs .doc-tab').forEach(function (btn) {
            var key = btn.getAttribute('data-doc-tab');
            var active = key === docTab;
            btn.querySelector('.doc-tab-count').textContent = '(' + (counts[key] || 0) + ')';
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('bg-slate-100', !active);
            btn.classList.toggle('text-slate-600', !active);
        });
    }

    document.querySelectorAll('#docTabs .doc-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            docTab = btn.getAttribute('data-doc-tab');
            renderDocs();
        });
    });

    function renderDocs() {
        renderDocTabs();
        var shown = docRows.filter(function (d) { return docTab === 'all' || d.type === docTab; });
        if (!shown.length) {
            docList.innerHTML = '<p class="px-5 py-8 text-center text-sm text-slate-400">لا توجد مستندات مطابقة</p>';
            return;
        }
        docList.innerHTML = '';
        shown.forEach(function (d, index) {
            var key = docKey(d);
            var unavailable = d.total > d.in_stock
                ? ' <span class="text-[10px] font-semibold text-slate-400">(' + (d.total - d.in_stock) + ' غير متاحة)</span>' : '';
            var label = document.createElement('label');
            label.className = 'flex cursor-pointer items-center gap-3 px-5 py-2.5 transition hover:bg-slate-50';
            label.innerHTML =
                '<span class="w-7 shrink-0 text-center font-mono text-xs font-bold text-slate-400">' + (index + 1) + '</span>' +
                '<input type="checkbox" class="h-4 w-4 shrink-0 rounded border-slate-300 text-[#7F1D2D]"' + (chosenDocs[key] ? ' checked' : '') + '>' +
                '<span class="shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">' + escapeHtml(d.type_label) + '</span>' +
                '<span class="min-w-0 flex-1">' +
                    '<span class="block truncate text-sm font-bold text-slate-800">' + escapeHtml(d.number) + ' — ' + escapeHtml(d.party || '—') + '</span>' +
                    '<span class="block text-[11px] text-slate-400">' + escapeHtml(d.date || '') + '</span>' +
                '</span>' +
                '<span class="shrink-0 rounded-lg bg-[#7F1D2D]/10 px-2.5 py-1 text-xs font-extrabold text-[#7F1D2D]">' + d.in_stock + ' قطعة' + unavailable + '</span>';
            label.querySelector('input').addEventListener('change', function (e) {
                if (e.target.checked) { chosenDocs[key] = d; } else { delete chosenDocs[key]; }
                refreshDocSummary();
            });
            docList.appendChild(label);
        });
    }

    function loadDocs(term) {
        docList.innerHTML = '<p class="px-5 py-8 text-center text-sm text-slate-400">جاري التحميل...</p>';
        fetch('{{ route('print-cards.documents') }}?q=' + encodeURIComponent(term || ''), { headers: { Accept: 'application/json' } })
            .then(function (res) { if (!res.ok) throw new Error('server'); return res.json(); })
            .then(function (rows) { docRows = rows; renderDocs(); })
            .catch(function () {
                docList.innerHTML = '<p class="px-5 py-8 text-center text-sm text-red-600">تعذّر تحميل المستندات</p>';
            });
    }

    docAddBtn.addEventListener('click', function () {
        var keys = Object.keys(chosenDocs);
        if (!keys.length) return;
        var invoiceIds = [];
        var offerIds = [];
        keys.forEach(function (k) { (chosenDocs[k].type === 'invoice' ? invoiceIds : offerIds).push(chosenDocs[k].id); });

        docAddBtn.disabled = true;
        showDocMessage('جاري جلب القطع...', 'info');

        fetch('{{ route('print-cards.documents.items') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ invoice_ids: invoiceIds, offer_ids: offerIds, only_in_stock: !!(docOnly && docOnly.checked) }),
        })
            .then(function (res) { if (!res.ok) throw new Error('server'); return res.json(); })
            .then(function (data) {
                var known = {};
                selectedItems.forEach(function (i) { known[i.id] = true; });
                var added = 0;
                var duplicates = 0;
                data.items.forEach(function (item) {
                    if (known[item.id]) { duplicates++; return; }
                    known[item.id] = true;
                    selectedItems.push(item);
                    added++;
                });
                chosenDocs = {};
                renderDocs();
                refreshDocSummary();
                renderList();
                showDocMessage(
                    'أُضيفت ' + added + ' قطعة إلى قائمة الطباعة' + (duplicates ? ' (تخطّيت ' + duplicates + ' مكررة)' : '') +
                    (data.truncated ? ' — العدد تجاوز الحد الأقصى (3000)، أُضيفت أول 3000 فقط' : '') + '.',
                    data.truncated ? 'error' : 'success'
                );
            })
            .catch(function () {
                showDocMessage('تعذّر جلب قطع المستندات، حاول مرة أخرى.', 'error');
                refreshDocSummary();
            });
    });

    // تحديد الكل / النطاق يعمل على المستندات الظاهرة بالتبويب الحالي (وبنتيجة البحث الحالية)
    function shownDocs() { return docRows.filter(function (d) { return docTab === 'all' || d.type === docTab; }); }
    // الرقم الفعلي للمستند = آخر مجموعة أرقام بالرقم (PI-0012 → 12)
    function docNumber(value) {
        var m = String(value || '').match(/(\d+)\D*$/);
        return m ? parseInt(m[1], 10) : null;
    }

    document.getElementById('docSelectAllBtn').addEventListener('click', function () {
        shownDocs().forEach(function (d) { chosenDocs[docKey(d)] = d; });
        renderDocs();
        refreshDocSummary();
        showDocMessage('تم تحديد ' + shownDocs().length + ' مستند.', 'info');
    });

    document.getElementById('docClearBtn').addEventListener('click', function () {
        chosenDocs = {};
        renderDocs();
        refreshDocSummary();
        docMsg.classList.add('hidden');
    });

    document.getElementById('docRangeBtn').addEventListener('click', function () {
        var from = docNumber(document.getElementById('docRangeFrom').value);
        var to = docNumber(document.getElementById('docRangeTo').value);
        if (from === null || to === null) {
            showDocMessage('اكتب رقم البداية ورقم النهاية للنطاق.', 'error');
            return;
        }
        // النطاق على رقم الصف الظاهر بالقائمة (1، 2، 3…) حسب التبويب والبحث الحاليين
        var shown = shownDocs();
        var lo = Math.min(from, to), hi = Math.max(from, to), n = 0;
        shown.forEach(function (d, index) {
            var row = index + 1;
            if (row >= lo && row <= hi) { chosenDocs[docKey(d)] = d; n++; }
        });
        renderDocs();
        refreshDocSummary();
        showDocMessage(n ? 'تم تحديد ' + n + ' مستند من الصف ' + lo + ' إلى ' + Math.min(hi, shown.length) + '.'
            : 'لا توجد صفوف ضمن النطاق ' + lo + ' – ' + hi + ' (عدد الصفوف الظاهرة ' + shown.length + ').',
            n ? 'info' : 'error');
    });

    docOnly.addEventListener('change', refreshDocSummary);
    docSearch.addEventListener('input', function () {
        window.clearTimeout(docTimer);
        docTimer = window.setTimeout(function () { loadDocs(docSearch.value.trim()); }, 300);
    });
    loadDocs('');

    // قطع جاية من فاتورة شراء أو سند عرض — تُعرض بالقائمة فورًا عند فتح الشاشة.
    if (selectedItems.length) renderList();
})();
</script>
@endsection
