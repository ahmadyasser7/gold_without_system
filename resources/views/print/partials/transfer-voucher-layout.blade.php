<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        /*
         * تخطيط سند نقل القطع (العادي/المصوّر). التقسيم لصفحات بالسيرفر بأعداد ثابتة:
         *  - العادي: 35 صف بكل صفحة، الملاحظات والإجماليات بآخر صفحة لو فيها <= 27 صف وإلا صفحة أخيرة إضافية.
         *  - المصوّر: 24 بطاقة (8 صفوف × 3) بكل صفحة، والحد بآخر صفحة 18 بطاقة.
         * قيم الترويسة الافتراضية من إعدادات الشركة؛ ما لا مصدر له يبدأ فاضيًا ويُكتب/يُحفظ من صفحة الطباعة (localStorage).
         *
         * ملاحظة (المرحلة 4 — الطباعة المجمّعة): حسابات كل سند (الإجماليات، التقسيم
         * لصفحات، الترويسة، مساعدات العرض) انتقلت لـ resources/views/print/partials/transfer-voucher-pages.blade.php
         * حتى تصلح للاستدعاء عدة مرات (سند واحد لكل استدعاء) من صفحة حزمة الطباعة
         * المجمّعة بدون تكرار حاوية .pages. هنا يبقى فقط ما يخص المستند كوثيقة واحدة
         * (الخطوط/الألوان/المقاسات) وما يحتاجه شريط الأدوات التفاعلي (لا يظهر بالحزمة).
         */
        $displayTitle = $title;
        $fontFamilyName = $config['font_family'] ?? 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];

        $pageWidth = (float) ($config['page_width'] ?? 210);
        $pageHeight = (float) ($config['page_height'] ?? 297);
        $marginTop = (float) ($config['margin_top'] ?? 12);
        $marginRight = (float) ($config['margin_right'] ?? 12);
        $marginBottom = (float) ($config['margin_bottom'] ?? 12);
        $marginLeft = (float) ($config['margin_left'] ?? 12);
        $primary = $config['primary_color'] ?? '#7F1D2D';
        $secondary = $config['secondary_color'] ?? '#A8B0BB';
        $ink = $config['text_color'] ?? '#1F2937';

        // وضع النسخة المعتمدة "المجمَّدة" (راجع ExhibitionPrintSnapshotController::show):
        // $voucher/$exhibition/$setting كائنات stdClass خفيفة مبنية من JSON مجمَّد بدل
        // نماذج Eloquent حية، و$isTransfer/$frozenHeader/$frozenLogoUrl تُمرَّر جاهزة من
        // الكنترولر (وتصل تلقائيًا لـtransfer-voucher-pages.blade.php عبر مشاركة نطاق
        // المتغيرات التي يوفرها @include). كل الفروع أدناه تحافظ على سلوك الطباعة الحية
        // 100% لو $frozen غير معرّف.
        $frozen = $frozen ?? false;

        // $logoUrl/$hdrLabels مطلوبان هنا فقط لعناصر شريط الأدوات (زر إظهار/إخفاء
        // الشعار + تسميات أزرار الحقول) — نفس الحساب الدقيق يتكرر أيضًا داخل
        // transfer-voucher-pages.blade.php لأنه يُستخدم هناك مع ترويسة كل صفحة.
        $logoUrl = $frozen
            ? ($frozenLogoUrl ?? null)
            : ((($config['show_logo'] ?? true) && $setting->company_logo) ? \Illuminate\Support\Facades\Storage::url($setting->company_logo) : null);
        $hdrLabels = [
            'name_ar' => 'الاسم (عربي)', 'name_en' => 'الاسم (إنجليزي)', 'cr' => 'السجل التجاري', 'vat' => 'الرقم الضريبي',
            'addr_ar' => 'العنوان (عربي)', 'addr_en' => 'العنوان (إنجليزي)', 'mobile' => 'الجوال',
        ];
    @endphp
    <title>{{ $displayTitle }} {{ $voucher->voucher_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    <style>
        :root { --g: {{ $primary }}; --silver: {{ $secondary }}; --ink: {{ $ink }}; --mute: #5d6b63; --rule: #c9d1cc; --tint: #f1f5f2; }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e4e8e6; color: var(--ink); font-family: '{{ $fontFamilyName }}', 'Tajawal', 'Segoe UI', Tahoma, sans-serif; -webkit-font-smoothing: antialiased; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        bdi.l { direction: ltr; unicode-bidi: isolate; }
        .num { font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; letter-spacing: -.01em; direction: ltr; unicode-bidi: isolate; }
        .na, .muted { color: var(--mute); }

        /* ===== أدوات الشاشة (لا تُطبع) ===== */
        .tool { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid #cfd7d3; padding: 10px 16px; }
        .tool-in { max-width: 1100px; margin: 0 auto; display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; font-size: 13px; }
        .tool b.tag { font-size: 12px; color: #5b6a62; font-weight: 700; }
        .grp { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .chip { font: inherit; font-size: 12.5px; font-weight: 600; border: 1px solid #cfd7d3; background: #eef2f0; color: #14201a; padding: 5px 12px; border-radius: 999px; cursor: pointer; }
        .chip[aria-pressed="true"] { background: var(--g); color: #fff; border-color: var(--g); }
        .chip[aria-pressed="false"] { text-decoration: line-through; opacity: .7; }
        .chip.plain { text-decoration: none !important; opacity: 1; }
        .btn-print { font: inherit; font-size: 13px; font-weight: 700; border: 0; background: var(--g); color: #fff; padding: 7px 18px; border-radius: 8px; cursor: pointer; }
        .chip:focus-visible, .btn-print:focus-visible { outline: 2px solid var(--g); outline-offset: 2px; }
        .tool-note { flex-basis: 100%; font-size: 12px; color: #5b6a62; line-height: 1.6; }

        .stage { padding: 18px 16px 40px; overflow-x: auto; }
        .pages { display: flex; flex-direction: column; align-items: center; gap: 18px; }

        /* ===== ورقة ===== */
        .sheet { width: {{ $pageWidth }}mm; height: {{ $pageHeight }}mm; background: #fff; color: var(--ink); padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; display: flex; flex-direction: column; box-shadow: 0 6px 24px rgba(0,0,0,.22); position: relative; font-size: 11px; line-height: 1.45; flex: none; overflow: hidden; }

        /* الترويسة */
        .lh { display: grid; grid-template-columns: 1fr auto 1fr; gap: 5mm; align-items: start; padding-bottom: 3mm; border-bottom: 1.5px solid var(--g); }
        .logo-cell { display: flex; align-items: center; justify-content: center; min-width: 4mm; }
        .logo-img { display: block; object-fit: contain; }
        .co { font-size: 8px; line-height: 1.6; color: var(--mute); min-width: 0; }
        .co .co-name { font-size: 11.5px; font-weight: 800; color: var(--g); line-height: 1.3; margin-bottom: .8mm; }
        .co .ln b { color: var(--ink); font-weight: 600; }
        .co.en { direction: ltr; text-align: left; }
        .co.ar { direction: rtl; text-align: right; }
        .hf { outline: none; border-radius: 2px; }
        .hf.num { display: inline-block; min-width: 1ch; }
        .is-hidden { display: none !important; }

        .meta3 { margin: 3mm 0 0; display: flex; flex-wrap: wrap; align-items: flex-start; gap: 2mm 11mm; }
        .meta3 > div { display: flex; flex-direction: column; gap: .4mm; }
        .meta3 dt { margin: 0; font-size: 7px; color: var(--mute); font-weight: 600; }
        .meta3 dd { margin: 0; font-weight: 600; font-size: 8.5px; line-height: 1.3; }
        .meta3 dd.mono { font-weight: 700; color: var(--g); }

        /* الجدول */
        .tv { width: 100%; border-collapse: collapse; margin-top: 3.5mm; table-layout: fixed; }
        .tv thead { display: table-header-group; }
        .tv th { background: transparent; color: var(--ink); font-size: 7.5px; font-weight: 700; padding: 0 1.2mm; height: 7mm; text-align: start; border: 0; border-top: 1.2px solid var(--ink); border-bottom: 1.2px solid var(--ink); line-height: 1.2; }
        .tv th.r, .tv td.r { text-align: end; }
        .tv th.c, .tv td.c { text-align: center; }
        .tv td { height: 6mm; padding: 0 1.2mm; border: 0; border-bottom: 1px solid var(--rule); font-size: 8.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; vertical-align: middle; text-align: start; }
        .tv td .mono { display: inline-block; }
        .tv tr { break-inside: avoid; }
        .tv td .cat { color: var(--mute); font-size: 7.5px; }
        .tv td.price { font-weight: 700; }
        .tv tbody tr:last-child td { border-bottom: 1.2px solid var(--ink); }

        /* البطاقات */
        .cards { margin-top: 3.5mm; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 3mm; align-content: start; }
        .card { border: 1px solid var(--rule); display: grid; grid-template-columns: 20mm minmax(0, 1fr); gap: 2.5mm; padding: 2.5mm; height: 24mm; overflow: hidden; break-inside: avoid; line-height: 1.25; }
        .ph { position: relative; background: var(--tint); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .8mm; height: 100%; color: var(--mute); font-size: 5.5px; overflow: hidden; }
        .ph svg { width: 7mm; height: 7mm; }
        .ph i { font-style: normal; }
        .ph img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
        .ph .no { position: absolute; top: 0; inset-inline-start: 0; z-index: 1; background: #fff; border: 1px solid var(--rule); border-width: 0 0 1px 1px; padding: 0 1mm; font-size: 5.5px; color: var(--ink); }
        .ph .pcode { position: absolute; bottom: 0; inset-inline: 0; z-index: 1; background: #fff; border-top: 1px solid var(--rule); text-align: center; font-size: 5.2px; padding: .5mm 0; color: var(--ink); }
        .ci { display: flex; flex-direction: column; min-width: 0; justify-content: flex-start; }
        .ct { min-height: 0; overflow: hidden; }
        .ct .t { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3; }
        .ct .t b { font-size: 7px; font-weight: 700; }
        .ct .t .cat { font-size: 5.8px; font-weight: 500; color: var(--mute); }
        .sp { margin: 1mm 0 0; display: grid; grid-template-columns: 1fr 1fr; gap: .5mm 2.5mm; font-size: 5.5px; }
        .sp > div { display: flex; justify-content: space-between; gap: 1mm; min-width: 0; }
        .sp dt { margin: 0; color: var(--mute); }
        .sp dd { margin: 0; font-weight: 700; color: var(--ink); }
        .cb { margin-top: 1.6mm; border-top: 1px solid var(--rule); padding-top: 1mm; display: flex; justify-content: space-between; align-items: baseline; gap: 1mm; min-width: 0; }
        .cb .pr { font-size: 7.5px; font-weight: 800; white-space: nowrap; }
        .cb .pr u { font-size: 5.2px; text-decoration: none; color: var(--mute); font-weight: 600; }
        .cb .md { font-size: 5.2px; color: var(--mute); white-space: nowrap; }
        .cb .md b { color: var(--ink); font-size: 5.8px; font-weight: 700; }

        /* الملاحظات + الإجماليات (آخر صفحة) */
        .foot { margin-top: 4mm; display: grid; grid-template-columns: 1fr 66mm; gap: 8mm; align-items: start; break-inside: avoid; }
        .notes h3, .tot h3 { margin: 0 0 1mm; font-size: 8px; color: var(--mute); font-weight: 700; }
        .notes p { margin: 0; font-size: 8.5px; line-height: 1.6; white-space: pre-line; }
        .lines { margin-top: .5mm; }
        .lines i { display: block; height: 4.6mm; border-bottom: 1px dotted #9aa6a0; }
        .tot dl { margin: 0; border-top: 1.2px solid var(--ink); }
        .tot .row { display: grid; grid-template-columns: 24mm 1fr 12mm; gap: 2mm; align-items: baseline; padding: 1mm 0; border-bottom: 1px solid var(--rule); font-size: 8.5px; }
        .tot .row dt { margin: 0; color: var(--mute); font-weight: 600; }
        .tot .row dd { margin: 0; font-weight: 700; font-size: 8.5px; text-align: center; }
        .tot .row u { text-decoration: none; font-size: 7.5px; font-weight: 600; text-align: end; margin: 0; color: var(--mute); }
        .edit { font: inherit; font-weight: 700; font-size: 8.5px; color: var(--ink); background: transparent; border: 1px dashed var(--silver); border-radius: 2px; padding: .3mm 1.5mm; text-align: center; direction: rtl; max-width: 100%; }
        select.edit { -webkit-appearance: none; appearance: none; cursor: pointer; }
        input.edit { width: 22mm; }
        .origin-print { display: none; }

        .pf { margin-top: auto; padding-top: 1.8mm; border-top: 1px solid var(--rule); display: flex; justify-content: center; font-size: 8.5px; color: var(--mute); }

        @if ($config['show_watermark'] ?? false)
            .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
            .watermark span { font-size: 64px; font-weight: 800; color: var(--g); opacity: .06; transform: rotate(-30deg); white-space: nowrap; }
        @endif

        /* نسخة معتمدة مجمَّدة — تعطيل مظهر التحرير كليًا رغم بقاء نفس أصناف hf/is-blank بالماركب */
        .is-frozen .hf { cursor: default; }
        .is-frozen .hf:hover, .is-frozen .hf:focus { background: transparent; box-shadow: none; }
        .is-frozen .hf.is-blank::before { content: none; }

        /* تحرير الترويسة على الشاشة فقط */
        @media screen {
            .hf { cursor: text; }
            .hf:hover { background: #fff8e1; }
            .hf:focus { background: #fff8e1; box-shadow: 0 0 0 1px var(--silver); }
            .hf.is-blank::before { content: attr(data-ph); color: #9aa6a0; font-weight: 400; }
            .hf.is-blank { min-width: 18mm; display: inline-block; }
            .co-name.hf.is-blank { display: block; }
        }
        @media print {
            @page { size: {{ $pageWidth }}mm {{ $pageHeight }}mm; margin: 0; }
            html, body { background: #fff !important; }
            .no-print { display: none !important; }
            .stage { padding: 0; overflow: visible; }
            .pages { display: block; }
            .sheet { box-shadow: none; break-after: page; page-break-after: always; }
            .sheet:last-child { break-after: auto; page-break-after: auto; height: {{ $pageHeight - 0.5 }}mm; }
            .is-empty { display: none !important; }
            .edit-ctl { display: none !important; }
            .origin-print { display: inline; }
        }
    </style>
</head>
<body class="{{ $frozen ? 'is-frozen' : '' }}">
    <div class="tool no-print" role="toolbar" aria-label="أدوات الطباعة">
        <div class="tool-in">
            <button type="button" class="btn-print" onclick="window.print()">طباعة</button>
            @if ($frozen)
                <span class="tool-note">
                    <b class="tag">نسخة معتمدة</b> — {{ $approvedAt ? $approvedAt->format('Y/m/d H:i') : '—' }} — بواسطة {{ $approvedByName ?? 'غير معروف' }}.
                    هذي نسخة مجمَّدة وقت الاعتماد، غير قابلة للتعديل.
                </span>
            @else
                <button type="button" class="chip" id="approveBtn" style="background:#681825;color:#fff;border-color:#681825;">اعتماد وطباعة</button>
                <b class="tag">الترويسة:</b>
                <div class="grp" role="group" aria-label="إظهار وإخفاء أسطر الترويسة">
                    @foreach ($hdrLabels as $key => $label)
                        <button type="button" class="chip" data-hdr-toggle="{{ $key }}" aria-pressed="true">{{ $label }}</button>
                    @endforeach
                    @if ($logoUrl)
                        <button type="button" class="chip" data-hdr-toggle="logo" aria-pressed="true">الشعار</button>
                    @endif
                </div>
                <b class="tag">الإجماليات:</b>
                <div class="grp" role="group" aria-label="إظهار وإخفاء بلد المنشأ">
                    <button type="button" class="chip" data-hdr-toggle="origin" aria-pressed="true">بلد المنشأ</button>
                    <button type="button" class="chip plain" id="hdrReset">إعادة الضبط</button>
                </div>
                <span class="tool-note">انقر على أي نص في الترويسة لتعديله، وأزرار الأسماء أعلاه تُخفي/تُظهر السطر في كل الصفحات. الحقول الفاضية لا تُطبع. التعديلات وبلد المنشأ تُحفظ على هذا المتصفح للطبعات القادمة. زر "اعتماد وطباعة" يجمّد نسخة رسمية من السند بالحالة الحالية للأرقام والترويسة، لا يمكن التراجع عنها أو تعديلها لاحقًا.</span>
            @endif
        </div>
    </div>

    <div class="stage">
        <div class="pages">
            @include('print.partials.transfer-voucher-pages', [
                'voucher' => $voucher,
                'lines' => $lines,
                'title' => $title,
                'config' => $config,
                'setting' => $setting,
                'exhibition' => $exhibition,
                'illustrated' => $illustrated,
                'frozen' => $frozen,
            ])
        </div>
    </div>

    @unless ($frozen)
    <script>
    (function () {
        var KEY = 'jawaher.print.transfer-voucher.v1';
        var state = { values: {}, hidden: {}, origin: null, originOther: '' };
        var defaults = {};

        function load() {
            try {
                var s = JSON.parse(localStorage.getItem(KEY) || 'null');
                if (s && typeof s === 'object') {
                    state.values = s.values || {};
                    state.hidden = s.hidden || {};
                    state.origin = typeof s.origin === 'string' ? s.origin : null;
                    state.originOther = typeof s.originOther === 'string' ? s.originOther : '';
                }
            } catch (e) {}
        }
        function save() { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} }

        var fields = [].slice.call(document.querySelectorAll('[data-hdr-field]'));
        fields.forEach(function (el) {
            var k = el.getAttribute('data-hdr-field');
            if (!(k in defaults)) defaults[k] = el.textContent.trim();
        });
        function valueOf(k) { return k in state.values ? state.values[k] : (defaults[k] || ''); }
        function isBlank(v) { return String(v).trim() === ''; }

        function setField(el, v) {
            if (el.textContent !== v) el.textContent = v;
            el.classList.toggle('is-blank', isBlank(v));
        }
        function refreshRows() {
            [].forEach.call(document.querySelectorAll('[data-hdr-row]'), function (row) {
                var k = row.getAttribute('data-hdr-row');
                row.classList.toggle('is-hidden', !!state.hidden[k]);
                row.classList.toggle('is-empty', k !== 'logo' && k !== 'origin' && isBlank(valueOf(k)));
            });
            [].forEach.call(document.querySelectorAll('[data-hdr-toggle]'), function (b) {
                b.setAttribute('aria-pressed', state.hidden[b.getAttribute('data-hdr-toggle')] ? 'false' : 'true');
            });
        }
        function renderAll() {
            fields.forEach(function (el) { setField(el, valueOf(el.getAttribute('data-hdr-field'))); });
            refreshRows();
            renderOrigin();
        }

        fields.forEach(function (el) {
            el.addEventListener('input', function () {
                var k = el.getAttribute('data-hdr-field');
                var v = el.textContent.replace(/[\r\n]+/g, ' ');
                state.values[k] = v;
                el.classList.toggle('is-blank', isBlank(v));
                fields.forEach(function (o) {
                    if (o !== el && o.getAttribute('data-hdr-field') === k) setField(o, v);
                });
                refreshRows();
                save();
            });
            el.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); el.blur(); } });
            el.addEventListener('paste', function (e) {
                e.preventDefault();
                var t = ((e.clipboardData || window.clipboardData).getData('text') || '').replace(/[\r\n]+/g, ' ');
                document.execCommand('insertText', false, t);
            });
        });

        [].forEach.call(document.querySelectorAll('[data-hdr-toggle]'), function (b) {
            b.addEventListener('click', function () {
                var k = b.getAttribute('data-hdr-toggle');
                if (state.hidden[k]) delete state.hidden[k]; else state.hidden[k] = true;
                refreshRows();
                save();
            });
        });
        var reset = document.getElementById('hdrReset');
        if (reset) reset.addEventListener('click', function () {
            state = { values: {}, hidden: {}, origin: null, originOther: '' };
            try { localStorage.removeItem(KEY); } catch (e) {}
            renderAll();
        });

        // ---- بلد المنشأ (شاشة فقط، يُطبع كنص عادي) ----
        var sel = document.getElementById('originSel');
        var txt = document.getElementById('originTxt');
        var prt = document.getElementById('originPrint');
        var row = document.getElementById('originRow');
        var defaultOrigin = sel ? sel.querySelector('option[selected]') : null;
        defaultOrigin = defaultOrigin ? defaultOrigin.value : '';
        function currentOrigin() {
            var o = state.origin === null ? defaultOrigin : state.origin;
            return o;
        }
        function renderOrigin() {
            if (!sel) return;
            var o = currentOrigin();
            var known = [].some.call(sel.options, function (op) { return op.value === o; });
            if (!known && o !== '') { state.origin = '__other'; state.originOther = o; o = '__other'; }
            sel.value = o;
            txt.hidden = o !== '__other';
            txt.value = state.originOther || '';
            var printed = o === '__other' ? txt.value.trim() : o;
            prt.textContent = printed;
            row.classList.toggle('is-empty', printed === '');
        }
        if (sel) {
            sel.addEventListener('change', function () { state.origin = sel.value; renderOrigin(); save(); });
            txt.addEventListener('input', function () { state.originOther = txt.value; state.origin = '__other'; renderOrigin(); save(); });
        }

        // ---- زر "اعتماد وطباعة" — يلتقط نفس الحالة المعروضة حاليًا (الترويسة + بلد
        // المنشأ) ويرسلها للسيرفر لتجميد نسخة معتمدة جديدة (لا تُعدَّل بعدها إطلاقًا). ----
        var HDR_KEYS = ['name_ar', 'name_en', 'cr', 'vat', 'addr_ar', 'addr_en', 'mobile'];
        function resolvedHeaderPayload() {
            var out = {};
            HDR_KEYS.forEach(function (k) { out[k] = state.hidden[k] ? '' : valueOf(k); });
            var o = currentOrigin();
            var originText = o === '__other' ? (state.originOther || '').trim() : o;
            out.origin = state.hidden['origin'] ? '' : originText;
            out.logo_hidden = !!state.hidden['logo'];
            return out;
        }

        var approveBtn = document.getElementById('approveBtn');
        if (approveBtn) {
            approveBtn.addEventListener('click', function () {
                if (approveBtn.disabled) return;
                if (!window.confirm('سيتم تجميد نسخة معتمدة من هذا السند بالأرقام والترويسة الحالية، ولا يمكن التراجع أو التعديل بعدها. متابعة؟')) return;

                var original = approveBtn.textContent;
                approveBtn.disabled = true;
                approveBtn.textContent = 'جاري الاعتماد...';

                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                fetch({!! json_encode($exhibition->exists && $voucher->exists ? route('exhibitions.vouchers.print-snapshots.store', [$exhibition, $voucher]) : '') !!}, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : ''
                    },
                    body: JSON.stringify({
                        type: {!! json_encode($illustrated ? 'illustrated' : 'plain') !!},
                        header: resolvedHeaderPayload()
                    })
                }).then(function (res) {
                    if (!res.ok) throw new Error('server');
                    return res.json();
                }).then(function (data) {
                    approveBtn.textContent = original;
                    approveBtn.disabled = false;
                    if (data && data.url) window.open(data.url, '_blank');
                }).catch(function () {
                    approveBtn.textContent = original;
                    approveBtn.disabled = false;
                    window.alert('تعذّر اعتماد النسخة، حاول مرة أخرى.');
                });
            });
        }

        load();
        renderAll();
    })();
    </script>
    @endunless
</body>
</html>
