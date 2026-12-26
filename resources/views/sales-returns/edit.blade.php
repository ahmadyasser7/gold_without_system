@extends('layouts.app')

@section('title', 'تعديل مرتجع بيع')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('sales-returns.show', $salesReturn),
        'title' => 'تعديل مرتجع بيع '.$salesReturn->return_no,
        'badge' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('sales-returns.update', $salesReturn),
        'itemsUrl' => route('sales-returns.returnable-items'),
        'cancelUrl' => route('sales-returns.show', $salesReturn),
        'documentLabel' => 'فاتورة',
        'selectedParty' => $selectedParty,
        'sourceInvoice' => $sourceInvoice,
        'singlePartyType' => 'customer',
        'costLabel' => 'سعر البيع',
        'initialItems' => $initialItems,
        'method' => 'PUT',
        'returnDate' => $salesReturn->return_date,
        'notes' => $salesReturn->notes,
        'showSettlement' => true,
        'settlementType' => $salesReturn->settlement_type,
        'selectedCashAccountId' => $salesReturn->cash_account_id,
        'cashAccounts' => $cashAccounts,
        'submitLabel' => 'حفظ التعديلات',
        'supportsWeightPool' => true,
        'initialWeightLines' => $initialWeightLines,
    ])
</div>
@endsection
