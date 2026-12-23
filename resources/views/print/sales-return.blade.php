<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $displayTitle = trim((string) ($config['document_title'] ?? '')) ?: $title; @endphp
    <title>{{ $displayTitle }} {{ $summary->docNo }}</title>
    @php
        $fontFamilyName = 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];

        $headingWeightMap = ['normal' => 500, 'semibold' => 600, 'bold' => 800];
        $headingWeight = $headingWeightMap[$config['heading_weight'] ?? 'bold'] ?? 800;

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
        $qrSize = min(60, max(8, (float) ($config['qr_size'] ?? $config['document_qr_size'] ?? 28)));
        $qrPosition = in_array(($config['qr_position'] ?? 'left'), ['left', 'center', 'right'], true)
            ? $config['qr_position']
            : 'left';
        $qrLayoutClass = match ($qrPosition) {
            'right' => 'flex-row',
            'center' => 'flex-col items-center',
            default => 'flex-row-reverse',
        };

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

        $weightUnit = $config['weight_unit'] ?? 'grams';
        $formatWeight = function ($grams) use ($weightUnit) {
            $grams = (float) $grams;
            if ($weightUnit === 'grams_mithqal') {
                return number_format($grams, 2).' جم ('.number_format($grams / 4.25, 2).' مثقال)';
            }

            return number_format($grams, 2).' جم';
        };

        $groupedLines = ($config['group_by_category'] ?? false)
            ? $lines->groupBy(fn ($line) => optional(optional($line->jewelryItem)->category)->name ?: 'أخرى')
            : ['' => $lines];

        $totalsPosition = $config['totals_position'] ?? 'after_table';
        $notesPosition = $config['notes_position'] ?? 'after_table';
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
        .secondary-bg { background-color: var(--secondary-color); }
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
        .page-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .body-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .push-to-bottom {
            margin-top: auto;
        }
        @if ($config['show_watermark'] ?? false)
            .watermark {
                position: absolute;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                pointer-events: none;
                z-index: 0;
            }
            .watermark span {
                font-size: 64px;
                font-weight: 800;
                color: var(--primary-color);
                opacity: 0.06;
                transform: rotate(-30deg);
                white-space: nowrap;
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
                .repeat-header {
                    position: fixed;
                    top: 0;
                    right: 0;
                    left: 0;
                }
                .repeat-footer {
                    position: fixed;
                    bottom: 0;
                    right: 0;
                    left: 0;
                }
                .body-content { padding-top: 100px; padding-bottom: 90px; }
            @endif
        }
    </style>
