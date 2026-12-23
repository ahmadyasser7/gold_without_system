<?php

namespace App\Support;

use App\Models\Exhibition;
use Illuminate\Support\Collection;

/**
 * بُناة صفحات التقارير بواجهة V2: يحوّلون مخرجات خدمات التقارير الحالية (دون المساس بحساباتها) إلى مصفوفة `$rep`
 * التي يرسمها الإطار الموحّد resources/views/v2/reports/_frame.blade.php (واجهتها موثّقة بأعلى ذلك الملف).
 * كل تجميع هنا مجرد إعادة تقطيع لصفوف الخدمة نفسها، فالمجاميع تساوي مجاميع `summary` الأصلية.
 */
class V2ReportPages
{
    private const MAX_ROWS = 500;

    private const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    private static function r2($n): float
    {
        return round((float) $n, 2);
    }

    /** فلاتر غير فارغة لإلحاقها بروابط الطباعة/التصدير. */
    private static function qs(array $filters, array $keys): array
    {
        $o = [];
        foreach ($keys as $k) {
            if (isset($filters[$k]) && $filters[$k] !== '' && $filters[$k] !== null) {
                $o[$k] = $filters[$k];
            }
        }

        return $o;
    }

    private static function monthLabel(string $ym): string
    {
        [$y, $m] = array_pad(explode('/', $ym), 2, '01');

        return (self::MONTHS[((int) $m) - 1] ?? $m).' '.$y.' · '.$ym;
    }

    private static function can(string $route): bool
    {
        return function_exists('current_employee_can_route') ? current_employee_can_route($route) : true;
    }

    /** صف تجميع [الاسم، فواتير، قطع، مبيعات، تكلفة، ربح، هامش]. */
    private static function aggRow($name, int $docs, int $qty, float $sales, float $cost, float $profit): array
    {
        return [$name, $docs, $qty, self::r2($sales), self::r2($cost), self::r2($profit), V2Report::margin($sales, $profit)];
    }

    private static function aggFoot(array $rows, ?int $docs = null): array
    {
        $col = fn ($i) => array_sum(array_column($rows, $i));
        $s = self::r2($col(3));
        $p = self::r2($col(5));

        return ['الإجمالي', $docs ?? (int) $col(1), (int) $col(2), $s, self::r2($col(4)), $p, V2Report::margin($s, $p)];
    }

    // ───────────────────────────── أرباح المبيعات ─────────────────────────────

