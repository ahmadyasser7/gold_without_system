@extends('layouts.app')

@section('title', 'تعديل مرتجع سند أمانة')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('quotation-returns.show', $quotationReturn),
        'title' => 'تعديل مرتجع سند أمانة '.$quotationReturn->return_no,
        'badge' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @include('partials._return-item-picker', [
        'storeUrl' => route('quotation-returns.update', $quotationReturn),
        'itemsUrl' => route('quotation-returns.returnable-items'),
        'cancelUrl' => route('quotation-returns.show', $quotationReturn),
        'documentLabel' => 'سند',
        'selectedParty' => $selectedParty,
        'singlePartyType' => 'customer',
        'costLabel' => 'سعر الحجز',
        'initialItems' => $initialItems,
        'method' => 'PUT',
        'returnDate' => $quotationReturn->return_date,
        'notes' => $quotationReturn->reason,
        'submitLabel' => 'حفظ التعديلات',
    ])
</div>
@endsection
