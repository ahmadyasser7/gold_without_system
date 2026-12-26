<dialog id="quickItemSearchModal"
    class="customer-dialog m-auto mt-24 w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3">
        <i data-lucide="search" class="h-5 w-5 shrink-0 text-slate-400"></i>
        <input type="text" id="quickItemSearchInput" autocomplete="off" placeholder="ابحث بكود القطعة أو الاسم أو الرقم الإضافي..."
            class="min-w-0 flex-1 border-0 bg-transparent text-sm text-slate-800 outline-none placeholder:text-slate-400">
        <kbd class="hidden shrink-0 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 sm:inline-block">Esc</kbd>
        <button type="button" data-close-quick-search aria-label="إغلاق" class="shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>

    <div class="flex items-center gap-1.5 overflow-x-auto border-b border-slate-100 px-3 py-2" data-qs-tabs>
        <button type="button" data-qs-tab="items" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white shadow-sm transition">
            <i data-lucide="gem" class="h-3.5 w-3.5"></i> قطع
        </button>
        <button type="button" data-qs-tab="customers" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="contact" class="h-3.5 w-3.5"></i> عملاء
        </button>
        <button type="button" data-qs-tab="suppliers" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="truck" class="h-3.5 w-3.5"></i> موردون
        </button>
        <button type="button" data-qs-tab="sales-invoices" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="receipt" class="h-3.5 w-3.5"></i> فواتير بيع
        </button>
        <button type="button" data-qs-tab="purchase-invoices" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="shopping-cart" class="h-3.5 w-3.5"></i> فواتير شراء
        </button>
        <button type="button" data-qs-tab="exhibitions" class="qs-tab-btn inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="building-2" class="h-3.5 w-3.5"></i> معارض
        </button>
    </div>

    <div id="quickItemSearchVariantRow" class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/60 px-4 py-2">
        <i data-lucide="sliders-horizontal" class="h-3.5 w-3.5 shrink-0 text-slate-400"></i>
        <label for="quickItemSearchVariantSelect" class="shrink-0 text-[11px] font-semibold text-slate-400">البحث حسب:</label>
        <select id="quickItemSearchVariantSelect"
            class="min-w-0 flex-1 truncate border-0 bg-transparent text-xs font-semibold text-slate-600 outline-none">
            <option value="">بحث عام (الكود، الاسم، وزن الذهب، المورد أو العميل...)</option>
        </select>
    </div>

    <div id="quickItemSearchResults" class="max-h-[60vh] overflow-y-auto p-2">
        <p class="px-3 py-8 text-center text-xs text-slate-400">اكتب حرفين على الأقل للبحث</p>
    </div>

    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-4 py-2 text-[10px] font-semibold text-slate-400">
        <span>فتح سريع بأي وقت: <kbd class="rounded border border-slate-200 bg-white px-1 py-0.5">/</kbd></span>
        <span>Enter لفتح أول نتيجة</span>
    </div>
</dialog>

<template id="quickItemSearchRowTemplate">
    <div class="quick-search-row group flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-[#7F1D2D]/[0.05]" data-quick-search-row>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100" data-row-image-wrap>
            <img data-row-image class="hidden h-full w-full object-cover">
            <i data-lucide="gem" data-row-placeholder class="h-4 w-4 text-slate-400"></i>
        </span>
        <a href="#" data-row-link class="min-w-0 flex-1">
            <p class="truncate text-sm font-bold text-slate-800" data-row-name></p>
            <p class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-400">
                <span class="font-mono font-semibold text-[#7F1D2D]" data-row-code></span>
                <span data-row-meta></span>
            </p>
        </a>
        <div class="flex shrink-0 items-center gap-1 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100">
            <button type="button" data-row-copy title="نسخ كود القطعة"
                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-[#7F1D2D]">
                <i data-lucide="copy" class="h-4 w-4"></i>
            </button>
            <a data-row-view title="عرض تفاصيل القطعة" href="#"
                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white hover:text-[#7F1D2D]">
                <i data-lucide="eye" class="h-4 w-4"></i>
            </a>
        </div>
    </div>
</template>

<template id="quickSearchThinRowTemplate">
    <div class="quick-search-row group flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-[#7F1D2D]/[0.05]" data-quick-search-row>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400" data-row-icon-wrap>
            <i data-lucide="gem" data-row-icon class="h-4 w-4"></i>
        </span>
        <a href="#" data-row-link class="min-w-0 flex-1">
            <p class="truncate text-sm font-bold text-slate-800" data-row-name></p>
            <p class="mt-0.5 font-mono text-[11px] font-semibold text-[#7F1D2D]" data-row-code></p>
        </a>
        <a data-row-view title="فتح" href="#"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 opacity-0 transition hover:bg-white hover:text-[#7F1D2D] group-hover:opacity-100 group-focus-within:opacity-100">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
    </div>
</template>
