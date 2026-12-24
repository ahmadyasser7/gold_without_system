@extends('v2.layouts.gk')
{{-- V2 · تفاصيل سند قبض/صرف. $voucher $voucherType [$linkedItems] --}}
@php
    $isReceipt = $voucherType === 'receipt';
    $title = $isReceipt ? 'سند قبض' : 'سند صرف';
    $indexRoute = $isReceipt ? 'accounting.receipt-vouchers.index' : 'accounting.payment-vouchers.index';
    $printRoute = $isReceipt ? 'accounting.receipt-vouchers.print' : 'accounting.payment-vouchers.print';
    $partyType = $isReceipt ? $voucher->payer_type : $voucher->payee_type;
    $partyName = $isReceipt ? $voucher->payerLabel() : $voucher->payeeLabel();
    $partyTypeLabels = ['customer' => 'عميل', 'supplier' => 'مورد', 'employee' => 'موظف', 'other' => 'جهة أخرى'];
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $stl = ['draft' => ['مسودة', 'wait'], 'posted' => ['مُرحّل', 'done'], 'canceled' => ['ملغى', 'neutral']];
    [$sl, $sc] = $stl[$voucher->status] ?? [$voucher->status, 'neutral'];
    $empPay = ['salary' => 'راتب', 'advance' => 'سلفة', 'custody' => 'عهدة', 'expense_reimbursement' => 'تعويض مصروف'];
    $isReturned = $isReceipt ? (bool) $voucher->return_payment_voucher_id : (bool) $voucher->return_receipt_voucher_id;
    $returnVoucher = $isReceipt ? $voucher->returnPaymentVoucher : $voucher->returnReceiptVoucher;
    $returnVoucherRoute = $isReceipt ? 'accounting.payment-vouchers.show' : 'accounting.receipt-vouchers.show';
    $returnedReceipt = $isReceipt ? null : $voucher->returnedReceiptVoucher;
    $blockReason = $isReceipt ? $voucher->returnBlockReason() : null;
    $returnAction = null;
    if ($isReceipt) {
        if (! $isReturned && $blockReason === null) { $returnAction = ['url' => route('accounting.receipt-vouchers.reverse', $voucher), 'confirm' => 'إنشاء سند صرف عكسي لإرجاع سند القبض؟']; }
    } elseif ($voucher->status === 'posted' && ! $isReturned && ! $returnedReceipt && in_array($voucher->payee_type, ['customer', 'other'], true)) {
        $returnAction = ['url' => route('accounting.payment-vouchers.return-receipt', $voucher), 'confirm' => 'إنشاء سند قبض عكسي لإرجاع سند الصرف؟'];
    }
    $showHint = $isReceipt && $voucher->status === 'posted' && ! $isReturned && $blockReason !== null;
    $lnk = fn ($url, $t) => '<a class="mono" href="'.e($url).'">'.e($t).'</a>';
    ob_start();
