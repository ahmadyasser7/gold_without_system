<dialog id="cashTransferCreateModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($errors->any() && old('_form') === 'cash_transfer') data-open-on-load @endif>
    <form id="cashTransferCreateForm" method="POST" action="{{ route('accounting.cash-transfers.store') }}"
        class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        <input type="hidden" name="_form" value="cash_transfer">

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="arrow-left-right" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">تحويل جديد بين الصناديق</h2>
                    <p class="mt-0.5 text-xs text-slate-400">نقل مبلغ من صندوق إلى آخر دون التأثير على الأرباح</p>
                </div>
            </div>
            <button type="button" data-close-cash-transfer-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
            <x-search-select name="from_cash_account_id" label="من صندوق" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                :selected="old('from_cash_account_id')"
                :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />

            <x-search-select name="to_cash_account_id" label="إلى صندوق" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                :selected="old('to_cash_account_id')"
                :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ التحويل</label>
                <input type="date" name="transfer_date" value="{{ old('transfer_date', now()->format('Y-m-d')) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('transfer_date')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
                <div class="relative">
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" inputmode="decimal" placeholder="0.00"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-sm font-bold text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">مرجع (اختياري)</label>
                <input type="text" name="reference" value="{{ old('reference') }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="2"
                    class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-cash-transfer-modal
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20">
                <i data-lucide="check" class="h-4 w-4"></i>
                حفظ كمسودة
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('cashTransferCreateModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-cash-transfer-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-cash-transfer-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });

        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        modal.addEventListener('click', function (event) {
            // نقارن target بدل الإحداثيات: عناصر الـpopover (قوائم البحث الذكي) تبقى أحفاد الـdialog بالـDOM
            // رغم رسمها بأعلى طبقة (top layer)، فحدث النقر عليها يصعد لهذا المستمع أيضًا — لو اعتمدنا على
            // نطاق إحداثيات الـdialog كان ينغلق المودال خطأً عند اختيار عنصر من القائمة المنسدلة.
            if (event.target === modal) closeModal();
        });

        if (modal.hasAttribute('data-open-on-load')) openModal();

        // يمنع اختيار نفس الصندوق بحقلي "من"/"إلى" — الصندوق المختار بأحدهما يختفي من قائمة الآخر،
        // بدل الاعتماد فقط على رسالة خطأ بعد الإرسال (different:from_cash_account_id بالسيرفر تبقى
        // الضمانة الأخيرة، هذا تحسين تجربة فقط).
        var fromWrap = modal.querySelector('[name="from_cash_account_id"]')?.closest('[data-search-select]');
        var toWrap = modal.querySelector('[name="to_cash_account_id"]')?.closest('[data-search-select]');
        if (fromWrap && toWrap) {
            var fromHidden = fromWrap.querySelector('[data-ss-field]');
            var toHidden = toWrap.querySelector('[data-ss-field]');

            function syncExclusions() {
                if (toWrap._setSearchSelectExcluded) toWrap._setSearchSelectExcluded(fromHidden.value ? [fromHidden.value] : []);
                if (fromWrap._setSearchSelectExcluded) fromWrap._setSearchSelectExcluded(toHidden.value ? [toHidden.value] : []);
            }

            fromHidden.addEventListener('change', syncExclusions);
            toHidden.addEventListener('change', syncExclusions);
            syncExclusions();
        }
    });
</script>
