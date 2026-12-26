@extends('layouts.app')

@section('title', 'تقرير اليوم')

@section('content')
@php
    $t = $report['totals'];
    $methods = \App\Services\DailyActivityReportService::METHOD_LABELS;
    $fmt = fn ($n) => number_format((float) $n, 2);
    $icons = ['opening' => 'calendar-clock', 'receipts' => 'arrow-down-left', 'payments' => 'arrow-up-right', 'closing' => 'wallet'];
    $colors = ['opening' => 'text-slate-800', 'receipts' => 'text-emerald-700', 'payments' => 'text-rose-700', 'closing' => 'text-[#7F1D2D]'];
    $cards = collect(\App\Services\DailyActivityReportService::summaryCards($report))->map(fn ($card) => $card + [
        'icon' => $icons[$card['key']],
        'color' => $card['key'] === 'closing' && $card['value'] < 0 ? 'text-rose-700' : $colors[$card['key']],
    ])->all();
@endphp
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
            <i data-lucide="calendar-days" class="h-4 w-4"></i>
            التقارير
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تقرير اليوم@if (! empty($workspaceName)) <span class="text-[#D7DCE2]">— {{ $workspaceName }}</span>@endif</h1>
        <p class="mt-1 text-sm text-[#D7DCE2]">خلاصة حركة {{ \Illuminate\Support\Carbon::parse($report['date'])->locale('ar')->dayName.' '.\Illuminate\Support\Carbon::parse($report['date'])->format('Y/m/d') }} — المبيعات والمشتريات وسندات القبض والصرف</p>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.daily-activity') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[180px]">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ</label>
                <input type="date" name="date" value="{{ $report['date'] }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i> عرض
                </button>
                <button type="submit" formaction="{{ route('reports.daily-activity.print') }}" formtarget="_blank" title="طباعة"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="printer" class="h-4 w-4"></i><span class="hidden sm:inline">طباعة</span>
                </button>
                <button type="submit" formaction="{{ route('reports.daily-activity.export') }}" title="تنزيل Excel"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm font-bold text-[#16856B] transition hover:bg-emerald-100">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i><span class="hidden sm:inline">Excel</span>
                </button>
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-1 text-lg font-extrabold tabular-nums {{ $card['color'] }}">{{ $fmt($card['value']) }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $card['sub'] }}</p>
                </div>
                <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5 shrink-0 text-slate-300"></i>
            </div>
        @endforeach
    </div>

    {{-- المبيعات --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
            <h2 class="font-bold text-slate-800">المبيعات <span class="text-xs font-semibold text-slate-400">({{ $report['sales']->count() }})</span></h2>
            <span class="text-xs font-semibold text-slate-500">ضريبة: {{ $fmt($t['sales_tax']) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr><th class="px-4 py-2.5">الفاتورة</th><th class="px-4 py-2.5">العميل</th><th class="px-4 py-2.5">الدفع</th><th class="px-4 py-2.5">الصندوق</th><th class="px-4 py-2.5">قبل الضريبة</th><th class="px-4 py-2.5">الضريبة</th><th class="px-4 py-2.5">الإجمالي</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report['sales'] as $x)
                        <tr>
                            <td class="px-4 py-2.5 font-semibold"><a class="text-[#7F1D2D] hover:underline" href="{{ route('sales-invoices.show', $x) }}">{{ $x->invoice_no }}</a></td>
                            <td class="px-4 py-2.5">{{ $x->partyName() }}</td>
                            <td class="px-4 py-2.5">{{ $x->report_payment['label'] }}@if ($x->report_payment['detail'])<span class="block text-[11px] text-slate-500">{{ $x->report_payment['detail'] }}</span>@endif</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $x->report_box }}</td>
                            <td class="px-4 py-2.5 tabular-nums">{{ $fmt($x->subtotal) }}</td>
                            <td class="px-4 py-2.5 tabular-nums">{{ $fmt($x->tax) }}</td>
                            <td class="px-4 py-2.5 font-bold tabular-nums">{{ $fmt($x->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-xs text-slate-400">لا مبيعات في هذا اليوم.</td></tr>
                    @endforelse
                </tbody>
                @if ($report['sales']->isNotEmpty())
                    <tfoot class="bg-slate-50/60 text-sm font-extrabold"><tr><td colspan="6" class="px-4 py-2.5">إجمالي المبيعات</td><td class="px-4 py-2.5 tabular-nums">{{ $fmt($t['sales']) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
        @if ($report['sales_returns']->isNotEmpty())
            <div class="border-t border-slate-100 bg-amber-50/40 px-5 py-3">
                <p class="mb-1.5 text-xs font-bold text-amber-800">مرتجعات المبيعات ({{ $report['sales_returns']->count() }}) — الإجمالي {{ $fmt($t['sales_returns']) }}</p>
                <ul class="space-y-0.5 text-xs text-slate-600">
                    @foreach ($report['sales_returns'] as $ret)
                        <li>{{ $ret->return_no }} — فاتورة {{ $ret->salesInvoice?->invoice_no }} — {{ $ret->salesInvoice?->partyName() }} — <span class="tabular-nums font-semibold">{{ $fmt($ret->report_amount) }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- المشتريات --}}
    @if ($report['with_purchases'])
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                <h2 class="font-bold text-slate-800">المشتريات <span class="text-xs font-semibold text-slate-400">({{ $report['purchases']->count() }})</span></h2>
                <span class="text-xs font-semibold text-slate-500">ضريبة: {{ $fmt($t['purchases_tax']) }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr><th class="px-4 py-2.5">الفاتورة</th><th class="px-4 py-2.5">الجهة</th><th class="px-4 py-2.5">الدفع</th><th class="px-4 py-2.5">الصندوق</th><th class="px-4 py-2.5">قبل الضريبة</th><th class="px-4 py-2.5">الضريبة</th><th class="px-4 py-2.5">الإجمالي</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($report['purchases'] as $x)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold"><a class="text-[#7F1D2D] hover:underline" href="{{ route('purchase-invoices.show', $x) }}">{{ $x->invoice_no }}</a></td>
                                <td class="px-4 py-2.5">{{ $x->partyName() }}</td>
                            <td class="px-4 py-2.5">{{ $x->report_payment['label'] }}@if ($x->report_payment['detail'])<span class="block text-[11px] text-slate-500">{{ $x->report_payment['detail'] }}</span>@endif</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $x->report_box }}</td>
                                <td class="px-4 py-2.5 tabular-nums">{{ $fmt($x->subtotal) }}</td>
                                <td class="px-4 py-2.5 tabular-nums">{{ $fmt($x->tax_amount) }}</td>
                                <td class="px-4 py-2.5 font-bold tabular-nums">{{ $fmt($x->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-xs text-slate-400">لا مشتريات في هذا اليوم.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($report['purchases']->isNotEmpty())
                        <tfoot class="bg-slate-50/60 text-sm font-extrabold"><tr><td colspan="6" class="px-4 py-2.5">إجمالي المشتريات</td><td class="px-4 py-2.5 tabular-nums">{{ $fmt($t['purchases']) }}</td></tr></tfoot>
                    @endif
                </table>
            </div>
            @if ($report['purchase_returns']->isNotEmpty())
                <div class="border-t border-slate-100 bg-amber-50/40 px-5 py-3">
                    <p class="mb-1.5 text-xs font-bold text-amber-800">مرتجعات المشتريات ({{ $report['purchase_returns']->count() }})</p>
                    <ul class="space-y-0.5 text-xs text-slate-600">
                        @foreach ($report['purchase_returns'] as $ret)
                            <li>{{ $ret->return_no }} — فاتورة {{ $ret->purchaseInvoice?->invoice_no }} — {{ $ret->purchaseInvoice?->partyName() }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    {{-- سندات القبض والصرف --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        @foreach ([['key' => 'receipts', 'title' => 'سندات القبض', 'total' => $t['receipts'], 'by' => $report['receipts_by_method'], 'route' => 'accounting.receipt-vouchers.show'], ['key' => 'payments', 'title' => 'سندات الصرف', 'total' => $t['payments'], 'by' => $report['payments_by_method'], 'route' => 'accounting.payment-vouchers.show']] as $sec)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                    <h2 class="font-bold text-slate-800">{{ $sec['title'] }} <span class="text-xs font-semibold text-slate-400">({{ $report[$sec['key']]->count() }})</span></h2>
                    <span class="text-sm font-extrabold tabular-nums">{{ $fmt($sec['total']) }}</span>
                </div>
                @if ($sec['by']->isNotEmpty())
                    <div class="flex flex-wrap gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-2.5 text-xs">
                        @foreach ($sec['by'] as $m)
                            <span class="rounded-lg bg-white px-2.5 py-1 font-semibold text-slate-600 ring-1 ring-slate-200">{{ $m['label'] }}: <span class="tabular-nums text-slate-800">{{ $fmt($m['total']) }}</span> ({{ $m['count'] }})</span>
                        @endforeach
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr><th class="px-4 py-2.5">السند</th><th class="px-4 py-2.5">الجهة</th><th class="px-4 py-2.5">الدفع</th><th class="px-4 py-2.5">الصندوق</th><th class="px-4 py-2.5">المبلغ</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($report[$sec['key']] as $x)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold">
                                        @if (\Illuminate\Support\Facades\Route::has($sec['route']))
                                            <a class="text-[#7F1D2D] hover:underline" href="{{ route($sec['route'], $x) }}">{{ $x->voucher_no }}</a>
                                        @else
                                            {{ $x->voucher_no }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5">{{ \App\Services\DailyActivityReportService::voucherParty($x) }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-500">{{ $methods[$x->method] ?? $x->method }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $x->report_box }}</td>
                                    <td class="px-4 py-2.5 font-bold tabular-nums">{{ $fmt($x->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-xs text-slate-400">لا سندات في هذا اليوم.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
