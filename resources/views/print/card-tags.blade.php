<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طباعة كروت — {{ $design->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    @php
        $conditionLabels = ['new' => 'جديد', 'used' => 'مستعمل'];
        $textAlignMap = ['right' => 'right', 'center' => 'center', 'left' => 'left'];
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Cairo', Tahoma, sans-serif; margin: 0; background: #f1f5f9; }

        @page {
            size: {{ $design->width_mm }}mm {{ $design->height_mm }}mm;
            margin: 0;
        }

        .card {
            position: relative;
            width: {{ $design->width_mm }}mm;
            height: {{ $design->height_mm }}mm;
            background: {{ $design->background_color ?: '#ffffff' }};
            overflow: hidden;
            page-break-after: always;
            break-after: page;
        }

        .card-el { position: absolute; overflow: hidden; white-space: nowrap; line-height: 1.15; }
        .card-el svg { width: 100%; height: 100%; display: block; }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 16px 24px;
            background: linear-gradient(to left, #7F1D2D, #082F1A);
            color: #fff;
            box-shadow: 0 4px 16px rgba(67,9,16,.18);
        }
        .toolbar-info h1 { margin: 0 0 4px; font-size: 16px; font-weight: 800; }
        .toolbar-info p { margin: 0; font-size: 12px; line-height: 1.8; color: rgba(255,255,255,.68); max-width: 620px; }
        .toolbar-actions { display: flex; align-items: center; gap: 8px; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 16px; border-radius: 10px;
            background: rgba(255,255,255,.08); color: #fff;
            font-size: 13px; font-weight: 700; text-decoration: none;
            border: 1px solid rgba(255,255,255,.16);
        }
        .btn-print {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer;
            background: #A8B0BB; color: #082F1A;
            font-family: inherit; font-size: 13px; font-weight: 800;
            box-shadow: 0 8px 20px rgba(168,176,187,.28);
        }
        .btn-print:hover { background: #C3C9D1; }

        .screen-wrap {
            padding: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 22px;
        }
        .screen-wrap .card-frame { display: flex; flex-direction: column; align-items: center; gap: 8px; }
        .screen-wrap .card { box-shadow: 0 4px 14px rgba(0,0,0,.14); border-radius: 4px; }
        .screen-wrap .card-caption { font-size: 11px; font-weight: 700; color: #64748b; font-family: monospace, 'Cairo', sans-serif; }

        @media print {
            .toolbar { display: none !important; }
            .screen-wrap { padding: 0; gap: 0; }
            .screen-wrap .card-frame { gap: 0; }
            .screen-wrap .card { box-shadow: none; border-radius: 0; }
            .screen-wrap .card-caption { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-info">
            <h1>طباعة {{ $items->count() }} بطاقة — تصميم "{{ $design->name }}" ({{ $design->width_mm }}×{{ $design->height_mm }} مم)</h1>
            <p>لطباعة على طابعة ليبل حرارية: من إعدادات الطابعة بويندوز، اضبط حجم الورق المخصص على نفس مقاس التصميم بالأعلى بالضبط، وفعّل طباعة الخلفيات (Background graphics)، وعطّل رأس/تذييل الصفحة من نافذة الطباعة (More settings → Headers and footers).</p>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('print-cards.index') }}" class="btn-back">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                رجوع
            </a>
            <button type="button" class="btn-print" onclick="window.print()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                طباعة
            </button>
        </div>
    </div>

    <div class="screen-wrap">
        @foreach ($items as $item)
            @php $values = $itemFieldValues[$item->id] ?? []; @endphp
            <div class="card-frame">
            <div class="card">
                @foreach ($elements as $el)
                    @php
                        $props = $el['props'] ?? [];
                        $style = 'left:'.$el['x'].'mm;top:'.$el['y'].'mm;width:'.$el['width'].'mm;height:'.$el['height'].'mm;z-index:'.($el['z_index'] ?? 0).';';
                    @endphp

                    @if ($el['type'] === 'text')
                        <div class="card-el" style="{{ $style }}font-size:{{ $props['font_size'] ?? 10 }}px;color:{{ $props['color'] ?? '#000' }};font-weight:{{ ($props['bold'] ?? false) ? 800 : 500 }};text-align:{{ $textAlignMap[$props['text_align'] ?? 'right'] ?? 'right' }};">
                            {{ $props['content'] ?? '' }}
                        </div>
                    @elseif ($el['type'] === 'dynamic_text')
                        @php
                            $raw = $values[$props['field_key'] ?? ''] ?? '';
                            $text = $raw === '' ? ($props['fallback_text'] ?? '') : ($props['prefix'] ?? '').$raw.($props['suffix'] ?? '');
                        @endphp
                        @if ($text !== '' || ! ($props['hide_if_empty'] ?? false))
                            <div class="card-el" style="{{ $style }}font-size:{{ $props['font_size'] ?? 10 }}px;color:{{ $props['color'] ?? '#000' }};font-weight:{{ ($props['bold'] ?? false) ? 800 : 500 }};text-align:{{ $textAlignMap[$props['text_align'] ?? 'right'] ?? 'right' }};">
                                {{ $text }}
                            </div>
                        @endif
                    @elseif ($el['type'] === 'rectangle')
                        <div class="card-el" style="{{ $style }}background:{{ $props['background_color'] ?? 'transparent' }};border:{{ $props['border_width'] ?? 0 }}px solid {{ $props['border_color'] ?? '#000' }};"></div>
                    @elseif ($el['type'] === 'line')
                        <div class="card-el" style="{{ $style }}border-top:{{ $props['thickness'] ?? 1 }}mm solid {{ $props['color'] ?? '#000' }};height:0;"></div>
                    @elseif ($el['type'] === 'barcode')
                        @php $svg = $codeImages[$item->id.'_'.$el['id']] ?? null; @endphp
                        @if ($svg)
                            <div class="card-el" style="{{ $style }}display:flex;align-items:center;justify-content:center;">{!! $svg !!}</div>
                        @endif
                    @elseif ($el['type'] === 'qr_code')
                        @php $dataUri = $codeImages[$item->id.'_'.$el['id']] ?? null; @endphp
                        @if ($dataUri)
                            <img class="card-el" src="{{ $dataUri }}" style="{{ $style }}">
                        @endif
                    @endif
                @endforeach
            </div>
            <span class="card-caption no-print">{{ $item->item_code }}</span>
            </div>
        @endforeach
    </div>
    <script>
        // بعد الطباعة تُغلق هذه الصفحة تلقائيًا فتعود لصفحة طباعة الكروت المفتوحة (بدل تراكم تبويبات المعاينة).
        // الإغلاق يعمل لأن التبويب فُتح من صفحة الطباعة؛ لو منع المتصفح الإغلاق يبقى كما هو.
        window.addEventListener('afterprint', function () { window.close(); });
    </script>
</body>
</html>
