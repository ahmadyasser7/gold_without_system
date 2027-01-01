@extends('layouts.app')

@section('title', 'تقارير المبيعات')

@section('content')
@php
    use App\Services\GoldSalesReportService as GS;

    $isPayments = $tab === 'payments';
    $part = $data[$tab];
    $summary = $part['summary'];
    $columns = $isPayments ? GS::PAYMENT_COLUMNS : GS::CLASS_COLUMNS;
    $text = ['invoice_no', 'date', 'party', 'karats', 'method'];
    $fmt = fn ($key, $v) => $key === 'weight_g' ? number_format((float) $v, 3) : number_format((float) $v, 2);
    $query = array_filter(['date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'customer_id' => $filters['customer_id'], 'search' => $filters['search']], fn ($v) => $v !== null && $v !== '');
    $hasActiveFilters = $query !== [];
    $inputCls = 'rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';

    $cards = $isPayments
        ? ['عدد الفواتير' => [number_format($summary['invoices_count']), 'text-slate-800'], 'نقدًا' => [number_format($summary['cash'], 2), 'text-[#1E3A5F]'], 'شبكة' => [number_format($summary['card'], 2), 'text-blue-700'],
            'تحويل بنكي' => [number_format($summary['transfer'], 2), 'text-blue-700'], 'آجل' => [number_format($summary['credit'], 2), 'text-amber-700'], 'العربون' => [number_format($summary['deposit'], 2), 'text-slate-700']]
        : ['عدد الفواتير' => [number_format($summary['invoices_count']), 'text-slate-800'], 'الوزن (جم)' => [number_format($summary['weight_g'], 3), 'text-slate-800'], 'قيمة المبيعات' => [number_format($summary['sales_value'], 2), 'text-blue-700'],
            'الضريبة' => [number_format($summary['vat'], 2), 'text-[#1E3A5F]'], 'المرتجع' => [number_format($summary['returned_value'], 2), 'text-red-600'], 'صافي المبيعات' => [number_format($summary['net_sales'], 2), 'text-[#1E3A5F]']];
@endphp
<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقارير المبيعات</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">مبيعات الصفرية (عيار 24 بلا ضريبة) ومبيعات المشغول (الخاضعة للضريبة) والمبيعات حسب طريقة الدفع، من فواتير البيع المرحّلة.</p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <div class="flex items-center gap-2">
                    @if (current_employee_can_route('reports.gold-sales.print'))
                    <a href="{{ route('reports.gold-sales.print', $query + ['tab' => $tab]) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i> طباعة
                    </a>
                    @endif
                    @if (current_employee_can_route('reports.gold-sales.export'))
                    <a href="{{ route('reports.gold-sales.export', $query) }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#162A44] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> تصدير Excel
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <nav class="flex flex-wrap gap-1.5 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-sm" aria-label="تبويبات التقرير" data-testid="gold-sales-tabs">
        @foreach (GS::TABS as $key => $label)
            <a href="{{ route('reports.gold-sales', $query + ['tab' => $key]) }}" @if ($key === $tab) aria-current="page" @endif
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition {{ $key === $tab ? 'bg-[#1E3A5F] text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $key === $tab ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">{{ number_format($data[$key]['summary']['invoices_count']) }}</span>
            </a>
        @endforeach
    </nav>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العميل</label>
                <select name="customer_id" class="{{ $inputCls }} min-w-[180px]">
                    <option value="">الكل</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) ($filters['customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="رقم الفاتورة أو الاسم" class="{{ $inputCls }}">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1E3A5F] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#19304E]">
                    <i data-lucide="filter" class="h-4 w-4"></i> تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.gold-sales', ['tab' => $tab]) }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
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

    @if (! $isPayments && $summary['by_karat'])
        <div class="flex flex-wrap gap-2" data-testid="by-karat">
            @foreach ($summary['by_karat'] as $karat => $v)
                <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-2 text-sm shadow-sm">
                    <span class="font-bold text-slate-700">{{ $karat ? 'عيار '.$karat : 'بدون عيار' }}</span>
                    <span class="tabular-nums text-slate-500">{{ number_format($v['weight_g'], 3) }} جم</span>
                    <span class="tabular-nums font-bold text-[#1E3A5F]">{{ number_format($v['value'], 2) }} ر.س</span>
                </div>
            @endforeach
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        @foreach ($columns as $key => $label)
                            <th class="whitespace-nowrap px-4 py-3.5 {{ in_array($key, $text, true) ? '' : 'text-left' }}">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($part['rows'] as $row)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            @foreach ($columns as $key => $label)
                                @if ($key === 'invoice_no')
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-700">{{ $row[$key] }}</td>
                                @elseif (in_array($key, $text, true))
                                    <td class="px-4 py-3 text-slate-700">{{ $row[$key] }}</td>
                                @else
                                    <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums {{ in_array($key, ['returned_value', 'returned_vat'], true) && (float) $row[$key] > 0 ? 'font-bold text-red-600' : ((float) $row[$key] == 0 ? 'text-slate-300' : 'text-slate-700') }}">{{ $fmt($key, $row[$key]) }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="px-5 py-10 text-center text-sm text-slate-400">لا توجد فواتير بهذه الفلاتر</td></tr>
                    @endforelse
                </tbody>
                @if ($part['rows']->isNotEmpty())
                    <tfoot class="bg-[#1E3A5F]/[0.06] font-extrabold text-[#1E3A5F]">
                        <tr>
                            @foreach ($columns as $key => $label)
                                @if ($key === 'invoice_no')
                                    <td class="px-4 py-3">الإجمالي ({{ $summary['invoices_count'] }})</td>
                                @elseif (! in_array($key, $text, true) && array_key_exists($key, $summary))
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
        فواتير البيع المرحّلة فقط لمساحة العمل الحالية. الصفرية = ذهب بالوزن عيار 24 (بلا ضريبة)، والمشغول = الباقي (خاضع للضريبة).
        الفاتورة المختلطة تظهر في التبويبين كلٌّ بأسطره. أعمدة المرتجع تخصم المرتجعات المرحّلة لنفس الأسطر. تبويب طرق الدفع يخص الفواتير ولا يخصم مردودات المرتجعات.
    </p>
</div>
@endsection
