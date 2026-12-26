@extends('layouts.app')

@section('title', 'مرتجع سند عرض جديد')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('offer-returns.index'),
        'title' => 'مرتجع سند عرض جديد',
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('offer-returns.store'),
        'itemsUrl' => route('offer-returns.returnable-items'),
        'cancelUrl' => route('offer-returns.index'),
        'documentLabel' => 'سند',
        'selectedParty' => $selectedParty,
        'supportsWeightPool' => true,
        'voucherMode' => true,
        'weightPoolPartial' => 'partials._offer-return-weight-pool-lines',
    ])
</div>
@endsection
