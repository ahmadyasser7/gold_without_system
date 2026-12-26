@extends('layouts.app')

@section('title', 'جرد الذهب بالوزن')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "weight-stocktakes-hero", "title": "جرد الذهب بالوزن", "description": "قارن الرصيد المتوقع لكل تصنيف ذهب بالوزن (حسب المستودع) بالوزن الفعلي اللي تعدّه يدويًا بالميزان. أداة مقارنة/عرض فقط — بدون أي قيد محاسبي، والفرق لا يُصحَّح تلقائيًا بالرصيد."},
    {"id": "weight-stocktakes-stats", "title": "ملخص سريع", "description": "عدد الأصناف (تصنيف×مستودع)، إجمالي الرصيد المتوقع، وإجمالي الفروقات الموجبة/السالبة اللي أدخلتها حتى الآن."},
    {"id": "weight-stocktakes-table", "title": "جدول العدّ", "description": "أدخل الوزن الفعلي المعدود بحقل كل صف — الفرق يُحسب فورًا. اترك الحقل فارغًا للأصناف اللي ما عددتها، واضغط \"حفظ جلسة الجرد\" لتسجيل ما أدخلته كسجل تدقيقي."},
    {"id": "weight-stocktakes-history", "title": "جلسات سابقة", "description": "آخر جلسات الجرد المحفوظة — افتح أي جلسة لمراجعة ما عُدّ والفروقات المكتشفة وقتها."}
]
</script>
@endpush

@php
    $totalExpected = $balances->sum(fn ($b) => (float) $b->weight_grams);
    $categoryCount = $balances->pluck('product_category_id')->unique()->count();
@endphp

