@extends('layouts.app')

@section('title', 'عرض سعر '.$quote->quote_no)

@section('content')
<div class="mx-auto max-w-[1300px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('price-quotes.index') }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50"><i data-lucide="arrow-right" class="h-4 w-4"></i></a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">عرض سعر {{ $quote->quote_no }}</h1>
                <p class="text-xs text-slate-400">{{ $quote->partyName() }} — {{ $quote->quote_date->format('Y/m/d') }}{{ ($document = \App\Http\Controllers\PriceQuoteController::partyDocument($quote)) ? ' — '.$document : '' }}@if ($quote->payment_method) — {{ ['cash' => 'نقدًا', 'card' => 'شبكة', 'transfer' => 'تحويل بنكي'][$quote->payment_method] ?? $quote->payment_method }}@endif @if ($quote->notes) — {{ $quote->notes }}@endif</p>
            </div>
            @include('price-quotes._status', ['status' => $progress['status']])
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($progress['totals']['remaining'] > 0 && current_employee_can_route('price-quote-returns.create'))
                <a href="{{ route('price-quote-returns.create', ['price_quote_id' => $quote->id]) }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"><i data-lucide="undo-2" class="h-4 w-4"></i> مرتجع</a>
            @endif
            <a href="{{ route('price-quotes.print', $quote) }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50"><i data-lucide="printer" class="h-4 w-4"></i> طباعة</a>
            @if (app(\App\Services\PagePermissionService::class)->canAccessRoute(current_employee(), 'price-quotes.destroy'))
                <form method="POST" action="{{ route('price-quotes.destroy', $quote) }}" data-confirm="حذف عرض السعر {{ $quote->quote_no }} ومرتجعاته نهائيًا؟ لا يمكن التراجع.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-50"><i data-lucide="trash-2" class="h-4 w-4"></i> حذف</button>
                </form>
            @endif
        </div>
    </div>

    @include('price-quotes._errors')

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-x-auto">
        <table class="w-full min-w-[1000px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="px-4 py-3">التصنيف / البيان</th><th class="px-3 py-3">سعر البيع</th>
                    <th class="px-3 py-3">الوزن</th><th class="px-3 py-3">المباع</th><th class="px-3 py-3">المرتجع</th><th class="px-3 py-3">لدى العميل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($quote->lines as $line)
                    @php $p = $progress['lines'][$line->id]; @endphp
                    <tr>
                        <td class="px-4 py-3 text-xs font-bold text-slate-700">{{ $line->category?->name }} <span class="text-slate-400">(عيار {{ $line->category?->karat }})</span>@if ($line->description)<div class="font-normal text-slate-400">{{ $line->description }}</div>@endif</td>
                        <td class="px-3 py-3 font-bold tabular-nums">{{ number_format((float) $line->price, 2) }}<div class="text-[10px] font-normal text-slate-400">{{ $line->tax_mode === 'none' ? 'بدون ضريبة' : 'شامل الضريبة' }}</div></td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format($p['quoted'], 3) }}</td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format($p['sold'], 3) }}
                            @if ($p['draft'] > 0)<div class="text-[10px] text-amber-600">منه {{ number_format($p['draft'], 3) }} بمسودة</div>@endif
                            @if ($p['sales_returned'] > 0)<div class="text-[10px] text-slate-400">منه {{ number_format($p['sales_returned'], 3) }} رجع بمرتجع بيع</div>@endif
                        </td>
                        <td class="px-3 py-3 tabular-nums">{{ number_format($p['returned'], 3) }}</td>
                        <td class="px-3 py-3 font-extrabold tabular-nums text-[#7F1D2D]">{{ number_format($p['remaining'], 3) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50/80 text-xs font-extrabold text-slate-700">
                <tr>
                    <td class="px-4 py-3" colspan="3">الإجمالي (الضريبة {{ number_format((float) $quote->tax, 2) }})</td>
                    <td class="px-3 py-3 tabular-nums">{{ number_format((float) $quote->total, 2) }}</td>
                    @foreach (['quoted', 'sold', 'returned', 'remaining'] as $key)
                        <td class="px-3 py-3 tabular-nums">{{ number_format($progress['totals'][$key], 3) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($progress['totals']['remaining'] > 0 && current_employee_can_route('price-quotes.convert'))
        <form method="POST" action="{{ route('price-quotes.convert', $quote) }}" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            @csrf
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">تحويل لفاتورة بيع</h2>
                <p class="text-[11px] text-slate-400">أدخل الوزن الذي اشتراه العميل — تُنشأ فاتورة مسودة بالسعر المعروض بالتناسب، ويمكن تعديلها قبل الترحيل.</p>
            </div>
            @include('price-quotes._weights-table', ['inputLabel' => 'الوزن المشترى'])
            @if (! $quote->customer_id && $cashThreshold !== null)
                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 px-5 py-4 sm:grid-cols-3">
                    <p class="text-xs font-semibold text-amber-700 sm:col-span-3">إذا تجاوز مبلغ الفاتورة حد المعاملة النقدية ({{ number_format((float) $cashThreshold, 2) }}) فبيانات الهوية مطلوبة.</p>
                    <select name="walk_in_identity_type" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        <option value="">نوع الهوية</option>
                        @foreach (\App\Support\IdentityTypes::LABELS as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(old('walk_in_identity_type', $quote->walk_in_identity_type) === $typeKey)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number', $quote->walk_in_identity_number) }}" placeholder="رقم الهوية" dir="ltr" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <select name="walk_in_nationality_country_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        <option value="">الجنسية</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected((string) old('walk_in_nationality_country_id') === (string) $country->id)>{{ $country->country_name_ar }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="border-t border-slate-100 px-5 py-4">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="receipt" class="h-4 w-4"></i> إنشاء فاتورة بيع (مسودة)</button>
            </div>
        </form>
    @endif

    @if ($invoices->isNotEmpty() || $quote->returns->isNotEmpty())
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm p-5">
            <h2 class="mb-3 text-sm font-bold text-slate-800">المستندات المرتبطة</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($invoices as $invoice)
                    <a href="{{ route('sales-invoices.show', $invoice) }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">فاتورة {{ $invoice->invoice_no }} — {{ ['draft' => 'مسودة', 'posted' => 'مُرحّل', 'canceled' => 'ملغى'][$invoice->status] ?? $invoice->status }}</a>
                @endforeach
                @foreach ($quote->returns as $return)
                    <a href="{{ route('price-quote-returns.show', $return) }}" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">مرتجع {{ $return->return_no }}@if ($return->status === 'canceled') — ملغى @endif</a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
