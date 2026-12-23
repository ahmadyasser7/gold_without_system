@php
    $editMarkerPresent = old('_edit_receipt_voucher_id');
    $editPayerType = old('payer_type', $editingVoucher->payer_type ?? 'customer');
    $isPostedReceiptEdit = $editingVoucher?->status === 'posted';
@endphp
<dialog id="receiptVoucherEditModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($editingVoucher) data-open-on-load @endif>
    <form id="receiptVoucherEditForm" method="POST" action="{{ $editingVoucher ? route('accounting.receipt-vouchers.update', $editingVoucher) : '#' }}"
        class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        @method('PUT')
        <input type="hidden" name="_edit_receipt_voucher_id" value="{{ $editingVoucher?->id }}">

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="pencil" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">تعديل سند القبض{{ $editingVoucher ? ' '.$editingVoucher->voucher_no : '' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $isPostedReceiptEdit ? 'سيتم تحديث القيد المحاسبي المرتبط تلقائيًا' : 'تعديل بيانات السند قبل الترحيل' }}</p>
                </div>
            </div>
            <button type="button" data-close-receipt-voucher-edit-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            @if ($isPostedReceiptEdit)
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-800">هذا السند مُرحّل. حفظ التعديل سيغيّر السند وقيده المحاسبي معًا، ويُسجل سبب التصحيح.</div>
            @endif
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="cash_account_id" label="الصندوق المستلم" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                    :selected="old('cash_account_id', $editingVoucher->cash_account_id ?? null)"
                    :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" />

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ السند</label>
                    <input type="date" name="voucher_date" value="{{ old('voucher_date', $editingVoucher?->voucher_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    @error('voucher_date')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-search-select name="payer_type" id="rve-payer-type" label="نوع الطرف"
                    :selected="$editPayerType"
                    :options="[
                        ['id' => 'customer', 'label' => 'عميل'],
                        ['id' => 'supplier', 'label' => 'مورد'],
                        ['id' => 'employee', 'label' => 'موظف'],
                        ['id' => 'other', 'label' => 'آخر'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />

                <div id="rve-customer-field" class="sm:col-span-2 {{ $editPayerType === 'customer' ? '' : 'hidden' }}">
                    <x-search-select name="customer_id" label="العميل" placeholder="اختر عميل..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('customer_id', $editingVoucher->customer_id ?? null)"
                        :options="$customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name, 'sublabel' => '#'.$c->number])" />
                </div>

                <div id="rve-supplier-field" class="sm:col-span-2 {{ $editPayerType === 'supplier' ? '' : 'hidden' }}">
                    <x-search-select name="supplier_id" label="المورد" placeholder="اختر مورد..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('supplier_id', $editingVoucher->supplier_id ?? null)"
                        :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'sublabel' => '#'.$s->number])" />
                </div>

                <div id="rve-employee-field" class="sm:col-span-2 {{ $editPayerType === 'employee' ? '' : 'hidden' }}">
                    <x-search-select name="employee_id" label="الموظف" placeholder="اختر موظف..." searchPlaceholder="ابحث بالاسم..."
                        :selected="old('employee_id', $editingVoucher->employee_id ?? null)"
                        :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])" />
                </div>

                <div id="rve-other-field" class="sm:col-span-2 {{ $editPayerType === 'other' ? '' : 'hidden' }}">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الطرف</label>
                    <input type="text" name="payer_name" value="{{ old('payer_name', $editingVoucher->payer_name ?? '') }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <x-search-select name="counter_account_id" label="الحساب المقابل (رقابة العميل/المورد أو حساب آخر)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                    class="sm:col-span-2"
                    :selected="old('counter_account_id', $editingVoucher->counter_account_id ?? null)"
                    :options="$accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])" />

                <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $editingVoucher->amount ?? '') }}" inputmode="decimal" placeholder="0.00"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-sm font-bold text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة الدفع</label>
                        @php $editMethod = old('method', $editingVoucher->method ?? 'cash'); @endphp
                        <x-search-select name="method" label="طريقة الدفع" :hideLabel="true"
                            :selected="$editMethod"
                            :options="[
                                ['id' => 'cash', 'label' => 'نقدي'],
                                ['id' => 'transfer', 'label' => 'تحويل'],
                                ['id' => 'card', 'label' => 'شبكة'],
                            ]"
                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">مرجع (اختياري)</label>
                        <input type="text" name="reference" value="{{ old('reference', $editingVoucher->reference ?? '') }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="2"
                        class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes', $editingVoucher->notes ?? '') }}</textarea>
                </div>

                @if ($isPostedReceiptEdit)
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">سبب تعديل السند المُرحّل</label>
                        <textarea name="correction_reason" rows="2" required minlength="10"
                            class="w-full resize-none rounded-xl border border-amber-200 bg-amber-50/60 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100"
                            placeholder="اكتب سببًا واضحًا لا يقل عن 10 أحرف">{{ old('correction_reason') }}</textarea>
                        @error('correction_reason')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-receipt-voucher-edit-modal
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20">
                <i data-lucide="check" class="h-4 w-4"></i>
                حفظ التعديلات
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('receiptVoucherEditModal');
        if (!modal) return;

        var payerType = document.getElementById('rve-payer-type');
        var fields = {
            customer: document.getElementById('rve-customer-field'),
            supplier: document.getElementById('rve-supplier-field'),
            employee: document.getElementById('rve-employee-field'),
            other: document.getElementById('rve-other-field'),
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
            var url = new URL(window.location.href);
            url.searchParams.delete('edit');
            window.history.replaceState({}, '', url);
        }

        document.querySelectorAll('[data-close-receipt-voucher-edit-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });

        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });

        if (modal.hasAttribute('data-open-on-load')) openModal();
    });
</script>
