{{--
    مودل خيارات إخراج تقرير سندات العرض (طباعة أو Excel).
    المُعطيات المتوقعة: $filters, $customers, $suppliers
--}}
<dialog id="offerVouchersPrintModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="printer" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">خيارات إخراج تقرير سندات العرض</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر شكل التقرير، وبعدها اطبعه أو صدّره Excel</p>
            </div>
        </div>
        <button type="button" data-close-offerVouchersPrintModal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('reports.offer-vouchers.print') }}" class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
        <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
        <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
        <input type="hidden" name="search" value="{{ $filters['search'] }}">

        <div class="space-y-1.5" data-print-mode-group>
            @foreach ([
                ['value' => 'items', 'icon' => 'gem', 'label' => 'كل القطع', 'desc' => 'الوضع الحالي — كل قطع سندات العرض'],
                ['value' => 'overview', 'icon' => 'layout-grid', 'label' => 'نظرة عامة', 'desc' => 'الإجماليات + أرصدة كل الأطراف المفتوحة'],
                ['value' => 'unpaid', 'icon' => 'clock', 'label' => 'المستحق غير المسدد فقط', 'desc' => 'القطع المباعة ولسه ما تسدد قيمتها'],
                ['value' => 'party', 'icon' => 'users', 'label' => 'مورد أو عميل معيّن', 'desc' => 'كل قطع سندات العرض لطرف تحدده'],
                ['value' => 'all_vouchers', 'icon' => 'file-text', 'label' => 'سجل كل السندات', 'desc' => 'بغض النظر عن حالة السداد'],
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
            <x-search-select name="party_type" label="نوع الطرف (اختياري)"
                :selected="$filters['party_type']"
                :options="[['id' => 'customer', 'label' => 'عملاء'], ['id' => 'supplier', 'label' => 'موردون']]"
                placeholder="كل الأطراف" searchPlaceholder="ابحث..." />
            <x-search-select name="payout_status" label="حالة السداد (اختياري)"
                :selected="$filters['payout_status']"
                :options="[['id' => 'paid', 'label' => 'مسدد'], ['id' => 'partial', 'label' => 'مسدد جزئيًا'], ['id' => 'unpaid', 'label' => 'غير مسدد']]"
                placeholder="كل الحالات" searchPlaceholder="ابحث..." />
        </div>

        <div data-print-mode-fields="party" class="hidden space-y-3 rounded-xl border border-dashed border-slate-200 p-3">
            <div class="flex gap-2">
                <button type="button" data-party-type-btn="customer" class="party-type-btn flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-slate-600 transition">عميل</button>
                <button type="button" data-party-type-btn="supplier" class="party-type-btn flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-slate-600 transition">مورد</button>
            </div>
            <input type="hidden" name="party_type_specific" value="customer" data-party-type-field>

            <div data-party-picker="customer">
                <x-search-select name="party_id" label="اسم العميل"
                    :options="$customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])"
                    placeholder="اختر عميل..." searchPlaceholder="ابحث..." />
            </div>
            <div data-party-picker="supplier" class="hidden">
                <x-search-select name="party_id" label="اسم المورد"
                    :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name])"
                    placeholder="اختر مورد..." searchPlaceholder="ابحث..." />
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" formaction="{{ route('reports.offer-vouchers.print') }}" formtarget="_blank"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="printer" class="h-4 w-4"></i>
                طباعة
            </button>
            <button type="submit" formaction="{{ route('reports.offer-vouchers.export') }}"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-5 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                تصدير Excel
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('offerVouchersPrintModal');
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

        document.querySelectorAll('[data-open-offerVouchersPrintModal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-offerVouchersPrintModal]').forEach(function (button) {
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

        var partyTypeField = modal.querySelector('[data-party-type-field]');
        var partyButtons = modal.querySelectorAll('[data-party-type-btn]');
        function syncPartyType(type) {
            partyTypeField.value = type;
            partyButtons.forEach(function (btn) {
                var active = btn.dataset.partyTypeBtn === type;
                btn.classList.toggle('border-[#7F1D2D]', active);
                btn.classList.toggle('bg-[#7F1D2D]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-slate-600', !active);
            });
            modal.querySelectorAll('[data-party-picker]').forEach(function (picker) {
                var isActive = picker.dataset.partyPicker === type;
                picker.classList.toggle('hidden', !isActive);
                var field = picker.querySelector('[data-ss-field]');
                if (field) field.disabled = !isActive;
            });
        }
        partyButtons.forEach(function (btn) {
            btn.addEventListener('click', function () { syncPartyType(btn.dataset.partyTypeBtn); });
        });
        syncPartyType('customer');
    });
</script>
