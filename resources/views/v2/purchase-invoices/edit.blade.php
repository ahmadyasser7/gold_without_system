@php
    // تعديل مسودة فاتورة شراء: يعيد استخدام صفحة الإنشاء V2 بعد تعبئة old() (الأسطر تصل جاهزة من الكنترولر في initialLines).
        $isPosted = $invoice->status === 'posted';
    if (! session()->hasOldInput()) {
        $birth = $invoice->walk_in_birth_date ? $invoice->walk_in_birth_date->format('Y-m-d') : null;
        session()->now('_old_input', array_filter([
            'party_type' => $invoice->party_type, 'party_id' => $invoice->customer_id ?: $invoice->supplier_id,
            'walk_in_name' => $invoice->walk_in_name, 'walk_in_phone' => $invoice->walk_in_phone, 'walk_in_identity_number' => $invoice->walk_in_identity_number,
            'walk_in_nationality_country_id' => $invoice->walk_in_nationality_country_id, 'walk_in_birth_date' => $birth,
            'invoice_date' => $invoice->invoice_date?->format('Y-m-d'), 'payment_timing' => $invoice->payment_timing, 'payment_method' => $invoice->payment_method,
            'cash_account_id' => $invoice->cash_account_id, 'tax_mode' => $invoice->tax_mode, 'notes' => $invoice->notes,
        ], fn ($v) => $v !== null && $v !== ''));
    }
@endphp
@include('v2.purchase-invoices.create')
