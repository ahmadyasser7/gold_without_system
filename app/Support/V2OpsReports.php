<?php

namespace App\Support;

use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\PrintTemplate;
use App\Services\DailyActivityReportService;
use App\Services\WeightReportsService;
use Illuminate\Support\Collection;

/**
 * بُناة إعدادات `$rep` لصفحات التقارير التشغيلية في V2 (المخزون، الأوزان، تقرير اليوم، الموقف اليومي،
 * أنماط النقديين، مقارنة الفروع) فوق الإطار الموحّد v2.reports._frame. لا منطق حساب هنا: كل رقم قادم
 * من نفس الخدمات/المتحكمات التي تغذي صفحات V1، وهذا الكلاس يعيد ترتيبه وتنسيقه فقط.
 */
class V2OpsReports
{
    private const GOLD_ACCENT = 'rep-inv';

    private static function r(): string
    {
        return V2Report::class;
    }

    /** يحذف الفارغ من الاستعلام ليُستعمل في روابط الطباعة/التصدير. */
    private static function q(array $q): array
    {
        return array_filter($q, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /** رابط تعديل قالب الطباعة لنوع مستند (null إن لم يوجد قالب). */
    private static function templateUrl(string $type): ?string
    {
        try {
            $t = PrintTemplate::resolveForType($type);

            return $t && \Route::has('print-templates.edit') && current_employee_can_route('print-templates.edit') ? route('print-templates.edit', $t) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function statusChip(string $status, string $label): array
    {
        return [$label, match ($status) {
            'in_stock' => 'done',
            'reserved' => 'wait',
            'in_exhibition' => 'info',
            'damaged', 'missing' => 'alert',
            default => 'neutral',
        }];
    }

    /* ───────────────────────────── المخزون ───────────────────────────── */

    public static function inventory(array $data, array $f, $categories, $warehouses): array
    {
        $hide = hide_sell_price();
        $s = $data['summary'];
        $paginator = $data['items'];
        $issues = $data['no_price_issues']->concat($data['below_cost_issues']);
        $issueCount = $issues->count();
        $q = self::q([
            'category_id' => $f['category_id'] ?? null, 'warehouse_id' => $f['warehouse_id'] ?? null,
            'status' => $f['status'] ?? null, 'search' => $f['search'] ?? null,
        ]);
        $totalCost = (float) $s['total_cost_value'];

        $kpis = [['l' => 'عدد القطع', 'v' => V2Report::fi($s['total_items']), 's' => 'ضمن الفلاتر الحالية']];
        $kpis[] = ['l' => 'قيمة التكلفة', 'v' => V2Report::fm($s['total_cost_value']), 's' => 'ر.س'];
        if (! $hide) {
            $kpis[] = ['l' => 'قيمة البيع المتوقعة', 'v' => V2Report::fm($s['total_sell_value']), 's' => 'ر.س · بأسعار البيع الحالية'];
            $kpis[] = ['l' => 'الربح المتوقع', 'v' => number_format($s['expected_margin_percent'], 1).'%', 's' => V2Report::fm($s['expected_profit']).' ر.س', 'tone' => $s['expected_profit'] >= 0 ? 'pos' : 'neg'];
        }
        $kpis[] = ['l' => 'إجمالي الوزن (جم)', 'v' => V2Report::fm($s['total_weight_g'], 3), 's' => 'كل الأعيرة'];

        $share = fn ($v) => $totalCost > 0 ? (float) $v / $totalCost * 100 : 0;
        $catRows = $data['category_breakdown']->map(fn ($c) => [$c['name'], $c['count'], $c['value'], $share($c['value'])])->all();
        $whRows = $data['warehouse_breakdown']->map(fn ($w) => [$w['name'], $w['count'], $w['value'], $share($w['value'])])->all();
        $cnt = (int) $s['total_items'];

        $groups = [[
            'k' => 'ov', 'l' => 'نظرة عامة', 'print' => route('reports.inventory.print', $q + ['mode' => 'overview']),
            'panels' => [
                ['t' => 'حسب التصنيف', 'cols' => [['l' => 'التصنيف', 't' => 'who'], ['l' => 'العدد', 't' => 'n'], ['l' => 'قيمة التكلفة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $catRows, 'foot' => ['الإجمالي', $cnt, $totalCost, 100]],
                ['t' => 'حسب المستودع', 'cols' => [['l' => 'المستودع', 't' => 'who'], ['l' => 'العدد', 't' => 'n'], ['l' => 'قيمة التكلفة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']], 'rows' => $whRows, 'foot' => ['الإجمالي', $cnt, $totalCost, 100]],
            ],
            'finfo' => $data['category_breakdown']->count().' تصنيف · '.$data['warehouse_breakdown']->count().' مستودع',
        ]];

        // القطع
        $pageItems = $paginator->getCollection();
        $moves = $pageItems->isEmpty() ? collect() : ItemMovement::whereIn('jewelry_item_id', $pageItems->pluck('id'))->orderByDesc('moved_at')->orderByDesc('id')->get()->groupBy('jewelry_item_id');
        $itemCols = [['l' => 'الكود', 't' => 'doc'], ['l' => 'القطعة', 't' => 'who', 'link' => true], ['l' => 'التصنيف', 't' => 'txt', 'cls' => 'rep-h2'], ['l' => 'المستودع', 't' => 'txt', 'cls' => 'rep-h1'], ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'التكلفة', 't' => 'm']];
        if (! $hide) {
            $itemCols[] = ['l' => 'سعر البيع', 't' => 'm'];
        }
        $itemCols[] = ['l' => 'الحالة', 't' => 'chip'];
        $rows = [];
        $drill = [];
        foreach ($pageItems as $i => $it) {
            $url = route('items.show', $it);
            $r = [[$it->item_code, $url], [$it->name ?: optional($it->category)->name, null, $url], optional($it->category)->name, optional($it->warehouse)->name, (float) $it->weight_g, (float) $it->cost];
            if (! $hide) {
                $r[] = (float) $it->sell_price > 0 ? (float) $it->sell_price : null;
            }
            $r[] = self::statusChip($it->status, $it->statusLabel());
            $rows[] = $r;
            $k = [['الوزن (جم)', V2Report::fm($it->weight_g, 3)], ['التكلفة', V2Report::fm($it->cost)]];
            if (! $hide) {
                $k[] = ['سعر البيع', (float) $it->sell_price > 0 ? V2Report::fm($it->sell_price) : '—'];
                $k[] = ['الهامش', (float) $it->sell_price > 0 ? number_format(V2Report::margin((float) $it->sell_price, (float) $it->sell_price - (float) $it->cost), 1).'%' : '—'];
            }
            $drill[$i] = [
                't' => ($it->name ?: optional($it->category)->name).' · '.$it->item_code, 'k' => $k,
                'cols' => [['l' => 'الحركة', 't' => 'txt'], ['l' => 'التاريخ', 't' => 'date'], ['l' => 'المرجع', 't' => 'doc']],
                'rows' => $moves->get($it->id, collect())->take(6)->map(fn ($m) => [$m->label(), $m->moved_at?->format('Y/m/d'), [$m->ref_no ?: '—', $m->documentUrl()]])->all() ?: [['لا حركات مسجّلة لهذه القطعة', null, null]],
                'btns' => [['بطاقة القطعة', 'ui-btn--primary', $url]],
            ];
        }
        $itemFoot = ['الإجمالي ('.count($rows).' معروضة)', null, null, null, round((float) $pageItems->sum('weight_g'), 3), round((float) $pageItems->sum('cost'), 2)];
        if (! $hide) {
            $itemFoot[] = round((float) $pageItems->sum('sell_price'), 2);
        }
        $itemFoot[] = null;
        $groups[] = [
            'k' => 'it', 'l' => 'القطع', 'n' => $paginator->total(), 'unit' => 'قطعة', 'total' => $paginator->total(),
            'print' => route('reports.inventory.print', $q + ['mode' => 'items']),
            'cols' => $itemCols, 'rows' => $rows, 'foot' => $rows ? $itemFoot : null, 'drill' => $drill, 'pager' => $paginator,
        ];

        if (! $hide) {
            $groups[] = [
                'k' => 'iss', 'l' => 'مشاكل التسعير', 'n' => $issueCount, 'unit' => 'قطعة',
                'print' => route('reports.inventory.print', $q + ['mode' => 'pricing_issues']),
                'cols' => [['l' => 'الكود', 't' => 'doc'], ['l' => 'القطعة', 't' => 'who', 'link' => true], ['l' => 'المشكلة', 't' => 'chip'], ['l' => 'التكلفة', 't' => 'm'], ['l' => 'سعر البيع', 't' => 'm'], ['l' => 'الفرق', 't' => 'm'], ['l' => '', 't' => 'act', 'tt' => 'فتح القطعة']],
                'rows' => $issues->map(function ($i) use ($data) {
                    $none = $data['no_price_issues']->contains('id', $i->id);

                    return [[$i->item_code, route('items.show', $i)], [$i->name, null, route('items.show', $i)], $none ? ['بلا سعر بيع', 'alert'] : ['السعر أقل من التكلفة', 'wait'], (float) $i->cost, $none ? null : (float) $i->sell_price, $none ? null : round((float) $i->sell_price - (float) $i->cost, 2), route('items.show', $i)];
                })->all(),
                'note' => 'قطعة بلا سعر بيع لا تظهر في نقطة البيع؛ والأقل من التكلفة تُباع بخسارة.',
            ];
        }

        return [
            'key' => 'inventory', 'title' => 'تقرير المخزون', 'crumb' => 'المخزون', 'accent' => self::GOLD_ACCENT,
            'sub' => 'القطع بتكلفتها وسعر بيعها المتوقع ووزنها، موزَّعة على التصنيفات والمستودعات.',
            'period' => 'كما بتاريخ '.V2Report::showDate(now()->toDateString()),
            'kpis' => $kpis, 'groups' => $groups, 'action' => route('reports.inventory'),
            'filters' => [
                ['t' => 'select', 'name' => 'category_id', 'l' => 'التصنيف', 'v' => $f['category_id'], 'empty' => 'كل التصنيفات', 'options' => $categories->pluck('name', 'id')->all()],
                ['t' => 'select', 'name' => 'warehouse_id', 'l' => 'المستودع', 'v' => $f['warehouse_id'], 'empty' => 'كل المستودعات', 'options' => $warehouses->pluck('name', 'id')->all()],
                ['t' => 'select', 'name' => 'status', 'l' => 'الحالة', 'v' => $f['status'], 'empty' => 'كل الحالات', 'options' => JewelryItem::STATUS_LABELS],
                ['t' => 'select', 'name' => 'per_page', 'l' => 'عدد الصفوف', 'v' => $f['per_page'], 'empty' => 'الافتراضي (20)', 'options' => array_combine([50, 75, 100, 150, 200], [50, 75, 100, 150, 200])],
                ['t' => 'q', 'name' => 'search', 'l' => 'بحث', 'v' => $f['search'] ?? '', 'ph' => 'كود القطعة أو الاسم'],
            ],
            'print' => ['default' => route('reports.inventory.print', $q + ['mode' => 'items'])],
            'xlsx' => current_employee_can_route('reports.inventory.export') ? route('reports.inventory.export', $q + ['mode' => 'items']) : null,
            'csv' => true,
            'template' => self::templateUrl('inventory_report_items'),
            'note' => 'التكلفة = تكلفة القطعة المسجَّلة عند الشراء (لكل قطعة تكلفتها). القطعة المحجوزة بسند أمانة أو الصادرة بسند عرض تبقى في المخزون وتُحتسب هنا.',
            'empty' => 'لا توجد قطع ضمن الفلاتر الحالية.',
        ];
    }

    /* ───────────────────────────── تقرير اليوم ───────────────────────────── */

    public static function dayReport(array $report): array
    {
        $t = $report['totals'];
        $methods = DailyActivityReportService::METHOD_LABELS;
        $withP = $report['with_purchases'];
        $date = $report['date'];
        $pay = fn ($x) => [trim(($x->report_payment['label'] ?? '').($x->report_payment['detail'] ? ' · '.$x->report_payment['detail'] : '')), 'neutral'];
        $routeOk = fn ($n) => \Route::has($n);

        $kpis = [['l' => 'المبيعات', 'v' => V2Report::fm($t['sales']), 's' => $report['sales']->count().' فاتورة · صافي بعد المرتجع '.V2Report::fm($t['net_sales'])]];
        if ($withP) {
            $kpis[] = ['l' => 'المشتريات', 'v' => V2Report::fm($t['purchases']), 's' => $report['purchases']->count().' فاتورة · ر.س'];
        }
        $kpis[] = ['l' => 'المقبوض', 'v' => V2Report::fm($t['receipts']), 's' => $report['receipts']->count().' سند قبض · ر.س'];
        $kpis[] = ['l' => 'المصروف', 'v' => V2Report::fm($t['payments']), 's' => $report['payments']->count().' سند صرف · ر.س'];
        $kpis[] = ['l' => 'صافي حركة النقد', 'v' => ($t['net_cash'] >= 0 ? '+' : '').V2Report::fm($t['net_cash']), 's' => 'المقبوض − المصروف', 'tone' => $t['net_cash'] >= 0 ? 'pos' : 'neg'];

        $sumCol = function (string $title, Collection $by, float $total) {
            return ['t' => $title, 'rows' => $by->map(fn ($m) => [$m['label'], V2Report::fm($m['total']), $total > 0 ? round($m['total'] / $total * 100, 1) : null])->values()->all(), 'empty' => 'لا سندات في هذا اليوم.'];
        };
        $sum = ['btn' => 'ملخص اليوم', 'cols' => [
            $sumCol('سندات القبض حسب طريقة الدفع', $report['receipts_by_method'], (float) $t['receipts']),
            $sumCol('سندات الصرف حسب طريقة الدفع', $report['payments_by_method'], (float) $t['payments']),
        ]];
        $groups = [];

        $groups[] = [
            'k' => 's', 'l' => 'المبيعات', 'n' => $report['sales']->count(), 'unit' => 'فاتورة',
            'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'العميل', 't' => 'who'], ['l' => 'الدفع', 't' => 'chip'], ['l' => 'قبل الضريبة', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm'], ['l' => 'الإجمالي', 't' => 'm', 'net' => true]],
            'rows' => $report['sales']->map(fn ($x) => [[$x->invoice_no, route('sales-invoices.show', $x)], [$x->partyName()], $pay($x), (float) $x->subtotal, (float) $x->tax, (float) $x->total])->all(),
            'foot' => $report['sales']->isEmpty() ? null : ['الإجمالي', null, null, round((float) $report['sales']->sum('subtotal'), 2), $t['sales_tax'], $t['sales']],
            'note' => 'المبيعات = فواتير البيع المرحَّلة بتاريخ ترحيلها. المرتجعات في تبويب «المرتجعات».',
        ];
        if ($withP) {
            $groups[] = [
                'k' => 'p', 'l' => 'المشتريات', 'n' => $report['purchases']->count(), 'unit' => 'فاتورة',
                'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'الجهة', 't' => 'who'], ['l' => 'الدفع', 't' => 'chip'], ['l' => 'قبل الضريبة', 't' => 'm'], ['l' => 'الضريبة', 't' => 'm'], ['l' => 'الإجمالي', 't' => 'm', 'net' => true]],
                'rows' => $report['purchases']->map(fn ($x) => [[$x->invoice_no, route('purchase-invoices.show', $x)], [$x->partyName()], $pay($x), (float) $x->subtotal, (float) $x->tax_amount, (float) $x->total])->all(),
                'foot' => $report['purchases']->isEmpty() ? null : ['الإجمالي', null, null, round((float) $report['purchases']->sum('subtotal'), 2), $t['purchases_tax'], $t['purchases']],
            ];
        }
        foreach ([['r', 'سندات القبض', 'receipts', 'accounting.receipt-vouchers.show', $t['receipts']], ['y', 'سندات الصرف', 'payments', 'accounting.payment-vouchers.show', $t['payments']]] as [$k, $label, $key, $route, $total]) {
            $groups[] = [
                'k' => $k, 'l' => $label, 'n' => $report[$key]->count(), 'unit' => 'سند',
                'cols' => [['l' => 'السند', 't' => 'doc'], ['l' => 'الجهة', 't' => 'who'], ['l' => 'الدفع', 't' => 'chip'], ['l' => 'المبلغ', 't' => 'm', 'net' => true]],
                'rows' => $report[$key]->map(fn ($x) => [[$x->voucher_no, $routeOk($route) ? route($route, $x) : null], [DailyActivityReportService::voucherParty($x)], [$methods[$x->method] ?? $x->method, 'neutral'], (float) $x->amount])->all(),
                'foot' => $report[$key]->isEmpty() ? null : ['الإجمالي', null, null, $total],
            ];
        }
        $retRows = $report['sales_returns']->map(fn ($r) => [[$r->return_no], 'مرتجع مبيعات', [$r->salesInvoice?->invoice_no, $r->salesInvoice ? route('sales-invoices.show', $r->salesInvoice) : null], [$r->salesInvoice?->partyName() ?? '—'], (float) $r->report_amount])->all();
        foreach ($report['purchase_returns'] as $r) {
            $retRows[] = [[$r->return_no], 'مرتجع مشتريات', [$r->purchaseInvoice?->invoice_no, $r->purchaseInvoice ? route('purchase-invoices.show', $r->purchaseInvoice) : null], [$r->purchaseInvoice?->partyName() ?? '—'], null];
        }
        $groups[] = [
            'k' => 'ret', 'l' => 'المرتجعات', 'n' => count($retRows), 'unit' => 'مرتجع',
            'cols' => [['l' => 'المرتجع', 't' => 'doc'], ['l' => 'النوع', 't' => 'txt'], ['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'الجهة', 't' => 'who'], ['l' => 'المبلغ', 't' => 'm', 'net' => true]],
            'rows' => array_map(fn ($r) => [$r[0][0], $r[1], $r[2], $r[3], $r[4]], $retRows),
            'foot' => $report['sales_returns']->isEmpty() ? null : ['إجمالي مرتجعات المبيعات', null, null, null, $t['sales_returns']],
            'note' => 'مرتجعات الشراء لا تحمل مبلغًا في هذا التقرير (يُعرض رقمها فقط، كما بالنسخة السابقة).',
        ];

        $q = ['date' => $date];

        return [
            'key' => 'day', 'title' => 'تقرير اليوم', 'crumb' => 'تقرير اليوم', 'accent' => 'rep-dyx', 'kpClass' => 'dr-kp',
            'sub' => 'نشاط اليوم: المبيعات والمشتريات وسندات القبض والصرف والمرتجعات.',
            'period' => 'يوم '.V2Report::showDate($date).' · '.\Illuminate\Support\Carbon::parse($date)->locale('ar')->dayName,
            'kpis' => $kpis, 'sum' => $sum, 'groups' => $groups, 'action' => route('reports.daily-activity'),
            'filters' => [['t' => 'date', 'name' => 'date', 'l' => 'التاريخ', 'v' => $date]],
            'print' => ['default' => route('reports.daily-activity.print', $q)],
            'xlsx' => current_employee_can_route('reports.daily-activity.export') ? route('reports.daily-activity.export', $q) : null,
            'note' => 'المستندات المرحَّلة فقط (بلا المسودات والملغاة).',
        ];
    }

    /* ───────────────────────────── الموقف اليومي ───────────────────────────── */

    private static function positionRows(Collection $accounts, Collection $children, array $balances, \Closure $has, int $level = 0): array
    {
        $out = [];
        foreach ($accounts as $a) {
            $b = $balances[$a->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];
            $kids = $children->get($a->id, collect())->filter($has);
            $out[] = [[$a->name_ar, $level, $kids->isNotEmpty(), true], [(string) $a->code], (float) $b['debit'], (float) $b['credit'], (float) $b['closing_balance']];
            $out = array_merge($out, self::positionRows($kids, $children, $balances, $has, $level + 1));
        }

        return $out;
    }

    public static function dailyPosition(array $v): array
    {
        $cols = [['l' => 'الحساب', 't' => 'tree'], ['l' => 'الرمز', 't' => 'doc'], ['l' => 'مدين', 't' => 'm'], ['l' => 'دائن', 't' => 'm'], ['l' => 'الرصيد', 't' => 'm', 'net' => true]];
        $mk = function (Collection $accounts, float $total) use ($v) {
            $rows = self::positionRows($accounts, $v['childrenByParent'], $v['balances'], $v['hasBalance']);

            return ['rows' => array_map(fn ($r) => [$r[0], $r[1][0], $r[2], $r[3], $r[4]], $rows), 'foot' => $rows ? ['الإجمالي', null, null, null, $total] : null];
        };
        $d = $mk($v['debtorAccounts'], (float) $v['totalDebtors']);
        $c = $mk($v['creditorAccounts'], (float) $v['totalCreditors']);
        $net = (float) $v['totalDebtors'] - (float) $v['totalCreditors'];

        $note = 'الأرصدة من القيود المرحَّلة حتى نهاية اليوم المحدد. الأقسام المعروضة مضبوطة بأسماء حسابات في شجرة الحسابات.';
        if ($v['missing']->isNotEmpty()) {
            $note = 'تنبيه: لم يوجد في شجرة الحسابات حساب بهذا الاسم تمامًا: '.$v['missing']->implode('، ').'. '.$note;
        }

        return [
            'key' => 'position', 'title' => 'الموقف اليومي', 'crumb' => 'الموقف اليومي', 'accent' => 'rep-dyx',
            'sub' => 'أرصدة المدينين والدائنين الرئيسية كما بتاريخ محدد.',
            'period' => 'كما بتاريخ '.V2Report::showDate($v['asOf']),
            'kpis' => [
                ['l' => 'إجمالي المدينين', 'v' => V2Report::fm($v['totalDebtors']), 's' => 'ما لنا عند الغير · ر.س'],
                ['l' => 'إجمالي الدائنين', 'v' => V2Report::fm($v['totalCreditors']), 's' => 'ما علينا للغير · ر.س'],
                ['l' => 'الصافي', 'v' => V2Report::fm($net), 's' => 'المدينون − الدائنون', 'tone' => $net >= 0 ? 'pos' : 'neg'],
            ],
            'groups' => [
                ['k' => 'd', 'l' => 'مدينون', 'n' => $v['debtorAccounts']->count(), 'unit' => 'حساب', 'cols' => $cols, 'rows' => $d['rows'], 'foot' => $d['foot'], 'total' => count($d['rows'])],
                ['k' => 'c', 'l' => 'دائنون', 'n' => $v['creditorAccounts']->count(), 'unit' => 'حساب', 'cols' => $cols, 'rows' => $c['rows'], 'foot' => $c['foot'], 'total' => count($c['rows'])],
            ],
            'action' => route('reports.daily-position'),
            'filters' => [['t' => 'date', 'name' => 'as_of', 'l' => 'كما بتاريخ', 'v' => $v['asOf']]],
            'print' => ['default' => route('reports.daily-position.print', ['as_of' => $v['asOf']])],
            'xlsx' => current_employee_can_route('reports.daily-position.export') ? route('reports.daily-position.export', ['as_of' => $v['asOf']]) : null,
            'note' => $note,
        ];
    }

    /* ───────────────────────────── أنماط النقديين ───────────────────────────── */

    public static function walkIn(Collection $patterns, int $windowDays, int $threshold): array
    {
        $rows = [];
        $drill = [];
        foreach ($patterns->values() as $i => $p) {
            $isPhone = $p['type'] === 'phone';
            $rows[] = [[$isPhone ? 'رقم الهاتف' : 'رقم الهوية', $isPhone ? 'info' : 'wait'], [(string) $p['value']], (int) $p['count'], collect($p['invoices'])->pluck('invoice_no')->implode('، '), $p['last_date']->format('Y/m/d H:i')];
            $drill[$i] = [
                't' => ($isPhone ? 'هاتف ' : 'هوية ').$p['value'],
                'k' => [['عدد الفواتير', (string) $p['count']], ['آخر فاتورة', $p['last_date']->format('Y/m/d')]],
                'cols' => [['l' => 'الفاتورة', 't' => 'doc'], ['l' => 'التاريخ', 't' => 'date']],
                'rows' => collect($p['invoices'])->map(fn ($inv) => [[$inv['invoice_no'], route('sales-invoices.show', $inv['id'])], $inv['date']->format('Y/m/d H:i')])->all(),
            ];
        }

        return [
            'key' => 'walk-in', 'title' => 'أنماط الزبائن النقديين المتكررة', 'crumb' => 'أنماط النقديين', 'accent' => 'rep-admin',
            'sub' => 'يكشف تجزئة المعاملات: فواتير «عميل نقدي» تتكرر بنفس الهاتف أو الهوية.',
            'period' => 'آخر '.$windowDays.' يومًا',
            'kpis' => [
                ['l' => 'أنماط مشتبه بها', 'v' => V2Report::fi($patterns->count()), 's' => 'خلال آخر '.$windowDays.' يومًا', 'tone' => $patterns->isNotEmpty() ? 'neg' : null],
                ['l' => 'فواتير مرتبطة', 'v' => V2Report::fi($patterns->sum('count')), 's' => 'عبر كل الأنماط'],
                ['l' => 'عتبة التكرار', 'v' => $threshold.' فواتير', 's' => 'بنفس الهاتف أو نفس رقم الهوية'],
            ],
            'groups' => [[
                'k' => 'w', 'l' => 'الأنماط', 'n' => $patterns->count(), 'unit' => 'نمط',
                'cols' => [['l' => 'نوع المطابقة', 't' => 'chip'], ['l' => 'القيمة المطابَقة', 't' => 'who'], ['l' => 'الفواتير', 't' => 'n'], ['l' => 'أرقام الفواتير', 't' => 'txt', 'cls' => 'rep-h2'], ['l' => 'آخر فاتورة', 't' => 'date']],
                'rows' => $rows, 'foot' => $rows ? ['الإجمالي', null, (int) $patterns->sum('count'), null, null] : null, 'drill' => $drill,
            ]],
            'action' => route('reports.walk-in-patterns'),
            'note' => 'التقرير للاطلاع فقط ولا يمنع البيع — طبقة حذر داخلية وليست التزامًا رسميًا بأي جهة رقابية. الفاتورة تظهر تحت أكثر من نمط إن طابقت أكثر من حقل.',
            'empty' => 'لا توجد أنماط تكرار مكتشفة حاليًا.',
        ];
    }

    /* ───────────────────────────── الأوزان (5 تبويبات) ───────────────────────────── */

    private static function karatChip($k): ?array
    {
        if ($k === null || $k === '') {
            return ['غير محدد', 'neutral'];
        }

        return ['عيار '.$k, (int) $k === 24 ? 'done' : ((int) $k === 18 ? 'info' : 'neutral')];
    }

    public static function weight(string $initial, array $filters, WeightReportsService $svc, ?array $gold): array
    {
        $q = self::q(['date_from' => $filters['date_from'] ?? null, 'date_to' => $filters['date_to'] ?? null]);
        $fmtG = fn ($n) => V2Report::fm($n, 3);
        $groups = [];
        $xlsx = [];
        $weightKeys = ['weight', 'purchased_weight', 'returned_weight', 'net_weight', 'sold_weight', 'received_weight', 'remaining_weight'];
        $kpiMap = [
            'balances' => fn ($t, $n) => [['l' => 'الرصيد الحالي (جم)', 'v' => $fmtG($t['weight'] ?? 0), 's' => 'كل الأعيرة'], ['l' => 'قيمته بالتكلفة', 'v' => V2Report::fm($t['total_cost'] ?? 0), 's' => 'ر.س'], ['l' => 'متوسط تكلفة الجرام', 'v' => V2Report::fm(($t['weight'] ?? 0) > 0 ? ($t['total_cost'] ?? 0) / $t['weight'] : 0), 's' => 'ر.س'], ['l' => 'عدد الأسطر', 'v' => V2Report::fi($n), 's' => 'تصنيف × عيار × مستودع']],
            'purchases' => fn ($t, $n) => [['l' => 'المُشترى (جم)', 'v' => $fmtG($t['purchased_weight'] ?? 0), 's' => 'قبل المرتجع'], ['l' => 'الصافي (جم)', 'v' => $fmtG($t['net_weight'] ?? 0), 's' => 'بعد المرتجع'], ['l' => 'صافي التكلفة', 'v' => V2Report::fm($t['net_cost'] ?? 0), 's' => 'ر.س'], ['l' => 'عدد الأسطر', 'v' => V2Report::fi($n), 's' => 'تصنيف × عيار']],
            'sales' => fn ($t, $n) => [['l' => 'المُباع (جم)', 'v' => $fmtG($t['sold_weight'] ?? 0), 's' => 'قبل المرتجع'], ['l' => 'صافي المبيعات', 'v' => V2Report::fm($t['revenue'] ?? 0), 's' => 'ر.س · بدون ضريبة'], isset($t['profit']) ? ['l' => 'الربح', 'v' => V2Report::fm($t['profit']), 's' => 'ر.س', 'tone' => $t['profit'] >= 0 ? 'pos' : 'neg'] : ['l' => 'الصافي (جم)', 'v' => $fmtG($t['net_weight'] ?? 0), 's' => 'بعد المرتجع'], ['l' => 'عدد الأسطر', 'v' => V2Report::fi($n), 's' => 'تصنيف × عيار']],
            'offers' => fn ($t, $n) => [['l' => 'المستلم (جم)', 'v' => $fmtG($t['received_weight'] ?? 0), 's' => 'على سندات العرض'], ['l' => 'المتبقي (جم)', 'v' => $fmtG($t['remaining_weight'] ?? 0), 's' => 'بعد المرتجع'], ['l' => 'قيمة المتبقي', 'v' => V2Report::fm($t['remaining_cost'] ?? 0), 's' => 'ر.س'], ['l' => 'عدد الأسطر', 'v' => V2Report::fi($n), 's' => 'تصنيف × عيار']],
        ];
        $notes = [
            'balances' => 'الرصيد كما بتاريخ اليوم؛ فلتر الفترة لا يسري عليه. الوزن بثلاث خانات عشرية.',
            'purchases' => 'الوزن والتكلفة المُشتراة صافية من المرتجعات لكل تصنيف وعيار خلال الفترة.',
            'sales' => 'الوزن المُباع والمبيعات (بدون ضريبة) وتكلفتها والربح، لكل تصنيف وعيار خلال الفترة.',
            'offers' => 'الأوزان المستلمة على سندات العرض والمرتجعة منها والمتبقية خلال الفترة.',
        ];
        foreach (WeightReportsService::REPORTS as $r => $meta) {
            if (! \Route::has("reports.weight-$r") || ! current_employee_can_route("reports.weight-$r") || \App\Support\NoStockWorkspace::blocks("reports.weight-$r")) {
                continue;
            }
            $d = $svc->build($r, $filters);
            $cols = [];
            foreach ($d['columns'] as $key => $label) {
                $cols[$key] = match (true) {
                    $key === 'category' => ['l' => $label, 't' => 'who'],
                    $key === 'karat' => ['l' => $label, 't' => 'chip'],
                    $key === 'warehouse' => ['l' => $label, 't' => 'txt', 'cls' => 'rep-h1'],
                    in_array($key, $weightKeys, true) => ['l' => $label, 't' => 'g', 'net' => in_array($key, ['weight', 'net_weight', 'remaining_weight'], true), 'dim0' => $key === 'returned_weight'],
                    default => ['l' => $label, 't' => 'm', 'net' => in_array($key, ['profit'], true)],
                };
            }
            $rows = $d['rows']->map(fn ($row) => collect($d['columns'])->keys()->map(fn ($k) => match ($k) {
                'category' => [(string) ($row[$k] ?? '—')],
                'karat' => self::karatChip($row[$k] ?? null),
                'warehouse' => $row[$k] ?? '—',
                default => (float) ($row[$k] ?? 0),
            })->all())->all();
            $foot = $rows ? collect($d['columns'])->keys()->map(fn ($k, $i) => $i === 0 ? 'الإجمالي' : ($d['totals'][$k] ?? null))->all() : null;
            $groups[] = [
                'k' => $r, 'l' => $meta['title'], 'unit' => 'سطر', 'cols' => array_values($cols), 'rows' => $rows, 'foot' => $foot,
                'kpis' => $kpiMap[$r]($d['totals'], count($rows)), 'note' => $notes[$r],
                'print' => route("reports.weight-$r.print", $q + ($r === 'balances' ? ['mode' => 'summary'] : [])),
            ];
            $xlsx[$r] = current_employee_can_route("reports.weight-$r.export") ? route("reports.weight-$r.export", $q) : null;
        }

        if ($gold !== null && \Route::has('reports.gold-weight') && current_employee_can_route('reports.gold-weight') && ! \App\Support\NoStockWorkspace::blocks('reports.gold-weight')) {
            $sum = $gold['summary'];
            $rows = $gold['rows']->map(fn ($row) => [$row['karat'] !== null ? self::karatChip($row['karat']) : ['غير محدد', 'neutral'], (float) $row['stock_weight'], (int) $row['stock_items'], (float) $row['purchased_weight'], (float) $row['sold_weight'], (float) $row['net_weight']])->all();
            $groups[] = [
                'k' => 'mv', 'l' => 'حركة الوزن', 'unit' => 'عيار',
                'cols' => [['l' => 'العيار', 't' => 'chip'], ['l' => 'الرصيد الحالي (جم)', 't' => 'g', 'net' => true], ['l' => 'عدد القطع', 't' => 'n'], ['l' => 'مشتريات الفترة (جم)', 't' => 'g'], ['l' => 'مبيعات الفترة (جم)', 't' => 'g'], ['l' => 'صافي الحركة (جم)', 't' => 'g', 'net' => true]],
                'rows' => $rows, 'foot' => $rows ? ['الإجمالي', (float) $sum['stock_weight'], null, (float) $sum['purchased_weight'], (float) $sum['sold_weight'], (float) $sum['net_weight']] : null,
                'kpis' => [['l' => 'الرصيد الحالي (جم)', 'v' => $fmtG($sum['stock_weight']), 's' => 'المتاح فقط'], ['l' => 'مشتريات الفترة (جم)', 'v' => $fmtG($sum['purchased_weight']), 's' => 'ضمن الفترة'], ['l' => 'مبيعات الفترة (جم)', 'v' => $fmtG($sum['sold_weight']), 's' => 'ضمن الفترة'], ['l' => 'صافي الحركة (جم)', 'v' => $fmtG($sum['net_weight']), 's' => 'المشتريات − المبيعات', 'tone' => $sum['net_weight'] >= 0 ? 'pos' : 'neg']],
                'note' => 'الرصيد الحالي بالمخزون (القطع المتاحة فقط) حسب العيار، ومقارنته بالمُشترى والمُباع خلال الفترة. يشمل رصيد «الذهب بالوزن» المجمّع.',
                'print' => route('reports.gold-weight.print', $q),
            ];
            $xlsx['mv'] = current_employee_can_route('reports.gold-weight.export') ? route('reports.gold-weight.export', $q) : null;
        }

        foreach ($groups as $gi => $g) {
            $groups[$gi]['xlsx'] = $xlsx[$g['k']] ?? null;
        }
        $first = $groups[0]['kpis'] ?? [];

        return [
            'key' => 'weight', 'title' => 'تقارير الأوزان', 'crumb' => 'الأوزان', 'accent' => self::GOLD_ACCENT,
            'sub' => 'أرصدة وحركة الذهب بالجرام وقيمتها بالتكلفة لكل تصنيف وعيار.',
            'period' => V2Report::period($filters['date_from'] ?? null, $filters['date_to'] ?? null),
            'kpis' => $first, 'groups' => $groups, 'action' => url()->current(),
            'filters' => [['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $filters['date_from'] ?? ''], ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $filters['date_to'] ?? '']],
            'print' => ['default' => $groups[0]['print'] ?? '#'],
            'csv' => true,
            'note' => 'تقارير مساحات «وزن» تُبنى على الرصيد المجمَّع لكل تصنيف وعيار لا على قطع مفردة. القيمة بالتكلفة.',
            '_initial' => $initial,
        ];
    }

    /* ───────────────────────────── مقارنة الفروع ───────────────────────────── */

    public static function branches(array $filters, array $d): array
    {
        $rows = $d['rows'];
        $s = $d['summary'];
        $tot = fn (string $k) => round((float) $rows->sum($k), 2);
        $scope = $d['selectedBranches']->isEmpty() ? 'كل الفروع' : ($d['selectedBranches']->count() === 1 ? $d['selectedBranches']->first()->name : $d['selectedBranches']->count().' فروع محددة');
        $cmpRows = $rows->map(fn ($r) => [[$r['workspace']->name], (int) $r['sales_count'], (float) $r['sales_total'], (float) $r['sales_tax'], (float) $r['returned_value'], (float) $r['purchases_total'], (float) $r['inventory_cost'], (float) $r['cash_balance'], $r['customers'].' / '.$r['suppliers'], (float) $r['net_profit']])->all();
        $q = self::q(['branch_ids' => $d['selectedBranchIds'], 'period' => 'custom', 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'activity' => $filters['activity'] !== 'all' ? $filters['activity'] : null, 'only_with_activity' => ! empty($filters['only_with_activity']) ? 1 : null, 'sort_by' => $filters['sort_by'] !== 'branch' ? $filters['sort_by'] : null, 'sort_direction' => $filters['sort_direction'] !== 'asc' ? $filters['sort_direction'] : null]);

        $groups = [[
            'k' => 'cmp', 'l' => 'مقارنة الفروع', 'unit' => 'فرع', 'n' => $rows->count(),
            'print' => route('main.reports.print', $q + ['report_type' => 'branch_comparison']),
            'cols' => [['l' => 'الفرع', 't' => 'who'], ['l' => 'فواتير البيع', 't' => 'n', 'cls' => 'rep-h2'], ['l' => 'إجمالي البيع', 't' => 'm', 'net' => true], ['l' => 'الضريبة', 't' => 'm', 'cls' => 'rep-h1'], ['l' => 'مرتجعات', 't' => 'm', 'dim0' => true], ['l' => 'مشتريات', 't' => 'm'], ['l' => 'المخزون (التكلفة)', 't' => 'm'], ['l' => 'الصناديق', 't' => 'm'], ['l' => 'عملاء/موردون', 't' => 'txt', 'cls' => 'rep-h2'], ['l' => 'صافي الربح', 't' => 'm', 'net' => true]],
            'rows' => $cmpRows,
            'foot' => $cmpRows ? ['الإجمالي', (int) $rows->sum('sales_count'), $tot('sales_total'), $tot('sales_tax'), $tot('returned_value'), $tot('purchases_total'), $tot('inventory_cost'), $tot('cash_balance'), null, $tot('net_profit')] : null,
            'drill' => $rows->values()->map(fn ($r) => [
                't' => $r['workspace']->name,
                'k' => [['إجمالي البيع', V2Report::fm($r['sales_total'])], ['المخزون', V2Report::fm($r['inventory_cost'])], ['الصناديق', V2Report::fm($r['cash_balance'])], ['صافي الربح', V2Report::fm($r['net_profit'])]],
                'cols' => [['l' => 'المؤشر', 't' => 'txt'], ['l' => 'القيمة', 't' => 'm'], ['l' => 'حصته من الإجمالي', 't' => 'pct']],
                'rows' => collect([['إجمالي البيع', 'sales_total'], ['المشتريات', 'purchases_total'], ['المخزون (التكلفة)', 'inventory_cost'], ['الصناديق', 'cash_balance'], ['صافي الربح', 'net_profit']])->map(fn ($m) => [$m[0], (float) $r[$m[1]], $tot($m[1]) != 0.0 ? (float) $r[$m[1]] / $tot($m[1]) * 100 : 0])->all(),
            ])->all(),
        ]];

        $fs = $d['financialStatements'];
        $labels = ['asset' => 'الأصول', 'liability' => 'الالتزامات', 'equity' => 'حقوق الملكية', 'revenue' => 'الإيرادات', 'cost_of_sales' => 'تكلفة المبيعات', 'expense' => 'المصروفات', 'other_income' => 'إيرادات أخرى', 'other_expense' => 'مصروفات أخرى'];
        $tb = collect($fs['trial_balance'] ?? []);
        $dt = round((float) $tb->sum('debit'), 2);
        $ct = round((float) $tb->sum('credit'), 2);
        $groups[] = [
            'k' => 'tb', 'l' => 'ميزان المراجعة المجمّع', 'unit' => 'حساب', 'n' => $tb->count(),
            'print' => route('main.reports.print', $q + ['report_type' => 'trial_balance']),
            'cols' => [['l' => 'الحساب', 't' => 'who'], ['l' => 'الرمز', 't' => 'doc'], ['l' => 'مدين', 't' => 'm'], ['l' => 'دائن', 't' => 'm'], ['l' => 'الرصيد', 't' => 'm', 'net' => true]],
            'rows' => $tb->map(fn ($r) => [[$r['name_ar']], (string) $r['code'], (float) $r['debit'], (float) $r['credit'], (float) $r['balance']])->values()->all(),
            'foot' => $tb->isNotEmpty() ? ['الإجمالي', null, $dt, $ct, round($dt - $ct, 2)] : null,
            'note' => 'مجمّع الفروع المحددة بنفس فلتر الفروع والفترة. يُفتح بالتفصيل من قسم المحاسبة.',
        ];
        $sect = function (iterable $byType) use ($labels) {
            $rows = [];
            foreach ($byType as $type => $items) {
                $items = collect($items);
                $rows[] = [[$labels[$type] ?? $type], '', round((float) $items->sum('balance'), 2)];
                foreach ($items as $it) {
                    $rows[] = [["\u{00A0}\u{00A0}\u{00A0}\u{00A0}".$it['name_ar']], (string) $it['code'], (float) $it['balance']];
                }
            }

            return $rows;
        };
        $groups[] = [
            'k' => 'bs', 'l' => 'الميزانية العمومية', 'unit' => 'بند',
            'print' => route('main.reports.print', $q + ['report_type' => 'balance_sheet']),
            'cols' => [['l' => 'البند', 't' => 'who'], ['l' => 'الرمز', 't' => 'doc'], ['l' => 'الرصيد', 't' => 'm', 'net' => true]],
            'rows' => $sect($fs['balance_sheet'] ?? []),
        ];
        $inc = $fs['income_statement'] ?? ['rows' => [], 'totals' => ['gross_profit' => 0, 'net_profit' => 0]];
        $incRows = $sect($inc['rows']);
        $groups[] = [
            'k' => 'is', 'l' => 'قائمة الدخل', 'unit' => 'بند',
            'print' => route('main.reports.print', $q + ['report_type' => 'income_statement']),
            'cols' => [['l' => 'البند', 't' => 'who'], ['l' => 'الرمز', 't' => 'doc'], ['l' => 'المبلغ', 't' => 'm', 'net' => true]],
            'rows' => $incRows, 'foot' => $incRows ? ['صافي الربح', null, (float) $inc['totals']['net_profit']] : null,
            'note' => 'مجمل الربح: '.V2Report::fm($inc['totals']['gross_profit']).' · صافي الربح: '.V2Report::fm($inc['totals']['net_profit']).'.',
        ];

        $branchOpts = $d['branches']->pluck('name', 'id')->all();

        return [
            'key' => 'branches', 'title' => 'مقارنة الفروع', 'crumb' => 'مقارنة الفروع', 'accent' => 'rep-admin',
            'sub' => 'مؤشرات كل فرع جنبًا إلى جنب: المبيعات والمشتريات والمخزون والسيولة والربح.',
            'period' => V2Report::period($filters['date_from'], $filters['date_to']).' · '.$scope,
            'kpis' => [
                ['l' => 'مبيعات الفروع', 'v' => V2Report::fm($s['sales_total']), 's' => 'ر.س · '.$rows->count().' فروع'],
                ['l' => 'مرتجعات البيع', 'v' => V2Report::fm($s['returned_value']), 's' => 'ر.س'],
                ['l' => 'المشتريات', 'v' => V2Report::fm($s['purchases_total']), 's' => 'ر.س'],
                ['l' => 'رصيد الصناديق', 'v' => V2Report::fm($s['cash_balance']), 's' => 'ر.س'],
                ['l' => 'صافي الربح', 'v' => V2Report::fm($s['net_profit']), 's' => 'بعد المرتجعات', 'tone' => $s['net_profit'] >= 0 ? 'pos' : 'neg'],
            ],
            'groups' => $groups, 'action' => route('main.reports.index'),
            'hidden' => ['period' => 'custom'],
            'filters' => [
                ['t' => 'date', 'name' => 'date_from', 'l' => 'من', 'v' => $filters['date_from']],
                ['t' => 'date', 'name' => 'date_to', 'l' => 'إلى', 'v' => $filters['date_to']],
                ['t' => 'select', 'name' => 'branch_id', 'l' => 'الفرع', 'v' => count($d['selectedBranchIds']) === 1 ? $d['selectedBranchIds'][0] : '', 'empty' => 'كل الفروع', 'options' => $branchOpts],
                ['t' => 'select', 'name' => 'activity', 'l' => 'نوع النشاط', 'v' => $filters['activity'] !== 'all' ? $filters['activity'] : '', 'empty' => 'كل النشاطات', 'options' => ['sales' => 'فروع لديها مبيعات', 'returns' => 'فروع لديها مرتجعات', 'purchases' => 'فروع لديها مشتريات', 'cash' => 'فروع لديها رصيد صناديق', 'inventory' => 'فروع لديها مخزون', 'profit' => 'فروع لديها ربح أو خسارة']],
                ['t' => 'select', 'name' => 'sort_by', 'l' => 'ترتيب حسب', 'v' => $filters['sort_by'] !== 'branch' ? $filters['sort_by'] : '', 'empty' => 'الفرع', 'options' => ['sales_total' => 'إجمالي البيع', 'returned_value' => 'المرتجعات', 'purchases_total' => 'المشتريات', 'cash_balance' => 'الصناديق', 'inventory_cost' => 'المخزون', 'net_profit' => 'صافي الربح']],
                ['t' => 'select', 'name' => 'sort_direction', 'l' => 'الاتجاه', 'v' => $filters['sort_direction'] === 'desc' ? 'desc' : '', 'empty' => 'تصاعدي', 'options' => ['desc' => 'تنازلي']],
            ],
            'print' => ['default' => $groups[0]['print']],
            'note' => 'يعرض الفروع المسموح لك بها فقط، بالقراءة فقط. القوائم المالية المجمّعة (ميزان، ميزانية، دخل) تبقى هنا لحين نقلها لقسم المحاسبة.',
            'empty' => 'لا توجد بيانات ضمن الفلاتر الحالية.',
        ];
    }
}
