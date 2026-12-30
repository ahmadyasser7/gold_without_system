@extends('layouts.app')

@section('title', 'تقرير الكسر')

@section('content')
@php
    use App\Services\ScrapReportService as SR;

    $summary = $data['summary'];
    $text = ['voucher_no', 'date', 'party', 'id_number', 'item', 'karat'];
    $fmt = fn ($key, $v) => in_array($key, ['weight_g', 'pure_g'], true) ? number_format((float) $v, 3) : number_format((float) $v, 2);
    $query = array_filter(['date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'karat' => $filters['karat'], 'search' => $filters['search']], fn ($v) => $v !== null && $v !== '');
    $hasActiveFilters = $query !== [];
    $inputCls = 'rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $cards = [
        'عدد السندات' => [number_format($summary['vouchers_count']), 'text-slate-800'],
        'عدد الأصناف' => [number_format($summary['items_count']), 'text-slate-800'],
        'الوزن (جم)' => [number_format($summary['weight_g'], 3), 'text-slate-800'],
        'مكافئ عيار 24 (جم)' => [number_format($summary['pure_g'], 3), 'text-blue-700'],
        'إجمالي المبلغ' => [number_format($summary['amount'], 2), 'text-[#7F1D2D]'],
        'متوسط سعر الجرام' => [number_format($summary['price_per_g'], 2), 'text-amber-700'],
    ];
@endphp
<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="scale" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير الكسر</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">الذهب المستعمل المشترى من العملاء عبر سندات الشراء: البائع وهويته والعيار والوزن والمبلغ وسعر الجرام، مع إجمالي كل عيار.</p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    @if (current_employee_can_route('reports.scrap.print'))
                    <a href="{{ route('reports.scrap.print', $query) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i> طباعة
                    </a>
                    @endif
                    @if (current_employee_can_route('reports.scrap.export'))
                    <a href="{{ route('reports.scrap.export', $query) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> تصدير Excel
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العيار</label>
                <select name="karat" class="{{ $inputCls }} min-w-[140px]">
                    <option value="">الكل</option>
                    @foreach ($karats as $karat)
                        <option value="{{ $karat }}" @selected((string) ($filters['karat'] ?? '') === (string) $karat)>عيار {{ $karat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم السند أو الاسم أو الهوية" class="{{ $inputCls }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.scrap') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($cards as $label => [$value, $tone])
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-lg font-extrabold tabular-nums {{ $tone }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if ($summary['by_karat'])
        <div class="flex flex-wrap gap-2" data-testid="by-karat">
            @foreach ($summary['by_karat'] as $karat => $v)
                <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-2 text-sm shadow-sm">
                    <span class="font-bold text-slate-700">{{ $karat ? 'عيار '.$karat : 'بدون عيار' }}</span>
                    <span class="tabular-nums text-slate-500">{{ number_format($v['weight_g'], 3) }} جم</span>
                    <span class="tabular-nums font-bold text-[#7F1D2D]">{{ number_format($v['amount'], 2) }} ر.س</span>
                    <span class="tabular-nums text-xs text-slate-400">{{ number_format($v['price_per_g'], 2) }} / جم</span>
                </div>
            @endforeach
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-sm" data-testid="scrap-table">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        @foreach (SR::COLUMNS as $key => $label)
                            <th class="whitespace-nowrap px-4 py-3.5 {{ in_array($key, $text, true) ? '' : 'text-left' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            @foreach (SR::COLUMNS as $key => $label)
                                @if ($key === 'voucher_no')
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $row[$key] }}</td>
                                @elseif (in_array($key, $text, true))
                                    <td class="px-4 py-3 text-slate-700">{{ $row[$key] !== null && $row[$key] !== '' ? $row[$key] : '—' }}</td>
                                @else
                                    <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums {{ (float) $row[$key] == 0 ? 'text-slate-300' : 'text-slate-700' }}">{{ $fmt($key, $row[$key]) }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count(SR::COLUMNS) }}" class="px-5 py-10 text-center text-sm text-slate-400">لا توجد سندات شراء بهذه الفلاتر</td></tr>
                    @endforelse
                </tbody>
                @if ($data['rows']->isNotEmpty())
                    <tfoot class="bg-[#7F1D2D]/[0.06] font-extrabold text-[#7F1D2D]">
                        <tr>
                            @foreach (SR::COLUMNS as $key => $label)
                                @if ($key === 'voucher_no')
                                    <td class="whitespace-nowrap px-4 py-3">الإجمالي ({{ $summary['vouchers_count'] }} سند)</td>
                                @elseif (! in_array($key, $text, true))
                                    <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums">{{ $fmt($key, $summary[$key]) }}</td>
                                @else
                                    <td class="px-4 py-3"></td>
                                @endif
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
    <p class="text-xs leading-6 text-slate-400">
        من سندات الشراء لمساحة العمل الحالية (السندات المحذوفة مستبعدة). مكافئ عيار 24 = الوزن × العيار ÷ 24. تقرير قراءة فقط لا ينشئ قيودًا ولا يغيّر أي رصيد.
    </p>
</div>
@endsection
