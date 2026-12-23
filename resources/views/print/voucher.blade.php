<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $fontFamilyName = $config['voucher_font_family'] ?? 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];
        $pageWidth = (float) ($config['voucher_page_width'] ?? 210);
        $pageHeight = (float) ($config['voucher_page_height'] ?? 148);
        $marginTop = (float) ($config['margin_top'] ?? 14);
        $marginRight = (float) ($config['margin_right'] ?? 14);
        $marginBottom = (float) ($config['margin_bottom'] ?? 14);
        $marginLeft = (float) ($config['margin_left'] ?? 14);
        $preprintedTopSpace = max(0, (float) ($config['voucher_preprinted_top_space'] ?? 42));
        $isReceipt = $voucherType === 'receipt';
        $isCustomerPayout = str_contains($title, 'العميل');
        $referenceTitle = $isReceipt ? 'سند قبض نقدي' : ($isCustomerPayout ? 'سند صرف العميل' : 'سند صرف نقدي');
        $displayTitle = trim((string) ($config['document_title'] ?? '')) ?: $referenceTitle;
        $partyLabelEn = $isReceipt ? 'Received From:' : 'Paid To:';
        $currency = $setting->currency ?: 'ر.س';
        $signatureLabels = ['المستلم', 'المحاسب', 'أمين الصندوق', 'المدير'];
        $formattedDate = \Illuminate\Support\Carbon::parse($docDate)->format('d/m/Y');
        $amountWordsText = trim((string) $amountInWords);
        $isDraft = in_array(trim((string) $status), ['draft', 'مسودة'], true);
        $notesSource = trim((string) ($notes ?? ''));
        $notesMaxChars = max(20, min(100, (int) ($config['voucher_notes_max_chars'] ?? 100)));
        $notesWasTrimmed = mb_strlen($notesSource) > $notesMaxChars;
        $notesText = $notesWasTrimmed
            ? mb_substr($notesSource, 0, $notesMaxChars - 1).'…'
            : $notesSource;
        $notesLength = mb_strlen($notesText);
        $partyNameBaseFontSize = (float) ($config['customer_name_font_size'] ?? 0) > 0 ? (float) $config['customer_name_font_size'] : 13;
        // تصغير حجم خط اسم الطرف تلقائيًا عند طوله ليبقى بسطر واحد (بحد أدنى قريب من حجم الخط الأساسي)
        $partyNameLength = mb_strlen((string) ($partyName ?: ''));
        $partyNameFontSize = $partyNameLength > 30 ? max(11, $partyNameBaseFontSize * (30 / $partyNameLength)) : $partyNameBaseFontSize;
        $notesFontSize = match (true) {
            $notesLength > 80 => 8.5,
            $notesLength > 55 => 9.5,
            $notesLength > 35 => 10.5,
            default => 12,
        };
        if ($amountWordsText !== '' && ! str_ends_with($amountWordsText, 'لا غير')) {
            $amountWordsText .= ' فقط لا غير';
        }
    @endphp
    <title>{{ $displayTitle }} {{ $docNo }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    <style>
        /* الخلفيات والألوان (رأس الجدول الداكن وغيره) تُطبع دائمًا حتى لو أُطفئ «رسومات الخلفية» في نافذة الطباعة */
        *, *::before, *::after { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e5e7eb;
            color: #111;
            font-family: '{{ $fontFamilyName }}', 'Tajawal', Tahoma, sans-serif;
            font-size: {{ (float) ($config['base_font_size'] ?? 13) }}px;
        }
        .print-page {
            width: {{ $pageWidth }}mm;
            min-height: {{ $pageHeight }}mm;
            margin: 16px auto;
            padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
            background: #fff;
            box-shadow: 0 5px 22px rgba(15, 23, 42, .14);
        }
        .preprinted-header-space {
            height: {{ $preprintedTopSpace }}mm;
            border: 1px dashed #b8c0cc;
            color: #7c8798;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 11px;
            background: repeating-linear-gradient(-45deg, #fff, #fff 8px, #f8fafc 8px, #f8fafc 16px);
        }
        .voucher-form {
            min-height: calc({{ $pageHeight - $marginTop - $marginBottom - $preprintedTopSpace }}mm - 2px);
            display: flex;
            flex-direction: column;
            padding-top: 3mm;
        }
        .voucher-heading-row {
            display: grid;
            grid-template-columns: 1fr 1.35fr 1fr;
            align-items: end;
            gap: 6mm;
            margin-bottom: 3mm;
        }
        .voucher-title {
            grid-column: 2;
            margin: 0;
            padding-bottom: 0;
            border-bottom: 0;
            text-align: center;
            font-size: 17px;
            font-weight: 800;
            white-space: nowrap;
        }
        .number-block {
            grid-column: 3;
            grid-row: 1;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 1mm 3mm;
            align-items: center;
            font-size: 12px;
        }
        .number-block .label { font-weight: 700; }
        .number-block .value {
            min-width: 27mm;
            padding: 0 2mm;
            border-bottom: 0;
            direction: ltr;
            text-align: center;
            font-family: monospace;
            font-weight: 700;
        }
        .amount-box {
            grid-column: 1;
            grid-row: 1;
            border: 1.5px solid #111;
            text-align: center;
            direction: ltr;
            font-weight: 800;
        }
        .amount-box .currency-label {
            display: block;
            padding: .5mm 3mm;
            border-bottom: 1px solid #111;
            direction: rtl;
            font-size: 11px;
            letter-spacing: .18em;
        }
        .amount-box .amount-value { padding: 1mm 3mm; font-size: 14px; }
        .form-lines { display: flex; flex-direction: column; gap: 1.5mm; }
        .form-line {
            display: grid;
            grid-template-columns: max-content 1fr;
            align-items: end;
            gap: 3mm;
            min-height: 6mm;
        }
        .form-line .line-label { font-size: 11px; font-weight: 700; white-space: nowrap; }
        .form-line .line-value {
            min-height: 5.5mm;
            padding: 0 3mm .75mm;
            border-bottom: 1px solid #111;
            font-size: 12px;
            font-weight: 600;
        }
        .form-line.bilingual-line {
            grid-template-columns: max-content minmax(0, 1fr) max-content;
            direction: ltr;
        }
        .bilingual-line .line-label-en {
            direction: ltr;
            text-align: left;
            font-family: inherit;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }
        .bilingual-line .line-label-ar {
            direction: rtl;
            text-align: right;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .bilingual-line .line-value { direction: rtl; text-align: center; }
        .form-line.date-line {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: rtl;
        }
        .date-line .date-pair {
            display: inline-flex;
            align-items: center;
            gap: 2mm;
            border: 0;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .date-line .date-pair-en {
            direction: ltr;
            font-family: inherit;
        }
        .date-line .date-value { direction: ltr; }
        .form-line.amount-words .line-value { font-size: 11px; text-align: center; }
        .form-line.purpose-line { align-items: start; }
        .form-line.purpose-line .line-label-en,
        .form-line.purpose-line .line-label-ar { padding-top: 1mm; }
        .form-line.purpose-line .line-value {
            min-height: 10mm;
            max-height: 10mm;
            padding-top: .5mm;
            padding-bottom: .5mm;
            line-height: 1.35;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
            overflow: hidden;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }
        .additional-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10mm;
            margin-top: 2mm;
        }
        .additional-row.has-draft-status {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 5mm;
        }
        .small-line {
            display: grid;
            grid-template-columns: max-content minmax(0, 1fr) max-content;
            gap: 2mm;
            align-items: end;
            direction: ltr;
            font-size: 11px;
        }
        .small-line .label-en { direction: ltr; font-family: inherit; font-size: 9px; font-weight: 700; }
        .small-line .label-ar { direction: rtl; font-size: 10px; font-weight: 700; }
        .small-line .value {
            padding: 0 2mm 1mm;
            border-bottom: 1px solid #111;
            unicode-bidi: plaintext;
            text-align: center;
            font-weight: 600;
        }
        .signatures {
            margin-top: auto;
            padding-top: 2mm;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 7mm;
        }
        .signature { text-align: center; font-size: 11px; font-weight: 700; }
        .signature-line { height: 7mm; border-bottom: 1px solid #111; margin-bottom: 1mm; }
        @media print {
            body { background: #fff; }
            .print-page {
                width: auto;
                min-height: calc({{ $pageHeight }}mm - {{ $marginTop + $marginBottom }}mm);
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .preprinted-header-space {
                height: {{ $preprintedTopSpace }}mm;
                border: 0;
                color: transparent;
                background: transparent;
            }
            @page {
                size: {{ \App\Support\PrintDocumentTypes::cssPageSize($pageWidth, $pageHeight) }};
                margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
            }
        }
    </style>
</head>
<body>
    <div class="print-page">
        <div class="preprinted-header-space">مساحة محجوزة للشعار والعنوان وباركود التواصل الموجودة مسبقًا على الورقة</div>

        <main class="voucher-form reference-paper-layout layout-preprinted">
            <header class="voucher-heading-row">
                <div class="amount-box">
                    <span class="currency-label">{{ $currency }}</span>
                    <div class="amount-value">{{ number_format((float) $amount, 2, '.', ',') }}</div>
                </div>

                <h1 class="voucher-title no-underline">{{ $displayTitle }}</h1>

                <div class="number-block">
                    <span class="label">رقم السند</span>
                    <span class="value no-underline" dir="ltr">{{ $docNo }}</span>
                </div>
            </header>

            <section class="form-lines">
                <div class="form-line date-line no-underline">
                    <span class="date-pair date-pair-ar">
                        <span>تاريخ:</span>
                        <span class="date-value">{{ $formattedDate }}</span>
                    </span>
                    <span class="date-pair date-pair-en">
                        <span>Date:</span>
                        <span class="date-value">{{ $formattedDate }}</span>
                    </span>
                </div>

                @if ($config['voucher_show_counter_account'] ?? true)
                    <div class="form-line bilingual-line">
                        <span class="line-label-en">To Account:</span>
                        <span class="line-value">{{ $counterAccount ?: '—' }}</span>
                        <span class="line-label-ar">إلى حساب:</span>
                    </div>
                @endif

                @if ($config['voucher_show_cash_account'] ?? true)
                    <div class="form-line bilingual-line">
                        <span class="line-label-en">Cash Account:</span>
                        <span class="line-value">{{ $cashAccount ?: '—' }}</span>
                        <span class="line-label-ar">الصندوق:</span>
                    </div>
                @endif

                @if ($config['voucher_show_party'] ?? true)
                    <div class="form-line bilingual-line">
                        <span class="line-label-en">{{ $partyLabelEn }}</span>
                        <span class="line-value" style="font-size: {{ $partyNameFontSize }}px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $partyName ?: '—' }}">{{ $partyName ?: '—' }}</span>
                        <span class="line-label-ar">{{ $partyLabel }}:</span>
                    </div>
                @endif

                @if (($config['voucher_show_amount_in_words'] ?? true) && $amountInWords)
                    <div class="form-line bilingual-line amount-words">
                        <span class="line-label-en">Amount in Words:</span>
                        <span class="line-value">{{ $amountWordsText }}</span>
                        <span class="line-label-ar">مبلغ وقدره:</span>
                    </div>
                @endif

                @if ($config['voucher_show_purpose'] ?? true)
                    <div class="form-line bilingual-line purpose-line">
                        <span class="line-label-en">For:</span>
                        <span class="line-value" style="font-size: {{ $notesFontSize }}px">{{ $notesText ?: '—' }}</span>
                        <span class="line-label-ar">وذلك مقابل:</span>
                    </div>
                @endif

                @if (isset($linkedItems) && $linkedItems->isNotEmpty())
                    <div class="form-line bilingual-line purpose-line" data-testid="print-linked-items">
                        <span class="line-label-en">Items:</span>
                        <span class="line-value" style="font-size: 8.5px">{{ $linkedItems->map(fn ($i) => $i['code'].' ('.number_format($i['amount'], 2).')')->implode('، ') }}</span>
                        <span class="line-label-ar">القطع المسددة:</span>
                    </div>
                @endif
            </section>

            <div class="additional-row {{ $isDraft ? 'has-draft-status' : '' }}">
                @if ($config['voucher_show_method'] ?? true)
                    <div class="small-line">
                        <span class="label-en">Payment Method:</span>
                        <span class="value">{{ $method ?: '—' }}</span>
                        <span class="label-ar">طريقة الدفع:</span>
                    </div>
                @endif
                @if ($isDraft && ($config['voucher_show_status'] ?? true))
                    <div class="small-line draft-status-line">
                        <span class="label-en">Status:</span>
                        <span class="value">مسودة</span>
                        <span class="label-ar">حالة السند:</span>
                    </div>
                @endif
                @if (($config['voucher_show_reference'] ?? true) && $reference && $reference !== '—')
                    <div class="small-line">
                        <span class="label-en">Reference:</span>
                        <span class="value">{{ $reference }}</span>
                        <span class="label-ar">المرجع:</span>
                    </div>
                @endif
            </div>

            <footer class="signatures">
                @foreach ($signatureLabels as $label)
                    <div class="signature">
                        <div class="signature-line"></div>
                        {{ $label }}
                    </div>
                @endforeach
            </footer>
        </main>
    </div>
@include('print.partials.print-button')
</body>
</html>
