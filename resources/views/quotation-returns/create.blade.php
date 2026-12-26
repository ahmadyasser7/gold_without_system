@extends('layouts.app')

@section('title', 'مرتجع سند أمانة جديد')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('quotation-returns.index'),
        'title' => 'مرتجع سند أمانة جديد',
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('quotation-returns.store'),
        'itemsUrl' => route('quotation-returns.returnable-items'),
        'cancelUrl' => route('quotation-returns.index'),
        'documentLabel' => 'سند',
        'selectedParty' => $selectedParty,
        'singlePartyType' => 'customer',
        'costLabel' => 'سعر الحجز',
    ])
</div>
@endsection
