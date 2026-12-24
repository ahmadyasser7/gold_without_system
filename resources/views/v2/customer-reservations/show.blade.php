@extends('v2.layouts.gk')
{{-- V2 · حجز عميل. $reservation $cashAccounts $receiptVouchers --}}
@include('v2.partials._xf')
@php
    $r = $reservation; $stl = ['active' => ['نشط', 'done'], 'partially_refunded' => ['مسترد جزئيًا', 'wait'], 'purchased' => ['تم الشراء', 'done'], 'refunded' => ['مسترد بالكامل', 'neutral'], 'canceled' => ['ملغى', 'alert']];
    [$sl, $sc] = $stl[$r->status] ?? [$r->status, 'neutral'];
    $canAct = in_array($r->status, ['active', 'partially_refunded'], true); $isExpired = $canAct && $r->expires_at->isPast(); if ($isExpired) { [$sl, $sc] = ['منتهي المدة', 'alert']; }
    $ml = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $remDep = (float) $r->remainingDeposit(); $remPrice = $r->remainingPrice(); $item = $r->jewelryItem;
    $allocs = collect($r->payment_allocations ?? []); $mixed = $allocs->count() > 1;
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route('customer-reservations.index') }}">الحجوزات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
@if ($canAct)
<a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ route('sales-invoices.create', ['customer_reservation' => $r->id]) }}">إصدار فاتورة بيع</a>
<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" data-dlg="extend">تمديد الحجز</button>
@if ($remPrice > 0)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" data-dlg="payment">إضافة دفعة</button>@endif
@if ($r->refundable && $remDep > 0)<button type="button" class="ui-btn ui-btn--soft fsa-act lst-b" data-dlg="refund">استرداد العربون</button>@endif
@elseif ($r->salesInvoice)<a class="ui-btn ui-btn--soft fsa-act lst-b" href="{{ route('sales-invoices.show', $r->salesInvoice) }}">فاتورة {{ $r->salesInvoice->invoice_no }}</a>@endif
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route('customer-reservations.print', $r) }}">طباعة</a>
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.$sc.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span><span>'.e($r->partyName()).'</span><span class="mono">'.$r->created_at->format('Y/m/d').'</span><span>الحجز حتى <b class="mono">'.$r->expires_at->format('Y/m/d h:i A').'</b></span><span>'.($r->refundable ? 'قابل للاسترداد' : 'غير قابل للاسترداد').'</span>'.($r->customer?->phone || $r->walk_in_phone ? '<span class="mono" dir="ltr">'.e($r->customer?->phone ?: $r->walk_in_phone).'</span>' : '').($r->notes ? '<span>'.e(\Illuminate\Support\Str::limit($r->notes, 80)).'</span>' : '');
    $kpis = [['السعر المتفق عليه', number_format($r->agreed_price, 2)], [$r->payments->isNotEmpty() ? 'إجمالي العربون المدفوع' : 'العربون الأصلي', number_format($r->deposit_amount, 2)], ['العربون المتبقي', number_format($remDep, 2)], ['المتبقي على العميل', number_format((float) $remPrice, 2)]];
    if ((float) $r->deposit_applied > 0) { $kpis[] = ['المستخدم في الفاتورة', number_format($r->deposit_applied, 2)]; }
    if ((float) $r->deposit_refunded > 0) { $kpis[] = ['المبلغ المسترد', number_format($r->deposit_refunded, 2)]; }
    $vl = fn ($v) => $v ? '<a href="'.route('accounting.receipt-vouchers.show', $v).'" class="mono">'.e($v->voucher_no ?? $v->id).'</a>' : '—';
    $payRows = [];
    if ($allocs->isNotEmpty()) { foreach ($allocs as $a) { $v = $receiptVouchers->get($a['receipt_voucher_id'] ?? null); $payRows[] = ['العربون الأول — '.e($ml[$a['method'] ?? ''] ?? ($a['method'] ?? '')), number_format($a['amount'], 2), $vl($v)]; } }
    else { $v = $receiptVouchers->get($r->receipt_voucher_id); $payRows[] = ['العربون الأول — '.e($ml[$r->payment_method] ?? $r->payment_method), number_format($r->deposit_amount, 2), $vl($v)]; }
    foreach ($r->payments as $x) { $payRows[] = ['دفعة إضافية — '.e($ml[$x->method] ?? $x->method).' · '.$x->created_at->format('Y/m/d'), number_format($x->amount, 2), $vl($x->receiptVoucher)]; }
    $tables = [['t' => 'القطعة المحجوزة', 'cols' => [['l' => 'كود القطعة'], ['l' => 'القطعة'], ['l' => 'العيار / الوزن'], ['l' => 'السعر المتفق', 'e' => 1]],
        'rows' => [['<a href="'.route('items.show', $item).'" class="mono">'.e($item->item_code).'</a>', e($item->name ?: $item->category?->name ?: 'قطعة مجوهرات'), e(($item->karat ? 'عيار '.$item->karat : '—').' / '.($item->weight_g ? number_format((float) $item->weight_g, 3).' جم' : '—')), number_format($r->agreed_price, 2)]]],
        ['t' => 'الدفعات', 'cols' => [['l' => 'البيان'], ['l' => 'المبلغ', 'e' => 1], ['l' => 'سند القبض']], 'rows' => $payRows]];
    if ($r->refunds->isNotEmpty()) { $tables[] = ['t' => 'عمليات الاسترداد', 'cols' => [['l' => 'التاريخ'], ['l' => 'السبب'], ['l' => 'المبلغ', 'e' => 1]], 'rows' => $r->refunds->map(fn ($f) => [$f->created_at->format('Y/m/d'), e($f->reason ?: '—'), number_format($f->amount, 2)])->all()]; }
@endphp
@include('v2.partials._doc', ['sec' => 'المبيعات', 'secUrl' => route('sales-invoices.index'), 'title' => 'حجز '.$r->reservation_no,
    'crumbs' => [['حجوزات العملاء', route('customer-reservations.index')], [$r->reservation_no]], 'acts' => $acts, 'info' => $info, 'kpis' => $kpis, 'tables' => $tables,
    'extra' => view('v2.customer-reservations._dialogs', compact('r', 'canAct', 'remPrice', 'remDep', 'cashAccounts'))->render()])