@endphp
<a class="ui-btn ui-btn--soft fsa-act lst-b" id="bBack" href="{{ route($indexRoute) }}">السندات <kbd class="dv-k" dir="ltr">Esc</kbd></a>
<a class="ui-btn ui-btn--soft fsa-act lst-b" target="_blank" href="{{ route($printRoute, $voucher) }}">طباعة</a>
@if ($returnAction)
<form method="POST" action="{{ $returnAction['url'] }}" data-confirm="{{ $returnAction['confirm'] }}" style="display:inline">@csrf @method('PATCH')<button type="submit" class="ui-btn ui-btn--soft fsa-act lst-b">إرجاع السند</button></form>
@endif
@if ($voucher->status !== 'canceled' && ! $isReturned && ! $returnedReceipt)
<a class="ui-btn ui-btn--primary fsa-act lst-b" href="{{ route($indexRoute, ['edit' => $voucher->id]) }}">تعديل السند</a>
@endif
@php
    $acts = ob_get_clean();
    $info = '<span class="ui-chip ui-chip--'.$sc.'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($sl).'</span>'
        .($isReturned ? '<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>مُرجَع</span>' : '')
        .($returnedReceipt ? '<span class="ui-chip ui-chip--wait"><span class="ui-chip__dot" aria-hidden="true"></span>إرجاع لسند قبض</span>' : '')
        .'<span>'.e($partyTypeLabels[$partyType] ?? $partyType).': '.e($partyName).'</span><span class="mono">'.($voucher->voucher_date?->format('Y/m/d') ?? '').'</span>';
    $rows = [
        ['رقم السند', '<span class="mono">'.e($voucher->voucher_no).'</span>'],
        [$isReceipt ? 'الصندوق المستلم' : 'الصندوق الصارف', e($voucher->cashAccount?->name ?? '—')],
        ['الحساب المقابل', $voucher->counterAccount ? e($voucher->counterAccount->code.' - '.$voucher->counterAccount->name_ar) : '—'],
        ['طريقة الدفع', e($methodLabels[$voucher->method] ?? $voucher->method)],
        ['المرجع', e($voucher->reference ?: '—')],
    ];
    if (! $isReceipt && $partyType === 'employee') { $rows[] = ['نوع دفعة الموظف', e($empPay[$voucher->employee_payment_type] ?? '—')]; }
    $rows[] = ['تاريخ الترحيل', '<span class="mono">'.($voucher->posted_at ? str_replace('-', '/', $voucher->posted_at->format('Y-m-d H:i')) : '—').'</span>'];
    $rows[] = ['القيد المحاسبي', $voucher->journalEntry ? $lnk(route('accounting.journal-entries.show', $voucher->journalEntry), $voucher->journalEntry->entry_no) : '—'];
    if ($isReturned) {
        $rows[] = [$isReceipt ? 'سند صرف الإرجاع' : 'سند قبض الإرجاع', $returnVoucher ? $lnk(route($returnVoucherRoute, $returnVoucher), $returnVoucher->voucher_no) : '—'];
        $rows[] = ['تاريخ الإرجاع', '<span class="mono">'.($voucher->returned_at ? str_replace('-', '/', $voucher->returned_at->format('Y-m-d H:i')) : '—').'</span>'];
    }
    if ($returnedReceipt) { $rows[] = ['هذا السند إرجاع لسند القبض', $lnk(route('accounting.receipt-vouchers.show', $returnedReceipt), $returnedReceipt->voucher_no)]; }
    $rows[] = ['الملاحظات', nl2br(e($voucher->notes ?: 'لا توجد ملاحظات.'))];
    $tables = [['t' => 'بيانات السند', 'cols' => [['l' => 'البند'], ['l' => 'القيمة']], 'rows' => $rows]];
    if (! $isReceipt && isset($linkedItems) && $linkedItems->isNotEmpty()) {
        $tables[] = ['t' => 'القطع المسددة بهذا السند', 'cols' => [['l' => 'القطعة'], ['l' => 'الاسم'], ['l' => 'المبلغ المسدد', 'e' => 1], ['l' => 'حالة القطعة الآن'], ['l' => 'سند الصرف']],
            'rows' => $linkedItems->map(fn ($l) => ['<span class="mono">'.e($l['code']).'</span>', e($l['name'] ?: '—'), number_format($l['amount'], 2), e($l['status_label']), $lnk(route('customer-payouts.show', $l['payout_id']), $l['payout_no'])])->values()->all()];
    }
@endphp
@include('v2.partials._doc', ['sec' => 'الحسابات', 'secUrl' => route($indexRoute), 'title' => $title.' '.$voucher->voucher_no,
    'crumbs' => [[$isReceipt ? 'سندات القبض' : 'سندات الصرف', route($indexRoute)], [$voucher->voucher_no]], 'acts' => $acts, 'info' => $info,
    'note' => $showHint ? 'سبب عدم إتاحة الإرجاع: '.$blockReason : null,
    'kpis' => [['المبلغ (ر.س)', number_format((float) $voucher->amount, 2)]], 'tables' => $tables])
