@extends('layouts.app')

@section('title', 'سند شراء جديد')

@section('content')
<div class="mx-auto max-w-[1000px]">
    @include('partials._form-page-header', [
        'backRoute' => route('purchase-vouchers.index'),
        'title' => 'إنشاء سند شراء',
    ])

    @include('purchase-vouchers._form', [
        'voucher' => null,
        'action' => route('purchase-vouchers.store'),
    ])
</div>
@endsection
