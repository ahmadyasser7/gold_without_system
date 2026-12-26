@extends('layouts.app')

@section('title', 'الجرد')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "stocktakes-hero", "title": "صفحة الجرد", "description": "راقب عمليات جرد المستودعات وتحقق من مطابقة القطع الفعلية للمسجّلة بالنظام. اضغط \"جرد جديد\" لبدء عملية جرد على أحد مستودعاتك."},
    {"id": "stocktakes-stats", "title": "ملخص عمليات الجرد", "description": "إجمالي عدد عمليات الجرد، كم منها لسه مسودة قيد التنفيذ، وكم عملية اكتملت وتم ترحيلها."},
    {"id": "stocktakes-table", "title": "قائمة عمليات الجرد", "description": "حدد سندًا واحدًا أو أكثر عبر مربعات الاختيار ثم اضغط \"جرد القطع\" لمقارنة قطع الجرد بما هو مسجّل فعليًا بالمخزون. من عمود الإجراءات تفتح تفاصيل أي عملية جرد."}
]
</script>
@endpush
@php
    $draftCount = $stocktakes->where('status', 'draft')->count();
    $postedCount = $stocktakes->where('status', 'posted')->count();
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="stocktakes-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الجرد</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">راقب عمليات جرد المستودعات وتحقق من مطابقة القطع الفعلية للمسجّلة بالنظام.</p>
            </div>

            <a href="{{ route('stocktakes.create') }}"
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                جرد جديد
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="stocktakes-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="clipboard-check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي عمليات الجرد</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($stocktakes->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                <i data-lucide="triangle-alert" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">مسودات قيد التنفيذ</p>
                <p class="mt-0.5 text-xl font-extrabold text-amber-700">{{ number_format($draftCount) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="circle-check-big" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عمليات مُرحّلة</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($postedCount) }}</p>
            </div>
        </div>
    </section>

    <form method="GET" action="{{ route('stocktakes.compare') }}" data-compare-form>
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="stocktakes-table">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-800">قائمة عمليات الجرد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($stocktakes->isNotEmpty())
                            {{ $stocktakes->count() }} عملية جرد مسجّلة — حدد سندًا أو أكثر لمقارنة قطعها بالمخزون
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
                <button type="submit" data-compare-submit disabled
                    class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                    <i data-lucide="scale" class="h-4 w-4"></i>
                    جرد القطع (<span data-compare-count>0</span>)
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="w-10 px-5 py-3.5">
                                @if ($stocktakes->isNotEmpty())
                                    <input type="checkbox" data-compare-select-all class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                @endif
                            </th>
                            <th class="px-5 py-3.5">رقم الجرد</th>
                            <th class="px-5 py-3.5">المستودع</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">عدد القطع</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($stocktakes as $s)
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <input type="checkbox" name="ids[]" value="{{ $s->id }}" data-compare-checkbox class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                            <i data-lucide="clipboard-check" class="h-[17px] w-[17px]"></i>
                                        </span>
                                        <p class="font-bold text-slate-800">{{ $s->stocktake_no }}</p>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $s->warehouse->name }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $s->stocktake_date->format('Y-m-d') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-bold text-slate-600">
                                        <i data-lucide="boxes" class="h-3.5 w-3.5 text-slate-400"></i>
                                        {{ number_format($s->lines_count) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($s->status === 'draft')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-700">مسودة</span>
                                    @elseif ($s->status === 'posted')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">مُرحّل</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500">ملغى</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <a href="{{ route('stocktakes.show', $s) }}"
                                        title="فتح الجرد" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="arrow-left" class="h-[17px] w-[17px]"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="clipboard-check" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">لا توجد عمليات جرد بعد</h3>
                                    <p class="mt-1 text-xs text-slate-400">ابدأ أول عملية جرد لأحد مستودعاتك.</p>
                                    <a href="{{ route('stocktakes.create') }}" class="mt-4 inline-block text-sm font-bold text-[#7F1D2D] hover:underline">جرد جديد</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </form>
</div>

<script>
    (function () {
        var form = document.querySelector('[data-compare-form]');
        if (!form) return;

        var checkboxes = Array.prototype.slice.call(form.querySelectorAll('[data-compare-checkbox]'));
        var selectAll = form.querySelector('[data-compare-select-all]');
        var submitBtn = form.querySelector('[data-compare-submit]');
        var countEl = form.querySelector('[data-compare-count]');

        function update() {
            var checked = checkboxes.filter(function (cb) { return cb.checked; }).length;
            countEl.textContent = checked;
            submitBtn.disabled = checked === 0;
            if (selectAll) selectAll.checked = checked > 0 && checked === checkboxes.length;
        }

        checkboxes.forEach(function (cb) { cb.addEventListener('change', update); });

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
                update();
            });
        }

        update();
    })();
</script>
@endsection
