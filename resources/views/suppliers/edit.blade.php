@extends('layouts.app')

@section('title', 'تعديل مورد')

@section('content')
<div class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-4 text-lg font-semibold text-slate-800">تعديل: {{ $supplier->name }}</h2>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
        @csrf
        @method('PUT')
        @include('suppliers._form')
    </form>
</div>
@endsection
