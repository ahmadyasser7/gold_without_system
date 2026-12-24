@extends('v2.layouts.gk')
{{-- V2 · مرتجعات الشراء. $returns $search $status $summary $selectedReturns --}}
@php
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مرحَّل', 'done'], 'canceled' => ['ملغى', 'alert']];
    ob_start();
@endphp
<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('purchase-returns.create') }}">مرتجع شراء جديد <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $returns->map(function ($r) use ($stl) { [$sl, $st] = $stl[$r->status] ?? [$r->status, 'neutral'];
        return ['url' => route('purchase-returns.show', $r), 'cells' => [
            '<span class="mono">'.e($r->return_no).'</span>', '<span class="mono">'.e($r->purchaseInvoice?->invoice_no ?? '—').'</span>', e($r->purchaseInvoice?->partyName() ?? '—'),
            $r->return_date?->format('Y/m/d'), (string) $r->lines_count, '<span class="ui-chip ui-chip--'.$st.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span>']]; })->all();
@endphp
@include('v2.partials._list', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'مرتجعات الشراء',
    'crumbs' => [['مرتجعات الشراء']], 'acts' => $acts, 'count' => $returns->total(), 'countLabel' => 'مرتجع', 'pager' => $returns,
    'note' => 'مسودة '.$summary['draft'].' · مرحَّل '.$summary['posted'],
    'filters' => [['t' => 'q', 'name' => 'search', 'v' => $search, 'ph' => 'رقم المرتجع أو المورد…'], ['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'draft' => 'مسودة', 'posted' => 'مرحَّل', 'canceled' => 'ملغى']]],
    'cols' => [['l' => 'رقم المرتجع'], ['l' => 'فاتورة الشراء'], ['l' => 'المورد', 'grow' => 1], ['l' => 'التاريخ'], ['l' => 'عدد القطع', 'e' => 1], ['l' => 'الحالة']],
    'rows' => $rows, 'emptyTitle' => 'لا توجد مرتجعات شراء', 'emptyHint' => 'أنشئ مرتجعًا من فاتورة شراء مُرحّلة.'])
