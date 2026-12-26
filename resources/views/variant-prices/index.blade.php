@extends('layouts.app')

@section('title', 'أسعار المتغيرات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "variant-prices-hero", "title": "صفحة أسعار المتغيرات", "description": "حدّد سعر كل متغير (الماس، ماركيز، حجر ملون...). هذي الأسعار تُستخدم داخل حاسبة التسعير بطريقة \"حسب الوزن والمتغيرات\" عند إدخال قطع فواتير الشراء وسندات العرض."},
    {"id": "variant-prices-summary", "title": "نسبة اكتمال التسعير", "description": "تابع عدد المتغيرات المسعّرة من إجمالي المتغيرات المعرّفة. المتغير بدون سعر يُستبعد تلقائيًا من حاسبة التسعير حتى تحدّد له قيمة."},
    {"id": "variant-prices-table", "title": "جدول الأسعار", "description": "عدّل سعر كل متغير مباشرة بحقل الإدخال بجانبه، ثم اضغط \"حفظ الأسعار\" لتطبيق كل التعديلات دفعة واحدة."}
]
</script>
@endpush
@php
    $percent = $summary['total'] > 0 ? round(($summary['priced'] / $summary['total']) * 100) : 0;
@endphp
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="variant-prices-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="coins" class="h-4 w-4"></i>
                إدارة المشتريات
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">أسعار المتغيرات</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">تُستخدم هذي الأسعار في حاسبة التسعير (طريقة "حسب الوزن والمتغيرات") عند إدخال قطع فواتير الشراء وسندات العرض.</p>
        </div>
    </section>


    <form method="POST" action="{{ route('variant-prices.update') }}" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <aside class="lg:col-span-1" data-onboarding-id="variant-prices-summary">
            <div class="lg:sticky lg:top-24 lg:space-y-4">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                            <i data-lucide="sliders-horizontal" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <p class="text-xs font-medium text-slate-500">إجمالي المتغيرات المعرّفة</p>
                            <p class="mt-0.5 text-2xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <div class="mb-1.5 flex items-center justify-between text-xs font-bold text-slate-600">
                            <span>مكتمل التسعير</span>
                            <span class="text-[#7F1D2D]">{{ $summary['priced'] }} / {{ $summary['total'] }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-l from-[#7F1D2D] to-[#A8B0BB]" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>

                    <p class="mt-4 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400">
                        <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                        المتغير بدون سعر يُستبعد تلقائيًا من حاسبة التسعير حتى تحدّد له قيمة.
                    </p>
                </div>

                @if ($definitions->isNotEmpty())
                    <button type="submit" class="mt-4 hidden w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 lg:flex">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ الأسعار
                    </button>
                @endif
            </div>
        </aside>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="variant-prices-table">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">جدول الأسعار</h2>
                <p class="mt-0.5 text-[11px] text-slate-400">عدّل السعر مباشرة بأي سطر واضغط حفظ</p>
            </div>

            @if ($definitions->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($definitions as $def)
                        @php $hasPrice = isset($prices[$def->id]) && $prices[$def->id] !== null; @endphp
                        <div class="flex flex-wrap items-center gap-3 px-5 py-3.5 transition hover:bg-[#A8B0BB]/[0.035] sm:flex-nowrap">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                <i data-lucide="diamond" class="h-[17px] w-[17px]"></i>
                            </span>

                            <div class="min-w-[110px] flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $def->name }}</p>
                                <p class="text-[11px] text-slate-400">الوحدة: {{ $def->unit ?? '—' }}</p>
                            </div>

                            @if ($hasPrice)
                                <span class="order-3 inline-flex shrink-0 items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-bold text-[#16856B] sm:order-none">
                                    <i data-lucide="check-circle" class="h-3 w-3"></i> محدّد
                                </span>
                            @else
                                <span class="order-3 inline-flex shrink-0 items-center rounded-lg bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 sm:order-none">غير محدّد</span>
                            @endif

                            <div class="relative order-2 w-full shrink-0 sm:order-none sm:w-40">
                                <input type="number" step="0.01" name="prices[{{ $def->id }}]" value="{{ $prices[$def->id] ?? '' }}" placeholder="0.00"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 pe-11 text-sm font-bold text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">ر.س</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-slate-100 px-5 py-4 lg:hidden">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ الأسعار
                    </button>
                </div>
            @else
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <i data-lucide="sliders-horizontal" class="h-7 w-7"></i>
                    </span>
                    <h3 class="mt-4 font-bold text-slate-700">لا توجد متغيرات معرّفة بعد</h3>
                    <p class="mt-1 text-xs text-slate-400">أضف تعريفات المتغيرات أولًا من صفحة "تعريفات المتغيرات".</p>
                </div>
            @endif
        </div>
    </form>
</div>
@endsection
