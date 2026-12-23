<?php

namespace App\Support;

use App\Models\ItemMovement;
use Carbon\Carbon;

/** يبني مصفوفة $rep لإطار v2.reports._frame لصفحات المخزون القرائية (أرصدة/حركة/دوران). */
class V2StockReports
{
    private const ACCENT = 'rep-inv';

    public static function balances($rows, $whNames, $catNames, array $f, $warehouses): array
    {
        $total = (float) $rows->sum('cost');
        $share = fn ($v) => $total > 0 ? (float) $v / $total * 100 : 0;
        $byWh = $rows->groupBy('warehouse_id')->map(fn ($g, $id) => [$whNames[$id] ?? '—', (int) $g->sum('cnt'), (float) $g->sum('weight'), (float) $g->sum('cost'), $share($g->sum('cost'))])->sortByDesc(3)->values()->all();
        $byCat = $rows->groupBy('category_id')->map(fn ($g, $id) => [$catNames[$id] ?? 'بلا تصنيف', (int) $g->sum('cnt'), (float) $g->sum('weight'), (float) $g->sum('cost'), $share($g->sum('cost'))])->sortByDesc(3)->values()->all();
        $matrix = $rows->sortBy(fn ($r) => ($whNames[$r->warehouse_id] ?? '').($catNames[$r->category_id] ?? ''))->map(fn ($r) => [$whNames[$r->warehouse_id] ?? '—', $catNames[$r->category_id] ?? 'بلا تصنيف', (int) $r->cnt, (float) $r->weight, (float) $r->cost, (float) $r->sell])->values()->all();
        $hide = hide_sell_price();

        $cols = fn ($first) => [['l' => $first, 't' => 'who'], ['l' => 'القطع', 't' => 'n'], ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'قيمة التكلفة', 't' => 'm'], ['l' => 'الحصة', 't' => 'share']];
        $foot = ['الإجمالي', (int) $rows->sum('cnt'), (float) $rows->sum('weight'), $total, null];
        $mcols = [['l' => 'المستودع', 't' => 'who'], ['l' => 'التصنيف', 't' => 'txt'], ['l' => 'القطع', 't' => 'n'], ['l' => 'الوزن (جم)', 't' => 'g'], ['l' => 'قيمة التكلفة', 't' => 'm']];
        if (! $hide) {
            $mcols[] = ['l' => 'قيمة البيع', 't' => 'm'];
        } else {
            $matrix = array_map(fn ($r) => array_slice($r, 0, 5), $matrix);
        }
        $mfoot = ['الإجمالي', null, (int) $rows->sum('cnt'), (float) $rows->sum('weight'), $total] + ($hide ? [] : [5 => (float) $rows->sum('sell')]);

        $kpis = [['l' => 'القطع المتوفرة', 'v' => V2Report::fi($rows->sum('cnt')), 's' => 'حالة «متوفرة بالمخزون»'], ['l' => 'قيمة التكلفة', 'v' => V2Report::fm($total), 's' => 'ر.س'], ['l' => 'إجمالي الوزن (جم)', 'v' => V2Report::fm($rows->sum('weight'), 3), 's' => 'كل الأعيرة']];

