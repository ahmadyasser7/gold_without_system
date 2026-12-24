@extends('v2.layouts.gk')
{{-- V2 · مرتجع بيع معرض. $exhibitionReturn --}}
@php
    $r = $exhibitionReturn; $sale = $r->exhibitionSale; $ex = $sale->exhibition;
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibition-sales.show', $sale) }}">الفاتورة {{ $sale->sale_no }} <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibition-returns.print', $r) }}" target="_blank">طباعة</a>
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--done"><span class="ui-chip__dot" aria-hidden="true"></span>نهائي</span><span>العميل: <b>'.e($sale->partyName()).'</b></span><span>طريقة الرد: '.e($r->refundMethodLabel()).'</span><span class="mono">'.$r->created_at->format('Y/m/d H:i').'</span>'.($r->notes ? '<span>'.e(\Illuminate\Support\Str::limit($r->notes, 80)).'</span>' : '');
@endphp
@include('v2.partials._doc', [
    'sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'مرتجع معرض '.$r->return_no,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$ex->name, route('exhibitions.show', $ex)], ['فاتورة '.$sale->sale_no, route('exhibition-sales.show', $sale)], [$r->return_no]],
    'acts' => $acts, 'info' => $info,
    'tables' => [['t' => 'القطع المرتجعة', 'cols' => [['l' => 'كود القطعة'], ['l' => 'القطعة'], ['l' => 'الكمية', 'e' => 1], ['l' => 'الوجهة']],
        'rows' => $r->lines->map(fn ($l) => [e($l->exhibitionProduct->item_code), e($l->exhibitionProduct->name), (string) $l->qty, e($l->returnToLabel())])->all()]],
])
