@extends('layouts.app')

@section('title', 'مرتجع عرض سعر')

@section('content')
<div class="mx-auto max-w-[1200px] space-y-5">
    @include('partials._form-page-header', ['backRoute' => route('price-quote-returns.index'), 'title' => 'مرتجع عرض سعر'])
    @include('price-quotes._errors')

    <form method="GET" action="{{ route('price-quote-returns.create') }}" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm p-4">
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">عرض السعر</label>
        <select name="price_quote_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 max-w-xl" onchange="this.form.submit()">
            <option value="">اختر عرضًا بقي منه وزن لدى العميل...</option>
            @foreach ($openQuotes as $option)
                <option value="{{ $option->id }}" @selected($quote?->id === $option->id)>{{ $option->quote_no }} — {{ $option->partyName() }}</option>
            @endforeach
        </select>
    </form>

    @if ($quote)
        <form method="POST" action="{{ route('price-quote-returns.store') }}" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            @csrf
            <input type="hidden" name="price_quote_id" value="{{ $quote->id }}">
            @include('price-quotes._weights-table', ['inputLabel' => 'الوزن المرتجع'])
            <div class="grid grid-cols-1 gap-4 border-t border-slate-100 px-5 py-4 sm:grid-cols-[200px_1fr_auto] sm:items-end">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ المرتجع</label>
                    <input type="date" name="return_date" value="{{ old('return_date', now()->toDateString()) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" maxlength="2000" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="save" class="h-4 w-4"></i> حفظ المرتجع</button>
            </div>
        </form>
    @endif
</div>
@endsection