        return [
            'key' => 'stock-balances', 'title' => 'أرصدة المخزون', 'crumb' => 'أرصدة المخزون', 'accent' => self::ACCENT,
            'sub' => 'أرصدة القطع المتوفرة لكل مستودع وتصنيف.', 'period' => 'كما بتاريخ '.V2Report::showDate(now()->toDateString()),
            'kpis' => $kpis, 'action' => route('reports.stock-balances'),
            'groups' => [
                ['k' => 'wh', 'l' => 'حسب المستودع', 'n' => count($byWh), 'unit' => 'مستودع', 'cols' => $cols('المستودع'), 'rows' => $byWh, 'foot' => $byWh ? $foot : null],
                ['k' => 'cat', 'l' => 'حسب التصنيف', 'n' => count($byCat), 'unit' => 'تصنيف', 'cols' => $cols('التصنيف'), 'rows' => $byCat, 'foot' => $byCat ? $foot : null],
                ['k' => 'mx', 'l' => 'مستودع × تصنيف', 'n' => count($matrix), 'unit' => 'سطر', 'cols' => $mcols, 'rows' => $matrix, 'foot' => $matrix ? $mfoot : null],
            ],
            'filters' => [
                ['t' => 'select', 'name' => 'warehouse_id', 'l' => 'المستودع', 'v' => $f['warehouse_id'], 'empty' => 'كل المستودعات', 'options' => $warehouses->pluck('name', 'id')->all()],
                ['t' => 'select', 'name' => 'category_id', 'l' => 'التصنيف', 'v' => $f['category_id'], 'empty' => 'كل التصنيفات', 'options' => $catNames->all()],
            ],
            'print' => null, 'xlsx' => null, 'csv' => true, 'template' => null,
            'note' => 'القيمة بتكلفة القطعة المسجَّلة (وليست FIFO). للتفاصيل حتى مستوى القطعة افتح تقرير المخزون.', 'empty' => 'لا توجد قطع متوفرة ضمن الفلاتر.',
        ];
    }

    public static function movements($paginator, array $f, $warehouses): array
    {
        $rows = [];
        foreach ($paginator as $m) {
            $it = $m->item;
            $cat = $m->category();
            $rows[] = [
                $m->moved_at?->format('Y/m/d'), [$m->label(), match ($cat) { 'in' => 'done', 'out' => 'alert', 'return' => 'info', default => 'wait' }],
                [$it?->name ?: optional($it?->category)->name ?: '—', $it?->item_code, $it ? route('items.show', $it->id) : null],
                [$m->ref_no ?: '—', $m->documentUrl()], $m->party_name, $m->amount !== null ? (float) $m->amount : null, $m->note,
            ];
        }
        $q = array_filter($f, fn ($v) => $v !== null && $v !== '');

        return [
            'key' => 'item-movements', 'title' => 'حركة القطع', 'crumb' => 'حركة القطع', 'accent' => self::ACCENT,
            'sub' => 'سجل حركات القطع: شراء وبيع ومرتجعات ونقل وجرد وحجز.', 'period' => V2Report::period($f['from'], $f['to']),
            'kpis' => [['l' => 'عدد الحركات', 'v' => V2Report::fi($paginator->total()), 's' => 'ضمن الفلاتر الحالية']], 'action' => route('reports.item-movements'),
            'groups' => [[
                'k' => 'mv', 'l' => 'الحركات', 'n' => $paginator->total(), 'unit' => 'حركة', 'total' => $paginator->total(), 'pager' => $paginator,
                'cols' => [['l' => 'التاريخ', 't' => 'date'], ['l' => 'الحركة', 't' => 'chip'], ['l' => 'القطعة', 't' => 'who', 'link' => true], ['l' => 'المرجع', 't' => 'doc'], ['l' => 'الطرف', 't' => 'txt'], ['l' => 'المبلغ', 't' => 'm'], ['l' => 'ملاحظة', 't' => 'txt', 'cls' => 'rep-h1']],
                'rows' => $rows, 'foot' => null,
            ]],
            'filters' => [
                ['t' => 'date', 'name' => 'from', 'l' => 'من', 'v' => $f['from']], ['t' => 'date', 'name' => 'to', 'l' => 'إلى', 'v' => $f['to']],
                ['t' => 'select', 'name' => 'type', 'l' => 'نوع الحركة', 'v' => $f['type'], 'empty' => 'كل الحركات', 'options' => collect(ItemMovement::TYPE_LABELS)->map(fn ($v) => $v[0])->all()],
                ['t' => 'select', 'name' => 'warehouse_id', 'l' => 'المستودع', 'v' => $f['warehouse_id'], 'empty' => 'كل المستودعات', 'options' => $warehouses->pluck('name', 'id')->all()],
                ['t' => 'q', 'name' => 'q', 'l' => 'بحث', 'v' => $f['q'], 'ph' => 'كود القطعة أو المرجع أو الطرف'],
            ],
            'print' => null, 'xlsx' => null, 'csv' => true, 'template' => null, 'empty' => 'لا توجد حركات ضمن الفلاتر الحالية.',
        ];
    }

    public static function turnover($sold, $stock, $catNames, array $f): array
    {
        $days = max(1, Carbon::parse($f['from'])->diffInDays(Carbon::parse($f['to'])) + 1);
        $ids = $sold->keys()->merge($stock->keys())->unique();
        $rows = [];
        foreach ($ids as $id) {
            $soldCnt = $sold->get($id, collect())->count();
            $soldCost = (float) $sold->get($id, collect())->sum(fn ($m) => (float) optional($m->item)->cost);
            $stCnt = (int) ($stock[$id]->cnt ?? 0);
            $stCost = (float) ($stock[$id]->cost ?? 0);
            $rate = $stCost > 0 ? $soldCost / $stCost : null;
            $cover = $soldCnt > 0 ? round($stCnt / ($soldCnt / $days)) : null;
            $rows[] = [$catNames[$id] ?? 'بلا تصنيف', $soldCnt, $soldCost, $stCnt, $stCost, $rate, $cover];
        }
        usort($rows, fn ($a, $b) => $b[2] <=> $a[2]);
        $tSold = array_sum(array_column($rows, 1));
        $tSoldCost = array_sum(array_column($rows, 2));
        $tStCost = array_sum(array_column($rows, 4));

        return [
            'key' => 'stock-turnover', 'title' => 'دوران المخزون', 'crumb' => 'دوران المخزون', 'accent' => self::ACCENT,
            'sub' => 'سرعة تصريف المخزون لكل تصنيف خلال الفترة.', 'period' => V2Report::period($f['from'], $f['to']),
            'kpis' => [
                ['l' => 'القطع المباعة', 'v' => V2Report::fi($tSold), 's' => 'خلال الفترة'], ['l' => 'تكلفة المباع', 'v' => V2Report::fm($tSoldCost), 's' => 'ر.س'],
                ['l' => 'مخزون حالي بالتكلفة', 'v' => V2Report::fm($tStCost), 's' => 'ر.س'], ['l' => 'معدل الدوران', 'v' => $tStCost > 0 ? number_format($tSoldCost / $tStCost, 2) : '—', 's' => 'تكلفة المباع ÷ المخزون الحالي'],
            ],
            'action' => route('reports.stock-turnover'),
            'groups' => [[
                'k' => 'tv', 'l' => 'حسب التصنيف', 'n' => count($rows), 'unit' => 'تصنيف',
                'cols' => [['l' => 'التصنيف', 't' => 'who'], ['l' => 'مباع (قطعة)', 't' => 'n'], ['l' => 'تكلفة المباع', 't' => 'm'], ['l' => 'مخزون حالي (قطعة)', 't' => 'n'], ['l' => 'مخزون حالي (تكلفة)', 't' => 'm'], ['l' => 'معدل الدوران', 't' => 'txt'], ['l' => 'أيام التغطية', 't' => 'txt']],
                'rows' => array_map(fn ($r) => [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5] === null ? '—' : number_format($r[5], 2), $r[6] === null ? '—' : $r[6]], $rows),
                'foot' => $rows ? ['الإجمالي', $tSold, $tSoldCost, array_sum(array_column($rows, 3)), $tStCost, null, null] : null,
            ]],
            'filters' => [['t' => 'date', 'name' => 'from', 'l' => 'من', 'v' => $f['from']], ['t' => 'date', 'name' => 'to', 'l' => 'إلى', 'v' => $f['to']]],
            'print' => null, 'xlsx' => null, 'csv' => true, 'template' => null,
            'note' => 'معدل الدوران = تكلفة القطع المباعة (بيع عادي أو بمعرض) خلال الفترة ÷ تكلفة المخزون المتوفر حاليًا. أيام التغطية = المخزون الحالي ÷ متوسط البيع اليومي.',
            'empty' => 'لا بيانات للفترة.',
        ];
    }
}
