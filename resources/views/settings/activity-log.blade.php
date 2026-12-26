@extends('layouts.app')

@section('title', 'سجل العمليات')

@section('content')
@php
    $hasActiveFilters = $filters['employee_id'] || $filters['action'] || $filters['subject_type'] || $filters['date_from'] || $filters['date_to'] || $filters['search'] !== '';
    $actionStyles = [
        'created' => ['label' => 'إنشاء', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'updated' => ['label' => 'تعديل', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'deleted' => ['label' => 'حذف', 'class' => 'bg-red-50 text-red-700 ring-red-100', 'dot' => 'bg-red-400'],
        'login' => ['label' => 'تسجيل دخول', 'class' => 'bg-sky-50 text-sky-700 ring-sky-100', 'dot' => 'bg-sky-500'],
        'logout' => ['label' => 'تسجيل خروج', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
        'excel_import' => ['label' => 'استيراد إكسل', 'class' => 'bg-purple-50 text-purple-700 ring-purple-100', 'dot' => 'bg-purple-500'],
    ];
    $subjectTypeOptions = \App\Models\ActivityLog::MODEL_LABELS;
@endphp

<div class="mx-auto max-w-[1500px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="history" class="h-4 w-4"></i>
                إعدادات النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">سجل العمليات</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">سجل كامل بكل ما يحدث في النظام: إنشاء وتعديل وحذف أي سجل، الدخول والخروج، واستيراد ملفات الإكسل — مع بيان مَن قام بالعملية ومتى.</p>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي العمليات</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">عمليات اليوم</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['today']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">عمليات استيراد إكسل</p>
            <p class="mt-1 text-lg font-extrabold text-purple-700">{{ number_format($summary['excel_imports']) }}</p>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[180px]">
                <x-search-select name="employee_id" label="الموظف"
                    :selected="$filters['employee_id']"
                    :options="$employees->map(fn ($employee) => ['id' => $employee->id, 'label' => $employee->label()])"
                    placeholder="كل الموظفين" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[160px]">
                <x-search-select name="action" label="نوع العملية"
                    :selected="$filters['action']"
                    :options="collect(\App\Models\ActivityLog::ACTION_LABELS)->map(fn ($label, $value) => ['id' => $value, 'label' => $label])"
                    placeholder="كل العمليات" searchPlaceholder="ابحث..." />
            </div>
            <div class="min-w-[180px]">
                <x-search-select name="subject_type" label="نوع السجل"
                    :selected="$filters['subject_type']"
                    :options="collect($subjectTypeOptions)->map(fn ($label, $class) => ['id' => $class, 'label' => $label])"
                    placeholder="كل الأنواع" searchPlaceholder="ابحث..." />
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="min-w-[200px] flex-1">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">بحث</label>
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="ابحث في وصف العملية..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route('settings.activity-log') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-slate-800">العمليات</h2>
                <p class="mt-0.5 text-xs text-slate-400">
                    @if ($logs->total())
                        عرض {{ $logs->firstItem() }}–{{ $logs->lastItem() }} من أصل {{ $logs->total() }} عملية
                    @else
                        لا توجد نتائج للعرض
                    @endif
                </p>
            </div>
            <form method="GET" class="flex items-center gap-1.5">
                @foreach (request()->except(['per_page', 'page']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <x-search-select name="per_page" label="عرض" id="log_per_page"
                    :selected="$logs->perPage()"
                    :options="collect([20, 50, 75, 100, 150, 200])->map(fn ($n) => ['id' => $n, 'label' => $n])"
                    onchange="this.form.submit()" searchPlaceholder="ابحث..." />
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الوقت</th>
                        <th class="px-5 py-3.5">الموظف</th>
                        <th class="px-5 py-3.5">العملية</th>
                        <th class="px-5 py-3.5">الوصف</th>
                        <th class="px-5 py-3.5">تفاصيل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php $st = $actionStyles[$log->action] ?? ['label' => $log->actionLabel(), 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400']; @endphp
                        <tr class="{{ ! empty($log->properties) ? 'cursor-pointer' : '' }} transition hover:bg-[#A8B0BB]/[0.035]" @if(! empty($log->properties)) data-log-row data-target="log-detail-{{ $log->id }}" @endif>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $log->created_at->format('Y/m/d h:i A') }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ optional($log->employee)->name ?? 'النظام' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                {{ $log->description }}
                                @if ($log->subjectLabel())
                                    <span class="mr-1 text-xs text-slate-400">({{ $log->subjectLabel() }})</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if (! empty($log->properties))
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform" data-log-chevron></i>
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                        @if (! empty($log->properties))
                            <tr id="log-detail-{{ $log->id }}" class="hidden" data-log-detail-row>
                                <td colspan="5" class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                                    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-[11px] leading-5 text-emerald-300" dir="ltr">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'history' }}" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد عمليات مسجّلة بعد' }}</h3>
                                @if ($hasActiveFilters)
                                    <a href="{{ route('settings.activity-log') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                        إعادة تعيين الفلاتر
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $logs->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>

<script>
(function () {
    document.querySelectorAll('[data-log-row]').forEach(function (row) {
        if (row.dataset.bound === '1') return;
        row.dataset.bound = '1';

        row.addEventListener('click', function () {
            var detailRow = document.getElementById(row.dataset.target);
            var chevron = row.querySelector('[data-log-chevron]');
            if (!detailRow) return;

            var isOpen = !detailRow.classList.contains('hidden');
            detailRow.classList.toggle('hidden', isOpen);
            if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(-180deg)';
        });
    });
})();
</script>
@endsection
