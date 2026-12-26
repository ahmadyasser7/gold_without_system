@extends('layouts.app')

@section('title', 'المتجر الإلكتروني')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "ecommerce-hero", "title": "المتجر الإلكتروني", "description": "حالة الربط بين النظام ومتجرك الإلكتروني — من هنا تتابع تكامل المخزون والطلبات لاحقًا."},
    {"id": "ecommerce-coming-soon", "title": "لا يوجد متجر مربوط حاليًا", "description": "هذه الصفحة تُفعَّل تلقائيًا وتعرض بيانات الربط الفعلية عند إطلاق المتجر الإلكتروني."}
]
</script>
@endpush
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="ecommerce-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="store" class="h-4 w-4"></i>
                تكامل المتجر الإلكتروني
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">المتجر الإلكتروني</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">حالة الربط مع المتجر الإلكتروني.</p>
        </div>
    </section>

    <section class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white px-6 py-20 text-center shadow-sm" data-onboarding-id="ecommerce-coming-soon">
        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#A8B0BB]/10">
            <i data-lucide="clock" class="h-8 w-8 text-[#8D96A3]"></i>
        </div>
        <h2 class="mt-5 text-xl font-bold text-slate-800">قريباً</h2>
        <p class="mt-2 max-w-md text-sm leading-6 text-slate-500">لا يوجد متجر إلكتروني مربوط حالياً. هذه الصفحة ستُفعَّل عند إطلاق المتجر.</p>
    </section>
</div>
@endsection
