@extends('layouts.app')

@section('title', 'تعديل صندوق')

@section('content')
<div class="max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-4 text-lg font-semibold text-slate-800">تعديل: {{ $cashAccount->name }}</h2>

    <form method="POST" action="{{ route('accounting.cash-accounts.update', $cashAccount) }}">
        @csrf
        @method('PUT')
        @include('accounting.cash-accounts._form')
    </form>
</div>
@endsection
