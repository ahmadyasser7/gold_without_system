@extends('layouts.app')

@section('title', 'مرتجع عرض سعر '.$return->return_no)

@section('content')
<div class="mx-auto max-w-[1100px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('price-quote-returns.index') }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50"><i data-lucide="arrow-right" class="h-4 w-4"></i></a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">مرتجع عرض سعر {{ $return->return_no }}@if ($return->status === 'canceled') <span class="text-slate-400">(ملغى)</span>@endif</h1>
                <p class="text-xs text-slate-400">{{ $return->priceQuote->partyName() }} — {{ $return->return_date->format('Y/m/d') }} — من العرض
                    <a href="{{ route('price-quotes.show', $return->priceQuote) }}" class="font-bold text-[#7F1D2D] hover:underline">{{ $return->priceQuote->quote_no }}</a>@if ($return->notes) — {{ $return->notes }}@endif</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($return->status === 'active')
                @if (current_employee_can_route('price-quote-returns.cancel'))
                <form method="POST" action="{{ route('price-quote-returns.cancel', $return) }}" onsubmit="return confirm('إلغاء المرتجع وإعادة وزنه لدى العميل؟')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"><i data-lucide="x-circle" class="h-4 w-4"></i> إلغاء المرتجع</button>
                </form>
                @endif
            @endif
            <a href="{{ route('price-quote-returns.print', $return) }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"><i data-lucide="printer" class="h-4 w-4"></i> طباعة</a>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-x-auto">
        <table class="w-full min-w-[600px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500"><tr><th class="px-4 py-3">التصنيف / البيان</th><th class="px-3 py-3">الوزن المرتجع (جم)</th><th class="px-3 py-3">قيمته بسعر العرض (ر.س)</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($return->lines as $line)
                    <tr>
                        <td class="px-4 py-3 text-xs font-bold text-slate-700">{{ $line->quoteLine->category?->name }}@if ($line->quoteLine->description) <span class="font-normal text-slate-400">— {{ $line->quoteLine->description }}</span>@endif</td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format((float) $line->weight_g, 3) }}</td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format($line->quoteLine->priceForWeight((float) $line->weight_g), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
