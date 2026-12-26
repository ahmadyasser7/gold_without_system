@extends('layouts.app')

@section('title', 'المنتجات والسندات — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-vouchers-header", "title": "المنتجات والسندات", "description": "كل حركة قطع بالمعرض تُحفظ كسند برقم وتفاصيل. \"سند جديد\" ينشئ سند نقل (قبل المعرض) أو سند جرد (بعد المعرض)، و\"سند مرتجع جديد\" يُرجع القطع للمخزون أو للمورد (المرتجع متاح حتى بعد الإقفال)."},
    {"id": "exhibition-vouchers-tabs", "title": "السندات | المنتجات", "description": "تنقّل بين قائمة السندات وقائمة كل منتجات المعرض مع رقم السند لكل منتج."},
    {"id": "exhibition-vouchers-table", "title": "قائمة السندات", "description": "رقم السند ونوعه (نقل أو إرجاع) وتاريخه وعدد قطعه ومن أنشأه. من عمود الإجراءات افتح التفاصيل أو اطبع السند من قائمة «طباعة» (عادية أو مصورة)."}
]
</script>
@endpush
<div class="mx-auto max-w-[1300px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3" data-onboarding-id="exhibition-vouchers-header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exhibitions.show', $exhibition) }}" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">المنتجات والسندات — {{ $exhibition->name }}</h1>
                <p class="text-xs text-slate-400">نقل قبل المعرض، جرد بعد المعرض، ومرتجعات — كل حركة تُحفظ كسند برقم وتفاصيل</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('exhibitions.vouchers.return.create', $exhibition) }}" data-open-return-modal class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                سند مرتجع جديد
            </a>
            @if ($exhibition->status !== 'closed')
                <a href="{{ route('exhibitions.vouchers.transfer.create', $exhibition) }}" data-open-voucher-modal class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    سند جديد
                </a>
            @endif
            <div data-print-menu>
                <button type="button" data-print-menu-btn
                    @unless ($family) disabled title="اختر نوع السند أولًا (من الشرائح تحت) لتفعيل الطباعة المجمّعة" @endunless
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold transition {{ $family ? 'bg-white text-slate-600 hover:bg-slate-50' : 'cursor-not-allowed bg-slate-50 text-slate-300' }}">
                    <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                    طباعة الكل
                    <i data-lucide="chevron-down" class="h-3 w-3"></i>
                </button>
                @if ($family)
                    <div data-print-menu-body class="fixed z-[1500] hidden w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-right shadow-[0_12px_32px_rgba(15,23,42,.18)]">
                        <a href="{{ route('exhibitions.vouchers.print-all', ['exhibition' => $exhibition, 'family' => $family, 'style' => 'plain']) }}" target="_blank" data-print-option="plain" class="block px-4 py-2 text-right text-xs font-bold text-slate-700 transition hover:bg-slate-50">طباعة عادية — كل السندات</a>
                        <a href="{{ route('exhibitions.vouchers.print-all', ['exhibition' => $exhibition, 'family' => $family, 'style' => 'illustrated']) }}" target="_blank" data-print-option="illustrated" class="block px-4 py-2 text-right text-xs font-bold text-slate-700 transition hover:bg-slate-50">طباعة مصورة — كل السندات</a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('exhibitions.transfer-vouchers._tabs')

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('status') }}</div>
    @endif

    <div class="flex flex-wrap gap-2 text-xs font-bold">
        @php
            $chip = fn (bool $active) => 'rounded-full border px-3.5 py-1.5 transition '.($active ? 'border-[#7F1D2D] bg-[#7F1D2D] text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50');
            $chips = [
                [null, 'الكل', $counts->sum()],
                ['transfer', 'نقل قبل المعرض', $counts['transfer'] ?? 0],
                ['stocktake', 'جرد بعد المعرض', $counts['stocktake'] ?? 0],
                ['return', 'مرتجعات', $counts['return'] ?? 0],
            ];
        @endphp
        @foreach ($chips as [$key, $label, $total])
            <a href="{{ route('exhibitions.vouchers.index', array_filter(['exhibition' => $exhibition, 'family' => $key])) }}" class="{{ $chip($family === $key) }}">{{ $label }} <span class="opacity-70">({{ $total }})</span></a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="exhibition-vouchers-table">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم السند</th>
                        <th class="px-5 py-3.5">النوع</th>
                        <th class="px-5 py-3.5">أصل القطع</th>
                        <th class="px-5 py-3.5">التاريخ</th>
                        <th class="px-5 py-3.5">عدد القطع</th>
                        <th class="px-5 py-3.5">أنشأه</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($vouchers as $voucher)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4"><span class="font-mono text-xs font-bold text-slate-700">{{ $voucher->voucher_no }}</span></td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $voucher->isReturn() ? 'bg-amber-50 text-amber-700' : ($voucher->isStocktake() ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700') }}">{{ $voucher->typeLabel() }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $voucher->source_kind === 'external' || $voucher->origin ? $voucher->originLabel() : '—' }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $voucher->voucher_date->format('Y/m/d') }}</td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ $voucher->lines_count }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $voucher->createdBy?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('exhibitions.vouchers.show', [$exhibition, $voucher]) }}" class="text-xs font-bold text-[#7F1D2D] hover:underline">عرض التفاصيل</a>
                                    <div data-print-menu>
                                        <button type="button" data-print-menu-btn class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                                            <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                                            طباعة
                                            <i data-lucide="chevron-down" class="h-3 w-3"></i>
                                        </button>
                                        <div data-print-menu-body class="fixed z-[1500] hidden w-40 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-right shadow-[0_12px_32px_rgba(15,23,42,.18)]">
                                            <a href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher]) }}" target="_blank" class="block px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">طباعة عادية</a>
                                            <a href="{{ route('exhibitions.vouchers.print', [$exhibition, $voucher, 'style' => 'illustrated']) }}" target="_blank" class="block px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50">طباعة مصورة</a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-slate-400">لا توجد سندات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{ $vouchers->links() }}
</div>
@include('exhibitions.transfer-vouchers._type-modal')
<script>
(function () {
    function closeAll(except) {
        document.querySelectorAll('[data-print-menu-body]').forEach(function (b) { if (b !== except) b.classList.add('hidden'); });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-print-menu-btn]');
        if (!btn) { if (!e.target.closest('[data-print-menu-body]')) closeAll(null); return; }
        var body = btn.parentElement.querySelector('[data-print-menu-body]');
        var willOpen = body.classList.contains('hidden');
        closeAll(willOpen ? body : null);
        if (!willOpen) { body.classList.add('hidden'); return; }
        body.classList.remove('hidden');
        var r = btn.getBoundingClientRect();
        var w = body.offsetWidth;
        body.style.left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8) + 'px';
        body.style.top = (r.bottom + 6) + 'px';
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(null); });
    window.addEventListener('scroll', function () { closeAll(null); }, true);
})();
</script>
@endsection
