@extends('layouts.app')

@section('title', 'مرتجع شراء جديد')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('purchase-returns.index'),
        'title' => 'مرتجع شراء جديد',
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('purchase-returns.store'),
        'itemsUrl' => route('purchase-returns.returnable-items'),
        'cancelUrl' => route('purchase-returns.index'),
        'documentLabel' => 'فاتورة',
        'selectedParty' => $selectedParty,
        'sourceInvoice' => $sourceInvoice,
        'supportsWeightPool' => true,
        'weightPoolPartial' => 'partials._purchase-return-weight-pool-lines',
    ])
</div>
@endsection
