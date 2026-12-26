@extends('layouts.app')

@section('title', 'ملف التصنيف')

@section('content')
<div class="mx-auto max-w-4xl">
    <h1 class="mb-4 text-lg font-bold">{{ $category->code_prefix }} — {{ $category->name }}</h1>
    <table class="w-full text-sm">
        <thead><tr><th class="p-2 text-start">رقم الفاتورة</th><th class="p-2 text-start">العميل</th><th class="p-2 text-start">التاريخ</th><th class="p-2 text-start">المبلغ</th></tr></thead>
        <tbody>
        @foreach ($lines as $l)
            <tr><td class="p-2">{{ $l->salesInvoice->invoice_no }}</td><td class="p-2">{{ $l->salesInvoice->customer?->name ?? ($l->salesInvoice->walk_in_name ?: 'عميل نقدي') }}</td><td class="p-2">{{ ($l->salesInvoice->posted_at ?? $l->salesInvoice->created_at)?->format('Y-m-d') }}</td><td class="p-2">{{ number_format((float) $l->line_total, 2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    {{ $lines->links() }}
</div>
@endsection
