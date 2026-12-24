@extends('v2.layouts.gk')
{{-- V2 · حجوزات العملاء (عربون). $reservations $search $status $summary --}}
@php
    $stl = ['active' => ['نشط', 'done'], 'partially_refunded' => ['مسترد جزئيًا', 'wait'], 'purchased' => ['تم الشراء', 'done'], 'refunded' => ['مسترد بالكامل', 'neutral'], 'canceled' => ['ملغى', 'alert']];
    ob_start();
@endphp
@if(current_employee_can_route('customer-reservations.create'))<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('customer-reservations.create') }}">حجز عربون جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>@endif
@php
    $acts = ob_get_clean();
    $rows = $reservations->map(function ($r) use ($stl) { [$sl, $sc] = $stl[$r->status] ?? [$r->status, 'neutral'];
        $exp = $r->expires_at->isPast() && in_array($r->status, ['active', 'partially_refunded'], true);
        return ['url' => route('customer-reservations.show', $r), 'cells' => [
            '<span class="mono">'.e($r->reservation_no).'</span>', e($r->partyName()).'<div style="color:#667;font-size:12px">'.($r->customer ? 'عميل مسجل' : 'عميل نقدي').'</div>',
            '<span class="mono">'.e($r->jewelryItem->item_code).'</span>', number_format($r->remainingDeposit(), 2),
            '<span class="mono">'.$r->expires_at->format('Y/m/d H:i').'</span>'.($exp ? '<div style="color:#b91c1c;font-size:12px">انتهت مدة الحجز</div>' : ''),
            '<span class="ui-chip ui-chip--'.($exp ? 'alert' : $sc).'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($exp ? 'منتهي المدة' : $sl).'</span>']]; })->all();
@endphp
@include('v2.partials._list', ['sec' => 'المبيعات', 'secUrl' => route('sales-invoices.index'), 'title' => 'حجوزات العملاء', 'crumbs' => [['حجوزات العملاء']],
    'acts' => $acts, 'count' => $reservations->total(), 'countLabel' => 'حجز', 'pager' => $reservations,
    'note' => 'العربون '.number_format($summary['deposits'], 2).' · متجاوزة المدة '.$summary['expired'],
    'filters' => [['t' => 'q', 'name' => 'search', 'v' => $search, 'ph' => 'رقم الحجز أو العميل…'],
        ['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'active' => 'نشط', 'partially_refunded' => 'مسترد جزئيًا', 'purchased' => 'تم الشراء', 'refunded' => 'مسترد بالكامل']]],
    'cols' => [['l' => 'رقم الحجز'], ['l' => 'العميل', 'grow' => 1], ['l' => 'القطعة'], ['l' => 'العربون المتبقي', 'e' => 1], ['l' => 'نهاية الحجز'], ['l' => 'الحالة']],
    'rows' => $rows, 'emptyTitle' => 'لا توجد حجوزات', 'emptyHint' => 'أنشئ حجز عربون جديد.'])
