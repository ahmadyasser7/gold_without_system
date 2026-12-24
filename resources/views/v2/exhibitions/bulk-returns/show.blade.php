@extends('v2.layouts.gk')
{{-- V2 · مرتجع جملة. $exhibition $bulkReturn --}}
@php
    $b = $bulkReturn; $ex = $exhibition;
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.bulk-returns.index', $ex) }}">القائمة <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@php
    $acts = ob_get_clean();
    $info = '<span>المورد: <b>'.e($b->exhibitionSupplier->name).'</b></span><span class="mono">'.$b->return_date->format('Y/m/d').'</span>';
@endphp
@include('v2.partials._doc', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'مرتجع جملة '.$b->return_no,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['إرجاع فائض جملة', route('exhibitions.bulk-returns.index', $ex)], [$b->return_no]],
    'acts' => $acts, 'info' => $info,
    'tables' => [['t' => 'القطع المُرجعة', 'cols' => [['l' => 'الكود'], ['l' => 'القطعة'], ['l' => 'التصنيف']], 'rows' => $b->lines->map(fn ($l) => [e($l->exhibitionProduct->item_code), e($l->exhibitionProduct->name), e($l->exhibitionProduct->category->name ?? '')])->all()]],
])
