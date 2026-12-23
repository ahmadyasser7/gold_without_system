@extends('layouts.guest')

@php
    $companyName = config('app.name');
@endphp

@section('title', 'تسجيل الدخول | '.$companyName)

@section('content')
<div class="w-full max-w-sm">
    <div class="mb-8 text-center">
        <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl"
            style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
            <i data-lucide="gem" class="h-6 w-6 text-[#A8B0BB]"></i>
        </span>
        <h1 class="text-xl font-extrabold leading-relaxed text-[#7F1D2D]">{{ $companyName }}</h1>
        <p class="mt-1 text-sm text-slate-500">تسجيل الدخول للوحة التحكم</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('login') }}" data-enter-submit class="space-y-4">
            @csrf

            <div>
                <label for="login" class="mb-1 block text-sm font-medium text-slate-700">رمز الموظف أو البريد الإلكتروني</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">كلمة المرور</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#A8B0BB] focus:outline-none focus:ring-1 focus:ring-[#A8B0BB]">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300">
                تذكرني
            </label>

            <button type="submit"
                class="w-full rounded-lg px-4 py-2 text-sm font-semibold text-[#A8B0BB] transition hover:opacity-90"
                style="background: linear-gradient(135deg, #7F1D2D, #5B1520);">
                دخول
            </button>
        </form>
    </div>
</div>
@endsection
