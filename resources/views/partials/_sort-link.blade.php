@php
    $isActive = request('sort') === $col;
    $currentDir = $isActive && request('direction') === 'asc' ? 'asc' : ($isActive ? 'desc' : null);
    $nextDir = $isActive && $currentDir === 'asc' ? 'desc' : 'asc';
    $query = array_merge(request()->except(['sort', 'direction', 'page']), ['sort' => $col, 'direction' => $nextDir]);
    $url = request()->url().'?'.http_build_query($query);
    $icon = $isActive ? ($currentDir === 'asc' ? 'arrow-up' : 'arrow-down') : 'chevrons-up-down';
@endphp
<a href="{{ $url }}" class="inline-flex items-center gap-1 transition hover:text-slate-700 {{ $isActive ? 'text-[#7F1D2D]' : '' }}">
    {{ $label }}
    <i data-lucide="{{ $icon }}" class="h-3 w-3 {{ $isActive ? '' : 'text-slate-300' }}"></i>
</a>
