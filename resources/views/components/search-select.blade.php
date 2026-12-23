@props([
    'name',
    'label',
    'options' => [],
    'selected' => null,
    'placeholder' => 'اختر...',
    'searchPlaceholder' => 'ابحث بالاسم...',
    'id' => null,
    'required' => false,
    'disabled' => false,
    'onchange' => null,
    'formId' => null,
    'hideLabel' => false,
    'inputAttributes' => [],
])

@php
    $optionList = collect($options)->map(fn ($o) => ['id' => $o['id'], 'label' => $o['label'], 'sublabel' => $o['sublabel'] ?? null])->values()->all();
    $selectedOption = collect($optionList)->first(fn ($o) => (string) $o['id'] === (string) $selected);
@endphp

<div {{ $attributes->merge(['class' => 'relative']) }} data-search-select data-options="{{ json_encode($optionList) }}" @if ($required) data-ss-required @endif>
    @unless ($hideLabel)
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $label }}</label>
    @endunless
    <input type="hidden" name="{{ $name }}" value="{{ $selected }}" data-ss-field
        {!! new \Illuminate\View\ComponentAttributeBag($inputAttributes) !!}
        @if ($id) id="{{ $id }}" @endif
        @if ($onchange) onchange="{{ $onchange }}" @endif
        @if ($formId) form="{{ $formId }}" @endif>
    <button type="button" data-ss-toggle @disabled($disabled)
        class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 disabled:cursor-not-allowed disabled:opacity-60">
        <span data-ss-display data-placeholder="{{ $placeholder }}" class="truncate {{ $selectedOption ? 'font-semibold text-slate-700' : 'text-slate-400' }}">{{ $selectedOption['label'] ?? $placeholder }}</span>
        <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400"></i>
    </button>
    <p data-ss-error class="mt-1.5 hidden text-xs font-semibold text-red-600"></p>
    {{-- inset:auto + margin:0 يلغيان الافتراضي اللي المتصفح يفرضه على [popover] (inset:0 + margin:auto —
         توسيط بمنتصف الشاشة). بدونه، ولما الصفحة RTL، أي عنصر right ضمني يبقى 0 من الافتراضي، وبوجود
         left/width محسوبين بالـJS تصير القيم الأربعة (top/right/bottom/left) متعارضة (over-constrained)،
         فيتجاهل المتصفح left عند RTL ويثبّت العنصر بحافة الشاشة اليمنى بدل تحت الحقل. --}}
    <div data-ss-dropdown popover="auto" class="m-0 overflow-hidden rounded-xl border border-slate-200 bg-white p-0 shadow-[0_16px_38px_rgba(15,23,42,.16)]" style="position: fixed; inset: auto; margin: 0;">
        <div class="border-b border-slate-100 p-2">
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                <input type="text" data-ss-search autocomplete="off" placeholder="{{ $searchPlaceholder }}"
                    class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pe-2.5 ps-8 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB]">
            </div>
        </div>
        <div data-ss-options class="max-h-52 overflow-y-auto p-1"></div>
    </div>
</div>
