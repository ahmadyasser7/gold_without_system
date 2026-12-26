@php
    $modalId = 'quickAddPartyModal-'.$fieldKey;
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    // النافذة نفسها تخدم العميل والمورد — الحقول متطابقة بالخادم (CustomerController/SupplierController::validated)
    // والفرق الوحيد أن جوال المورد اختياري. نوع الطرف يُقرأ وقت الفتح من تاب الحقل، لا وقت العرض.
    $quickAddTypes = $quickAddTypes ?? ['customer'];
@endphp

<dialog id="{{ $modalId }}" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    {{-- عنصر div وليس form: هذا الجزء يُضمَّن دائمًا داخل نموذج الصفحة الأساسي (فاتورة/سند)، وHTML لا يسمح بتداخل عنصري form --}}
    <div data-quick-add-party-form data-field-key="{{ $fieldKey }}"
        data-customer-url="{{ route('customers.store') }}" data-supplier-url="{{ route('suppliers.store') }}">
        <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="user-plus" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800" data-quick-add-title>عميل جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400" data-quick-add-subtitle>أضف بيانات العميل وسيتم اختياره تلقائيًا بعد الحفظ</p>
                </div>
            </div>
            <button type="button" data-close-quick-add-party aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="max-h-[calc(100vh-14rem)] overflow-y-auto px-5 py-5 sm:px-6">
            <div data-quick-add-general-error class="mb-4 hidden rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"></div>

            <div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700"><span data-quick-add-name-label>اسم العميل</span> <span class="text-red-500">*</span></label>
                    <input type="text" autofocus placeholder="مثال: مؤسسة الرؤية للذهب" class="{{ $field }}" data-field="name">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="name"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">رقم الجوال <span class="text-red-500" data-quick-add-phone-required>*</span></label>
                    <div class="relative">
                        <i data-lucide="phone" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" inputmode="tel" dir="ltr" placeholder="05xxxxxxxx" class="{{ $field }} pe-10" data-field="phone">
                    </div>
                    <p class="mt-1 hidden text-xs text-red-600" data-error="phone"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">البريد الإلكتروني</label>
                    <div class="relative">
                        <i data-lucide="mail" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="email" dir="ltr" placeholder="name@example.com" class="{{ $field }} pe-10" data-field="email">
                    </div>
                    <p class="mt-1 hidden text-xs text-red-600" data-error="email"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">السجل التجاري</label>
                    <input type="text" inputmode="numeric" placeholder="رقم السجل التجاري" class="{{ $field }}" data-field="commercial_register">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="commercial_register"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">الرقم الضريبي</label>
                    <input type="text" inputmode="numeric" placeholder="الرقم الضريبي" class="{{ $field }}" data-field="tax_number">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="tax_number"></p>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">العنوان</label>
                    <input type="text" placeholder="المدينة، الحي، الشارع" class="{{ $field }}" data-field="address">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="address"></p>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">ملاحظات</label>
                    <textarea rows="2" placeholder="أي معلومات إضافية عن الطرف..." class="{{ $field }} resize-none" data-field="notes"></textarea>
                    <p class="mt-1 hidden text-xs text-red-600" data-error="notes"></p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-quick-add-party
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="button" data-quick-add-submit
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20 disabled:cursor-not-allowed disabled:opacity-60">
                <i data-lucide="check" class="h-4 w-4"></i>
                <span data-quick-add-submit-label>حفظ العميل</span>
            </button>
        </div>
    </div>
</dialog>

