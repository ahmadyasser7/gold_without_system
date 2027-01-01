<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $isQuote = (bool) ($isQuote ?? false);
        // النصوص الثابتة القابلة للتعديل من «تخصيص الطباعة» (الفارغ = الافتراضي).
        $lbl = fn (string $key, string $default) => \App\Support\PrintLabels::get($config, $key, $default);
        $displayTitle = trim((string) ($config['document_title'] ?? '')) ?: ($isQuote ? 'عرض سعر' : 'فاتورة بيع مبسطة');
        // مساحات «وزن بدون مخزون»: ترويسة الشركة تُطبع بدل المساحة المطبوعة مسبقًا (الفروع الأخرى بلا تغيير).
        // قالب «بدون ترويسة (ورق مطبوع)» يعطّل الخيار فتبقى مساحة فاضية فوق كبقية المساحات.
        $noStock = current_workspace_is_no_stock();
        $companyHeader = $noStock && filter_var($config['show_company_header'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $buyerDocument = $noStock
            ? ($document->customer
                ? \App\Support\IdentityTypes::describe($document->customer->identity_type, $document->customer->identity_number)
                : \App\Support\IdentityTypes::describe($document->walk_in_identity_type, $document->walk_in_identity_number))
            : null;
    @endphp
    <title>{{ $displayTitle }} {{ $document->invoice_no }}</title>
    @php
        $fontFamilyName = 'Tajawal';
        $googleFontParam = \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES[$fontFamilyName]
            ?? \App\Http\Controllers\PrintTemplateController::FONT_FAMILIES['Tajawal'];
        $pageWidth = (float) ($config['page_width'] ?? 210);
        $pageHeight = (float) ($config['page_height'] ?? 148);
        $marginTop = (float) ($config['margin_top'] ?? 4);
        $marginRight = (float) ($config['margin_right'] ?? 6);
        $marginBottom = (float) ($config['margin_bottom'] ?? 4);
        $marginLeft = (float) ($config['margin_left'] ?? 6);
        $preprintedTopSpace = (float) ($config['sales_preprinted_top_space'] ?? 24);
        $qrSize = min(60, max(8, (float) ($config['qr_size'] ?? $config['sales_qr_size'] ?? 15)));
        $qrPosition = in_array(($config['qr_position'] ?? 'left'), ['left', 'center', 'right'], true)
            ? $config['qr_position']
            : 'left';
        $invoiceGridColumns = match ($qrPosition) {
            'right' => '52mm minmax(0, 1fr) '.$qrSize.'mm',
            'center' => '52mm '.$qrSize.'mm minmax(0, 1fr)',
            default => $qrSize.'mm minmax(0, 1fr) 52mm',
        };
        $qrGridColumn = match ($qrPosition) { 'right' => 3, 'center' => 2, default => 1 };
        $documentGridColumn = match ($qrPosition) { 'right' => 2, 'center' => 3, default => 2 };
        $buyerGridColumn = match ($qrPosition) { 'right', 'center' => 1, default => 3 };
        $customerTableGap = (float) ($config['sales_customer_table_gap'] ?? 3);
        $tableBodyHeight = (float) ($config['sales_table_body_height'] ?? 40);
        $signatureHeight = (float) ($config['sales_signature_height'] ?? 10);
        $baseFontSize = (float) ($config['base_font_size'] ?? 10);
        $tableFontSize = (float) ($config['sales_content_font_size'] ?? $config['table_font_size'] ?? 9);
        $lineHeight = (float) ($config['line_height'] ?? 1.35);
        $customerNameFontSize = (float) ($config['customer_name_font_size'] ?? 0) > 0 ? (float) $config['customer_name_font_size'] : 13;
        // تصغير حجم خط اسم المشتري تلقائيًا عند طوله ليبقى بسطر واحد ضمن عرض عمود المشتري
        $partyNameLength = mb_strlen((string) $document->partyName());
        $partyNameFontSize = $partyNameLength > 14 ? max(7, $customerNameFontSize * (14 / $partyNameLength)) : $customerNameFontSize;
        $currency = $setting->currency ?: 'ر.س';
        $customer = $document->customer;
        // رمز العميل = رقم حساب العميل المحاسبي (حساب العملاء، وإلا حساب الدائنين)، وإلا رقمه
        $customerCode = $customer
            ? ($customer->accountingAccount?->code ?: ($customer->payableAccountingAccount?->code ?: ($customer->number ?: '—')))
            : '—';
        $buyerNationalAddress = $document->walk_in_has_tax_number
            ? $document->walk_in_national_address
            : (($config['show_customer_address'] ?? false) ? $customer?->address : null);
        $buyerTaxNumber = $document->walk_in_has_tax_number
            ? $document->walk_in_tax_number
            : (($config['show_customer_tax_number'] ?? false) ? $customer?->tax_number : null);
        $buyerCommercialRegister = $document->walk_in_has_tax_number
            ? $document->walk_in_commercial_register
            : (($config['show_customer_commercial_register'] ?? false) ? $customer?->commercial_register : null);
        $invoiceDate = $document->posted_at ?? $document->created_at ?? now();
        $createdByName = $document->createdBy?->name ?: ($document->seller?->name ?: $document->seller_name);
        $exhibitionMargin = round((float) $document->lines->sum(function ($line) {
            if ($line->item_condition !== 'used') return 0;
            $quantity = max((float) ($line->qty ?? 1), 1);
            $margin = (float) $line->unit_price - (float) ($line->jewelryItem?->cost ?? 0);
            return max(0, $margin * $quantity);
        }), 2);
        $commissionTax = round((float) $document->lines
            ->filter(fn ($line) => $line->item_condition === 'used')
            ->sum('line_tax'), 2);
        // فاتورة قطع جديدة فقط: لا هامش مستعمل، فالعمولة = قيمة البيع قبل الضريبة وضريبتها = الضريبة على كامل السعر،
        // وإجمالي الضريبة يساويها (كانت الخانتان تظهران 0.00). الفاتورة المختلطة أو المستعملة تبقى على الهامش وضريبته.
        $onlyNewItems = $document->lines->isNotEmpty() && $document->lines->every(fn ($line) => $line->item_condition !== 'used');
        if ($onlyNewItems) {
            $exhibitionMargin = round((float) $document->subtotal, 2);
            $commissionTax = round((float) $document->tax, 2);
        }
        // عمولة المعرض وضريبتها: مفتاح المصمم «show_commission_rows»، وفي مساحات «الوزن» تظهران فقط إذا كان في الفاتورة قطعة مفردة مستعملة
        // (فاتورة الذهب بالوزن أو القطع الجديدة بلا عمولة: يبقى قبل الضريبة وقيمة الضريبة والإجمالي).
        $showCommissionRows = (bool) ($config['show_commission_rows'] ?? true)
            && (! current_workspace_is_weight() || $document->lines->contains(fn ($line) => $line->line_type !== 'weight_pool' && $line->item_condition === 'used'));
        $paymentLabels = ['cash' => 'كاش', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
        $paymentRows = collect($document->payment_allocations ?? [])
            ->map(fn ($allocation) => [
                'method' => (string) ($allocation['method'] ?? ''),
                'label' => $paymentLabels[$allocation['method'] ?? ''] ?? (string) ($allocation['method'] ?? 'غير محدد'),
                'amount' => (float) ($allocation['amount'] ?? 0),
            ]);
        if ($paymentRows->isEmpty() && filled($document->payment_method)) {
            $paymentRows->push([
                'method' => (string) $document->payment_method,
                'label' => $paymentLabels[$document->payment_method] ?? (string) $document->payment_method,
                'amount' => max(0, (float) $document->total - (float) $document->deposit_applied),
            ]);
        }
        if ((float) $document->deposit_applied > 0) {
            $paymentRows->push(['method' => 'deposit', 'label' => 'عربون حجز', 'amount' => (float) $document->deposit_applied]);
        }
        if ($config['hide_zero_payment_methods'] ?? true) {
            $paymentRows = $paymentRows->filter(fn ($payment) => abs($payment['amount']) >= 0.005);
        }
        // Keep every allocation visible. Two payments that use the same method may
        // belong to different cash/bank accounts and must not collapse into one line.
        $paymentRows = $paymentRows->values();
        $paidTotal = round((float) $paymentRows->sum('amount'), 2);
        $paymentRemaining = max(round((float) $document->total - $paidTotal, 2), 0);
        $isMixedPayment = $paymentRows->count() > 1;
        $formatWeight = static fn ($value) => number_format((float) $value, 2);
        $itemSpecifications = static function ($item) use ($formatWeight): string {
            if (! $item) return '—';

            $parts = collect();
            if ($item->weight_g !== null && $item->weight_g !== '') {
                $parts->push('الوزن '.$formatWeight($item->weight_g).' G');
            }
            if ($item->karat !== null && $item->karat !== '') {
                $parts->push('العيار '.$item->karat);
            }

            collect($item->variantValues ?? [])
                ->filter(fn ($variantValue) => $variantValue->definition && filled($variantValue->value))
                ->sortBy(function ($variantValue) {
                    $definition = $variantValue->definition;
                    return sprintf('%010d|%s', (int) ($definition->sort_order ?? 999999), (string) $definition->name);
                })
                ->each(function ($variantValue) use ($parts) {
                    $definition = $variantValue->definition;
                    $unit = trim((string) ($definition->unit ?? ''));
                    $normalizedUnit = mb_strtolower($unit);
                    if (in_array($normalizedUnit, ['قيراط', 'carat', 'carats', 'ct', 'cts'], true)) {
                        $unit = 'cts';
                    }
                    $parts->push(trim($definition->name.' '.$variantValue->value.($unit !== '' ? ' '.$unit : '')));
                });

            return $parts->isNotEmpty() ? $parts->implode('، ') : '—';
        };

        // الأعمدة المستقلة بدل "مواصفات القطعة": الوزن دائمًا، والعيار إن وُجد على أي قطعة، وعمود لكل متغير يظهر على قطع هذه الفاتورة
        $normalizeUnit = static function ($unit) {
            $unit = trim((string) $unit);
            return in_array(mb_strtolower($unit), ['قيراط', 'carat', 'carats', 'ct', 'cts'], true) ? 'cts' : $unit;
        };
        $invoiceItems = $document->lines->map(fn ($line) => $line->line_type === 'weight_pool' ? null : $line->jewelryItem)->filter();
        $showKaratColumn = ($config['show_karat'] ?? true) && $invoiceItems->contains(fn ($item) => filled($item->karat));
        $showWeightColumn = (bool) ($config['show_weight'] ?? true);
        $variantColumns = $invoiceItems
            ->flatMap(fn ($item) => collect($item->variantValues ?? []))
            ->filter(fn ($variantValue) => $variantValue->definition && filled($variantValue->value))
            ->map(fn ($variantValue) => $variantValue->definition)
            ->unique('id')
            ->sortBy(fn ($definition) => sprintf('%010d|%s', (int) ($definition->sort_order ?? 999999), (string) $definition->name))
            ->values();
        $salesColumns = \App\Support\PrintColumnRegistry::salesLayoutColumns($config, $variantColumns, $invoiceItems->contains(fn ($item) => filled($item->karat)) || ($noStock && $document->lines->contains(fn ($l) => $l->line_type === 'weight_pool' && filled($l->category?->karat))));
        $columnCount = count($salesColumns);
        $salesColumnLabel = static fn (array $col) => (empty($config['_columns_customized']) && $col['key'] === 'item_code' && ! current_workspace_is_weight()) ? 'رقم القطعة' : $col['label'];
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontParam }}&display=swap" rel="stylesheet">
    <style>
        /* الخلفيات والألوان (رأس الجدول الداكن وغيره) تُطبع دائمًا حتى لو أُطفئ «رسومات الخلفية» في نافذة الطباعة */
        *, *::before, *::after { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e5e7eb; color: #000; font-family: '{{ $fontFamilyName }}', 'Tajawal', Tahoma, sans-serif; font-size: {{ $baseFontSize }}px; line-height: {{ $lineHeight }}; }
        .print-sheet { width: {{ $pageWidth }}mm; min-height: {{ $pageHeight }}mm; margin: 14px auto; padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm; background: #fff; box-shadow: 0 4px 18px rgba(15, 23, 42, .16); }
        .preprinted-space { height: {{ $preprintedTopSpace }}mm; position: relative; border: 1px dashed #cbd5e1; background: repeating-linear-gradient(-45deg, #f8fafc, #f8fafc 5px, #fff 5px, #fff 10px); }
        .company-header { height: {{ $preprintedTopSpace }}mm; display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 4mm; padding: 0 2mm; border-bottom: 1.5px solid #000; direction: rtl; }
        .company-header .ch-ar { text-align: right; } .company-header .ch-en { text-align: left; direction: ltr; }
        .company-header .ch-name { font-size: 13px; font-weight: 800; line-height: 1.3; } .company-header .ch-line { font-size: 8.5px; line-height: 1.45; color: #111; }
        .company-header .ch-logo { max-height: calc({{ $preprintedTopSpace }}mm - 4mm); max-width: 32mm; object-fit: contain; }
        .preprinted-space span { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 9px; font-weight: 700; }
        .invoice-information { display: grid; grid-template-columns: {{ $invoiceGridColumns }}; column-gap: 3mm; align-items: center; min-height: {{ $qrSize }}mm; padding: 1.5mm 2mm {{ $customerTableGap }}mm; direction: ltr; }
        .invoice-information > * { direction: rtl; }
        .qr-panel { grid-column: {{ $qrGridColumn }}; width: {{ $qrSize }}mm; display: flex; align-items: center; justify-content: center; padding: 0; }
        .qr-panel img { width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; object-fit: contain; }
        .document-panel, .buyer-panel { display: flex; flex-direction: column; justify-content: center; padding: 1mm 0; }
        .document-panel { grid-column: {{ $documentGridColumn }}; grid-row: 1; min-width: 0; text-align: center; }
        .buyer-panel { grid-column: {{ $buyerGridColumn }}; grid-row: 1; width: 52mm; }
        .invoice-title { margin: 0 0 1mm; font-size: 14px; font-weight: 800; text-decoration: underline; text-underline-offset: 2px; }
        .draft-badge { display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1mm; padding: .5mm 3mm; border: 1px solid #92400e; border-radius: 999px; color: #92400e; font-size: 9px; font-weight: 800; line-height: 1.2; }
        .fact-row { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 2mm; align-items: center; min-height: 5mm; text-align: right; }
        .fact-label { font-weight: 800; white-space: nowrap; }
        .fact-value { min-width: 0; font-weight: 600; }
        .fact-value.party-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .buyer-panel .fact-value { direction: ltr; text-align: right; }
        .invoice-number-row { display: flex; align-items: center; justify-content: center; gap: 3mm; min-height: 5mm; }
        .invoice-number { direction: ltr; font-weight: 800; }
        table { width: 100%; border-collapse: collapse; }
        .items-table { table-layout: fixed; font-size: {{ $tableFontSize }}px; }
        .items-table { border-bottom: 1px solid #000; }
        .items-table th, .items-table td { padding: 1mm 1.2mm; vertical-align: top; }
        .items-table th { border: 1px solid #000; }
        .items-table td { border-top: 0; border-right: 1px solid #000; border-bottom: 0; border-left: 1px solid #000; }
        .items-table th { height: 7mm; padding: .7mm 1mm; text-align: center; vertical-align: middle; font-weight: 800; white-space: nowrap; }
        .items-table tbody { height: {{ $tableBodyHeight }}mm; }
        .items-table .line-row { height: {{ max((float) ($config['table_row_height'] ?? 24), 18) }}px; }
        .items-table .filler-row { height: 100%; }
        .items-table .filler-row td { border-top: 0; }
        .number-cell { direction: ltr; text-align: right; font-weight: 700; }
        .variant-cell { direction: ltr; text-align: center; font-weight: 700; }
        .customer-code-cell { direction: ltr; text-align: center; font-weight: 700; }
        .money-cell { direction: ltr; text-align: left; font-weight: 800; }
        .description-cell { text-align: right; }
        .items-table th.variant-head { white-space: normal; line-height: 1.15; }
        .unit-note { display: block; font-weight: 500; font-size: .8em; }
        .specifications-cell { direction: rtl; text-align: right; line-height: 1.65; overflow-wrap: anywhere; }
        .muted-detail { display: block; margin-top: .4mm; font-size: .9em; font-weight: 500; }
        .invoice-summary { position: relative; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-template-rows: repeat(3, auto); direction: ltr; margin-top: -1px; border: 1px solid #000; font-size: {{ max($tableFontSize, 9) }}px; }
        .invoice-summary::after { content: ''; position: absolute; top: 0; bottom: 0; left: 12%; border-left: 1px solid #000; pointer-events: none; }
        .summary-item { min-height: 7mm; display: flex; align-items: center; gap: 2mm; padding: .8mm 2mm; direction: rtl; text-align: right; }
        .summary-item strong { white-space: nowrap; }
        .summary-value { direction: ltr; font-weight: 800; white-space: nowrap; }
        .summary-words { grid-column: 2 / 4; grid-row: 1; }
        .summary-words span { font-weight: 700; }
        .summary-before-tax { grid-column: 1; grid-row: 1; }
        .summary-margin { grid-column: 3; grid-row: 2; }
        .summary-commission-tax { grid-column: 2; grid-row: 2; }
        /* الإجمالي بعد الضريبة ثم مبلغ الضريبة بعده (طلب جناء) */
        .summary-grand-total { grid-column: 1; grid-row: 2; min-height: 8mm; font-size: 1.08em; }
        .summary-total-tax { grid-column: 1; grid-row: 3; }
        /* بدون عمولة: الإجماليات الثلاثة عمود واحد، والمبلغ كتابةً على اليمين يشغل الصفين العلويين */
        .invoice-summary.no-commission .summary-words { grid-row: 1 / 3; align-self: stretch; }
        .invoice-summary.has-gross-weight.no-commission .summary-words { grid-row: 1; }
        .summary-gross-weight { grid-column: 2 / 4; grid-row: 2; }
        .payment-details { grid-column: 2 / 4; grid-row: 3; align-self: stretch; display: flex; flex-wrap: wrap; align-items: center; gap: 1mm 4mm; direction: rtl; padding: 1mm 2mm; }
        .payment-title { font-weight: 800; white-space: nowrap; }
        .payment-line { display: inline-flex; align-items: center; gap: 1.5mm; white-space: nowrap; }
        .payment-line .payment-amount { direction: ltr; font-weight: 800; }
        .payment-total { padding-right: 3mm; font-weight: 700; }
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
        @if ($companyHeader)
            <header class="company-header" aria-label="بيانات الشركة">
                <div class="ch-ar">
                    @if ($setting->company_name)<div class="ch-name">{{ $setting->company_name }}</div>@endif
                    @if ($setting->company_address)<div class="ch-line">{{ $setting->company_address }}</div>@endif
                    @if ($setting->tax_number)<div class="ch-line">الرقم الضريبي: <span dir="ltr">{{ $setting->tax_number }}</span></div>@endif
                    @if ($setting->commercial_register)<div class="ch-line">السجل التجاري: <span dir="ltr">{{ $setting->commercial_register }}</span></div>@endif
                </div>
                <div>@if (($config['show_logo'] ?? false) && $setting->company_logo)<img class="ch-logo" src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" alt="">@endif</div>
                <div class="ch-en">
                    @if ($setting->company_name_en)<div class="ch-name">{{ $setting->company_name_en }}</div>@endif
                    @if ($setting->company_address_en)<div class="ch-line">{{ $setting->company_address_en }}</div>@endif
                    @if ($setting->tax_number)<div class="ch-line">VAT: {{ $setting->tax_number }}</div>@endif
                    @if ($setting->commercial_register)<div class="ch-line">C.R: {{ $setting->commercial_register }}</div>@endif
                </div>
            </header>
        @else
            <div class="preprinted-space"><span>مساحة الشعار والعنوان المطبوعين مسبقًا — لا تُطبع</span></div>
        @endif

        <section class="invoice-information" aria-label="بيانات الفاتورة والمشتري">
            <div class="qr-panel">
                @if (($config['show_qr_code'] ?? true) && $qrDataUri)
                    <img src="{{ $qrDataUri }}" alt="باركود ZATCA">
                @endif
            </div>
            <div class="document-panel">
                <h1 class="invoice-title">{{ $displayTitle }}</h1>
                @if ($document->status === 'draft')
                    <div><span class="draft-badge">مسودة</span></div>
                @endif
                <div class="invoice-number-row"><span class="fact-label">{{ trim((string) ($config['document_number_label'] ?? '')) ?: ($isQuote ? 'رقم السند' : 'رقم الفاتورة') }}</span><span class="invoice-number">{{ $document->invoice_no }}</span></div>
            </div>
            <div class="buyer-panel">
                <div class="fact-row"><span class="fact-label">التاريخ</span><span class="fact-value" dir="ltr">{{ $invoiceDate->format('Y/m/d') }}</span></div>
                <div class="fact-row"><span class="fact-label">اسم المشتري</span><span class="fact-value party-name" style="font-size: {{ $partyNameFontSize }}px;" title="{{ $document->partyName() }}">{{ $document->partyName() }}</span></div>
                @if ($customer?->phone || $document->walk_in_phone)
                    <div class="fact-row"><span class="fact-label">الجوال</span><span class="fact-value" dir="ltr">{{ $customer?->phone ?: $document->walk_in_phone }}</span></div>
                @endif
                @if ($buyerDocument)
                    <div class="fact-row"><span class="fact-label">الوثيقة</span><span class="fact-value">{{ $buyerDocument }}</span></div>
                @endif
                @if ($buyerTaxNumber)
                    <div class="fact-row"><span class="fact-label">الرقم الضريبي</span><span class="fact-value" dir="ltr">{{ $buyerTaxNumber }}</span></div>
                @endif
                @if ($buyerCommercialRegister)
                    <div class="fact-row"><span class="fact-label">السجل التجاري</span><span class="fact-value" dir="ltr">{{ $buyerCommercialRegister }}</span></div>
                @endif
                @if ($buyerNationalAddress)
                    <div class="fact-row"><span class="fact-label">العنوان الوطني</span><span class="fact-value">{{ $buyerNationalAddress }}</span></div>
                @endif
            </div>
        </section>

        <table class="items-table" aria-label="بيانات القطع">
            <colgroup>
                @foreach ($salesColumns as $col)<col style="width: {{ $col['width'] }}%">@endforeach
            </colgroup>
            <thead><tr>
                @foreach ($salesColumns as $col)
                    <th{!! $col['key'] === 'variant' ? ' class="variant-head"' : '' !!}>{{ $salesColumnLabel($col) }}@if ($col['key'] === 'variant' && $normalizeUnit($col['definition']->unit) !== '')<span class="unit-note">({{ $normalizeUnit($col['definition']->unit) }})</span>@endif</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($document->lines as $line)
                    @php
                        $item = $line->jewelryItem;
                        $isWeightLine = $line->line_type === 'weight_pool';
                    @endphp
                    <tr class="line-row">
                        @foreach ($salesColumns as $col)
                            @php
                                // الوزن بدون مخزون: سعر الجرام والقيمة في السطر قبل الضريبة (الضريبة تظهر في الإجماليات أسفل الفاتورة)
                                $lineNet = (float) $line->line_total - (($line->tax_mode ?? null) === 'exclusive' ? 0.0 : (float) $line->line_tax);
                                $cell = match ($col['key']) {
                                    'item_code' => $isWeightLine ? ($line->category?->karat ?: 'وزن') : ($item?->item_code ?: '—'),
                                    'description' => $isWeightLine ? (filled($line->description) ? $line->description : ($line->category?->name ?: 'ذهب بالوزن')) : ($item?->name ?: ($item?->category?->name ?: 'قطعة مجوهرات')),
                                    'stones_weight' => (float) ($line->stones_weight_g ?? 0) > 0 ? $formatWeight($line->stones_weight_g) : '—',
                                    'weight' => $isWeightLine ? $formatWeight($line->weight_g) : (filled($item?->weight_g) ? $formatWeight($item->weight_g) : '—'),
                                    'karat' => $isWeightLine ? ($noStock ? ($line->category?->karat ?: '—') : '') : ($item?->karat ?: '—'),
                                    'variant' => (function () use ($isWeightLine, $item, $col) { $v = $isWeightLine ? null : collect($item?->variantValues ?? [])->firstWhere('variant_definition_id', $col['definition']->id); return $v && filled($v->value) ? $v->value : '—'; })(),
                                    'customer_code' => $customerCode,
                                    'category' => $isWeightLine ? ($line->category?->name ?: '—') : ($item?->category?->name ?: '—'),
                                    'qty' => $isWeightLine ? '1' : '1',
                                    'unit_price' => number_format((float) $line->unit_price, 2),
                                    'gold_price' => ($noStock ?? false)
                                        ? ((float) ($isWeightLine ? $line->weight_g : $item?->weight_g) > 0 ? number_format($lineNet / (float) ($isWeightLine ? $line->weight_g : $item?->weight_g), 2) : '—')
                                        : (filled($line->gold_price_per_gram) ? number_format((float) $line->gold_price_per_gram, 2) : '—'),
                                    'making_fee' => filled($line->manufacturing_fee) ? number_format((float) $line->manufacturing_fee, 2) : '—',
                                    'line_tax' => number_format((float) $line->line_tax, 2),
                                    default => number_format(($noStock ?? false) ? $lineNet : (float) $line->line_total, 2),
                                };
                                $cellClass = match ($col['key']) {
                                    'description', 'category' => 'description-cell',
                                    'variant' => 'variant-cell',
                                    'customer_code', 'qty' => 'customer-code-cell',
                                    'stones_weight' => 'number-cell',
                                    'total', 'unit_price', 'gold_price', 'making_fee', 'line_tax' => 'money-cell',
                                    default => 'number-cell',
                                };
                            @endphp
                            <td class="{{ $cellClass }}"{!! ! empty($config['_columns_customized']) ? ' style="text-align: '.($col['align'] === 'left' ? 'left' : ($col['align'] === 'center' ? 'center' : 'right')).'"' : '' !!}>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="filler-row"><td>&nbsp;</td>@for ($i = 1; $i < $columnCount; $i++)<td></td>@endfor</tr>
            </tbody>
        </table>

        @php
            $showGrossWeight = $noStock && ! $showCommissionRows;
            $grossWeight = $document->lines->sum(fn ($l) => (float) ($l->line_type === 'weight_pool' ? $l->weight_g : $l->jewelryItem?->weight_g));
        @endphp
        <section class="invoice-summary{{ $showCommissionRows ? '' : ' no-commission' }}{{ $showGrossWeight ? ' has-gross-weight' : '' }}" aria-label="إجماليات الفاتورة">
            <div class="summary-item summary-words">
                <strong>{{ $lbl('total_words', $isQuote ? 'إجمالي العرض' : 'إجمالي الفاتورة') }}: فقط</strong>
                <span>{{ \App\Support\NumberToArabicWords::amountInWords((float) $document->total, $currency === 'ر.س' ? 'ريال سعودي' : (string) $currency) }}</span>
            </div>
            @if ($showGrossWeight)
                <div class="summary-item summary-gross-weight">
                    <strong>{{ $lbl('gross_weight', 'إجمالي الوزن القائم') }}:</strong>
                    <span class="summary-value">{{ number_format($grossWeight, 3) }} جم</span>
                </div>
            @endif
            <div class="summary-item summary-before-tax">
                <strong>{{ $lbl('before_tax', 'الإجمالي قبل الضريبة') }}</strong>
                <span class="summary-value">{{ number_format((float) $document->subtotal, 2) }}</span>
            </div>

            @if ($showCommissionRows)
                <div class="summary-item summary-margin">
                    <strong>{{ $lbl('exhibition_commission', 'عمولة المعرض') }}</strong>
                    <span class="summary-value">{{ number_format($exhibitionMargin, 2) }}</span>
                </div>
                <div class="summary-item summary-commission-tax">
                    <strong>{{ $lbl('commission_tax', 'ضريبة العمولة') }}</strong>
                    <span class="summary-value">{{ number_format($commissionTax, 2) }}</span>
                </div>
            @endif
            <div class="summary-item summary-total-tax">
                <strong>{{ $lbl('total_tax', 'إجمالي الضريبة') }}</strong>
                <span class="summary-value">{{ number_format((float) $document->tax, 2) }}</span>
            </div>

            <div class="summary-item summary-grand-total">
                <strong>{{ $lbl('grand_total', 'الإجمالي بعد الضريبة') }}</strong>
                <span class="summary-value">{{ number_format((float) $document->total, 2) }}</span>
            </div>
            @if (($config['show_payment_method'] ?? true) && $paymentRows->isNotEmpty())
                <div class="payment-details" aria-label="طريقة الدفع">
                    <span class="payment-title">{{ $lbl('payment_method', 'طريقة الدفع') }}: {{ $isMixedPayment ? $lbl('payment_mixed', 'مختلط') : $paymentRows->first()['label'] }}</span>
                    @if (($config['show_payment_breakdown'] ?? true) && $isMixedPayment)
                        @foreach ($paymentRows as $payment)
                            <span class="payment-line"><span>{{ $payment['label'] }}</span><span class="payment-amount">{{ number_format($payment['amount'], 2) }}</span></span>
                        @endforeach
                    @endif
                    @if ($config['show_payment_total'] ?? true)
                        <span class="payment-line payment-total"><span>{{ $lbl('paid', 'المدفوع') }}</span><span class="payment-amount">{{ number_format($paidTotal, 2) }}</span></span>
                    @endif
                    @if (($config['show_payment_remaining'] ?? true) && $paymentRemaining > 0)
                        <span class="payment-line"><span>{{ $lbl('remaining', 'المتبقي') }}</span><span class="payment-amount">{{ number_format($paymentRemaining, 2) }}</span></span>
                    @endif
                </div>
            @endif
        </section>

        @if (($config['show_notes'] ?? true) && $document->notes)
            <div class="notes"><strong>{{ $lbl('notes', 'ملاحظات') }}:</strong> {{ $document->notes }}</div>
        @endif
        <footer class="after-table">
            <div class="signature-box"><strong>{{ $lbl('signature', 'التوقيع') }}:</strong><span class="signature-line"></span></div>
            <div class="created-by-box"><strong>{{ $lbl('created_by', 'بواسطة') }}:</strong><span class="signature-line">{{ $createdByName ?: '—' }}</span></div>
        </footer>
    </main>
@include('print.partials.print-button')
</body>
</html>
