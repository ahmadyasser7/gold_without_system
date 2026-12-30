@php
    // تعديل مسودة فاتورة بيع: يعيد استخدام صفحة الإنشاء V2 بعد تعبئة old() ببيانات الفاتورة (الحقول نفسها تُرسل إلى sales-invoices.update).
    if (! session()->hasOldInput()) {
        $invoice->loadMissing('lines.jewelryItem');
        $oldLines = [];
        foreach ($invoice->lines as $i => $l) {
            $oldLines[] = $l->line_type === 'weight_pool'
                ? ['line_type' => 'weight_pool', 'product_category_id' => $l->product_category_id, 'warehouse_id' => $l->warehouse_id, 'weight_g' => (float) $l->weight_g,
                    'gold_price_per_gram' => (float) $l->gold_price_per_gram, 'manufacturing_fee' => (float) $l->manufacturing_fee, 'stones_weight_g' => (float) $l->stones_weight_g, 'description' => $l->description]
                : ['line_type' => 'serialized', 'jewelry_item_id' => $l->jewelry_item_id, 'unit_price' => (float) $l->unit_price];
        }
        $splits = collect($invoice->payment_allocations ?? [])->map(fn ($a) => ['method' => $a['method'] ?? 'cash', 'amount' => $a['amount'] ?? '', 'cash_account_id' => $a['cash_account_id'] ?? '', 'card_type_id' => $a['card_type_id'] ?? null, 'card_label' => $a['card_label'] ?? null])->values()->all();
        session()->now('_old_input', array_filter([
            'customer_type' => $invoice->customer_id ? 'registered' : 'walk_in', 'party_id' => $invoice->customer_id,
            'walk_in_name' => $invoice->walk_in_name, 'walk_in_phone' => $invoice->walk_in_phone, 'walk_in_has_tax_number' => $invoice->walk_in_has_tax_number ? 1 : null,
            'walk_in_national_address' => $invoice->walk_in_national_address, 'walk_in_tax_number' => $invoice->walk_in_tax_number, 'walk_in_commercial_register' => $invoice->walk_in_commercial_register,
            'walk_in_identity_type' => $invoice->walk_in_identity_type, 'walk_in_identity_number' => $invoice->walk_in_identity_number, 'walk_in_nationality_country_id' => $invoice->walk_in_nationality_country_id,
            'notes' => $invoice->notes, 'tax_mode' => $invoice->tax_mode, 'payment_mode' => $splits ? 'split' : 'single', 'payment_splits' => $splits,
            'payment_method' => $invoice->payment_method ?: ($invoice->customer_id && ! $splits ? 'credit' : null), 'cash_account_id' => $invoice->cash_account_id, 'card_type_id' => $invoice->card_type_id, 'card_label' => $invoice->card_label,
            'lines' => $oldLines,
        ], fn ($v) => $v !== null && $v !== ''));
    }
    $initialItems = [];
@endphp
@include('v2.sales-invoices.create')
