@extends('layouts.app')

@section('title', 'تقرير تسوية معرض '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-closing-report-hero", "title": "تقرير التسوية النهائي", "description": "ملخص نهائي مُجمّد أُنشئ لحظة إقفال المعرض، برمز المعرض وتاريخ ووقت الإقفال. لا يتغير بعد ذلك حتى لو تغيّرت بيانات المعرض."},
    {"id": "exhibition-closing-report-financials", "title": "النتيجة المالية", "description": "من إجمالي المبيعات تُخصم المرتجعات فيظهر صافي المبيعات، ثم تكلفة القطع المباعة فيظهر مجمل الربح، ثم مصاريف المعرض فيظهر صافي الربح (أخضر للربح وأحمر للخسارة)."},
    {"id": "exhibition-closing-report-stats", "title": "إحصاءات المعرض", "description": "عدد الفواتير، وإجمالي القطع، وعدد القطع التي نفدت كميتها، وإجمالي المتبقي وقت الإقفال."},
    {"id": "exhibition-closing-report-expenses", "title": "المصاريف حسب التصنيف", "description": "يظهر فقط لو سُجّلت مصاريف للمعرض، ويوزّع إجمالي المصاريف على تصنيفاتها."}
]
</script>
@endpush
<div class="mx-auto max-w-[1000px] space-y-5">
    <section data-onboarding-id="exhibition-closing-report-hero" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                {{ $exhibition->name }}
            </a>

            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تقرير التسوية النهائي</h1>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15">
                    <i data-lucide="lock" class="h-3 w-3"></i>
                    مُجمّد نهائيًا
                </span>
            </div>
            <p class="mt-2 text-xs text-white/70">{{ $exhibition->code }} — أُقفل بتاريخ {{ $exhibition->closed_at?->format('Y/m/d h:i A') }}</p>
        </div>
    </section>

    <section data-onboarding-id="exhibition-closing-report-financials" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            <div class="flex items-center justify-between px-6 py-4">
                <span class="text-sm text-slate-500">إجمالي المبيعات (قبل المرتجعات)</span>
                <span class="font-bold text-slate-700">{{ number_format($report->snapshot['gross_sales'] ?? 0, 2) }}</span>
            </div>
            <div class="flex items-center justify-between px-6 py-4">
                <span class="text-sm text-slate-500">إجمالي المرتجعات</span>
                <span class="font-bold text-red-600">−{{ number_format($report->snapshot['returned_value'] ?? 0, 2) }}</span>
            </div>
            <div class="flex items-center justify-between bg-slate-50/60 px-6 py-4">
                <span class="text-sm font-bold text-slate-700">صافي المبيعات</span>
                <span class="text-lg font-extrabold text-slate-800">{{ number_format($report->net_sales, 2) }}</span>
            </div>
            <div class="flex items-center justify-between px-6 py-4">
                <span class="text-sm text-slate-500">تكلفة القطع المباعة</span>
                <span class="font-bold text-red-600">−{{ number_format($report->cogs, 2) }}</span>
            </div>
            <div class="flex items-center justify-between bg-slate-50/60 px-6 py-4">
                <span class="text-sm font-bold text-slate-700">مجمل الربح</span>
                <span class="text-lg font-extrabold text-slate-800">{{ number_format($report->gross_profit, 2) }}</span>
            </div>
            <div class="flex items-center justify-between px-6 py-4">
                <span class="text-sm text-slate-500">إجمالي مصاريف المعرض</span>
                <span class="font-bold text-red-600">−{{ number_format($report->total_expenses, 2) }}</span>
            </div>
            <div class="flex items-center justify-between bg-[#7F1D2D]/[0.04] px-6 py-5">
                <span class="text-base font-extrabold text-[#7F1D2D]">صافي الربح</span>
                <span class="text-2xl font-extrabold {{ $report->net_profit >= 0 ? 'text-[#7F1D2D]' : 'text-red-600' }}">{{ number_format($report->net_profit, 2) }} <small class="text-xs font-semibold text-slate-400">ر.س</small></span>
            </div>
        </div>
    </section>

    <section data-onboarding-id="exhibition-closing-report-stats" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">عدد الفواتير</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $report->snapshot['sales_count'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي القطع</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $report->snapshot['products_total'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">نفدت كميتها</p>
            <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ $report->snapshot['products_sold_out'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">إجمالي المتبقي</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $report->snapshot['products_remaining'] ?? 0 }}</p>
        </div>
    </section>

    @if (! empty($report->snapshot['cash_box']))
        @php $cb = $report->snapshot['cash_box']; @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="banknote" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">تسوية صندوق نقدية المعرض</h2>
            </div>
            <div class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">الرصيد التشغيلي وقت الإقفال</p>
                    <p class="mt-1 text-sm font-extrabold text-slate-800">{{ number_format($cb['operational_balance_at_closing'], 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">المبلغ المُسوَّى فعليًا</p>
                    <p class="mt-1 text-sm font-extrabold text-slate-800">{{ number_format($cb['settled_amount'], 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">الفرق (variance)</p>
                    <p class="mt-1 text-sm font-extrabold {{ abs($cb['variance']) < 0.01 ? 'text-slate-800' : 'text-red-600' }}">{{ number_format($cb['variance'], 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">سند التحويل</p>
                    <p class="mt-1 text-sm font-extrabold text-slate-800">#{{ $cb['cash_transfer_id'] }}</p>
                </div>
            </div>
        </section>
    @endif

    @if (! empty($report->snapshot['expenses_by_category']))
        <section data-onboarding-id="exhibition-closing-report-expenses" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="wallet" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">المصاريف حسب التصنيف</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($report->snapshot['expenses_by_category'] as $category => $amount)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <span class="text-slate-600">{{ \App\Models\ExhibitionExpense::CATEGORY_LABELS[$category] ?? $category }}</span>
                        <span class="font-bold text-slate-700">{{ number_format($amount, 2) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
