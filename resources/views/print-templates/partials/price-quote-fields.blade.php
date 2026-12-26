@php
    use App\Support\PriceQuoteTemplate;

    $textField = function (string $key, string $label, string $placeholder = '', string $dir = 'auto') use ($config, $field) {
        return '<div><label class="mb-1.5 block text-xs font-semibold text-slate-600">'.e($label).'</label>'
            .'<input type="text" dir="'.$dir.'" name="config['.$key.']" data-preview-field value="'.e($config[$key] ?? '').'" placeholder="'.e($placeholder).'" class="'.$field.'"></div>';
    };
    $areaField = function (string $key, string $label, string $placeholder = '', string $dir = 'auto') use ($config, $field) {
        return '<div><label class="mb-1.5 block text-xs font-semibold text-slate-600">'.e($label).'</label>'
            .'<textarea rows="4" dir="'.$dir.'" name="config['.$key.']" data-preview-field placeholder="'.e($placeholder).'" class="'.$field.'">'.e($config[$key] ?? '').'</textarea></div>';
    };
    $grid = fn (string $body) => '<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'.$body.'</div>';
@endphp

<input type="hidden" name="config[pq_layout_version]" value="1">

{!! $section('panel-top', 'رأس المستند', $grid(
    $checkbox('pq_show_header', 'طباعة الرأس (أطفئه للورق المطبوع مسبقًا)')
    .$numberField('pq_header_height', 'ارتفاع الرأس أو المساحة المحجوزة', 1, 0, 500)
    .$areaField('pq_header_ar', 'نص الرأس العربي (سطر لكل معلومة)', 'فارغ = من إعدادات المساحة', 'rtl')
    .$areaField('pq_header_en', 'نص الرأس الإنجليزي', 'فارغ = من إعدادات المساحة', 'ltr')
    .$textField('pq_cr_number', 'السجل التجاري', '', 'ltr')
    .$checkbox('show_tax_number', 'إظهار الرقم الضريبي')
    .$checkbox('show_logo', 'إظهار الشعار')
), 'المربع العلوي ببيانات المنشأة.') !!}

@php
    $fieldInputs = '';
    foreach (PriceQuoteTemplate::fields($type) as $key => $labels) {
        $fieldInputs .= $textField("pq_field_{$key}_ar", 'تسمية: '.$labels[0], $labels[0], 'rtl');
        if ($labels[1] !== '') {
            $fieldInputs .= $textField("pq_field_{$key}_en", 'بالإنجليزية', $labels[1], 'ltr');
        } else {
            $fieldInputs .= '<div></div>';
        }
    }
@endphp
{!! $section('receipt', 'العنوان وبيانات المستند', $grid(
    $textField('pq_subtitle', 'سطر تحت العنوان (فارغ = بلا سطر)', 'مثال: شبكة')
    .$checkbox('show_qr_code', 'إظهار رمز QR')
    .$numberField('qr_size', 'حجم رمز QR (مم)', 0.5, 8, 60)
    .$selectField('qr_position', 'موضع رمز QR', ['right' => 'يمين', 'center' => 'وسط', 'left' => 'يسار'])
    .$checkbox('pq_show_info', 'إظهار جدول الرقم والتاريخ')
    .$checkbox('pq_show_hijri', 'إظهار التاريخ الهجري')
    .$checkbox('pq_show_name', 'إظهار اسم العميل')
    .$checkbox('pq_show_phone', 'إظهار رقم الهاتف')
    .$checkbox('pq_show_document', 'طباعة نوع ورقم وثيقة العميل')
).'<div class="mt-4 border-t border-slate-100 pt-4">'.$grid($fieldInputs).'</div>', 'العنوان والباركود وتسميات الحقول.') !!}

@php
    $columnInputs = '';
    foreach (PriceQuoteTemplate::COLUMNS as $key => $column) {
        $columnInputs .= '<div class="grid grid-cols-1 items-end gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-2 sm:grid-cols-3">'
            .$checkbox("pq_col_{$key}_show", 'إظهار '.$column[0])
            .$textField("pq_col_{$key}_ar", 'بالعربية', $column[0], 'rtl')
            .$textField("pq_col_{$key}_en", 'بالإنجليزية', $column[1], 'ltr')
            .'</div>';
    }
@endphp
{!! $section('table-2', 'جدول القطع', $grid(
    $checkbox('pq_show_english_row', 'صف العناوين الإنجليزية')
    .$numberField('pq_table_height', 'ارتفاع مساحة القطع', 1, 0, 1200)
    .$numberField('pq_weight_decimals', 'خانات الوزن العشرية', 1, 0, 3)
).'<div class="mt-4 space-y-2">'.$columnInputs.'</div>', 'أعمدة الجدول: إظهارها وتسمياتها.') !!}

@php
    $totalInputs = '';
    foreach (PriceQuoteTemplate::TOTALS as $key => $labels) {
        $totalInputs .= '<div class="grid grid-cols-1 items-end gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-2 sm:grid-cols-3">'
            .$checkbox("pq_total_{$key}_show", 'إظهار الصف')
            .$textField("pq_total_{$key}_ar", 'بالعربية', $labels[0], 'rtl')
            .$textField("pq_total_{$key}_en", 'بالإنجليزية', $labels[1], 'ltr')
            .'</div>';
    }
@endphp
{!! $section('sigma', 'الإجماليات', '<div class="space-y-2">'.$totalInputs.'</div>', 'صفوف الإجماليات وتسمياتها.') !!}

{!! $section('panel-bottom', 'ذيل المستند', $grid(
    $checkbox('show_notes', 'إظهار الملاحظات')
    .$checkbox('pq_show_signatures', 'إظهار التواقيع')
    .$textField('pq_sign_customer', 'التوقيع الأول', PriceQuoteTemplate::SIGNATURES['customer'])
    .$textField('pq_sign_authorized', 'التوقيع الثاني', PriceQuoteTemplate::SIGNATURES['authorized'])
    .$areaField('pq_terms', 'شروط أو ملاحظة ثابتة')
), 'التواقيع والملاحظات.') !!}

{!! $section('palette', 'الخط والألوان', $grid(
    $selectField('pq_font', 'نوع الخط', ['Arial' => 'Arial', 'Tajawal' => 'Tajawal', 'Cairo' => 'Cairo', 'Almarai' => 'Almarai', 'IBM Plex Sans Arabic' => 'IBM Plex Sans Arabic', 'Noto Kufi Arabic' => 'Noto Kufi Arabic'])
    .$numberField('pq_font_scale', 'حجم الخط %', 1, 50, 160)
    .$colorField('pq_border_color', 'لون الحدود')
    .$colorField('pq_text_color', 'لون النص')
), 'المظهر العام.') !!}
