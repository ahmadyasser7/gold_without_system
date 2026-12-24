@php
    // تعديل مسودة سند عرض: يعيد استخدام صفحة الإنشاء V2 بعد تعبئة old() (الأسطر تصل جاهزة في initialLines).
        $isPosted = $voucher->status === 'posted';
    if (! session()->hasOldInput()) {
        session()->now('_old_input', array_filter([
            'party_type' => $voucher->party_type, 'party_id' => $voucher->customer_id ?: $voucher->supplier_id,
            'voucher_date' => $voucher->voucher_date?->format('Y-m-d'), 'payment_timing' => $voucher->payment_timing,
            'cash_account_id' => $voucher->cash_account_id, 'notes' => $voucher->notes,
        ], fn ($v) => $v !== null && $v !== ''));
    }
@endphp
@include('v2.offer-vouchers.create')
