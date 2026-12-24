@extends('v2.layouts.gk')
{{-- V2 · تقرير تسوية معرض مُقفل. $exhibition $report --}}
@php
    $s = $report->snapshot ?? []; $n = fn ($v) => number_format((float) $v, 2);
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $exhibition) }}">{{ $exhibition->name }} <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>مُجمّد نهائيًا</span><span class="mono">'.e($exhibition->code).'</span><span>أُقفل بتاريخ <b class="mono">'.e($exhibition->closed_at?->format('Y/m/d h:i A')).'</b></span>';
    $kpis = [['إجمالي المبيعات (قبل المرتجعات)', $n($s['gross_sales'] ?? 0)], ['إجمالي المرتجعات', '−'.$n($s['returned_value'] ?? 0)], ['صافي المبيعات', $n($report->net_sales)], ['تكلفة القطع المباعة', '−'.$n($report->cogs)], ['مجمل الربح', $n($report->gross_profit)], ['إجمالي مصاريف المعرض', '−'.$n($report->total_expenses)], ['صافي الربح (ر.س)', $n($report->net_profit)]];
    $tables = [['t' => 'إحصاءات المعرض', 'cols' => [['l' => 'عدد الفواتير', 'e' => 1], ['l' => 'إجمالي القطع', 'e' => 1], ['l' => 'نفدت كميتها', 'e' => 1], ['l' => 'إجمالي المتبقي', 'e' => 1]],
        'rows' => [[(string) ($s['sales_count'] ?? 0), (string) ($s['products_total'] ?? 0), (string) ($s['products_sold_out'] ?? 0), (string) ($s['products_remaining'] ?? 0)]]]];
    if (! empty($s['cash_box'])) { $cb = $s['cash_box'];
        $tables[] = ['t' => 'تسوية صندوق نقدية المعرض', 'cols' => [['l' => 'الرصيد التشغيلي وقت الإقفال', 'e' => 1], ['l' => 'المبلغ المُسوَّى فعليًا', 'e' => 1], ['l' => 'الفرق', 'e' => 1], ['l' => 'سند التحويل']],
            'rows' => [[$n($cb['operational_balance_at_closing']), $n($cb['settled_amount']), $n($cb['variance']), '#'.e($cb['cash_transfer_id'])]]]; }
    if (! empty($s['expenses_by_category'])) {
        $tables[] = ['t' => 'المصاريف حسب التصنيف', 'cols' => [['l' => 'التصنيف'], ['l' => 'المبلغ', 'e' => 1]],
            'rows' => collect($s['expenses_by_category'])->map(fn ($a, $c) => [e(\App\Models\ExhibitionExpense::CATEGORY_LABELS[$c] ?? $c), $n($a)])->values()->all()]; }
@endphp
@include('v2.partials._doc', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'تقرير التسوية النهائي — '.$exhibition->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['تقرير التسوية']], 'acts' => $acts, 'info' => $info, 'kpis' => $kpis, 'tables' => $tables])
