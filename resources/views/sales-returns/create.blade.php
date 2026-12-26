@extends('layouts.app')

@section('title', 'مرتجع بيع جديد')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('sales-returns.index'),
        'title' => 'مرتجع بيع جديد',
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('sales-returns.store'),
        'itemsUrl' => route('sales-returns.returnable-items'),
        'cancelUrl' => route('sales-returns.index'),
        'documentLabel' => 'فاتورة',
        'selectedParty' => $selectedParty,
        'sourceInvoice' => $sourceInvoice,
        'singlePartyType' => 'customer',
        'costLabel' => 'سعر البيع',
        'showSettlement' => true,
        'cashAccounts' => $cashAccounts,
        'supportsWeightPool' => true,
    ])
</div>
@endsection
