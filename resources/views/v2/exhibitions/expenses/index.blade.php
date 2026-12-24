@extends('v2.layouts.gk')
{{-- V2 · مصاريف المعرض. $exhibition $expenses $status $summary --}}
@php
    $ex = $exhibition; ob_start();
    $chip = fn ($t, $c) => '<span class="ui-chip ui-chip--'.$c.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.$t.'</span>';
    $st = ['draft' => ['مسودة', 'wait'], 'posted' => ['مُرحّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    $pst = ['unpaid' => ['غير مسدد', 'alert'], 'partial' => ['مسدد جزئيًا', 'wait'], 'paid' => ['مسدد بالكامل', 'done']];
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('exhibitions.expenses.create', $ex) }}"><i data-ic="plus" data-s="18" data-w="2"></i>مصروف جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $expenses->map(fn ($x) => ['url' => route('exhibitions.expenses.show', [$ex, $x]), 'cells' => [e($x->categoryLabel()), $x->expense_date->format('Y/m/d'), number_format($x->total(), 2), $chip($pst[$x->payment_status][0], $pst[$x->payment_status][1]), $chip($st[$x->status][0], $st[$x->status][1])]])->all();
@endphp
@include('v2.partials._list', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'مصاريف معرض '.$ex->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['المصاريف']],
    'count' => $summary['total'], 'countLabel' => 'مصروف', 'note' => 'المرحّل '.number_format($summary['posted_total'], 2).' · المتبقي '.number_format($summary['unpaid_remaining'], 2), 'acts' => $acts,
    'filters' => [['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى']]],
    'cols' => [['l' => 'التصنيف', 'grow' => true], ['l' => 'التاريخ'], ['l' => 'الإجمالي', 'e' => true], ['l' => 'حالة السداد'], ['l' => 'الحالة']],
    'rows' => $rows, 'pager' => $expenses, 'emptyTitle' => 'لا توجد مصاريف بعد',
])
