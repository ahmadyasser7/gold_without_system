@extends('layouts.app')

@php $isPosted = $purchaseReturn->status === 'posted'; @endphp

@section('title', $isPosted ? 'تصحيح مرتجع شراء مُرحّل' : 'تعديل مرتجع شراء')

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    @include('partials._form-page-header', [
        'backRoute' => route('purchase-returns.show', $purchaseReturn),
        'title' => ($isPosted ? 'تصحيح مرتجع شراء مُرحّل ' : 'تعديل مرتجع شراء ').$purchaseReturn->return_no,
        'badge' => $isPosted
            ? ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-emerald-700']
            : ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($isPosted)
        @include('partials._posted-return-correction', [
            'updateUrl' => route('purchase-returns.update', $purchaseReturn),
            'cancelUrl' => route('purchase-returns.show', $purchaseReturn),
            'partyLabel' => 'الفاتورة المصدر',
            'partyName' => $sourceInvoice
                ? $sourceInvoice->invoice_no.' — '.$sourceInvoice->partyName()
                : 'غير محددة',
            // المرتجع الواحد قد يجمع قطعًا من عدة فواتير/أطراف، فالعنوان يذكر الفاتورة المصدر
            // لا «الطرف»، وكل سطر يُحتسب بفاتورته الأصلية.
            'partyNote' => $purchaseReturn->lines
                ->map(fn ($line) => $line->purchaseInvoiceLine?->purchase_invoice_id)
                ->filter()->unique()->count() > 1
                    ? 'هذا المرتجع يجمع قطعًا من أكثر من فاتورة، وكل قطعة تُحتسب بفاتورتها الأصلية.'
                    : null,
            'returnDate' => $purchaseReturn->return_date,
            'notes' => $purchaseReturn->notes,
            'lines' => $purchaseReturn->lines,
        ])
    @else
    @include('partials._return-item-picker', [
        'storeUrl' => route('purchase-returns.update', $purchaseReturn),
        'itemsUrl' => route('purchase-returns.returnable-items'),
        'cancelUrl' => route('purchase-returns.show', $purchaseReturn),
        'documentLabel' => 'فاتورة',
        'selectedParty' => $selectedParty,
        'sourceInvoice' => $sourceInvoice,
        'initialItems' => $initialItems,
        'method' => 'PUT',
        'returnDate' => $purchaseReturn->return_date,
        'notes' => $purchaseReturn->notes,
        'submitLabel' => 'حفظ التعديلات',
        'supportsWeightPool' => true,
        'weightPoolPartial' => 'partials._purchase-return-weight-pool-lines',
        'initialWeightLines' => $initialWeightLines,
    ])
    @endif
</div>
@endsection
