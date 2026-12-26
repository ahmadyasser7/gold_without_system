{{--
    مودل خيارات إخراج تقرير المبيعات والأرباح (طباعة أو Excel).
    المُعطيات المتوقعة: $filters, $customers, $warehouses
--}}
<dialog id="salesProfitPrintModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="printer" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">خيارات إخراج تقرير المبيعات والأرباح</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر شكل التقرير، وبعدها اطبعه أو صدّره Excel</p>
            </div>
        </div>
        <button type="button" data-close-salesProfitPrintModal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('reports.sales-profit.print') }}" class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
        <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
        <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
        <input type="hidden" name="search" value="{{ $filters['search'] }}">

        <div class="space-y-1.5" data-print-mode-group>
            @foreach ([
                ['value' => 'items', 'icon' => 'receipt', 'label' => 'كل الفواتير', 'desc' => 'الوضع الحالي — كل فاتورة بتكلفتها وربحها'],
                ['value' => 'overview', 'icon' => 'layout-grid', 'label' => 'نظرة عامة', 'desc' => 'الإجماليات + جدول الحركة اليومية'],
                ['value' => 'losses', 'icon' => 'trending-down', 'label' => 'الفواتير الخاسرة فقط', 'desc' => 'الفواتير اللي صافي ربحها سالب'],
            ] as $option)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 transition has-[:checked]:border-[#A8B0BB] has-[:checked]:bg-[#A8B0BB]/[0.06]">
                    <input type="radio" name="mode" value="{{ $option['value'] }}" data-print-mode-radio
                        {{ $option['value'] === 'items' ? 'checked' : '' }}
                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                    <span class="flex items-start gap-2.5">
                        <i data-lucide="{{ $option['icon'] }}" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"></i>
                        <span>
                            <span class="block text-sm font-bold text-slate-700">{{ $option['label'] }}</span>
                            <span class="block text-xs text-slate-400">{{ $option['desc'] }}</span>
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <div data-print-mode-fields="items" class="grid grid-cols-1 gap-3 rounded-xl border border-dashed border-slate-200 p-3 sm:grid-cols-2">
            <x-search-select name="customer_id" label="العميل (اختياري)"
                :selected="$filters['customer_id']"
                :options="$customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])"
                placeholder="كل العملاء" searchPlaceholder="ابحث..." />
            <x-search-select name="source_type" label="المصدر (اختياري)"
                :selected="$filters['source_type']"
                :options="[['id' => 'direct', 'label' => 'مباشر'], ['id' => 'quotation', 'label' => 'من سند أمانة']]"
                placeholder="كل المصادر" searchPlaceholder="ابحث..." />
            <x-search-select name="warehouse_id" label="المستودع (اختياري)"
                :selected="$filters['warehouse_id']"
                :options="$warehouses->map(fn ($warehouse) => ['id' => $warehouse->id, 'label' => $warehouse->name.' ('.$warehouse->code.')'])"
                placeholder="كل المستودعات" searchPlaceholder="ابحث..." />
        </div>

        <div class="flex gap-2">
            <button type="submit" formaction="{{ route('reports.sales-profit.print') }}" formtarget="_blank"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </button>
            <button type="submit" formaction="{{ route('reports.sales-profit.export') }}"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-5 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                تصدير Excel
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('salesProfitPrintModal');
        if (!modal || modal.dataset.bound === '1') return;
        modal.dataset.bound = '1';

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-salesProfitPrintModal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-salesProfitPrintModal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        var modeFieldGroups = modal.querySelectorAll('[data-print-mode-fields]');
        function syncModeFields(mode) {
            modeFieldGroups.forEach(function (group) {
                group.classList.toggle('hidden', group.dataset.printModeFields !== mode);
            });
        }
        modal.querySelectorAll('[data-print-mode-radio]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (radio.checked) syncModeFields(radio.value);
            });
        });
    });
</script>
