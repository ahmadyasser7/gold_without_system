@php
    use App\Support\PriceQuoteTemplate;

    $text = static fn (string $key, string $fallback = '') => filled($config[$key] ?? null) ? (string) $config[$key] : $fallback;
    $on = static fn (string $key) => (bool) ($config[$key] ?? true);

    $defaultTitle = match ($type) {
        'price_quote_return' => 'مرتجع عرض سعر',
        'sales_invoice' => filled($summary->partyTaxNumber) ? 'فاتورة ضريبية' : 'فاتورة ضريبية مبسطة',
        default => 'عرض سعر',
    };
    $title = trim((string) ($config['document_title'] ?? '')) ?: $defaultTitle;
    if ($type === 'sales_invoice') {
        $title .= match ($summary->status) { 'draft' => ' — مسودة', 'canceled' => ' — ملغاة', default => '' };
    }
    $subtitle = $text('pq_subtitle', (string) $summary->paymentMethod);
    $buyerRows = $type === 'sales_invoice' ? array_filter([
        'الرقم الضريبي' => $summary->partyTaxNumber,
        'السجل التجاري' => $summary->partyCommercialRegister,
        'العنوان الوطني' => $summary->partyAddress,
    ], 'filled') : [];
    $fields = PriceQuoteTemplate::fields($type);
    $fieldAr = static fn (string $key) => $text("pq_field_{$key}_ar", $fields[$key][0]);
    $fieldEn = static fn (string $key) => $text("pq_field_{$key}_en", $fields[$key][1]);

    // التصميم مرسوم بعرض 990px ثم يُكبَّر أو يُصغَّر ليملأ عرض الورقة بين الهامشين.
    $pageWidth = (float) ($config['page_width'] ?? 210);
    $pageHeight = (float) ($config['page_height'] ?? 297);
    $marginTop = (float) ($config['margin_top'] ?? 13);
    $marginRight = (float) ($config['margin_right'] ?? 9);
    $marginBottom = (float) ($config['margin_bottom'] ?? 5);
    $marginLeft = (float) ($config['margin_left'] ?? 9);
    $zoom = max(0.2, ($pageWidth - $marginLeft - $marginRight) * 3.7795 / 990);

    $font = (string) ($config['pq_font'] ?? 'Arial');
    $googleFont = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$font] ?? null;
    $scale = max(50, min(160, (float) ($config['pq_font_scale'] ?? 100))) / 100;
    $color = static fn (string $key) => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($config[$key] ?? '')) ? $config[$key] : '#000000';
    $px = static fn (float $size) => round($size * $scale, 1).'px';

    $lines2 = static fn (string $value) => array_values(array_filter(array_map('trim', preg_split('/\R/u', $value)), 'strlen'));
    $cr = $text('pq_cr_number');
    if ($cr === '') {
        $cr = (string) $setting->commercial_register;
    }
    $taxNumber = ($config['show_tax_number'] ?? true) ? (string) $setting->tax_number : '';
    $headerAr = $lines2($text('pq_header_ar', implode("\n", array_filter([
        $setting->company_name, $setting->company_address,
        $cr !== '' ? 'س.ت: '.$cr : null,
        $taxNumber !== '' ? 'الرقم الضريبي: '.$taxNumber : null,
    ]))));
    $headerEn = $lines2($text('pq_header_en', implode("\n", array_filter([
        $setting->company_name_en, $setting->company_address_en,
        $cr !== '' ? 'C.R:'.$cr : null,
        $taxNumber !== '' ? 'VAT: '.$taxNumber : null,
    ]))));
    $logo = ($config['show_logo'] ?? false) && $setting->company_logo ? \Illuminate\Support\Facades\Storage::url($setting->company_logo) : null;

    $hijri = null;
    if ($on('pq_show_hijri') && class_exists(\IntlDateFormatter::class)) {
        $formatter = new \IntlDateFormatter('en_US@calendar=islamic-umalqura', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'Asia/Riyadh', \IntlDateFormatter::TRADITIONAL, 'dd-MM-yyyy');
        $hijri = $formatter->format($summary->docDate->copy()->setTime(12, 0)->getTimestamp()) ?: null;
    }
    $currency = in_array($setting->currency, [null, '', 'ر.س', 'SAR'], true) ? 'ريال سعودي' : $setting->currency;

    $infoRows = array_filter([
        'no' => $summary->docNo,
        'date' => $summary->docDate->format('Y-m-d'),
        'hijri' => $hijri,
        'currency' => $currency,
    ]);

    $qr = ($config['show_qr_code'] ?? true) ? $qrDataUri : null;
    $qrPx = max(60, min(230, (float) ($config['qr_size'] ?? 33) * 3.7795 / $zoom));
    $qrPosition = in_array($config['qr_position'] ?? 'right', ['right', 'center', 'left'], true) ? $config['qr_position'] : 'right';
    // ترتيب الأعمدة من اليسار لليمين
    $midOrder = match ($qrPosition) {
        'left' => ['qr', 'title', 'info'],
        'center' => ['info', 'qr', 'title'],
        default => ['info', 'title', 'qr'],
    };
    $midWidths = ['info' => '425px', 'title' => 'minmax(0, 1fr)', 'qr' => ceil($qrPx).'px'];
    $midColumns = implode(' ', array_map(fn ($part) => $midWidths[$part], $midOrder));

    $columns = array_filter(PriceQuoteTemplate::COLUMNS, fn ($column, $key) => $on("pq_col_{$key}_show"), ARRAY_FILTER_USE_BOTH);
    $decimals = max(0, min(3, (int) ($config['pq_weight_decimals'] ?? 3)));
    $weightOf = static fn ($line) => (float) ($line->jewelryItem->weight_g ?? 0);
    $rows = $lines->values()->map(function ($line, $index) use ($weightOf, $decimals) {
        $weight = $weightOf($line);
        $preTax = (float) ($line->jewelryItem->pre_tax ?? $line->lineTotal);

        return [
            'index' => $index + 1,
            'details' => $line->jewelryItem->name ?? '—',
            'qty' => max((int) $line->qty, 1),
            'weight' => number_format($weight, $decimals),
            'karat' => $line->jewelryItem->karat ?? '—',
            'lobes' => number_format(0, 2),
            'price' => $weight > 0 ? number_format($preTax / $weight, 2) : '—',
            'total' => number_format($preTax, 2),
        ];
    });
    $totalValues = [
        'subtotal' => number_format($summary->subtotal, 2),
        'tax' => number_format($summary->tax, 2),
        'total' => number_format($summary->total, 2),
        'weight' => number_format((float) $lines->sum($weightOf), $decimals),
    ];
    // بيانات العميل: خليتان في كل سطر حتى لا تأكل مساحة القطع.
    $customerCells = [];
    if ($on('pq_show_name')) $customerCells[] = [$fieldAr('name'), $fieldEn('name'), $summary->partyName];
    if ($on('pq_show_phone') && filled($summary->partyPhone)) $customerCells[] = [$fieldAr('phone'), $fieldEn('phone'), $summary->partyPhone];
    if ($on('pq_show_document') && filled($summary->partyDocument)) $customerCells[] = [$fieldAr('document'), $fieldEn('document'), $summary->partyDocument];
    foreach ($buyerRows as $label => $value) $customerCells[] = [$label, '', $value];

    // ما يزيد من أسطر يُقتطع من مساحة القطع حتى تبقى الورقة صفحة واحدة.
    $extraHeight = (int) ceil(count($customerCells) / 2) * 40
        + count($summary->extraTotals) * 45
        + (($config['show_notes'] ?? true) && filled($summary->notes) ? 52 : 0)
        + (filled($config['pq_terms'] ?? null) ? 52 : 0);
    $fillerHeight = max(0, (float) ($config['pq_table_height'] ?? 380) + 140 - $rows->count() * 55 - $extraHeight);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} {{ $summary->docNo }}</title>
    @if ($googleFont)
        <link href="https://fonts.googleapis.com/css2?family={{ $googleFont }}&display=swap" rel="stylesheet">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body { background: #e5e7eb; }
        .print-sheet { width: {{ $pageWidth }}mm; min-height: {{ $pageHeight }}mm; margin: 14px auto; padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; background: #fff; box-shadow: 0 4px 18px rgba(15, 23, 42, .16); }
        .design { width: 990px; zoom: {{ round($zoom, 4) }}; color: {{ $color('pq_text_color') }}; font-family: '{{ $font }}', Arial, sans-serif; font-weight: 700; line-height: 1.35; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; direction: ltr; border: 2.5px solid {{ $color('pq_border_color') }}; border-radius: 46px; min-height: {{ (int) ($config['pq_header_height'] ?? 226) }}px; padding: 16px 32px; }
        .header-en { direction: ltr; text-align: left; font-size: {{ $px(20) }}; flex: 1; }
        .header-en div:first-child { font-family: 'Times New Roman', serif; font-size: {{ $px(26) }}; line-height: 1.45; }
        .header-ar { direction: rtl; text-align: right; font-size: {{ $px(20) }}; flex: 1; }
        .header-ar div:first-child { font-size: {{ $px(23) }}; line-height: 2.6; }
        .header-logo { align-self: center; max-width: 150px; max-height: 150px; }
        .header-space { height: {{ (int) ($config['pq_header_height'] ?? 226) }}px; }
        .mid { display: grid; grid-template-columns: {{ $midColumns }}; gap: 8px; align-items: center; direction: ltr; margin: 22px 0 18px; padding: 0 8px 0 7px; }
        table { border-collapse: collapse; table-layout: fixed; }
        td, th { border: 2px solid {{ $color('pq_border_color') }}; text-align: center; vertical-align: middle; padding: 3px 4px; overflow-wrap: anywhere; }
        .info { width: 425px; border-collapse: separate; border-spacing: 0; direction: ltr; }
        .info tr + tr td { border-top-width: 2px; }
        .info tbody { display: flex; flex-direction: column; gap: 11px; }
        .info tr { display: grid; grid-template-columns: 138px 156px 131px; }
        .info td { min-height: 41px; display: flex; align-items: center; justify-content: center; font-size: {{ $px(18) }}; direction: rtl; }
        .info td + td { border-left-width: 0; }
        .info td:first-child { direction: ltr; }
        .info td:last-child { font-size: {{ $px(16) }}; }
        .title { direction: rtl; text-align: center; }
        .title h1 { margin: 0; padding-bottom: 8px; font-size: {{ $px(27) }}; border-bottom: 2px solid {{ $color('pq_border_color') }}; }
        .title p { margin: 10px 0 0; min-height: 30px; font-size: {{ $px(22) }}; }
        .qr img { width: {{ round($qrPx) }}px; height: {{ round($qrPx) }}px; display: block; }
        .cust { width: 968px; margin: 0 auto; }
        .cust td { height: 40px; padding: 2px 10px; font-size: {{ $px(19) }}; }
        .cust .k { font-size: {{ $px(16) }}; text-align: right; }
        .cust .k small { float: left; font-size: {{ $px(14) }}; font-weight: 400; direction: ltr; }
        .items { width: 968px; margin: 8px auto 0; }
        .items th { height: 60px; font-size: {{ $px(19) }}; vertical-align: top; padding-top: 9px; }
        .items .english td { height: 58px; font-size: {{ $px(22) }}; font-weight: 400; vertical-align: top; padding-top: 9px; direction: ltr; }
        .items .row td { height: 55px; font-size: {{ $px(18) }}; }
        .items .filler td { height: {{ $fillerHeight }}px; }
        .items tr { break-inside: avoid; }
        .num { direction: ltr; }
        .totals { width: 915px; margin: 16px 0 0 auto; margin-left: 7px; margin-right: auto; direction: ltr; border-spacing: 0; break-inside: avoid; }
        .totals-wrap { direction: ltr; margin-top: 16px; padding-left: 8px; break-inside: avoid; }
        .totals-row { display: grid; grid-template-columns: 268px 391px 260px; margin-bottom: 7px; }
        .totals-row div { border: 2px solid {{ $color('pq_border_color') }}; min-height: 38px; display: flex; align-items: center; justify-content: center; font-size: {{ $px(20) }}; }
        .totals-row div + div { border-left-width: 0; }
        .totals-row .ar { direction: rtl; font-size: {{ $px(19) }}; }
        .notes { margin: 14px 8px 0; border: 2px solid {{ $color('pq_border_color') }}; padding: 6px 12px; font-size: {{ $px(17) }}; white-space: pre-line; }
        .signatures { display: flex; gap: 152px; direction: ltr; margin-top: 46px; padding-left: 38px; break-inside: avoid; }
        .signatures div { width: 196px; border-top: 2px solid {{ $color('pq_border_color') }}; padding-top: 5px; text-align: center; font-weight: 400; font-size: {{ $px(19) }}; direction: rtl; }
        @page { size: {{ \App\Support\PrintDocumentTypes::cssPageSize($pageWidth, $pageHeight) }}; margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; }
        @media print {
            body { background: #fff; }
            .print-sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <main class="print-sheet">
        <div class="design">
            @if ($on('pq_show_header'))
                <header class="header">
                    <div class="header-en">@foreach ($headerEn as $line)<div>{{ $line }}</div>@endforeach</div>
                    @if ($logo)<img class="header-logo" src="{{ $logo }}" alt="">@endif
                    <div class="header-ar">@foreach ($headerAr as $line)<div>{{ $line }}</div>@endforeach</div>
                </header>
            @else
                <div class="header-space"></div>
            @endif

            <section class="mid">
                @foreach ($midOrder as $part)
                    @if ($part === 'info')
                        <div>
                            @if ($on('pq_show_info'))
                                <table class="info"><tbody>
                                    @foreach ($infoRows as $key => $value)
                                        <tr><td dir="auto">{{ $fieldEn($key) }}</td><td dir="ltr">{{ $value }}</td><td>{{ $fieldAr($key) }}</td></tr>
                                    @endforeach
                                </tbody></table>
                            @endif
                        </div>
                    @elseif ($part === 'title')
                        <div class="title"><h1>{{ $title }}</h1><p>{{ $subtitle }}</p></div>
                    @else
                        <div class="qr">@if ($qr)<img src="{{ $qr }}" alt="باركود المستند">@endif</div>
                    @endif
                @endforeach
            </section>

            @if ($customerCells)
                <table class="cust"><colgroup><col style="width: 172px"><col><col style="width: 172px"><col></colgroup>
                    @foreach (array_chunk($customerCells, 2) as $pair)
                        <tr>@foreach ($pair as [$labelAr, $labelEn, $value])<td class="k">{{ $labelAr }}@if ($labelEn !== '')<small>{{ $labelEn }}</small>@endif</td><td class="v" @if (count($pair) === 1) colspan="3" @endif dir="auto">{{ $value }}</td>@endforeach</tr>
                    @endforeach
                </table>
            @endif

            <table class="items">
                <colgroup>@foreach ($columns as $column)<col @if ($column[2]) style="width: {{ $column[2] }}px" @endif>@endforeach</colgroup>
                <thead><tr>@foreach ($columns as $key => $column)<th>{{ $text("pq_col_{$key}_ar", $column[0]) }}</th>@endforeach</tr></thead>
                <tbody>
                    @if ($on('pq_show_english_row'))
                        <tr class="english">@foreach ($columns as $key => $column)<td>{{ $text("pq_col_{$key}_en", $column[1]) }}</td>@endforeach</tr>
                    @endif
                    @foreach ($rows as $row)
                        <tr class="row">@foreach ($columns as $key => $column)<td @class(['num' => $key !== 'details'])>{{ $row[$key] }}</td>@endforeach</tr>
                    @endforeach
                    @if ($fillerHeight > 0)
                        <tr class="filler">@foreach ($columns as $column)<td></td>@endforeach</tr>
                    @endif
                </tbody>
            </table>

            <div class="totals-wrap">
                @foreach (PriceQuoteTemplate::TOTALS as $key => $labels)
                    @if ($on("pq_total_{$key}_show"))
                        <div class="totals-row"><div>{{ $totalValues[$key] }}</div><div class="ar">{{ $text("pq_total_{$key}_ar", $labels[0]) }}</div><div>{{ $text("pq_total_{$key}_en", $labels[1]) }}</div></div>
                    @endif
                @endforeach
                @foreach ($summary->extraTotals as $row)
                    <div class="totals-row"><div>{{ $row['value'] }}</div><div class="ar">{{ $row['label'] }}</div><div></div></div>
                @endforeach
            </div>

            @if (($config['show_notes'] ?? true) && filled($summary->notes))<div class="notes"><strong>ملاحظات:</strong> {{ $summary->notes }}</div>@endif
            @if (filled($config['pq_terms'] ?? null))<div class="notes">{{ $config['pq_terms'] }}</div>@endif

            @if ($on('pq_show_signatures'))
                <footer class="signatures">
                    @foreach (PriceQuoteTemplate::SIGNATURES as $key => $label)<div>{{ $text("pq_sign_{$key}", $label) }}</div>@endforeach
                </footer>
            @endif
        </div>
    </main>
@include('print.partials.print-button')
</body>
</html>
