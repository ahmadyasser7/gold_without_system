@extends('v2.layouts.gk')
{{-- V2 · سند معرض. $exhibition $voucher --}}
@php
    $lines = $voucher->lines; $products = $lines->map->exhibitionProduct;
    $qty = fn ($p) => $voucher->isTransfer() ? max(1, (int) $p->quantity) : 1;
    $totalCount = $products->sum($qty);
    $totalWeight = $products->sum(fn ($p) => (float) $p->weight_g * $qty($p));
    $totalCost = $products->sum(fn ($p) => (float) $p->cost_price * $qty($p));
    $totalPrice = $lines->sum(fn ($l) => (float) $l->exhibition_price * $qty($l->exhibitionProduct));
    $totalDeclared = $lines->sum(fn ($l) => (float) $l->declared_value * $qty($l->exhibitionProduct));
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.vouchers.index', $exhibition) }}">السندات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher]) }}">طباعة عادية</a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher, 'style' => 'illustrated']) }}">طباعة مصوّرة</a>
<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bSnap">سجل النسخ المعتمدة</button>
@php
    $acts = ob_get_clean();
    $info = '<span class="mono">'.e($voucher->voucher_no).'</span><span>'.e($voucher->typeLabel()).'</span><span class="mono">'.$voucher->voucher_date->format('Y/m/d').'</span><span>أنشأه: '.e($voucher->createdBy?->name ?? '—').'</span><span>'.e($voucher->originLabel()).'</span>'.($voucher->notes ? '<span>'.e(\Illuminate\Support\Str::limit($voucher->notes, 100)).'</span>' : '');
    $rows = $lines->map(function ($l) use ($qty) { $p = $l->exhibitionProduct; return [
        '<span class="mono">'.e($p->item_code).'</span>', e($p->name), e($p->source_type === 'inventory' ? 'المخزون' : 'خارجية — '.($p->exhibitionSupplier?->name ?? '—')), e($p->karat ?: '—'),
        $p->weight_g !== null ? number_format((float) $p->weight_g, 3) : '—', (string) $qty($p), number_format((float) $p->cost_price, 2), number_format((float) $l->exhibition_price, 2),
        $l->declared_value !== null ? number_format((float) $l->declared_value, 2) : '—', e($p->statusLabel())]; })->all();
    $extra = '<div class="vd" id="dlgS" hidden style="position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.35);display:grid;place-items:center"><form onsubmit="return false" style="background:#fff;border-radius:6px;width:min(94%,520px);box-shadow:0 12px 40px rgba(0,0,0,.2)"><h3 style="margin:0;padding:10px 16px;border-bottom:1px solid var(--c-line);font-size:14px">سجل النسخ المعتمدة — '.e($voucher->voucher_no).'</h3><div id="snapBody" style="padding:12px 16px;max-height:60vh;overflow:auto"></div><div style="padding:10px 16px;border-top:1px solid var(--c-line)"><button class="ui-btn ui-btn--plain" type="button" id="snapX">إغلاق <kbd class="dv-k" dir="ltr">Esc</kbd></button></div></form></div>'
        .'<script>document.addEventListener("DOMContentLoaded",function(){var d=document.getElementById("dlgS"),b=document.getElementById("snapBody");d.style.display="none";function c(){d.style.display="none"}document.getElementById("snapX").onclick=c;d.addEventListener("click",function(e){if(e.target===d)c()});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&d.style.display!=="none"){e.stopImmediatePropagation();c()}},true);document.getElementById("bSnap").onclick=function(){d.style.display="grid";b.textContent="جارٍ التحميل...";fetch('.json_encode(route('exhibitions.vouchers.print-snapshots.index', [$exhibition, $voucher])).',{headers:{Accept:"text/html"}}).then(function(r){if(!r.ok)throw 0;return r.text()}).then(function(h){b.innerHTML=h}).catch(function(){b.textContent="تعذّر تحميل السجل."})}});</script>';
@endphp
@include('v2.partials._doc', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => $voucher->typeLabel().' '.$voucher->voucher_no,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['السندات', route('exhibitions.vouchers.index', $exhibition)], [$voucher->voucher_no]],
    'acts' => $acts, 'info' => $info, 'extra' => $extra,
    'kpis' => [['عدد القطع', number_format($totalCount)], ['إجمالي الوزن (جم)', number_format($totalWeight, 3)], ['إجمالي التكلفة', number_format($totalCost, 2)], ['إجمالي سعر المعرض', number_format($totalPrice, 2)], ['إجمالي القيمة المصرّحة', number_format($totalDeclared, 2)]],
    'tables' => [['t' => 'قطع السند', 'cols' => [['l' => 'كود القطعة'], ['l' => 'الاسم'], ['l' => 'المصدر'], ['l' => 'العيار'], ['l' => 'الوزن', 'e' => 1], ['l' => 'الكمية', 'e' => 1], ['l' => 'التكلفة', 'e' => 1], ['l' => 'سعر المعرض', 'e' => 1], ['l' => 'القيمة المصرّحة', 'e' => 1], ['l' => 'الحالة الآن']], 'rows' => $rows]]])
