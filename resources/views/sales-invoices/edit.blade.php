@extends('layouts.app')

@section('title', 'تعديل فاتورة بيع')

@section('content')
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('sales-invoices.show', $invoice),
        'title' => 'تعديل فاتورة بيع '.$invoice->invoice_no,
        'badge' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('sales-invoices.update', $invoice) }}">
        @csrf
        @method('PUT')
        <div class="space-y-5">
            @if (current_workspace_is_no_stock())
            {{-- «وزن بدون مخزون»: الأسطر والملخص في الصفحة، وبيانات المشتري والدفع في نافذة «إتمام التعديل». --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="relative min-w-0 overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-800">القطع المباعة</h2>
                        <p class="text-[11px] text-slate-400">أضف قطعًا مفردة من المخزون أو أسطر ذهب بالوزن — يمكن الجمع بين النوعين بنفس الفاتورة</p>
                    </div>
                </div>

                @include('partials._sale-line-type-tabs')
                </div>
                @include('partials._sale-summary-sidebar', ['taxMode' => $invoice->tax_mode, 'saveLabel' => 'حفظ التعديلات', 'cancelRoute' => route('sales-invoices.show', $invoice), 'checkout' => true, 'checkoutLabel' => 'إتمام التعديل'])
            </div>
            @include('partials._nostock-checkout-dialog', [
                'innerView' => 'sales-invoices._header-fields',
                'dialogTitle' => 'إتمام التعديل',
                'buttons' => [
                    ['label' => 'حفظ وترحيل', 'name' => 'post_after_save', 'value' => '1', 'primary' => true],
                ],
            ])
            @else
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                @include('sales-invoices._header-fields')

                @include('partials._sale-summary-sidebar', ['taxMode' => $invoice->tax_mode, 'saveLabel' => 'حفظ التعديلات', 'cancelRoute' => route('sales-invoices.show', $invoice)])
            </div>

            <div class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-800">القطع المباعة</h2>
                        <p class="text-[11px] text-slate-400">أضف قطعًا مفردة من المخزون أو أسطر ذهب بالوزن — يمكن الجمع بين النوعين بنفس الفاتورة</p>
                    </div>
                </div>

                @include('partials._sale-line-type-tabs')
            </div>
            @endif
        </div>
    </form>
</div>
@endsection
