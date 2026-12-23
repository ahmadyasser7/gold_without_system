@php
    // ربط السند بالقطع المستحقة غير متاح بسند صندوق المعرض (يُرحَّل فورًا على صندوق مقفل).
    $pvDueEnabled = ! isset($returnToExhibitionId) && ! isset($lockedCashAccountId);
@endphp
<dialog id="paymentVoucherCreateModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($errors->any() && old('_form') === 'payment_voucher') data-open-on-load @endif>
    <form id="paymentVoucherCreateForm" method="POST" action="{{ route('accounting.payment-vouchers.store') }}"
        class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf
        <input type="hidden" name="_form" value="payment_voucher">
        @isset($returnToExhibitionId)
            <input type="hidden" name="return_to_exhibition_id" value="{{ $returnToExhibitionId }}">
        @endisset

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="arrow-up-from-line" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">سند صرف جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">تسجيل مبلغ مدفوع من أحد الصناديق</p>
                </div>
            </div>
            <button type="button" data-close-payment-voucher-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-search-select name="cash_account_id" label="الصندوق الصارف" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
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

                <x-search-select name="payee_type" id="pv-payee-type" label="نوع الطرف"
                    :selected="old('payee_type', 'supplier')"
                    :options="[
                        ['id' => 'supplier', 'label' => 'مورد'],
                        ['id' => 'customer', 'label' => 'عميل'],
                        ['id' => 'employee', 'label' => 'موظف'],
                        ['id' => 'other', 'label' => 'آخر'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />

                <div id="pv-customer-field" class="hidden sm:col-span-2">
                    <x-search-select name="customer_id" label="العميل" placeholder="اختر عميل..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('customer_id')"
                        :options="$customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name, 'sublabel' => '#'.$c->number])" />
                </div>

                <div id="pv-supplier-field" class="sm:col-span-2">
                    <x-search-select name="supplier_id" label="المورد" placeholder="اختر مورد..." searchPlaceholder="ابحث بالاسم أو الرقم..."
                        :selected="old('supplier_id')"
                        :options="$suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name, 'sublabel' => '#'.$s->number])" />
                </div>

                @if ($pvDueEnabled)
                {{-- ربط اختياري بالقطع المستحقة الدفع: يظهر الزر فقط حين يكون للعميل/المورد المختار قطع مستحقة --}}
                <div id="pv-due-box" class="hidden sm:col-span-2" data-testid="pv-due-box">
                    <button type="button" id="pv-due-open" data-testid="pv-due-open"
                        class="flex w-full items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-right transition hover:bg-amber-100 focus:outline-none focus:ring-4 focus:ring-amber-200/60">
                        <span class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><i data-lucide="gem" class="h-4 w-4"></i></span>
                            <span id="pv-due-badge" class="text-sm font-bold text-amber-900"></span>
                        </span>
                        <span class="shrink-0 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-extrabold text-white">اختيار القطع للسداد</span>
                    </button>
                    <div id="pv-due-selected" class="mt-2 hidden space-y-1.5" data-testid="pv-due-selected"></div>
                    <p id="pv-due-warn" class="mt-2 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold leading-6 text-amber-800" data-testid="pv-due-warn"></p>
                    <p id="pv-due-error" class="mt-2 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold leading-6 text-red-700" data-testid="pv-due-error"></p>
                    <p id="pv-due-hint" class="mt-2 hidden text-[11px] font-semibold leading-5 text-slate-500">السند المرتبط بقطع يُرحَّل فور الحفظ، وتُسجَّل تسوية القطع المختارة تلقائيًا (القطعة المسددة كاملًا تخرج من «القطع مستحقة الدفع»، والجزئية تبقى بالمتبقي).</p>
                    @error('due_items')
                        <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold leading-6 text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                @endif



                <div id="pv-employee-field" class="hidden grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2">
                    <x-search-select name="employee_id" label="الموظف" placeholder="اختر موظف..." searchPlaceholder="ابحث بالاسم..."
                        :selected="old('employee_id')"
                        :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])" />

                    <x-search-select name="employee_payment_type" label="نوع الدفعة"
                        :selected="old('employee_payment_type', 'salary')"
                        :options="[
                            ['id' => 'salary', 'label' => 'راتب'],
                            ['id' => 'advance', 'label' => 'سلفة'],
                            ['id' => 'custody', 'label' => 'عهدة'],
                            ['id' => 'expense_reimbursement', 'label' => 'تعويض مصروف'],
                        ]"
                        placeholder="اختر..." searchPlaceholder="ابحث..." />
                </div>

                <div id="pv-other-field" class="hidden sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الطرف</label>
                    <input type="text" name="payee_name" value="{{ old('payee_name') }}"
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
            <button type="button" data-close-payment-voucher-modal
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
        var modal = document.getElementById('paymentVoucherCreateModal');
        if (!modal) return;

        var payeeType = document.getElementById('pv-payee-type');
        var fields = {
            customer: document.getElementById('pv-customer-field'),
            supplier: document.getElementById('pv-supplier-field'),
            employee: document.getElementById('pv-employee-field'),
            other: document.getElementById('pv-other-field'),
        };

        function syncFields() {
            Object.keys(fields).forEach(function (k) { fields[k].classList.toggle('hidden', k !== payeeType.value); });
        }
        payeeType.addEventListener('change', syncFields);
        syncFields();

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-payment-voucher-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-payment-voucher-modal]').forEach(function (button) {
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

