@php($copiesSellPrice = $target === 'card_price')
<div class="price-mini-calc flex flex-wrap items-center gap-1" data-price-target="{{ $target }}" data-mode="{{ $copiesSellPrice ? 'copy_sell' : 'multiply' }}" data-base="cost">
    <div class="inline-flex overflow-hidden rounded-md border border-slate-200 bg-white text-[10px] font-extrabold text-slate-500">
        <button type="button" class="calc-mode-btn px-1.5 py-0.5 {{ $copiesSellPrice ? '' : 'bg-[#14532D] text-[#CDD3DA]' }}" data-mode="multiply" title="ضرب">×</button>
        <button type="button" class="calc-mode-btn px-1.5 py-0.5" data-mode="percent" title="نسبة">%</button>
        @if ($copiesSellPrice)
            <button type="button" class="calc-mode-btn bg-[#14532D] px-1.5 py-0.5 text-[#CDD3DA]" data-mode="copy_sell" title="نسخ سعر البيع ومزامنته">=بيع</button>
        @endif
    </div>
    <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" class="calc-value-input w-11 rounded-md border border-slate-200 bg-white px-1 py-0.5 text-left text-[10px] tabular-nums text-slate-700 outline-none focus:border-[#A8B0BB]" placeholder="0" data-calc-value>
    <div class="calc-base-group inline-flex overflow-hidden rounded-md border border-slate-200 bg-white text-[10px] font-extrabold text-slate-500">
        <button type="button" class="calc-base-btn bg-[#14532D] px-1.5 py-0.5 text-[#CDD3DA]" data-base="cost" title="التكلفة الأساسية فقط">أساسي</button>
        <button type="button" class="calc-base-btn px-1.5 py-0.5" data-base="total_cost" title="التكلفة الأساسية + الإضافية">شامل</button>
    </div>
</div>
