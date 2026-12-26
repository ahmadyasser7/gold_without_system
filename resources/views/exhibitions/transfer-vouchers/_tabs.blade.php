@php
    $tabClass = fn (bool $active) => 'inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold transition '.($active ? 'bg-[#7F1D2D] text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100');
@endphp
<div class="inline-flex gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1" data-onboarding-id="exhibition-vouchers-tabs">
    <a href="{{ route('exhibitions.vouchers.index', $exhibition) }}" class="{{ $tabClass(request()->routeIs('exhibitions.vouchers.index')) }}">
        <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
        السندات
    </a>
    <a href="{{ route('exhibitions.products.index', $exhibition) }}" class="{{ $tabClass(request()->routeIs('exhibitions.products.index')) }}">
        <i data-lucide="gem" class="h-3.5 w-3.5"></i>
        المنتجات
    </a>
</div>
