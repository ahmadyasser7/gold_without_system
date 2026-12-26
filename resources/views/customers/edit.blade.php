@extends('layouts.app')

@section('title', 'تعديل عميل')

@section('content')
<div class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-4 text-lg font-semibold text-slate-800">تعديل: {{ $customer->name }}</h2>

    <form method="POST" action="{{ route('customers.update', $customer) }}">
        @csrf
        @method('PUT')
        @include('customers._form')
    </form>
</div>
@endsection
