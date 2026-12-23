<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @php
        $fontFamilyName = $config['font_family'] ?? 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];

        $headingWeightMap = ['normal' => 500, 'semibold' => 600, 'bold' => 800];
        $headingWeight = $headingWeightMap[$config['heading_weight'] ?? 'bold'] ?? 800;
        $bilingualHeader = (bool) ($config['report_bilingual_header'] ?? false);
        $showReportTitleAboveTable = (bool) ($config['report_show_title_above_table'] ?? false);
        $monochromeTable = (bool) ($config['report_monochrome_table'] ?? false);
        $strictMonochrome = (bool) ($strictMonochrome ?? false);
        $customReportLayout = $bilingualHeader || $showReportTitleAboveTable || $monochromeTable;

        $pageWidth = (float) ($config['page_width'] ?? 210);
        $pageHeight = (float) ($config['page_height'] ?? 297);
        $marginTop = (float) ($config['margin_top'] ?? 14);
        $marginRight = (float) ($config['margin_right'] ?? 14);
        $marginBottom = (float) ($config['margin_bottom'] ?? 14);
        $marginLeft = (float) ($config['margin_left'] ?? 14);
        $printContentHeight = max($pageHeight - $marginTop - $marginBottom, 0);
        $borderRadius = (float) ($config['border_radius'] ?? 8);
        $baseFontSize = (float) ($config['base_font_size'] ?? 13);
        $lineHeight = (float) ($config['line_height'] ?? 1.5);
        $repeatHeaderFooter = $config['repeat_header_footer'] ?? false;

        $titleAlignClass = match ($config['title_alignment'] ?? 'left') {
            'right' => 'text-right',
            'center' => 'text-center',
            default => 'text-left',
        };

        $tableRowBorderClass = match ($config['table_border_style'] ?? 'divider') {
            'full' => 'border border-slate-300',
            'none' => 'border-0',
            default => 'border-b border-slate-200',
        };
        $zebraClass = ($config['zebra_striping'] ?? false) ? 'even:bg-slate-50' : '';
        $tableRowHeight = (float) ($config['table_row_height'] ?? 40);
        $tableFontSize = (float) ($config['table_font_size'] ?? 13);
        $columns = \App\Support\PrintColumnRegistry::apply(
            (string) ($config['_document_type'] ?? ''),
            $columns,
            $config['report_columns'] ?? []
        );
        $forcedBalanceLabels = [
            'main_financial_statement_report' => 'الرصيد',
            'main_balance_sheet_report' => 'الرصيد',
            'main_income_statement_report' => 'المبلغ',
            'main_trial_balance_report' => 'الرصيد',
        ];
        $forcedBalanceLabel = $forcedBalanceLabels[$config['_document_type'] ?? ''] ?? null;
        if ($forcedBalanceLabel !== null) {
            $columns = collect($columns)->map(function (array $column) use ($forcedBalanceLabel) {
                return ($column['key'] ?? null) === 'balance'
                    ? array_merge($column, ['label' => $forcedBalanceLabel])
                    : $column;
            })->all();
        }
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root {
            --primary-color: {{ $config['primary_color'] }};
            --secondary-color: {{ $config['secondary_color'] ?? '#A8B0BB' }};
            --text-color: {{ $config['text_color'] ?? '#1F2937' }};
            --radius: {{ $borderRadius }}px;
        }
        body {
            font-family: '{{ $fontFamilyName }}', 'Tajawal', Tahoma, sans-serif;
            font-size: {{ $baseFontSize }}px;
            line-height: {{ $lineHeight }};
            color: var(--text-color);
        }
        h1, h2, .heading-weight { font-weight: {{ $headingWeight }}; }
        .brand-color { color: var(--primary-color); }
        .brand-bg { background-color: var(--primary-color); }
        /* يطبع الخلفيات (رأس الجدول الداكن) حتى لو أُطفئ «الرسومات الخلفية» بالمتصفح، وإلا يختفي النص الأبيض. */
        *, *::before, *::after { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .brand-border { border-color: var(--primary-color); }
        .secondary-color { color: var(--secondary-color); }
        .rounded-brand { border-radius: var(--radius); }
        .print-page {
            width: {{ $pageWidth }}mm;
            min-height: {{ $pageHeight }}mm;
            padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
            box-sizing: border-box;
            margin: 0 auto;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .page-content { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .body-content { flex: 1; display: flex; flex-direction: column; min-height: 0; }
        .dense-report { color: #000; }
        .dense-report .report-letterhead {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 6mm;
            margin-bottom: 4mm;
            padding-bottom: 3mm;
            border-bottom: 1px solid #000;
        }
        .dense-report .company-ar { direction: rtl; text-align: right; }
        .dense-report .company-en { direction: ltr; text-align: left; }
        .dense-report .company-name { margin: 0; font-size: 11px; font-weight: 800; color: #000; }
        .dense-report .company-detail { margin: .5mm 0 0; font-size: 7px; color: #000; }
        .dense-report .report-logo { width: 18mm; height: 18mm; object-fit: contain; }
        .dense-report .report-logo-placeholder {
            width: 18mm; height: 18mm; display: flex; align-items: center; justify-content: center;
            border: 1px dashed #000; color: #000; font-size: 7px;
        }
        .dense-report .report-heading { margin-bottom: 3mm; text-align: center; color: #000; }
        .dense-report .report-heading h1 { margin: 0; font-size: 13px; font-weight: 800; }
        .dense-report .report-heading .title-en { margin-top: .5mm; direction: ltr; font-size: 8px; font-weight: 600; }
        .dense-report .report-heading .report-number { margin-top: .75mm; direction: ltr; font-size: 8px; font-weight: 800; }
        .dense-report .report-heading .report-date { margin-top: 1mm; direction: ltr; font-size: 7px; }
        .dense-report .report-meta {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 3mm;
            margin-bottom: 3mm; padding: 1.5mm 2mm; border: 1px solid #000;
        }
        .dense-report .report-meta-label { margin: 0; font-size: 6.5px; font-weight: 700; color: #000; }
        .dense-report .report-meta-value { margin: .5mm 0 0; font-size: 7.5px; font-weight: 700; color: #000; }
        .dense-report .report-group-title { margin: 2mm 0 1mm; color: #000; font-size: 8px; font-weight: 800; }
        .dense-report .report-section-gap { height: 5mm; page-break-after: avoid; }
        .dense-report .monochrome-table { width: 100%; border: 1px solid #000; border-collapse: collapse; color: #000; }
        .dense-report .monochrome-table th {
            padding: .75mm 1.25mm; border: 1px solid #000; background: #000 !important;
            color: #fff !important; font-size: inherit; font-weight: 700; text-align: right;
        }
        .dense-report .monochrome-table td {
            padding: .55mm 1.25mm; border: 1px solid #000; background: #fff !important; color: #000 !important; font-size: inherit;
        }
        .report-table th, .report-table td { font-size: inherit; }
        .dense-report .monochrome-table .report-total-row td { background: #000 !important; color: #fff !important; }
        .dense-report .report-totals { border-color: #000 !important; border-radius: 0 !important; }
        .dense-report .report-totals > div { background: #fff !important; color: #000 !important; }
        .dense-report .report-totals-row { width: 100%; border: 1px solid #000; border-collapse: collapse; }
        .dense-report .report-totals-row td { padding: 1mm 1.25mm; border: 1px solid #000; text-align: center; }
        .dense-report .report-totals-row .total-label { display: block; font-size: .8em; font-weight: 600; }
        .dense-report .report-totals-row .total-value { display: block; margin-top: .4mm; font-weight: 800; }
        .strict-monochrome { background: #fff !important; color: #000 !important; }
        .strict-monochrome :where(h1, h2, h3, p, span, div, td) { color: #000 !important; }
        .strict-monochrome :where(header, table, thead, tbody, tr, th, td, .report-meta, .report-totals, .report-totals-row) { border-color: #000 !important; }
        .strict-monochrome :where(.brand-bg, .monochrome-table th, .monochrome-table .report-total-row td) { background: #000 !important; color: #fff !important; }
        .strict-monochrome :where(.brand-bg, .monochrome-table th, .monochrome-table .report-total-row td) * { color: #fff !important; }
        .strict-monochrome :where(.secondary-bg, .bg-slate-50, .bg-slate-100) { background: #fff !important; }
        .strict-monochrome img { filter: grayscale(1) contrast(2); }
        .report-emphasis-row td { font-weight: 800 !important; }
        @if ($config['show_watermark'] ?? false)
            .watermark {
                position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
                pointer-events: none; z-index: 0;
            }
            .watermark span {
                font-size: 64px; font-weight: 800; color: var(--primary-color); opacity: 0.06;
                transform: rotate(-30deg); white-space: nowrap;
            }
            .print-page > .page-content { position: relative; z-index: 1; }
        @endif
        @media screen {
            body { background: #e2e8f0; padding: 16px 0; }
            .print-page { background: #fff; box-shadow: 0 4px 18px rgba(15,23,42,.12); }
        }
        @media print {
            body { margin: 0; background: #fff; }
            .no-print { display: none !important; }
            .print-page { box-shadow: none; padding: 0; width: auto; min-height: {{ $printContentHeight }}mm; }
            @page {
                size: {{ \App\Support\PrintDocumentTypes::cssPageSize($pageWidth, $pageHeight) }};
                margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
                @if ($config['show_page_numbers'] ?? false)
                    @bottom-center { content: counter(page) " / " counter(pages); font-size: 10px; color: #64748b; }
                @endif
            }
            @if ($repeatHeaderFooter)
                .repeat-header { position: fixed; top: 0; right: 0; left: 0; }
                .repeat-footer { position: fixed; bottom: 0; right: 0; left: 0; }
                .body-content { padding-top: 100px; padding-bottom: 90px; }
            @endif
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body class="antialiased">
    @includeWhen(ui_v2(), 'v2.print.report-toolbar')
    <div class="print-page {{ $customReportLayout ? 'dense-report' : '' }} {{ $strictMonochrome ? 'strict-monochrome' : '' }}">
        @if ($config['show_watermark'] ?? false)
            <div class="watermark"><span>{{ $config['watermark_text'] ?: ($setting->company_name ?: config('app.short_name')) }}</span></div>
        @endif
        <div class="page-content">

        {{-- الرأس --}}
        @if ($bilingualHeader)
            <header class="report-letterhead {{ $repeatHeaderFooter ? 'repeat-header' : '' }}">
                <div class="company-ar">
                    @if ($config['show_company_name'] ?? true)
                        <p class="company-name">{{ $setting->company_name ?: 'اسم الشركة' }}</p>
                    @endif
                    @if (($config['show_company_address'] ?? true) && $setting->company_address)
                        <p class="company-detail">{{ $setting->company_address }}</p>
                    @endif
                    @if (($config['show_tax_number'] ?? true) && $setting->tax_number)
                        <p class="company-detail">الرقم الضريبي: {{ $setting->tax_number }}</p>
                    @endif
                </div>
                <div>
                    @if (($config['show_logo'] ?? true) && $setting->company_logo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" alt="الشعار" class="report-logo">
                    @elseif ($config['show_logo'] ?? true)
                        <span class="report-logo-placeholder">شعار</span>
                    @endif
                </div>
                <div class="company-en">
                    @if ($config['show_company_name'] ?? true)
                        <p class="company-name">{{ $setting->company_name_en ?: ($setting->company_name ?: 'Company Name') }}</p>
                    @endif
                    @if (($config['show_company_address'] ?? true) && ($setting->company_address_en ?: $setting->company_address))
                        <p class="company-detail">{{ $setting->company_address_en ?: $setting->company_address }}</p>
                    @endif
                    @if (($config['show_tax_number'] ?? true) && $setting->tax_number)
                        <p class="company-detail">VAT No: {{ $setting->tax_number }}</p>
                    @endif
                </div>
            </header>
        @else
        <div class="{{ $repeatHeaderFooter ? 'repeat-header' : '' }}">
            <div class="mb-6 flex items-start justify-between border-b-2 brand-border pb-5 {{ $config['header_layout'] === 'modern' ? 'flex-row-reverse' : '' }} {{ ($config['show_header_background'] ?? false) ? 'rounded-brand px-4 py-3' : '' }}"
                @if ($config['show_header_background'] ?? false) style="background-color: {{ $config['header_background_color'] }}22;" @endif>
                <div class="flex items-center gap-3 {{ $config['logo_position'] === 'left' ? 'order-2' : ($config['logo_position'] === 'center' ? 'mx-auto flex-col text-center' : '') }}">
                    @if ($config['show_logo'])
                        @php $logoSize = (float) ($config['logo_size'] ?? 56); @endphp
                        @if ($setting->company_logo)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" style="height: {{ $logoSize }}px; width: {{ $logoSize }}px;" class="rounded-lg object-contain">
                        @else
                            <span style="height: {{ $logoSize }}px; width: {{ $logoSize }}px;" class="flex items-center justify-center rounded-lg border border-dashed border-slate-300 text-slate-300 text-xs">شعار</span>
                        @endif
                    @endif
                    <div>
                        @if ($config['show_company_name'])
                            <p class="heading-weight text-lg brand-color">{{ $setting->company_name ?: 'اسم الشركة' }}</p>
                        @endif
                        @if ($config['show_company_address'] && $setting->company_address)
                            <p class="text-xs text-slate-500">{{ $setting->company_address }}</p>
                        @endif
                        @if ($config['show_tax_number'] && $setting->tax_number)
                            <p class="text-xs text-slate-500">الرقم الضريبي: {{ $setting->tax_number }}</p>
                        @endif
                    </div>
                </div>
                <div class="{{ $titleAlignClass }}">
                    <h1 class="text-xl brand-color heading-weight">{{ $title }}</h1>
                    @if ($docNo ?? null)
                        <p class="mt-1 font-mono text-sm text-slate-600">{{ $docNo }}</p>
                    @endif
                    <p class="text-xs text-slate-400">{{ ($docDate ?? now())->format('Y-m-d') }}</p>
                </div>
            </div>
        </div>
        @endif

        <div class="body-content">
            @if ($showReportTitleAboveTable)
                <div class="report-heading">
                    <h1>{{ $title }}</h1>
                    @if ($config['report_title_en'] ?? '')
                        <div class="title-en">{{ $config['report_title_en'] }}</div>
                    @endif
                    @if ($docNo ?? null)
                        <div class="report-number">{{ $docNo }}</div>
                    @endif
                    <div class="report-date">{{ ($docDate ?? now())->format('Y-m-d') }}</div>
                </div>
            @endif
            {{-- معلومات إضافية (فترة، فلاتر مطبّقة...) --}}
            @if (! empty($meta))
                <div class="{{ $customReportLayout ? 'report-meta' : 'mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3' }}">
                    @foreach ($meta as $item)
                        <div>
                            <p class="{{ $customReportLayout ? 'report-meta-label' : 'text-xs font-bold text-slate-400' }}">{{ $item['label'] }}</p>
                            <p class="{{ $customReportLayout ? 'report-meta-value' : 'heading-weight text-sm text-slate-700' }}">{{ $item['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- ترتيب الطباعة والمعاينة: من الأقدم إلى الأحدث في كل التقارير (يُحدَّد عمود التاريخ تلقائيًا، والصفوف بلا تاريخ تبقى مكانها) --}}
            @php
                $parseReportDate = function ($value) {
                    if (! is_string($value) || trim($value) === '') {
                        return null;
                    }
                    $value = trim($value);
                    try {
                        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})#', $value, $m)) {
                            return \Illuminate\Support\Carbon::createFromFormat('d/m/Y', sprintf('%02d/%02d/%s', $m[1], $m[2], $m[3]))->startOfDay();
                        }
                        if (preg_match('#^\d{4}[/-]\d{1,2}([/-]\d{1,2})?#', $value)) {
                            return \Illuminate\Support\Carbon::parse(str_replace('/', '-', $value));
                        }
                    } catch (\Throwable) {
                    }

                    return null;
                };
                $groups = collect($groups)->map(function ($group) use ($parseReportDate, $columns) {
                    $rows = $group['rows'] ?? null;
                    if (! is_array($rows) || count($rows) < 2) {
                        return $group;
                    }
                    $groupKeys = collect($group['columns'] ?? $columns)->pluck('key');
                    $dateKey = $groupKeys->first(fn ($k) => $k === 'date')
                        ?? $groupKeys->first(fn ($k) => is_string($k) && preg_match('/(^|_)date$|_at$/', $k));
                    if (! $dateKey) {
                        return $group;
                    }
                    $dated = collect($rows)->map(fn ($row, $i) => [$i, is_array($row) ? $parseReportDate($row[$dateKey] ?? null) : null]);
                    if ($dated->filter(fn ($d) => $d[1] !== null)->count() < 2) {
                        return $group;
                    }
                    // الصفوف بلا تاريخ تأخذ تاريخ الصف السابق لها كي لا تتشتت عن مكانها
                    $last = null;
                    $keyed = $dated->map(function ($d) use (&$last) {
                        $last = $d[1] ?? $last;

                        return [$d[0], $last];
                    })->all();
                    usort($keyed, fn ($a, $b) => [$a[1]?->getTimestamp() ?? PHP_INT_MIN, $a[0]] <=> [$b[1]?->getTimestamp() ?? PHP_INT_MIN, $b[0]]);
                    $group['rows'] = array_map(fn ($k) => $rows[$k[0]], $keyed);

                    return $group;
                })->all();
            @endphp

            {{-- الجدول --}}
            @forelse ($groups as $group)
                @php
                    $groupColumns = $group['columns'] ?? $columns;
                    $isDifferenceGroup = ($group['title'] ?? null) === 'المبلغ الفارق'
                        || collect($group['rows'] ?? [])->contains(fn ($row) => ($row['name'] ?? null) === 'المبلغ الفارق');
                    if ($isDifferenceGroup) {
                        $groupColumns = collect($groupColumns)->map(function (array $column) {
                            return ($column['key'] ?? null) === 'balance'
                                ? array_merge($column, ['label' => 'الفارق'])
                                : $column;
                        })->all();
                    }
                @endphp
                @if ($customReportLayout && ! $loop->first)
                    <div class="report-section-gap"></div>
                @endif
                @if ($group['title'] ?? null)
                    <p class="{{ $customReportLayout ? 'report-group-title' : 'mb-2 mt-5 first:mt-0 heading-weight text-slate-700' }}"@if (in_array($title ?? null, ['كشف حساب عميل', 'كشف حساب مورد', 'كشف حساب موظف'], true)) style="font-size: {{ (float) ($config['customer_name_font_size'] ?? 0) > 0 ? (float) $config['customer_name_font_size'] : 13 }}px"@endif>{{ $group['title'] }}</p>
                @endif
                @php
                    // الجداول العريضة (10 أعمدة فأكثر): خط أصغر وحشو أضيق كي لا يتجاوز الجدول عرض الورقة.
                    $colCount = count($groupColumns);
                    $effFontSize = $colCount >= 12 ? min($tableFontSize, 10) : ($colCount >= 10 ? min($tableFontSize, 11) : $tableFontSize);
                    $cellPad = $colCount >= 10 ? 'px-1.5' : 'px-3';
                @endphp
                <table class="report-table {{ $monochromeTable ? 'monochrome-table' : 'w-full border-collapse' }}" style="font-size: {{ $effFontSize }}px;{{ $colCount >= 10 ? ' table-layout: auto; max-width: 100%;' : '' }}">
                    <thead>
                        <tr class="{{ $monochromeTable ? '' : 'brand-bg text-white' }}" style="height: {{ $tableRowHeight }}px;">
                            @foreach ($groupColumns as $col)
                                <th class="{{ $cellPad }} py-1" style="text-align: {{ $col['align'] ?? 'right' }};{{ ! empty($col['width']) ? ' width: '.$col['width'].'%;' : '' }}">{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($group['rows'] as $row)
                            @php
                                $rowHighlightClass = match ($row['_highlight'] ?? null) {
                                    'danger' => 'bg-red-50 text-red-700',
                                    'warning' => 'bg-amber-50 text-amber-700',
                                    'success' => 'bg-emerald-50 text-[#16856B]',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $monochromeTable ? '' : $tableRowBorderClass.' '.$zebraClass.' '.$rowHighlightClass }} {{ ($row['_emphasis'] ?? false) ? 'report-emphasis-row' : '' }}" style="height: {{ $tableRowHeight }}px;">
                                @foreach ($groupColumns as $col)
                                    <td class="{{ $cellPad }} py-1" style="text-align: {{ $col['align'] ?? 'right' }};{{ ! empty($col['width']) ? ' width: '.$col['width'].'%;' : '' }}">{{ $row[$col['key']] ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($groupColumns) }}" class="px-3 py-6 text-center text-slate-400">لا توجد بيانات</td>
                            </tr>
                        @endforelse
                        @if ($group['subtotal'] ?? null)
                            <tr class="report-summary-row {{ $monochromeTable ? 'heading-weight' : 'border-t-2 brand-border heading-weight' }}">
                                @foreach ($groupColumns as $col)
                                    <td class="px-3 py-1.5" style="text-align: {{ $col['align'] ?? 'right' }};">{{ $group['subtotal'][$col['key']] ?? '' }}</td>
                                @endforeach
                            </tr>
                        @endif
                        @if ($group['grand_total'] ?? null)
                            <tr class="{{ $monochromeTable ? 'report-total-row heading-weight' : 'brand-bg heading-weight text-white' }}">
                                @foreach ($groupColumns as $col)
                                    <td class="{{ $cellPad }} py-2" style="text-align: {{ $col['align'] ?? 'right' }};">{{ $group['grand_total'][$col['key']] ?? '' }}</td>
                                @endforeach
                            </tr>
                        @endif
                    </tbody>
                </table>
            @empty
                <p class="px-3 py-6 text-center text-slate-400">لا توجد بيانات</p>
            @endforelse

            @if (! empty($totals))
                <div class="mt-2 flex flex-col gap-3">
                    @if ($monochromeTable)
                        <table class="report-totals-row" style="font-size: {{ (float) ($config['totals_font_size'] ?? 13) }}px;">
                            <tbody><tr>
                                @foreach ($totals as $cell)
                                    <td>
                                        <span class="total-label">{{ $cell['label'] }}</span>
                                        <span class="total-value">{{ $cell['value'] }}</span>
                                    </td>
                                @endforeach
                            </tr></tbody>
                        </table>
                    @else
                        <div class="grid divide-x divide-y divide-slate-200 overflow-hidden rounded-brand border border-slate-200" style="font-size: {{ (float) ($config['totals_font_size'] ?? 13) }}px; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));">
                            @foreach ($totals as $cell)
                                <div class="bg-slate-50 px-3 py-2.5 text-center">
                                    <div class="text-slate-500" style="font-size: 0.8em;">{{ $cell['label'] }}</div>
                                    <div class="heading-weight mt-0.5 text-slate-700">{{ $cell['value'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if (($config['show_amount_in_words'] ?? false) && ! empty($amountInWords ?? null))
                        <p class="text-left text-slate-500" style="font-size: {{ (float) ($config['totals_font_size'] ?? 13) * 0.9 }}px;">{{ $amountInWords }}</p>
                    @endif
                </div>
            @endif

            @if ($config['show_notes'] && ($notes ?? null))
                <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $notes }}</div>
            @endif
        </div>

        {{-- الذيل --}}
        <div class="{{ $repeatHeaderFooter ? 'repeat-footer' : '' }}">
            @if (($config['show_terms_text'] ?? false) && ($config['terms_text'] ?? ''))
                <div class="mt-4 rounded-lg border border-slate-200 p-3 text-xs text-slate-500">
                    <p class="mb-1 heading-weight text-slate-600">الشروط والأحكام</p>
                    {{ $config['terms_text'] }}
                </div>
            @endif

            @if ($config['show_signature_line'] ?? false)
                @php $signatureLabelsResolved = $signatureLabels ?? ['إعداد', 'اعتماد']; @endphp
                <div class="mt-10 grid grid-cols-2 gap-6 text-xs text-slate-500">
                    <div>
                        <div class="mb-1 border-b border-slate-300 pb-8"></div>
                        {{ $signatureLabelsResolved[0] }}
                    </div>
                    <div>
                        <div class="mb-1 border-b border-slate-300 pb-8"></div>
                        {{ $signatureLabelsResolved[1] }}
                    </div>
                </div>
            @endif

            @if ($config['show_company_stamp'] ?? false)
                <div class="mt-4 flex justify-end">
                    <div class="flex h-20 w-20 items-center justify-center rounded-full border border-dashed border-slate-300 text-center text-[10px] text-slate-300">ختم الشركة</div>
                </div>
            @endif

            @if ($config['show_footer_text'] && $config['footer_text'])
                <div class="mt-8 border-t border-slate-200 pt-4 text-center text-xs text-slate-500">{{ $config['footer_text'] }}</div>
            @endif
        </div>

        </div>
    </div>
@include('print.partials.print-button')
</body>
</html>
