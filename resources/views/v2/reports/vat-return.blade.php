{{-- الإقرار الضريبي بخانات نموذج زاتكا — V2. البيانات من VatReturnService. --}}
@php
    use App\Support\V2Report as R;
    use App\Services\VatReturnService as VR;

    $q = ['date_from' => $from, 'date_to' => $to];
    $canPrint = current_employee_can_route('reports.vat-return.print');
    $canExport = current_employee_can_route('reports.vat-return.export');
    $net = $data['net_vat'];
    $gl = $data['gl'];

    $boxRows = function (array $rows) {
        return array_map(fn ($b) => [$b['no'], [$b['label']], array_key_exists('amount', $b) ? (float) $b['amount'] : null, array_key_exists('adjust', $b) ? (float) $b['adjust'] : null, (float) $b['vat']], $rows);
    };
    $cols = [['l' => 'الخانة', 't' => 'txt'], ['l' => 'البيان', 't' => 'who'], ['l' => 'المبلغ (ر.س)', 't' => 'm', 'dim0' => true], ['l' => 'التعديلات (ر.س)', 't' => 'm', 'dim0' => true], ['l' => 'ضريبة القيمة المضافة (ر.س)', 't' => 'm', 'net' => true]];
    $glText = fn ($ledger, $diff) => $ledger === null ? 'الحساب غير موجود' : (abs($diff) < 0.01 ? 'مطابق' : 'فرق '.R::fm($diff));
    $docRows = $data['docs']->map(fn ($d) => [VR::boxNo($d['section'], $d['box']), $d['type'], $d['no'], $d['date'], [$d['party']], (float) $d['amount'], (float) $d['vat']])->all();

    $rep = [
        'key' => 'reports.vat-return', 'title' => 'الإقرار الضريبي', 'crumb' => 'الإقرار الضريبي', 'accent' => 'rep-admin',
        'sub' => 'إقرار ضريبة القيمة المضافة بخانات نموذج زاتكا.',
        'period' => R::period($from, $to),
        'kpis' => [
            ['l' => $net >= 0 ? 'صافي الضريبة المستحقة' : 'صافي الضريبة المستردة', 'v' => R::fm(abs($net)), 's' => 'ر.س', 'tone' => $net >= 0 ? 'pos' : 'neg'],
            ['l' => 'ضريبة المبيعات', 'v' => R::fm($data['sales_vat']), 's' => 'ر.س'],
            ['l' => 'ضريبة المشتريات', 'v' => R::fm($data['purchases_vat']), 's' => 'ر.س'],
            ['l' => 'مطابقة المخرجات', 'v' => $glText($gl['output'], $gl['output_diff']), 's' => 'حساب 22090001'],
            ['l' => 'مطابقة المدخلات', 'v' => $glText($gl['input'], $gl['input_diff']), 's' => 'حساب 12110001'],
        ],
        'filters' => [
            ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $from],
            ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $to],
        ],
        'action' => route('reports.vat-return'),
        'groups' => [
            ['k' => 'sales', 'l' => 'المبيعات', 'n' => 6, 'unit' => 'خانة', 'cols' => $cols, 'rows' => $boxRows($boxes['sales'])],
            ['k' => 'purchases', 'l' => 'المشتريات', 'n' => 6, 'unit' => 'خانة', 'cols' => $cols, 'rows' => $boxRows($boxes['purchases'])],
            ['k' => 'net', 'l' => 'صافي الضريبة', 'n' => 4, 'unit' => 'خانة', 'cols' => $cols, 'rows' => $boxRows($boxes['net'])],
            [
                'k' => 'docs', 'l' => 'المستندات', 'n' => count($docRows), 'unit' => 'مستند',
                'cols' => [['l' => 'الخانة', 't' => 'txt'], ['l' => 'المستند', 't' => 'txt'], ['l' => 'الرقم', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'الطرف', 't' => 'who'], ['l' => 'المبلغ', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm', 'net' => true]],
                'rows' => $docRows,
            ],
        ],
        'print' => $canPrint ? ['default' => route('reports.vat-return.print', $q)] : null,
        'xlsx' => $canExport ? route('reports.vat-return.export', $q) : null, 'csv' => true,
        'note' => 'خارج الإقرار: شراء كسر من الأفراد '.R::fm($data['outside']['scrap_amount']).' ر.س ('.$data['outside']['scrap_vouchers'].' سند)، ومصروفات بلا ضريبة '.R::fm($data['outside']['non_vat_expenses']).' ر.س. '
            .'خانة 3 = الذهب الاستثماري عيار 24 وأي سطر بيع بلا ضريبة. خانات الاستيراد والصادرات والمعفاة والتصحيحات لا يسجّلها النظام وتظهر صفرًا. راجع الأرقام قبل التقديم في بوابة زاتكا.',
        'empty' => 'لا توجد مستندات مرحّلة في هذه الفترة',
    ];
@endphp
@extends('v2.reports._frame')