<script>
(function () {
    var modal = document.getElementById('{{ $modalId }}');
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';

    var form = modal.querySelector('[data-quick-add-party-form]');
    var fieldKey = form.dataset.fieldKey;
    var submitBtn = form.querySelector('[data-quick-add-submit]');
    var generalError = form.querySelector('[data-quick-add-general-error]');
    var partyType = 'customer';

    var COPY = {
        customer: {
            url: form.dataset.customerUrl,
            title: 'عميل جديد',
            subtitle: 'أضف بيانات العميل وسيتم اختياره تلقائيًا بعد الحفظ',
            nameLabel: 'اسم العميل',
            submit: 'حفظ العميل',
            error: 'حدث خطأ أثناء حفظ العميل.',
            phoneRequired: true,
        },
        supplier: {
            url: form.dataset.supplierUrl,
            title: 'مورد جديد',
            subtitle: 'أضف بيانات المورد وسيتم اختياره تلقائيًا بعد الحفظ',
            nameLabel: 'اسم المورد',
            submit: 'حفظ المورد',
            error: 'حدث خطأ أثناء حفظ المورد.',
            phoneRequired: false,
        },
    };

    function copy() {
        return COPY[partyType] || COPY.customer;
    }

    // نوع الطرف يُقرأ من حقل النوع المخفي وقت كل فتح — هو مصدر الحقيقة نفسه اللي يُرسل
    // مع النموذج، فتبديل التاب ينعكس على النافذة بلا أي مزامنة إضافية.
    function syncType() {
        var typeHidden = document.getElementById(fieldKey + '_type');
        partyType = typeHidden && typeHidden.value === 'supplier' ? 'supplier' : 'customer';

        var text = copy();
        form.querySelector('[data-quick-add-title]').textContent = text.title;
        form.querySelector('[data-quick-add-subtitle]').textContent = text.subtitle;
        form.querySelector('[data-quick-add-name-label]').textContent = text.nameLabel;
        form.querySelector('[data-quick-add-submit-label]').textContent = text.submit;
        form.querySelector('[data-quick-add-phone-required]').classList.toggle('hidden', !text.phoneRequired);
    }

    function resetFields() {
        form.querySelectorAll('[data-field]').forEach(function (el) {
            el.value = '';
        });
    }

    function openModal() {
        resetFields();
        clearErrors();
        syncType();
        if (!modal.open) modal.showModal();
        document.body.classList.add('overflow-hidden');
        window.setTimeout(function () {
            var nameInput = form.querySelector('[data-field="name"]');
            if (nameInput) nameInput.focus();
        }, 50);
    }

    function closeModal() {
        modal.close();
        document.body.classList.remove('overflow-hidden');
    }

    function clearErrors() {
        generalError.classList.add('hidden');
        generalError.textContent = '';
        form.querySelectorAll('[data-error]').forEach(function (el) {
            el.classList.add('hidden');
            el.textContent = '';
        });
        form.querySelectorAll('[data-field]').forEach(function (el) {
            el.classList.remove('border-red-300', 'bg-red-50/50');
        });
    }

    function showErrors(errors) {
        clearErrors();
        Object.keys(errors).forEach(function (key) {
            var input = form.querySelector('[data-field="' + key + '"]');
            var errorEl = form.querySelector('[data-error="' + key + '"]');
            if (input) input.classList.add('border-red-300', 'bg-red-50/50');
            if (errorEl) {
                errorEl.textContent = errors[key][0];
                errorEl.classList.remove('hidden');
            }
        });
    }

    document.querySelectorAll('[data-open-quick-add-party="' + fieldKey + '"]').forEach(function (button) {
        button.addEventListener('click', openModal);
    });

    modal.querySelectorAll('[data-close-quick-add-party]').forEach(function (button) {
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

    function submitForm() {
        clearErrors();
        submitBtn.disabled = true;

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var formData = new FormData();
        form.querySelectorAll('[data-field]').forEach(function (el) {
            formData.append(el.dataset.field, el.value);
        });

        fetch(copy().url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '',
            },
            body: formData,
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { status: response.status, data: data };
                });
            })
            .then(function (result) {
                if (result.status === 201) {
                    var root = document.querySelector('.party-search-root[data-field-key="' + fieldKey + '"]');
                    if (root && root.selectPartyExternally) {
                        root.selectPartyExternally(result.data);
                    }
                    closeModal();
                    return;
                }

                if (result.status === 422 && result.data.errors) {
                    showErrors(result.data.errors);
                    return;
                }

                generalError.textContent = result.data.message || copy().error;
                generalError.classList.remove('hidden');
            })
            .catch(function () {
                generalError.textContent = 'تعذّر الاتصال بالخادم، حاول مرة أخرى.';
                generalError.classList.remove('hidden');
            })
            .finally(function () {
                submitBtn.disabled = false;
            });
    }

    submitBtn.addEventListener('click', submitForm);

    // Enter لا يحفظ النافذة عمدًا (حارس Enter العام في app.js)؛ الحفظ بزر «حفظ» فقط.
})();
</script>
