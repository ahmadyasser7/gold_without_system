{{-- الإعدادات › الوحدات (الثيم العصري): تفعيل/إطفاء أقسام النظام غير الأصلية لنوع المساحة.
     نفس بيانات ومنطق نسخة الثيم الكلاسيكي (v2/settings/modules) — SettingController::modules / toggleModule، WorkspaceModules. --}}
@extends('layouts.app')

@section('title', 'الوحدات')

@section('content')
@php
    $mods = collect($modules);
    $nNative = $mods->where('is_native', true)->count();
    $nOn = $mods->where('is_native', false)->where('on', true)->count();
    $nOff = $mods->where('is_native', false)->where('on', false)->count();
@endphp
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="layers" class="h-4 w-4"></i>
                    إعدادات النظام
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الوحدات</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-6 text-white/65">وحدات مساحة «{{ $workspace->name }}»: فعّل ما تحتاجه من الأقسام غير المتاحة لنوع مساحتك. إطفاء وحدة يخفي صفحاتها فقط ولا يحذف بياناتها.</p>
            </div>
            <div class="flex gap-2 text-center">
                <div class="rounded-xl bg-white/10 px-4 py-2"><div class="text-lg font-extrabold tabular-nums">{{ $nOn }}</div><div class="text-[11px] text-white/65">مفعّلة</div></div>
                <div class="rounded-xl bg-white/10 px-4 py-2"><div class="text-lg font-extrabold tabular-nums">{{ $nOff }}</div><div class="text-[11px] text-white/65">غير مفعّلة</div></div>
                <div class="rounded-xl bg-white/10 px-4 py-2"><div class="text-lg font-extrabold tabular-nums">{{ $nNative }}</div><div class="text-[11px] text-white/65">أساسية</div></div>
            </div>
        </div>
    </section>

    @error('module')
        <div class="flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <h2 class="mb-1 flex items-center gap-2 text-sm font-bold text-slate-800">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="layers" class="h-4 w-4"></i></span>
            أقسام النظام
        </h2>
        <p class="mb-4 text-xs leading-6 text-slate-500">
            الوحدة «الأساسية» جزء من نوع مساحتك ولا تُطفأ. تفعيل وحدة يفعّل معها ما تحتاجه تلقائيًا (مثل «المخزون والقطع»)،
            ويتأكد من وجود الحسابات المطلوبة في شجرة الحسابات.
        </p>
        <ul class="divide-y divide-slate-100" data-testid="modules-list">
            @foreach ($modules as $m)
                <li class="flex flex-wrap items-center gap-4 py-4" data-module="{{ $m['key'] }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $m['is_native'] || $m['on'] ? 'bg-[#7F1D2D]/[0.08] text-[#7F1D2D]' : 'bg-slate-100 text-slate-400' }}">
                        <i data-lucide="{{ $m['icon'] }}" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1 basis-64">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-slate-800">{{ $m['label'] }}</span>
                            @if ($m['is_native'])
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">أساسية</span>
                            @elseif ($m['on'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">مفعّلة</span>
                            @else
                                <span class="rounded-full bg-slate-50 px-2.5 py-0.5 text-[11px] font-bold text-slate-500 ring-1 ring-slate-200">غير مفعّلة</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs leading-6 text-slate-500">{{ $m['desc'] }}</p>
                        @if ($m['note'])
                            <p class="text-[11px] leading-5 text-slate-400">{{ $m['note'] }}</p>
                        @endif
                        @if ($m['needs'])
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                <span>تحتاج:</span>
                                @foreach ($m['needs'] as $n)
                                    <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-600">{{ $n }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @unless ($m['is_native'])
                        <form method="POST" action="{{ route('settings.modules.toggle', $m['key']) }}" class="shrink-0"
                            @if ($m['on']) onsubmit="return confirm(@js('إطفاء وحدة «'.$m['label'].'»؟ تختفي صفحاتها وتبقى بياناتها.'))" @endif>
                            @csrf
                            <input type="hidden" name="on" value="{{ $m['on'] ? 0 : 1 }}">
                            @if ($m['on'])
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                                    <i data-lucide="eye-off" class="h-4 w-4"></i> إطفاء
                                </button>
                            @else
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#5B1520]">
                                    <i data-lucide="check" class="h-4 w-4"></i> تفعيل
                                </button>
                            @endif
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>
    </section>
</div>
@endsection
