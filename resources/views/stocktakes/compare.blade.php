@extends('layouts.app')

@section('title', 'مقارنة الجرد')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('stocktakes.index') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div class="flex-1">
            <h1 class="text-lg font-extrabold text-slate-800">مقارنة الجرد — {{ $warehouse->name }}</h1>
            <p class="text-xs text-slate-400">
                السندات المقارنة:
                @foreach ($stocktakes as $s)
                    <span class="font-semibold text-slate-600">{{ $s->stocktake_no }}</span>{{ !$loop->last ? '، ' : '' }}
                @endforeach
            </p>
        </div>
        <button type="button" data-open-export-modal
            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="file-down" class="h-4 w-4"></i>
            تنزيل Excel
        </button>
    </div>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="clipboard-check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد السندات المقارنة</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $stocktakes->count() }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="package-check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">القطع المسجلة (فريدة)</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($foundItems->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-700">
                <i data-lucide="package-x" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">القطع غير المسجلة (مفقودة)</p>
                <p class="mt-0.5 text-xl font-extrabold text-red-700">{{ number_format($missingItems->count()) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">القطع المسجلة بالسندات المحددة</h2>
            <p class="mt-0.5 text-xs text-slate-400">{{ $foundItems->count() }} قطعة فريدة — القطع المكررة بين السندات محسوبة مرة واحدة ومُعلَّم عليها</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">الموديل / الإضافي</th>
                        <th class="px-5 py-3.5">المتغيرات</th>
                        <th class="px-5 py-3.5">العيار / الوزن</th>
                        <th class="px-5 py-3.5">التكرار</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($foundItems as $row)
                        @include('stocktakes._compare-item-row', ['item' => $row['item'], 'duplicateCount' => $row['count']])
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-xs text-slate-400">لا توجد قطع مسجلة بالسندات المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">القطع غير المسجلة (مفقودة)</h2>
            <p class="mt-0.5 text-xs text-slate-400">قطع بحالة "متوفرة بالمخزون" بمستودع {{ $warehouse->name }} ولم تُسجَّل بأي من السندات المحددة</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">الموديل / الإضافي</th>
                        <th class="px-5 py-3.5">المتغيرات</th>
                        <th class="px-5 py-3.5">العيار / الوزن</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($missingItems as $item)
                        @include('stocktakes._compare-item-row', ['item' => $item])
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-xs text-slate-400">لا توجد قطع مفقودة — كل قطع المستودع مسجلة بالسندات المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="exportColumnsModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-down" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تنزيل Excel</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر الأعمدة اللي تحتاجها بالملف</p>
            </div>
        </div>
        <button type="button" data-close-export-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('stocktakes.compare.export') }}" class="px-5 py-5 sm:px-6" data-export-form>
        @foreach ($stocktakes as $s)
            <input type="hidden" name="ids[]" value="{{ $s->id }}">
        @endforeach

        <div class="mb-3 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">الأعمدة</span>
            <button type="button" data-toggle-all-columns class="text-xs font-bold text-[#7F1D2D] hover:underline">تحديد الكل / إلغاء الكل</button>
        </div>

        <div class="max-h-72 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
            @foreach ($exportColumns as $key => $label)
                <label class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-slate-700 transition hover:bg-slate-50">
                    <input type="checkbox" name="columns[]" value="{{ $key }}" data-export-column-checkbox
                        class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]"
                        {{ in_array($key, $defaultExportColumns, true) ? 'checked' : '' }}>
                    <span>{{ $label }}</span>
                    @if ($key === 'duplicate_count')
                        <span class="text-[10px] text-slate-400">(بجدول القطع المسجلة فقط)</span>
                    @endif
                </label>
            @endforeach

            @if ($dynamicVariantColumns->isNotEmpty())
                <p class="mt-2 border-t border-slate-100 px-2.5 pt-3 text-[11px] font-bold text-slate-400">المتغيرات الديناميكية (حسب أصناف القطع بالمقارنة)</p>
                @foreach ($dynamicVariantColumns as $key => $label)
                    <label class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-slate-700 transition hover:bg-slate-50">
                        <input type="checkbox" name="columns[]" value="{{ $key }}" data-export-column-checkbox
                            class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            @endif
        </div>

        <div class="mt-4 flex items-center gap-2">
            <button type="submit" data-export-submit
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                <i data-lucide="download" class="h-4 w-4"></i>
                تنزيل
            </button>
            <button type="button" data-close-export-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('exportColumnsModal');
        if (!modal) return;

        var form = modal.querySelector('[data-export-form]');
        var checkboxes = Array.prototype.slice.call(modal.querySelectorAll('[data-export-column-checkbox]'));
        var submitBtn = modal.querySelector('[data-export-submit]');
        var toggleAllBtn = modal.querySelector('[data-toggle-all-columns]');

        function updateSubmitState() {
            submitBtn.disabled = !checkboxes.some(function (cb) { return cb.checked; });
        }

        checkboxes.forEach(function (cb) { cb.addEventListener('change', updateSubmitState); });

        toggleAllBtn.addEventListener('click', function () {
            var shouldCheck = checkboxes.some(function (cb) { return !cb.checked; });
            checkboxes.forEach(function (cb) { cb.checked = shouldCheck; });
            updateSubmitState();
        });

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-export-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        modal.querySelectorAll('[data-close-export-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });

        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        modal.addEventListener('click', function (event) {
            var rect = modal.getBoundingClientRect();
            var isBackdrop = event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom;
            if (isBackdrop) closeModal();
        });

        form.addEventListener('submit', closeModal);

        updateSubmitState();
    });
</script>
@endsection
