{{-- الإعدادات › الوحدات (الثيم العصري): تفعيل/إطفاء أقسام النظام غير الأصلية لنوع المساحة.
     نفس بيانات ومنطق نسخة الثيم الكلاسيكي (v2/settings/modules) — SettingController::modules / toggleModule، WorkspaceModules. --}}
@extends('layouts.app')

@section('title', 'الوحدات')

@section('content')
@php
    $mods = collect($modules);
    $optional = $mods->where('is_native', false)->sortByDesc(fn ($m) => $m['on'] ? 1 : 0); // المفعّلة أولًا (ترتيب ثابت داخل كل فئة)
    $native = $mods->where('is_native', true);
    $nOn = $optional->where('on', true)->count();
    $nOff = $optional->where('on', false)->count();
    $kindLabels = ['main' => 'رئيسية', 'pieces' => 'قطع', 'weight' => 'وزن', 'weight_no_stock' => 'وزن بدون مخزون'];
    $kind = $kindLabels[\App\Support\WorkspaceModules::kindOf($workspace)] ?? '';
@endphp
<div class="mx-auto max-w-[1200px] space-y-5" data-modules-page>
    {{-- الرأس --}}
    <section class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="h-1.5 bg-gradient-to-l from-[#7F1D2D] via-[#8E2032] to-[#5B1520]"></div>
        <div class="flex flex-wrap items-center justify-between gap-5 px-5 py-5 sm:px-7">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-white shadow-[0_10px_24px_rgba(127,29,45,.22)]">
                    <i data-lucide="layers" class="h-7 w-7"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-400">
                        <span>الإعدادات</span><i data-lucide="chevron-left" class="h-3.5 w-3.5"></i><span>الوحدات</span>
                    </div>
                    <h1 class="mt-0.5 text-2xl font-extrabold tracking-tight text-slate-800">وحدات النظام</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                        <span>مساحة «{{ $workspace->name }}»</span>
                        @if ($kind)<span class="rounded-full bg-[#7F1D2D]/[0.07] px-2.5 py-0.5 text-[11px] font-bold text-[#7F1D2D]">نوعها: {{ $kind }}</span>@endif
                    </p>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center" data-testid="modules-stats">
                <div class="min-w-[92px] rounded-xl border border-emerald-100 bg-emerald-50/60 px-4 py-2.5">
                    <div class="text-xl font-extrabold tabular-nums text-emerald-700">{{ $nOn }}</div>
                    <div class="mt-0.5 text-[11px] font-semibold text-emerald-700/80">مفعّلة</div>
                </div>
                <div class="min-w-[92px] rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5">
                    <div class="text-xl font-extrabold tabular-nums text-slate-700">{{ $nOff }}</div>
                    <div class="mt-0.5 text-[11px] font-semibold text-slate-500">متاحة للتفعيل</div>
                </div>
                <div class="min-w-[92px] rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] px-4 py-2.5">
                    <div class="text-xl font-extrabold tabular-nums text-[#7F1D2D]">{{ $native->count() }}</div>
                    <div class="mt-0.5 text-[11px] font-semibold text-[#7F1D2D]/80">أساسية</div>
                </div>
            </div>
        </div>
    </section>

    @error('module')
        <div class="flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror

    {{-- شريط التصفية --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap gap-1 rounded-2xl border border-slate-200/80 bg-white p-1 shadow-sm" role="tablist" aria-label="تصفية الوحدات">
            @foreach (['all' => ['الكل', $mods->count()], 'on' => ['المفعّلة', $nOn], 'off' => ['غير المفعّلة', $nOff], 'native' => ['الأساسية', $native->count()]] as $k => [$label, $count])
                <button type="button" data-mod-filter="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-bold transition {{ $k === 'all' ? 'bg-[#7F1D2D] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }}
                    <span data-mod-count class="rounded-full px-1.5 text-[11px] tabular-nums {{ $k === 'all' ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">{{ $count }}</span>
                </button>
            @endforeach
        </div>
        <label class="relative block w-full sm:w-72">
            <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="search" data-mod-search placeholder="ابحث عن وحدة..."
                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pe-3.5 ps-10 text-sm text-slate-700 shadow-sm outline-none transition focus:border-[#A8B0BB] focus:ring-4 focus:ring-[#A8B0BB]/10">
        </label>
    </div>

    <div data-testid="modules-list" class="space-y-6">
        {{-- الوحدات القابلة للتفعيل --}}
        @if ($optional->isNotEmpty())
            <section data-mod-section="optional">
                <div class="mb-3 flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-800">وحدات قابلة للتفعيل</h2>
                    <span class="text-xs text-slate-400">— فعّل ما تحتاجه، وأطفئ ما لا تستخدمه</span>
                </div>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($optional as $m)
                        @php $isExtra = ($m['native'] ?? null) === 'none'; @endphp
                        <article data-module="{{ $m['key'] }}" data-state="{{ $m['on'] ? 'on' : 'off' }}" data-search="{{ $m['label'].' '.$m['desc'] }}"
                            class="group relative flex flex-col rounded-2xl border bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md {{ $m['on'] ? 'border-[#7F1D2D]/30 ring-1 ring-[#7F1D2D]/10' : 'border-slate-200/80' }}">
                            @if ($m['on'])<span class="absolute inset-y-4 right-0 w-1 rounded-l-full bg-[#7F1D2D]"></span>@endif
                            <div class="flex items-start gap-4">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl transition {{ $m['on'] ? 'bg-[#7F1D2D] text-white shadow-[0_8px_18px_rgba(127,29,45,.2)]' : 'bg-slate-100 text-slate-500 group-hover:bg-[#7F1D2D]/[0.08] group-hover:text-[#7F1D2D]' }}">
                                    <i data-lucide="{{ $m['icon'] }}" class="h-6 w-6"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-extrabold text-slate-800">{{ $m['label'] }}</h3>
                                        @if ($isExtra)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 ring-1 ring-amber-200"><i data-lucide="sparkles" class="h-3 w-3"></i> إضافة</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-[13px] leading-6 text-slate-500">{{ $m['desc'] }}</p>
                                </div>
                                <form method="POST" action="{{ route('settings.modules.toggle', $m['key']) }}" class="shrink-0"
                                    @if ($m['on']) onsubmit="return confirm(@js('إطفاء وحدة «'.$m['label'].'»؟ تختفي صفحاتها وتبقى بياناتها.'))" @endif>
                                    @csrf
                                    <input type="hidden" name="on" value="{{ $m['on'] ? 0 : 1 }}">
                                    <button type="submit" role="switch" aria-checked="{{ $m['on'] ? 'true' : 'false' }}" title="{{ $m['on'] ? 'إطفاء' : 'تفعيل' }}"
                                        class="relative inline-flex h-7 w-12 items-center rounded-full transition focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 {{ $m['on'] ? 'bg-[#7F1D2D]' : 'bg-slate-300 hover:bg-slate-400' }}">
                                        <span class="sr-only">{{ $m['on'] ? 'إطفاء' : 'تفعيل' }} {{ $m['label'] }}</span>
                                        <span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all {{ $m['on'] ? 'left-1' : 'left-6' }}"></span>
                                    </button>
                                </form>
                            </div>

                            @if ($m['note'] || $m['needs'])
                                <div class="mt-4 space-y-2 border-t border-dashed border-slate-200 pt-3">
                                    @if ($m['note'])
                                        <p class="flex items-start gap-2 text-xs leading-5 text-slate-500"><i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400"></i><span>{{ $m['note'] }}</span></p>
                                    @endif
                                    @if ($m['needs'])
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                            <i data-lucide="link-2" class="h-3.5 w-3.5 text-slate-400"></i>
                                            <span>تُفعَّل معها:</span>
                                            @foreach ($m['needs'] as $n)
                                                <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-semibold text-slate-600">{{ $n }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="mt-auto flex items-center justify-between pt-4">
                                @if ($m['on'])
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> مفعّلة — تظهر صفحاتها بالقوائم</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-400"><span class="h-2 w-2 rounded-full bg-slate-300"></span> غير مفعّلة</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- الوحدات الأساسية --}}
        @if ($native->isNotEmpty())
            <section data-mod-section="native">
                <div class="mb-3 flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-800">الوحدات الأساسية</h2>
                    <span class="text-xs text-slate-400">— جزء من نوع مساحتك، تعمل دائمًا ولا تُطفأ</span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($native as $m)
                        <article data-module="{{ $m['key'] }}" data-state="native" data-search="{{ $m['label'].' '.$m['desc'] }}" title="{{ $m['desc'] }}"
                            class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-sm">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="{{ $m['icon'] }}" class="h-5 w-5"></i></span>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-sm font-bold text-slate-800">{{ $m['label'] }}</h3>
                                <p class="truncate text-[11px] text-slate-400">{{ $m['desc'] }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600"><i data-lucide="lock" class="h-3 w-3"></i> أساسية</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <div data-mod-empty hidden class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="search-x" class="h-6 w-6"></i></span>
            <p class="mt-3 text-sm font-bold text-slate-600">لا توجد وحدات مطابقة</p>
        </div>
    </div>

    <div class="flex items-start gap-3 rounded-2xl border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.03] px-5 py-4 text-xs leading-6 text-slate-600">
        <i data-lucide="shield-check" class="mt-0.5 h-4 w-4 shrink-0 text-[#7F1D2D]"></i>
        <p>إطفاء وحدة <b>يخفي صفحاتها وقوائمها فقط ولا يحذف بياناتها</b>، وتعود كما هي عند إعادة التفعيل. تفعيل وحدة يفعّل معها ما تحتاجه تلقائيًا ويتأكد من وجود حساباتها في شجرة الحسابات.</p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var page = document.querySelector('[data-modules-page]');
        if (!page) return;
        var cards = [].slice.call(page.querySelectorAll('[data-module]'));
        var buttons = [].slice.call(page.querySelectorAll('[data-mod-filter]'));
        var search = page.querySelector('[data-mod-search]');
        var empty = page.querySelector('[data-mod-empty]');
        var filter = 'all';
        var on = 'bg-[#7F1D2D] text-white shadow-sm'.split(' '), off = 'text-slate-600 hover:bg-slate-50'.split(' ');

        function apply() {
            var q = (search.value || '').trim().toLowerCase(), shown = 0;
            cards.forEach(function (c) {
                var okF = filter === 'all' || c.dataset.state === filter;
                var okQ = !q || (c.dataset.search || '').toLowerCase().indexOf(q) !== -1;
                c.hidden = !(okF && okQ);
                if (!c.hidden) shown++;
            });
            page.querySelectorAll('[data-mod-section]').forEach(function (s) {
                s.hidden = !s.querySelector('[data-module]:not([hidden])');
            });
            empty.hidden = shown > 0;
        }
        buttons.forEach(function (b) {
            b.addEventListener('click', function () {
                filter = b.dataset.modFilter;
                buttons.forEach(function (x) {
                    var active = x === b;
                    x.setAttribute('aria-pressed', active ? 'true' : 'false');
                    on.forEach(function (c) { x.classList.toggle(c, active); });
                    off.forEach(function (c) { x.classList.toggle(c, !active); });
                    var cnt = x.querySelector('[data-mod-count]');
                    cnt.classList.toggle('bg-white/20', active);
                    cnt.classList.toggle('bg-slate-100', !active);
                    cnt.classList.toggle('text-slate-500', !active);
                });
                apply();
            });
        });
        search.addEventListener('input', apply);
    });
</script>
@endsection