<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="weight-stocktakes-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="scale" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">جرد الذهب بالوزن</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">قارن الرصيد المتوقع الحالي لكل تصنيف ذهب بالوزن بالوزن الفعلي المعدود — بدون أي قيد محاسبي أو تعديل للرصيد.</p>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" data-onboarding-id="weight-stocktakes-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="tag" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الأصناف (تصنيف×مستودع)</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($balances->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="scale" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الرصيد المتوقع (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800 tabular-nums">{{ number_format($totalExpected, 3) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="trending-up" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الفرق الموجب (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B] tabular-nums" data-stat-positive>0.000</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                <i data-lucide="trending-down" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي الفرق السالب (جم)</p>
                <p class="mt-0.5 text-xl font-extrabold text-red-600 tabular-nums" data-stat-negative>0.000</p>
            </div>
        </div>
    </section>

    @if ($balances->isEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white px-5 py-16 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="scale" class="h-7 w-7"></i>
            </span>
            <h3 class="mt-4 font-bold text-slate-700">لا يوجد أي رصيد وزن مسجّل بعد</h3>
            <p class="mt-1 text-xs text-slate-400">رصيد الوزن يُنشأ تلقائيًا أول ما تسجّل شراء أو استلام سند عرض لتصنيف ذهب بالوزن.</p>
        </section>
    @else
        <form method="POST" action="{{ route('weight-stocktakes.store') }}" data-weight-stocktake-form>
            @csrf
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="weight-stocktakes-table">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="font-bold text-slate-800">جدول العدّ</h2>
                        <p class="mt-0.5 text-xs text-slate-400">أدخل الوزن الفعلي المعدود للأصناف اللي عددتها فقط — الباقي يبقى فارغًا.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">تاريخ الجرد</label>
                            <input type="date" name="stocktake_date" value="{{ old('stocktake_date', now()->format('Y-m-d')) }}" required
                                class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-800 outline-none focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div class="min-w-[220px] flex-1">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">ملاحظات (اختياري)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" placeholder="مثال: جرد نهاية الشهر"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-800 outline-none focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <button type="submit" data-weight-stocktake-submit
                            class="inline-flex items-center gap-2 self-end rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                            <i data-lucide="save" class="h-4 w-4"></i>
                            حفظ جلسة الجرد
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">التصنيف</th>
                                <th class="px-5 py-3.5">المستودع</th>
                                <th class="px-5 py-3.5">الرصيد المتوقع (جم)</th>
                                <th class="px-5 py-3.5">الوزن الفعلي المعدود (جم)</th>
                                <th class="px-5 py-3.5">الفرق (جم)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($balances as $balance)
                                <tr data-weight-row data-expected="{{ (float) $balance->weight_grams }}">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-slate-800">{{ $balance->category->name ?? '—' }}</p>
                                        @if ($balance->category?->karat)
                                            <p class="text-[11px] text-slate-400">عيار {{ $balance->category->karat }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $balance->warehouse->name ?? '—' }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-700 tabular-nums">{{ number_format((float) $balance->weight_grams, 3) }}</td>
                                    <td class="px-5 py-3.5">
                                        <input type="hidden" name="lines[{{ $balance->id }}][balance_id]" value="{{ $balance->id }}">
                                        <input type="number" step="0.001" min="0" lang="en" dir="ltr" inputmode="decimal"
                                            name="lines[{{ $balance->id }}][actual_weight_grams]" data-actual-input
                                            placeholder="—"
                                            class="w-32 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-800 text-left tabular-nums outline-none transition placeholder:text-slate-300 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                                    </td>
                                    <td class="px-5 py-3.5 font-extrabold tabular-nums" data-diff-cell data-diff-empty>—</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </form>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="weight-stocktakes-history">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">جلسات جرد سابقة</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($sessions->isNotEmpty())
                    آخر {{ $sessions->count() }} جلسة محفوظة
                @else
                    لا توجد جلسات محفوظة بعد
                @endif
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم الجلسة</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">عدد الأصناف المعدودة</th>
                        <th class="px-5 py-3.5">بواسطة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sessions as $session)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $session->weight_stocktake_no }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $session->stocktake_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format($session->lines_count) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $session->createdByEmployee->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('weight-stocktakes.show', $session) }}"
                                    title="فتح الجلسة" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                    <i data-lucide="arrow-left" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-400">لم تُحفظ أي جلسة جرد وزن حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    (function () {
        var form = document.querySelector('[data-weight-stocktake-form]');
        if (!form) return;

        var rows = Array.prototype.slice.call(form.querySelectorAll('[data-weight-row]'));
        var positiveStat = document.querySelector('[data-stat-positive]');
        var negativeStat = document.querySelector('[data-stat-negative]');

        function formatNumber(n) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
        }

        function recalc() {
            var totalPositive = 0;
            var totalNegative = 0;

            rows.forEach(function (row) {
                var expected = parseFloat(row.dataset.expected) || 0;
                var input = row.querySelector('[data-actual-input]');
                var diffCell = row.querySelector('[data-diff-cell]');
                var raw = input.value;

                if (raw === '' || raw === null) {
                    diffCell.textContent = '—';
                    diffCell.dataset.diffEmpty = '1';
                    diffCell.classList.remove('text-[#16856B]', 'text-red-600');
                    diffCell.classList.add('text-slate-400');
                    return;
                }

                var actual = parseFloat(raw) || 0;
                var diff = Math.round((actual - expected) * 1000) / 1000;
                diffCell.removeAttribute('data-diff-empty');
                diffCell.textContent = (diff > 0 ? '+' : '') + formatNumber(diff);
                diffCell.classList.remove('text-slate-400');
                if (diff > 0) {
                    totalPositive += diff;
                    diffCell.classList.add('text-[#16856B]');
                    diffCell.classList.remove('text-red-600');
                } else if (diff < 0) {
                    totalNegative += diff;
                    diffCell.classList.add('text-red-600');
                    diffCell.classList.remove('text-[#16856B]');
                } else {
                    diffCell.classList.remove('text-[#16856B]', 'text-red-600');
                }
            });

            if (positiveStat) positiveStat.textContent = formatNumber(totalPositive);
            if (negativeStat) negativeStat.textContent = formatNumber(totalNegative);
        }

        // balance_id يُرسَل دائمًا مع كل صف (حتى الفارغ) — الفلترة الفعلية
        // للأصناف اللي ما أُدخل لها وزن فعلي تتم بالخادم (WeightStocktakeController::store)،
        // بدون أي اعتماد على تعطيل حقول بالمتصفح (قد لا يُنفَّذ لو تدخّل مودال التأكيد
        // العام data-confirm ببرمجة form.submit() مباشرة بدون إطلاق حدث submit من جديد).
        rows.forEach(function (row) {
            var input = row.querySelector('[data-actual-input]');
            input.addEventListener('input', recalc);
        });

        recalc();
    })();
</script>
@endsection
