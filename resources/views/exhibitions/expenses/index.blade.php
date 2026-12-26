@extends('layouts.app')

@section('title', 'مصاريف معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-expenses-header", "title": "مصاريف المعرض", "description": "مصاريف تشغيل المعرض (فندق، طيران، جناح...). اضغط \"مصروف جديد\" لتسجيل مصروف."},
    {"id": "exhibition-expenses-stats", "title": "ملخص المصاريف", "description": "إجمالي عدد المصاريف، إجمالي قيمة المُرحّل منها فعليًا، والمتبقي غير المسدد من مصاريفها."},
    {"id": "exhibition-expenses-filters", "title": "الفلترة", "description": "ضيّق قائمة المصاريف بحالتها (مسودة/مُرحّل/ملغى)."},
    {"id": "exhibition-expenses-table", "title": "قائمة المصاريف", "description": "كل مصروف مع تصنيفه وتاريخه وإجماليه، بالإضافة لحالة سداده (غير مسدد/جزئي/بالكامل). اضغط \"عرض التفاصيل\" لمراجعته."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B]'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500'],
    ];
    $paymentStyles = [
        'unpaid' => ['label' => 'غير مسدد', 'class' => 'bg-red-50 text-red-700'],
        'partial' => ['label' => 'مسدد جزئيًا', 'class' => 'bg-amber-50 text-amber-700'],
        'paid' => ['label' => 'مسدد بالكامل', 'class' => 'bg-emerald-50 text-[#16856B]'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-expenses-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">مصاريف معرض {{ $exhibition->name }}</h1>
                <p class="text-xs text-slate-400">{{ $exhibition->code }}</p>
            </div>
        </div>
        <a href="{{ route('exhibitions.expenses.create', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            مصروف جديد
        </a>
    </div>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-onboarding-id="exhibition-expenses-stats">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي المصاريف</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي المُرحّل</p>
            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['posted_total'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">متبقٍ غير مسدد</p>
            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['unpaid_remaining'], 2) }}</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/60 px-5 py-3" data-onboarding-id="exhibition-expenses-filters">
            <x-search-select name="status" label="الحالة" :selected="$status"
                :options="[
                    ['id' => 'all', 'label' => 'كل الحالات'],
                    ['id' => 'draft', 'label' => 'مسودة'],
                    ['id' => 'posted', 'label' => 'مُرحّل'],
                    ['id' => 'canceled', 'label' => 'ملغى'],
                ]"
                searchPlaceholder="ابحث..." />
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                تطبيق
            </button>
        </form>

        <div class="overflow-x-auto" data-onboarding-id="exhibition-expenses-table">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">التصنيف</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">الإجمالي</th>
                        <th class="px-5 py-3.5">حالة السداد</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($expenses as $expense)
                        @php $st = $statusStyles[$expense->status]; $pst = $paymentStyles[$expense->payment_status]; @endphp
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $expense->categoryLabel() }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $expense->expense_date->format('Y/m/d') }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ number_format($expense->total(), 2) }}</td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $pst['class'] }}">{{ $pst['label'] }}</span></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $st['class'] }}">{{ $st['label'] }}</span></td>
                            <td class="px-5 py-4">
                                <a href="{{ route('exhibitions.expenses.show', [$exhibition, $expense]) }}" title="عرض التفاصيل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                    <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="wallet" class="h-7 w-7"></i></span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد مصاريف بعد</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">{{ $expenses->onEachSide(1)->links() }}</div>
        @endif
    </section>
</div>
@endsection
