@extends('layouts.app')

@section('title', $printTemplate ? 'تعديل تصميم الطباعة' : 'تصميم طباعة جديد')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';

    $checkbox = function ($key, $label) use ($config) {
        $checked = $config[$key] ?? false;
        return '<label class="group flex min-h-[58px] cursor-pointer items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 transition hover:border-[#A8B0BB] hover:bg-slate-50/70">'
            .'<span class="min-w-0 text-[13px] font-bold leading-5 text-slate-700">'.$label.'</span>'
            .'<span class="relative inline-flex shrink-0 items-center"><input type="hidden" name="config['.$key.']" value="0">'
            .'<input type="checkbox" name="config['.$key.']" value="1" data-preview-field '.($checked ? 'checked' : '').' class="peer sr-only">'
            .'<span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-[#7F1D2D] peer-focus:ring-4 peer-focus:ring-[#A8B0BB]/25"></span>'
            .'<span class="pointer-events-none absolute right-1 h-4 w-4 rounded-full bg-white shadow-sm transition peer-checked:translate-x-[-20px]"></span></span>'
            .'</label>';
    };

    $selectField = function ($key, $label, $options) use ($config) {
        $current = (string) ($config[$key] ?? '');
        $optionList = collect($options)->map(fn ($optionLabel, $value) => ['id' => (string) $value, 'label' => $optionLabel])->values()->all();

        return view('components.search-select', [
            'name' => 'config['.$key.']',
            'label' => $label,
            'options' => $optionList,
            'selected' => $current,
            'placeholder' => 'اختر...',
            'searchPlaceholder' => 'ابحث...',
        ])->render();
    };

    $numberField = function ($key, $label, $step = 1, $min = null, $max = null) use ($config, $field) {
        $value = e($config[$key] ?? 0);
        $minAttr = $min !== null ? 'min="'.$min.'"' : '';
        $maxAttr = $max !== null ? 'max="'.$max.'"' : '';

        return '<div><label class="mb-1.5 block text-xs font-semibold text-slate-600">'.$label.'</label>'
            .'<input type="number" step="'.$step.'" '.$minAttr.' '.$maxAttr.' name="config['.$key.']" data-preview-field value="'.$value.'" class="'.$field.'"></div>';
    };

    $colorField = function ($key, $label) use ($config) {
        return '<div><label class="mb-1.5 block text-xs font-semibold text-slate-600">'.$label.'</label>'
            .'<input type="color" name="config['.$key.']" data-preview-field value="'.e($config[$key] ?? '#000000').'" class="h-10 w-full rounded-xl border border-slate-200"></div>';
    };

    // 'report'-kind الأنواع تُعرض عبر print.report، اللي ما يقرأ حقول جدول القطع/بيانات
    // الفاتورة (خاصة بالمستندات ذات أسطر القطع عبر print.document) — نخفيها هنا عشان
    // ما نعرض للمستخدم خيارات ميتة بدون أي أثر على الطباعة الفعلية.
    $isReport = \App\Support\PrintDocumentTypes::isReport($type);
    $isVoucher = \App\Support\PrintDocumentTypes::isVoucher($type);
    $isSalesInvoice = \App\Support\PrintDocumentTypes::usesSalesLayout($type);
    $isTransferVoucher = in_array($type, ['exhibition_transfer_voucher', 'exhibition_transfer_voucher_illustrated'], true);
    $isInvoice = \App\Support\PrintDocumentTypes::family($type) === 'invoices';
    $usesSupplierLabel = in_array($type, ['purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'quotation', 'quotation_return'], true);
    $partyNoun = $usesSupplierLabel ? 'المورد' : 'العميل';
    $capabilities = \App\Support\PrintDocumentTypes::capabilities($type);
    $isPriceQuote = \App\Support\PriceQuoteTemplate::appliesTo($type);
    $isReferenceDocument = in_array($type, ['purchase_invoice', 'purchase_return', 'offer_voucher', 'offer_return', 'quotation', 'quotation_return', 'customer_reservation'], true);

    // أعمدة ميزان المراجعة قابلة للتخصيص لكل نوع طباعة على حدة (كل المستويات، فردية،
    // زوجية، أربع أرقام، تفصيلية) — راجع FinancialReportController::trialBalancePrint().
    $trialBalanceColumnsSection = function () use ($checkbox) {
        $levels = [
            'all' => 'كل المستويات',
            'l1' => 'الحسابات الفردية',
            'l2' => 'الحسابات الزوجية',
            'l3' => 'حسابات أربع أرقام',
            'l4' => 'الحسابات التفصيلية',
        ];
        $columns = [
            'code' => 'الكود',
            'name' => 'الحساب',
            'debit' => 'مدين',
            'credit' => 'دائن',
            'closing_balance' => 'الرصيد الختامي',
        ];

        $html = '<div class="mt-5 border-t border-slate-100 pt-4">
            <p class="mb-3 text-xs font-bold text-slate-500">أعمدة ميزان المراجعة (مستقلة لكل نوع طباعة)</p>
            <div class="space-y-4">';

        foreach ($levels as $levelKey => $levelLabel) {
            $html .= '<div>
                <p class="mb-2 text-xs font-semibold text-slate-600">'.$levelLabel.'</p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">';
            foreach ($columns as $colKey => $colLabel) {
                $html .= $checkbox('tb_columns_'.$levelKey.'_'.$colKey, $colLabel);
            }
            $html .= '</div></div>';
        }

        return $html.'</div></div>';
    };
@endphp
<div class="mx-auto w-full space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('settings.printing') }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div class="flex-1">
            <h1 class="text-lg font-extrabold text-slate-800">{{ $printTemplate ? 'تعديل تصميم: '.$printTemplate->name : 'تصميم طباعة جديد' }}</h1>
            <p class="text-xs text-slate-400">{{ \App\Support\PrintDocumentTypes::label($type) }}</p>
        </div>
    </div>

    <form method="POST"
        action="{{ $printTemplate ? route('print-templates.update', $printTemplate) : route('print-templates.store') }}"
        data-template-form class="print-template-editor grid grid-cols-1 items-start gap-5">
        @csrf
        @if ($printTemplate)
            @method('PUT')
        @endif
        <input type="hidden" name="type" value="{{ $type }}">
        @if ($isReport)
            <input type="hidden" name="config[report_layout_version]" value="{{ (int) ($config['report_layout_version'] ?? 1) }}">
        @endif

        <div class="space-y-5">
            @php
                $section = function ($icon, $title, $bodyHtml, $description = '') {
                    return '<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-collapse-section>'
                        .'<button type="button" data-collapse-toggle class="flex w-full items-center gap-3 px-5 py-4 text-right transition hover:bg-slate-50">'
                            .'<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="'.$icon.'" class="h-[18px] w-[18px]"></i></span>'
                            .'<span class="min-w-0 flex-1"><span class="block text-sm font-extrabold text-slate-800">'.$title.'</span>'
                            .($description !== '' ? '<span class="mt-0.5 block text-[11px] font-medium leading-5 text-slate-400">'.$description.'</span>' : '').'</span>'
                            .'<i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" data-collapse-chevron style="transform: rotate(-180deg)"></i>'
                        .'</button>'
                        .'<div class="grid grid-rows-[1fr] transition-all duration-300 ease-in-out" data-collapse-body>'
                            .'<div class="overflow-hidden"><div class="px-5 pb-5">'.$bodyHtml.'</div></div>'
                        .'</div>'
                    .'</section>';
                };

                $settingsGroup = function ($icon, $title, $description, $bodyHtml) {
                    return '<div class="rounded-2xl border border-slate-200 bg-slate-50/55 p-3.5">'
                        .'<div class="mb-3 flex items-start gap-2.5"><span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#7F1D2D] shadow-sm"><i data-lucide="'.$icon.'" class="h-4 w-4"></i></span>'
                        .'<div><p class="text-xs font-extrabold text-slate-700">'.$title.'</p><p class="mt-0.5 text-[10px] leading-4 text-slate-400">'.$description.'</p></div></div>'
                        .'<div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">'.$bodyHtml.'</div></div>';
                };
            @endphp

            {!! $section('clipboard-list', 'معلومات التصميم', '
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم التصميم</label>
                        <input type="text" name="name" required value="'.e(old('name', $printTemplate->name ?? '')).'" data-preview-field class="'.$field.'" placeholder="مثال: التصميم الكلاسيكي">
                    </div>
                    <div class="flex items-end">
                        <label class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5">
                            <span class="text-sm font-semibold text-slate-700">تعيين كافتراضية</span>
                            <span>
                                <input type="hidden" name="is_default" value="0">
                                <input type="checkbox" name="is_default" value="1" '.(old('is_default', $printTemplate->is_default ?? false) ? 'checked' : '').' class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                            </span>
                        </label>
                    </div>
                    '.($isReport ? '' : '<div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">عنوان المستند داخل الطباعة</label>
                        <input type="text" name="config[document_title]" maxlength="150" value="'.e($config['document_title'] ?? '').'" data-preview-field class="'.$field.'" placeholder="مثال: سند عرض">
                        <p class="mt-1.5 text-[11px] leading-5 text-slate-400">يظهر هذا العنوان في المعاينة والطباعة الفعلية، ويمكن تخصيصه لهذا التصميم فقط.</p>
                    </div>').'
                    '.($isSalesInvoice ? '<div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">تسمية رقم المستند (تحت العنوان)</label>
                        <input type="text" name="config[document_number_label]" maxlength="40" value="'.e($config['document_number_label'] ?? '').'" data-preview-field class="'.$field.'" placeholder="'.($type === 'price_quote' ? 'رقم السند' : 'رقم الفاتورة').'">
                        <p class="mt-1.5 text-[11px] leading-5 text-slate-400">اتركها فارغة لاستعمال التسمية الافتراضية.</p>
                    </div>' : '').'
                </div>
            ') !!}

            @php $fixedLabels = \App\Support\PrintLabels::definitionsFor($type); @endphp
            @if ($fixedLabels !== [])
                {!! $section('clipboard-list', 'النصوص الثابتة', '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .collect($fixedLabels)->map(fn ($def, $key) => '<div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">'.e($def[0]).'</label>
                        <input type="text" name="config['.\App\Support\PrintLabels::PREFIX.$key.']" maxlength="80" value="'.e($config[\App\Support\PrintLabels::PREFIX.$key] ?? '').'" data-preview-field class="'.$field.'" placeholder="'.e($def[1]).'">
                    </div>')->implode('')
                    .'</div>', 'غيّر العبارات الثابتة الظاهرة في الطباعة (التسميات والإجماليات والتواقيع). اترك الحقل فارغًا لاستعمال النص الافتراضي.') !!}
            @endif

            @if ($isPriceQuote)
                @include('print-templates.partials.price-quote-fields')
            @else
            {!! $isVoucher ? '' : $section('panel-top', 'رأس المستند',
                '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                        .$checkbox('repeat_header_footer', 'تكرار الرأس والذيل في كل صفحة')
                        .$checkbox('show_logo', 'إظهار شعار الشركة')
                        .$selectField('logo_position', 'موضع الشعار', ['right' => 'يمين', 'left' => 'يسار', 'center' => 'وسط'])
                        .$numberField('logo_size', 'حجم الشعار (بكسل)', 1, 20)
                        .$checkbox('show_company_name', 'إظهار اسم الشركة')
                        .$checkbox('show_company_address', 'إظهار عنوان الشركة')
                        .$checkbox('show_tax_number', 'إظهار الرقم الضريبي')
                        .$selectField('header_layout', 'تخطيط الرأس', ['classic' => 'كلاسيكي', 'modern' => 'عصري'])
                        .$selectField('title_alignment', 'محاذاة العنوان', ['left' => 'يسار', 'right' => 'يمين', 'center' => 'وسط'])
                    .'</div>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">'
                        .$checkbox('show_header_background', 'إظهار خلفية ملوّنة للرأس')
                        .$colorField('header_background_color', 'لون خلفية الرأس')
                    .'</div>',
                'الشعار وبيانات الشركة والعنوان الظاهر أعلى الطباعة.') !!}

            {!! $isTransferVoucher ? $section('columns-3', 'بيانات وأعمدة السند',
                '<div class="space-y-3">'
                    .$settingsGroup('columns-3', 'الأعمدة والبيانات', 'اختر ما يظهر لكل قطعة في السند المطبوع.',
                        $checkbox('tv_show_price', 'إظهار سعر المعرض')
                        .$checkbox('tv_show_declared_value', 'إظهار القيمة المصرّحة')
                        .$checkbox('tv_show_cost', 'إظهار التكلفة (بيانات حساسة)')
                        .$checkbox('tv_show_source', 'إظهار مصدر القطعة (المخزون / المورد)')
                        .$checkbox('tv_show_stones', 'إظهار وزن الأحجار')
                        .$checkbox('tv_show_quantity', 'إظهار الكمية')
                        .$checkbox('tv_show_exhibition', 'إظهار اسم المعرض بالرأس'))
                .'</div>',
                'يُطبَّق على السند العادي والمصوّر. شكل عرض القطع (جدول أو بطاقات صور) وعدد البطاقات بالصف من قسم «جدول القطع».') : '' !!}

            {!! ($isReport || $isVoucher || $isTransferVoucher) ? '' : $section('receipt', 'بيانات المستند',
                '<div class="space-y-3">'
                    .$settingsGroup('user-round', 'بيانات '.$partyNoun, 'بيانات الطرف وحقوله النظامية الظاهرة في رأس المستند.',
                        $checkbox('show_customer_info', 'إظهار بيانات '.$partyNoun)
                        .$numberField('customer_name_font_size', 'حجم خط اسم '.$partyNoun.' (بكسل — 0 = تلقائي)', 0.5, 0, 30)
                        .$checkbox('show_customer_address', 'إظهار عنوان '.$partyNoun)
                        .$checkbox('show_customer_tax_number', 'إظهار الرقم الضريبي لـ'.$partyNoun)
                        .$checkbox('show_customer_commercial_register', 'إظهار السجل التجاري لـ'.$partyNoun))
                    .($capabilities['payment_method'] ? $settingsGroup('credit-card', 'الدفع والتحصيل', 'طريقة الدفع المفردة أو المختلطة والمبالغ المرتبطة بها.',
                        $checkbox('show_payment_method', 'إظهار طريقة الدفع')
                        .($capabilities['mixed_payment'] ? $checkbox('show_payment_breakdown', 'تفصيل الدفع المختلط') : '')
                        .($capabilities['mixed_payment'] ? $checkbox('show_payment_total', 'إظهار مجموع المدفوع') : '')
                        .($capabilities['mixed_payment'] ? $checkbox('show_payment_remaining', 'إظهار المتبقي') : '')
                        .($capabilities['mixed_payment'] ? $checkbox('hide_zero_payment_methods', 'إخفاء طرق الدفع الصفرية') : '')) : '')
                    .$settingsGroup('badge-info', 'بيانات إضافية', 'هوية المستند والبائع والبيانات التنظيمية المساندة.',
                        $checkbox('show_seller_name', 'إظهار اسم البائع')
                        .$checkbox('show_tax_mode_label', 'إظهار نوع الضريبة')
                        .$checkbox('show_status_badge', 'إظهار حالة المستند'))
                    .($isInvoice ? $settingsGroup('qr-code', 'رمز QR', 'تحكم في إظهار الرمز وحجمه ومكانه داخل رأس الفاتورة.',
                        $checkbox('show_qr_code', 'إظهار رمز QR')
                        .$numberField('qr_size', 'حجم رمز QR (مم)', 0.5, 8, 60)
                        .$selectField('qr_position', 'موضع رمز QR', ['right' => 'يمين', 'center' => 'وسط', 'left' => 'يسار'])) : '')
                .'</div>',
                'اختر البيانات التشغيلية التي تظهر داخل المستند بحسب نوعه.') !!}

            {!! $isVoucher ? $section('landmark', 'حقول السند المالي',
                '<div class="space-y-3">'
                    .$settingsGroup('layout-template', 'شكل السند', 'التخطيط العام وموضع المبلغ والمساحة المحجوزة.',
                        $checkbox('voucher_preprinted_mode', 'الطباعة فوق ورق جاهز')
                        .$selectField('voucher_layout', 'التصميم الجوهري', [
                        'formal' => 'رسمي — عنوان بارز ومبلغ رئيسي',
                        'classic' => 'كلاسيكي — إطار كامل للسند',
                        'compact' => 'مدمج — توزيع كثيف للحقول',
                        ])
                        .$selectField('voucher_amount_position', 'موضع المبلغ', [
                        'hero' => 'صندوق رئيسي أعلى السند',
                        'inline' => 'شريط داخل تفاصيل السند',
                        ])
                        .$numberField('voucher_preprinted_top_space', 'مساحة الرأس المطبوع (مم)', 1, 0)
                        .$selectField('voucher_font_family', 'خط السند', [
                            'Cairo' => 'Cairo', 'Tajawal' => 'Tajawal', 'Almarai' => 'Almarai',
                            'IBM Plex Sans Arabic' => 'IBM Plex Sans Arabic', 'Noto Kufi Arabic' => 'Noto Kufi Arabic',
                        ])
                        .$numberField('base_font_size', 'حجم الخط الأساسي', 1, 8))
                    .$settingsGroup('list-checks', 'البيانات الأساسية', 'الطرف والحسابات وطريقة الدفع وحالة السند.',
                        $checkbox('voucher_show_party', $type === 'receipt_voucher' ? 'إظهار اسم الدافع' : 'إظهار اسم المستفيد')
                        .$numberField('customer_name_font_size', 'حجم خط الاسم (بكسل — 0 = تلقائي)', 0.5, 0, 30)
                        .$checkbox('voucher_show_cash_account', 'إظهار الصندوق / الحساب النقدي')
                        .$checkbox('voucher_show_counter_account', 'إظهار الحساب المقابل')
                        .$checkbox('voucher_show_method', 'إظهار طريقة الدفع')
                        .$checkbox('voucher_show_reference', 'إظهار المرجع')
                        .$checkbox('voucher_show_status', 'إظهار حالة السند'))
                    .$settingsGroup('message-square-text', 'النصوص والتفاصيل', 'الملاحظات والإقرار والمبلغ المكتوب.',
                        $checkbox('voucher_show_purpose', 'إظهار الملاحظات في «وذلك مقابل»')
                        .$numberField('voucher_notes_max_chars', 'أقصى عدد لأحرف الملاحظات', 1, 20, 100)
                        .$checkbox('voucher_show_acknowledgement', 'إظهار نص إقرار الاستلام')
                        .$checkbox('voucher_show_amount_in_words', 'إظهار المبلغ كتابةً'))
                    .'<div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs leading-6 text-slate-500"><span class="font-bold text-slate-700">التوقيعات الثابتة:</span> المستلم، المحاسب، أمين الصندوق، المدير.</div>'
                .'</div>',
                'خيارات مستقلة لهذا النوع من سندات القبض أو الصرف.') : '' !!}

            {!! ($isVoucher || $isTransferVoucher) ? '' : $section('sigma', 'الإجماليات',
                '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .(($isReport || $isVoucher) ? '' :
                        $checkbox('show_items_count', 'إظهار عدد القطع')
                        .$checkbox('show_total_weight', 'إظهار الوزن الإجمالي')
                        .$checkbox('show_dynamic_weights_total', 'إجمالي أوزان الماس والأحجار')
                        .$checkbox('show_subtotal_row', 'إظهار المجموع الفرعي')
                        .$checkbox('show_tax_row', 'إظهار سطر الضريبة')
                        .($type === 'sales_invoice' ? $checkbox('show_commission_rows', 'إظهار عمولة المعرض وضريبة العمولة (في مساحات الوزن: تظهر فقط عند وجود قطعة مستعملة)') : ''))
                    .($isReport ? '' : $checkbox('show_amount_in_words', 'إظهار المبلغ كتابةً'))
                    .$numberField('totals_font_size', 'حجم خط الإجماليات (بكسل)', 1, 6)
                    .(($isReport || $isVoucher) ? '' :
                        $selectField('totals_position', 'موضع الإجماليات', ['after_table' => 'بعد الجدول مباشرة', 'near_footer' => 'قرب التذييل'])
                        .$selectField('notes_position', 'موضع الملاحظات', ['after_table' => 'بعد الجدول مباشرة', 'near_footer' => 'قرب التذييل']))
                .'</div>',
                'المجاميع والأوزان والضريبة والمبلغ المكتوب.') !!}

            {!! $isVoucher ? '' : $section('panel-bottom', 'ذيل المستند',
                '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .($isVoucher ? '' : $checkbox('show_notes', 'إظهار الملاحظات'))
                    .($isVoucher ? '' : $checkbox('show_signature_line', 'إظهار مكان التوقيع'))
                    .$checkbox('show_company_stamp', 'إظهار مربع ختم الشركة')
                    .$checkbox('show_page_numbers', 'ترقيم الصفحات')
                .'</div><div class="mt-3 space-y-3">'
                    .$checkbox('show_footer_text', 'إظهار نص التذييل')
                    .'<textarea name="config[footer_text]" rows="2" data-preview-field class="'.$field.'" placeholder="مثال: شكرًا لتعاملكم معنا">'.e($config['footer_text'] ?? '').'</textarea>'
                    .$checkbox('show_terms_text', 'إظهار الشروط والأحكام')
                    .'<textarea name="config[terms_text]" rows="2" data-preview-field class="'.$field.'" placeholder="مثال: لا يُقبل استبدال القطع المخصصة">'.e($config['terms_text'] ?? '').'</textarea>'
                .'</div>',
                'الملاحظات والتوقيع والختم والنصوص الختامية.') !!}

            @if (($isReport || in_array($type, ['sales_invoice', 'price_quote'], true)) && ! empty($availableColumns))
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-collapse-section>
                    <button type="button" data-collapse-toggle class="flex w-full items-center gap-2 px-5 py-4 text-right hover:bg-slate-50">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="columns-3" class="h-4 w-4"></i></span>
                        <span class="flex-1 text-sm font-bold text-slate-800">أعمدة {{ \App\Support\PrintDocumentTypes::label($type) }}</span>
                        <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 rotate-180 text-slate-400 transition-transform" data-collapse-chevron></i>
                    </button>
                    <div class="grid grid-rows-[1fr] transition-all duration-300" data-collapse-body>
                        <div class="overflow-hidden px-5 pb-5">
                            <p class="mb-3 text-xs leading-5 text-slate-400">فعّل أو أخفِ الأعمدة، غيّر مسمياتها، ورتّبها بالسحب أو أزرار الترتيب. @if (in_array($type, ['sales_invoice', 'price_quote'], true))«المتغيرات» يتوسع إلى عمود لكل متغير في القطع. عند حفظ الأعمدة هنا تُعتمد هذه القائمة بدل خياري إظهار الوزن والعيار.@else لا تظهر هنا إلا أعمدة هذا التقرير.@endif</p>
                            <div class="space-y-2" data-report-columns>
                                @foreach (($config['report_columns'] ?? $availableColumns) as $index => $column)
                                    <div class="grid grid-cols-[auto_minmax(0,1fr)_72px_96px_auto] items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-2" data-column-row draggable="true">
                                        <span class="cursor-grab text-slate-300" title="اسحب للترتيب"><i data-lucide="grip-vertical" class="h-4 w-4"></i></span>
                                        <div class="min-w-0">
                                            <input type="hidden" data-column-key name="config[report_columns][{{ $index }}][key]" value="{{ $column['key'] }}">
                                            <input type="hidden" name="config[report_columns][{{ $index }}][visible]" value="0">
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" name="config[report_columns][{{ $index }}][visible]" value="1" data-preview-field @checked($column['visible'] ?? true) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D]">
                                                <input type="text" name="config[report_columns][{{ $index }}][label]" value="{{ $column['label'] }}" maxlength="80" data-preview-field class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-bold text-slate-700">
                                            </label>
                                        </div>
                                        <input type="number" name="config[report_columns][{{ $index }}][width]" value="{{ $column['width'] ?? '' }}" min="3" max="100" step="1" data-preview-field title="العرض %" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-center text-xs">
                                        <select name="config[report_columns][{{ $index }}][align]" data-preview-field class="w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs">
                                            <option value="right" @selected(($column['align'] ?? 'right') === 'right')>يمين</option>
                                            <option value="center" @selected(($column['align'] ?? '') === 'center')>وسط</option>
                                            <option value="left" @selected(($column['align'] ?? '') === 'left')>يسار</option>
                                        </select>
                                        <div class="flex items-center gap-1">
                                            <button type="button" data-column-up class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 hover:bg-slate-100" title="تحريك لأعلى">▲</button>
                                            <button type="button" data-column-down class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-sm text-slate-600 hover:bg-slate-100" title="تحريك لأسفل">▼</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {!! $isReport ? $section('file-chart-column', 'بنية التقرير', '
                <p class="mb-4 text-xs leading-5 text-slate-400">هذه الخيارات تتحكم فعليًا في قالب التقرير المحفوظ. بيانات الشركة الإنجليزية تُقرأ من قسم «بيانات الشركة بالإنجليزية» في الإعدادات العامة.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$checkbox('report_bilingual_header', 'هيدر الشركة بالعربي والإنجليزي')
                    .$checkbox('report_show_title_above_table', 'إظهار نوع التقرير أعلى الجدول')
                    .$checkbox('report_monochrome_table', 'جدول أبيض وأسود بالكامل')
                    .'<div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم التقرير بالإنجليزية</label>
                        <input type="text" name="config[report_title_en]" dir="ltr" data-preview-field value="'.e($config['report_title_en'] ?? '').'" class="'.$field.' text-left" placeholder="Customer Statement">
                    </div>
                </div>
                <p class="mt-4 rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs leading-5 text-slate-500">حجم خط التقرير والجدول وارتفاع الصف والمقاس والهوامش قابلة للتعديل من أقسام «المظهر» و«تنسيق الجدول» و«مقاس الصفحة» أدناه.</p>
            ') : '' !!}

            {!! $isVoucher ? '' : $section('table-2', $isReport ? 'تنسيق الجدول' : 'جدول القطع', $isReport ? (
                '<p class="mb-3 text-xs text-slate-400">هذي الحقول تتحكم بشكل الجدول العام لهذا التقرير — التقرير نفسه يبني أعمدته وصفوفه تلقائيًا حسب بياناته. لو التقرير يعرض قطع، عمود "المتغيرات" يظهر/يختفي حسب الخيار أدناه.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$selectField('table_border_style', 'نمط حدود الجدول', ['divider' => 'خطوط فاصلة', 'full' => 'حدود كاملة', 'none' => 'بدون حدود'])
                    .$checkbox('zebra_striping', 'تلوين الصفوف بالتناوب')
                    .$numberField('table_row_height', 'ارتفاع الصف (بكسل)', 1, 16)
                    .$numberField('table_font_size', 'حجم الخط داخل الجدول (بكسل)', 1, 6)
                    .(\App\Support\PrintDocumentTypes::hasVariantsColumn($type) ? $checkbox('show_variants', 'إظهار عمود المتغيرات') : '')
                .'</div>'
            ) : (
                '<div class="mb-4">'
                    .view('components.search-select', [
                        'name' => 'config[display_mode]',
                        'id' => 'display-mode-select',
                        'label' => 'نمط العرض',
                        'options' => [['id' => 'table', 'label' => 'جدول'], ['id' => 'photo_cards', 'label' => 'بطاقات مصوّرة']],
                        'selected' => $config['display_mode'] ?? 'table',
                        'placeholder' => 'اختر...',
                        'searchPlaceholder' => 'ابحث...',
                    ])->render()
                .'</div>

                <p class="mb-2 text-xs font-bold text-slate-500">بيانات القطعة (تنطبق على الجدول والبطاقات)</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$checkbox('show_item_code', 'إظهار كود القطعة')
                    .$checkbox('show_karat', 'إظهار العيار')
                    .$checkbox('show_weight', 'إظهار الوزن')
                    .$checkbox('show_category', 'إظهار التصنيف')
                    .$checkbox('show_variants', 'إظهار المتغيرات')
                    .$checkbox('show_extra_number', 'إظهار الرقم الإضافي')
                    .$checkbox('show_model_number', 'إظهار رقم الموديل')
                    .$checkbox('group_by_category', 'تجميع القطع حسب التصنيف')
                    .$selectField('weight_unit', 'وحدة عرض الوزن', ['grams' => 'جرام فقط', 'grams_mithqal' => 'جرام + مثقال'])
                .'</div>

                <div data-mode-fields="table" class="mt-5 border-t border-slate-100 pt-4">
                    <p class="mb-2 text-xs font-bold text-slate-500">خاص بنمط الجدول</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                        .$checkbox('show_thumbnail', 'إظهار صورة مصغّرة بالجدول')
                        .$checkbox('show_line_number', 'ترقيم تسلسلي للأسطر')
                        .$checkbox('show_total_weight_row', 'سطر إجمالي الوزن')
                        .$checkbox('zebra_striping', 'تلوين الصفوف بالتناوب')
                        .$selectField('table_border_style', 'نمط حدود الجدول', ['divider' => 'خطوط فاصلة', 'full' => 'حدود كاملة', 'none' => 'بدون حدود'])
                        .$numberField('table_row_height', 'ارتفاع الصف (بكسل)', 1, 16)
                        .$numberField('table_font_size', 'حجم الخط داخل الجدول (بكسل)', 1, 6)
                    .'</div>
                </div>

                <div data-mode-fields="photo_cards" class="mt-5 border-t border-slate-100 pt-4">
                    <p class="mb-2 text-xs font-bold text-slate-500">خاص بنمط البطاقات المصوّرة</p>
                    <p class="mb-3 text-xs text-slate-400">تُعرض كل قطعة كبطاقة تحتوي صورتها (أو خانة رمادية مكتوب فيها "لا يوجد صورة" إن لم تتوفر) مع البيانات المفعّلة أعلاه وسعر القطعة.</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                        .$selectField('cards_per_row', 'عدد البطاقات في الصف', ['3' => '3', '4' => '4', '5' => '5', '6' => '6'])
                    .'</div>
                </div>'
            )) !!}

            {!! $isSalesInvoice ? $section('scan-line', 'مواءمة فاتورة البيع مع الورق المطبوع', '
                <p class="mb-4 text-xs leading-5 text-slate-400">الشعار والعنوان مطبوعان فعليًا على الورقة. هذه القيم تضبط موضع بيانات الفاتورة والجدول والفوتر فوق ورقة A5 الأفقية.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .(current_workspace_is_no_stock() ? $checkbox('show_company_header', 'طباعة ترويسة الشركة (الشعار والبيانات) — أطفئه للورق المطبوع مسبقًا') : '')
                    .$numberField('sales_preprinted_top_space', 'المساحة المحجوزة للرأس المطبوع (مم)', 0.5, 0)
                    .$numberField('sales_customer_table_gap', 'المسافة بين بيانات العميل والجدول (مم)', 0.5, 0, 20)
                    .$numberField('sales_table_body_height', 'الحد الأدنى لمساحة القطع (مم)', 0.5, 20)
                    .$numberField('sales_signature_height', 'ارتفاع منطقة التوقيع (مم)', 0.5, 6)
                    .$numberField('sales_content_font_size', 'حجم خط محتوى القطع (بكسل)', 0.5, 5)
                .'</div>
            ') : '' !!}

            {!! $isReferenceDocument ? $section('scan-line', 'مواءمة المستند مع الورق المطبوع', '
                <p class="mb-4 text-xs leading-5 text-slate-400">الشعار والعنوان مطبوعان فعليًا على الورقة. هذه القيم تضبط موضع بيانات المستند والجدول والفوتر فوق ورقة A5 الأفقية.</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$numberField('document_preprinted_top_space', 'المساحة المحجوزة للرأس المطبوع (مم)', 0.5, 0)
                    .$numberField('document_table_body_height', 'الحد الأدنى لمساحة القطع (مم)', 0.5, 20)
                    .$numberField('document_signature_height', 'ارتفاع منطقة التوقيع (مم)', 0.5, 6)
                    .$numberField('document_content_font_size', 'حجم خط محتوى القطع (بكسل)', 0.5, 5)
                .'</div>
            ') : '' !!}

            {!! in_array($type, ['customer_statement', 'supplier_statement', 'employee_statement'], true) ? $section('user-round', 'اسم الطرف', '
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$numberField('customer_name_font_size', 'حجم خط اسم الطرف فوق الجدول (بكسل — 0 = تلقائي)', 0.5, 0, 30)
                .'</div>
            ', 'العنوان الظاهر فوق جدول الكشف (الاسم ورقم الحساب).') : '' !!}

            {!! $isVoucher ? '' : $section('palette', 'الألوان والخطوط', '
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">'
                    .$colorField('primary_color', 'اللون الأساسي')
                    .$colorField('secondary_color', 'اللون الثانوي')
                    .$colorField('text_color', 'لون النص')
                .'</div><div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="mb-3 text-xs font-bold text-slate-500">الخط</p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">'
                        .$selectField('font_family', 'نوع الخط', [
                            'Cairo' => 'Cairo', 'Tajawal' => 'Tajawal', 'Almarai' => 'Almarai',
                            'IBM Plex Sans Arabic' => 'IBM Plex Sans Arabic', 'Noto Kufi Arabic' => 'Noto Kufi Arabic',
                        ])
                        .$numberField('base_font_size', 'حجم الخط (بكسل)', 1, 8)
                        .$numberField('line_height', 'تباعد الأسطر', 0.1, 1)
                        .$selectField('heading_weight', 'سمك خط العناوين', ['normal' => 'عادي', 'semibold' => 'نصف عريض', 'bold' => 'عريض'])
                        .$numberField('border_radius', 'استدارة الزوايا (بكسل)', 1, 0)
                    .'</div></div>',
                'هوية الألوان ونوع الخط وأحجام النصوص العامة.') !!}

            {!! $isVoucher ? '' : $section('stamp', 'العلامة المائية',
                '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'
                    .$checkbox('show_watermark', 'إظهار علامة مائية')
                    .'<div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نص العلامة المائية</label>
                        <input type="text" name="config[watermark_text]" data-preview-field value="'.e($config['watermark_text'] ?? '').'" class="'.$field.'" placeholder="افتراضيًا: اسم الشركة">
                    </div>'
                .'</div>',
                'نص خلفي خفيف لحماية أو تصنيف النسخة المطبوعة.') !!}

            @endif

            {!! $section('scan', 'مقاس الصفحة والهوامش',
                '<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">المقاس</label>
                            <select data-page-size-select class="'.$field.'">
                                <option value="A4" '.(($config['page_size'] ?? '') === 'A4' ? 'selected' : '').'>A4</option>
                                <option value="A5" '.(($config['page_size'] ?? '') === 'A5' ? 'selected' : '').'>A5</option>
                                <option value="A5_landscape" '.(($config['page_size'] ?? '') === 'A5_landscape' ? 'selected' : '').'>A5 أفقي</option>
                                <option value="Letter" '.(($config['page_size'] ?? '') === 'Letter' ? 'selected' : '').'>Letter</option>
                                <option value="custom" '.(($config['page_size'] ?? '') === 'custom' ? 'selected' : '').'>مخصص</option>
                            </select>
                            <input type="hidden" name="config[page_size]" data-page-size-value value="'.e($config['page_size'] ?? 'A4').'">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">العرض (مم)</label>
                            <input type="number" step="0.1" min="1" name="config[page_width]" data-preview-field data-page-width value="'.e($config['page_width'] ?? 210).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الارتفاع (مم)</label>
                            <input type="number" step="0.1" min="1" name="config[page_height]" data-preview-field data-page-height value="'.e($config['page_height'] ?? 297).'" class="'.$field.'">
                        </div>
                    </div><div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="mb-3 text-xs font-bold text-slate-500">الهوامش (مم)</p>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">أعلى</label>
                            <input type="number" step="0.1" min="0" name="config[margin_top]" data-preview-field value="'.e($config['margin_top'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">يمين</label>
                            <input type="number" step="0.1" min="0" name="config[margin_right]" data-preview-field value="'.e($config['margin_right'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">أسفل</label>
                            <input type="number" step="0.1" min="0" name="config[margin_bottom]" data-preview-field value="'.e($config['margin_bottom'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">يسار</label>
                            <input type="number" step="0.1" min="0" name="config[margin_left]" data-preview-field value="'.e($config['margin_left'] ?? 14).'" class="'.$field.'">
                        </div>
                    </div></div>',
                'حجم الورق واتجاهه والمسافات المحيطة بالمحتوى.') !!}

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ التصميم
                </button>
            </div>
        </div>

        <div class="lg:sticky lg:top-[92px]">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-100 shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-200 bg-white px-4 py-3">
                    <i data-lucide="eye" class="h-4 w-4 text-slate-400"></i>
                    <span class="text-sm font-bold text-slate-700">معاينة حية</span>
                </div>
                <div class="relative">
                    <iframe data-preview-frame class="h-[calc(100vh-190px)] w-full bg-white" title="معاينة التصميم"></iframe>
                    <div data-preview-loading class="pointer-events-none absolute inset-0 flex items-center justify-center bg-white/70 opacity-0 backdrop-blur-[1px] transition-opacity duration-200">
                        <div class="flex flex-col items-center gap-3">
                            <span class="h-9 w-9 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#7F1D2D]"></span>
                            <span class="text-xs font-bold text-slate-500">جارِ تحديث المعاينة...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
    /* Keep controls on the right and the live preview on the left on desktop. */
    @media (min-width: 1024px) {
        .print-template-editor {
            grid-template-columns: minmax(380px, 500px) minmax(0, 1fr);
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('[data-template-form]');
        var iframe = document.querySelector('[data-preview-frame]');
        var loadingOverlay = document.querySelector('[data-preview-loading]');
        if (!form || !iframe) return;

        var previewUrl = '{{ route('print-templates.preview') }}';
        var timer = null;

        function showLoading() {
            if (loadingOverlay) loadingOverlay.classList.remove('opacity-0');
        }

        function hideLoading() {
            if (loadingOverlay) loadingOverlay.classList.add('opacity-0');
        }

        iframe.addEventListener('load', hideLoading);

        function refreshPreview() {
            showLoading();
            var fd = new FormData(form);
            fd.delete('_method');
            fetch(previewUrl, {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            })
                .then(function (res) { return res.text(); })
                .then(function (html) { iframe.srcdoc = html; })
                .catch(function () { hideLoading(); });
        }

        function scheduleRefresh() {
            window.clearTimeout(timer);
            timer = window.setTimeout(refreshPreview, 350);
        }

        form.addEventListener('input', scheduleRefresh);
        form.addEventListener('change', scheduleRefresh);

        var columnsList = form.querySelector('[data-report-columns]');
        if (columnsList) {
            var draggedRow = null;

            function reindexColumns() {
                columnsList.querySelectorAll('[data-column-row]').forEach(function (row, index) {
                    row.querySelectorAll('[name]').forEach(function (input) {
                        input.name = input.name.replace(/report_columns\]\[\d+\]/, 'report_columns][' + index + ']');
                    });
                });
                scheduleRefresh();
            }

            columnsList.addEventListener('click', function (event) {
                var button = event.target.closest('[data-column-up], [data-column-down]');
                if (!button) return;
                var row = button.closest('[data-column-row]');
                if (button.hasAttribute('data-column-up') && row.previousElementSibling) {
                    columnsList.insertBefore(row, row.previousElementSibling);
                } else if (button.hasAttribute('data-column-down') && row.nextElementSibling) {
                    columnsList.insertBefore(row.nextElementSibling, row);
                }
                reindexColumns();
            });

            columnsList.addEventListener('dragstart', function (event) {
                draggedRow = event.target.closest('[data-column-row]');
                if (draggedRow) draggedRow.classList.add('opacity-50');
            });
            columnsList.addEventListener('dragover', function (event) {
                event.preventDefault();
                var target = event.target.closest('[data-column-row]');
                if (draggedRow && target && target !== draggedRow) {
                    var rect = target.getBoundingClientRect();
                    columnsList.insertBefore(draggedRow, event.clientY < rect.top + rect.height / 2 ? target : target.nextElementSibling);
                }
            });
            columnsList.addEventListener('dragend', function () {
                if (draggedRow) draggedRow.classList.remove('opacity-50');
                draggedRow = null;
                reindexColumns();
            });
        }

        refreshPreview();

        var PAGE_SIZES = {
            A4: { width: 210, height: 297 },
            A5: { width: 148, height: 210 },
            A5_landscape: { width: 210, height: 148 },
            Letter: { width: 215.9, height: 279.4 },
        };
        var pageSizeSelect = form.querySelector('[data-page-size-select]');
        var pageSizeValue = form.querySelector('[data-page-size-value]');
        var pageWidthInput = form.querySelector('[data-page-width]');
        var pageHeightInput = form.querySelector('[data-page-height]');

        if (pageSizeSelect && pageSizeValue) {
            pageSizeSelect.addEventListener('change', function () {
                pageSizeValue.value = pageSizeSelect.value;
                var preset = PAGE_SIZES[pageSizeSelect.value];
                if (preset && pageWidthInput && pageHeightInput) {
                    pageWidthInput.value = preset.width;
                    pageHeightInput.value = preset.height;
                }
            });
        }

        var displayModeSelect = document.getElementById('display-mode-select');
        var modeFieldGroups = form.querySelectorAll('[data-mode-fields]');
        function syncModeFields() {
            if (!displayModeSelect) return;
            modeFieldGroups.forEach(function (group) {
                group.classList.toggle('hidden', group.dataset.modeFields !== displayModeSelect.value);
            });
        }
        if (displayModeSelect) {
            displayModeSelect.addEventListener('change', syncModeFields);
            syncModeFields();
        }

        document.querySelectorAll('[data-collapse-section]').forEach(function (section) {
            var toggle = section.querySelector('[data-collapse-toggle]');
            var body = section.querySelector('[data-collapse-body]');
            var chevron = section.querySelector('[data-collapse-chevron]');
            if (!toggle || !body) return;

            toggle.addEventListener('click', function () {
                var isOpen = body.classList.contains('grid-rows-[1fr]');
                body.classList.toggle('grid-rows-[1fr]', !isOpen);
                body.classList.toggle('grid-rows-[0fr]', isOpen);
                if (chevron) chevron.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(-180deg)';
            });
        });
    });
</script>
@endsection
