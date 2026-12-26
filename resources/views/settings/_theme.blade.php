{{-- قسم «الثيم» (اختيار شخصي لكل مستخدم يُحفظ في حسابه): العصري = التصميم القديم (الافتراضي)، الكلاسيكي = التصميم الجديد.
     نموذج مستقل عن حفظ إعدادات الشركة (AccountThemeController). --}}
@php $currentTheme = auth()->user()?->usesClassicTheme() ? 'classic' : 'modern'; @endphp
<form method="POST" action="{{ route('account.theme') }}" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
    @csrf
    @method('PUT')
    <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i></span>
        الثيم
    </h2>
    <p class="mb-4 text-xs text-slate-500">اختيار شخصي لك وحدك، ويتبعك في كل مساحات العمل.</p>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach (\App\Models\Account::THEMES as $key => $label)
            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 transition has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D]/[0.04] border-slate-200 hover:bg-slate-50">
                <input type="radio" name="theme" value="{{ $key }}" class="h-4 w-4 accent-[#7F1D2D]" @checked($currentTheme === $key)>
                <span>
                    <span class="block text-sm font-bold text-slate-800">{{ $label }}</span>
                    <span class="block text-xs text-slate-500">{{ $key === 'modern' ? 'التصميم الحالي للنظام (الافتراضي)' : 'التصميم الجديد بنمط النوافذ' }}</span>
                </span>
            </label>
        @endforeach
    </div>

    <div class="mt-4 flex justify-end">
        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
            <i data-lucide="check" class="h-4 w-4"></i>
            تطبيق الثيم
        </button>
    </div>
</form>
