{{-- تقارير المبيعات (الصفرية / المشغول / نقد وشبكة وتحويل) — V2. البيانات من GoldSalesReportService. --}}
@php
    use App\Support\V2Report as R;

    $q = array_filter(['date_from' => $filters['date_from'] ?? null, 'date_to' => $filters['date_to'] ?? null, 'customer_id' => $filters['customer_id'] ?? null, 'search' => $filters['search'] ?? null], fn ($v) => $v !== null && $v !== '');
    $d = fn ($v) => str_replace('-', '/', substr((string) $v, 0, 10));
    $canPrint = current_employee_can_route('reports.gold-sales.print');
    $canExport = current_employee_can_route('reports.gold-sales.export');

    $classCols = [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'العميل', 't' => 'who'], ['l' => 'العيار', 't' => 'txt'],
        ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'قيمة المبيعات', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm', 'dim0' => true], ['l' => 'الإجمالي', 't' => 'm'],
        ['l' => 'قيمة المرتجع', 't' => 'm', 'dim0' => true], ['l' => 'ضريبة المرتجع', 't' => 'm', 'dim0' => true], ['l' => 'صافي المبيعات', 't' => 'm', 'net' => true], ['l' => 'صافي الضريبة', 't' => 'm', 'dim0' => true]];
    $classGroup = function (string $k) use ($data, $classCols, $d, $q, $canPrint) {
        $part = $data[$k];
        $s = $part['summary'];
        $rows = $part['rows']->map(fn ($r) => [$r['invoice_no'], $d($r['date']), [$r['party']], $r['karats'], (float) $r['weight_g'], (float) $r['sales_value'], (float) $r['vat'], (float) $r['total'], (float) $r['returned_value'], (float) $r['returned_vat'], (float) $r['net_sales'], (float) $r['net_vat']])->all();
        $karats = collect($s['by_karat'])->map(fn ($v, $karat) => ['l' => $karat ? 'عيار '.$karat : 'بدون عيار', 'v' => R::fm($v['weight_g'], 3), 's' => 'جم · '.R::fm($v['value']).' ر.س'])->values()->all();

        return [
            'k' => $k, 'l' => \App\Services\GoldSalesReportService::TABS[$k], 'n' => count($rows), 'unit' => 'فاتورة', 'cols' => $classCols, 'rows' => $rows,
            'foot' => $rows ? ['الإجمالي ('.$s['invoices_count'].')', null, null, null, (float) $s['weight_g'], (float) $s['sales_value'], (float) $s['vat'], (float) $s['total'], (float) $s['returned_value'], (float) $s['returned_vat'], (float) $s['net_sales'], (float) $s['net_vat']] : null,
            'kpis' => array_merge([
                ['l' => 'صافي المبيعات', 'v' => R::fm($s['net_sales']), 's' => 'ر.س · '.R::fi($s['invoices_count']).' فاتورة'],
                ['l' => 'الوزن', 'v' => R::fm($s['weight_g'], 3), 's' => 'جم'],
                ['l' => 'صافي الضريبة', 'v' => R::fm($s['net_vat']), 's' => 'ر.س'],
            ], array_slice($karats, 0, 3)),
            'print' => $canPrint ? route('reports.gold-sales.print', $q + ['tab' => $k]) : null,
        ];
    };

    $p = $data['payments'];
    $ps = $p['summary'];
    $payRows = $p['rows']->map(fn ($r) => [$r['invoice_no'], $d($r['date']), [$r['party']], $r['method'], (float) $r['total'], (float) $r['deposit'], (float) $r['cash'], (float) $r['card'], (float) $r['transfer'], (float) $r['credit']])->all();

    $rep = [
        'key' => 'reports.gold-sales', 'title' => 'تقارير المبيعات', 'crumb' => 'تقارير المبيعات', 'accent' => 'rep-sales',
        'sub' => 'مبيعات الصفرية (عيار 24 بلا ضريبة) والمشغول (الخاضعة للضريبة) والمبيعات حسب طريقة الدفع، من فواتير البيع المرحّلة.',
        'period' => R::period($filters['date_from'] ?? null, $filters['date_to'] ?? null),
        'kpis' => [['l' => 'صافي المبيعات', 'v' => R::fm($data['zero']['summary']['net_sales'] + $data['worked']['summary']['net_sales']), 's' => 'ر.س']],
        'filters' => [
            ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $filters['date_from'] ?? ''],
            ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $filters['date_to'] ?? ''],
            ['t' => 'select', 'name' => 'customer_id', 'l' => 'العميل', 'v' => $filters['customer_id'] ?? '', 'empty' => 'كل العملاء', 'options' => $customers->pluck('name', 'id')->all()],
            ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $filters['search'] ?? '', 'ph' => 'رقم الفاتورة أو الاسم…'],
        ],
        'action' => route('reports.gold-sales'),
        'groups' => [
            $classGroup('zero'),
            $classGroup('worked'),
            [
                'k' => 'payments', 'l' => \App\Services\GoldSalesReportService::TABS['payments'], 'n' => count($payRows), 'unit' => 'فاتورة',
                'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'العميل', 't' => 'who'], ['l' => 'طريقة الدفع', 't' => 'txt'],
                    ['l' => 'إجمالي الفاتورة', 't' => 'm'], ['l' => 'العربون', 't' => 'm', 'dim0' => true], ['l' => 'نقدًا', 't' => 'm', 'dim0' => true], ['l' => 'شبكة', 't' => 'm', 'dim0' => true],
                    ['l' => 'تحويل بنكي', 't' => 'm', 'dim0' => true], ['l' => 'آجل', 't' => 'm', 'dim0' => true]],
                'rows' => $payRows,
                'foot' => $payRows ? ['الإجمالي ('.$ps['invoices_count'].')', null, null, null, (float) $ps['total'], (float) $ps['deposit'], (float) $ps['cash'], (float) $ps['card'], (float) $ps['transfer'], (float) $ps['credit']] : null,
                'kpis' => [
                    ['l' => 'نقدًا', 'v' => R::fm($ps['cash']), 's' => 'ر.س · '.R::fi($ps['invoices_count']).' فاتورة'],
                    ['l' => 'شبكة', 'v' => R::fm($ps['card']), 's' => 'ر.س'],
                    ['l' => 'تحويل بنكي', 'v' => R::fm($ps['transfer']), 's' => 'ر.س'],
                    ['l' => 'آجل', 'v' => R::fm($ps['credit']), 's' => 'ر.س'],
                    ['l' => 'العربون', 'v' => R::fm($ps['deposit']), 's' => 'ر.س'],
                ],
                'print' => $canPrint ? route('reports.gold-sales.print', $q + ['tab' => 'payments']) : null,
            ],
        ],
        'print' => $canPrint ? ['default' => route('reports.gold-sales.print', $q + ['tab' => 'zero'])] : null,
        'xlsx' => $canExport ? route('reports.gold-sales.export', $q) : null, 'csv' => true,
        'note' => 'فواتير البيع المرحّلة فقط لمساحة العمل الحالية. الصفرية = ذهب بالوزن عيار 24 (بلا ضريبة)، والمشغول = الباقي. الفاتورة المختلطة تظهر في التبويبين كلٌّ بأسطره. أعمدة المرتجع تخصم المرتجعات المرحّلة. طرق الدفع تخص الفواتير ولا تخصم مردودات المرتجعات.',
    ];
@endphp
@extends('v2.reports._frame')
