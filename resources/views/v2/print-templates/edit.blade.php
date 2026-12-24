{{-- V2 · محرر قالب الطباعة (ثلاثة أعمدة: تنقّل الأقسام · معاينة حية · خصائص) — من التصميم المعتمد docs/design-proposals/settings/template-edit.
     نفس حقول V1 حرفيًا (config[...]) ونفس راوتات الحفظ/المعاينة؛ كل قسم من أقسام V1 صار قسمًا بالتنقل الجانبي. المعاينة = نفس مخرجات PrintTemplateController::preview. --}}
@extends('v2.layouts.gk')

@php
    use App\Support\V2SettingsData as S;
    $field = 'x-i';
    $favTitle = $printTemplate ? 'تعديل قالب — '.\App\Support\PrintDocumentTypes::label($type) : 'قالب جديد — '.\App\Support\PrintDocumentTypes::label($type);

    $checkbox = function ($key, $label) use ($config) {
        $checked = $config[$key] ?? false;
        return '<label class="te-t"><span>'.$label.'</span><input type="hidden" name="config['.$key.']" value="0">'
            .'<input type="checkbox" class="x-tg" name="config['.$key.']" value="1" data-preview-field role="switch" '.($checked ? 'checked' : '').'></label>';
    };
    $selectField = function ($key, $label, $options) use ($config) {
        $current = (string) ($config[$key] ?? '');
        $o = '';
        foreach ($options as $value => $optionLabel) {
            $o .= '<option value="'.e($value).'"'.((string) $value === $current ? ' selected' : '').'>'.e($optionLabel).'</option>';
        }
        return '<div class="x-f"><label class="x-l">'.$label.'</label><select class="x-i" name="config['.$key.']" data-preview-field>'.$o.'</select></div>';
    };
    $numberField = function ($key, $label, $step = 1, $min = null, $max = null) use ($config) {
        $value = e($config[$key] ?? 0);
        return '<div class="x-f"><label class="x-l">'.$label.'</label>'
            .'<input type="text" inputmode="decimal" dir="ltr" name="config['.$key.']" data-preview-field value="'.$value.'" class="x-i mono"></div>';
    };
    $colorField = function ($key, $label) use ($config) {
        return '<div class="x-f"><label class="x-l">'.$label.'</label>'
            .'<input type="color" name="config['.$key.']" data-preview-field value="'.e($config[$key] ?? '#000000').'" class="x-i" style="padding:1px 3px"></div>';
    };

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

    $ICON = ['clipboard-list' => 'file', 'panel-top' => 'layout', 'columns-3' => 'layout', 'receipt' => 'file', 'landmark' => 'wallet', 'sigma' => 'hash', 'panel-bottom' => 'layout', 'table-2' => 'layout', 'scan-line' => 'printer', 'user-round' => 'user', 'palette' => 'tag', 'stamp' => 'star', 'scan' => 'file', 'file-chart-column' => 'file'];
    $section = function ($icon, $title, $bodyHtml, $description = '') use ($ICON) {
        return '<div class="te-s" data-title="'.e($title).'" data-icon="'.($ICON[$icon] ?? 'layout').'">'
            .($description !== '' ? '<p class="x-h">'.$description.'</p>' : '').$bodyHtml.'</div>';
    };
    $settingsGroup = function ($icon, $title, $description, $bodyHtml) {
        return '<div class="te-grp"><p class="te-lk">'.$title.'</p><p class="x-h">'.$description.'</p><div class="te-col">'.$bodyHtml.'</div></div>';
    };
@endphp

@section('title', $printTemplate ? 'تعديل تصميم الطباعة' : 'تصميم طباعة جديد')

@section('gk_bar')
@include('v2.employees._nav', [
    'sec' => 'set',
    'crumbs' => [['قوالب الطباعة', route('settings.printing')], [($printTemplate ? 'تعديل قالب' : 'قالب جديد').' — '.\App\Support\PrintDocumentTypes::label($type), null]],
    'titleHtml' => '<span class="sr-only">تصميم قالب الطباعة</span>',
    'actsHtml' => '<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bPrev">'.S::ic('printer').' معاينة الطباعة</button><button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bDef">'.S::ic('star').' جعله افتراضيًا</button><button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bSave">'.S::ic('check').' حفظ التصميم <kbd class="dv-k" dir="ltr">Ctrl+S</kbd></button>',
])
@endsection

