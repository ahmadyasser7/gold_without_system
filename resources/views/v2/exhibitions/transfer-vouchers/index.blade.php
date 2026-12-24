@extends('v2.layouts.gk')
{{-- V2 · سندات المعرض. $exhibition $vouchers $counts $family --}}
@php
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('exhibitions.show', $exhibition) }}">المعرض <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('exhibitions.products.index', $exhibition) }}">المنتجات</a>
@if ($family)
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('exhibitions.vouchers.print-all', ['exhibition' => $exhibition, 'family' => $family, 'style' => 'plain']) }}">طباعة الكل (عادية)</a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('exhibitions.vouchers.print-all', ['exhibition' => $exhibition, 'family' => $family, 'style' => 'illustrated']) }}">طباعة الكل (مصورة)</a>
@endif
<span class="dv-sep" aria-hidden="true"></span>
<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" id="bReturn">سند مرتجع جديد</button>
@if ($exhibition->status !== 'closed')<button type="button" class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew">سند جديد <kbd class="dv-k" dir="ltr">Ins</kbd></button>@endif
@php
    $acts = ob_get_clean();
    $opts = ['' => 'الكل ('.$counts->sum().')', 'transfer' => 'نقل قبل المعرض ('.($counts['transfer'] ?? 0).')', 'stocktake' => 'جرد بعد المعرض ('.($counts['stocktake'] ?? 0).')', 'return' => 'مرتجعات ('.($counts['return'] ?? 0).')'];
    $rows = $vouchers->map(fn ($v) => ['url' => route('exhibitions.vouchers.show', [$exhibition, $v]), 'cells' => [
        '<span class="mono">'.e($v->voucher_no).'</span>', e($v->typeLabel()), e($v->source_kind === 'external' || $v->origin ? $v->originLabel() : '—'), $v->voucher_date->format('Y/m/d'), (string) $v->lines_count, e($v->createdBy?->name ?? '—'),
        '<a href="'.route('exhibitions.vouchers.print', [$exhibition, $v]).'" target="_blank">طباعة</a> · <a href="'.route('exhibitions.vouchers.print', [$exhibition, $v, 'style' => 'illustrated']).'" target="_blank">مصورة</a>']])->all();
@endphp
@include('v2.partials._list', ['sec' => 'المعارض', 'secUrl' => route('exhibitions.index'), 'title' => 'سندات '.$exhibition->name,
    'crumbs' => [['المعارض', route('exhibitions.index')], [$exhibition->name, route('exhibitions.show', $exhibition)], ['المنتجات والسندات']],
    'acts' => $acts, 'count' => $vouchers->total(), 'countLabel' => 'سند', 'pager' => $vouchers,
    'filters' => [['t' => 'select', 'name' => 'family', 'v' => $family, 'opts' => $opts]],
    'cols' => [['l' => 'رقم السند'], ['l' => 'النوع'], ['l' => 'أصل القطع'], ['l' => 'التاريخ'], ['l' => 'عدد القطع', 'e' => 1], ['l' => 'أنشأه', 'grow' => 1], ['l' => 'طباعة']],
    'rows' => $rows, 'emptyTitle' => 'لا توجد سندات بعد', 'emptyHint' => 'أنشئ سند نقل أو جرد أو مرتجع من الأعلى.',
    'extra' => view('v2.exhibitions.transfer-vouchers._dialogs', ['exhibition' => $exhibition])->render()])
