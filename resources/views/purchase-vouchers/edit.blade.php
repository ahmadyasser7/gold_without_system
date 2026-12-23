@extends('layouts.app')

@section('title', 'تعديل سند شراء '.$voucher->voucher_no)

@section('content')
<div class="mx-auto max-w-[1000px]">
    @include('partials._form-page-header', [
        'backRoute' => route('purchase-vouchers.show', $voucher),
        'title' => 'تعديل سند الشراء '.$voucher->voucher_no,
    ])

    @include('purchase-vouchers._form', [
        'voucher' => $voucher,
        'action' => route('purchase-vouchers.update', $voucher),
    ])
</div>
@endsection