@section('gk_keys')<span><kbd dir="ltr">Ctrl+S</kbd> حفظ</span>@endsection

@section('gk_main')
<div class="cmp-sub lst-page" id="page"><div class="ac" id="ac">
@include('v2.settings._rail', ['railNone' => true])
<style>
.gk-root .te{flex:1;min-height:0;display:grid;grid-template-columns:170px minmax(0,2.2fr) minmax(0,1fr);grid-template-rows:minmax(0,1fr);gap:8px;padding:8px 10px 6px;align-items:stretch}
.gk-root .te-p{background:#fff;border:1px solid #b9c0cb;display:flex;flex-direction:column;min-height:0;min-width:0}
.gk-root .te-p h3{margin:0;background:#3a4a66;color:#fff;min-height:26px;display:flex;align-items:center;padding:2px 12px;font-size:12px}
.gk-root .te-b{flex:1;min-height:0;padding:8px 12px;display:flex;flex-direction:column;gap:8px;overflow:auto}
.gk-root .te-pv{background:#fff;border:1px solid #b9c0cb;min-width:0;display:flex;flex-direction:column;min-height:0}
.gk-root .te-bar{display:flex;align-items:center;gap:8px;min-height:35px;padding:0 10px;border-bottom:1px solid #e4e7ec;flex:none}.gk-root .te-bar .sp{flex:1}
.gk-root .te-st{flex:1;min-height:0;position:relative;background:#eaf0fb;overflow:hidden;display:block;padding:0}
.gk-root .te-fr{border:0;background:#fff;box-shadow:0 0 0 1px #c9d2e0;transform-origin:top right;display:block}
.gk-root .te-ld{position:absolute;inset:0;display:grid;place-items:center;background:rgba(255,255,255,.6);font-size:12px;color:#46556f;opacity:0;pointer-events:none;transition:opacity .15s}.gk-root .te-ld.on{opacity:1}
.gk-root .te-nav{background:#fff;border:1px solid #b9c0cb;overflow:auto;min-height:0;align-self:start}
.gk-root .te-nav button{display:flex;align-items:center;gap:6px;width:100%;min-height:33px;padding:0 12px;border:0;border-bottom:1px solid #eef0f4;background:#fff;font:inherit;font-size:12px;color:#16233b;cursor:pointer;text-align:start;border-inline-start:3px solid transparent}
.gk-root .te-nav button.on{background:#e8ecf3;font-weight:700;border-inline-start-color:#3a4a66}
.gk-root .te-s{display:none;flex-direction:column;gap:8px}.gk-root .te-s.on{display:flex}
.gk-root .te-t{display:flex;align-items:center;gap:8px;padding:5px 0;border-bottom:1px solid #eef0f4;cursor:pointer}.gk-root .te-t span{flex:1;min-width:0}
.gk-root .te-lk{font-weight:700;font-size:12px;color:#46556f;margin:0;padding-top:4px}
.gk-root .te-col{display:flex;flex-direction:column;gap:8px}
.gk-root .te-grp{display:flex;flex-direction:column;gap:6px;border:1px solid #e4e7ec;padding:6px 8px;background:#fafbfc}
.gk-root .te-sub{margin-top:6px;padding-top:6px;border-top:1px solid #e4e7ec}
.gk-root .te-p .x-g{grid-template-columns:minmax(0,1fr)!important}.gk-root .te-p .x-g.c2{grid-template-columns:repeat(2,minmax(0,1fr))!important}
.gk-root .te-rc{display:grid;grid-template-columns:auto minmax(0,1fr) 56px 70px auto;gap:6px;align-items:center;border:1px solid #d0d4da;background:#fafbfc;padding:4px}
.gk-root .te-rc .gr{cursor:grab;color:#98a6bf}.gk-root .te-rc.drag{opacity:.5}
.gk-root .te-rc button{border:0;background:none;cursor:pointer;color:#46556f;padding:0 3px}
.gk-root .te-p input[type=checkbox].x-tg{flex:none}
@media(max-width:1100px){.gk-root .te{grid-template-columns:150px minmax(0,1.6fr) minmax(0,1fr)}}
@media(max-width:760px){.gk-root .te{display:flex;flex-direction:column;overflow:auto;gap:8px}.gk-root .te-nav{display:flex;overflow-x:auto;overflow-y:hidden;align-self:stretch;flex:none}.gk-root .te-nav button{width:auto;flex:none;white-space:nowrap;border-bottom:3px solid transparent}.gk-root .te-nav button.on{border-bottom-color:#3a4a66}.gk-root .te-p{order:2;flex:none}.gk-root .te-b{overflow:visible;flex:none}.gk-root .te-pv{order:3;flex:none;height:520px}}
</style>
<form method="POST" id="tform" data-template-form class="te"
      action="{{ $printTemplate ? route('print-templates.update', $printTemplate) : route('print-templates.store') }}" novalidate>
@csrf
@if ($printTemplate) @method('PUT') @endif
<input type="hidden" name="type" value="{{ $type }}">
@if ($isReport)<input type="hidden" name="config[report_layout_version]" value="{{ (int) ($config['report_layout_version'] ?? 1) }}">@endif
<div class="te-nav" id="tnav" role="tablist" aria-label="أقسام القالب"></div>
<div class="te-pv"><div class="te-bar"><b>معاينة حية</b><span class="lst-dim" id="pvInfo">{{ \App\Support\PrintDocumentTypes::label($type) }}</span><span class="sp"></span><span class="x-seg" id="zm"><button type="button" data-z="1">100%</button><button type="button" data-z=".8" class="on">80%</button><button type="button" data-z=".65">65%</button></span></div>
 <div class="te-st" id="stage"><iframe class="te-fr" id="pvFrame" data-preview-frame title="معاينة التصميم" style="width:125%;height:125%;transform:scale(.8)"></iframe><div class="te-ld" id="pvLoad">جارِ تحديث المعاينة...</div></div></div>
<aside class="te-p"><h3 id="ph">خصائص</h3><div class="te-b" id="props">
@if ($errors->any())<div class="x-ban bad">{!! S::ic('warn', 14) !!}<span>{{ $errors->first() }}</span></div>@endif
            {!! $section('clipboard-list', 'معلومات التصميم', '
                <div class="x-g">
                    <div class="x-f">
                        <label class="x-l">اسم التصميم</label>
                        <input type="text" name="name" required value="'.e(old('name', $printTemplate->name ?? '')).'" data-preview-field class="'.$field.'" placeholder="مثال: التصميم الكلاسيكي">
                    </div>
                    <label class="te-t"><span>تعيين كافتراضية</span><input type="hidden" name="is_default" value="0"><input type="checkbox" class="x-tg" name="is_default" value="1" role="switch" '.(old('is_default', $printTemplate->is_default ?? false) ? 'checked' : '').'></label>
                    '.($isReport ? '' : '<div class="x-f">
                        <label class="x-l">عنوان المستند داخل الطباعة</label>
                        <input type="text" name="config[document_title]" maxlength="150" value="'.e($config['document_title'] ?? '').'" data-preview-field class="'.$field.'" placeholder="مثال: سند عرض">
                        <p class="x-h">يظهر هذا العنوان في المعاينة والطباعة الفعلية، ويمكن تخصيصه لهذا التصميم فقط.</p>
                    </div>').'
                    '.($isSalesInvoice ? '<div class="x-f">
                        <label class="x-l">تسمية رقم المستند (تحت العنوان)</label>
                        <input type="text" name="config[document_number_label]" maxlength="40" value="'.e($config['document_number_label'] ?? '').'" data-preview-field class="'.$field.'" placeholder="'.($type === 'price_quote' ? 'رقم السند' : 'رقم الفاتورة').'">
                        <p class="x-h">اتركها فارغة لاستعمال التسمية الافتراضية.</p>
                    </div>' : '').'
                </div>
            ') !!}

            @php $fixedLabels = \App\Support\PrintLabels::definitionsFor($type); @endphp
            @if ($fixedLabels !== [])
                {!! $section('clipboard-list', 'النصوص الثابتة', '<div class="x-g">'
                    .collect($fixedLabels)->map(fn ($def, $key) => '<div>
                        <label class="x-l">'.e($def[0]).'</label>
                        <input type="text" name="config['.\App\Support\PrintLabels::PREFIX.$key.']" maxlength="80" value="'.e($config[\App\Support\PrintLabels::PREFIX.$key] ?? '').'" data-preview-field class="'.$field.'" placeholder="'.e($def[1]).'">
                    </div>')->implode('')
                    .'</div>', 'غيّر العبارات الثابتة الظاهرة في الطباعة (التسميات والإجماليات والتواقيع). اترك الحقل فارغًا لاستعمال النص الافتراضي.') !!}
            @endif

            @if ($isPriceQuote)
                @include('print-templates.partials.price-quote-fields')
            @else
            {!! $isVoucher ? '' : $section('panel-top', 'رأس المستند',
                '<div class="x-g">'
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
                    <div class="x-g" style="margin-top:8px">'
                        .$checkbox('show_header_background', 'إظهار خلفية ملوّنة للرأس')
                        .$colorField('header_background_color', 'لون خلفية الرأس')
                    .'</div>',
                'الشعار وبيانات الشركة والعنوان الظاهر أعلى الطباعة.') !!}

            {!! $isTransferVoucher ? $section('columns-3', 'بيانات وأعمدة السند',
                '<div class="te-col">'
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
                '<div class="te-col">'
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
                '<div class="te-col">'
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
                    .'<div class="x-ban"><span style="font-weight:700">التوقيعات الثابتة:</span> المستلم، المحاسب، أمين الصندوق، المدير.</div>'
                .'</div>',
                'خيارات مستقلة لهذا النوع من سندات القبض أو الصرف.') : '' !!}

            {!! ($isVoucher || $isTransferVoucher) ? '' : $section('sigma', 'الإجماليات',
                '<div class="x-g">'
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
                '<div class="x-g">'
                    .($isVoucher ? '' : $checkbox('show_notes', 'إظهار الملاحظات'))
                    .($isVoucher ? '' : $checkbox('show_signature_line', 'إظهار مكان التوقيع'))
                    .$checkbox('show_company_stamp', 'إظهار مربع ختم الشركة')
                    .$checkbox('show_page_numbers', 'ترقيم الصفحات')
                .'</div><div class="te-col" style="margin-top:8px">'
                    .$checkbox('show_footer_text', 'إظهار نص التذييل')
                    .'<textarea name="config[footer_text]" rows="2" data-preview-field class="'.$field.'" placeholder="مثال: شكرًا لتعاملكم معنا">'.e($config['footer_text'] ?? '').'</textarea>'
                    .$checkbox('show_terms_text', 'إظهار الشروط والأحكام')
                    .'<textarea name="config[terms_text]" rows="2" data-preview-field class="'.$field.'" placeholder="مثال: لا يُقبل استبدال القطع المخصصة">'.e($config['terms_text'] ?? '').'</textarea>'
                .'</div>',
                'الملاحظات والتوقيع والختم والنصوص الختامية.') !!}

            @if (($isReport || in_array($type, ['sales_invoice', 'price_quote'], true)) && ! empty($availableColumns))
<div class="te-s" data-title="أعمدة {{ \App\Support\PrintDocumentTypes::label($type) }}" data-icon="layout">
<p class="x-h">فعّل أو أخفِ الأعمدة، غيّر مسمياتها وعرضها ومحاذاتها، ورتّبها بالسحب أو بالأسهم. @if (in_array($type, ['sales_invoice', 'price_quote'], true))«المتغيرات» يتوسع إلى عمود لكل متغير في القطع، و«وزن الفصوص» و«سعر الجرام» يفيدان مساحة الوزن بلا مخزون. عند حفظ الأعمدة هنا تُعتمد هذه القائمة بدل خياري إظهار الوزن والعيار.@endif</p>
<div class="te-col" data-report-columns>
@foreach (($config['report_columns'] ?? $availableColumns) as $index => $column)
<div class="te-rc" data-column-row draggable="true">
<span class="gr" title="اسحب للترتيب">{!! S::ic('grip', 13) !!}</span>
<div style="min-width:0"><input type="hidden" data-column-key name="config[report_columns][{{ $index }}][key]" value="{{ $column['key'] }}"><input type="hidden" name="config[report_columns][{{ $index }}][visible]" value="0">
<label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="config[report_columns][{{ $index }}][visible]" value="1" data-preview-field @checked($column['visible'] ?? true)><input type="text" class="x-i" name="config[report_columns][{{ $index }}][label]" value="{{ $column['label'] }}" maxlength="80" data-preview-field></label></div>
<input type="text" inputmode="decimal" dir="ltr" class="x-i mono" name="config[report_columns][{{ $index }}][width]" value="{{ $column['width'] ?? '' }}" data-preview-field title="العرض %">
<select class="x-i" name="config[report_columns][{{ $index }}][align]" data-preview-field><option value="right" @selected(($column['align'] ?? 'right') === 'right')>يمين</option><option value="center" @selected(($column['align'] ?? '') === 'center')>وسط</option><option value="left" @selected(($column['align'] ?? '') === 'left')>يسار</option></select>
<div style="display:flex;flex-direction:column"><button type="button" data-column-up title="لأعلى">{!! S::ic('up', 11) !!}</button><button type="button" data-column-down title="لأسفل">{!! S::ic('down', 11) !!}</button></div>
</div>
@endforeach
</div></div>
@endif

            {!! $isReport ? $section('file-chart-column', 'بنية التقرير', '
                <p class="x-h">هذه الخيارات تتحكم فعليًا في قالب التقرير المحفوظ. بيانات الشركة الإنجليزية تُقرأ من قسم «بيانات الشركة بالإنجليزية» في الإعدادات العامة.</p>
                <div class="x-g">'
                    .$checkbox('report_bilingual_header', 'هيدر الشركة بالعربي والإنجليزي')
                    .$checkbox('report_show_title_above_table', 'إظهار نوع التقرير أعلى الجدول')
                    .$checkbox('report_monochrome_table', 'جدول أبيض وأسود بالكامل')
                    .'<div>
                        <label class="x-l">اسم التقرير بالإنجليزية</label>
                        <input type="text" name="config[report_title_en]" dir="ltr" data-preview-field value="'.e($config['report_title_en'] ?? '').'" class="'.$field.' text-left" placeholder="Customer Statement">
                    </div>
                </div>
                <p class="x-ban">حجم خط التقرير والجدول وارتفاع الصف والمقاس والهوامش قابلة للتعديل من أقسام «المظهر» و«تنسيق الجدول» و«مقاس الصفحة» أدناه.</p>
            ') : '' !!}

            {!! $isVoucher ? '' : $section('table-2', $isReport ? 'تنسيق الجدول' : 'جدول القطع', $isReport ? (
                '<p class="x-h">هذي الحقول تتحكم بشكل الجدول العام لهذا التقرير — التقرير نفسه يبني أعمدته وصفوفه تلقائيًا حسب بياناته. لو التقرير يعرض قطع، عمود "المتغيرات" يظهر/يختفي حسب الخيار أدناه.</p>
                <div class="x-g">'
                    .$selectField('table_border_style', 'نمط حدود الجدول', ['divider' => 'خطوط فاصلة', 'full' => 'حدود كاملة', 'none' => 'بدون حدود'])
                    .$checkbox('zebra_striping', 'تلوين الصفوف بالتناوب')
                    .$numberField('table_row_height', 'ارتفاع الصف (بكسل)', 1, 16)
                    .$numberField('table_font_size', 'حجم الخط داخل الجدول (بكسل)', 1, 6)
                    .(\App\Support\PrintDocumentTypes::hasVariantsColumn($type) ? $checkbox('show_variants', 'إظهار عمود المتغيرات') : '')
                .'</div>'
            ) : (
                '<div class="x-f" style="margin-bottom:8px"><label class="x-l">نمط العرض</label><select class="x-i" id="display-mode-select" name="config[display_mode]" data-preview-field><option value="table"'.(($config['display_mode'] ?? 'table') === 'table' ? ' selected' : '').'>جدول</option><option value="photo_cards"'.(($config['display_mode'] ?? 'table') === 'photo_cards' ? ' selected' : '').'>بطاقات مصوّرة</option></select></div>

                <p class="x-h">بيانات القطعة (تنطبق على الجدول والبطاقات)</p>
                <div class="x-g">'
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

                <div data-mode-fields="table" class="te-sub">
                    <p class="x-h">خاص بنمط الجدول</p>
                    <div class="x-g">'
                        .$checkbox('show_thumbnail', 'إظهار صورة مصغّرة بالجدول')
                        .$checkbox('show_line_number', 'ترقيم تسلسلي للأسطر')
                        .$checkbox('show_total_weight_row', 'سطر إجمالي الوزن')
                        .$checkbox('zebra_striping', 'تلوين الصفوف بالتناوب')
                        .$selectField('table_border_style', 'نمط حدود الجدول', ['divider' => 'خطوط فاصلة', 'full' => 'حدود كاملة', 'none' => 'بدون حدود'])
                        .$numberField('table_row_height', 'ارتفاع الصف (بكسل)', 1, 16)
                        .$numberField('table_font_size', 'حجم الخط داخل الجدول (بكسل)', 1, 6)
                    .'</div>
                </div>

                <div data-mode-fields="photo_cards" class="te-sub">
                    <p class="x-h">خاص بنمط البطاقات المصوّرة</p>
                    <p class="x-h">تُعرض كل قطعة كبطاقة تحتوي صورتها (أو خانة رمادية مكتوب فيها "لا يوجد صورة" إن لم تتوفر) مع البيانات المفعّلة أعلاه وسعر القطعة.</p>
                    <div class="x-g">'
                        .$selectField('cards_per_row', 'عدد البطاقات في الصف', ['3' => '3', '4' => '4', '5' => '5', '6' => '6'])
                    .'</div>
                </div>'
            )) !!}

            {!! $isSalesInvoice ? $section('scan-line', 'مواءمة فاتورة البيع مع الورق المطبوع', '
                <p class="x-h">الشعار والعنوان مطبوعان فعليًا على الورقة. هذه القيم تضبط موضع بيانات الفاتورة والجدول والفوتر فوق ورقة A5 الأفقية.</p>
                <div class="x-g">'
                    .$numberField('sales_preprinted_top_space', 'المساحة المحجوزة للرأس المطبوع (مم)', 0.5, 0)
                    .$numberField('sales_customer_table_gap', 'المسافة بين بيانات العميل والجدول (مم)', 0.5, 0, 20)
                    .$numberField('sales_table_body_height', 'الحد الأدنى لمساحة القطع (مم)', 0.5, 20)
                    .$numberField('sales_signature_height', 'ارتفاع منطقة التوقيع (مم)', 0.5, 6)
                    .$numberField('sales_content_font_size', 'حجم خط محتوى القطع (بكسل)', 0.5, 5)
                .'</div>
            ') : '' !!}

            {!! $isReferenceDocument ? $section('scan-line', 'مواءمة المستند مع الورق المطبوع', '
                <p class="x-h">الشعار والعنوان مطبوعان فعليًا على الورقة. هذه القيم تضبط موضع بيانات المستند والجدول والفوتر فوق ورقة A5 الأفقية.</p>
                <div class="x-g">'
                    .$numberField('document_preprinted_top_space', 'المساحة المحجوزة للرأس المطبوع (مم)', 0.5, 0)
                    .$numberField('document_table_body_height', 'الحد الأدنى لمساحة القطع (مم)', 0.5, 20)
                    .$numberField('document_signature_height', 'ارتفاع منطقة التوقيع (مم)', 0.5, 6)
                    .$numberField('document_content_font_size', 'حجم خط محتوى القطع (بكسل)', 0.5, 5)
                .'</div>
            ') : '' !!}

            {!! in_array($type, ['customer_statement', 'supplier_statement', 'employee_statement'], true) ? $section('user-round', 'اسم الطرف', '
                <div class="x-g">'
                    .$numberField('customer_name_font_size', 'حجم خط اسم الطرف فوق الجدول (بكسل — 0 = تلقائي)', 0.5, 0, 30)
                .'</div>
            ', 'العنوان الظاهر فوق جدول الكشف (الاسم ورقم الحساب).') : '' !!}

            {!! $isVoucher ? '' : $section('palette', 'الألوان والخطوط', '
                <div class="x-g" style="--c:3">'
                    .$colorField('primary_color', 'اللون الأساسي')
                    .$colorField('secondary_color', 'اللون الثانوي')
                    .$colorField('text_color', 'لون النص')
                .'</div><div class="te-sub">
                    <p class="x-h">الخط</p>
                    <div class="x-g" style="--c:3">'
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
                '<div class="x-g">'
                    .$checkbox('show_watermark', 'إظهار علامة مائية')
                    .'<div>
                        <label class="x-l">نص العلامة المائية</label>
                        <input type="text" name="config[watermark_text]" data-preview-field value="'.e($config['watermark_text'] ?? '').'" class="'.$field.'" placeholder="افتراضيًا: اسم الشركة">
                    </div>'
                .'</div>',
                'نص خلفي خفيف لحماية أو تصنيف النسخة المطبوعة.') !!}

            @endif

            {!! $section('scan', 'مقاس الصفحة والهوامش',
                '<div class="x-g" style="--c:3">
                        <div>
                            <label class="x-l">المقاس</label>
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
                            <label class="x-l">العرض (مم)</label>
                            <input type="number" step="0.1" min="1" name="config[page_width]" data-preview-field data-page-width value="'.e($config['page_width'] ?? 210).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="x-l">الارتفاع (مم)</label>
                            <input type="number" step="0.1" min="1" name="config[page_height]" data-preview-field data-page-height value="'.e($config['page_height'] ?? 297).'" class="'.$field.'">
                        </div>
                    </div><div class="te-sub">
                    <p class="x-h">الهوامش (مم)</p>
                    <div class="x-g c2">
                        <div>
                            <label class="x-l">أعلى</label>
                            <input type="number" step="0.1" min="0" name="config[margin_top]" data-preview-field value="'.e($config['margin_top'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="x-l">يمين</label>
                            <input type="number" step="0.1" min="0" name="config[margin_right]" data-preview-field value="'.e($config['margin_right'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="x-l">أسفل</label>
                            <input type="number" step="0.1" min="0" name="config[margin_bottom]" data-preview-field value="'.e($config['margin_bottom'] ?? 14).'" class="'.$field.'">
                        </div>
                        <div>
                            <label class="x-l">يسار</label>
                            <input type="number" step="0.1" min="0" name="config[margin_left]" data-preview-field value="'.e($config['margin_left'] ?? 14).'" class="'.$field.'">
                        </div>
                    </div></div>',
                'حجم الورق واتجاهه والمسافات المحيطة بالمحتوى.') !!}

</div></aside>
</form>
</div></div>
@endsection

@push('v2_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
@include('v2.settings._save-js')
  var ICONS = {!! json_encode(array_intersect_key(\App\Support\V2SettingsData::IC, array_flip(['file','layout','wallet','hash','printer','user','tag','star','card'])), JSON_UNESCAPED_UNICODE) !!};
  var form = $('#tform'), iframe = $('#pvFrame'), load = $('#pvLoad');
  var previewUrl = @json(route('print-templates.preview')), CSRF = @json(csrf_token()), timer = null;
  SFORM = form;
  /* ---- التنقل بين الأقسام ---- */
  var panes = $$('#props .te-s'), nav = $('#tnav');
  panes.forEach(function (p, i) {
    var b = document.createElement('button'); b.type = 'button'; b.setAttribute('role', 'tab'); b.dataset.i = i;
    b.innerHTML = '<svg class="x-ic" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[p.dataset.icon] || ICONS.layout) + '</svg> ' + p.dataset.title;
    b.addEventListener('click', function () { openPane(i); }); nav.appendChild(b);
  });
  function openPane(i) { panes.forEach(function (p, k) { p.classList.toggle('on', k === i); }); $$('#tnav button').forEach(function (b, k) { b.classList.toggle('on', k === i); }); $('#ph').textContent = 'خصائص: ' + panes[i].dataset.title; try { sessionStorage.setItem('v2.te.pane', i); } catch (e) {} }
  var saved = 0; try { saved = +sessionStorage.getItem('v2.te.pane') || 0; } catch (e) {} openPane(Math.min(saved, panes.length - 1));
  /* ---- المعاينة الحية ---- */
  function refreshPreview() {
    load.classList.add('on');
    var fd = new FormData(form); fd.delete('_method');
    fetch(previewUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF }, credentials: 'same-origin' })
      .then(function (r) { return r.text(); }).then(function (html) { iframe.srcdoc = html; }).catch(function () { load.classList.remove('on'); });
  }
  iframe.addEventListener('load', function () { load.classList.remove('on'); });
  function schedule() { clearTimeout(timer); timer = setTimeout(refreshPreview, 350); }
  form.addEventListener('input', schedule); form.addEventListener('change', schedule);
  $$('#zm button').forEach(function (b) { b.addEventListener('click', function () {
    $$('#zm button').forEach(function (x) { x.classList.toggle('on', x === b); });
    var z = +b.dataset.z; iframe.style.transform = 'scale(' + z + ')'; iframe.style.width = (100 / z) + '%'; iframe.style.height = (100 / z) + '%'; iframe.style.marginBottom = '0';
  }); });
  /* ---- أعمدة التقرير ---- */
  var list = form.querySelector('[data-report-columns]');
  if (list) {
    var dragged = null;
    var reindex = function () { list.querySelectorAll('[data-column-row]').forEach(function (row, i) { row.querySelectorAll('[name]').forEach(function (inp) { inp.name = inp.name.replace(/report_columns\]\[\d+\]/, 'report_columns][' + i + ']'); }); }); schedule(); markDirty(); };
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-column-up],[data-column-down]'); if (!b) return; var row = b.closest('[data-column-row]');
      if (b.hasAttribute('data-column-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
      else if (b.hasAttribute('data-column-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
      reindex();
    });
    list.addEventListener('dragstart', function (e) { dragged = e.target.closest('[data-column-row]'); if (dragged) dragged.classList.add('drag'); });
    list.addEventListener('dragover', function (e) { e.preventDefault(); var t = e.target.closest('[data-column-row]'); if (dragged && t && t !== dragged) { var r = t.getBoundingClientRect(); list.insertBefore(dragged, e.clientY < r.top + r.height / 2 ? t : t.nextElementSibling); } });
    list.addEventListener('dragend', function () { if (dragged) dragged.classList.remove('drag'); dragged = null; reindex(); });
  }
  /* ---- مقاس الصفحة ---- */
  var SIZES = { A4: [210, 297], A5: [148, 210], A5_landscape: [210, 148], Letter: [215.9, 279.4] };
  var psSel = form.querySelector('[data-page-size-select]'), psVal = form.querySelector('[data-page-size-value]'), pw = form.querySelector('[data-page-width]'), ph = form.querySelector('[data-page-height]');
  if (psSel && psVal) psSel.addEventListener('change', function () { psVal.value = psSel.value; var p = SIZES[psSel.value]; if (p && pw && ph) { pw.value = p[0]; ph.value = p[1]; } });
  /* ---- نمط العرض ---- */
  var dm = document.getElementById('display-mode-select'), groups = $$('[data-mode-fields]');
  function syncMode() { if (!dm) return; groups.forEach(function (g) { g.hidden = g.dataset.modeFields !== dm.value; }); }
  if (dm) { dm.addEventListener('change', syncMode); syncMode(); }
  /* ---- أزرار الرأس ---- */
  $('#bSave').addEventListener('click', function () { form.requestSubmit(); });
  $('#bDef').addEventListener('click', function () { var c = form.querySelector('input[type=checkbox][name=is_default]'); if (c) { c.checked = true; markDirty(); GkUi.toast('سيُعيَّن افتراضيًا عند الحفظ'); } });
  $('#bPrev').addEventListener('click', function () {
    var fd = new FormData(form); fd.delete('_method');
    fetch(previewUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF }, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
      var w = window.open('', '_blank'); if (!w) { GkUi.toast('اسمح بالنوافذ المنبثقة للمعاينة', 3200); return; } w.document.open(); w.document.write(html); w.document.close(); w.focus(); setTimeout(function () { w.print(); }, 600);
    });
  });
  refreshPreview();
  GkNav.init({ root: '#props', modal: dlgOpen });
});
</script>
@endpush