@if ($pvDueEnabled)
{{-- نافذة اختيار القطع المستحقة لسند الصرف. <dialog> أصلي بطبقة top-layer فيعلو النافذة الأم وشريط التنقل دون z-index. --}}
<dialog id="pvDueModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-3xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" data-testid="pv-due-modal">
    <div class="flex max-h-[calc(100vh-2rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-800">القطع المستحقة الدفع</h2>
                <p id="pv-due-modal-party" class="mt-0.5 text-xs text-slate-500"></p>
            </div>
            <button type="button" data-pv-due-close aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3 sm:px-5">
            <label class="mb-2 flex items-center gap-2 text-xs font-bold text-slate-600">
                <input type="checkbox" id="pv-due-all" class="h-4 w-4 rounded border-slate-300 accent-[#7F1D2D]">
                تحديد الكل بالمتبقي كاملًا
            </label>
            <div id="pv-due-list" class="space-y-2" data-testid="pv-due-list"></div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-white px-4 py-3 sm:px-5">
            <p class="text-sm font-bold text-slate-700">المجموع المختار: <span id="pv-due-modal-sum" class="tabular-nums text-[#7F1D2D]">0.00</span> ر.س</p>
            <div class="flex items-center gap-2">
                <button type="button" data-pv-due-close class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</button>
                <button type="button" id="pv-due-apply" data-testid="pv-due-apply"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="check" class="h-4 w-4"></i> إضافة للسند
                </button>
            </div>
        </div>
    </div>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('paymentVoucherCreateForm');
        var box = document.getElementById('pv-due-box');
        var picker = document.getElementById('pvDueModal');
        if (!form || !box || !picker) return;

        var lookupUrl = @json(route('accounting.payment-vouchers.due-items'));
        var amountInput = form.querySelector('[name="amount"]');
        var notesInput = form.querySelector('[name="notes"]');
        var submitBtn = form.querySelector('button[type="submit"]');
        var submitLabel = submitBtn ? submitBtn.lastChild : null;
        var defaultSubmitText = submitLabel ? submitLabel.textContent : '';

        var els = {
            badge: document.getElementById('pv-due-badge'),
            selected: document.getElementById('pv-due-selected'),
            warn: document.getElementById('pv-due-warn'),
            error: document.getElementById('pv-due-error'),
            hint: document.getElementById('pv-due-hint'),
            list: document.getElementById('pv-due-list'),
            all: document.getElementById('pv-due-all'),
            sum: document.getElementById('pv-due-modal-sum'),
            party: document.getElementById('pv-due-modal-party'),
        };

        var data = { key: null, items: [], count: 0, total: 0 };
        var selected = []; // [{item_id, amount}] بترتيب الاختيار
        var lastAutoNotes = '';
        var seq = 0;

        function fmt(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        function r2(n) { return Math.round((Number(n) || 0) * 100) / 100; }
        function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }
        function byId(id) { return data.items.find(function (i) { return String(i.item_id) === String(id); }); }

        function party() {
            var t = form.querySelector('[name="payee_type"]');
            var type = t ? t.value : '';
            if (type !== 'customer' && type !== 'supplier') return null;
            var f = form.querySelector('[name="' + type + '_id"]');
            var id = f ? f.value : '';
            return id ? { type: type, id: id } : null;
        }

        function sumSelected() { return r2(selected.reduce(function (s, x) { return s + (Number(x.amount) || 0); }, 0)); }

        function itemRef(i) {
            if (i.sale_no) return ' (بيع ' + i.sale_no + ')';
            if (i.voucher_no) return ' (سند عرض ' + i.voucher_no + ')';
            return '';
        }

        function autoNotes() {
            if (!notesInput) return;
            var rows = selected.map(function (s) { var i = byId(s.item_id); return i ? i.code + itemRef(i) : null; }).filter(Boolean);
            var text = rows.length ? 'سداد مستحق ' + (rows.length > 1 ? 'القطع ' : 'القطعة ') + rows.join('، ') : '';
            var cur = notesInput.value.trim();
            if (cur === '' || cur === lastAutoNotes) { notesInput.value = text; }
            lastAutoNotes = text;
        }

        function validateAmount() {
            var s = sumSelected();
            var v = r2(amountInput ? amountInput.value : 0);
            els.warn.classList.add('hidden');
            els.error.classList.add('hidden');
            if (!selected.length) return true;
            if (v < s - 0.004) {
                els.error.textContent = 'مبلغ السند (' + fmt(v) + ') أقل من مجموع القطع المختارة (' + fmt(s) + ') — ارفع المبلغ أو خفّض مبالغ القطع.';
                els.error.classList.remove('hidden');
                return false;
            }
            if (v > s + 0.004) {
                els.warn.textContent = 'المبلغ أكبر من مجموع القطع المختارة — الباقي ' + fmt(v - s) + ' ر.س يبقى دفعة عامة على حساب الطرف.';
                els.warn.classList.remove('hidden');
            }
            return true;
        }

        function renderSelected(syncAmount) {
            els.selected.replaceChildren();
            els.selected.classList.toggle('hidden', !selected.length);
            els.hint.classList.toggle('hidden', !selected.length);
            selected.forEach(function (s, idx) {
                var i = byId(s.item_id);
                if (!i) return;
                var row = el('div', 'flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2');
                row.dataset.testid = 'pv-due-chip';
                var info = el('div', 'min-w-0 flex-1');
                info.appendChild(el('p', 'truncate text-xs font-bold text-slate-800', i.code + (i.name ? ' — ' + i.name : '')));
                info.appendChild(el('p', 'text-[11px] text-slate-400', itemRef(i).replace(/[()]/g, '').trim() + ' · المتبقي ' + fmt(i.due)));
                var hid = el('input'); hid.type = 'hidden'; hid.name = 'due_items[' + idx + '][item_id]'; hid.value = i.item_id;
                var amt = el('input', 'w-28 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-sm font-bold tabular-nums text-slate-700 outline-none focus:border-[#A8B0BB]');
                amt.type = 'number'; amt.step = '0.01'; amt.min = '0.01'; amt.max = i.due; amt.name = 'due_items[' + idx + '][amount]'; amt.value = s.amount;
                amt.setAttribute('aria-label', 'المبلغ المسدد للقطعة ' + i.code);
                amt.addEventListener('input', function () {
                    var n = r2(amt.value);
                    if (n > i.due) { n = i.due; amt.value = n; }
                    s.amount = n;
                    if (amountInput) amountInput.value = sumSelected() || '';
                    validateAmount();
                });
                var rm = el('button', 'inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600');
                rm.type = 'button'; rm.setAttribute('aria-label', 'إزالة القطعة'); rm.innerHTML = '<i data-lucide="x" class="h-4 w-4"></i>';
                rm.addEventListener('click', function () { selected.splice(idx, 1); changed(true); });
                row.append(info, hid, amt, el('span', 'text-[10px] font-semibold text-slate-400', 'ر.س'), rm);
                els.selected.appendChild(row);
            });
            if (window.lucide && window.lucide.createIcons) { try { window.lucide.createIcons(); } catch (e) {} }
            if (syncAmount && amountInput) amountInput.value = selected.length ? sumSelected() : '';
            if (submitLabel) submitLabel.textContent = selected.length ? ' حفظ وترحيل' : defaultSubmitText;
            validateAmount();
        }

        function changed(syncAmount) { autoNotes(); renderSelected(syncAmount); }

        function clearSelection() {
            if (selected.length && notesInput && notesInput.value.trim() === lastAutoNotes) notesInput.value = '';
            selected = []; lastAutoNotes = '';
            renderSelected(false);
        }

        function showBox() {
            var p = party();
            var ok = p && data.count > 0;
            box.classList.toggle('hidden', !ok);
            if (ok) {
                els.badge.textContent = 'لدى هذا ' + (p.type === 'customer' ? 'العميل' : 'المورد') + ' ' + data.count + ' قطعة مستحقة (إجمالي ' + fmt(data.total) + ' ر.س)';
            }
        }

        var token = 0;
        function lookup(restoreFrom) {
            var p = party();
            var key = p ? p.type + ':' + p.id : null;
            if (key !== data.key) { clearSelection(); }
            data = { key: key, items: [], count: 0, total: 0 };
            showBox();
            if (!p) return;
            var mine = ++token;
            fetch(lookupUrl + '?party_type=' + encodeURIComponent(p.type) + '&party_id=' + encodeURIComponent(p.id), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin',
            }).then(function (r) { return r.ok ? r.json() : null; }).then(function (json) {
                if (mine !== token || !json) return;
                data = { key: key, items: json.items || [], count: json.count || 0, total: json.total || 0 };
                showBox();
                if (restoreFrom && restoreFrom.length) {
                    selected = restoreFrom.filter(function (x) { return byId(x.item_id); }).map(function (x) { return { item_id: x.item_id, amount: r2(x.amount) }; });
                    renderSelected(false); // لا نبدّل المبلغ المُدخل عند الاسترجاع بعد فشل التحقق
                }
            }).catch(function () {});
        }

        // ───── نافذة الاختيار ─────
        function buildPicker() {
            els.list.replaceChildren();
            var p = party();
            els.party.textContent = (p && p.type === 'customer' ? 'العميل' : 'المورد') + ' — ' + data.count + ' قطعة مستحقة، إجمالي ' + fmt(data.total) + ' ر.س';
            data.items.forEach(function (i) {
                var cur = selected.find(function (s) { return String(s.item_id) === String(i.item_id); });
                var row = el('div', 'flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5');
                row.dataset.testid = 'pv-due-row';
                var cb = el('input', 'h-4 w-4 shrink-0 rounded border-slate-300 accent-[#7F1D2D]');
                cb.type = 'checkbox'; cb.checked = !!cur; cb.dataset.itemId = i.item_id;
                var info = el('div', 'min-w-0 flex-1 basis-48');
                info.appendChild(el('p', 'truncate text-sm font-bold text-slate-800', i.code + (i.name ? ' — ' + i.name : '')));
                var meta = [];
                if (i.voucher_no) meta.push('سند عرض ' + i.voucher_no);
                if (i.legacy) meta.push('قطعة قديمة' + (i.payout_no ? ' ' + i.payout_no : ''));
                if (i.sale_no) meta.push('بيع ' + i.sale_no);
                info.appendChild(el('p', 'text-[11px] text-slate-400', meta.join(' · ')));
                var badge = el('span', 'rounded-lg px-2 py-0.5 text-[11px] font-bold ' + (i.status === 'partial' ? 'bg-violet-50 text-violet-700' : 'bg-red-50 text-red-700'), i.status_label);
                var due = el('span', 'text-xs font-bold tabular-nums text-slate-600', 'المتبقي ' + fmt(i.due));
                var amt = el('input', 'w-28 rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-sm font-bold tabular-nums text-slate-700 outline-none focus:border-[#A8B0BB] disabled:opacity-40');
                amt.type = 'number'; amt.step = '0.01'; amt.min = '0.01'; amt.max = i.due; amt.value = cur ? cur.amount : i.due; amt.disabled = !cb.checked; amt.dataset.itemId = i.item_id;
                amt.setAttribute('aria-label', 'المبلغ المسدد للقطعة ' + i.code);
                cb.addEventListener('change', function () { amt.disabled = !cb.checked; pickerSum(); });
                amt.addEventListener('input', function () { if (r2(amt.value) > i.due) amt.value = i.due; pickerSum(); });
                row.append(cb, info, badge, due, amt);
                els.list.appendChild(row);
            });
            pickerSum();
        }

        function pickerRows() {
            return Array.prototype.map.call(els.list.querySelectorAll('[data-testid="pv-due-row"]'), function (row) {
                var cb = row.querySelector('input[type="checkbox"]');
                var amt = row.querySelector('input[type="number"]');
                return { cb: cb, amt: amt, item: byId(cb.dataset.itemId) };
            });
        }

        function pickerSum() {
            var s = 0;
            pickerRows().forEach(function (r) { if (r.cb.checked) s += Math.min(r2(r.amt.value), r.item.due); });
            els.sum.textContent = fmt(s);
        }

        els.all.addEventListener('change', function () {
            pickerRows().forEach(function (r) {
                r.cb.checked = els.all.checked; r.amt.disabled = !els.all.checked;
                if (els.all.checked) r.amt.value = r.item.due;
            });
            pickerSum();
        });

        document.getElementById('pv-due-open').addEventListener('click', function () {
            els.all.checked = false;
            buildPicker();
            if (!picker.open) picker.showModal();
        });
        picker.querySelectorAll('[data-pv-due-close]').forEach(function (b) { b.addEventListener('click', function () { picker.close(); }); });
        picker.addEventListener('click', function (e) { if (e.target === picker) picker.close(); });
        // ESC على النافذة الفرعية لا يجب أن يغلق نافذة السند الأم
        picker.addEventListener('cancel', function (e) { e.stopPropagation(); });

        document.getElementById('pv-due-apply').addEventListener('click', function () {
            var next = [];
            pickerRows().forEach(function (r) {
                if (!r.cb.checked) return;
                var n = Math.min(r2(r.amt.value), r.item.due);
                if (n > 0) next.push({ item_id: r.item.item_id, amount: n });
            });
            selected = next;
            changed(true);
            picker.close();
        });

        // ───── ربط بالنموذج ─────
        form.addEventListener('change', function (event) {
            var name = event.target && event.target.name;
            if (name === 'payee_type' || name === 'customer_id' || name === 'supplier_id') lookup(null);
        });
        if (amountInput) amountInput.addEventListener('input', validateAmount);
        form.addEventListener('submit', function (event) {
            if (!validateAmount()) {
                event.preventDefault();
                event.stopImmediatePropagation();
                els.error.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        }, true);

        lookup(@json(array_values(old('due_items', []))).map(function (x) { return { item_id: x.item_id, amount: x.amount }; }));
    });
</script>
@endif

@include('accounting.vouchers._counter-account-autofill', [
    'formId' => 'paymentVoucherCreateForm',
    'typeName' => 'payee_type',
    'accountMap' => [
        'customer' => $customers->filter(fn ($c) => $c->payable_accounting_account_id)->mapWithKeys(fn ($c) => [$c->id => $c->payable_accounting_account_id])->all(),
        'supplier' => $suppliers->filter(fn ($s) => $s->accounting_account_id)->mapWithKeys(fn ($s) => [$s->id => $s->accounting_account_id])->all(),
    ],
])

@include('accounting.vouchers._cash-account-autofill', ['formId' => 'paymentVoucherCreateForm'])
