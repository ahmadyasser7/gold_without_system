@extends('layouts.app')

@section('title', 'الإقفال الشهري')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "daily-closing-hero", "title": "الإقفال الشهري", "description": "سجل إقفالات الصناديق الشهرية. اضغط \"إقفال شهر\" لمراجعة أرصدة الشهر وإقفاله، أو لفتح آخر شهر مقفل للتعديل ثم إقفاله مجددًا بأرصدة محدّثة."},
    {"id": "daily-closing-filters", "title": "الفلاتر", "description": "فلترة سجل الإقفالات حسب فترة شهرية محددة."},
    {"id": "daily-closing-table", "title": "سجل الإقفالات", "description": "كل الإقفالات: الشهر، عدد الصناديق المُقفلة، من أقفله ومتى، والحالة (مُقفل أو فُتح مجددًا للتعديل)."},
    {"id": "daily-closing-range", "title": "كشف لفترة", "description": "طباعة أو تصدير كشف إقفالات لعدة أشهر دفعة واحدة."}
]
</script>
@endpush
@php
    $hasActiveFilters = ($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '';
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="daily-closing-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                    التقارير
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الإقفال الشهري</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">سجل إقفالات الصناديق الشهرية — يمكن فتح آخر شهر مقفل للتعديل ثم إقفاله مرة أخرى بأرصدة محدّثة.</p>
            </div>

            <div class="flex shrink-0 flex-col items-end gap-2 sm:items-stretch">
                <a href="{{ route('reports.daily-closing.create') }}"
                    class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                        <i data-lucide="lock" class="h-4 w-4"></i>
                    </span>
                    إقفال شهر
                </a>
                <button type="button" data-open-dailyClosingRangeModal data-onboarding-id="daily-closing-range"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    كشف إقفالات لفترة
                </button>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="daily-closing-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من شهر</label>
                <input type="month" name="date_from" value="{{ $filters['date_from'] ? substr($filters['date_from'], 0, 7) : '' }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى شهر</label>
                <input type="month" name="date_to" value="{{ $filters['date_to'] ? substr($filters['date_to'], 0, 7) : '' }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('reports.daily-closing.index') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="daily-closing-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">سجل الإقفالات</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($closings->isNotEmpty())
                    {{ $closings->total() }} إقفال مسجّل
                @else
                    لا توجد إقفالات بعد
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الشهر</th>
                        <th class="px-5 py-3.5">عدد الصناديق</th>
                        <th class="px-5 py-3.5">أُقفل بواسطة</th>
                        <th class="px-5 py-3.5">وقت الإقفال</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($closings as $closing)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4 font-bold text-slate-800">{{ $closing->closing_date->translatedFormat('F Y') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $closing->snapshots->count() }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $closing->closedBy->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $closing->closed_at->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                @if ($closing->isReopened())
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-700">
                                        <i data-lucide="lock-open" class="h-3.5 w-3.5"></i>
                                        فُتح مجددًا
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-600">
                                        <i data-lucide="lock" class="h-3.5 w-3.5 text-slate-400"></i>
                                        مُقفل
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('reports.daily-closing.show', $closing) }}"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    عرض التفاصيل
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="lock" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">ما فيه إقفالات مسجّلة بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">اضغط "إقفال شهر" لاختيار الشهر ومراجعة أرصدته قبل الإقفال.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($closings->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $closings->links() }}
            </div>
        @endif
    </section>
</div>

<dialog id="dailyClosingRangeModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="printer" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">كشف إقفالات لفترة</h2>
                <p class="mt-0.5 text-xs text-slate-400">صف واحد لكل شهر — الفترة، الفروقات، والحالة</p>
            </div>
        </div>
        <button type="button" data-close-dailyClosingRangeModal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('reports.daily-closing.range-print') }}" class="space-y-4 px-5 py-5">
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من شهر</label>
                <input type="month" name="date_from" value="{{ $filters['date_from'] ? substr($filters['date_from'], 0, 7) : '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى شهر</label>
                <input type="month" name="date_to" value="{{ $filters['date_to'] ? substr($filters['date_to'], 0, 7) : '' }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" formaction="{{ route('reports.daily-closing.range-print') }}" formtarget="_blank"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </button>
            <button type="submit" formaction="{{ route('reports.daily-closing.range-export') }}"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-5 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                تصدير Excel
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('dailyClosingRangeModal');
        if (!modal || modal.dataset.bound === '1') return;
        modal.dataset.bound = '1';

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-dailyClosingRangeModal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-dailyClosingRangeModal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    });
</script>
@endsection
