{{-- تقرير الكسر (الذهب المستعمل المشترى عبر سندات الشراء) — V2. البيانات من ScrapReportService. --}}
@php
    use App\Support\V2Report as R;

    $q = array_filter(['date_from' => $filters['date_from'] ?? null, 'date_to' => $filters['date_to'] ?? null, 'karat' => $filters['karat'] ?? null, 'search' => $filters['search'] ?? null], fn ($v) => $v !== null && $v !== '');
    $canPrint = current_employee_can_route('reports.scrap.print');
    $canExport = current_employee_can_route('reports.scrap.export');
    $s = $data['summary'];

    $rows = $data['rows']->map(fn ($r) => [$r['voucher_no'], $r['date'], [$r['party']], $r['id_number'] ?: '—', $r['item'], $r['karat'] ? (string) $r['karat'] : '—',
        (float) $r['weight_g'], (float) $r['pure_g'], (float) $r['amount'], (float) $r['price_per_g']])->all();
    $karatRows = collect($s['by_karat'])->map(fn ($v, $k) => [$k ? 'عيار '.$k : 'بدون عيار', (float) $v['weight_g'], $k ? round($v['weight_g'] * $k / 24, 3) : 0.0, (float) $v['amount'], (float) $v['price_per_g']])->values()->all();
    $kpis = array_merge([
        ['l' => 'إجمالي المبلغ', 'v' => R::fm($s['amount']), 's' => 'ر.س · '.R::fi($s['vouchers_count']).' سند'],
        ['l' => 'الوزن', 'v' => R::fm($s['weight_g'], 3), 's' => 'جم'],
        ['l' => 'مكافئ عيار 24', 'v' => R::fm($s['pure_g'], 3), 's' => 'جم'],
        ['l' => 'متوسط سعر الجرام', 'v' => R::fm($s['price_per_g']), 's' => 'ر.س'],
    ], collect($s['by_karat'])->take(2)->map(fn ($v, $k) => ['l' => $k ? 'عيار '.$k : 'بدون عيار', 'v' => R::fm($v['weight_g'], 3), 's' => 'جم · '.R::fm($v['amount']).' ر.س'])->values()->all());

    $rep = [
        'key' => 'reports.scrap', 'title' => 'تقرير الكسر', 'crumb' => 'تقرير الكسر', 'accent' => 'rep-purchases',
        'sub' => 'الذهب المستعمل المشترى من العملاء عبر سندات الشراء: البائع والعيار والوزن والمبلغ وسعر الجرام.',
        'period' => R::period($filters['date_from'] ?? null, $filters['date_to'] ?? null),
        'kpis' => $kpis,
        'filters' => [
            ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $filters['date_from'] ?? ''],
            ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $filters['date_to'] ?? ''],
            ['t' => 'select', 'name' => 'karat', 'l' => 'العيار', 'v' => $filters['karat'] ?? '', 'empty' => 'كل العيارات', 'options' => collect($karats)->mapWithKeys(fn ($k) => [$k => 'عيار '.$k])->all()],
            ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $filters['search'] ?? '', 'ph' => 'رقم السند أو الاسم أو الهوية…'],
        ],
        'action' => route('reports.scrap'),
        'groups' => [
            [
                'k' => 'items', 'l' => 'الأصناف', 'n' => count($rows), 'unit' => 'صنف',
                'cols' => [['l' => 'رقم السند', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'البائع', 't' => 'who'], ['l' => 'رقم الهوية', 't' => 'txt'], ['l' => 'الصنف', 't' => 'txt'], ['l' => 'العيار', 't' => 'txt'],
                    ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'مكافئ عيار 24', 't' => 'g'], ['l' => 'المبلغ', 't' => 'm', 'net' => true], ['l' => 'سعر الجرام', 't' => 'm']],
                'rows' => $rows,
                'foot' => $rows ? ['الإجمالي ('.$s['vouchers_count'].' سند)', null, null, null, null, null, (float) $s['weight_g'], (float) $s['pure_g'], (float) $s['amount'], (float) $s['price_per_g']] : null,
            ],
            [
                'k' => 'karats', 'l' => 'حسب العيار', 'n' => count($karatRows), 'unit' => 'عيار',
                'cols' => [['l' => 'العيار', 't' => 'who'], ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'مكافئ عيار 24', 't' => 'g'], ['l' => 'المبلغ', 't' => 'm', 'net' => true], ['l' => 'متوسط سعر الجرام', 't' => 'm']],
                'rows' => $karatRows,
                'foot' => $karatRows ? ['الإجمالي', (float) $s['weight_g'], (float) $s['pure_g'], (float) $s['amount'], (float) $s['price_per_g']] : null,
            ],
        ],
        'print' => $canPrint ? ['default' => route('reports.scrap.print', $q)] : null,
        'xlsx' => $canExport ? route('reports.scrap.export', $q) : null, 'csv' => true,
        'note' => 'من سندات الشراء لمساحة العمل الحالية (السندات المحذوفة مستبعدة). مكافئ عيار 24 = الوزن × العيار ÷ 24. تقرير قراءة فقط لا ينشئ قيودًا.',
        'empty' => 'لا توجد سندات شراء بهذه الفلاتر',
    ];
@endphp
@extends('v2.reports._frame')
