@extends('layouts.app')

@section('title', 'تنفيذ الجرد')

@section('content')
<div class="mx-auto max-w-[1200px] space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('stocktakes.index') }}"
            class="print:hidden flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div class="flex-1">
            <h1 class="text-lg font-extrabold text-slate-800">{{ $stocktake->stocktake_no }} — {{ $stocktake->warehouse->name }}</h1>
            <p class="text-xs text-slate-400">التاريخ: {{ $stocktake->stocktake_date->format('Y-m-d') }}</p>
        </div>
        @if ($stocktake->status === 'draft')
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700">مسودة</span>
        @elseif ($stocktake->status === 'posted')
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-[#16856B]">مُرحّل</span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-500">ملغى</span>
        @endif
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm print:hidden">
        <div class="min-w-[200px] flex-1">
            <label class="mb-1 block text-xs font-semibold text-slate-600">بحث</label>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="كود / اسم / موديل / رقم إضافي"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm outline-none focus:border-[#A8B0BB] focus:bg-white">
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">التصنيف</label>
            <select name="category_id" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">الكل</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">العيار</label>
            <select name="karat" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">الكل</option>
                @foreach ($karats as $k)
                    <option value="{{ $k }}" @selected((string) $filters['karat'] === (string) $k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white hover:bg-[#681825]">
            <i data-lucide="filter" class="h-4 w-4"></i> تصفية
        </button>
        <a href="{{ route('stocktakes.show', $stocktake) }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-500 hover:bg-slate-50">مسح</a>
        <button type="button" data-open-print data-url="{{ route('stocktakes.print', ['stocktake' => $stocktake] + array_filter($filters)) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <i data-lucide="printer" class="h-4 w-4"></i> معاينة وطباعة
        </button>
        <a href="{{ route('stocktakes.export', ['stocktake' => $stocktake] + array_filter($filters)) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> تصدير Excel
        </a>
    </form>

    <p class="hidden text-xs text-slate-500 print:block">
        @if (array_filter($filters)) الفلاتر: {{ collect([$filters['q'] ?: null, $filters['karat'] ? 'عيار '.$filters['karat'] : null])->filter()->implode(' | ') }} — @endif
        عدد القطع: {{ $lines->count() }} من {{ $totalLines }}
    </p>

    @if ($stocktake->status === 'draft')
        <div class="print:hidden">@include('partials._stocktake-add-line-picker', [
            'stocktake' => $stocktake,
            'excludeIds' => $stocktake->lines->pluck('jewelry_item_id')->values(),
        ])</div>

        <div class="mb-4 flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <span class="text-sm font-bold text-slate-700">{{ $totalLines }} قطعة مضافة للجرد</span>
        </div>

        @include('stocktakes._lines-table', ['lines' => $lines])

        <div class="mt-4 flex items-center gap-3 print:hidden">
            <form method="POST" action="{{ route('stocktakes.post', $stocktake) }}" data-confirm="ترحيل الجرد؟">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#16856B] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#116B58]">
                    <i data-lucide="circle-check-big" class="h-4 w-4"></i>
                    ترحيل الجرد
                </button>
            </form>
            @if (current_employee_can_route('stocktakes.cancel'))
            <form method="POST" action="{{ route('stocktakes.cancel', $stocktake) }}" data-confirm="إلغاء هذا الجرد؟">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-red-600 transition hover:bg-red-50">
                    <i data-lucide="x" class="h-4 w-4"></i>
                    إلغاء الجرد
                </button>
            </form>
            @endif
        </div>
    @else
        @include('stocktakes._lines-table', ['lines' => $lines])
    @endif
</div>

<div id="print-overlay" class="fixed inset-0 z-[1300] hidden bg-slate-900/60 p-3 print:hidden">
    <div class="relative flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-2.5">
            <span class="text-sm font-bold text-slate-700">معاينة الطباعة</span>
            <button type="button" data-close-print class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" title="إغلاق"><i data-lucide="x" class="h-4 w-4"></i></button>
        </div>
        <iframe id="print-frame" class="w-full flex-1 border-0" title="معاينة الطباعة"></iframe>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('print-overlay');
    var frame = document.getElementById('print-frame');
    var btn = document.querySelector('[data-open-print]');
    if (!overlay || !btn) return;
    function close() { overlay.classList.add('hidden'); frame.removeAttribute('src'); document.body.style.overflow = ''; }
    btn.addEventListener('click', function () {
        frame.src = btn.dataset.url + (btn.dataset.url.indexOf('?') === -1 ? '?' : '&') + 'embed=1';
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    });
    overlay.querySelector('[data-close-print]').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !overlay.classList.contains('hidden')) close(); });
    window.addEventListener('message', function (e) { if (e.origin === location.origin && e.data === 'close-stocktake-print') close(); });
})();
</script>
@endsection
