@extends('v2.layouts.gk')
{{-- V2 · سندات الشراء. $vouchers $summary $search $type $status $sort --}}
@php ob_start(); @endphp
<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('purchase-vouchers.create') }}">سند شراء جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $vouchers->map(fn ($v) => ['url' => route('purchase-vouchers.show', $v), 'cells' => [
        '<span class="mono">'.e($v->voucher_no).'</span>', e($v->partyName() ?: '—').($v->partyPhone() ? ' <span class="mono" dir="ltr" style="color:#667">'.e($v->partyPhone()).'</span>' : ''),
        $v->isCash() ? 'نقدي' : 'مسجل', $v->voucher_date->format('Y/m/d'), (string) $v->items_count,
        $v->isLocked() ? '<span class="ui-chip ui-chip--neutral"><span class="ui-chip__dot" aria-hidden="true"></span>مقفل</span>' : '<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مفتوح</span>']])->all();
@endphp
@include('v2.partials._list', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'سندات الشراء', 'crumbs' => [['سندات الشراء']],
    'acts' => $acts, 'count' => $vouchers->total(), 'countLabel' => 'سند', 'pager' => $vouchers, 'note' => 'هذا الشهر '.$summary['this_month'].' · مقفلة '.$summary['locked'],
    'filters' => [['t' => 'q', 'name' => 'search', 'v' => $search, 'ph' => 'رقم السند، العميل، الجوال…'],
        ['t' => 'select', 'name' => 'type', 'v' => $type, 'opts' => ['all' => 'كل الأنواع', 'registered' => 'عميل مسجل', 'cash' => 'عميل نقدي']],
        ['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'open' => 'مفتوح', 'locked' => 'مقفل']],
        ['t' => 'select', 'name' => 'sort', 'v' => $sort, 'opts' => ['newest' => 'الأحدث أولًا', 'oldest' => 'الأقدم أولًا']]],
    'cols' => [['l' => 'رقم السند'], ['l' => 'العميل', 'grow' => 1], ['l' => 'النوع'], ['l' => 'التاريخ'], ['l' => 'القطع', 'e' => 1], ['l' => 'الحالة']],
    'rows' => $rows, 'emptyTitle' => 'لا توجد سندات شراء', 'emptyHint' => 'وثّق شراء القطع من العملاء بسند جديد.'])
