@php
    $editPayeeType = old('payee_type', $editingVoucher->payee_type ?? 'supplier');
    $isPostedPaymentEdit = $editingVoucher?->status === 'posted';
@endphp
<dialog id="paymentVoucherEditModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($editingVoucher) data-open-on-load @endif>
    <form method="POST" action="{{ $editingVoucher ? route('accounting.payment-vouchers.update', $editingVoucher) : '#' }}" class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        @method('PUT')
        <input type="hidden" name="_edit_payment_voucher_id" value="{{ $editingVoucher?->id }}">

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#14532D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#14532D] text-[#A8B0BB]"><i data-lucide="pencil" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">تعديل سند الصرف{{ $editingVoucher ? ' '.$editingVoucher->voucher_no : '' }}</h2>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $isPostedPaymentEdit ? 'سيتم تحديث القيد المحاسبي المرتبط تلقائيًا' : 'تعديل بيانات السند قبل الترحيل' }}</p>
                </div>
            </div>
            <button type="button" data-close-payment-voucher-edit-modal aria-label="إغلاق" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            @if ($isPostedPaymentEdit)
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-800">هذا السند مُرحّل. حفظ التعديل سيغيّر السند وقيده المحاسبي معًا، ويُسجل سبب التصحيح.</div>
            @endif
            @if ($editingVoucher && app(\App\Services\PaymentVoucherDueService::class)->hasLinkedItems($editingVoucher))
                <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-6 text-sky-800" data-testid="linked-edit-notice">هذا السند مرتبط بقطع مستحقة الدفع: يمكن تعديل طريقة الدفع والمرجع والملاحظات فقط. لتغيير المبلغ أو الطرف أو الصندوق أو التاريخ أرجع السند وأنشئ سندًا جديدًا.</div>
            @endif
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="cash_account_id" label="الصندوق الصارف" :selected="old('cash_account_id', $editingVoucher->cash_account_id ?? null)" :options="$cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..." />
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ السند</label>
                    <input type="date" name="voucher_date" required value="{{ old('voucher_date', $editingVoucher?->voucher_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]">
                </div>
                <x-search-select name="payee_type" id="pve-payee-type" label="نوع الطرف" :selected="$editPayeeType" :options="[['id'=>'supplier','label'=>'مورد'],['id'=>'customer','label'=>'عميل'],['id'=>'employee','label'=>'موظف'],['id'=>'other','label'=>'آخر']]" placeholder="اختر..." searchPlaceholder="ابحث..." />
                <div id="pve-customer-field" class="sm:col-span-2 {{ $editPayeeType === 'customer' ? '' : 'hidden' }}">
                    <x-search-select name="customer_id" label="العميل" :selected="old('customer_id', $editingVoucher->customer_id ?? null)" :options="$customers->map(fn ($c) => ['id'=>$c->id,'label'=>$c->name,'sublabel'=>'#'.$c->number])" placeholder="اختر عميل..." searchPlaceholder="ابحث..." />
                </div>
                <div id="pve-supplier-field" class="sm:col-span-2 {{ $editPayeeType === 'supplier' ? '' : 'hidden' }}">
                    <x-search-select name="supplier_id" label="المورد" :selected="old('supplier_id', $editingVoucher->supplier_id ?? null)" :options="$suppliers->map(fn ($s) => ['id'=>$s->id,'label'=>$s->name,'sublabel'=>'#'.$s->number])" placeholder="اختر مورد..." searchPlaceholder="ابحث..." />
                </div>
                <div id="pve-employee-field" class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2 {{ $editPayeeType === 'employee' ? '' : 'hidden' }}">
                    <x-search-select name="employee_id" label="الموظف" :selected="old('employee_id', $editingVoucher->employee_id ?? null)" :options="$employees->map(fn ($e) => ['id'=>$e->id,'label'=>$e->name])" placeholder="اختر موظف..." searchPlaceholder="ابحث..." />
                    <x-search-select name="employee_payment_type" label="نوع الدفعة" :selected="old('employee_payment_type', $editingVoucher->employee_payment_type ?? 'salary')" :options="[['id'=>'salary','label'=>'راتب'],['id'=>'advance','label'=>'سلفة'],['id'=>'custody','label'=>'عهدة'],['id'=>'expense_reimbursement','label'=>'تعويض مصروف']]" placeholder="اختر..." searchPlaceholder="ابحث..." />
                </div>
                <div id="pve-other-field" class="sm:col-span-2 {{ $editPayeeType === 'other' ? '' : 'hidden' }}">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الطرف</label>
                    <input type="text" name="payee_name" value="{{ old('payee_name', $editingVoucher->payee_name ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]">
                </div>
                <x-search-select name="counter_account_id" label="الحساب المقابل" class="sm:col-span-2" :selected="old('counter_account_id', $editingVoucher->counter_account_id ?? null)" :options="$accounts->map(fn ($a) => ['id'=>$a->id,'label'=>$a->name_ar,'sublabel'=>$a->code])" placeholder="اختر حساب..." searchPlaceholder="ابحث..." />
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required value="{{ old('amount', $editingVoucher->amount ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-bold outline-none focus:border-[#A8B0BB]">
                </div>
                <x-search-select name="method" label="طريقة الدفع" :selected="old('method', $editingVoucher->method ?? 'cash')" :options="[['id'=>'cash','label'=>'نقدي'],['id'=>'transfer','label'=>'تحويل'],['id'=>'card','label'=>'شبكة']]" placeholder="اختر..." searchPlaceholder="ابحث..." />
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">مرجع (اختياري)</label>
                    <input type="text" name="reference" value="{{ old('reference', $editingVoucher->reference ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="2" class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]">{{ old('notes', $editingVoucher->notes ?? '') }}</textarea>
                </div>
                @if ($isPostedPaymentEdit)
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">سبب تعديل السند المُرحّل</label>
                        <textarea name="correction_reason" rows="2" required minlength="10" class="w-full resize-none rounded-xl border border-amber-200 bg-amber-50/60 px-3.5 py-2.5 text-sm outline-none focus:border-amber-400" placeholder="اكتب سببًا واضحًا لا يقل عن 10 أحرف">{{ old('correction_reason') }}</textarea>
                        @error('correction_reason')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>
        </div>
        <div class="flex shrink-0 justify-end gap-3 border-t border-slate-100 px-5 py-4 sm:px-6">
            <button type="button" data-close-payment-voucher-edit-modal class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600">إلغاء</button>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#14532D] px-5 py-2.5 text-sm font-bold text-white"><i data-lucide="check" class="h-4 w-4"></i> حفظ التعديلات</button>
        </div>
    </form>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('paymentVoucherEditModal');
    if (!modal) return;
    var type = document.getElementById('pve-payee-type');
    var fields = {customer: document.getElementById('pve-customer-field'), supplier: document.getElementById('pve-supplier-field'), employee: document.getElementById('pve-employee-field'), other: document.getElementById('pve-other-field')};
    function sync() { Object.keys(fields).forEach(function (key) { fields[key].classList.toggle('hidden', key !== type.value); }); }
    type.addEventListener('change', sync); sync();
    function close() { modal.close(); document.body.classList.remove('overflow-hidden'); var url = new URL(window.location.href); url.searchParams.delete('edit'); window.history.replaceState({}, '', url); }
    document.querySelectorAll('[data-close-payment-voucher-edit-modal]').forEach(function (button) { button.addEventListener('click', close); });
    modal.addEventListener('cancel', function () { document.body.classList.remove('overflow-hidden'); });
    modal.addEventListener('click', function (event) { if (event.target === modal) close(); });
    if (modal.hasAttribute('data-open-on-load')) { modal.showModal(); document.body.classList.add('overflow-hidden'); }
});
</script>
