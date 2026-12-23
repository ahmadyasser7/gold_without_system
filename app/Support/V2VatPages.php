<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** بُناة صفحات تقارير ضريبة القيمة المضافة بواجهة V2 (يرسمها الإطار الموحّد v2/reports/_frame). */
class V2VatPages
{
    private static function qs(array $f, array $keys): array
    {
        $o = [];
        foreach ($keys as $k) {
            if (isset($f[$k]) && $f[$k] !== '' && $f[$k] !== null) {
                $o[$k] = $f[$k];
            }
        }

        return $o;
    }

    private static function can(string $route): bool
    {
        return function_exists('current_employee_can_route') ? current_employee_can_route($route) : true;
    }

    private static function d($v): string
    {
        return str_replace('-', '/', substr((string) $v, 0, 10));
    }

    /** النظرة العامة: مخرجات/مدخلات/صافي + تبويبا القيود. */
    public static function overview(array $data, array $f): array
    {
        $s = $data['summary'];
        $q = self::qs($f, ['date_from', 'date_to']);
        $cols = [['l' => 'التاريخ', 't' => 'date'], ['l' => 'رقم القيد', 't' => 'doc'], ['l' => 'المستند', 't' => 'who'], ['l' => 'مدين', 't' => 'm', 'dim0' => true], ['l' => 'دائن', 't' => 'm', 'dim0' => true]];
        $rowsOf = fn (Collection $list) => $list->map(fn ($r) => [self::d($r['date']), $r['entry_no'], [$r['description']], (float) $r['debit'], (float) $r['credit']])->all();
        $foot = fn (array $rows) => ['الإجمالي', null, null, round(array_sum(array_column($rows, 3)), 2), round(array_sum(array_column($rows, 4)), 2)];
        $sales = $rowsOf($data['sales_rows']);
        $purch = $rowsOf($data['purchase_rows']);

        return [
            'key' => 'vat', 'title' => 'تقرير ضريبة القيمة المضافة', 'crumb' => 'ضريبة القيمة المضافة', 'accent' => 'rep-admin',
            'sub' => 'ضريبة المخرجات والمدخلات وصافي الضريبة المستحقة من القيود المرحّلة على حسابي الضريبة.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'صافي الضريبة المستحقة', 'v' => V2Report::fm($s['net_vat']), 's' => 'ر.س · '.((float) $s['net_vat'] >= 0 ? 'مستحقة الدفع' : 'قابلة للاسترداد'), 'tone' => (float) $s['net_vat'] < 0 ? 'neg' : null],
                ['l' => 'ضريبة المبيعات (مخرجات)', 'v' => V2Report::fm($s['output_vat']), 's' => V2Report::fi($s['sales_entries_count']).' قيد'],
                ['l' => 'ضريبة المشتريات (مدخلات)', 'v' => V2Report::fm($s['input_vat']), 's' => V2Report::fi($s['purchase_entries_count']).' قيد'],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
            ],
            'action' => route('reports.vat'),
            'groups' => [
                ['k' => 'sales', 'l' => 'ضريبة المبيعات', 'n' => count($sales), 'unit' => 'قيد', 'cols' => $cols, 'rows' => $sales, 'foot' => $foot($sales)],
                ['k' => 'purch', 'l' => 'ضريبة المشتريات', 'n' => count($purch), 'unit' => 'قيد', 'cols' => $cols, 'rows' => $purch, 'foot' => $foot($purch)],
            ],
            'print' => self::can('reports.vat.print') ? ['default' => route('reports.vat.print', $q)] : null,
            'xlsx' => self::can('reports.vat.export') ? route('reports.vat.export', $q) : null, 'csv' => true,
            'note' => 'صافي موجب = ضريبة مستحقة الدفع لهيئة الزكاة والضريبة والجمارك، وصافي سالب = ضريبة قابلة للاسترداد. محسوبة من القيود المرحّلة فقط.',
        ];
    }

    /** كشف تفصيلي (مبيعات|مشتريات) فاتورة بفاتورة. */
    public static function detail(string $kind, array $data, array $f, Collection $parties, array $types): array
    {
        $sales = $kind === 'sales';
        $rn = $sales ? 'reports.vat-sales-detail' : 'reports.vat-purchases-detail';
        $s = $data['summary'];
        $valKey = $sales ? 'sales_value' : 'purchase_value';
        $netKey = $sales ? 'net_sales' : 'net_purchases';
        $partyKey = $sales ? 'customer_id' : 'supplier_id';
        $typeKey = $sales ? 'sale_type' : 'purchase_type';
        $q = self::qs($f, ['date_from', 'date_to', $partyKey, $typeKey, 'search']);

        $cols = [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => $sales ? 'العميل' : 'المورد / العميل', 't' => 'who'], ['l' => 'الرقم الضريبي', 't' => 'txt', 'cls' => 'mono'], ['l' => $sales ? 'نوعية المبيعات' : 'نوعية المشتريات', 't' => 'txt'],
            ['l' => 'الكمية', 't' => 'n', 'cls' => 'rep-h1'], ['l' => 'الوزن (جم)', 't' => 'g', 'cls' => 'rep-h1'], ['l' => $sales ? 'قيمة المبيعات' : 'قيمة المشتريات', 't' => 'm']];
        if ($sales) {
            $cols[] = ['l' => 'الربح', 't' => 'm', 'cls' => 'rep-h2'];
        }
        array_push($cols, ['l' => 'الضريبة', 't' => 'm'], ['l' => 'قيمة المرتجع', 't' => 'm', 'dim0' => true], ['l' => 'ضريبة المرتجع', 't' => 'm', 'dim0' => true], ['l' => $sales ? 'صافي المبيعات' : 'صافي المشتريات', 't' => 'm'], ['l' => 'صافي الضريبة', 't' => 'm', 'net' => true]);

        $rows = $data['rows']->map(function ($r) use ($sales, $valKey, $netKey) {
            $row = [$r['invoice_no'], self::d($r['date']), [$r['party']], $r['tax_number'] ?: null, $r[$sales ? 'sale_type' : 'purchase_type'] ?? null, (int) $r['qty'], (float) $r['weight_g'], (float) $r[$valKey]];
            if ($sales) {
                $row[] = (float) $r['profit'];
            }

            return array_merge($row, [(float) $r['vat'], (float) $r['returned_value'], (float) $r['returned_vat'], (float) $r[$netKey], (float) $r['net_vat']]);
        })->values()->all();

        $foot = ['الإجمالي ('.$s['invoices_count'].')', null, null, null, null, (int) $s['qty'], (float) $s['weight_g'], (float) $s[$valKey]];
        if ($sales) {
            $foot[] = (float) $s['profit'];
        }
        $foot = array_merge($foot, [(float) $s['vat'], (float) $s['returned_value'], (float) $s['returned_vat'], (float) $s[$netKey], (float) $s['net_vat']]);

        $filters = [
            ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
            ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
            ['t' => 'select', 'name' => $partyKey, 'l' => $sales ? 'العميل' : 'المورد', 'v' => $f[$partyKey] ?? '', 'empty' => $sales ? 'كل العملاء' : 'كل الموردين', 'options' => $parties->pluck('name', 'id')->all()],
        ];
        if (count($types) > 1) {
            $filters[] = ['t' => 'select', 'name' => $typeKey, 'l' => 'النوعية', 'v' => $f[$typeKey] ?? '', 'empty' => 'كل النوعيات', 'options' => $types];
        }
        $filters[] = ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'رقم الفاتورة أو الاسم…'];

        $title = $sales ? 'كشف ضريبة المبيعات التفصيلي' : 'كشف ضريبة المشتريات التفصيلي';
        $kpis = [['l' => 'صافي الضريبة', 'v' => V2Report::fm($s['net_vat']), 's' => 'ر.س · '.V2Report::fi($s['invoices_count']).' فاتورة'],
            ['l' => $sales ? 'قيمة المبيعات' : 'قيمة المشتريات', 'v' => V2Report::fm($s[$valKey]), 's' => 'ر.س']];
        if ($sales) {
            $kpis[] = ['l' => 'قيمة الربح', 'v' => V2Report::fm($s['profit']), 's' => 'ر.س'];
        }
        array_push($kpis, ['l' => 'الضريبة', 'v' => V2Report::fm($s['vat']), 's' => 'ر.س'], ['l' => 'ضريبة المرتجع', 'v' => V2Report::fm($s['returned_vat']), 's' => 'ر.س']);

        return [
            'key' => $rn, 'title' => $title, 'crumb' => $title, 'accent' => $sales ? 'rep-sales' : 'rep-purchases',
            'sub' => 'الفواتير المرحّلة فاتورة بفاتورة مع أعمدة المرتجع والصافي.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => $kpis, 'filters' => $filters, 'action' => route($rn),
            'groups' => [['k' => 'doc', 'l' => 'الفواتير', 'unit' => 'فاتورة', 'cols' => $cols, 'rows' => $rows, 'foot' => $rows ? $foot : null]],
            'print' => self::can($rn.'.print') ? ['default' => route($rn.'.print', $q)] : null,
            'xlsx' => self::can($rn.'.export') ? route($rn.'.export', $q) : null, 'csv' => true,
            'note' => 'الفواتير المرحّلة فقط، لمساحة العمل الحالية. أعمدة المرتجع تخصم مرتجعات كل فاتورة المرحّلة (القيمة والضريبة) ليكون الصافي مطابقًا لأثر القيود على حساب الضريبة.',
        ];
    }
}
