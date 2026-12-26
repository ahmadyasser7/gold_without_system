<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>معاينة طباعة الجرد — {{ $stocktake->stocktake_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    @php
        $logoUrl = $setting->company_logo ? \Illuminate\Support\Facades\Storage::url($setting->company_logo) : null;
        $filterBits = array_filter([
            $filters['q'] !== '' ? 'بحث: '.$filters['q'] : null,
            $categoryName ? 'التصنيف: '.$categoryName : null,
            $filters['karat'] ? 'العيار: '.$filters['karat'] : null,
        ]);
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Tajawal', Tahoma, sans-serif; background: #e5e7eb; color: #1f2937; }
        .layout { display: flex; gap: 20px; align-items: flex-start; padding: 20px; }
        .panel { top: 20px; }
        .panel { width: 290px; flex-shrink: 0; position: sticky; top: 20px; background: #fff; border-radius: 14px; padding: 16px; box-shadow: 0 2px 12px rgba(0,0,0,.08); max-height: calc(100vh - 40px); overflow-y: auto; }
        .panel h2 { margin: 0 0 12px; font-size: 15px; font-weight: 800; }
        .panel h3 { margin: 16px 0 8px; font-size: 12px; font-weight: 800; color: #6b7280; }
        .panel label.row { display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 3px 0; cursor: pointer; }
        .panel input[type=text], .panel select, .panel textarea { width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; font-size: 13px; }
        .field { margin-bottom: 8px; }
        .field > span { display: block; font-size: 12px; font-weight: 700; margin-bottom: 3px; color: #4b5563; }
        .seg { display: flex; gap: 6px; }
        .seg label { flex: 1; text-align: center; padding: 7px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; }
        .seg input { display: none; }
        .seg input:checked + span { color: #7F1D2D; }
        .seg label:has(input:checked) { background: #ecfdf5; border-color: #7F1D2D; color: #7F1D2D; }
        .btn { display: block; width: 100%; padding: 11px; border: 0; border-radius: 10px; font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; text-align: center; text-decoration: none; }
        .btn-print { background: #7F1D2D; color: #fff; margin-top: 14px; }
        .btn-light { background: #f3f4f6; color: #374151; margin-top: 8px; }
        .stage { flex: 1; overflow: auto; display: flex; justify-content: center; }
        .paper { background: #fff; box-shadow: 0 4px 24px rgba(0,0,0,.15); padding: 12mm; min-height: 100px; }
        .hdr { display: flex; align-items: center; justify-content: space-between; gap: 16px; border-bottom: 2px solid #7F1D2D; padding-bottom: 8px; margin-bottom: 10px; }
        .hdr img { max-height: 54px; max-width: 120px; object-fit: contain; }
        .hdr .co { font-weight: 800; font-size: 1.25em; }
        .doc-title { text-align: center; font-weight: 800; font-size: 1.35em; margin: 6px 0; }
        .doc-sub { text-align: center; color: #4b5563; margin-bottom: 8px; white-space: pre-line; }
        .meta { display: flex; flex-wrap: wrap; gap: 6px 22px; font-size: .92em; margin-bottom: 8px; }
        .meta b { color: #7F1D2D; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #7F1D2D; color: #fff; padding: 5px 6px; text-align: right; font-weight: 700; border: 1px solid #7F1D2D; }
        table.data td { padding: 4px 6px; border: 1px solid #d1d5db; vertical-align: middle; }
        table.data tr { break-inside: avoid; }
        table.data thead { display: table-header-group; }
        .zebra tbody tr:nth-child(even) td { background: #f3f4f6; }
        .noborder td { border-left: 0; border-right: 0; }
        td img.thumb { height: 34px; width: 34px; object-fit: cover; border-radius: 4px; display: block; }
        .totals { margin-top: 10px; display: flex; gap: 24px; font-weight: 800; }
        .sign { display: flex; justify-content: space-around; margin-top: 36px; gap: 20px; }
        .sign div { flex: 1; text-align: center; border-top: 1px solid #6b7280; padding-top: 4px; font-size: .9em; }
        .foot { margin-top: 12px; color: #6b7280; font-size: .85em; text-align: center; white-space: pre-line; }
        .hide { display: none !important; }

        @media print {
            body { background: #fff; }
            .panel { display: none; }
            .layout { display: block; padding: 0; }
            .stage { display: block; overflow: visible; }
            .paper { box-shadow: none; width: auto !important; padding: 0; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
    <style id="page-style"></style>
</head>
<body>
<div class="layout">
    <aside class="panel">
        <h2>إعدادات الطباعة</h2>

        <div class="field"><span>العنوان</span><input type="text" id="o-title" value="جرد {{ $stocktake->warehouse->name }}"></div>
        <div class="field"><span>نص تحت العنوان (اختياري)</span><textarea id="o-subtitle" rows="2">{{ $stocktake->notes }}</textarea></div>

        <h3>الصفحة</h3>
        <div class="field"><span>الاتجاه</span>
            <div class="seg">
                <label><input type="radio" name="orient" value="portrait" checked><span>طولي</span></label>
                <label><input type="radio" name="orient" value="landscape"><span>عرضي</span></label>
            </div>
        </div>
        <div class="field"><span>حجم الورق</span>
            <select id="o-paper"><option value="A4">A4</option><option value="A3">A3</option><option value="A5">A5</option></select>
        </div>
        <div class="field"><span>حجم الخط</span>
            <select id="o-font"><option value="10">صغير</option><option value="12" selected>متوسط</option><option value="14">كبير</option></select>
        </div>
        <div class="field"><span>الهوامش (مم)</span><input type="text" id="o-margin" value="12" inputmode="numeric"></div>

        <h3>الأعمدة</h3>
        <label class="row"><input type="checkbox" data-opt="c-index" checked> م (الترقيم)</label>
        @foreach ($columnLabels as $key => $label)
            <label class="row"><input type="checkbox" data-col="{{ $key }}" @checked(in_array($key, $defaultColumns, true))> {{ $label }}</label>
        @endforeach

        <h3>الترويسة والتذييل</h3>
        <label class="row"><input type="checkbox" id="o-logo" @checked($logoUrl)> الشعار</label>
        <label class="row"><input type="checkbox" id="o-company" checked> اسم الشركة</label>
        <label class="row"><input type="checkbox" id="o-meta" checked> بيانات الجرد (رقم/تاريخ/مستودع)</label>
        <label class="row"><input type="checkbox" id="o-filters" checked> الفلاتر المطبّقة</label>
        <label class="row"><input type="checkbox" id="o-totals" checked> الإجماليات</label>
        <label class="row"><input type="checkbox" id="o-sign"> خانات التوقيع</label>
        <div class="field" style="margin-top:6px"><span>نص التذييل</span><textarea id="o-foot" rows="2"></textarea></div>

        <h3>شكل الجدول</h3>
        <label class="row"><input type="checkbox" id="o-zebra" checked> تلوين الصفوف بالتناوب</label>
        <label class="row"><input type="checkbox" id="o-borders" checked> حدود جانبية</label>

        <button class="btn btn-print" onclick="window.print()">طباعة</button>
        <button class="btn btn-light" id="o-reset" type="button">إعادة الضبط الافتراضي</button>
        <a class="btn btn-light" id="o-back" href="{{ route('stocktakes.show', $stocktake) }}">رجوع للجرد</a>
    </aside>

    <div class="stage">
        <div class="paper" id="paper">
            <div class="hdr" id="hdr">
                <div class="co" id="co">{{ $setting->company_name }}</div>
                @if ($logoUrl)<img id="logo" src="{{ $logoUrl }}" alt="">@endif
            </div>
            <div class="doc-title" id="t-title"></div>
            <div class="doc-sub" id="t-sub"></div>
            <div class="meta" id="meta">
                <span>رقم الجرد: <b>{{ $stocktake->stocktake_no }}</b></span>
                <span>التاريخ: <b>{{ $stocktake->stocktake_date->format('Y-m-d') }}</b></span>
                <span>المستودع: <b>{{ $stocktake->warehouse->name }}</b></span>
            </div>
            <div class="meta" id="filt">@if ($filterBits)<span>الفلاتر: <b>{{ implode(' | ', $filterBits) }}</b></span>@endif</div>

            <table class="data zebra" id="tbl">
                <thead>
                    <tr>
                        <th data-c="c-index" style="width:32px">م</th>
                        @foreach ($columnLabels as $key => $label)
                            <th data-c="{{ $key }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        <tr>
                            <td data-c="c-index">{{ $i + 1 }}</td>
                            @foreach ($columnLabels as $key => $label)
                                <td data-c="{{ $key }}">
                                    @if ($key === 'image')
                                        @if ($row['image'])<img class="thumb" src="{{ $row['image'] }}" alt="">@endif
                                    @elseif (in_array($key, ['weight_g', 'cost'], true))
                                        {{ number_format((float) $row[$key], $key === 'cost' ? 2 : 3) }}
                                    @else
                                        {{ $row[$key] ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columnLabels) + 1 }}" style="text-align:center;padding:18px">لا توجد قطع مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="totals" id="totals">
                <span>عدد القطع: {{ $rows->count() }}</span>
                <span>إجمالي الوزن: {{ number_format($totalWeight, 3) }} جم</span>
            </div>
            <div class="sign hide" id="sign"><div>أمين المستودع</div><div>المراجع</div><div>المدير</div></div>
            <div class="foot" id="foot"></div>
        </div>
    </div>
</div>

<script>
(function () {
    var KEY = 'stocktake-print-opts-v1';
    var $ = function (id) { return document.getElementById(id); };
    var colBoxes = Array.prototype.slice.call(document.querySelectorAll('[data-col],[data-opt]'));
    var defaults = null;

    function collect() {
        var o = {
            title: $('o-title').value, subtitle: $('o-subtitle').value, foot: $('o-foot').value,
            orient: document.querySelector('[name=orient]:checked').value,
            paper: $('o-paper').value, font: $('o-font').value, margin: $('o-margin').value,
            logo: $('o-logo').checked, company: $('o-company').checked, meta: $('o-meta').checked,
            filters: $('o-filters').checked, totals: $('o-totals').checked, sign: $('o-sign').checked,
            zebra: $('o-zebra').checked, borders: $('o-borders').checked, cols: {}
        };
        colBoxes.forEach(function (b) { o.cols[b.dataset.col || b.dataset.opt] = b.checked; });
        return o;
    }

    function apply(o) {
        var paperMm = { A4: [210, 297], A3: [297, 420], A5: [148, 210] }[o.paper];
        var w = o.orient === 'landscape' ? paperMm[1] : paperMm[0];
        var m = Math.max(0, parseFloat(o.margin) || 0);
        $('page-style').textContent = '@page { size: ' + o.paper + ' ' + o.orient + '; margin: ' + m + 'mm; }';
        var paper = $('paper');
        paper.style.width = w + 'mm';
        paper.style.padding = m + 'mm';
        paper.style.fontSize = o.font + 'px';

        $('t-title').textContent = o.title;
        $('t-sub').textContent = o.subtitle;
        $('t-sub').classList.toggle('hide', !o.subtitle.trim());
        $('foot').textContent = o.foot;
        $('foot').classList.toggle('hide', !o.foot.trim());

        $('co').classList.toggle('hide', !o.company);
        if ($('logo')) $('logo').classList.toggle('hide', !o.logo);
        $('hdr').classList.toggle('hide', !o.company && !(o.logo && $('logo')));
        $('meta').classList.toggle('hide', !o.meta);
        $('filt').classList.toggle('hide', !o.filters || !$('filt').textContent.trim());
        $('totals').classList.toggle('hide', !o.totals);
        $('sign').classList.toggle('hide', !o.sign);

        var tbl = $('tbl');
        tbl.classList.toggle('zebra', o.zebra);
        tbl.classList.toggle('noborder', !o.borders);
        tbl.querySelectorAll('[data-c]').forEach(function (cell) {
            cell.classList.toggle('hide', o.cols[cell.dataset.c] === false);
        });
        try { localStorage.setItem(KEY, JSON.stringify(o)); } catch (e) {}
    }

    function fill(o) {
        $('o-title').value = o.title; $('o-subtitle').value = o.subtitle; $('o-foot').value = o.foot;
        document.querySelector('[name=orient][value=' + o.orient + ']').checked = true;
        $('o-paper').value = o.paper; $('o-font').value = o.font; $('o-margin').value = o.margin;
        ['logo', 'company', 'meta', 'filters', 'totals', 'sign', 'zebra', 'borders'].forEach(function (k) { $('o-' + k).checked = !!o[k]; });
        colBoxes.forEach(function (b) { var k = b.dataset.col || b.dataset.opt; if (k in o.cols) b.checked = o.cols[k]; });
    }

    defaults = collect();
    try {
        var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (saved) { saved.title = defaults.title; saved.subtitle = defaults.subtitle; fill(saved); }
    } catch (e) {}

    document.querySelector('.panel').addEventListener('input', function () { apply(collect()); });
    document.querySelector('.panel').addEventListener('change', function () { apply(collect()); });
    $('o-reset').addEventListener('click', function () { fill(defaults); apply(defaults); });
    apply(collect());

    if (window.parent !== window) {
        $('o-back').addEventListener('click', function (e) {
            e.preventDefault();
            window.parent.postMessage('close-stocktake-print', location.origin);
        });
        $('o-back').textContent = 'إغلاق المعاينة';
    }
})();
</script>
</body>
</html>
