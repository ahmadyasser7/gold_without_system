@extends('v2.layouts.gk')
{{-- V2 · سندات صرف العملاء. $payouts $status $filters $summary $cashAccounts --}}
@php
    $stl = ['draft' => ['مسودة', 'wait'], 'unpaid' => ['غير مدفوع', 'neutral'], 'partial' => ['مدفوع جزئيًا', 'wait'], 'paid' => ['مكتمل', 'done'], 'canceled' => ['ملغى', 'alert']];
    ob_start();
@endphp
<a class="ui-btn ui-btn--primary fsa-act lst-b" id="bNew" href="{{ route('unpaid-items.index') }}">القطع مستحقة الدفع <kbd class="dv-k" dir="ltr">Ins</kbd></a>
@php
    $acts = ob_get_clean();
    $rows = $payouts->map(function ($p) use ($stl) { $s = $p->settlementStatus(); [$sl, $sc] = $stl[$s] ?? [$s, 'neutral'];
        return ['url' => route('customer-payouts.show', $p), 'cells' => [
            '<span class="mono">'.e($p->payout_no).'</span>', e($p->partyName()), $p->payout_date->format('Y/m/d'), number_format($p->total_amount, 2),
            number_format($p->paidAmount(), 2), number_format($p->remainingAmount(), 2), number_format($p->completionPercentage(), 0).'%',
            '<span class="ui-chip ui-chip--'.$sc.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span>']]; })->all();
    $cash = ['' => 'كل الصناديق'] + $cashAccounts->pluck('name', 'id')->all();
@endphp
@include('v2.partials._list', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'سندات صرف العملاء', 'crumbs' => [['سندات صرف العملاء']],
    'acts' => $acts, 'count' => $payouts->total(), 'countLabel' => 'سند', 'pager' => $payouts, 'note' => 'مسودات '.$summary['draft'].' · مدفوع '.number_format($summary['posted_value'], 2),
    'filters' => [['t' => 'q', 'name' => 'item_q', 'v' => $filters['item_q'] ?? '', 'ph' => 'كود/اسم القطعة…'],
        ['t' => 'select', 'name' => 'status', 'v' => $status, 'opts' => ['all' => 'كل الحالات', 'draft' => 'مسودة', 'partial' => 'مدفوع جزئيًا', 'paid' => 'مكتمل', 'canceled' => 'ملغى']],
        ['t' => 'select', 'name' => 'party_type', 'v' => $filters['party_type'] ?? '', 'opts' => ['' => 'كل الأطراف', 'customer' => 'عميل', 'supplier' => 'مورد']],
        ['t' => 'select', 'name' => 'cash_account_id', 'v' => $filters['cash_account_id'] ?? '', 'opts' => $cash],
        ['t' => 'date', 'l' => 'من', 'name' => 'date_from', 'v' => $filters['date_from'] ?? ''], ['t' => 'date', 'l' => 'إلى', 'name' => 'date_to', 'v' => $filters['date_to'] ?? '']],
    'cols' => [['l' => 'رقم السند'], ['l' => 'الطرف', 'grow' => 1], ['l' => 'التاريخ'], ['l' => 'المستحق', 'e' => 1], ['l' => 'المدفوع', 'e' => 1], ['l' => 'المتبقي', 'e' => 1], ['l' => 'الاستكمال', 'e' => 1], ['l' => 'الحالة']],
    'rows' => $rows, 'emptyTitle' => 'لا توجد سندات صرف', 'emptyHint' => 'ابدأ من «القطع مستحقة الدفع» لإنشاء سند.'])