</head>
<body class="antialiased">
    <div class="print-page">
        @if ($config['show_watermark'] ?? false)
            <div class="watermark"><span>{{ $config['watermark_text'] ?: ($setting->company_name ?: config('app.short_name')) }}</span></div>
        @endif
        <div class="page-content">

        @php ob_start(); @endphp
        {{-- رأس المستند: الشركة --}}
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
                    @if ($config['show_tax_number'] && $setting->commercial_register)
                        <p class="text-xs text-slate-500">السجل التجاري: {{ $setting->commercial_register }}</p>
                    @endif
                </div>
            </div>
            <div class="{{ $titleAlignClass }}">
                <div class="flex items-center gap-2 {{ $titleAlignClass === 'text-right' ? 'justify-start' : 'justify-end' }}">
                    <h1 class="text-xl brand-color heading-weight">{{ $displayTitle }}</h1>
                    @if ($config['show_status_badge'] ?? false)
                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold
                            {{ $summary->status === 'posted' ? 'bg-emerald-50 text-[#16856B]' : ($summary->status === 'canceled' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                            @switch($summary->status)
                                @case('posted') مرحّلة @break
                                @case('canceled') ملغاة @break
                                @default مسودة
                            @endswitch
                        </span>
                    @endif
                </div>
                <p class="mt-1 font-mono text-sm text-slate-600">{{ $summary->docNo }}</p>
                <p class="text-xs text-slate-400">{{ $summary->docDate->format('Y-m-d') }}</p>
            </div>
        </div>
        @php $headerBlock = ob_get_clean(); @endphp

        @php
            ob_start();
            $totalsFontSize = (float) ($config['totals_font_size'] ?? 13);
            $dynamicWeightTotals = $lines
                ->flatMap(fn ($l) => optional($l->jewelryItem)->variantValues ?? collect())
                ->filter(fn ($v) => optional($v->definition)->value_type === 'number')
                ->groupBy(fn ($v) => $v->definition->name)
                ->map(fn ($group) => [
                    'label' => $group->first()->definition->name,
                    'unit' => $group->first()->definition->unit,
                    'sum' => $group->sum(fn ($v) => (float) $v->value),
                ])
                ->values();

            $totalsCells = [];
            if ($config['show_items_count'] ?? false) {
                $totalsCells[] = ['label' => 'عدد القطع', 'value' => (string) $lines->count()];
            }
            if ($config['show_total_weight'] ?? false) {
                $totalsCells[] = ['label' => 'الوزن الإجمالي', 'value' => $formatWeight($lines->sum(fn ($l) => (float) optional($l->jewelryItem)->weight_g))];
            }
            if ($config['show_dynamic_weights_total'] ?? false) {
                foreach ($dynamicWeightTotals as $dw) {
                    $totalsCells[] = ['label' => 'إجمالي '.$dw['label'], 'value' => number_format($dw['sum'], 2).($dw['unit'] ? ' '.$dw['unit'] : '')];
                }
            }
            if ($config['show_subtotal_row']) {
                $totalsCells[] = ['label' => 'المجموع الفرعي', 'value' => number_format($summary->subtotal, 2)];
            }
            if ($config['show_tax_row'] && $summary->taxMode !== null) {
                $totalsCells[] = ['label' => 'الضريبة', 'value' => number_format($summary->tax, 2)];
            }
            foreach ($summary->extraTotals as $extraTotal) {
                $totalsCells[] = $extraTotal;
            }
        @endphp
        {{-- الإجماليات --}}
        <div class="mt-5 flex flex-col gap-3">
            <div class="grid divide-x divide-y divide-slate-200 overflow-hidden rounded-brand border border-slate-200" style="font-size: {{ $totalsFontSize }}px; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));">
                @foreach ($totalsCells as $cell)
                    <div class="bg-slate-50 px-3 py-2.5 text-center">
                        <div class="text-slate-500" style="font-size: 0.8em;">{{ $cell['label'] }}</div>
                        <div class="heading-weight mt-0.5 text-slate-700">{{ $cell['value'] }}</div>
                    </div>
                @endforeach
                <div class="brand-bg px-3 py-2.5 text-center text-white">
                    <div style="font-size: 0.8em;">الإجمالي</div>
                    <div class="heading-weight mt-0.5" style="font-size: 1.15em;">{{ number_format($summary->total, 2) }}</div>
                </div>
            </div>
            @if ($config['show_amount_in_words'] ?? false)
                <p class="text-left text-slate-500" style="font-size: {{ $totalsFontSize * 0.9 }}px;">{{ \App\Support\NumberToArabicWords::amountInWords($summary->total, $setting->currency === 'ر.س' ? 'ريال سعودي' : (string) $setting->currency) }}</p>
            @endif
        </div>
        @php $totalsBlock = ob_get_clean(); @endphp

        @php ob_start(); @endphp
        @if ($config['show_notes'] && $summary->notes)
            <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $summary->notes }}</div>
        @endif
        @php $notesBlock = ob_get_clean(); @endphp

        @php ob_start(); @endphp
        @if (($config['show_terms_text'] ?? false) && ($config['terms_text'] ?? ''))
            <div class="mt-4 rounded-lg border border-slate-200 p-3 text-xs text-slate-500">
                <p class="mb-1 heading-weight text-slate-600">الشروط والأحكام</p>
                {{ $config['terms_text'] }}
            </div>
        @endif

        @if (($config['show_signature_line'] ?? false) || ($config['show_company_stamp'] ?? false))
            <div class="mt-10 grid grid-cols-2 gap-6 text-xs text-slate-500">
                @if ($config['show_signature_line'] ?? false)
                    <div>
                        <div class="mb-1 border-b border-slate-300 pb-8"></div>
                        توقيع البائع
                    </div>
                @endif
                @if ($config['show_signature_line'] ?? false)
                    <div>
                        <div class="mb-1 border-b border-slate-300 pb-8"></div>
                        توقيع المستلم
                    </div>
                @endif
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
        @php $footerExtrasBlock = ob_get_clean(); @endphp

        {{-- الرأس --}}
        <div class="{{ $repeatHeaderFooter ? 'repeat-header' : '' }}">
            {!! $headerBlock !!}
        </div>

        <div class="body-content">
            {{-- بيانات المستند --}}
            <div class="mb-6 flex items-start justify-between gap-4 {{ $qrLayoutClass }}">
                <div class="grid flex-1 grid-cols-2 gap-4 text-sm">
                    @if ($config['show_customer_info'])
                        <div>
                            <p class="text-xs font-bold text-slate-400">الطرف</p>
                            @php
                                $partyNameBaseFontSize = (float) ($config['customer_name_font_size'] ?? 0) > 0 ? (float) $config['customer_name_font_size'] : null;
                                $partyNameLength = mb_strlen((string) $summary->partyName);
                                $partyNameFontSize = $partyNameLength > 26 ? max(9, ($partyNameBaseFontSize ?: 16) * (26 / $partyNameLength)) : $partyNameBaseFontSize;
                            @endphp
                            <p class="heading-weight text-slate-700" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;@if ($partyNameFontSize) font-size: {{ $partyNameFontSize }}px;@endif" title="{{ $summary->partyName }}">{{ $summary->partyName }}</p>
                            @if ($summary->partyPhone)
                                <p class="text-xs text-slate-500">{{ $summary->partyPhone }}</p>
                            @endif
                            @if (($config['show_customer_address'] ?? false) && $summary->partyAddress)
                                <p class="text-xs text-slate-500">{{ $summary->partyAddress }}</p>
                            @endif
                            @if (($config['show_customer_tax_number'] ?? false) && $summary->partyTaxNumber)
                                <p class="text-xs text-slate-500">ر.ض: {{ $summary->partyTaxNumber }}</p>
                            @endif
                            @if (($config['show_customer_commercial_register'] ?? false) && $summary->partyCommercialRegister)
                                <p class="text-xs text-slate-500">س.ت: {{ $summary->partyCommercialRegister }}</p>
                            @endif
                        </div>
                    @endif
                    @if ($config['show_seller_name'] && $summary->sellerName)
                        <div>
                            <p class="text-xs font-bold text-slate-400">البائع</p>
                            <p class="heading-weight text-slate-700">{{ $summary->sellerName }}</p>
                        </div>
                    @endif
                    @if ($config['show_payment_method'] && $summary->paymentMethod !== null)
                        <div>
                            <p class="text-xs font-bold text-slate-400">طريقة الدفع</p>
                            <p class="heading-weight text-slate-700">
                                @switch($summary->paymentMethod)
                                    @case('cash') نقدًا @break
                                    @case('transfer') تحويل بنكي @break
                                    @case('card') شبكة @break
                                    @default {{ $summary->paymentMethod }}
                                @endswitch
                            </p>
                        </div>
                    @endif
                    @if ($config['show_tax_mode_label'] && $summary->taxMode !== null)
                        <div>
                            <p class="text-xs font-bold text-slate-400">نوع الضريبة</p>
                            <p class="heading-weight text-slate-700">
                                @switch($summary->taxMode)
                                    @case('none') بدون ضريبة @break
                                    @case('inclusive') شاملة الضريبة @break
                                    @default غير شاملة الضريبة
                                @endswitch
                            </p>
                        </div>
                    @endif
                </div>
                @if (($config['show_qr_code'] ?? false) && isset($qrDataUri) && $qrDataUri)
                    <img src="{{ $qrDataUri }}" class="shrink-0" style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; object-fit: contain;" alt="QR">
                @endif
            </div>

            {{-- جدول القطع / بطاقات مصورة --}}
            @if (($config['display_mode'] ?? 'table') === 'photo_cards')
                @php $cardsPerRow = min(6, max(3, (int) ($config['cards_per_row'] ?? 3))); @endphp
                @foreach ($groupedLines as $groupName => $groupLines)
                    @if (($config['group_by_category'] ?? false) && $groupName)
                        <p class="mb-2 mt-4 first:mt-0 heading-weight text-slate-500" style="font-size: 0.85em;">{{ $groupName }}</p>
                    @endif
                    <div class="grid gap-3" style="grid-template-columns: repeat({{ $cardsPerRow }}, minmax(0, 1fr));">
                        @foreach ($groupLines as $line)
                            @php
                                $item = $line->jewelryItem;
                                $image = optional($item)->images?->first();
                                $specs = [];
                                if ($config['show_item_code']) {
                                    $specs[] = ['label' => 'الكود', 'value' => optional($item)->item_code];
                                }
                                if ($config['show_category'] && optional(optional($item)->category)->name) {
                                    $specs[] = ['label' => 'التصنيف', 'value' => $item->category->name];
                                }
                                if ($config['show_karat'] ?? true) {
                                    $specs[] = ['label' => 'العيار', 'value' => optional($item)->karat ? optional($item)->karat.' عيار' : null];
                                }
                                if ($config['show_weight'] ?? true) {
                                    $specs[] = ['label' => 'الوزن', 'value' => $formatWeight(optional($item)->weight_g)];
                                }
                                if (($config['show_extra_number'] ?? false) && optional($item)->extra_number) {
                                    $specs[] = ['label' => 'رقم إضافي', 'value' => $item->extra_number];
                                }
                                if (($config['show_model_number'] ?? false) && optional($item)->model_number) {
                                    $specs[] = ['label' => 'الموديل', 'value' => $item->model_number];
                                }
                                $specs = array_values(array_filter($specs, fn ($s) => filled($s['value'])));
                            @endphp
                            <div class="overflow-hidden rounded-brand border border-slate-200">
                                @if ($image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" class="h-32 w-full object-cover">
                                @else
                                    <div class="flex h-32 w-full flex-col items-center justify-center gap-1 bg-slate-100 text-slate-400">
                                        <span style="font-size: 0.75em;">لا يوجد صورة</span>
                                    </div>
                                @endif
                                <div class="border-t border-slate-100 p-2.5">
                                    <p class="truncate text-xs heading-weight text-slate-800">{{ optional($item)->name }}</p>

                                    @if (count($specs))
                                        <div class="mt-2 grid grid-cols-3 gap-x-1.5 gap-y-1.5">
                                            @foreach ($specs as $spec)
                                                <div class="min-w-0">
                                                    <p class="truncate text-slate-400" style="font-size: 0.62em;">{{ $spec['label'] }}</p>
                                                    <p class="truncate heading-weight text-slate-700" style="font-size: 0.7em;">{{ $spec['value'] }}</p>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($config['show_variants'] ?? false)
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach (optional($item)->variantValues ?? collect() as $vv)
                                                @if (optional($vv->definition)->name)
                                                    <span class="rounded bg-slate-100 px-1 py-0.5" style="font-size: 0.65em;">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="brand-bg px-2.5 py-1.5 text-center text-white heading-weight" style="font-size: 0.78em;">
                                    {{ number_format($line->lineTotal, 2) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @else
                <table class="w-full border-collapse" style="font-size: {{ $tableFontSize }}px;">
                    <thead>
                        <tr class="brand-bg text-white" style="height: {{ $tableRowHeight }}px;">
                            @if ($config['show_line_number'] ?? false)
                                <th class="px-3 py-1 text-right">م</th>
                            @endif
                            @if ($config['show_thumbnail'] ?? false)
                                <th class="px-3 py-1 text-right">صورة</th>
                            @endif
                            @if ($config['show_item_code'])
                                <th class="px-3 py-1 text-right">كود القطعة</th>
                            @endif
                            <th class="px-3 py-1 text-right">القطعة</th>
                            @if ($config['show_category'])
                                <th class="px-3 py-1 text-right">الصنف</th>
                            @endif
                            @if ($config['show_variants'] ?? false)
                                <th class="px-3 py-1 text-right">المتغيرات</th>
                            @endif
                            @if ($config['show_extra_number'] ?? false)
                                <th class="px-3 py-1 text-right">الرقم الإضافي</th>
                            @endif
                            @if ($config['show_model_number'] ?? false)
                                <th class="px-3 py-1 text-right">الموديل</th>
                            @endif
                            @if ($config['show_karat'] ?? true)
                                <th class="px-3 py-1 text-right">العيار</th>
                            @endif
                            @if ($config['show_weight'] ?? true)
                                <th class="px-3 py-1 text-right">الوزن</th>
                            @endif
                            <th class="px-3 py-1 text-right">سعر الوحدة</th>
                            <th class="px-3 py-1 text-right">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $lineCounter = 0; @endphp
                        @foreach ($groupedLines as $groupName => $groupLines)
                            @if (($config['group_by_category'] ?? false) && $groupName)
                                <tr>
                                    <td colspan="20" class="bg-slate-50 px-3 py-1.5 heading-weight text-slate-500" style="font-size: 0.85em;">{{ $groupName }}</td>
                                </tr>
                            @endif
                            @foreach ($groupLines as $line)
                                @php $lineCounter++; $item = $line->jewelryItem; $image = optional($item)->images?->first(); @endphp
                                <tr class="{{ $tableRowBorderClass }} {{ $zebraClass }}" style="height: {{ $tableRowHeight }}px;">
                                    @if ($config['show_line_number'] ?? false)
                                        <td class="px-3 py-1">{{ $lineCounter }}</td>
                                    @endif
                                    @if ($config['show_thumbnail'] ?? false)
                                        <td class="px-3 py-1">
                                            @if ($image)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" class="h-8 w-8 rounded object-cover">
                                            @else
                                                <span class="flex h-8 w-8 items-center justify-center rounded bg-slate-50 text-slate-300"><i data-lucide="gem" class="h-3.5 w-3.5"></i></span>
                                            @endif
                                        </td>
                                    @endif
                                    @if ($config['show_item_code'])
                                        <td class="px-3 py-1 font-mono">{{ optional($item)->item_code }}</td>
                                    @endif
                                    <td class="px-3 py-1">{{ optional($item)->name }}</td>
                                    @if ($config['show_category'])
                                        <td class="px-3 py-1 text-slate-500">{{ optional(optional($item)->category)->name }}</td>
                                    @endif
                                    @if ($config['show_variants'] ?? false)
                                        <td class="px-3 py-1">
                                            <div class="flex flex-wrap gap-1">
                                                @forelse (optional($item)->variantValues ?? collect() as $vv)
                                                    @if (optional($vv->definition)->name)
                                                        <span class="rounded bg-slate-100 px-1.5 py-0.5" style="font-size: 0.8em;">{{ $vv->definition->name }}: {{ $vv->value }}{{ $vv->definition->unit ? ' '.$vv->definition->unit : '' }}</span>
                                                    @endif
                                                @empty
                                                    <span class="text-slate-400">—</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    @endif
                                    @if ($config['show_extra_number'] ?? false)
                                        <td class="px-3 py-1">{{ optional($item)->extra_number }}</td>
                                    @endif
                                    @if ($config['show_model_number'] ?? false)
                                        <td class="px-3 py-1">{{ optional($item)->model_number }}</td>
                                    @endif
                                    @if ($config['show_karat'] ?? true)
                                        <td class="px-3 py-1">{{ optional($item)->karat ? optional($item)->karat.' عيار' : '' }}</td>
                                    @endif
                                    @if ($config['show_weight'] ?? true)
                                        <td class="px-3 py-1">{{ $formatWeight(optional($item)->weight_g) }}</td>
                                    @endif
                                    <td class="px-3 py-1">{{ number_format($line->unitPrice, 2) }}</td>
                                    <td class="px-3 py-1 heading-weight">{{ number_format($line->lineTotal, 2) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        @if ($config['show_total_weight_row'] ?? false)
                            <tr class="border-t-2 brand-border">
                                <td colspan="20" class="px-3 py-2 text-left heading-weight text-slate-600" style="font-size: 0.85em;">
                                    إجمالي الوزن: {{ $formatWeight($lines->sum(fn ($l) => (float) optional($l->jewelryItem)->weight_g)) }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @endif

            @if ($totalsPosition === 'after_table') {!! $totalsBlock !!} @endif
            @if ($notesPosition === 'after_table') {!! $notesBlock !!} @endif
            @if ($totalsPosition === 'near_footer' || $notesPosition === 'near_footer')
                <div class="push-to-bottom">
                    @if ($totalsPosition === 'near_footer') {!! $totalsBlock !!} @endif
                    @if ($notesPosition === 'near_footer') {!! $notesBlock !!} @endif
                </div>
            @endif
        </div>

        {{-- الذيل --}}
        <div class="{{ $repeatHeaderFooter ? 'repeat-footer' : '' }}">
            {!! $footerExtrasBlock !!}
        </div>

        </div>
    </div>
@include('print.partials.print-button')
</body>
</html>
