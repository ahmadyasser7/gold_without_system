@extends('layouts.app')

@section('title', 'مرتجع عروض الأسعار')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-extrabold text-slate-800">مرتجع عروض الأسعار</h1>
        <a href="{{ route('price-quote-returns.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="plus" class="h-4 w-4"></i> مرتجع جديد</a>
    </div>

    <form method="GET" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm flex flex-wrap gap-3 p-4">
        <input type="search" name="search" value="{{ $search }}" placeholder="رقم المرتجع أو العرض أو العميل..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 max-w-sm">
        <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 max-w-[12rem]">
            <option value="all">كل الحالات</option>
            <option value="active" @selected($status === 'active')>معتمد</option>
            <option value="canceled" @selected($status === 'canceled')>ملغى</option>
        </select>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="search" class="h-4 w-4"></i> بحث</button>
    </form>

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-x-auto">
        <table class="w-full min-w-[800px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr><th class="px-4 py-3">رقم المرتجع</th><th class="px-3 py-3">التاريخ</th><th class="px-3 py-3">عرض السعر</th><th class="px-3 py-3">العميل</th><th class="px-3 py-3">الوزن (جم)</th><th class="px-3 py-3">الحالة</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($returns as $return)
                    <tr class="hover:bg-[#A8B0BB]/[0.035]">
                        <td class="px-4 py-3 font-bold"><a href="{{ route('price-quote-returns.show', $return) }}" class="text-[#7F1D2D] hover:underline">{{ $return->return_no }}</a></td>
                        <td class="px-3 py-3 text-slate-600">{{ $return->return_date->format('Y/m/d') }}</td>
                        <td class="px-3 py-3"><a href="{{ route('price-quotes.show', $return->priceQuote) }}" class="hover:underline">{{ $return->priceQuote->quote_no }}</a></td>
                        <td class="px-3 py-3 text-slate-700">{{ $return->priceQuote->partyName() }}</td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format((float) $return->lines->sum('weight_g'), 3) }}</td>
                        <td class="px-3 py-3 text-xs font-bold {{ $return->status === 'active' ? 'text-[#16856B]' : 'text-slate-400' }}">{{ $return->status === 'active' ? 'معتمد' : 'ملغى' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-xs text-slate-400">لا توجد مرتجعات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
</div>
@endsection
