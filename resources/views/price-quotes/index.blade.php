@extends('layouts.app')

@section('title', 'عروض الأسعار')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800">عروض الأسعار</h1>
            <p class="text-xs text-slate-400">ذهب بيد العميل بسعر معروض — بلا قيد محاسبي حتى تحويله لفاتورة بيع.</p>
        </div>
        <a href="{{ route('price-quotes.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="plus" class="h-4 w-4"></i> عرض سعر جديد</a>
    </div>

    <form method="GET" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm flex flex-wrap gap-3 p-4">
        <input type="search" name="search" value="{{ $search }}" placeholder="رقم العرض أو العميل أو الجوال..." class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 max-w-sm">
        <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10 max-w-[12rem]">
            <option value="all">كل الحالات</option>
            @foreach (\App\Models\PriceQuote::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#5B1520]"><i data-lucide="search" class="h-4 w-4"></i> بحث</button>
    </form>

    @php $canExportPdf = current_employee_can_route('price-quotes.pdf.export'); $canBulkDelete = current_employee_can_route('price-quotes.bulk-destroy'); $canBulk = $canExportPdf || $canBulkDelete; @endphp
    @if ($canBulk)
        <form id="quotesBulkForm" method="POST" action="{{ route('price-quotes.pdf.export') }}" data-bulk-form></form>
        @if (session('error'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ session('error') }}</div>
        @endif
        @error('pdf')
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $message }}</div>
        @enderror
        @error('ids')
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $message }}</div>
        @enderror
        <div data-bulk-bar hidden class="sticky top-[76px] z-20 xl:top-[130px] flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#7F1D2D]/20 bg-[#7F1D2D]/[0.06] px-4 py-3 shadow-sm">
            <div class="flex items-center gap-2 text-sm font-bold text-[#7F1D2D]">
                <i data-lucide="circle-check-big" class="h-4 w-4"></i>
                <span>محدد: <span data-bulk-count>0</span> عرض</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500">إجراءات سريعة:</span>
                @if ($canExportPdf)
                <button type="submit" form="quotesBulkForm" data-bulk-pdf class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#5B1520] disabled:opacity-60">
                    <i data-lucide="file-down" class="h-4 w-4"></i>
                    <span data-bulk-pdf-label>تصدير PDF</span>
                </button>
                @endif
                @if ($canBulkDelete)
                <button type="button" data-bulk-delete class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-rose-700">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    <span>حذف نهائي</span>
                </button>
                @endif
                <button type="button" data-bulk-clear class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">إلغاء التحديد</button>
            </div>
        </div>
    @endif
    @if ($canBulkDelete)
        <form id="quotesDeleteForm" method="POST" action="{{ route('price-quotes.bulk-destroy') }}">@csrf</form>
        <div data-delete-modal hidden class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="mb-3 flex items-center gap-2 text-rose-700"><i data-lucide="triangle-alert" class="h-5 w-5"></i><h2 class="text-base font-extrabold">حذف نهائي لعروض الأسعار</h2></div>
                <p class="text-sm text-slate-600">سيتم حذف <b data-delete-count>0</b> عرض نهائيًا مع مرتجعاتها وعكس قيودها المحاسبية، ولا يمكن التراجع. العروض المرتبطة بفواتير بيع قائمة تُتخطى.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" data-delete-cancel class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50">تراجع</button>
                    <button type="button" data-delete-confirm class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white hover:bg-rose-700">نعم، احذف</button>
                </div>
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    @if ($canBulk)<th class="w-10 px-4 py-3"><input type="checkbox" data-bulk-all aria-label="تحديد الكل" class="h-4 w-4 rounded border-slate-300 accent-[#7F1D2D]"></th>@endif
                    <th class="px-4 py-3">رقم العرض</th><th class="px-3 py-3">التاريخ</th><th class="px-3 py-3">العميل</th>
                    <th class="px-3 py-3">الإجمالي (ر.س)</th><th class="px-3 py-3">الوزن المعروض</th><th class="px-3 py-3">المباع</th>
                    <th class="px-3 py-3">المرتجع</th><th class="px-3 py-3">لدى العميل</th><th class="px-3 py-3">الحالة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($quotes as $quote)
                    @php $p = $progress[$quote->id]; @endphp
                    <tr class="hover:bg-[#A8B0BB]/[0.035]">
                        @if ($canBulk)<td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $quote->id }}" @if ($canExportPdf) form="quotesBulkForm" @endif data-bulk-item aria-label="تحديد العرض {{ $quote->quote_no }}" class="h-4 w-4 rounded border-slate-300 accent-[#7F1D2D]"></td>@endif
                        <td class="px-4 py-3 font-bold"><a href="{{ route('price-quotes.show', $quote) }}" class="text-[#7F1D2D] hover:underline">{{ $quote->quote_no }}</a></td>
                        <td class="px-3 py-3 text-slate-600">{{ $quote->quote_date->format('Y/m/d') }}</td>
                        <td class="px-3 py-3 text-slate-700">{{ $quote->partyName() }}</td>
                        <td class="px-3 py-3 font-bold tabular-nums">{{ number_format((float) $quote->total, 2) }}</td>
                        @foreach (['quoted', 'sold', 'returned', 'remaining'] as $key)
                            <td class="px-3 py-3 tabular-nums text-slate-600">{{ number_format($p['totals'][$key], 3) }}</td>
                        @endforeach
                        <td class="px-3 py-3">@include('price-quotes._status', ['status' => $p['status']])</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $canExportPdf ? 10 : 9 }}" class="px-5 py-10 text-center text-xs text-slate-400">لا توجد عروض أسعار.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotes->links() }}
