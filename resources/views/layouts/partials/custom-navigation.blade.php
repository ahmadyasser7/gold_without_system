@php
    $visibleNavigationGroups = collect($navigationGroups)->where('effective_visible', true)->values();
    $itemIsActive = static function (array $item): bool {
        $active = request()->routeIs(...$item['active']);
        if ($active && $item['activeExclude'] !== []) {
            $active = ! request()->routeIs(...$item['activeExclude']);
        }

        return $active;
    };
    $groupIsActive = static function (array $group) use ($itemIsActive): bool {
        if ($group['route']) {
            return request()->routeIs(...$group['active']);
        }

        return collect($group['items'])->where('visible', true)->contains(fn (array $item) => $itemIsActive($item));
    };
@endphp

<nav id="mainNav" class="hidden h-[54px] items-center gap-1 overflow-x-auto px-4 md:px-7 xl:flex">
    @foreach ($visibleNavigationGroups as $group)
        @php
            $visibleItems = collect($group['items'])->where('visible', true)->values();
            $isGroupActive = $groupIsActive($group);
        @endphp

        @if ($group['route'])
            <a href="{{ route($group['route']) }}" title="{{ $group['label'] }}"
                class="tb-nav-item flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $isGroupActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#14532D]' }}">
                <i data-lucide="{{ $group['icon'] }}" class="h-[17px] w-[17px] shrink-0"></i>
                <span class="whitespace-nowrap">{{ $group['label'] }}</span>
            </a>
        @else
            <div class="tb-dropdown relative shrink-0">
                <button type="button" data-dd-toggle title="{{ $group['label'] }}"
                    class="tb-nav-item flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold {{ $isGroupActive ? 'is-active' : 'text-slate-600 hover:bg-[#A8B0BB]/10 hover:text-[#14532D]' }}">
                    <i data-lucide="{{ $group['icon'] }}" class="h-[17px] w-[17px] shrink-0"></i>
                    <span class="whitespace-nowrap">{{ $group['label'] }}</span>
                    <i data-lucide="chevron-down" class="tb-nav-arrow h-4 w-4 shrink-0"></i>
                </button>

                <div class="tb-dd-menu {{ $group['menuWidth'] }} origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 opacity-0 shadow-[0_18px_44px_rgba(0,0,0,.14)] transition invisible -translate-y-1.5">
                    @foreach ($visibleItems as $item)
                        <a href="{{ route($item['route']) }}"
                            class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ $itemIsActive($item) ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                            <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4"></i>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>

<div id="mobileNavPanel" class="mobile-nav-panel absolute inset-x-0 top-full z-[890] max-h-[calc(100vh-66px)] overflow-y-auto border-b border-slate-200 bg-white p-3 shadow-[0_18px_44px_rgba(0,0,0,.14)]">
    @foreach ($visibleNavigationGroups as $group)
        @php $visibleItems = collect($group['items'])->where('visible', true)->values(); @endphp
        @if ($group['route'])
            <a href="{{ route($group['route']) }}"
                class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs(...$group['active']) ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                <i data-lucide="{{ $group['icon'] }}" class="h-4 w-4"></i>
                {{ $group['label'] }}
            </a>
        @else
            <details class="group border-b border-slate-100 last:border-0" @if ($groupIsActive($group)) open @endif>
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl px-3 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
                    <i data-lucide="{{ $group['icon'] }}" class="h-4 w-4"></i>
                    <span class="flex-1">{{ $group['label'] }}</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180"></i>
                </summary>
                <div class="pb-2 pe-2 ps-3">
                    @foreach ($visibleItems as $item)
                        <a href="{{ route($item['route']) }}"
                            class="tb-dd-link flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm {{ $itemIsActive($item) ? 'is-active' : 'text-slate-600 hover:bg-slate-50' }}">
                            <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4"></i>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
</div>
