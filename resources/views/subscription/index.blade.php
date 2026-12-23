@extends('layouts.app')

@section('title', 'الاشتراك')

@section('content')
<div class="mx-auto max-w-lg space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                حساب النظام
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الاشتراك</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">بيانات اشتراك الشركة بالنظام وتاريخ انتهائه.</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-col items-center gap-4 px-6 py-8 text-center">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#7F1D2D] to-[#082F1A] text-[#D1D6DD] shadow-sm">
                <i data-lucide="gem" class="h-7 w-7"></i>
            </span>

            <div>
                <p class="text-xs font-medium text-slate-500">اسم الشركة</p>
                <p class="mt-1 text-xl font-extrabold text-slate-800">{{ $companyName }}</p>
            </div>

            <div class="w-full border-t border-slate-100"></div>

            <div>
                <p class="text-xs font-medium text-slate-500">تاريخ انتهاء الاشتراك</p>
                <p class="mt-1 text-xl font-extrabold {{ $expired ? 'text-red-600' : 'text-slate-800' }}">
                    {{ $expiresAt ? $expiresAt->translatedFormat('d F Y') : 'غير محدد' }}
                </p>
            </div>

            @if ($expiresAt)
                <span class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold {{ $expired ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-[#16856B]' }}">
                    <i data-lucide="{{ $expired ? 'circle-alert' : 'circle-check-big' }}" class="h-4 w-4"></i>
                    @if ($expired)
                        منتهي منذ {{ abs($daysRemaining) }} يوم
                    @else
                        ساري — يتبقى {{ $daysRemaining }} يوم
                    @endif
                </span>

                @if ($expired)
                    <p class="max-w-sm text-xs leading-5 text-slate-400">النظام حاليًا بوضع القراءة فقط. يرجى التواصل لتجديد الاشتراك لاستعادة كامل الصلاحيات.</p>
                @endif
            @else
                <span class="inline-flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-bold text-slate-500">
                    <i data-lucide="info" class="h-4 w-4"></i>
                    لم يُحدَّد تاريخ انتهاء
                </span>
            @endif
        </div>
    </section>
</div>
@endsection
