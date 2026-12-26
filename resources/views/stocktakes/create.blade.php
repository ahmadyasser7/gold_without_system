@extends('layouts.app')

@section('title', 'جرد جديد')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('stocktakes.index'),
        'title' => 'جرد جديد',
    ])

    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
        <a href="{{ route('stocktakes.create') }}"
            class="rounded-lg px-4 py-2 text-xs font-bold transition {{ $mode === 'manual' ? 'bg-[#7F1D2D] text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            إضافة قطع للجرد
        </a>
        <a href="{{ route('stocktakes.create', ['mode' => 'checklist']) }}"
            class="rounded-lg px-4 py-2 text-xs font-bold transition {{ $mode === 'checklist' ? 'bg-[#7F1D2D] text-white' : 'text-slate-500 hover:bg-slate-50' }}">
            جرد بقائمة كل القطع
        </a>
    </div>

    @if ($mode === 'checklist')
        @include('partials._stocktake-checklist', [
            'storeUrl' => route('stocktakes.store'),
            'itemsUrl' => route('stocktakes.pickable-items'),
            'cancelUrl' => route('stocktakes.index'),
            'warehouses' => $warehouses,
        ])
    @else
        @include('partials._stocktake-item-picker', [
            'storeUrl' => route('stocktakes.store'),
            'itemsUrl' => route('stocktakes.pickable-items'),
            'cancelUrl' => route('stocktakes.index'),
            'warehouses' => $warehouses,
        ])
    @endif
</div>
@endsection
