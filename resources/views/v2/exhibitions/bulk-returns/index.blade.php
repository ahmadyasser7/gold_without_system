@extends('v2.layouts.gk')
{{-- V2 · مرتجعات الجملة. $exhibition $groups --}}
@php
    $ex = $exhibition; ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $ex) }}">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<span class="dv-sep" aria-hidden="true"></span><a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('exhibitions.bulk-returns.create', $ex) }}"><i data-ic="plus" data-s="18" data-w="2"></i>مرتجع جملة جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $groups->map(fn ($g) => ['url' => route('exhibitions.bulk-returns.show', [$ex, $g]), 'cells' => [e($g->return_no), e($g->exhibitionSupplier->name), $g->return_date->format('Y/m/d'), (string) $g->lines_count]])->all();
@endphp
@include('v2.partials._list', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'إرجاع فائض جملة — '.$ex->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['إرجاع فائض جملة']],
    'count' => $groups->total(), 'countLabel' => 'مرتجع', 'acts' => $acts, 'filters' => [],
    'cols' => [['l' => 'رقم المرتجع'], ['l' => 'المورد', 'grow' => true], ['l' => 'التاريخ'], ['l' => 'عدد القطع', 'e' => true]],
    'rows' => $rows, 'pager' => $groups, 'emptyTitle' => 'لا توجد مرتجعات جملة بعد', 'emptyHint' => 'يُرجع القطع الخارجية المتوفرة لموردها دفعة واحدة.',
])