    public static function sales(array $data, array $f, Collection $customers, Collection $warehouses): array
    {
        /** @var Collection $rows */
        $rows = $data['rows'];
        $s = $data['summary'];
        $returns = $data['returns'] ?? collect();
        $rs = $data['returns_summary'] ?? ['returns_count' => 0];
        $action = route('reports.sales-profit');

        $RV = (float) $s['returned_value'];
        $RC = self::r2($rows->sum('returned_cost'));
        $NET = self::r2($s['subtotal'] - $RV);
        $COST = self::r2($s['cost'] - $RC);
        $PROF = (float) $s['net_profit'];
        $net = fn (array $r) => [(float) $r['subtotal'] - (float) $r['returned_value'], (float) $r['cost'] - (float) $r['returned_cost'], (float) $r['net_profit']];

        $cols = fn (string $who) => [
            ['l' => $who, 't' => 'who'], ['l' => 'الفواتير', 't' => 'n', 'cls' => 'rep-h2'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h1'],
            ['l' => 'صافي المبيعات', 't' => 'm'], ['l' => 'التكلفة', 't' => 'm'], ['l' => 'الربح', 't' => 'm', 'net' => true], ['l' => 'الهامش', 't' => 'pct'],
        ];
        $drillCols = [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'المبيعات', 't' => 'm'], ['l' => 'التكلفة', 't' => 'm'], ['l' => 'الربح', 't' => 'm'], ['l' => 'الهامش', 't' => 'pct']];

        /** تجميع صفوف الفواتير بمفتاح، مع حفر آخر 7 فواتير لكل مفتاح. */
        $group = function (callable $key, ?callable $label = null, ?callable $btns = null, bool $sortByName = false, bool $desc = true) use ($rows, $net, $drillCols) {
            $by = $rows->groupBy($key);
            $out = [];
            foreach ($by as $k => $list) {
                $sales = $cost = $profit = 0.0;
                foreach ($list as $r) {
                    [$a, $b, $c] = $net($r);
                    $sales += $a;
                    $cost += $b;
                    $profit += $c;
                }
                $name = $label ? $label($k, $list) : (string) $k;
                $out[] = ['k' => (string) $k, 'list' => $list, 'row' => self::aggRow($name, $list->count(), (int) $list->sum('items_count'), $sales, $cost, $profit)];
            }
            usort($out, $sortByName ? ($desc ? fn ($a, $b) => strcmp((string) $b['k'], (string) $a['k']) : fn ($a, $b) => strcmp((string) $a['k'], (string) $b['k'])) : fn ($a, $b) => $b['row'][3] <=> $a['row'][3]);
            $out = array_slice($out, 0, self::MAX_ROWS);
            $table = array_column($out, 'row');
            $drill = [];
            foreach ($out as $i => $o) {
                $last = $o['list']->slice(-7)->reverse()->values();
                $sa = $co = $pr = 0.0;
                $drows = [];
                foreach ($last as $r) {
                    [$a, $b, $c] = $net($r);
                    $sa += $a;
                    $co += $b;
                    $pr += $c;
                    $drows[] = [[$r['invoice_no'], self::can('sales-invoices.show') && ! empty($r['invoice_id']) ? route('sales-invoices.show', $r['invoice_id']) : null], $r['date'], self::r2($a), self::r2($b), self::r2($c), V2Report::margin($a, $c)];
                }
                $drill[$i] = [
                    't' => 'فواتير — '.$o['row'][0],
                    'k' => [['الفواتير', V2Report::fi($o['row'][1])], ['صافي المبيعات', V2Report::fm($o['row'][3])], ['الربح', V2Report::fm($o['row'][5])], ['الهامش', number_format($o['row'][6], 1).'%']],
                    'cols' => $drillCols, 'rows' => $drows,
                    'foot' => ['آخر '.$last->count().' فواتير من '.$o['row'][1], null, self::r2($sa), self::r2($co), self::r2($pr), V2Report::margin($sa, $pr)],
                    'btns' => $btns ? $btns($o) : [],
                ];
            }

            return [$table, $drill];
        };

        $search = fn (string $name) => $action.'?'.http_build_query(array_merge(self::qs($f, ['date_from', 'date_to', 'warehouse_id', 'source_type']), ['search' => $name])).'#g-doc';

        // العميل
        [$byCust, $drCust] = $group(fn ($r) => $r['party'], null, function ($o) use ($search) {
            $first = $o['list']->first();
            $b = [];
            if (! empty($first['customer_id']) && self::can('customer-statement')) {
                $b[] = ['فتح كشف الحساب', 'ui-btn--primary', route('customer-statement', ['customer_id' => $first['customer_id']])];
            }
            $b[] = ['كل فواتيره في السجل', 'ui-btn--soft', $search($o['row'][0])];

            return $b;
        });
        foreach ($byCust as $i => $r) {
            $first = $rows->firstWhere('party', $r[0]);
            $byCust[$i][0] = [$r[0], null, ! empty($first['customer_id']) && self::can('customers.show') ? route('customers.show', $first['customer_id']) : null];
        }
        // البائع
        [$bySeller, $drSeller] = $group(fn ($r) => $r['seller'] ?? '—');
        // يومي / شهري
        [$byDay, $drDay] = $group(fn ($r) => $r['date'], null, null, true, true);
        [$byMon, $drMon] = $group(fn ($r) => substr($r['date'], 0, 7), fn ($k) => self::monthLabel($k), null, true, true);
        // التصنيف (من by_category المُضاف بالخدمة)
        $byCat = [];
        foreach (($data['by_category'] ?? collect()) as $c) {
            $sales = (float) $c['subtotal'] - (float) $c['returned_value'];
            $cost = (float) $c['cost'] - (float) $c['returned_cost'];
            $byCat[] = self::aggRow($c['name'], $c['invoices_count'], $c['items_count'], $sales, $cost, $sales - $cost);
        }
        usort($byCat, fn ($a, $b) => $b[3] <=> $a[3]);

        // سجل الفواتير (الأحدث أولًا) + المرتجعات
        $docsAll = $rows->reverse()->values();
        $docs = $docsAll->take(self::MAX_ROWS)->map(function ($r) use ($net) {
            [$a, $b, $c] = $net($r);

            return [
                [$r['invoice_no'], self::can('sales-invoices.show') && ! empty($r['invoice_id']) ? route('sales-invoices.show', $r['invoice_id']) : null], $r['date'],
                [$r['party']], $r['seller'] ?? '—', [$r['source_type'], $r['source_type'] === 'مباشر' ? 'neutral' : 'info'],
                (int) $r['items_count'], self::r2($a), self::r2($b), self::r2($c), V2Report::margin($a, $c),
            ];
        })->all();
        $docsShown = count($docs);
        $docFoot = ['الإجمالي'.($docsShown < $docsAll->count() ? ' ('.$docsShown.' معروضة)' : ''), null, null, null, null, array_sum(array_column($docs, 5)), self::r2(array_sum(array_column($docs, 6))), self::r2(array_sum(array_column($docs, 7))), self::r2(array_sum(array_column($docs, 8))), V2Report::margin(array_sum(array_column($docs, 6)), array_sum(array_column($docs, 8)))];

        $retRows = $returns->map(fn ($r) => [
            [$r['return_no'], self::can('sales-returns.show') && ! empty($r['return_id']) ? route('sales-returns.show', $r['return_id']) : null], $r['date'], $r['invoice_no'], [$r['party']],
            (int) $r['items_count'], (float) $r['value'], (float) $r['cost'], (float) $r['profit_reversed'], $r['settlement'],
        ])->all();

        // كيف حُسب الرقم: المصدر → المبيعات/التكلفة/الربح ثم يُطرح المرتجع
        $srcRows = [];
        $parts = [];
        $grossSales = (float) $s['subtotal'];
        foreach (['مباشر', 'من سند أمانة'] as $src) {
            $l = $rows->where('source_type', $src);
            $a = self::r2($l->sum('subtotal'));
            $b = self::r2($l->sum('cost'));
            $srcRows[] = [$src, V2Report::fm($a), V2Report::fm($b), V2Report::fm($a - $b), number_format(V2Report::margin($a, $a - $b), 1).'%'];
            $parts[] = [$src, $grossSales > 0 ? $a / $grossSales * 100 : 0];
        }
        $srcRows[] = ['يُطرح: مرتجعات البيع', '('.V2Report::fm($RV).')', '('.V2Report::fm($RC).')', '('.V2Report::fm($RV - $RC).')', '—', 'neg' => true];

        $q = self::qs($f, ['date_from', 'date_to', 'customer_id', 'warehouse_id', 'source_type', 'search']);
        $pItems = route('reports.sales-profit.print', $q + ['mode' => 'items']);
        $pOver = route('reports.sales-profit.print', $q + ['mode' => 'overview']);

        $groups = [
            ['k' => 'customer', 'l' => 'حسب العميل', 'unit' => 'عميل', 'cols' => $cols('العميل'), 'rows' => $byCust, 'foot' => self::aggFoot($byCust, (int) $s['invoices_count']), 'drill' => $drCust, 'print' => $pOver],
            ['k' => 'item', 'l' => 'حسب التصنيف', 'unit' => 'تصنيف', 'cols' => $cols('التصنيف'), 'rows' => $byCat, 'foot' => self::aggFoot($byCat, (int) $s['invoices_count']), 'print' => $pOver, 'note' => 'تُوزَّع قيمة الفاتورة على تصنيفات أسطرها، لذا قد تظهر الفاتورة الواحدة في أكثر من تصنيف (الإجمالي يحسبها مرة واحدة).'],
            ['k' => 'user', 'l' => 'حسب البائع', 'unit' => 'بائع', 'cols' => $cols('البائع'), 'rows' => $bySeller, 'foot' => self::aggFoot($bySeller), 'drill' => $drSeller, 'print' => $pOver],
            ['k' => 'day', 'l' => 'يومي', 'unit' => 'يوم', 'cols' => $cols('اليوم'), 'rows' => $byDay, 'foot' => self::aggFoot($byDay), 'drill' => $drDay, 'fnote' => 'الأحدث أولًا', 'print' => $pOver],
            ['k' => 'month', 'l' => 'شهري', 'unit' => 'شهر', 'cols' => $cols('الشهر'), 'rows' => $byMon, 'foot' => self::aggFoot($byMon), 'drill' => $drMon, 'print' => $pOver],
            ['k' => 'doc', 'l' => 'سجل الفواتير', 'unit' => 'فاتورة', 'total' => $docsAll->count(), 'fnote' => $docsShown < $docsAll->count() ? 'أحدث '.$docsShown.' فاتورة — صدّر Excel للباقي' : '', 'print' => $pItems,
                'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'العميل', 't' => 'who'], ['l' => 'البائع', 't' => 'txt', 'cls' => 'rep-h3'], ['l' => 'المصدر', 't' => 'chip'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h1'], ['l' => 'المبيعات', 't' => 'm'], ['l' => 'التكلفة', 't' => 'm'], ['l' => 'الربح', 't' => 'm', 'net' => true], ['l' => 'الهامش', 't' => 'pct']],
                'rows' => $docs, 'foot' => $docFoot, 'note' => 'مبالغ كل فاتورة بعد خصم مرتجعاتها.'],
            ['k' => 'ret', 'l' => 'المرتجعات', 'n' => count($retRows), 'unit' => 'مرتجع', 'print' => $pItems,
                'cols' => [['l' => 'المرتجع', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'العميل', 't' => 'who'], ['l' => 'القطع', 't' => 'n'], ['l' => 'المبيعات المعكوسة', 't' => 'm'], ['l' => 'التكلفة', 't' => 'm'], ['l' => 'الربح المعكوس', 't' => 'm', 'net' => true], ['l' => 'التسوية', 't' => 'txt']],
                'rows' => $retRows, 'foot' => ['الإجمالي', null, null, null, array_sum(array_column($retRows, 4)), self::r2(array_sum(array_column($retRows, 5))), self::r2(array_sum(array_column($retRows, 6))), self::r2(array_sum(array_column($retRows, 7))), null],
                'note' => 'المرتجع يُنقص المبيعات والربح في التبويبات الأخرى؛ «الربح المعكوس» = قيمة المرتجع − تكلفته. المرتجعات هنا بتاريخ المرتجع نفسه.'],
        ];

        return [
            'key' => 'sales-profit', 'title' => 'المبيعات والأرباح', 'crumb' => 'المبيعات والأرباح', 'accent' => 'rep-sales',
            'sub' => 'فواتير البيع المرحّلة ناقص المرتجعات، بتكلفة القطعة وقت البيع (لا بتكلفتها اليوم). المبالغ قبل الضريبة.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'صافي المبيعات', 'v' => V2Report::fm($NET), 's' => 'ر.س · '.V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null)],
                ['l' => 'تكلفة المبيعات', 'v' => V2Report::fm($COST), 's' => 'ر.س · تكلفة القطع المباعة'],
                ['l' => 'مجمل الربح', 'v' => V2Report::fm($PROF), 's' => 'ر.س · '.V2Report::fi($s['invoices_count']).' فاتورة · '.V2Report::fi($rs['returns_count'] ?? 0).' مرتجع', 'tone' => $PROF < 0 ? 'neg' : 'pos'],
                ['l' => 'هامش الربح', 'v' => number_format(V2Report::margin($NET, $PROF), 1).'%', 's' => 'مجمل الربح ÷ صافي المبيعات'],
            ],
            'how' => [
                'cols' => ['المصدر', 'صافي المبيعات', 'التكلفة', 'الربح', 'الهامش'], 'rows' => $srcRows,
                'foot' => ['الصافي', V2Report::fm($NET), V2Report::fm($COST), V2Report::fm($PROF), number_format(V2Report::margin($NET, $PROF), 1).'%'],
                'share' => ['t' => 'حصة كل مصدر من المبيعات', 'parts' => $parts],
                'note' => 'التكلفة هي تكلفة القطعة المسجَّلة لحظة البيع. الفاتورة الملغاة والمسودة لا تُحسبان. المرتجع يُنقص المبيعات والتكلفة بقيمته (أسطر المصدر قبل خصم المرتجع).',
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'customer_id', 'l' => 'العميل', 'v' => $f['customer_id'] ?? '', 'empty' => 'كل العملاء', 'options' => $customers->pluck('name', 'id')->all()],
                ['t' => 'select', 'name' => 'warehouse_id', 'l' => 'المستودع', 'v' => $f['warehouse_id'] ?? '', 'empty' => 'كل المستودعات', 'options' => $warehouses->mapWithKeys(fn ($w) => [$w->id => $w->name.' ('.$w->code.')'])->all()],
                ['t' => 'select', 'name' => 'source_type', 'l' => 'المصدر', 'v' => $f['source_type'] ?? '', 'empty' => 'كل المصادر', 'options' => ['direct' => 'مباشر', 'quotation' => 'من سند أمانة']],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'رقم الفاتورة أو اسم العميل…'],
            ],
            'action' => $action, 'groups' => $groups,
            'print' => self::can('reports.sales-profit.print') ? ['default' => $pOver, 'extra' => [['الفواتير الخاسرة فقط', route('reports.sales-profit.print', $q + ['mode' => 'losses']), 'مرتجعات/خسائر']]] : null,
            'xlsx' => self::can('reports.sales-profit.export') ? route('reports.sales-profit.export', $q) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'sales_profit_report']) : null,
            'note' => 'التكلفة هي تكلفة القطعة وقت بيعها. المرتجعات تُطرح في التجميعات كلها وتظهر منفصلة في «المرتجعات». الفاتورة الملغاة لا تُحسب. Enter يفتح تفاصيل الصف.',
        ];
    }

    // ───────────────────────────── المشتريات ─────────────────────────────

    public static function purchases(array $data, array $f, Collection $suppliers): array
    {
        /** @var Collection $rows */
        $rows = $data['rows'];
        $s = $data['summary'];
        $action = route('reports.purchases');
        $net = (float) $s['net_total'];

        $cols = fn (string $who) => [
            ['l' => $who, 't' => 'who'], ['l' => 'الفواتير', 't' => 'n', 'cls' => 'rep-h3'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h2'], ['l' => 'الوزن (جم)', 't' => 'g', 'cls' => 'rep-h2'],
            ['l' => 'المشتريات', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm', 'cls' => 'rep-h1'], ['l' => 'المرتجعات', 't' => 'm', 'dim0' => true], ['l' => 'الصافي', 't' => 'm', 'net' => true], ['l' => 'الحصة', 't' => 'share'],
        ];
        $agg = function (Collection $list, $name) use ($net) {
            $nt = self::r2($list->sum('net_total'));

            return [$name, $list->count(), (int) $list->sum('items_count'), round((float) $list->sum('weight_g'), 3), self::r2($list->sum('subtotal')), self::r2($list->sum('tax')), self::r2($list->sum('returned_value')), $nt, $net > 0 ? $nt / $net * 100 : 0];
        };
        $foot = fn (array $r) => ['الإجمالي', (int) array_sum(array_column($r, 1)), (int) array_sum(array_column($r, 2)), round(array_sum(array_column($r, 3)), 3), self::r2(array_sum(array_column($r, 4))), self::r2(array_sum(array_column($r, 5))), self::r2(array_sum(array_column($r, 6))), self::r2(array_sum(array_column($r, 7))), $net > 0 ? 100 : 0];
        $drillCols = [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'القطع', 't' => 'n'], ['l' => 'الوزن', 't' => 'g'], ['l' => 'المبلغ', 't' => 'm']];

        $bySup = $rows->groupBy('party')->map(fn ($l, $k) => ['list' => $l, 'row' => $agg($l, $k)])->sortByDesc(fn ($x) => $x['row'][7])->values()->take(self::MAX_ROWS);
        $drill = [];
        foreach ($bySup as $i => $o) {
            $last = $o['list']->slice(-6)->reverse()->values();
            $drill[$i] = [
                't' => 'فواتير '.$o['row'][0],
                'k' => [['الفواتير', V2Report::fi($o['row'][1])], ['الصافي', V2Report::fm($o['row'][7])], ['الوزن (جم)', V2Report::fm($o['row'][3], 3)], ['الحصة', number_format($o['row'][8], 1).'%']],
                'cols' => $drillCols,
                'rows' => $last->map(fn ($r) => [$r['invoice_no'], $r['date'], (int) $r['items_count'], (float) $r['weight_g'], (float) $r['total']])->all(),
                'foot' => ['آخر '.$last->count().' من '.$o['row'][1], null, (int) $last->sum('items_count'), round((float) $last->sum('weight_g'), 3), self::r2($last->sum('total'))],
                'btns' => [['كل فواتيره في السجل', 'ui-btn--soft', $action.'?'.http_build_query(array_merge(self::qs($f, ['date_from', 'date_to']), ['search' => $o['row'][0]])).'#g-doc']],
            ];
        }
        $supRows = $bySup->pluck('row')->all();

        $byMon = $rows->groupBy(fn ($r) => substr($r['date'], 0, 7))->sortKeysDesc()->map(fn ($l, $k) => $agg($l, self::monthLabel($k)))->values()->all();
        $docsAll = $rows->reverse()->values();
        $docs = $docsAll->take(self::MAX_ROWS)->map(fn ($r) => [$r['invoice_no'], $r['date'], [$r['party']], (int) $r['items_count'], (float) $r['weight_g'], (float) $r['subtotal'], (float) $r['tax'], (float) $r['total'], (float) $r['returned_value'], (float) $r['net_total']])->all();
        $retInv = $rows->filter(fn ($r) => $r['returned_count'] > 0)->reverse()->values()->map(fn ($r) => [$r['invoice_no'], $r['date'], [$r['party']], (int) $r['returned_count'], (float) $r['total'], (float) $r['returned_value']])->all();

        $top = $s['suppliers_count'] ? ($data['supplier_breakdown']->first() ?? null) : null;
        $topShare = $top && $s['total'] > 0 ? $top['value'] / $s['total'] * 100 : 0;
        $q = self::qs($f, ['date_from', 'date_to', 'supplier_id', 'search']);
        $print = route('reports.purchases.print', $q);

        return [
            'key' => 'purchases', 'title' => 'تقرير المشتريات', 'crumb' => 'المشتريات', 'accent' => 'rep-purchases',
            'sub' => 'فواتير الشراء المرحّلة ناقص مرتجعات الشراء. الوزن والقطع من أسطر الفواتير.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'صافي المشتريات', 'v' => V2Report::fm($s['net_total']), 's' => 'ر.س · الإجمالي ناقص المرتجعات'],
                ['l' => 'المشتريات', 'v' => V2Report::fm($s['total']), 's' => V2Report::fi($s['invoices_count']).' فاتورة · '.V2Report::fm($s['weight_g'], 3).' جم'],
                ['l' => 'المرتجعات', 'v' => V2Report::fm($s['returned_value']), 's' => 'ر.س'],
                ['l' => 'الضريبة (مدخلات)', 'v' => V2Report::fm($s['tax']), 's' => 'ر.س · المجموع الفرعي '.V2Report::fm($s['subtotal'])],
                ['l' => 'أكبر مورد', 'v' => number_format($topShare, 1).'%', 's' => $top['name'] ?? '—'],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'supplier_id', 'l' => 'المورد', 'v' => $f['supplier_id'] ?? '', 'empty' => 'كل الموردين', 'options' => $suppliers->pluck('name', 'id')->all()],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'رقم الفاتورة أو اسم المورد…'],
            ],
            'action' => $action,
            'groups' => [
                ['k' => 'sup', 'l' => 'حسب المورد', 'unit' => 'مورد', 'cols' => $cols('المورد'), 'rows' => $supRows, 'foot' => $foot($supRows), 'drill' => $drill],
                ['k' => 'mon', 'l' => 'شهري', 'unit' => 'شهر', 'cols' => $cols('الشهر'), 'rows' => $byMon, 'foot' => $foot($byMon)],
                ['k' => 'doc', 'l' => 'سجل الفواتير', 'unit' => 'فاتورة', 'total' => $docsAll->count(), 'fnote' => count($docs) < $docsAll->count() ? 'أحدث '.count($docs).' فاتورة — صدّر Excel للباقي' : '',
                    'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'المورد', 't' => 'who'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h1'], ['l' => 'الوزن (جم)', 't' => 'g', 'cls' => 'rep-h1'], ['l' => 'المجموع الفرعي', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm'], ['l' => 'الإجمالي', 't' => 'm'], ['l' => 'المرتجع', 't' => 'm', 'dim0' => true], ['l' => 'الصافي', 't' => 'm', 'net' => true]],
                    'rows' => $docs, 'foot' => ['الإجمالي', null, null, array_sum(array_column($docs, 3)), round(array_sum(array_column($docs, 4)), 3), self::r2(array_sum(array_column($docs, 5))), self::r2(array_sum(array_column($docs, 6))), self::r2(array_sum(array_column($docs, 7))), self::r2(array_sum(array_column($docs, 8))), self::r2(array_sum(array_column($docs, 9)))]],
                ['k' => 'ret', 'l' => 'فواتير بمرتجعات', 'n' => count($retInv), 'unit' => 'فاتورة',
                    'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'المورد', 't' => 'who'], ['l' => 'قطع مرتجعة', 't' => 'n'], ['l' => 'إجمالي الفاتورة', 't' => 'm'], ['l' => 'قيمة المرتجع', 't' => 'm', 'net' => true]],
                    'rows' => $retInv, 'foot' => ['الإجمالي', null, null, array_sum(array_column($retInv, 3)), self::r2(array_sum(array_column($retInv, 4))), self::r2(array_sum(array_column($retInv, 5)))],
                    'note' => 'تُحتسب قيمة المرتجع بتكلفة الأسطر المُرجَعة، وتُخصم من إجمالي الفاتورة لإعطاء الصافي.'],
            ],
            'print' => self::can('reports.purchases.print') ? ['default' => $print] : null,
            'xlsx' => self::can('reports.purchases.export') ? route('reports.purchases.export', $q) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'purchases_report']) : null,
            'note' => 'الفاتورة الملغاة والمسودة لا تُحسب. «الحصة» = صافي المورد ÷ صافي المشتريات. Enter: فواتير المورد.',
        ];
    }

    // ───────────────────────────── سندات العرض ─────────────────────────────

    public static function offers(array $data, array $f): array
    {
        $s = $data['summary'];
        $action = route('reports.offer-vouchers');
        $unpaid = $data['unpaid_items'];
        $items = $data['items'];
        $due = (float) $s['payable_value'];
        $issued = (float) $s['items_issued_value'];
        $q = self::qs($f, ['date_from', 'date_to', 'party_type', 'payout_status', 'search']);

        // أعمار المستحق: قيمة المتبقي لكل فئة
        $agingRows = [];
        foreach ($data['aging_buckets'] as $label => $count) {
            $v = self::r2($unpaid->where('aging_bucket', $label)->sum('remaining_amount'));
            $agingRows[] = [$label, (int) $count, $v, $due > 0 ? $v / $due * 100 : 0];
        }
        $unknown = $unpaid->where('aging_bucket', 'غير معروف');
        if ($unknown->count()) {
            $v = self::r2($unknown->sum('remaining_amount'));
            $agingRows[] = ['غير معروف', $unknown->count(), $v, $due > 0 ? $v / $due * 100 : 0];
        }
        $tone = ['مسدّد' => 'done', 'مسدد' => 'done', 'جزئي' => 'info', 'مسدد جزئيًا' => 'info', 'غير مسدّد' => 'alert', 'غير مسدد' => 'alert'];
        $stRows = $items->groupBy('payout_status_label')->map(fn ($l, $k) => [[$k === '—' ? 'قيد الانتظار (لم تُسوَّ)' : $k, $tone[$k] ?? 'wait'], $l->count(), self::r2($l->sum('cost')), $issued > 0 ? $l->sum('cost') / $issued * 100 : 0])->values()->all();

        $dueRows = $unpaid->map(fn ($x) => [
            $x['voucher_no'], [$x['party']], ($x['item_name'] ?: '—').' · '.$x['item_code'], (float) $x['total_due'], (float) $x['paid_amount'], (float) $x['remaining_amount'],
            $x['sale_invoice_no'] ?: '—', $x['sold_at'], $x['days_open'],
        ])->take(self::MAX_ROWS)->all();

        $byVoucher = $items->groupBy('voucher_no');
        $vchRows = $data['vouchers']->filter(fn ($v) => empty($f['payout_status']) || $byVoucher->has($v->voucher_no))->map(function ($v) use ($byVoucher) {
            $l = $byVoucher->get($v->voucher_no, collect());
            $rem = self::r2($l->sum('remaining_amount'));
            $paid = self::r2($l->sum('paid_amount'));
            $settled = $l->filter(fn ($x) => $x['payout_status_label'] !== '—');
            $chip = $settled->isEmpty() ? ['مفتوح', 'wait'] : ($rem > 0.009 ? ($paid > 0 ? ['مسدد جزئيًا', 'info'] : ['غير مسدد', 'alert']) : ['مسدد', 'done']);

            return [
                [$v->voucher_no, self::can('offer-vouchers.show') ? route('offer-vouchers.show', $v) : null], $v->voucher_date?->format('Y/m/d'), [$v->partyName()],
                (int) $v->lines_count, (float) $v->subtotal, $paid, $rem, $chip,
            ];
        })->reverse()->values()->take(self::MAX_ROWS)->all();

        $parRows = $data['parties_open']->map(fn ($p) => [[$p['party']], $p['party_type'], (int) $p['count'], (float) $p['paid'], (float) $p['value']])->all();

        $print = fn (string $mode) => route('reports.offer-vouchers.print', $q + ['mode' => $mode]);

        return [
            'key' => 'offer-vouchers', 'title' => 'تقرير سندات العرض', 'crumb' => 'سندات العرض', 'accent' => 'rep-sales',
            'sub' => 'القطع الصادرة على سندات عرض: المباع منها والمسدَّد والمتبقي على كل طرف.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'قيمة القطع الصادرة', 'v' => V2Report::fm($issued), 's' => V2Report::fi($s['issued_count']).' سند · '.V2Report::fi($s['items_issued_count']).' قطعة · ر.س'],
                ['l' => 'قيمة القطع المباعة', 'v' => V2Report::fm($s['items_sold_value']), 's' => number_format($issued > 0 ? $s['items_sold_value'] / $issued * 100 : 0, 1).'% من الصادر · '.V2Report::fi($s['items_sold_count']).' قطعة'],
                ['l' => 'المسدَّد', 'v' => V2Report::fm($s['items_paid_value']), 's' => 'ر.س · من المستحق '.V2Report::fm($s['items_due_value']), 'tone' => 'pos'],
                ['l' => 'مستحق حاليًا', 'v' => V2Report::fm($due), 's' => V2Report::fi($s['parties_with_open']).' أطراف عليها مستحقات', 'tone' => $due > 0 ? 'neg' : null],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'party_type', 'l' => 'نوع الطرف', 'v' => $f['party_type'] ?? '', 'empty' => 'الكل', 'options' => ['customer' => 'عميل', 'supplier' => 'مورد']],
                ['t' => 'select', 'name' => 'payout_status', 'l' => 'حالة التسوية', 'v' => $f['payout_status'] ?? '', 'empty' => 'كل الحالات', 'options' => ['paid' => 'مسدّد', 'partial' => 'مسدد جزئيًا', 'unpaid' => 'غير مسدّد']],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'رقم السند أو اسم الطرف…'],
            ],
            'action' => $action,
            'groups' => [
                ['k' => 'ov', 'l' => 'ملخص', 'unit' => 'فئة', 'print' => $print('overview'), 'finfo' => '', 'panels' => [
                    ['t' => 'المستحق حسب مدة الاستحقاق (منذ البيع)', 'cols' => [['l' => 'المدة', 't' => 'who'], ['l' => 'القطع', 't' => 'n'], ['l' => 'المتبقي', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $agingRows, 'foot' => ['الإجمالي', (int) array_sum(array_column($agingRows, 1)), self::r2(array_sum(array_column($agingRows, 2))), $due > 0 ? 100 : 0]],
                    ['t' => 'حالة تسوية القطع', 'cols' => [['l' => 'الحالة', 't' => 'chip'], ['l' => 'القطع', 't' => 'n'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $stRows, 'foot' => ['الإجمالي', (int) array_sum(array_column($stRows, 1)), self::r2(array_sum(array_column($stRows, 2))), $issued > 0 ? 100 : 0]],
                ]],
                ['k' => 'due', 'l' => 'القطع المستحقة', 'n' => $unpaid->count(), 'unit' => 'قطعة', 'print' => $print('unpaid'), 'total' => $unpaid->count(),
                    'cols' => [['l' => 'السند', 't' => 'doc'], ['l' => 'الطرف', 't' => 'who'], ['l' => 'القطعة', 't' => 'txt'], ['l' => 'الاستحقاق', 't' => 'm'], ['l' => 'المدفوع', 't' => 'm'], ['l' => 'المتبقي', 't' => 'm', 'net' => true], ['l' => 'فاتورة البيع', 't' => 'doc', 'cls' => 'rep-h2'], ['l' => 'تاريخ البيع', 't' => 'date', 'cls' => 'rep-h1'], ['l' => 'أيام الاستحقاق', 't' => 'n']],
                    'rows' => $dueRows, 'foot' => ['الإجمالي', null, null, self::r2(array_sum(array_column($dueRows, 3))), self::r2(array_sum(array_column($dueRows, 4))), self::r2(array_sum(array_column($dueRows, 5))), null, null, null]],
                ['k' => 'vch', 'l' => 'السندات', 'n' => count($vchRows), 'unit' => 'سند', 'print' => $print('all_vouchers'),
                    'cols' => [['l' => 'السند', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'الطرف', 't' => 'who'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h2'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'المدفوع', 't' => 'm'], ['l' => 'المتبقي', 't' => 'm', 'net' => true], ['l' => 'الحالة', 't' => 'chip']],
                    'rows' => $vchRows, 'foot' => ['الإجمالي', null, null, (int) array_sum(array_column($vchRows, 3)), self::r2(array_sum(array_column($vchRows, 4))), self::r2(array_sum(array_column($vchRows, 5))), self::r2(array_sum(array_column($vchRows, 6))), null],
                    'note' => 'المدفوع والمتبقي من تسوية قطع كل سند (دفعة فورية + سندات صرف مرحّلة + نصيب البيع).'],
                ['k' => 'par', 'l' => 'أرصدة الأطراف', 'n' => count($parRows), 'unit' => 'طرف', 'print' => $print('party'),
                    'cols' => [['l' => 'الطرف', 't' => 'who'], ['l' => 'النوع', 't' => 'txt'], ['l' => 'قطع مستحقة', 't' => 'n'], ['l' => 'المسدَّد', 't' => 'm'], ['l' => 'المتبقي', 't' => 'm', 'net' => true]],
                    'rows' => $parRows, 'foot' => ['الإجمالي', null, (int) array_sum(array_column($parRows, 2)), self::r2(array_sum(array_column($parRows, 3))), self::r2(array_sum(array_column($parRows, 4)))]],
            ],
            'print' => self::can('reports.offer-vouchers.print') ? ['default' => $print('overview'), 'all' => $print('items')] : null,
            'xlsx' => self::can('reports.offer-vouchers.export') ? route('reports.offer-vouchers.export', $q + ['mode' => 'items']) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'offer_vouchers_report']) : null,
            'note' => 'القطعة تُعدّ «مستحقة» بعد بيعها وقبل سداد حصة صاحبها كاملةً. أيام الاستحقاق من تاريخ البيع. السند المفتوح (لم تُبع قطعه) لا يظهر في المستحق.',
        ];
    }

    // ───────────────────────────── سندات الأمانة ─────────────────────────────

    public static function consignment(array $data, array $f, Collection $customers): array
    {
        $s = $data['summary'];
        $action = route('reports.consignment');
        $open = $data['open_items'];
        $issued = (float) $s['items_issued_value'];
        $openVal = (float) $s['open_value'];
        $q = self::qs($f, ['date_from', 'date_to', 'customer_id', 'search']);

        $buckets = [];
        foreach ($data['aging_buckets'] as $label => $count) {
            $v = self::r2($open->where('aging_bucket', $label)->sum('unit_price'));
            $buckets[] = [$label, (int) $count, $v, $openVal > 0 ? $v / $openVal * 100 : 0];
        }
        $tone = ['draft' => 'wait', 'sent' => 'wait', 'approved' => 'wait', 'expired' => 'neutral', 'converted' => 'done', 'canceled' => 'neutral'];
        $labelToStatus = array_flip(\App\Services\ConsignmentReportService::QUOTATION_STATUS_LABELS);
        $stRows = collect($data['status_breakdown'])->map(fn ($x) => [[$x['label'], $tone[$labelToStatus[$x['label']] ?? ''] ?? 'neutral'], $x['count'], (float) $x['value'], $issued > 0 ? 0 : 0])->all();
        $stTotal = array_sum(array_column($stRows, 2));
        foreach ($stRows as $i => $r) {
            $stRows[$i][3] = $stTotal > 0 ? $r[2] / $stTotal * 100 : 0;
        }

        $openRows = $open->map(fn ($x) => [$x['quotation_no'], [$x['customer']], ($x['item_name'] ?: '—').' · '.$x['item_code'], (float) $x['unit_price'], $x['issued_at'], (int) $x['days_open']])->take(self::MAX_ROWS)->all();
        $qs = $data['quotations'];
        $vch = $qs->reverse()->values()->take(self::MAX_ROWS)->map(fn ($v) => [
            [$v->quotation_no, self::can('quotations.show') ? route('quotations.show', $v) : null], $v->created_at?->format('Y/m/d'), [$v->customer?->name ?? '—'],
            (int) $v->lines_count, (float) $v->total, [\App\Services\ConsignmentReportService::QUOTATION_STATUS_LABELS[$v->status] ?? $v->status, $tone[$v->status] ?? 'neutral'],
        ])->all();
        $cus = $data['customers_open']->map(fn ($c) => [[$c['customer']], (int) $c['count'], (float) $c['value']])->all();
        $print = fn (string $mode) => route('reports.consignment.print', $q + ['mode' => $mode]);

        return [
            'key' => 'consignment', 'title' => 'تقرير سندات الأمانة', 'crumb' => 'سندات الأمانة', 'accent' => 'rep-sales',
            'sub' => 'القطع المحجوزة للعملاء بسندات أمانة: ما بقي محجوزًا وما تحوّل إلى بيع وما أُرجع.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'محجوز حاليًا', 'v' => V2Report::fm($openVal), 's' => V2Report::fi($s['open_count']).' قطعة · '.V2Report::fi($s['customers_with_open']).' عملاء'],
                ['l' => 'قيمة القطع الصادرة', 'v' => V2Report::fm($issued), 's' => V2Report::fi($s['issued_count']).' سند · '.V2Report::fi($s['items_issued_count']).' قطعة'],
                ['l' => 'المحوَّل إلى بيع', 'v' => V2Report::fm($s['items_sold_value']), 's' => number_format($issued > 0 ? $s['items_sold_value'] / $issued * 100 : 0, 1).'% من الصادر · '.V2Report::fi($s['items_sold_count']).' قطعة', 'tone' => 'pos'],
                ['l' => 'المُرجَع', 'v' => V2Report::fm($s['items_returned_value']), 's' => number_format($issued > 0 ? $s['items_returned_value'] / $issued * 100 : 0, 1).'% من الصادر · '.V2Report::fi($s['items_returned_count']).' قطعة'],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'customer_id', 'l' => 'العميل', 'v' => $f['customer_id'] ?? '', 'empty' => 'كل العملاء', 'options' => $customers->pluck('name', 'id')->all()],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'رقم السند أو اسم العميل…'],
            ],
            'action' => $action,
            'groups' => [
                ['k' => 'ov', 'l' => 'ملخص', 'unit' => 'فئة', 'print' => $print('overview'), 'panels' => [
                    ['t' => 'المحجوز حسب مدة الحجز', 'cols' => [['l' => 'المدة', 't' => 'who'], ['l' => 'القطع', 't' => 'n'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $buckets, 'foot' => ['الإجمالي', (int) array_sum(array_column($buckets, 1)), self::r2(array_sum(array_column($buckets, 2))), $openVal > 0 ? 100 : 0]],
                    ['t' => 'حالة السندات', 'cols' => [['l' => 'الحالة', 't' => 'chip'], ['l' => 'السندات', 't' => 'n'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $stRows, 'foot' => ['الإجمالي', (int) array_sum(array_column($stRows, 1)), self::r2($stTotal), $stTotal > 0 ? 100 : 0]],
                ]],
                ['k' => 'open', 'l' => 'القطع المحجوزة', 'n' => $open->count(), 'unit' => 'قطعة', 'print' => $print('items'), 'total' => $open->count(),
                    'cols' => [['l' => 'السند', 't' => 'doc'], ['l' => 'العميل', 't' => 'who'], ['l' => 'القطعة', 't' => 'txt'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'تاريخ الإصدار', 't' => 'date'], ['l' => 'أيام الحجز', 't' => 'n', 'net' => true]],
                    'rows' => $openRows, 'foot' => ['الإجمالي', null, null, self::r2(array_sum(array_column($openRows, 3))), null, null]],
                ['k' => 'vch', 'l' => 'السندات', 'n' => $qs->count(), 'unit' => 'سند', 'print' => $print('all_vouchers'),
                    'cols' => [['l' => 'السند', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'العميل', 't' => 'who'], ['l' => 'القطع', 't' => 'n', 'cls' => 'rep-h2'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'الحالة', 't' => 'chip']],
                    'rows' => $vch, 'foot' => ['الإجمالي', null, null, (int) array_sum(array_column($vch, 3)), self::r2(array_sum(array_column($vch, 4))), null]],
                ['k' => 'cus', 'l' => 'أرصدة العملاء', 'n' => count($cus), 'unit' => 'عميل', 'print' => $print('overview'),
                    'cols' => [['l' => 'العميل', 't' => 'who'], ['l' => 'قطع محجوزة', 't' => 'n'], ['l' => 'القيمة', 't' => 'm', 'net' => true]],
                    'rows' => $cus, 'foot' => ['الإجمالي', (int) array_sum(array_column($cus, 1)), self::r2(array_sum(array_column($cus, 2)))]],
            ],
            'print' => self::can('reports.consignment.print') ? ['default' => $print('overview'), 'all' => $print('items'), 'extra' => [['القطع المتأخرة', $print('overdue'), 'أكثر من المدة']]] : null,
            'xlsx' => self::can('reports.consignment.export') ? route('reports.consignment.export', $q + ['mode' => 'items']) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'consignment_report']) : null,
            'note' => 'القطعة المحجوزة بسند أمانة مُخرَجة من المتاح للبيع لكنها تبقى في المخزون بتكلفتها. أيام الحجز من تاريخ إصدار السند. «محوّل إلى بيع» = صدرت له فاتورة بيع.',
        ];
    }

    // ───────────────────────────── عمولات المبيعات ─────────────────────────────

    public static function commissions(array $data, array $f, Collection $employees): array
    {
        /** @var Collection $rows */
        $rows = $data['rows'];
        $s = $data['summary'];
        $action = route('reports.commissions');
        $q = self::qs($f, ['date_from', 'date_to', 'employee_id']);
        $isReversal = fn ($r) => (float) $r['amount'] < 0;

        $byEmp = $rows->filter(fn ($r) => $r['employee_id'] !== null)->groupBy('employee_id');
        $empRows = [];
        $drill = [];
        $breakdown = $data['employee_breakdown'];
        foreach ($breakdown as $i => $b) {
            $first = $byEmp->first(fn ($l) => $l->first()['employee'] === $b['employee']);
            $list = $first ?? collect();
            $sales = self::r2($list->reject($isReversal)->sum('invoice_total'));
            $methods = $list->pluck('method')->unique()->values()->map(fn ($m) => \App\Models\EmployeeCommissionSetting::METHODS[$m] ?? $m);
            $empId = $list->first()['employee_id'] ?? null;
            $empRows[$i] = [[$b['employee'], $methods->count() === 1 ? $methods->first() : ($methods->count() ? 'عدة طرق احتساب' : null), $empId && self::can('employees.show') ? route('employees.show', $empId) : null], (int) $b['invoices_count'], $sales, (float) $b['total']];
            $last = $list->slice(-8)->reverse()->values();
            $drill[$i] = [
                't' => 'عمولات '.$b['employee'],
                'k' => [['القيود', V2Report::fi($b['invoices_count'])], ['صافي المبيعات', V2Report::fm($sales)], ['العمولة', V2Report::fm($b['total'])], ['الطريقة', $methods->count() === 1 ? $methods->first() : 'متعددة']],
                'cols' => [['l' => 'الفاتورة', 't' => 'txt'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'إجمالي الفاتورة', 't' => 'm'], ['l' => 'العمولة', 't' => 'm']],
                'rows' => $last->map(fn ($r) => [$r['invoice_no'], $r['date'], (float) $r['invoice_total'], (float) $r['amount']])->all(),
                'foot' => ['آخر '.$last->count().' قيود', null, self::r2($last->sum('invoice_total')), self::r2($last->sum('amount'))],
                'btns' => $empId && self::can('employee-statement') ? [['كشف حساب الموظف', 'ui-btn--primary', route('employee-statement', ['employee_id' => $empId])]] : [],
            ];
        }
        $empRows = array_values($empRows);

        $detAll = $rows->reverse()->values();
        $det = $detAll->take(self::MAX_ROWS)->map(fn ($r) => [[$r['employee']], $r['invoice_no'], $r['date'], \App\Models\EmployeeCommissionSetting::METHODS[$r['method']] ?? $r['method'], (float) $r['invoice_total'], (float) $r['amount']])->all();
        $top = $breakdown->first();
        $total = (float) $s['total_commission'];
        $print = route('reports.commissions.print', $q);

        return [
            'key' => 'commissions', 'title' => 'تقرير عمولات المبيعات', 'crumb' => 'عمولات المبيعات', 'accent' => 'rep-sales',
            'sub' => 'عمولة كل موظف على فواتير البيع المرحّلة حسب طريقة الاحتساب المضبوطة في ملفه.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'إجمالي العمولات', 'v' => V2Report::fm($total), 's' => 'ر.س · '.V2Report::fi($s['employees_count']).' موظفين'],
                ['l' => 'قيود العمولة', 'v' => V2Report::fi($s['entries_count']), 's' => 'فواتير مرحّلة وعكوس المرتجعات'],
                ['l' => 'متوسط العمولة للقيد', 'v' => V2Report::fm($s['entries_count'] ? $total / $s['entries_count'] : 0), 's' => 'ر.س'],
                ['l' => 'أعلى موظف', 'v' => V2Report::fm($top['total'] ?? 0), 's' => $top['employee'] ?? '—'],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'employee_id', 'l' => 'الموظف', 'v' => $f['employee_id'] ?? '', 'empty' => 'كل الموظفين', 'options' => $employees->mapWithKeys(fn ($e) => [$e->id => $e->label()])->all()],
            ],
            'action' => $action,
            'groups' => [
                ['k' => 'emp', 'l' => 'حسب الموظف', 'unit' => 'موظف', 'cols' => [['l' => 'الموظف', 't' => 'who'], ['l' => 'القيود', 't' => 'n'], ['l' => 'صافي المبيعات', 't' => 'm'], ['l' => 'العمولة', 't' => 'm', 'net' => true]],
                    'rows' => $empRows, 'foot' => ['الإجمالي', (int) array_sum(array_column($empRows, 1)), self::r2(array_sum(array_column($empRows, 2))), self::r2(array_sum(array_column($empRows, 3)))], 'drill' => $drill],
                ['k' => 'det', 'l' => 'تفصيل القيود', 'unit' => 'قيد', 'total' => $detAll->count(), 'fnote' => count($det) < $detAll->count() ? 'أحدث '.count($det).' قيد — صدّر Excel للباقي' : '',
                    'cols' => [['l' => 'الموظف', 't' => 'who'], ['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'طريقة الاحتساب', 't' => 'txt', 'cls' => 'rep-h2'], ['l' => 'إجمالي الفاتورة', 't' => 'm'], ['l' => 'العمولة', 't' => 'm', 'net' => true]],
                    'rows' => $det, 'foot' => ['الإجمالي', null, null, null, self::r2(array_sum(array_column($det, 4))), self::r2(array_sum(array_column($det, 5)))]],
            ],
            'print' => self::can('reports.commissions.print') ? ['default' => $print] : null,
            'xlsx' => self::can('reports.commissions.export') ? route('reports.commissions.export', $q) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'commissions_report']) : null,
            'note' => 'العمولة تُحسب لحظة ترحيل الفاتورة بالطريقة المسجَّلة في ملف الموظف وقتها. مرتجع البيع يعكس عمولته (قيد سالب).',
        ];
    }

    // ───────────────────────────── المعارض ─────────────────────────────

    public static function exhibitions(array $data, array $f): array
    {
        /** @var Collection $rows */
        $rows = $data['rows'];
        $s = $data['summary'];
        $action = route('reports.exhibitions');
        $q = self::qs($f, ['date_from', 'date_to', 'status', 'search']);
        $tone = ['إعداد' => 'wait', 'نشط' => 'info', 'مُقفل' => 'done', 'مؤرشف' => 'neutral'];

        $tableRows = $rows->map(fn ($r) => [
            [$r['name'], $r['code'], self::can('exhibitions.show') ? route('exhibitions.show', $r['id']) : null], $r['city'] ?: '—',
            ($r['start_date'] ? str_replace('-', '/', $r['start_date']) : '—').($r['end_date'] ? ' – '.str_replace('-', '/', $r['end_date']) : ''),
            [$r['status'], $tone[$r['status']] ?? 'neutral'], (int) $r['items_sent'], (int) $r['items_sold'], (int) $r['items_returned'],
            (float) $r['revenue'], (float) $r['cost_sold'], (float) $r['expenses'], (float) $r['profit'],
        ])->all();
        $drill = [];
        foreach ($rows as $i => $r) {
            $drill[$i] = [
                't' => $r['name'],
                'k' => [['مرسلة', V2Report::fi($r['items_sent'])], ['مباعة', V2Report::fi($r['items_sold'])], ['المبيعات', V2Report::fm($r['revenue'])], ['صافي الربح', V2Report::fm($r['profit'])]],
                'cols' => [['l' => 'البند', 't' => 'txt'], ['l' => 'العدد', 't' => 'n'], ['l' => 'القيمة', 't' => 'm']],
                'rows' => [['قطع أُرسلت للمعرض', (int) $r['items_sent'], null], ['قطع بيعت', (int) $r['items_sold'], (float) $r['revenue']], ['قطع عادت للمخزون', (int) $r['items_returned'], null], ['قطع متبقية', (int) $r['items_remaining'], null], ['تكلفة القطع المباعة', null, (float) $r['cost_sold']], ['مصاريف المعرض', null, (float) $r['expenses']], ['صافي الربح (بعد التكلفة والمصاريف)', null, (float) $r['profit']]],
                'btns' => array_values(array_filter([
                    self::can('exhibitions.closing-report') ? ['تقرير إقفال المعرض', 'ui-btn--primary', route('exhibitions.closing-report', $r['id'])] : null,
                    self::can('exhibitions.show') ? ['فتح المعرض', 'ui-btn--soft', route('exhibitions.show', $r['id'])] : null,
                ])),
            ];
        }
        $print = route('reports.exhibitions.print', $q);

        return [
            'key' => 'exhibitions', 'title' => 'تقرير المعارض', 'crumb' => 'المعارض', 'accent' => 'rep-purchases',
            'sub' => 'أداء كل معرض: القطع المرسلة والمباعة والمرتجعة، المبيعات، المصاريف، وصافي الربح.',
            'period' => V2Report::period($f['date_from'] ?? null, $f['date_to'] ?? null),
            'kpis' => [
                ['l' => 'مبيعات المعارض', 'v' => V2Report::fm($s['revenue']), 's' => 'ر.س · '.V2Report::fi($s['exhibitions_count']).' معارض'],
                ['l' => 'القطع مباعة / مرسلة', 'v' => V2Report::fi($s['items_sold']).' / '.V2Report::fi($s['items_sent']), 's' => number_format($s['items_sent'] ? $s['items_sold'] / $s['items_sent'] * 100 : 0, 1).'% نسبة البيع'],
                ['l' => 'المصاريف', 'v' => V2Report::fm($s['expenses']), 's' => 'ر.س · تكلفة المباع '.V2Report::fm($s['cost_sold'])],
                ['l' => 'صافي الربح', 'v' => V2Report::fm($s['profit']), 's' => 'بعد التكلفة والمصاريف', 'tone' => $s['profit'] < 0 ? 'neg' : 'pos'],
            ],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $f['date_from'] ?? ''],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $f['date_to'] ?? ''],
                ['t' => 'select', 'name' => 'status', 'l' => 'الحالة', 'v' => $f['status'] ?? '', 'empty' => 'الكل', 'options' => Exhibition::STATUS_LABELS],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'اسم المعرض أو الكود أو المدينة…'],
            ],
            'action' => $action,
            'groups' => [['k' => 'ex', 'l' => 'المعارض', 'unit' => 'معرض',
                'cols' => [['l' => 'المعرض', 't' => 'who'], ['l' => 'المدينة', 't' => 'txt', 'cls' => 'rep-h2'], ['l' => 'الفترة', 't' => 'date', 'cls' => 'rep-h2'], ['l' => 'الحالة', 't' => 'chip'], ['l' => 'مرسلة', 't' => 'n'], ['l' => 'مباعة', 't' => 'n'], ['l' => 'مرتجعة', 't' => 'n', 'cls' => 'rep-h1'], ['l' => 'المبيعات', 't' => 'm'], ['l' => 'التكلفة', 't' => 'm', 'cls' => 'rep-h1'], ['l' => 'المصاريف', 't' => 'm'], ['l' => 'صافي الربح', 't' => 'm', 'net' => true]],
                'rows' => $tableRows, 'foot' => ['الإجمالي', null, null, null, (int) $s['items_sent'], (int) $s['items_sold'], (int) $rows->sum('items_returned'), (float) $s['revenue'], (float) $s['cost_sold'], (float) $s['expenses'], (float) $s['profit']], 'drill' => $drill]],
            'print' => self::can('reports.exhibitions.print') ? ['default' => $print] : null,
            'xlsx' => self::can('reports.exhibitions.export') ? route('reports.exhibitions.export', $q) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'exhibitions_report']) : null,
            'note' => 'صافي الربح = المبيعات − تكلفة القطع المباعة − مصاريف المعرض. الفترة بتاريخ بداية المعرض. Enter يفتح ملخص المعرض.',
        ];
    }

    // ───────────────────────────── تقارير الموظفين ─────────────────────────────

    public static function employees(array $d, array $f, bool $main): array
    {
        $action = route($main ? 'main.employees.reports' : 'employees.reports');
        $s = $d['summary'];
        $emps = $d['employees'];
        $q = array_filter(['status' => ($f['status'] ?? 'all') !== 'all' ? $f['status'] : null, 'role_id' => $f['role_id'] ?? '', 'q' => $f['q'] ?? ''], fn ($v) => $v !== null && $v !== '');
        if ($main && ! empty($d['selectedBranchIds'])) {
            $q['branch_id'] = $d['selectedBranchIds'][0];
        }
        $cols = [];
        if ($main) {
            $cols[] = ['l' => 'الفرع', 't' => 'txt', 'cls' => 'rep-h1'];
        }
        $cols = array_merge($cols, [['l' => 'الرمز', 't' => 'doc'], ['l' => 'الموظف', 't' => 'who'], ['l' => 'الدور', 't' => 'txt'], ['l' => 'الحالة', 't' => 'chip'], ['l' => 'التكلفة الشهرية', 't' => 'm', 'net' => true]]);
        $placeholder = \App\Models\Employee::PLACEHOLDER_EMAIL_DOMAIN;
        $rows = $emps->map(function ($e) use ($main, $placeholder) {
            $mail = str_ends_with((string) $e->email, $placeholder) ? '' : (string) $e->email;
            $r = $main ? [$e->workspace_name] : [];

            return array_merge($r, [$e->employee_code ?: '—', [$e->name, $mail ?: null, ! $main && self::can('employees.show') ? route('employees.show', $e->id) : null], $e->role_name ?: 'بدون دور', $e->is_active ? ['نشط', 'done'] : ['موقوف', 'neutral'], (float) $e->monthly_cost]);
        })->all();
        $n = count($cols);
        $foot = array_fill(0, $n, null);
        $foot[0] = 'الإجمالي';
        $foot[$n - 1] = (float) $s['payroll_total'];
        $print = route($main ? 'main.employees.reports.print' : 'employees.reports.print', $q);

        $filters = [];
        if ($main) {
            $filters[] = ['t' => 'select', 'name' => 'branch_id', 'l' => 'الفرع', 'v' => $d['selectedBranchIds'][0] ?? '', 'empty' => 'كل الفروع', 'options' => $d['branches']->pluck('name', 'id')->all()];
        }
        $filters[] = ['t' => 'select', 'name' => 'role_id', 'l' => 'الدور', 'v' => $f['role_id'] ?? '', 'empty' => 'كل الأدوار', 'options' => $d['roles']->pluck('name', 'id')->all()];
        $filters[] = ['t' => 'select', 'name' => 'status', 'l' => 'الحالة', 'v' => ($f['status'] ?? 'all') === 'all' ? '' : $f['status'], 'empty' => 'الكل', 'options' => ['active' => 'نشط', 'inactive' => 'غير نشط']];
        $filters[] = ['t' => 'q', 'name' => 'q', 'l' => 'بحث', 'v' => $f['q'] ?? '', 'ph' => 'الاسم أو الرمز أو البريد…'];

        return [
            'key' => $main ? 'main-employees-report' : 'employees-report', 'title' => 'تقرير الموظفين', 'crumb' => 'الموظفون', 'accent' => 'rep-admin',
            'sub' => 'قائمة الموظفين مع الدور والحالة وتكلفة الراتب الشهري.',
            'period' => $main ? ($d['selectedBranches']->isEmpty() ? 'كل الفروع' : $d['selectedBranches']->pluck('name')->join('، ')) : 'الفرع الحالي',
            'kpis' => [
                ['l' => 'إجمالي الموظفين', 'v' => V2Report::fi($s['total']), 's' => $main ? 'كل الفروع' : 'الفرع الحالي'],
                ['l' => 'نشط', 'v' => V2Report::fi($s['active']), 's' => 'يستطيعون الدخول', 'tone' => 'pos'],
                ['l' => 'موقوف', 'v' => V2Report::fi($s['inactive']), 's' => 'كشوفهم محفوظة'],
                ['l' => 'تكلفة الرواتب الشهرية', 'v' => V2Report::fm($s['payroll_total']), 's' => 'ر.س · ضمن الفلتر ('.V2Report::fi($s['filtered']).' موظف)'],
            ],
            'filters' => $filters, 'action' => $action,
            'groups' => [['k' => 'e', 'l' => 'الموظفون', 'unit' => 'موظف', 'cols' => $cols, 'rows' => $rows, 'foot' => $foot]],
            'print' => self::can($main ? 'main.employees.reports.print' : 'employees.reports.print') ? ['default' => $print, 'extra' => [['مع تفاصيل الراتب والبدلات', $print.(str_contains($print, '?') ? '&' : '?').'include_details=1', 'تفصيلي']]] : null,
            'xlsx' => self::can($main ? 'main.employees.reports.export' : 'employees.reports.export') ? route($main ? 'main.employees.reports.export' : 'employees.reports.export', $q) : null, 'csv' => true,
            'template' => self::can('print-templates.create') ? route('print-templates.create', ['type' => 'employee_reports_report']) : null,
            'note' => 'التكلفة الشهرية = الراتب الأساسي + البدلات + التأمينات والتأمين الطبي حسب إعدادات كل موظف.',
        ];
    }
}
