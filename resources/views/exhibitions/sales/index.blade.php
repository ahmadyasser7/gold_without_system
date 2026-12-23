@extends('layouts.app')

@section('title', 'مبيعات معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-sales-header", "title": "مبيعات المعرض", "description": "كل فواتير البيع المسجّلة بهذا المعرض. وأنت بالمعرض ونشط، اضغط \"بيع جديد\" لتسجيل فاتورة تُرحّل فورًا."},
    {"id": "exhibition-sales-stats", "title": "ملخص المبيعات", "description": "إجمالي عدد الفواتير، كم منها مُرحّل فعليًا، وإجمالي قيمة المُرحّل منها."},
    {"id": "exhibition-sales-filters", "title": "البحث والفلترة", "description": "ابحث برقم الفاتورة أو اسم العميل، وضيّق النتائج بحالة الفاتورة (مُرحّل/ملغى)."},
    {"id": "exhibition-sales-table", "title": "قائمة الفواتير", "description": "كل فاتورة بيع بالمعرض مع العميل وعدد قطعها وإجماليها. اضغط \"عرض التفاصيل\" لمراجعتها أو طباعتها."}
]
</script>
@endpush
@php
    $statusStyles = [
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B]'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-sales-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">مبيعات معرض {{ $exhibition->name }}</h1>
                <p class="text-xs text-slate-400">{{ $exhibition->code }}</p>
            </div>
        </div>
        @if ($exhibition->status === 'active')
            <a href="{{ route('exhibitions.sales.create', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                بيع جديد
            </a>
        @endif
    </div>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-onboarding-id="exhibition-sales-stats">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي الفواتير</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">فواتير مُرحّلة</p>
            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['posted_count']) }}</p>
        </div>
        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي القيمة</p>
            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['posted_total'], 2) }}</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-100 bg-slate-50/60 px-5 py-3" data-onboarding-id="exhibition-sales-filters">
            <input type="text" name="search" value="{{ $search }}" placeholder="ابحث برقم الفاتورة أو اسم العميل..." class="w-64 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs outline-none transition focus:border-[#A8B0BB]">
            <x-search-select name="status" label="الحالة" :selected="$status"
                :options="[
                    ['id' => 'all', 'label' => 'كل الحالات'],
                    ['id' => 'posted', 'label' => 'مُرحّل'],
                    ['id' => 'canceled', 'label' => 'ملغى'],
                ]"
                searchPlaceholder="ابحث..." />
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">
                <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                تطبيق
            </button>
        </form>

        <div class="overflow-x-auto" data-onboarding-id="exhibition-sales-table">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم الفاتورة</th>
                        <th class="px-5 py-3.5">العميل</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">عدد القطع</th>
                        <th class="px-5 py-3.5">الإجمالي</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sales as $sale)
                        @php $st = $statusStyles[$sale->status]; @endphp
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4"><span class="font-mono text-xs font-bold text-slate-700">{{ $sale->sale_no }}</span></td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $sale->partyName() }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $sale->created_at->format('Y/m/d h:i A') }}</td>
                            <td class="px-5 py-4"><span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $sale->lines_count }}</span></td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($sale->total, 2) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $st['class'] }}">{{ $st['label'] }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('exhibition-sales.show', $sale) }}" title="عرض التفاصيل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                    <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="receipt" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد مبيعات بعد</h3>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $sales->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
