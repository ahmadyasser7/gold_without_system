@extends('v2.layouts.gk')
{{-- V2 · مبيعات المعرض. $exhibition $sales $status $search $summary --}}
@php
    $ex = $exhibition;
    $chip = fn ($s) => '<span class="ui-chip ui-chip--'.($s === 'posted' ? 'done' : 'alert').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.($s === 'posted' ? 'مُرحّل' : 'ملغى').'</span>';
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($ex->status === 'active')<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('exhibitions.sales.create', $ex) }}"><i data-ic="plus" data-s="18" data-w="2"></i>بيع جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
@php
    $acts = ob_get_clean();
    $rows = $sales->map(fn ($s) => ['url' => route('exhibition-sales.show', $s), 'cells' => [e($s->sale_no), e($s->partyName()), $s->created_at->format('Y/m/d H:i'), (string) $s->lines_count, number_format($s->total, 2), $chip($s->status)]])->all();
@endphp
@include('v2.partials._list', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'مبيعات معرض '.$ex->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['المبيعات']],
    'count' => $summary['total'], 'countLabel' => 'فاتورة', 'note' => $summary['posted_count'].' مرحّلة · '.number_format($summary['posted_total'], 2).' ر.س', 'acts' => $acts,
    'filters' => [['t' => 'q', 'name' => 'search', 'v' => $search, 'ph' => 'رقم الفاتورة أو العميل…'], ['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'posted' => 'مُرحّل', 'canceled' => 'ملغى']]],
    'cols' => [['l' => 'رقم الفاتورة'], ['l' => 'العميل', 'grow' => true], ['l' => 'التاريخ'], ['l' => 'القطع', 'e' => true], ['l' => 'الإجمالي', 'e' => true], ['l' => 'الحالة']],
    'rows' => $rows, 'pager' => $sales, 'countLabel' => 'فاتورة', 'emptyTitle' => 'لا توجد مبيعات بعد',
])
