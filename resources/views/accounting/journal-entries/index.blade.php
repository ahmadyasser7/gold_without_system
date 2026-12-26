@extends('layouts.app')

@section('title', 'القيود اليومية')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "journal-entries-hero", "title": "القيود اليومية", "description": "قيود يدوية بجانب القيود المُولَّدة تلقائيًا من عمليات النظام (فواتير، سندات...). اضغط \"قيد يدوي جديد\" لإنشاء قيد."},
    {"id": "journal-entries-stats", "title": "ملخص القيود", "description": "إجمالي القيود، كم منها مسودة، كم مُرحّل، وكم ملغى."},
    {"id": "journal-entries-filters", "title": "البحث والفلترة", "description": "ابحث برقم القيد أو الوصف، صفّي حسب الحالة، أو حدد فترة زمنية بالتاريخ."},
    {"id": "journal-entries-table", "title": "قائمة القيود", "description": "قائمة كل القيود مع مصدرها (يدوي أو تلقائي من عملية). القيود اليدوية المُرحّلة تقدر تعمل لها \"عكس قيد\" — قيد عكسي يُرحّل فورًا — بدل التعديل المباشر."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-red-50 text-red-700 ring-red-100', 'dot' => 'bg-red-500'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all' || request()->filled('from') || request()->filled('to');
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]" data-onboarding-id="journal-entries-hero">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="book-text" class="h-4 w-4"></i>
                        الحسابات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">القيود اليومية</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">قيود يدوية بجانب القيود المُولَّدة تلقائيًا من عمليات النظام.</p>

                    <a href="{{ route('accounting.journal-entries.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        قيد يدوي جديد
                    </a>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="journal-entries-stats">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="book-text" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي القيود</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-amber-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition group-hover:scale-105">
                        <i data-lucide="circle-alert" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">قيود مسودة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-amber-700">{{ number_format($summary['draft']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-emerald-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B] transition group-hover:scale-105">
                        <i data-lucide="check-circle" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">قيود مُرحّلة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-[#16856B]">{{ number_format($summary['posted']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-red-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 transition group-hover:scale-105">
                        <i data-lucide="circle-x" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1"><p class="text-xs font-medium text-slate-500">قيود ملغاة</p></div>
                    <p class="shrink-0 text-xl font-extrabold text-red-700">{{ number_format($summary['canceled']) }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="journal-entries-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">اعثر على القيد المطلوب برقمه أو وصفه</p>
                    </div>
                </div>

                <form method="GET" class="space-y-3">
                    <div>
                        <label for="je_search" class="mb-1.5 block text-xs font-semibold text-slate-600">رقم القيد أو الوصف</label>
                        <input type="text" id="je_search" name="search" value="{{ $search }}" placeholder="اكتب رقم القيد أو الوصف..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    </div>

                    <x-search-select id="je_status" name="status" label="الحالة"
                        :selected="$status"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الحالات'],
                            ['id' => 'draft', 'label' => 'مسودة'],
                            ['id' => 'posted', 'label' => 'مُرحّل'],
                            ['id' => 'canceled', 'label' => 'ملغى'],
                        ]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="je_from" class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                            <input type="date" id="je_from" name="from" value="{{ request('from') }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div>
                            <label for="je_to" class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                            <input type="date" id="je_to" name="to" value="{{ request('to') }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                    </div>

                    <div class="flex gap-2 pt-1">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('accounting.journal-entries.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="journal-entries-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة القيود</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($entries->total())
                            عرض {{ $entries->firstItem() }}–{{ $entries->lastItem() }} من أصل {{ $entries->total() }} قيد
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم القيد</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">المصدر</th>
                            <th class="px-5 py-3.5">الوصف</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entries as $entry)
                            @php $st = $statusStyles[$entry->status]; @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="book-text" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $entry->entry_no }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $entry->entry_date->format('Y-m-d') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">
                                        {{ $entry->sourceLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $entry->description ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($entry->is_imbalance_exception)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 ring-1 ring-amber-200">
                                            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                                            استثناء معتمد
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                            {{ $st['label'] }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('accounting.journal-entries.show', $entry) }}" title="عرض التفاصيل"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                            <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                        </a>
                                        @if ($entry->isManualEntry() && $entry->status === 'draft' && ! $entry->reversal_of_entry_id)
                                            @if (current_employee_can_route('accounting.journal-entries.edit'))
                                            <a href="{{ route('accounting.journal-entries.edit', $entry) }}" title="تعديل المسودة"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                                <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                            </a>
                                            @endif
                                        @endif
                                        @if ($entry->isManualEntry() && $entry->status === 'posted' && ! $entry->reversal_of_entry_id && ! $entry->reversedBy)
                                            <form method="POST" action="{{ route('accounting.journal-entries.reverse', $entry) }}" data-confirm="إنشاء قيد عكسي لهذا القيد وترحيله فورًا؟ لا يمكن التراجع عن هذا الإجراء.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="عكس القيد"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-700">
                                                    <i data-lucide="undo-2" class="h-[17px] w-[17px]"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'book-text' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد قيود بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول قيد يدوي.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('accounting.journal-entries.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <a href="{{ route('accounting.journal-entries.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء قيد يدوي جديد
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($entries->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $entries->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
