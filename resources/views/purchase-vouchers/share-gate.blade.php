{{--
    بوابة رابط المشاركة العام: لا تعرض أي بيانات من السند إطلاقًا — اسم الشركة وشعارها فقط —
    حتى يُدخَل رمز المشاركة الصحيح. صفحة مستقلة لا تحمّل app.js، فلا data-lucide هنا (SVG خام فقط).
    المتغيرات: $setting, $token, $pinLockedSeconds.
--}}
@php
    $companyName = $setting->company_name ?: config('app.name');
    $locked = ($pinLockedSeconds ?? 0) > 0;
    $lockedMinutes = $locked ? max(1, (int) ceil($pinLockedSeconds / 60)) : 0;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $companyName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>body { font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif; }</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F7F8FA] px-4 py-10 text-slate-800">
    <main class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center text-center">
            @if ($setting->company_logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" alt="{{ $companyName }}" class="mb-3 h-16 w-16 rounded-xl object-contain">
            @endif
            <p class="text-lg font-extrabold text-slate-900">{{ $companyName }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 flex flex-col items-center text-center">
                <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <h1 class="text-base font-extrabold text-slate-800">هذا المستند محمي برمز</h1>
                <p class="mt-1 text-xs leading-6 text-slate-500">أدخل رمز المشاركة المكوّن من 6 أرقام الذي استلمته من المحل لعرض المستند.</p>
            </div>

            @if (session('pin_error'))
                <p class="mb-3 rounded-xl bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700" role="alert">{{ session('pin_error') }}</p>
            @endif

            @if ($locked)
                <p class="mb-3 rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-800" role="alert">
                    تم تجاوز عدد المحاولات المسموح بها. حاول بعد {{ $lockedMinutes }} دقيقة.
                </p>
            @endif

            <form method="POST" action="{{ route('shared.purchase-vouchers.unlock', $token) }}">
                @csrf
                <label for="pv_pin" class="mb-1.5 block text-xs font-bold text-slate-700">رمز المشاركة</label>
                <input type="text" id="pv_pin" name="pin" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]*" required autofocus
                    dir="ltr" @disabled($locked)
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-center font-mono text-2xl tracking-[0.4em] text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 disabled:opacity-50"
                    placeholder="••••••">
                <button type="submit" @disabled($locked)
                    class="mt-4 w-full rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 disabled:opacity-50">
                    عرض المستند
                </button>
            </form>
        </div>

        <p class="mt-4 text-center text-[11px] leading-6 text-slate-400">لا تشارك هذا الرابط أو الرمز مع أحد.</p>
    </main>
</body>
</html>
