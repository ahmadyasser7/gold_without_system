<dialog id="receiptVoucherCreateModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($errors->any() && old('_form') === 'receipt_voucher') data-open-on-load @endif>
    <form id="receiptVoucherCreateForm" method="POST" action="{{ route('accounting.receipt-vouchers.store') }}"
        class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        <input type="hidden" name="_form" value="receipt_voucher">
        @isset($returnToExhibitionId)
            <input type="hidden" name="return_to_exhibition_id" value="{{ $returnToExhibitionId }}">
        @endisset

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="arrow-down-to-line" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">سند قبض جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">تسجيل مبلغ مُستلم في أحد الصناديق</p>
                </div>
            </div>
            <button type="button" data-close-receipt-voucher-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="cash_account_id" label="الصندوق المستلم" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                    :selected="old('cash_account_id', $lockedCashAccountId ?? null)"
                    :disabled="isset($lockedCashAccountId)"
                    :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ السند</label>
                    <input type="date" name="voucher_date" value="{{ old('voucher_date', now()->format('Y-m-d')) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    @error('voucher_date')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-search-select name="payer_type" id="rv-payer-type" label="نوع الطرف"
                    :selected="old('payer_type', 'customer')"
                    :options="[
                        ['id' => 'customer', 'label' => 'عميل'],
                        ['id' => 'supplier', 'label' => 'مورد'],
                        ['id' => 'employee', 'label' => 'موظف'],
                        ['id' => 'other', 'label' => 'آخر'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />

                <div id="rv-customer-field" class="sm:col-span-2">
                    <x-search-select name="customer_id" label="العميل" placeholder="اختر عميل..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('customer_id')"
                        :options="$customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name, 'sublabel' => '#'.$c->number])" />
                </div>

                <div id="rv-supplier-field" class="hidden sm:col-span-2">
                    <x-search-select name="supplier_id" label="المورد" placeholder="اختر مورد..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('supplier_id')"
                        :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'sublabel' => '#'.$s->number])" />
                </div>

                <div id="rv-employee-field" class="hidden sm:col-span-2">
                    <x-search-select name="employee_id" label="الموظف" placeholder="اختر موظف..." searchPlaceholder="ابحث بالاسم..."
                        :selected="old('employee_id')"
                        :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])" />
                </div>

                <div id="rv-other-field" class="hidden sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الطرف</label>
                    <input type="text" name="payer_name" value="{{ old('payer_name') }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <x-search-select name="counter_account_id" label="الحساب المقابل (يُحدَّد تلقائيًا عند اختيار العميل/المورد، ويمكن تغييره)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    class="sm:col-span-2"
                    :selected="old('counter_account_id')"
                    :options="$accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])" />

                <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" inputmode="decimal" placeholder="0.00"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-sm font-bold text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                        </div>
                    </div>

                    <x-search-select name="method" label="طريقة الدفع"
                        :selected="old('method', 'cash')"
                        :options="[
                            ['id' => 'cash', 'label' => 'نقدي'],
                            ['id' => 'transfer', 'label' => 'تحويل'],
                            ['id' => 'card', 'label' => 'شبكة'],
                        ]"
                        placeholder="اختر..." searchPlaceholder="ابحث..." />

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">مرجع (اختياري)</label>
                        <input type="text" name="reference" value="{{ old('reference') }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="2"
                        class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-receipt-voucher-modal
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
        var modal = document.getElementById('receiptVoucherCreateModal');
        if (!modal) return;

        var payerType = document.getElementById('rv-payer-type');
        var fields = {
            customer: document.getElementById('rv-customer-field'),
            supplier: document.getElementById('rv-supplier-field'),
            employee: document.getElementById('rv-employee-field'),
            other: document.getElementById('rv-other-field'),
        };

        function syncFields() {
            Object.keys(fields).forEach(function (k) { fields[k].classList.toggle('hidden', k !== payerType.value); });
        }
        payerType.addEventListener('change', syncFields);
        syncFields();

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-receipt-voucher-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-receipt-voucher-modal]').forEach(function (button) {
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
    });
</script>

@include('accounting.vouchers._counter-account-autofill', [
    'formId' => 'receiptVoucherCreateForm',
    'typeName' => 'payer_type',
    'accountMap' => [
        'customer' => $customers->filter(fn ($c) => $c->accounting_account_id)->mapWithKeys(fn ($c) => [$c->id => $c->accounting_account_id])->all(),
        'supplier' => $suppliers->filter(fn ($s) => $s->accounting_account_id)->mapWithKeys(fn ($s) => [$s->id => $s->accounting_account_id])->all(),
    ],
])

@include('accounting.vouchers._cash-account-autofill', ['formId' => 'receiptVoucherCreateForm'])
