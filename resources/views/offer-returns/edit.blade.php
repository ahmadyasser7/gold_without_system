@extends('layouts.app')

@php $isPosted = $offerReturn->status === 'posted'; @endphp

@section('title', $isPosted ? 'تصحيح مرتجع سند عرض مُرحّل' : 'تعديل مرتجع سند عرض')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('offer-returns.show', $offerReturn),
        'title' => ($isPosted ? 'تصحيح مرتجع سند عرض مُرحّل ' : 'تعديل مرتجع سند عرض ').$offerReturn->return_no,
        'badge' => $isPosted
            ? ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-emerald-700']
            : ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($isPosted)
        @include('partials._posted-return-correction', [
            'updateUrl' => route('offer-returns.update', $offerReturn),
            'cancelUrl' => route('offer-returns.show', $offerReturn),
            'partyLabel' => 'مالك الأمانة',
            'partyName' => $offerReturn->offerVoucher?->partyName() ?? '—',
            'returnDate' => $offerReturn->return_date,
            'notes' => $offerReturn->notes,
            'lines' => $offerReturn->lines,
        ])
    @else
    @include('partials._return-item-picker', [
        'storeUrl' => route('offer-returns.update', $offerReturn),
        'itemsUrl' => route('offer-returns.returnable-items'),
        'cancelUrl' => route('offer-returns.show', $offerReturn),
        'documentLabel' => 'سند',
        'selectedParty' => $selectedParty,
        'initialItems' => $initialItems,
        'method' => 'PUT',
        'returnDate' => $offerReturn->return_date,
        'notes' => $offerReturn->notes,
        'submitLabel' => 'حفظ التعديلات',
        'supportsWeightPool' => true,
        'voucherMode' => true,
        'weightPoolPartial' => 'partials._offer-return-weight-pool-lines',
        'initialWeightLines' => $initialWeightLines,
    ])
    @endif
</div>
@endsection
