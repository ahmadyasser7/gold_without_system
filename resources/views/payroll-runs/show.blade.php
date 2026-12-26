@extends('layouts.app')

@section('title', 'مسيّر رواتب')

@section('content')
@php
    $isDraft = $payrollRun->status === 'draft';
    $totalGross = $payrollRun->lines->sum('gross_amount');
    $totalGosi = $payrollRun->lines->sum('gosi_employee_amount');
    $totalAdvances = $payrollRun->lines->sum('advance_deduction');
    $totalLate = $payrollRun->lines->sum('late_penalty_deduction');
    $totalOther = $payrollRun->lines->sum('other_deduction');
    $hasNegative = $payrollRun->lines->contains(fn ($l) => (float) $l->net_amount < 0);
    $totalNet = $payrollRun->lines->sum('net_amount');
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('payroll-runs.index') }}" class="mb-2 inline-flex items-center gap-1.5 text-xs font-semibold text-[#D7DCE2] hover:underline">
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    كل المسيرات
                </a>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                    مسيّر رواتب {{ $payrollRun->period_start->format('Y-m-d') }} — {{ $payrollRun->period_end->format('Y-m-d') }}
                </h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">
                    @if ($isDraft)
                        مسودة — راجع الخصومات (سلف، غرامات تأخير، أخرى) قبل الاعتماد والترحيل.
                    @else
                        مُرحّل بتاريخ {{ optional($payrollRun->posted_at)->format('Y-m-d H:i') }} بواسطة {{ $payrollRun->postedBy->name ?? '—' }}.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('payroll-runs.print', $payrollRun) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-bold text-white transition hover:bg-white/15">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </a>
            <span class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold {{ $isDraft ? 'bg-amber-400/20 text-amber-100' : 'bg-emerald-400/20 text-emerald-100' }}">
                <i data-lucide="{{ $isDraft ? 'circle-alert' : 'circle-check-big' }}" class="h-4 w-4"></i>
                {{ $isDraft ? 'مسودة' : 'مُرحّل' }}
            </span>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>
    @endif

    <section class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي الرواتب والبدلات والعمولات</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totalGross, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي التأمينات (حصة الموظفين)</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($totalGosi, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي خصم السلف</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800" data-total-advances>{{ number_format($totalAdvances, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي غرامات التأخير</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800" data-total-late>{{ number_format($totalLate, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي الخصومات الأخرى</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800" data-total-other>{{ number_format($totalOther, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <p class="text-xs font-medium text-[#7F1D2D]/70">صافي المستحق للموظفين</p>
            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]" data-total-net>{{ number_format($totalNet, 2) }}</p>
        </div>
    </section>

    <form method="POST" action="{{ route('payroll-runs.update', $payrollRun) }}" id="payrollLinesForm">
        @csrf
        @method('PUT')

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="users" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">سطور الرواتب ({{ $payrollRun->lines->count() }} موظف)</h2>
                </div>
            </div>

            <div class="{{ $hasNegative ? '' : 'hidden ' }}border-b border-red-100 bg-red-50 px-5 py-3 text-xs font-semibold text-red-700" data-negative-warning>
                تنبيه: يوجد موظف صافيه سالب (الخصومات أكبر من إجمالي الراتب) — لن يُقبل الحفظ ولا الترحيل حتى تُصحَّح الخصومات.
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1240px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-4 py-3.5">الرمز</th>
                            <th class="px-4 py-3.5">الموظف</th>
                            <th class="px-4 py-3.5">الراتب الأساسي</th>
                            <th class="px-4 py-3.5">البدلات</th>
                            <th class="px-4 py-3.5">العمولة</th>
                            <th class="px-4 py-3.5">الإجمالي</th>
                            <th class="px-4 py-3.5">خصم التأمينات</th>
                            <th class="px-4 py-3.5">خصم سلفة</th>
                            <th class="px-4 py-3.5">خصم غرامات تأخير</th>
                            <th class="px-4 py-3.5">خصومات أخرى</th>
                            <th class="px-4 py-3.5">الصافي المستحق</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payrollRun->lines as $line)
                            @php
                                $allowances = $line->housing_allowance + $line->transport_allowance + $line->meal_allowance + $line->phone_allowance;
                            @endphp
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]" data-payroll-line
                                data-gross="{{ $line->gross_amount }}" data-gosi="{{ $line->gosi_employee_amount }}"
                                data-advance="{{ $line->advance_deduction }}" data-late="{{ $line->late_penalty_deduction }}" data-other="{{ $line->other_deduction }}">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-500" dir="ltr">{{ $line->employee->employee_code ?: '—' }}</td>
                                <td class="px-4 py-3.5 font-semibold text-slate-700">{{ $line->employee->name }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ number_format($line->base_salary, 2) }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ number_format($allowances, 2) }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ number_format($line->commission_amount, 2) }}</td>
                                <td class="px-4 py-3.5 font-semibold text-slate-700">{{ number_format($line->gross_amount, 2) }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ number_format($line->gosi_employee_amount, 2) }}</td>
                                <td class="px-3 py-3.5">
                                    @if ($isDraft)
                                        <input type="number" step="0.01" min="0" data-advance-input
                                            name="advance_deduction[{{ $line->id }}]" value="{{ old('advance_deduction.'.$line->id, $line->advance_deduction) }}"
                                            class="w-24 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/10">
                                    @else
                                        {{ number_format($line->advance_deduction, 2) }}
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($isDraft)
                                        <input type="number" step="0.01" min="0" data-late-input
                                            name="late_penalty_deduction[{{ $line->id }}]" value="{{ old('late_penalty_deduction.'.$line->id, $line->late_penalty_deduction) }}"
                                            class="w-24 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/10">
                                    @else
                                        {{ number_format($line->late_penalty_deduction, 2) }}
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if ($isDraft)
                                        <input type="number" step="0.01" min="0" data-other-input
                                            name="other_deduction[{{ $line->id }}]" value="{{ old('other_deduction.'.$line->id, $line->other_deduction) }}"
                                            class="w-24 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-2 focus:ring-[#A8B0BB]/10">
                                    @else
                                        {{ number_format($line->other_deduction, 2) }}
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-bold {{ (float) $line->net_amount < 0 ? 'text-red-600' : 'text-[#7F1D2D]' }}" data-net-cell>{{ number_format($line->net_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($isDraft)
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                    <p class="text-xs text-slate-400">عدّل الخصومات (سلفة، غرامات تأخير، أخرى) حسب الحاجة، ثم احفظ قبل الاعتماد والترحيل.</p>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-white border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ التعديلات
                    </button>
                </div>
            @endif
        </section>
    </form>

    @if ($isDraft)
        <section class="flex items-center justify-between gap-4 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] px-5 py-4">
            <div>
                <h3 class="font-bold text-[#7F1D2D]">اعتماد وترحيل المسيّر</h3>
                <p class="mt-0.5 text-xs text-[#7F1D2D]/70">يُنشئ قيد محاسبي واحد ويُقفل المسيّر نهائيًا — لا يمكن التراجع بعدها. احفظ التعديلات أولًا.</p>
            </div>
            <form method="POST" action="{{ route('payroll-runs.post', $payrollRun) }}" data-confirm="اعتماد وترحيل هذا المسيّر؟ هذا الإجراء نهائي.">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-6 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                    اعتماد وترحيل
                </button>
            </form>
        </section>

        <div class="flex justify-end">
            <form method="POST" action="{{ route('payroll-runs.destroy', $payrollRun) }}" data-confirm="حذف هذا المسيّر نهائيًا؟" data-confirm-tone="danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 hover:underline">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                    حذف المسيّر
                </button>
            </form>
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var rows = document.querySelectorAll('[data-payroll-line]');
        var warning = document.querySelector('[data-negative-warning]');
        var totals = {
            net: document.querySelector('[data-total-net]'),
            advance: document.querySelector('[data-total-advances]'),
            late: document.querySelector('[data-total-late]'),
            other: document.querySelector('[data-total-other]'),
        };
        var inputSelectors = { advance: '[data-advance-input]', late: '[data-late-input]', other: '[data-other-input]' };

        function formatNumber(value) {
            return value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function recalcAll() {
            var sums = { net: 0, advance: 0, late: 0, other: 0 };
            var anyNegative = false;

            rows.forEach(function (row) {
                var gross = parseFloat(row.dataset.gross) || 0;
                var gosi = parseFloat(row.dataset.gosi) || 0;
                var values = {};
                ['advance', 'late', 'other'].forEach(function (key) {
                    var input = row.querySelector(inputSelectors[key]);
                    values[key] = input ? (parseFloat(input.value) || 0) : (parseFloat(row.dataset[key]) || 0);
                    sums[key] += values[key];
                });
                var net = Math.round((gross - gosi - values.advance - values.late - values.other) * 100) / 100;

                var netCell = row.querySelector('[data-net-cell]');
                if (netCell) {
                    netCell.textContent = formatNumber(net);
                    netCell.classList.toggle('text-red-600', net < 0);
                    netCell.classList.toggle('text-[#7F1D2D]', net >= 0);
                }
                if (net < 0) anyNegative = true;
                sums.net += net;
            });

            Object.keys(totals).forEach(function (key) {
                if (totals[key]) totals[key].textContent = formatNumber(sums[key]);
            });
            if (warning) warning.classList.toggle('hidden', !anyNegative);
        }

        document.querySelectorAll('[data-advance-input], [data-late-input], [data-other-input]').forEach(function (input) {
            input.addEventListener('input', recalcAll);
        });
        recalcAll();
    });
</script>
@endsection