</div>

@if ($canBulk)
    <script>
        (function () {
            var form = document.getElementById('quotesBulkForm');
            var bar = document.querySelector('[data-bulk-bar]');
            if (!bar) return;
            form = form || document.createElement('form');
            var all = document.querySelector('[data-bulk-all]');
            var items = Array.prototype.slice.call(document.querySelectorAll('[data-bulk-item]'));
            var count = bar.querySelector('[data-bulk-count]');
            var button = bar.querySelector('[data-bulk-pdf]') || document.createElement('button');
            var label = bar.querySelector('[data-bulk-pdf-label]') || document.createElement('span');
            var csrf = document.createElement('input');
            csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = @json(csrf_token());
            form.appendChild(csrf);

            function refresh() {
                var checked = items.filter(function (i) { return i.checked; }).length;
                count.textContent = checked;
                bar.hidden = checked === 0;
                if (all) { all.checked = checked > 0 && checked === items.length; all.indeterminate = checked > 0 && checked < items.length; }
            }
            if (all) all.addEventListener('change', function () { items.forEach(function (i) { i.checked = all.checked; }); refresh(); });
            items.forEach(function (i) { i.addEventListener('change', refresh); });
            bar.querySelector('[data-bulk-clear]').addEventListener('click', function () { items.forEach(function (i) { i.checked = false; }); refresh(); });
            form.addEventListener('submit', function () {
                button.disabled = true; label.textContent = 'جارٍ تجهيز الملفات…';
                setTimeout(function () { button.disabled = false; label.textContent = 'تصدير PDF'; }, 20000);
            });
            var delBtn = bar.querySelector('[data-bulk-delete]');
            var modal = document.querySelector('[data-delete-modal]');
            if (delBtn && modal) {
                var delForm = document.getElementById('quotesDeleteForm');
                delBtn.addEventListener('click', function () {
                    modal.querySelector('[data-delete-count]').textContent = items.filter(function (i) { return i.checked; }).length;
                    modal.hidden = false;
                });
                modal.querySelector('[data-delete-cancel]').addEventListener('click', function () { modal.hidden = true; });
                modal.querySelector('[data-delete-confirm]').addEventListener('click', function () {
                    items.filter(function (i) { return i.checked; }).forEach(function (i) {
                        var h = document.createElement('input'); h.type = 'hidden'; h.name = 'ids[]'; h.value = i.value; delForm.appendChild(h);
                    });
                    delForm.submit();
                });
            }
            refresh();
        })();
    </script>
@endif
@endsection
