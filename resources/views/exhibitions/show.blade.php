@extends('layouts.app')

@section('title', $exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-show-hero", "title": "لوحة تشغيل المعرض", "description": "اسم المعرض وحالته (إعداد/نشط/مُقفل) ورقمه وموقعه وفترته. من هنا تفعّل المعرض ليبدأ البيع، تعدّله، أو تقفله بتقرير تسوية نهائي عند الانتهاء."},
    {"id": "exhibition-show-tabs", "title": "تبويبات المعرض", "description": "بدّل بين نظرة عامة، قطع المعرض، المبيعات، المصاريف، والخطابات (جمارك/مباحث) — كل تبويب يعرض تفاصيل وإجراءات ذلك القسم لهذا المعرض تحديدًا."},
    {"id": "exhibition-show-overview-stats", "title": "ملخص الأداء", "description": "إجمالي القطع ومتوفرها، عدد وقيمة المبيعات، والصافي بعد خصم مصاريف المعرض — نظرة سريعة على أداء المعرض لحد الآن."},
    {"id": "exhibition-show-overview-lists", "title": "آخر الحركات", "description": "آخر فواتير البيع وآخر المصاريف المسجّلة بالمعرض، مع رابط لعرض القائمة الكاملة لكل قسم."}
]
</script>
@endpush
@php
    $statusPill = [
        'draft' => ['إعداد', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'active' => ['نشط', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'closed' => ['مُقفل', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
        'archived' => ['مؤرشف', 'bg-white/10 text-white/50 ring-1 ring-white/15', 'bg-white/30'],
    ][$exhibition->status];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="exhibition-show-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibitions.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                المعارض
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">{{ $exhibition->name }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="hash" class="h-3.5 w-3.5"></i>
                            {{ $exhibition->code }}
                        </span>
                        @if ($exhibition->city)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                                {{ $exhibition->city }}{{ $exhibition->location ? ' — '.$exhibition->location : '' }}
                            </span>
                        @endif
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $exhibition->start_date->format('Y/m/d') }} – {{ $exhibition->end_date->format('Y/m/d') }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($exhibition->status === 'draft')
                        <form method="POST" action="{{ route('exhibitions.activate', $exhibition) }}" data-confirm="تفعيل المعرض يتيح البيع والمصاريف. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="zap" class="h-3.5 w-3.5"></i>
                                تفعيل المعرض
                            </button>
                        </form>
                    @endif
                    @if (in_array($exhibition->status, ['draft', 'active'], true))
                        <a href="{{ route('exhibitions.edit', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        <a href="{{ route('exhibitions.closing.create', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                            إقفال المعرض
                        </a>
                    @endif
                    @if ($exhibition->closingReport)
                        <a href="{{ route('exhibitions.closing-report', $exhibition) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                            تقرير التسوية النهائي
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (session('error'))
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[220px_minmax(0,1fr)]" data-report-tabs>
        <aside class="lg:sticky lg:top-[136px] lg:self-start" data-onboarding-id="exhibition-show-tabs">
            <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm">
                <button type="button" data-report-tab="overview" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="layout-grid" class="h-4 w-4"></i> نظرة عامة
                </button>
                <button type="button" data-report-tab="products" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="gem" class="h-4 w-4"></i> قطع المعرض
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ number_format($summary['products_total']) }}</span>
                </button>
                <button type="button" data-report-tab="sales" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="shopping-cart" class="h-4 w-4"></i> المبيعات
                    <span class="mr-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ number_format($summary['sales_count']) }}</span>
                </button>
                <button type="button" data-report-tab="expenses" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="wallet" class="h-4 w-4"></i> المصاريف
                </button>
                <button type="button" data-report-tab="cashbox" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="banknote" class="h-4 w-4"></i> الصندوق
                    @if ($cashBox && $cashBox->is_active)
                        <span class="mr-auto h-2 w-2 rounded-full bg-[#16856B]"></span>
                    @endif
                </button>
                <button type="button" data-report-tab="letters" class="report-tab-btn flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-4 w-4"></i> الخطابات
                </button>
            </nav>
        </aside>

        <div class="space-y-5">
            {{-- نظرة عامة --}}
            <section data-report-panel="overview" class="space-y-5">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" data-onboarding-id="exhibition-show-overview-stats">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">إجمالي القطع</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['products_total']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">متوفرة</p>
                        <p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['products_available']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">إجمالي الكمية المتبقية</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['products_remaining_qty']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">عدد المبيعات</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($summary['sales_count']) }}</p>
                    </div>
                    <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">إجمالي المبيعات</p>
                        <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['sales_total'], 2) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">صافي بعد المصاريف</p>
                        <p class="mt-1 text-lg font-extrabold {{ $summary['net_after_expenses'] >= 0 ? 'text-[#16856B]' : 'text-red-600' }}">{{ number_format($summary['net_after_expenses'], 2) }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2" data-onboarding-id="exhibition-show-overview-lists">
                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                                <i data-lucide="receipt" class="h-4 w-4 text-[#7F1D2D]"></i>
                                آخر المبيعات
                            </h2>
                            <a href="{{ route('exhibitions.sales.index', $exhibition) }}" class="text-xs font-bold text-[#7F1D2D] hover:underline">عرض الكل</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($recentSales as $sale)
                                <a href="{{ route('exhibition-sales.show', $sale) }}" class="flex items-center justify-between gap-2 px-5 py-3 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                                    <span class="font-mono text-xs font-bold text-slate-700">{{ $sale->sale_no }}</span>
                                    <span class="text-xs text-slate-500">{{ $sale->partyName() }}</span>
                                    <span class="font-bold text-slate-700">{{ number_format($sale->total, 2) }}</span>
                                </a>
                            @empty
                                <p class="px-5 py-8 text-center text-xs text-slate-400">لا توجد مبيعات بعد.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                                <i data-lucide="wallet" class="h-4 w-4 text-[#7F1D2D]"></i>
                                آخر المصاريف
                            </h2>
                            <a href="{{ route('exhibitions.expenses.index', $exhibition) }}" class="text-xs font-bold text-[#7F1D2D] hover:underline">عرض الكل</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($recentExpenses as $expense)
                                <a href="{{ route('exhibitions.expenses.show', [$exhibition, $expense]) }}" class="flex items-center justify-between gap-2 px-5 py-3 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                                    <span class="text-xs font-bold text-slate-700">{{ $expense->categoryLabel() }}</span>
                                    <span class="text-xs text-slate-500">{{ $expense->expense_date->format('Y/m/d') }}</span>
                                    <span class="font-bold text-slate-700">{{ number_format($expense->total(), 2) }}</span>
                                </a>
                            @empty
                                <p class="px-5 py-8 text-center text-xs text-slate-400">لا توجد مصاريف بعد.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
            </section>

            {{-- قطع المعرض --}}
            <section data-report-panel="products" class="hidden space-y-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('exhibitions.vouchers.transfer.create', $exhibition) }}" data-open-voucher-modal class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="arrow-left-right" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">سند جديد</p><p class="text-[11px] text-slate-400">نقل قبل المعرض أو جرد بعد المعرض</p></div>
                    </a>
                    <a href="{{ route('exhibitions.vouchers.return.create', $exhibition) }}" data-open-return-modal class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i data-lucide="undo-2" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">سند مرتجع جديد</p><p class="text-[11px] text-slate-400">للمخزون أو للمورد</p></div>
                    </a>
                    <a href="{{ route('exhibitions.vouchers.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="file-text" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">المنتجات والسندات</p><p class="text-[11px] text-slate-400">كل السندات المحفوظة وقطع المعرض</p></div>
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <a href="{{ route('exhibitions.products.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#A8B0BB]/10 text-[#7F1D2D]"><i data-lucide="list" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">عرض كل قطع المعرض</p><p class="text-[11px] text-slate-400">كل القطع بحالتها</p></div>
                    </a>
                    <a href="{{ route('exhibitions.pricing.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><i data-lucide="tags" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">تسعير جماعي</p><p class="text-[11px] text-slate-400">تعديل أسعار مجموعة قطع دفعة وحدة</p></div>
                    </a>
                </div>
            </section>

            {{-- المبيعات --}}
            <section data-report-panel="sales" class="hidden space-y-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <a href="{{ route('exhibitions.sales.create', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#A8B0BB]/10 text-[#7F1D2D]"><i data-lucide="shopping-cart" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">بيع بالمعرض</p><p class="text-[11px] text-slate-400">ترحيل فوري</p></div>
                    </a>
                    <a href="{{ route('exhibitions.sales.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="receipt" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">مبيعات المعرض</p><p class="text-[11px] text-slate-400">قائمة الفواتير</p></div>
                    </a>
                </div>

                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                            <i data-lucide="receipt" class="h-4 w-4 text-[#7F1D2D]"></i>
                            آخر المبيعات
                        </h2>
                        <a href="{{ route('exhibitions.sales.index', $exhibition) }}" class="text-xs font-bold text-[#7F1D2D] hover:underline">عرض الكل</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($recentSales as $sale)
                            <a href="{{ route('exhibition-sales.show', $sale) }}" class="flex items-center justify-between gap-2 px-5 py-3 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                                <span class="font-mono text-xs font-bold text-slate-700">{{ $sale->sale_no }}</span>
                                <span class="text-xs text-slate-500">{{ $sale->partyName() }}</span>
                                <span class="font-bold text-slate-700">{{ number_format($sale->total, 2) }}</span>
                            </a>
                        @empty
                            <p class="px-5 py-8 text-center text-xs text-slate-400">لا توجد مبيعات بعد.</p>
                        @endforelse
                    </div>
                </section>
            </section>

            {{-- المصاريف --}}
            <section data-report-panel="expenses" class="hidden space-y-5">
                <a href="{{ route('exhibitions.expenses.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md sm:w-1/2">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i data-lucide="wallet" class="h-5 w-5"></i></span>
                    <div><p class="text-sm font-bold text-slate-800">مصاريف المعرض</p><p class="text-[11px] text-slate-400">فندق، طيران، جناح...</p></div>
                </a>

                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                            <i data-lucide="wallet" class="h-4 w-4 text-[#7F1D2D]"></i>
                            آخر المصاريف
                        </h2>
                        <a href="{{ route('exhibitions.expenses.index', $exhibition) }}" class="text-xs font-bold text-[#7F1D2D] hover:underline">عرض الكل</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($recentExpenses as $expense)
                            <a href="{{ route('exhibitions.expenses.show', [$exhibition, $expense]) }}" class="flex items-center justify-between gap-2 px-5 py-3 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                                <span class="text-xs font-bold text-slate-700">{{ $expense->categoryLabel() }}</span>
                                <span class="text-xs text-slate-500">{{ $expense->expense_date->format('Y/m/d') }}</span>
                                <span class="font-bold text-slate-700">{{ number_format($expense->total(), 2) }}</span>
                            </a>
                        @empty
                            <p class="px-5 py-8 text-center text-xs text-slate-400">لا توجد مصاريف بعد.</p>
                        @endforelse
                    </div>
                </section>
            </section>

            {{-- الصندوق --}}
            <section data-report-panel="cashbox" class="hidden space-y-5">
                @if (! $cashBox)
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-8 text-center shadow-sm">
                        <span class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-400"><i data-lucide="banknote" class="h-5 w-5"></i></span>
                        <p class="text-sm font-bold text-slate-700">ما فيه صندوق نقدية مستقل لهذا المعرض</p>
                        <p class="mt-1 text-xs text-slate-400">فعّله من صفحة تعديل المعرض لتقدر تسجّل مبيعات ومصاريف نقدية بصندوق منفصل عن صناديق الشركة.</p>
                        @if (in_array($exhibition->status, ['draft', 'active'], true))
                            <a href="{{ route('exhibitions.edit', $exhibition) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                <i data-lucide="pencil" class="h-4 w-4"></i> تفعيل صندوق نقدية
                            </a>
                        @endif
                    </div>
                @else
                    <div class="flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
                        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <span>هذا رصيد <b>تشغيلي</b> محسوب مباشرة من مبيعات ومصاريف وسندات صندوق المعرض — يطابق الرصيد المحاسبي (دفتر الأستاذ) فقط بعد إقفال المعرض وترحيل قيوده.</span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm sm:col-span-2">
                            <p class="text-xs font-medium text-slate-500">الرصيد التشغيلي الحالي — {{ $cashBox->name }}</p>
                            <p class="mt-1 text-2xl font-extrabold {{ $cashBoxBalance >= 0 ? 'text-[#7F1D2D]' : 'text-red-600' }}">{{ number_format($cashBoxBalance, 2) }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">الرصيد الافتتاحي: {{ number_format($cashBox->opening_balance, 2) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <p class="text-xs font-medium text-slate-500">حالة الصندوق</p>
                            @if ($cashBox->is_active)
                                <p class="mt-1 inline-flex items-center gap-1.5 text-sm font-extrabold text-[#16856B]"><span class="h-1.5 w-1.5 rounded-full bg-[#16856B]"></span> نشط</p>
                            @else
                                <p class="mt-1 inline-flex items-center gap-1.5 text-sm font-extrabold text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> مُعطَّل (سُوّي وأُقفل)</p>
                            @endif
                        </div>
                    </div>

                    @if ($cashBox->is_active)
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <button type="button" data-open-receipt-voucher-modal class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 text-right shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="arrow-down-to-line" class="h-5 w-5"></i></span>
                                <div><p class="text-sm font-bold text-slate-800">قبض يدوي</p><p class="text-[11px] text-slate-400">تسجيل مبلغ مُستلم بصندوق المعرض</p></div>
                            </button>
                            <button type="button" data-open-payment-voucher-modal class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 text-right shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i data-lucide="arrow-up-from-line" class="h-5 w-5"></i></span>
                                <div><p class="text-sm font-bold text-slate-800">صرف يدوي</p><p class="text-[11px] text-slate-400">تسجيل مبلغ مدفوع من صندوق المعرض</p></div>
                            </button>
                        </div>
                    @endif
                @endif
            </section>

            {{-- الخطابات --}}
            <section data-report-panel="letters" class="hidden space-y-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <a href="{{ route('exhibitions.letters.create', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#A8B0BB]/10 text-[#7F1D2D]"><i data-lucide="file-plus-2" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">إنشاء خطاب جديد</p><p class="text-[11px] text-slate-400">جمارك أو مباحث — خروج أو رجوع</p></div>
                    </a>
                    <a href="{{ route('exhibitions.letters.index', $exhibition) }}" class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-[#A8B0BB]/40 hover:shadow-md">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="file-text" class="h-5 w-5"></i></span>
                        <div><p class="text-sm font-bold text-slate-800">كل الخطابات</p><p class="text-[11px] text-slate-400">عرض وطباعة السابقة</p></div>
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>
@include('exhibitions.transfer-vouchers._type-modal')
@if ($cashBox && $cashBox->is_active)
    @include('accounting.receipt-vouchers._modal', array_merge($cashBoxFormData, [
        'lockedCashAccountId' => $cashBox->id,
        'returnToExhibitionId' => $exhibition->id,
    ]))
    @include('accounting.payment-vouchers._modal', array_merge($cashBoxFormData, [
        'lockedCashAccountId' => $cashBox->id,
        'returnToExhibitionId' => $exhibition->id,
    ]))
@endif
@endsection
