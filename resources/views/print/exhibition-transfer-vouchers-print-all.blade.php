<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        /*
         * طباعة مجمّعة لكل سندات عائلة (family) واحدة بمعرض واحد دفعة وحدة — المرحلة 4.
         * بيانات حية دائمًا لكل سند (لا علاقة بنسخ الاعتماد المجمَّدة) — راجع
         * ExhibitionTransferVoucherController::printAll(). كل سند من $items يُطبع عبر
         * transfer-voucher-pages.blade.php (نفس partial الطباعة المفردة الحية)، وكلها
         * داخل حاوية `.pages` واحدة مشتركة حتى لا تنكسر فواصل الصفحات بين السندات
         * (break-after: page بكل .sheet ما عدا الأخير بكل الحزمة).
         *
         * بلد المنشأ: قائمة اختيار واحدة مشتركة بأعلى الصفحة (افتراضيًا "الهند")، تُحدِّث
         * عبر JS كل نصوص بلد المنشأ بكل السندات (class="js-origin-print"/"js-origin-row")
         * — نفس قائمة الدول المستخدمة بالطباعة المفردة (transfer-voucher-pages.blade.php).
         */
        $fontFamilyName = $config['font_family'] ?? 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];

        $pageWidth = (float) ($config['page_width'] ?? 210);
        $pageHeight = (float) ($config['page_height'] ?? 297);
        $primary = $config['primary_color'] ?? '#7F1D2D';
        $secondary = $config['secondary_color'] ?? '#A8B0BB';
        $ink = $config['text_color'] ?? '#1F2937';

        // نفس قائمة الدول المستخدمة بـtransfer-voucher-pages.blade.php — للقائمة المشتركة أعلى الصفحة فقط.
        $originsShared = ['الهند', 'إيطاليا', 'تركيا', 'الإمارات', 'السعودية', 'تايلاند', 'الصين', 'هونغ كونغ'];
        $familyLabel = \App\Models\ExhibitionTransferVoucher::FAMILY_LABELS[$family] ?? $family;
    @endphp
    <title>طباعة مجمّعة — {{ $familyLabel }} — {{ $exhibition->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root { --g: {{ $primary }}; --silver: {{ $secondary }}; --ink: {{ $ink }}; --mute: #5d6b63; --rule: #c9d1cc; --tint: #f1f5f2; }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e4e8e6; color: var(--ink); font-family: '{{ $fontFamilyName }}', 'Tajawal', 'Segoe UI', Tahoma, sans-serif; -webkit-font-smoothing: antialiased; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        bdi.l { direction: ltr; unicode-bidi: isolate; }
        .num { font-variant-numeric: tabular-nums; }
        .mono { font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; letter-spacing: -.01em; direction: ltr; unicode-bidi: isolate; }
        .na, .muted { color: var(--mute); }

        /* ===== شريط الأدوات (لا يُطبع) ===== */
        .tool { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid #cfd7d3; padding: 10px 16px; }
        .tool-in { max-width: 1100px; margin: 0 auto; display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; font-size: 13px; }
        .tool b.tag { font-size: 12px; color: #5b6a62; font-weight: 700; }
        .btn-print { font: inherit; font-size: 13px; font-weight: 700; border: 0; background: var(--g); color: #fff; padding: 7px 18px; border-radius: 8px; cursor: pointer; }
        .btn-print:focus-visible { outline: 2px solid var(--g); outline-offset: 2px; }
        .origin-picker { display: inline-flex; align-items: center; gap: 6px; }
        .origin-picker select { font: inherit; font-size: 13px; font-weight: 600; color: var(--ink); border: 1px solid #cfd7d3; border-radius: 6px; padding: 5px 8px; background: #fff; }
        .tool-note { flex-basis: 100%; font-size: 12px; color: #5b6a62; line-height: 1.6; }

        .stage { padding: 18px 16px 40px; overflow-x: auto; }
        .pages { display: flex; flex-direction: column; align-items: center; gap: 18px; }

        /* ===== ورقة ===== */
        .sheet { width: {{ $pageWidth }}mm; height: {{ $pageHeight }}mm; background: #fff; color: var(--ink); padding: {{ (float) ($config['margin_top'] ?? 12) }}mm {{ (float) ($config['margin_right'] ?? 12) }}mm {{ (float) ($config['margin_bottom'] ?? 12) }}mm {{ (float) ($config['margin_left'] ?? 12) }}mm; display: flex; flex-direction: column; box-shadow: 0 6px 24px rgba(0,0,0,.22); position: relative; font-size: 11px; line-height: 1.45; flex: none; overflow: hidden; }

        /* الترويسة */
        .lh { display: grid; grid-template-columns: 1fr auto 1fr; gap: 5mm; align-items: start; padding-bottom: 3mm; border-bottom: 1.5px solid var(--g); }
        .logo-cell { display: flex; align-items: center; justify-content: center; min-width: 4mm; }
        .logo-img { display: block; object-fit: contain; }
        .co { font-size: 8px; line-height: 1.6; color: var(--mute); min-width: 0; }
        .co .co-name { font-size: 11.5px; font-weight: 800; color: var(--g); line-height: 1.3; margin-bottom: .8mm; }
        .co .ln b { color: var(--ink); font-weight: 600; }
        .co.en { direction: ltr; text-align: left; }
        .co.ar { direction: rtl; text-align: right; }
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

        /* الملاحظات + الإجماليات (آخر صفحة بكل سند) */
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

        .pf { margin-top: auto; padding-top: 1.8mm; border-top: 1px solid var(--rule); display: flex; justify-content: center; font-size: 8.5px; color: var(--mute); }

        @if ($config['show_watermark'] ?? false)
            .watermark { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
            .watermark span { font-size: 64px; font-weight: 800; color: var(--g); opacity: .06; transform: rotate(-30deg); white-space: nowrap; }
        @endif

        @media print {
            @page { size: {{ $pageWidth }}mm {{ $pageHeight }}mm; margin: 0; }
            html, body { background: #fff !important; }
            .no-print { display: none !important; }
            .stage { padding: 0; overflow: visible; }
            .pages { display: block; }
            .sheet { box-shadow: none; break-after: page; page-break-after: always; }
            .pages > .sheet:last-child { break-after: auto; page-break-after: auto; height: {{ $pageHeight - 0.5 }}mm; }
            .is-empty { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="tool no-print" role="toolbar" aria-label="أدوات الطباعة">
        <div class="tool-in">
            <button type="button" class="btn-print" onclick="window.print()">طباعة الكل</button>
            <b class="tag">بلد المنشأ (لكل السندات):</b>
            <span class="origin-picker">
                <select id="bundleOriginSel" aria-label="بلد المنشأ">
                    <option value="">— بدون —</option>
                    @foreach ($originsShared as $o)
                        <option value="{{ $o }}" @selected($o === 'الهند')>{{ $o }}</option>
                    @endforeach
                </select>
            </span>
            <span class="tool-note">{{ $familyLabel }} — {{ $exhibition->name }} — {{ $items->count() }} سند. هذي طباعة مجمّعة بعرض/طباعة بحت بدون تحرير ترويسة أو اعتماد، وتعتمد دائمًا على بيانات كل سند الحية وقت الفتح.</span>
        </div>
    </div>

    <div class="stage">
        <div class="pages">
            @foreach ($items as $item)
                @include('print.partials.transfer-voucher-pages', [
                    'voucher' => $item['voucher'],
                    'lines' => $item['lines'],
                    'title' => $item['title'],
                    'config' => $config,
                    'setting' => $setting,
                    'exhibition' => $exhibition,
                    'illustrated' => $illustrated,
                    'frozen' => false,
                    'originCountry' => 'الهند',
                ])
            @endforeach
        </div>
    </div>

    <script>
    (function () {
        var sel = document.getElementById('bundleOriginSel');
        if (!sel) return;

        function apply() {
            var v = sel.value;
            var text = v !== '' ? v : '—';
            [].forEach.call(document.querySelectorAll('.js-origin-print'), function (span) { span.textContent = text; });
            [].forEach.call(document.querySelectorAll('.js-origin-row'), function (row) { row.classList.toggle('is-empty', v === ''); });
        }

        sel.addEventListener('change', apply);
        apply();
    })();
    </script>
</body>
</html>
