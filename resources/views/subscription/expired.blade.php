@extends('layouts.guest')

@section('title', 'انتهى الاشتراك')

@section('content')
<div class="w-full max-w-md">
    <div class="mb-6 flex flex-col items-center text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
            <i data-lucide="gem" class="h-6 w-6"></i>
        </span>
        <h1 class="mt-3 text-xl font-extrabold text-[#7F1D2D]">{{ $companyName }}</h1>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-8 text-center shadow-sm sm:px-8">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 text-red-600">
            <i data-lucide="lock" class="h-7 w-7"></i>
        </span>

        <h2 class="mt-5 text-2xl font-extrabold text-slate-800">انتهى الاشتراك</h2>
        <p class="mt-2 text-sm leading-7 text-slate-500">
            انتهت صلاحية اشتراك النظام، وتم إيقاف الوصول إليه مؤقتًا. بياناتك محفوظة بالكامل وستعود متاحة فور تجديد الاشتراك.
        </p>

        <div class="mt-6 rounded-xl bg-slate-50 px-4 py-3">
            <p class="text-xs font-medium text-slate-500">تاريخ انتهاء الاشتراك</p>
            <p class="mt-1 text-lg font-extrabold text-red-600">{{ $expiresAt->translatedFormat('d F Y') }}</p>
        </div>

        @if($contactPhone)
            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $contactPhone) }}" target="_blank" rel="noopener"
               class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#5B1520]">
                <i data-lucide="message-circle" class="h-4 w-4"></i>
                تواصل معنا لتجديد الاشتراك
            </a>
            <p class="mt-2 text-xs text-slate-400" dir="ltr">{{ $contactPhone }}</p>
        @else
            <p class="mt-6 text-sm font-semibold text-slate-600">يرجى التواصل مع الدعم الفني لتجديد الاشتراك.</p>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="log-out" class="h-4 w-4"></i>
                تسجيل الخروج
            </button>
        </form>
    </div>
</div>
@endsection
