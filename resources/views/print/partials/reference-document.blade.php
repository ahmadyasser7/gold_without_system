<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $displayTitle = trim((string) ($config['document_title'] ?? '')) ?: $printHeading; @endphp
    <title>{{ $displayTitle }} {{ $summary->docNo }}</title>
    @php
        $fontFamilyName = $config['font_family'] ?? 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];
        $pageWidth = (float) ($config['page_width'] ?? 210);
        $pageHeight = (float) ($config['page_height'] ?? 148);
        $marginTop = (float) ($config['margin_top'] ?? 4);
        $marginRight = (float) ($config['margin_right'] ?? 6);
        $marginBottom = (float) ($config['margin_bottom'] ?? 4);
        $marginLeft = (float) ($config['margin_left'] ?? 6);
        $preprintedTopSpace = (float) ($config['document_preprinted_top_space'] ?? 24);
        $qrSize = min(60, max(8, (float) ($config['qr_size'] ?? $config['document_qr_size'] ?? 28)));
        $qrPosition = in_array(($config['qr_position'] ?? 'left'), ['left', 'center', 'right'], true)
            ? $config['qr_position']
            : 'left';
        $partyPanelWidthMm = 75;
        // لا داعي لحجز عرض الباركود كاملًا إن كان مطفأً أو بلا بيانات فعلية — نعطي عمود المستند المساحة الفارغة بدل تركها هدرًا
        $qrEffectiveWidthMm = (($config['show_qr_code'] ?? true) && $qrDataUri) ? $qrSize : 0;
        $documentGridColumns = match ($qrPosition) {
            'right' => $partyPanelWidthMm.'mm minmax(0, 1fr) '.$qrEffectiveWidthMm.'mm',
            'center' => $partyPanelWidthMm.'mm '.$qrEffectiveWidthMm.'mm minmax(0, 1fr)',
            default => $qrEffectiveWidthMm.'mm minmax(0, 1fr) '.$partyPanelWidthMm.'mm',
        };
        $qrGridColumn = match ($qrPosition) { 'right' => 3, 'center' => 2, default => 1 };
        $documentGridColumn = match ($qrPosition) { 'right' => 2, 'center' => 3, default => 2 };
        $partyGridColumn = match ($qrPosition) { 'right', 'center' => 1, default => 3 };
        // عمود المستند محصور بين عمود الباركود الضيق وعمود الطرف العريض، فمركز توسيطه الطبيعي ينزاح نحو الباركود؛ نعوّضه بحشوة جهة الباركود تدفع النص نحو عمود الطرف الأوسع ليقترب من منتصف الصفحة فعليًا
        $documentPanelWidthMm = max(20, $pageWidth - $marginLeft - $marginRight - $qrEffectiveWidthMm - $partyPanelWidthMm);
        $documentPanelCenterOffsetMm = in_array($qrPosition, ['left', 'right'], true)
            ? min(max(0, $partyPanelWidthMm - $qrEffectiveWidthMm), $documentPanelWidthMm * 0.4)
            : 0;
        // تصغير خط «رقم المستند» تلقائيًا فقط إذا لزم، حسب العرض الفعلي المتبقي للعمود، كي يبقى بسطر واحد دون التفاف مهما كان حجم الخط الأساسي المُعدّ
        $documentNumberAvailableMm = max(10, $documentPanelWidthMm - $documentPanelCenterOffsetMm - 2);
        $documentNumberCombinedLength = mb_strlen('رقم المستند') + mb_strlen((string) $summary->docNo);
        $documentNumberFontSize = min(14, max(8, ($documentNumberAvailableMm * 3.7795) / (max(1, $documentNumberCombinedLength) * 0.5)));
        $tableBodyHeight = (float) ($config['document_table_body_height'] ?? 40);
        $signatureHeight = (float) ($config['document_signature_height'] ?? 10);
        $baseFontSize = (float) ($config['base_font_size'] ?? 10);
        $tableFontSize = (float) ($config['document_content_font_size'] ?? $config['table_font_size'] ?? 9);
        $lineHeight = (float) ($config['line_height'] ?? 1.35);
        $customerNameFontSize = (float) ($config['customer_name_font_size'] ?? 0) > 0 ? (float) $config['customer_name_font_size'] : 13;
        // حجم خط موحّد لتسمية وقيمة اسم الطرف، بحد أقصى 11px، يصغّر تلقائيًا فقط عند الحاجة الفعلية حسب طول التسمية+الاسم مجتمعين ليبقيا بسطر واحد ضمن عرض عمود الطرف دون أي قص
        $partyRowCombinedLength = mb_strlen($partyNameLabel) + mb_strlen((string) $summary->partyName);
        $partyRowAvailableMm = $partyPanelWidthMm - 2;
        $partyRowFontSize = min(11, max(7, ($partyRowAvailableMm * 3.7795) / (max(1, $partyRowCombinedLength) * 0.52)));
        // «رمز الطرف» العام يتحول لرقم المورد أو رقم العميل حسب نوع الطرف في المستند
        if ($partyCodeLabel === 'رمز الطرف') {
            $partyCodeLabel = $summary->partyIsSupplier === true ? 'رقم المورد' : 'رقم العميل';
        }
        $currency = $setting->currency ?: 'ر.س';
        $itemsCount = (int) $lines->sum(fn ($line) => max((int) ($line->qty ?? 1), 1));
        $totalWeight = (float) $lines->sum(fn ($line) => ((float) ($line->jewelryItem?->weight_g ?? 0)) * max((int) ($line->qty ?? 1), 1));
        $weightDecimals = $weightDecimals ?? 2;
        $formatWeight = static fn ($value) => number_format((float) $value, $weightDecimals);
        $showWeight = (bool) ($config['show_weight'] ?? true);
        $showKarat = (bool) ($config['show_karat'] ?? true);
        $itemSpecifications = static function ($item) use ($formatWeight, $showWeight, $showKarat): string {
            if (! $item) return '—';
            $parts = collect();
            if ($showWeight && $item->weight_g !== null && $item->weight_g !== '') $parts->push('الوزن '.$formatWeight($item->weight_g).' G');
            if ($showKarat && $item->karat !== null && $item->karat !== '') $parts->push('العيار '.$item->karat);
            collect($item->variantValues ?? [])
                ->filter(fn ($value) => $value->definition && filled($value->value))
                ->sortBy(fn ($value) => sprintf('%010d|%s', (int) ($value->definition->sort_order ?? 999999), (string) $value->definition->name))
                ->each(function ($value) use ($parts) {
                    $unit = trim((string) ($value->definition->unit ?? ''));
                    if (in_array(mb_strtolower($unit), ['قيراط', 'carat', 'carats', 'ct', 'cts'], true)) $unit = 'cts';
                    $parts->push(trim($value->definition->name.' '.$value->value.($unit !== '' ? ' '.$unit : '')));
                });
            return $parts->isNotEmpty() ? $parts->implode('، ') : '—';
        };
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    <style>
        /* الخلفيات والألوان (رأس الجدول الداكن وغيره) تُطبع دائمًا حتى لو أُطفئ «رسومات الخلفية» في نافذة الطباعة */
        *, *::before, *::after { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e5e7eb; color: #000; font-family: '{{ $fontFamilyName }}', Tajawal, Tahoma, sans-serif; font-size: {{ $baseFontSize }}px; line-height: {{ $lineHeight }}; }
        .print-sheet { width: {{ $pageWidth }}mm; min-height: {{ $pageHeight }}mm; margin: 14px auto; padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; background: #fff; box-shadow: 0 4px 18px rgba(15, 23, 42, .16); }
        .preprinted-space { height: {{ $preprintedTopSpace }}mm; position: relative; border: 1px dashed #cbd5e1; background: repeating-linear-gradient(-45deg, #f8fafc, #f8fafc 5px, #fff 5px, #fff 10px); }
        .preprinted-space span { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 9px; font-weight: 700; }
        .document-information { display: grid; grid-template-columns: {{ $documentGridColumns }}; column-gap: 3mm; align-items: center; min-height: {{ $qrSize }}mm; padding: 1.5mm 2mm 2.5mm; direction: ltr; }
        .document-information > * { direction: rtl; }
        .qr-panel { grid-column: {{ $qrGridColumn }}; grid-row: 1; width: {{ $qrEffectiveWidthMm }}mm; display: flex; align-items: center; justify-content: center; }
        .qr-panel img { width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; object-fit: contain; }
        .document-panel, .party-panel { display: flex; flex-direction: column; justify-content: center; padding: 1mm 0; }
        .document-panel { grid-column: {{ $documentGridColumn }}; grid-row: 1; min-width: 0; text-align: center; }
        .party-panel { grid-column: {{ $partyGridColumn }}; grid-row: 1; width: {{ $partyPanelWidthMm }}mm; }
        .document-title { margin: 0 0 1mm; font-size: 14px; font-weight: 800; text-decoration: underline; text-underline-offset: 2px; }
        .fact-row { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 2mm; align-items: center; min-height: 5mm; text-align: right; }
        .fact-label { font-weight: 800; white-space: nowrap; }
        .fact-value { min-width: 0; font-weight: 600; text-align: right; }
        .fact-value.party-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .document-number-row { display: flex; align-items: center; justify-content: center; gap: 3mm; min-height: 5mm; white-space: nowrap; }
        .document-number { direction: ltr; font-weight: 800; }
        table { width: 100%; border-collapse: collapse; }
        .items-table { table-layout: fixed; border-bottom: 1px solid #000; font-size: {{ $tableFontSize }}px; }
        .items-table th, .items-table td { padding: 1mm 1.2mm; vertical-align: top; }
        .items-table th { height: 7mm; padding: .7mm 1mm; border: 1px solid #000; text-align: center; vertical-align: middle; font-weight: 800; white-space: nowrap; }
        .items-table td { border-top: 0; border-right: 1px solid #000; border-bottom: 0; border-left: 1px solid #000; }
        .items-table tbody { height: {{ $tableBodyHeight }}mm; }
        .items-table .line-row { height: {{ max((float) ($config['table_row_height'] ?? 24), 18) }}px; }
        .items-table .filler-row { height: 100%; }
        .number-cell { direction: ltr; text-align: right; font-weight: 700; }
        .party-code-cell { direction: ltr; text-align: center; font-weight: 700; }
        .money-cell { direction: ltr; text-align: left; font-weight: 800; }
        .description-cell, .specifications-cell { text-align: right; }
        .specifications-cell { direction: rtl; line-height: 1.65; overflow-wrap: anywhere; }
        .document-summary { position: relative; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-template-rows: repeat(3, auto); direction: ltr; margin-top: -1px; border: 1px solid #000; font-size: {{ max($tableFontSize, 9) }}px; }
        .document-summary::after { content: ''; position: absolute; top: 0; bottom: 0; left: 12%; border-left: 1px solid #000; pointer-events: none; }
        .summary-item { min-height: 7mm; display: flex; align-items: center; gap: 2mm; padding: .8mm 2mm; direction: rtl; text-align: right; }
        .summary-item strong { white-space: nowrap; }
        .summary-value { direction: ltr; font-weight: 800; white-space: nowrap; }
        .summary-words { grid-column: 2 / 4; grid-row: 1; }
        .summary-words span { font-weight: 700; }
        .summary-before-tax { grid-column: 1; grid-row: 1; }
        .summary-items-count { grid-column: 3; grid-row: 2; }
        .summary-weight { grid-column: 2; grid-row: 2; }
        .summary-total-tax { grid-column: 1; grid-row: 2; }
        .summary-grand-total { grid-column: 1; grid-row: 3; min-height: 8mm; font-size: 1.08em; }
        .summary-before-tax, .summary-total-tax, .summary-grand-total { display: grid; grid-template-columns: 36% 64%; gap: 0; direction: ltr; }
        .summary-before-tax strong, .summary-total-tax strong, .summary-grand-total strong { grid-column: 2; direction: rtl; padding-right: 2mm; }
        .summary-before-tax .summary-value, .summary-total-tax .summary-value, .summary-grand-total .summary-value { grid-column: 1; grid-row: 1; align-self: center; padding-left: 1mm; text-align: left; }
        .after-table { display: grid; grid-template-columns: 1fr 1fr; gap: 8mm; min-height: {{ $signatureHeight }}mm; padding: 2mm 3mm 0; align-items: end; }
        .signature-box, .created-by-box { display: grid; grid-template-columns: max-content 1fr; gap: 2mm; align-items: end; }
        .signature-line { min-height: 7mm; border-bottom: 1px solid #000; }
        .notes { margin-top: 1.5mm; padding: 1mm 2mm; border: 1px solid #000; font-size: 8px; }
        @page { size: {{ \App\Support\PrintDocumentTypes::cssPageSize($pageWidth, $pageHeight) }}; margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; }
        @media print {
            html, body { width: auto; min-height: 0; background: #fff; }
            .print-sheet { width: 100%; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .preprinted-space { border-color: transparent; background: transparent; }
            .preprinted-space span { display: none !important; }
        }
    </style>
</head>
<body>
    <main class="print-sheet">
        <div class="preprinted-space"><span>مساحة الشعار والعنوان المطبوعين مسبقًا — لا تُطبع</span></div>
        <section class="document-information" aria-label="بيانات المستند والطرف">
            <div class="qr-panel">@if (($config['show_qr_code'] ?? true) && $qrDataUri)<img src="{{ $qrDataUri }}" alt="باركود المستند">@endif</div>
            <div class="document-panel" style="{{ $qrPosition === 'right' ? 'padding-right' : 'padding-left' }}: {{ $documentPanelCenterOffsetMm }}mm;">
                <h1 class="document-title">{{ $displayTitle }}</h1>
                <div class="document-number-row" style="font-size: {{ $documentNumberFontSize }}px;"><span class="fact-label">رقم المستند</span><span class="document-number">{{ $summary->docNo }}</span></div>
            </div>
            <div class="party-panel">
                <div class="fact-row"><span class="fact-label">التاريخ</span><span class="fact-value" dir="ltr">{{ $summary->docDate->format('Y/m/d') }}</span></div>
                <div class="fact-row"><span class="fact-label" style="font-size: {{ $partyRowFontSize }}px;">{{ $partyNameLabel }}</span><span class="fact-value party-name" style="font-size: {{ $partyRowFontSize }}px;" title="{{ $summary->partyName }}">{{ $summary->partyName }}</span></div>
                @if ($weightExtraModelColumns ?? false)
                    <div class="fact-row"><span class="fact-label">{{ $partyCodeLabel }}</span><span class="fact-value" dir="ltr">{{ $summary->partyCode ?: '—' }}</span></div>
                @elseif ($summary->partyPhone)<div class="fact-row"><span class="fact-label">الجوال</span><span class="fact-value" dir="ltr">{{ $summary->partyPhone }}</span></div>@endif
            </div>
        </section>
        <table class="items-table" aria-label="بيانات القطع">
            @if ($weightExtraModelColumns ?? false)
            <colgroup><col style="width: 15%"><col style="width: 34%"><col style="width: 10%"><col style="width: 13%"><col style="width: 13%"><col style="width: 15%"></colgroup>
            <thead><tr><th>{{ current_workspace_is_no_stock() ? 'العيار' : 'رقم القطعة' }}</th><th>البيان</th><th>الوزن</th><th>الرقم الإضافي</th><th>الموديل</th><th>القيمة</th></tr></thead>
            @elseif ($weightSpecColumn ?? false)
            <colgroup><col style="width: 15%"><col style="width: 41%"><col style="width: 22%"><col style="width: 10%"><col style="width: 12%"></colgroup>
            <thead><tr><th>{{ current_workspace_is_no_stock() ? 'العيار' : 'رقم القطعة' }}</th><th>البيان</th><th>الوزن</th><th>{{ $partyCodeLabel }}</th><th>القيمة</th></tr></thead>
            @else
            <colgroup><col style="width: 15%"><col style="width: 30%"><col style="width: 33%"><col style="width: 10%"><col style="width: 12%"></colgroup>
            <thead><tr><th>{{ current_workspace_is_no_stock() ? 'العيار' : 'رقم القطعة' }}</th><th>البيان</th><th>مواصفات القطعة</th><th>{{ $partyCodeLabel }}</th><th>القيمة</th></tr></thead>
            @endif
            <tbody>
                @foreach ($lines as $line)
                    @php $item = $line->jewelryItem; @endphp
                    @if ($weightExtraModelColumns ?? false)
                    <tr class="line-row"><td class="number-cell">{{ $item?->item_code ?: '—' }}</td><td class="description-cell">{{ $item?->name ?: ($item?->category?->name ?: 'قطعة مجوهرات') }}</td><td class="number-cell">{{ filled(data_get($item, 'weight_g')) ? $formatWeight($item->weight_g) : '—' }}</td><td class="party-code-cell">{{ data_get($item, 'extra_number') ?: '—' }}</td><td class="party-code-cell">{{ data_get($item, 'model_number') ?: '—' }}</td><td class="money-cell">{{ number_format((float) $line->lineTotal, 2) }}</td></tr>
                    @elseif ($weightSpecColumn ?? false)
                    @php
                        // البيان = ملاحظات: وصف السطر إن وُجد، وإلا ملاحظات الفاتورة (على أول سطر)، وإلا اسم/تصنيف القطعة كما كان.
                        $lineNote = data_get($item, 'description');
                        $descriptionText = filled($lineNote)
                            ? $lineNote
                            : (($loop->first && filled($summary->notes) && ($notesAsDescription ?? false)) ? $summary->notes : ($item?->name ?: ($item?->category?->name ?: 'قطعة مجوهرات')));
                    @endphp
                    @php
                        // مساحة «الوزن»: سطر الذهب بالوزن بلا رقم قطعة، فيُطبع العيار في عمود «رقم القطعة».
                        $itemCodeText = $item?->item_code ?: ((current_workspace_is_weight() ? (data_get($item, 'karat') ?: data_get($item, 'category.karat')) : null) ?: '—');
                    @endphp
                    <tr class="line-row"><td class="number-cell">{{ $itemCodeText }}</td><td class="description-cell">{{ $descriptionText }}</td><td class="number-cell">{{ filled(data_get($item, 'weight_g')) ? $formatWeight($item->weight_g) : '—' }}</td><td class="party-code-cell">{{ $summary->partyCode ?: '—' }}</td><td class="money-cell">{{ number_format((float) $line->lineTotal, 2) }}</td></tr>
                    @else
                    <tr class="line-row"><td class="number-cell">{{ $item?->item_code ?: '—' }}</td><td class="description-cell">{{ $item?->name ?: ($item?->category?->name ?: 'قطعة مجوهرات') }}</td><td class="specifications-cell">{{ $itemSpecifications($item) }}</td><td class="party-code-cell">{{ $summary->partyCode ?: '—' }}</td><td class="money-cell">{{ number_format((float) $line->lineTotal, 2) }}</td></tr>
                    @endif
                @endforeach
                <tr class="filler-row"><td>&nbsp;</td>@for ($i = 1; $i < (($weightExtraModelColumns ?? false) ? 6 : 5); $i++)<td></td>@endfor</tr>
            </tbody>
        </table>
        <section class="document-summary" aria-label="إجماليات المستند">
            <div class="summary-item summary-words"><strong>{{ $summaryWordsLabel ?? 'إجمالي المستند: فقط' }}</strong><span>{{ \App\Support\NumberToArabicWords::amountInWords((float) $summary->total, $currency === 'ر.س' ? 'ريال سعودي' : (string) $currency) }}</span></div>
            <div class="summary-item summary-before-tax"><strong>{{ $summaryBeforeLabel ?? 'الإجمالي قبل الضريبة' }}</strong><span class="summary-value">{{ number_format($summary->subtotal, 2) }}</span></div>
            <div class="summary-item summary-items-count"><strong>عدد القطع</strong><span class="summary-value">{{ $itemsCount }}</span></div>
            <div class="summary-item summary-weight"><strong>إجمالي الوزن</strong><span class="summary-value">{{ number_format($totalWeight, $weightDecimals) }} G</span></div>
            <div class="summary-item summary-total-tax"><strong>{{ $summaryTaxLabel ?? 'إجمالي الضريبة' }}</strong><span class="summary-value">{{ number_format($summary->tax, 2) }}</span></div>
            <div class="summary-item summary-grand-total"><strong>{{ $summaryTotalLabel ?? 'الإجمالي بعد الضريبة' }}</strong><span class="summary-value">{{ number_format($summary->total, 2) }}</span></div>
        </section>
        @if (($config['show_notes'] ?? true) && $summary->notes && ! ($notesAsDescription ?? false))<div class="notes"><strong>ملاحظات:</strong> {{ $summary->notes }}</div>@endif
        <footer class="after-table"><div class="signature-box"><strong>التوقيع:</strong><span class="signature-line"></span></div><div class="created-by-box"><strong>بواسطة:</strong><span class="signature-line">{{ $summary->sellerName ?: '—' }}</span></div></footer>
    </main>
@include('print.partials.print-button')
</body>
</html>
