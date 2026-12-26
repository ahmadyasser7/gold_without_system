@extends('layouts.app')

@section('title', 'المعارض')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibitions-list-hero", "title": "المعارض", "description": "إدارة معارض الشركة، القطع المنقولة إليها، ومبيعاتها. من هنا تصل لكل المعارض التي أُنشئت."},
    {"id": "exhibitions-list-toolbar", "title": "بحث وفلترة", "description": "ابحث عن معرض بالاسم أو الكود، أو فلتر القائمة حسب حالته: إعداد، نشط، مُقفل، أو مؤرشف."}
]
</script>
@endpush
@php
    $statusMeta = [
        'draft' => ['label' => 'إعداد', 'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-100', 'dot' => 'bg-amber-400'],
        'active' => ['label' => 'نشط', 'badge' => 'bg-emerald-50 text-[#16856B] ring-1 ring-emerald-100', 'dot' => 'bg-emerald-400'],
        'closed' => ['label' => 'مُقفل', 'badge' => 'bg-slate-100 text-slate-500 ring-1 ring-slate-200', 'dot' => 'bg-slate-400'],
        'archived' => ['label' => 'مؤرشف', 'badge' => 'bg-slate-100 text-slate-400 ring-1 ring-slate-200', 'dot' => 'bg-slate-300'],
    ];
    $filterTabs = [
        'all' => 'الكل',
        'draft' => 'إعداد',
        'active' => 'نشط',
        'closed' => 'مُقفل',
        'archived' => 'مؤرشف',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="exhibitions-list-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="building-2" class="h-4 w-4"></i>
                    إدارة المعارض
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">المعارض</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">إدارة معارض الشركة، القطع المنقولة، والمبيعات.</p>
                <p class="mt-3 text-xs font-semibold text-white/55">
                    {{ $counts['all'] }} {{ $counts['all'] === 1 ? 'معرض مسجّل' : 'معارض مسجّلة' }}
                    @if ($counts['active'] > 0)
                        · {{ $counts['active'] }} {{ $counts['active'] === 1 ? 'معرض نشط الآن' : 'معارض نشطة الآن' }}
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('exhibitions.create') }}" class="group inline-flex items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    معرض جديد
                </a>
            </div>
        </div>
    </section>

    @if ($exhibitions->isNotEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm" data-onboarding-id="exhibitions-list-toolbar">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative w-full lg:max-w-xs">
                    <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="exhibitionSearch" type="text" placeholder="ابحث بالاسم أو الكود..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-9 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <div class="flex flex-wrap items-center gap-1.5" id="statusFilters" role="tablist" aria-label="فلترة حسب الحالة">
                    @foreach ($filterTabs as $key => $label)
                        <button type="button" data-status-filter="{{ $key }}" role="tab" aria-selected="{{ $key === 'all' ? 'true' : 'false' }}"
                            class="status-filter-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $key === 'all' ? 'bg-[#7F1D2D] text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $label }}
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $key === 'all' ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">{{ $counts[$key] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>

        <div id="exhibitionsGrid" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($exhibitions as $exhibition)
                @php $meta = $statusMeta[$exhibition->status]; @endphp
                <a href="{{ route('exhibitions.show', $exhibition) }}"
                   data-exhibition-card
                   data-status="{{ $exhibition->status }}"
                   data-search="{{ mb_strtolower($exhibition->name.' '.$exhibition->code) }}"
                   class="exhibition-card group flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-[#A8B0BB]/50 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/15">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                <i data-lucide="building-2" class="h-5 w-5"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-slate-800">{{ $exhibition->name }}</h3>
                                <p class="mt-0.5 flex items-center gap-1 font-mono text-[11px] text-slate-400">
                                    <i data-lucide="hash" class="h-3 w-3"></i>{{ $exhibition->code }}
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $meta['badge'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $meta['dot'] }}"></span>{{ $meta['label'] }}
                        </span>
                    </div>
                    <div class="space-y-1.5 text-xs text-slate-500">
                        @if ($exhibition->city)
                            <p class="flex items-center gap-1.5 truncate">
                                <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0 text-slate-400"></i>
                                <span class="truncate">{{ $exhibition->city }}{{ $exhibition->location ? ' — '.$exhibition->location : '' }}</span>
                            </p>
                        @endif
                        <p class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5 shrink-0 text-slate-400"></i>
                            {{ $exhibition->start_date->format('Y/m/d') }} – {{ $exhibition->end_date->format('Y/m/d') }}
                        </p>
                    </div>
                    <div class="mt-1 flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="text-[11px] font-semibold text-slate-400">{{ $exhibition->relativeStatusLabel() }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-[#7F1D2D] transition group-hover:gap-1.5">
                            التفاصيل <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

        <section id="exhibitionsEmptyState" class="hidden flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="search-x" class="h-7 w-7"></i>
            </div>
            <h2 class="mt-5 text-sm font-bold text-slate-700">لا توجد نتائج مطابقة</h2>
            <p class="mt-1.5 max-w-sm text-xs leading-5 text-slate-400">جرّب كلمة بحث مختلفة أو أعد ضبط الفلاتر.</p>
            <button type="button" id="resetExhibitionFilters" class="mt-5 inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                إعادة ضبط الفلاتر
            </button>
        </section>
    @else
        <section class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm" data-onboarding-id="exhibitions-list-toolbar">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="building-2" class="h-7 w-7"></i>
            </div>
            <h2 class="mt-5 text-sm font-bold text-slate-700">لا توجد معارض مسجّلة بعد</h2>
            <p class="mt-1.5 max-w-sm text-xs leading-5 text-slate-400">ابدأ بإنشاء أول معرض من زر "معرض جديد" أعلى الصفحة.</p>
            <a href="{{ route('exhibitions.create') }}" class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-[#14213D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#101B32]">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                معرض جديد
            </a>
        </section>
    @endif
</div>

<script>
(function () {
    var grid = document.getElementById('exhibitionsGrid');
    if (!grid) return;

    var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-exhibition-card]'));
    var searchInput = document.getElementById('exhibitionSearch');
    var filterButtons = Array.prototype.slice.call(document.querySelectorAll('[data-status-filter]'));
    var emptyState = document.getElementById('exhibitionsEmptyState');
    var resetBtn = document.getElementById('resetExhibitionFilters');
    var state = { search: '', status: 'all' };

    function setActiveButton(activeKey) {
        filterButtons.forEach(function (btn) {
            var isActive = btn.getAttribute('data-status-filter') === activeKey;
            btn.classList.toggle('bg-[#7F1D2D]', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('shadow-sm', isActive);
            btn.classList.toggle('border', !isActive);
            btn.classList.toggle('border-slate-200', !isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-600', !isActive);

            var countBadge = btn.querySelector('span');
            if (countBadge) {
                countBadge.classList.toggle('bg-white/20', isActive);
                countBadge.classList.toggle('bg-slate-100', !isActive);
                countBadge.classList.toggle('text-slate-500', !isActive);
            }
        });
    }

    function applyFilters() {
        var query = state.search.trim().toLowerCase();
        var visibleCount = 0;

        cards.forEach(function (card) {
            var matchesStatus = state.status === 'all' || card.getAttribute('data-status') === state.status;
            var matchesSearch = !query || card.getAttribute('data-search').indexOf(query) > -1;
            var visible = matchesStatus && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) visibleCount++;
        });

        grid.classList.toggle('hidden', visibleCount === 0);
        emptyState.classList.toggle('hidden', visibleCount !== 0);
        emptyState.classList.toggle('flex', visibleCount === 0);
    }

    searchInput.addEventListener('input', function (e) {
        state.search = e.target.value;
        applyFilters();
    });

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.status = btn.getAttribute('data-status-filter');
            setActiveButton(state.status);
            applyFilters();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            state.search = '';
            state.status = 'all';
            searchInput.value = '';
            setActiveButton('all');
            applyFilters();
        });
    }
})();
</script>
@endsection
