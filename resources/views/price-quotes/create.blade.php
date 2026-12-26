@extends('layouts.app')

@section('title', 'عرض سعر جديد')

@section('content')
@php
    // استعادة الأسطر المدخلة إذا رُفض الحفظ.
    $initialWeightLines = collect(old('lines', []))->map(fn ($line) => [
        'category_id' => $line['product_category_id'] ?? null,
        'warehouse_id' => $inventoryWarehouses->first()->id,
        'description' => $line['description'] ?? '',
        'weight_g' => $line['weight_g'] ?? 0,
        'stones_weight_g' => $line['stones_weight_g'] ?? null,
        'gold_price_per_gram' => $line['gold_price_per_gram'] ?? 0,
        'sale_price' => $line['sale_price'] ?? 0,
    ])->values()->all();
@endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', ['backRoute' => route('price-quotes.index'), 'title' => 'إنشاء عرض سعر'])
    @include('price-quotes._errors')

    <form method="POST" action="{{ route('price-quotes.store') }}">
        @csrf
        <div class="space-y-5">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="relative min-w-0 overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    @include('partials._sale-weight-pool-lines', ['weightPoolBalances' => collect()])
                </div>
                @include('partials._sale-summary-sidebar', [
                    'taxMode' => 'inclusive',
                    'saveLabel' => 'حفظ عرض السعر',
                    'checkout' => true,
                    'checkoutLabel' => 'إتمام عرض السعر',
                    'cancelRoute' => route('price-quotes.index'),
                    'summaryTitle' => 'ملخص العرض',
                    'saveHint' => 'يُنشأ لعرض السعر قيد محاسبي بحسابات خاصة بالعروض، ولا يُنشئ فاتورة.',
                ])
            </div>
            @include('partials._nostock-checkout-dialog', [
                'innerView' => 'price-quotes._customer-fields',
                'dialogTitle' => 'إتمام عرض السعر',
                'buttons' => [['label' => 'حفظ عرض السعر', 'primary' => true]],
            ])
        </div>
    </form>
</div>
@endsection
