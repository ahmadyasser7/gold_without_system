@extends('layouts.app')

@section('title', 'الإقرار الضريبي')

@section('content')
@php
    $q = ['date_from' => $from, 'date_to' => $to];
    $n = fn ($v) => number_format((float) $v, 2);
    $inputCls = 'rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $presets = ['this_month' => 'هذا الشهر', 'last_month' => 'الشهر الماضي', 'this_quarter' => 'هذا الربع', 'last_quarter' => 'الربع الماضي'];
    $gl = $data['gl'];
    $net = $data['net_vat'];
@endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]"><i data-lucide="landmark" class="h-4 w-4"></i> تقارير النظام</div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">الإقرار الضريبي</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">إقرار ضريبة القيمة المضافة بنفس خانات نموذج زاتكا، للفترة <b class="font-mono text-white/90" dir="ltr">{{ $from }} → {{ $to }}</b>.</p>
            </div>
            <div class="flex items-center gap-2">
                @if (current_employee_can_route('reports.vat-return.print'))
                    <a href="{{ route('reports.vat-return.print', $q) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15"><i data-lucide="printer" class="h-4 w-4"></i> طباعة</a>
                @endif
                @if (current_employee_can_route('reports.vat-return.export'))
                    <a href="{{ route('reports.vat-return.export', $q) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#162A44] transition hover:bg-[#C3C9D1]"><i data-lucide="file-spreadsheet" class="h-4 w-4"></i> تصدير Excel</a>
                @endif
            </div>
        </div>
    </section>

    <section class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-wrap gap-1.5" data-testid="vat-presets">
            @foreach ($presets as $k => $label)
                <a href="{{ route('reports.vat-return', ['preset' => $k]) }}" class="rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ $preset === $k ? 'bg-[#1E3A5F] text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
            @endforeach
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $from }}" class="{{ $inputCls }}">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $to }}" class="{{ $inputCls }}">
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#1E3A5F] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#19304E]"><i data-lucide="filter" class="h-4 w-4"></i> عرض</button>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">ضريبة المبيعات (المخرجات)</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums text-slate-800">{{ $n($data['sales_vat']) }} <span class="text-xs text-slate-400">ر.س</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">ضريبة المشتريات (المدخلات)</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums text-blue-700">{{ $n($data['purchases_vat']) }} <span class="text-xs text-slate-400">ر.س</span></p>
        </div>
        <div class="rounded-2xl border p-4 shadow-sm {{ $net >= 0 ? 'border-[#1E3A5F]/20 bg-[#1E3A5F]/[0.04]' : 'border-amber-200 bg-amber-50' }}" data-testid="vat-net">
            <p class="text-xs font-medium text-slate-500">{{ $net >= 0 ? 'صافي الضريبة المستحقة للسداد' : 'صافي الضريبة المستردة' }}</p>
            <p class="mt-1 text-xl font-extrabold tabular-nums {{ $net >= 0 ? 'text-[#1E3A5F]' : 'text-amber-700' }}">{{ $n(abs($net)) }} <span class="text-xs text-slate-400">ر.س</span></p>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm" data-testid="vat-boxes">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="w-16 px-4 py-3.5 text-center">الخانة</th>
                        <th class="px-4 py-3.5">البيان</th>
                        <th class="px-4 py-3.5 text-left">المبلغ (ر.س)</th>
                        <th class="px-4 py-3.5 text-left">التعديلات (ر.س)</th>
                        <th class="px-4 py-3.5 text-left">ضريبة القيمة المضافة (ر.س)</th>
                    </tr>
                </thead>
                @foreach (['sales' => 'المبيعات', 'purchases' => 'المشتريات', 'net' => 'صافي الضريبة'] as $section => $title)
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-[#1E3A5F]/[0.05]"><td colspan="5" class="px-4 py-2.5 text-xs font-extrabold text-[#1E3A5F]">{{ $title }}</td></tr>
                        @foreach ($boxes[$section] as $b)
                            @php $isTotal = ! empty($b['total']); $zeroRow = ! $isTotal && (float) ($b['amount'] ?? 0) == 0 && (float) ($b['adjust'] ?? 0) == 0 && (float) $b['vat'] == 0; @endphp
                            <tr class="{{ $isTotal ? 'bg-slate-50 font-extrabold text-slate-800' : ($zeroRow ? 'text-slate-400' : 'text-slate-700') }}">
                                <td class="px-4 py-3 text-center font-mono text-xs font-bold">{{ $b['no'] }}</td>
                                <td class="px-4 py-3">{{ $b['label'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums">{{ array_key_exists('amount', $b) ? $n($b['amount']) : '' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left tabular-nums {{ (float) ($b['adjust'] ?? 0) < 0 ? 'text-red-600' : '' }}">{{ array_key_exists('adjust', $b) ? $n($b['adjust']) : '' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-left font-bold tabular-nums {{ $section === 'net' && $isTotal ? ($net >= 0 ? 'text-[#1E3A5F]' : 'text-amber-700') : '' }}">{{ $n($b['vat']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-testid="vat-gl-check">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800"><i data-lucide="shield-check" class="h-4 w-4 text-[#1E3A5F]"></i> مطابقة مع حسابات الضريبة</h2>
            @foreach ([['ضريبة المخرجات (22090001)', $gl['output'], $data['sales_vat'], $gl['output_diff']], ['ضريبة المدخلات (12110001)', $gl['input'], $data['purchases_vat'], $gl['input_diff']]] as [$label, $ledger, $calc, $diff])
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span class="text-slate-600">{{ $label }}</span>
                    @if ($ledger === null)
                        <span class="text-xs text-slate-400">الحساب غير موجود بالشجرة</span>
                    @else
                        <span class="tabular-nums text-slate-700">الحسابات {{ $n($ledger) }} · الإقرار {{ $n($calc) }}
                            @if (abs($diff) < 0.01)
                                <span class="ms-2 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-bold text-[#16856B]">مطابق</span>
                            @else
                                <span class="ms-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700">فرق {{ $n($diff) }}</span>
                            @endif
                        </span>
                    @endif
                </div>
            @endforeach
            <p class="mt-2 text-[11px] leading-5 text-slate-400">الفرق يعني قيدًا يدويًا على حساب الضريبة أو مستندًا مرحّلًا بتاريخ مختلف — راجعه من دفتر الأستاذ قبل التقديم.</p>
        </section>
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800"><i data-lucide="info" class="h-4 w-4 text-slate-500"></i> خارج الإقرار (للعلم)</h2>
            <div class="flex items-center justify-between border-b border-slate-100 py-2.5 text-sm">
                <span class="text-slate-600">شراء الكسر من الأفراد ({{ $data['outside']['scrap_vouchers'] }} سند · {{ number_format($data['outside']['scrap_weight'], 3) }} جم)</span>
                <span class="font-bold tabular-nums text-slate-700">{{ $n($data['outside']['scrap_amount']) }}</span>
            </div>
            <div class="flex items-center justify-between py-2.5 text-sm">
                <span class="text-slate-600">مصروفات بلا ضريبة ({{ $data['outside']['non_vat_expenses_count'] }})</span>
                <span class="font-bold tabular-nums text-slate-700">{{ $n($data['outside']['non_vat_expenses']) }}</span>
            </div>
            <p class="mt-2 text-[11px] leading-5 text-slate-400">شراء الذهب المستعمل من غير المسجّلين بالضريبة لا يحمل ضريبة مدخلات، فلا يدخل خانات المشتريات.</p>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">المستندات الداخلة في الإقرار</h2>
            <p class="mt-0.5 text-xs text-slate-400">{{ $data['docs']->count() }} مستند</p>
        </div>
        <div class="max-h-[480px] overflow-auto">
            <table class="w-full min-w-[820px] text-sm" data-testid="vat-docs">
                <thead class="sticky top-0 bg-slate-50 text-right text-xs font-bold text-slate-500">
                    <tr><th class="px-4 py-3">الخانة</th><th class="px-4 py-3">المستند</th><th class="px-4 py-3">الرقم</th><th class="px-4 py-3">التاريخ</th><th class="px-4 py-3">الطرف</th><th class="px-4 py-3 text-left">المبلغ</th><th class="px-4 py-3 text-left">الضريبة</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($data['docs'] as $d)
                        <tr class="text-slate-700">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ \App\Services\VatReturnService::boxNo($d['section'], $d['box']) }}</td>
                            <td class="px-4 py-2.5">{{ $d['type'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs font-bold">{{ $d['no'] }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ $d['date'] }}</td>
                            <td class="px-4 py-2.5">{{ $d['party'] }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-left tabular-nums {{ $d['amount'] < 0 ? 'text-red-600' : '' }}">{{ $n($d['amount']) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-left tabular-nums {{ $d['vat'] < 0 ? 'text-red-600' : '' }}">{{ $n($d['vat']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">لا توجد مستندات مرحّلة في هذه الفترة</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <p class="text-xs leading-6 text-slate-400">
        محسوب من فواتير البيع المرحّلة (بتاريخ ترحيلها) ومرتجعاتها (بتاريخ المرتجع)، وفواتير الشراء ومرتجعاتها، والمصروفات المرحّلة. خانة 3 = الذهب الاستثماري عيار 24 وأي سطر بيع بلا ضريبة.
        خانات الاستيراد والصادرات والمعفاة والتصحيحات لا يسجّلها النظام وتظهر صفرًا. راجع الأرقام قبل التقديم في بوابة زاتكا.
    </p>
</div>
@endsection
