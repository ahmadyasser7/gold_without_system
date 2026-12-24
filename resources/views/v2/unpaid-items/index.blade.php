@extends('v2.layouts.gk')
{{-- V2 · قطع مستحقة الدفع. $rows(paginator) $summary $partyTotals $partyOptions $categoryOptions $sorts $f $hasFilters --}}
@php
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bNew" href="{{ route('customer-payouts.index') }}">سندات الصرف السابقة</a>
@php
    $acts = ob_get_clean();
    $tbl = $rows->map(function ($row) use ($partyTotals) { $item = $row['item']; $pk = $row['party_type'].'-'.$row['party_id'];
        $voucher = $row['voucher'] ? '<a href="'.route('offer-vouchers.show', $row['voucher']).'" class="mono">'.e($row['voucher']->voucher_no).'</a>'.($row['payout'] ? ' · <a href="'.route('customer-payouts.show', $row['payout']).'" class="mono">'.e($row['payout']->payout_no).'</a>' : '')
            : 'قطعة قديمة'.($row['payout'] ? ' · <a href="'.route('customer-payouts.show', $row['payout']).'" class="mono">'.e($row['payout']->payout_no).'</a>' : '');
        $acts = $row['payout'] ? '<a href="'.route('customer-payouts.show', $row['payout']).'">سند الصرف</a>'
            : '<a href="'.route('customer-payouts.create', ['party_type' => $row['party_type'], 'party_id' => $row['party_id'], 'item_id' => $item->id]).'">صرف القطعة</a> · <a href="'.route('customer-payouts.create', ['party_type' => $row['party_type'], 'party_id' => $row['party_id']]).'">صرف الطرف</a>';
        return ['cells' => [
            e($row['party_name']).'<div style="color:#667;font-size:12px">'.($row['party_type'] === 'customer' ? 'عميل' : 'مورد').' · إجمالي مستحقاته '.number_format($partyTotals[$pk] ?? 0, 2).'</div>',
            '<a href="'.route('items.show', $item).'" class="mono">'.e($item->item_code).'</a>', e($item->name ?: ($row['category'] ?? '—')).'<div style="color:#667;font-size:12px">'.e($row['category']).($item->karat ? ' · عيار '.e($item->karat) : '').'</div>',
            $voucher, e($row['sold_at'] ?? '—').($row['sale_no'] ? '<div style="color:#667;font-size:12px">'.e($row['sale_no']).'</div>' : ''),
            number_format($row['due'], 2).($row['share'] > 0 ? '<div style="color:#667;font-size:12px">منها نصيب ربح '.number_format($row['share'], 2).'</div>' : ''), e($item->payoutStatusLabel()), $acts]]; })->all();
    $dt = fn ($v) => str_replace('-', '/', (string) $v);
    $pt = collect($partyOptions)->pluck('label', 'value')->all(); $ct = collect($categoryOptions)->pluck('label', 'value')->all();
@endphp
@include('v2.partials._list', ['sec' => 'المشتريات', 'secUrl' => route('purchase-invoices.index'), 'title' => 'قطع مستحقة الدفع', 'crumbs' => [['قطع مستحقة الدفع']],
    'acts' => $acts, 'count' => $rows->total(), 'countLabel' => 'قطعة', 'pager' => $rows,
    'note' => 'أطراف '.$summary['parties'].' · إجمالي المستحق '.number_format($summary['total'], 2).' ر.س'.($hasFilters ? ' (من '.number_format($summary['all_total'], 2).')' : ''),
    'filters' => [['t' => 'q', 'name' => 'q', 'v' => $f['q'], 'ph' => 'اسم الطرف، كود القطعة، رقم السند… أو >5000'],
        ['t' => 'select', 'name' => 'party_type', 'v' => $f['partyType'], 'opts' => ['all' => 'كل الأطراف', 'customer' => 'عملاء', 'supplier' => 'موردون']],
        ['t' => 'select', 'name' => 'party', 'v' => $f['party'], 'opts' => ['' => 'كل الأطراف المحددة'] + $pt],
        ['t' => 'select', 'name' => 'category_id', 'v' => $f['categoryId'], 'opts' => ['' => 'كل الأصناف'] + $ct],
        ['t' => 'select', 'name' => 'payout_status', 'v' => $f['payoutStatus'], 'opts' => ['all' => 'كل حالات السداد', 'unpaid' => 'غير مسدد', 'partial' => 'مسدد جزئيًا']],
        ['t' => 'date', 'l' => 'بيعت من', 'name' => 'from', 'v' => $dt($f['from'])], ['t' => 'date', 'l' => 'إلى', 'name' => 'to', 'v' => $dt($f['to'])],
        ['t' => 'select', 'name' => 'sort', 'v' => $f['sort'], 'opts' => $sorts]],
    'cols' => [['l' => 'الطرف', 'grow' => 1], ['l' => 'كود القطعة'], ['l' => 'القطعة'], ['l' => 'سند العرض'], ['l' => 'البيع'], ['l' => 'المبلغ المستحق', 'e' => 1], ['l' => 'السداد'], ['l' => 'الإجراءات']],
    'rows' => $tbl, 'emptyTitle' => $summary['all_items'] === 0 ? 'لا توجد قطع مستحقة الدفع حاليًا' : 'لا توجد قطع مطابقة للتصفية',
    'emptyHint' => 'تُعبّأ القائمة تلقائيًا لما تُباع قطعة دخلت عبر سند عرض مؤجل.'])
