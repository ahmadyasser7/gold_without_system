<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ $backRoute }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-4 w-4"></i>
        </a>
        <h1 class="text-lg font-extrabold text-slate-800">{{ $title }}</h1>
    </div>
    @isset($badge)
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold {{ $badge['class'] }}">
            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
            {{ $badge['label'] }}
        </span>
    @endisset
</div>
