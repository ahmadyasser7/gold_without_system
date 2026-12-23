{{-- V2 · طباعة الباركود: إطار V2 (شريط + مفاتيح) وبداخله نفس أدوات الاختيار والتصميم والمعاينة والطباعة المباشرة (Zebra) والمنطق كما هو.
     المتغيرات: $cardDesigns $defaultDesignId $printers $defaultPrinterId $preselectedItems --}}
@extends('v2.layouts.gk')

@push('head')
<style>
.gk-root .pcv{padding:10px;display:flex;flex-direction:column;gap:8px;flex:1 1 0;min-height:0}
.gk-root .pcv .hidden{display:none!important}.gk-root .pcv .opacity-40{opacity:.45}.gk-root .pcv .pointer-events-none{pointer-events:none}
.gk-root .pc-warn{background:#fff3e0;border:1px solid #f3d29b;color:#8a4b08;padding:10px 14px;font-size:13px}.gk-root .pc-warn a{font-weight:700;text-decoration:underline}
.gk-root .pc-top{display:grid;grid-template-columns:1fr 300px;gap:10px;background:#fff;border:1px solid var(--c-line);border-inline-start:3px solid #5b3fc4;padding:8px 12px}
.gk-root .pc-f label{display:block;font-size:12.5px;margin-bottom:3px}.gk-root .pc-rel{position:relative}
.gk-root .pcv input[type=text],.gk-root .pcv select{width:100%;box-sizing:border-box;height:28px;border:1px solid #c9d2e0;border-radius:3px;padding:0 8px;font:inherit;font-size:12.5px;background:#fff}
.gk-root .pcv input:focus,.gk-root .pcv select:focus{outline:2px solid #cfc5f3;border-color:#5b3fc4}
.gk-root .pc-dd{position:absolute;inset-inline:0;top:100%;z-index:40;background:#fff;border:1px solid #c9d2e0;box-shadow:0 8px 24px rgba(0,0,0,.15);max-height:300px;overflow:auto}
.gk-root .pc-opt{display:flex;width:100%;gap:8px;align-items:center;border:0;background:#fff;padding:5px 10px;text-align:start;font:inherit;font-size:12.5px;cursor:pointer;border-bottom:1px solid #f0f1f5}.gk-root .pc-opt:hover,.gk-root .pc-opt.hi{background:#f3f0fc}
.gk-root .pc-m{flex:1;min-width:0}.gk-root .pc-m b{display:block;font-weight:700}.gk-root .pc-s{display:block;color:var(--c-muted);font-size:11.5px;font-family:'IBM Plex Mono',monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gk-root .pc-none{padding:10px;text-align:center;color:var(--c-muted);font-size:12.5px}
.gk-root .pc-th{width:30px;height:30px;object-fit:cover;border:1px solid #dde1ea;flex:none;background:#f5f6fa}
.gk-root .pc-tag{display:inline-block;border-radius:3px;padding:0 6px;margin-inline-start:6px;font-size:10.5px;line-height:16px;background:#fff3e0;color:#b54708}
.gk-root .pc-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;flex:1;min-height:0}
.gk-root .pc-pane{background:#fff;border:1px solid var(--c-line);display:flex;flex-direction:column;min-height:0;min-width:0}
.gk-root .pc-pane h3{margin:0;padding:6px 12px;font-size:13px;color:#5b3fc4;background:#f3f0fc;border-bottom:1px solid var(--c-line)}.gk-root .pc-sub{font-weight:400;color:var(--c-muted);font-size:12px;margin-inline-start:8px}
.gk-root .pc-tools{display:flex;gap:8px;align-items:center;padding:6px 12px;border-bottom:1px solid #eef0f4;font-size:12.5px;flex-wrap:wrap}.gk-root .pc-tools2{background:#fafbfd}.gk-root .pc-grow{flex:1;min-width:160px}
.gk-root .pc-num{width:80px!important;text-align:center;font-family:'IBM Plex Mono',monospace}.gk-root .pc-sep{width:1px;height:18px;background:#d5d9e3}
.gk-root .pcv .ui-btn--soft{height:26px;padding:0 10px}
.gk-root .stc-seg{display:inline-flex}.gk-root .stc-seg button{border:1px solid var(--c-line);margin-inline-start:-1px;background:#fff;padding:3px 12px;font:inherit;font-size:12.5px;color:var(--c-muted);cursor:pointer}.gk-root .stc-seg button.on{background:#5b3fc4;color:#fff;border-color:#5b3fc4}
.gk-root .pc-msg{padding:5px 12px;font-size:12.5px;font-weight:700;border-bottom:1px solid #eef0f4}.gk-root .pc-msg.ok{background:#e8f6ee;color:#14703c}.gk-root .pc-msg.err{background:#fde8e8;color:#b42318}.gk-root .pc-msg.nt{background:#f3f4f8;color:#4a5568}
.gk-root .pc-docs{flex:1;min-height:120px;overflow:auto}
.gk-root .pc-row{display:flex;align-items:center;gap:10px;padding:5px 12px;border-bottom:1px solid #f0f1f5;font-size:12.5px;cursor:pointer}.gk-root .pc-row:hover{background:#f7f5fd}
.gk-root .pc-i{width:26px;text-align:center;color:var(--c-muted);font-family:'IBM Plex Mono',monospace;font-size:11.5px;flex:none}
.gk-root .pc-chip{display:inline-block;border-radius:3px;padding:0 7px;font-size:11px;line-height:17px;background:#e8eefc;color:#3556b0;flex:none}.gk-root .pc-cnt{display:inline-block;border-radius:3px;padding:0 8px;font-size:11.5px;line-height:19px;background:#f3f0fc;color:#5b3fc4;font-weight:700;flex:none}
.gk-root .pc-x{border:0;background:none;color:#9aa3b2;cursor:pointer;font-size:14px;padding:2px 6px}.gk-root .pc-x:hover{color:#d92d20}
.gk-root .pc-empty{padding:30px 10px;text-align:center;color:var(--c-muted);font-size:13px;margin:0}
.gk-root .pc-foot{display:flex;gap:10px;align-items:center;padding:6px 12px;border-top:1px solid var(--c-line);font-size:12.5px;flex-wrap:wrap}.gk-root .pc-sp{flex:1}.gk-root .pc-chk{display:flex;gap:5px;align-items:center;cursor:pointer}
.gk-root .pv2 .cmp-shell{display:flex!important;flex-direction:column;height:calc((100vh - 56px) / var(--cmp-scale,.92));min-height:0}
.gk-root .pv2 .cmp-shell .cmp-shell__main{flex:1;min-height:0;display:flex;flex-direction:column;background:#f0f0f0}
.gk-root .cmp-shell__main{background:#f0f0f0!important}
.gk-root .ui-btn--primary .p3-kbd{color:#16233b;background:#fff}
.gk-root a.lst-b.lst-dis,.gk-root button.lst-b.lst-dis{opacity:.45;pointer-events:none}
@media (max-width:900px){.gk-root .pc-grid,.gk-root .pc-top{grid-template-columns:1fr}}
.gk-root [hidden]{display:none!important}
</style>
@endpush

@section('title', 'طباعة باركود')

@section('gk_bar')
<nav class="cmp-top cmp-nav" dir="rtl" style="--h:#5b3fc4" aria-label="التنقل">
  <div class="cmp-bar">
    <a href="{{ route('items.index') }}" class="cmp-bar__sec" aria-label="المخزون"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M21 8l-9-5-9 5v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8"></path></svg><span>المخزون</span></a>
    <i data-ic="chev-left" data-s="14" data-w="2" data-c="cmp-bar__sep"></i><a href="{{ route('print-cards.index') }}" class="cmp-bar__page" aria-current="page">طباعة باركود</a>
    <div class="cmp-bar__tools" id="cmp-bar-tools">
      <div class="cbt cbt--page">
        <div class="ui-page-header__titles"><h1 class="ui-page-header__title"><span class="sr-only">طباعة باركود</span> <span class="lst-count">ابحث عن القطع أو اختر فواتير كاملة، اختر التصميم ثم اطبع</span></h1></div>
        <span class="cbt__sp"></span>
        <div class="ui-page-header__actions cbt__acts">@if ($cardDesigns->isNotEmpty())<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b lst-dis opacity-40" id="printBtn">طباعة الكروت <kbd class="dv-k p3-kbd" dir="ltr">Ctrl+P</kbd></button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="zplPrintBtn" disabled>طباعة مباشرة (Zebra)</button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="clearListBtn" disabled>مسح القائمة</button>@endif<a class="ui-btn ui-btn--plain fsa-act" href="{{ route('items.index') }}">رجوع للقطع <kbd class="dv-k" dir="ltr">Esc</kbd></a></div>
      </div>
    </div>
    <button type="button" class="p56u-star ease" id="star" aria-pressed="false" title="تثبيت هذه الصفحة في المفضلة"><i data-ic="star" data-s="15"></i><span id="favT">للمفضلة</span></button>
  </div>
</nav>
@endsection

@section('gk_keys')
  <span><kbd dir="ltr">F2</kbd> بحث عن قطعة</span>
  <span><kbd dir="ltr">Ctrl+P</kbd> طباعة الكروت</span>
  <span><kbd dir="ltr">Esc</kbd> رجوع</span>
@endsection

@section('gk_main')
<div class="cmp-sub pcv">
@if ($cardDesigns->isEmpty())
  <div class="pc-warn">ما فيه أي تصميم بطاقة مفعّل بعد. أنشئ تصميمًا أولًا من <a href="{{ route('settings.card-designs.index') }}">إعدادات تصميم الكروت</a>.</div>
@else
  <div class="pc-top">
    <div class="pc-f pc-rel"><label for="itemSearchInput">ابحث عن قطعة <kbd class="dv-k" dir="ltr">F2</kbd></label>
      <input type="text" id="itemSearchInput" autocomplete="off" placeholder="كود القطعة أو الاسم أو الرقم الإضافي أو رقم الموديل…">
      <div id="itemSearchResults" class="pc-dd hidden"></div></div>
    <div class="pc-f pc-w"><label for="designSelect">التصميم</label>
      <select id="designSelect">@foreach ($cardDesigns as $design)<option value="{{ $design->id }}" @selected($design->id === $defaultDesignId)>{{ $design->name }} ({{ rtrim(rtrim(number_format($design->width_mm, 2), '0'), '.') }}×{{ rtrim(rtrim(number_format($design->height_mm, 2), '0'), '.') }} مم)</option>@endforeach</select></div>
  </div>
  <div class="pc-grid">
    <div class="pc-pane">
      <h3>اختيار القطع من الفواتير <span class="pc-sub">حدّد فاتورة أو أكثر ثم أضف قطعها لقائمة الطباعة</span></h3>
      <div class="pc-tools">
        <span class="stc-seg" id="docTabs"><button type="button" data-doc-tab="all" class="doc-tab">الكل <span class="doc-tab-count"></span></button><button type="button" data-doc-tab="offer" class="doc-tab">سندات العرض <span class="doc-tab-count"></span></button><button type="button" data-doc-tab="invoice" class="doc-tab">فواتير الشراء <span class="doc-tab-count"></span></button></span>
        <input type="text" id="docSearchInput" autocomplete="off" placeholder="رقم الفاتورة أو اسم العميل/المورد…" class="pc-grow">
      </div>
      <div class="pc-tools pc-tools2">
        <button type="button" id="docSelectAllBtn" class="ui-btn ui-btn--soft">تحديد الكل</button>
        <button type="button" id="docClearBtn" class="ui-btn ui-btn--soft">إلغاء التحديد</button>
        <span class="pc-sep"></span>
        <span>من رقم</span><input type="text" id="docRangeFrom" inputmode="numeric" autocomplete="off" class="pc-num">
        <span>إلى رقم</span><input type="text" id="docRangeTo" inputmode="numeric" autocomplete="off" class="pc-num">
        <button type="button" id="docRangeBtn" class="ui-btn ui-btn--soft">تحديد النطاق</button>
      </div>
      <div id="docMessage" class="pc-msg hidden"></div>
      <div id="docList" class="pc-docs"></div>
      <div class="pc-foot">
        <span>المحدد: <b id="docSelectedCount">0</b> مستند — <b id="docPiecesCount">0</b> قطعة</span>
        <span class="pc-sp"></span>
        <label class="pc-chk"><input type="checkbox" id="docOnlyInStock" checked> المتاحة بالمخزون فقط</label>
        <button type="button" id="docAddBtn" class="ui-btn ui-btn--primary" disabled>إضافة القطع إلى القائمة</button>
      </div>
    </div>
    <div class="pc-pane">
      <h3>قائمة الطباعة <span class="pc-sub"><b id="selectedCount">0</b> قطعة مضافة</span></h3>
      <div id="zplStatus" class="pc-msg hidden"></div>
      <div id="selectedItemsList" class="pc-docs"><p class="pc-empty">ابحث وأضف قطعًا للطباعة</p></div>
    </div>
  </div>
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
            ? '<img src="' + item.image + '" class="pc-th" alt="">'
            : '<span class="pc-th"></span>';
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
        buttons.forEach(function (btn, i) { btn.classList.toggle('hi', i === highlightedIndex); });
        buttons[highlightedIndex].scrollIntoView({ block: 'nearest' });
    }

    function renderDropdown(items) {
        resultsBox.innerHTML = '';
        currentResults = items.filter(function (item) { return !selectedItems.some(function (i) { return i.id === item.id; }); });
        highlightedIndex = -1;

        if (!currentResults.length) {
            resultsBox.innerHTML = '<div class="pc-none">لا توجد نتائج مطابقة</div>';
            setDropdownOpen(true);
            return;
        }

        currentResults.forEach(function (item) {
            var line = detailLine(item);
            var opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'pc-opt';
            opt.innerHTML = thumbHtml(item) +
                '<span class="pc-m"><b>' + escapeHtml(item.name || '—') + (item.condition === 'used' ? '<span class="pc-tag">مستعمل</span>' : '') + '</b>' +
                    '<span class="pc-s">' + escapeHtml(item.item_code) + '</span>' +
                    (line ? '<span class="pc-s" style="font-family:inherit">' + line + '</span>' : '') +
                '</span>' +
                '<span class="pc-cnt">' + formatNumber(item.sell_price) + '</span>';
            opt.addEventListener('mousedown', function (e) {
                e.preventDefault();
                addItem(item);
            });
            resultsBox.appendChild(opt);
        });
        setDropdownOpen(true);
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
            listBox.innerHTML = '<p class="pc-empty">ابحث وأضف قطعًا للطباعة</p>';
        } else {
            listBox.innerHTML = '';
            selectedItems.forEach(function (item, index) {
                var line = detailLine(item);
                var row = document.createElement('div');
                row.className = 'pc-row';
                row.innerHTML = '<span class="pc-i">' + (index + 1) + '</span>' + thumbHtml(item) +
                    '<span class="pc-m"><b>' + escapeHtml(item.name || item.item_code) + (item.condition === 'used' ? '<span class="pc-tag">مستعمل</span>' : '') + '</b>' +
                        '<span class="pc-s">' + escapeHtml(item.item_code) + '</span>' +
                        (line ? '<span class="pc-s" style="font-family:inherit">' + line + '</span>' : '') +
                    '</span>';
                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'pc-x'; removeBtn.title = 'إزالة';
                removeBtn.innerHTML = '&#10005;';
                removeBtn.addEventListener('click', function () { removeItem(item.id); });
                row.appendChild(removeBtn);
                listBox.appendChild(row);
            });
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
        zplStatus.classList.remove('hidden', 'ok', 'err', 'nt');
        zplStatus.classList.add(tone === 'success' ? 'ok' : tone === 'error' ? 'err' : 'nt');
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
        docMsg.classList.remove('hidden', 'ok', 'err', 'nt');
        docMsg.classList.add(tone === 'success' ? 'ok' : tone === 'error' ? 'err' : 'nt');
    }

    function renderDocTabs() {
        var counts = { all: docRows.length, offer: 0, invoice: 0 };
        docRows.forEach(function (d) { counts[d.type] = (counts[d.type] || 0) + 1; });
        document.querySelectorAll('#docTabs .doc-tab').forEach(function (btn) {
            var key = btn.getAttribute('data-doc-tab');
            var active = key === docTab;
            btn.querySelector('.doc-tab-count').textContent = '(' + (counts[key] || 0) + ')';
            btn.classList.toggle('on', active);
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
            docList.innerHTML = '<p class="pc-empty">لا توجد مستندات مطابقة</p>';
            return;
        }
        docList.innerHTML = '';
        shown.forEach(function (d, index) {
            var key = docKey(d);
            var unavailable = d.total > d.in_stock
                ? ' <span style="color:var(--c-muted);font-size:11px">(' + (d.total - d.in_stock) + ' غير متاحة)</span>' : '';
            var label = document.createElement('label');
            label.className = 'pc-row';
            label.innerHTML =
                '<span class="pc-i">' + (index + 1) + '</span>' +
                '<input type="checkbox"' + (chosenDocs[key] ? ' checked' : '') + '>' +
                '<span class="pc-chip">' + escapeHtml(d.type_label) + '</span>' +
                '<span class="pc-m"><b>' + escapeHtml(d.number) + ' — ' + escapeHtml(d.party || '—') + '</b>' +
                    '<span class="pc-s" style="font-family:inherit">' + escapeHtml(d.date || '') + '</span>' +
                '</span>' +
                '<span class="pc-cnt">' + d.in_stock + ' قطعة' + unavailable + '</span>';
            label.querySelector('input').addEventListener('change', function (e) {
                if (e.target.checked) { chosenDocs[key] = d; } else { delete chosenDocs[key]; }
                refreshDocSummary();
            });
            docList.appendChild(label);
        });
    }

    function loadDocs(term) {
        docList.innerHTML = '<p class="pc-empty">جاري التحميل…</p>';
        fetch('{{ route('print-cards.documents') }}?q=' + encodeURIComponent(term || ''), { headers: { Accept: 'application/json' } })
            .then(function (res) { if (!res.ok) throw new Error('server'); return res.json(); })
            .then(function (rows) { docRows = rows; renderDocs(); })
            .catch(function () {
                docList.innerHTML = '<p class="pc-empty" style="color:#b42318">تعذّر تحميل المستندات</p>';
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

@push('v2_scripts')
<script>document.addEventListener('keydown', function (e) {
  var t = /input|textarea|select/i.test(e.target.tagName || '');
  if (e.key === 'F2') { var s = document.getElementById('itemSearchInput'); if (s) { e.preventDefault(); s.focus(); s.select(); } }
  else if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) { var b = document.getElementById('printBtn'); if (b) { e.preventDefault(); if (!b.classList.contains('pointer-events-none')) b.click(); } }
  else if (e.key === 'Escape' && !t && !GkUi.dialogOpen()) location.href = @json(route('items.index'));
});</script>
@endpush
