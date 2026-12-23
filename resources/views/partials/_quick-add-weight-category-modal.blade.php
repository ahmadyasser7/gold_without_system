@php
    // مودال إضافة سريعة لتصنيف "ذهب بالوزن" جديد — يُستخدم من أكثر من مكان بنفس الصفحة
    // (كل سطر شراء ذهب بالوزن بفاتورة الشراء/سند العرض، أو منتقي أسطر الذهب بفاتورة البيع)،
    // لذلك هو مودال واحد فقط بالصفحة (وليس نسخة لكل حقل زي مودال إضافة عميل سريع)، ويُفتح
    // عبر window.openWeightCategoryQuickAdd(callback) — الـcallback يستقبل بيانات التصنيف
    // الجديد بعد نجاح الحفظ ويتولى هو تحديث الحقول/القوائم المناسبة بالصفحة.
    $modalId = 'quickAddWeightCategoryModal';
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<dialog id="{{ $modalId }}" class="weight-category-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    {{-- عنصر div وليس form: يُضمَّن دائمًا داخل نموذج الصفحة الأساسي (فاتورة شراء/بيع أو سند عرض)،
         وHTML لا يسمح بتداخل عنصري form (نفس ملاحظة مودال إضافة عميل سريع). --}}
    <div data-quick-add-weight-category-form data-store-url="{{ route('categories.store') }}">
        <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="scale" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">تصنيف ذهب بالوزن جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">سيُختار هذا التصنيف تلقائيًا بعد الحفظ</p>
                </div>
            </div>
            <button type="button" data-close-quick-add-weight-category aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="px-5 py-5 sm:px-6">
            <div data-quick-add-general-error class="mb-4 hidden rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"></div>

            <div class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">اسم التصنيف <span class="text-red-500">*</span></label>
                    <input type="text" autofocus placeholder="مثال: ذهب عيار 21" class="{{ $field }}" data-field="name">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="name"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">بادئة الكود (حروف إنجليزية) <span class="text-red-500">*</span></label>
                    <input type="text" lang="en" dir="ltr" maxlength="10" placeholder="مثال: GLD21" class="{{ $field }} text-left uppercase" data-field="code_prefix">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="code_prefix"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">العيار <span class="text-red-500">*</span></label>
                    <input type="number" lang="en" dir="ltr" inputmode="numeric" min="1" max="999" placeholder="مثال: 21" class="{{ $field }} text-left tabular-nums" data-field="karat">
                    <p class="mt-1 hidden text-xs text-red-600" data-error="karat"></p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-quick-add-weight-category
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="button" data-quick-add-submit
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20 disabled:cursor-not-allowed disabled:opacity-60">
                <i data-lucide="check" class="h-4 w-4"></i>
                حفظ التصنيف
            </button>
        </div>
    </div>
</dialog>

<script>
(function () {
    var modal = document.getElementById('{{ $modalId }}');
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';

    var form = modal.querySelector('[data-quick-add-weight-category-form]');
    var storeUrl = form.dataset.storeUrl;
    var submitBtn = form.querySelector('[data-quick-add-submit]');
    var generalError = form.querySelector('[data-quick-add-general-error]');
    var pendingCallback = null;

    function resetFields() {
        form.querySelectorAll('[data-field]').forEach(function (el) {
            el.value = '';
        });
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

    function closeModal() {
        modal.close();
        document.body.classList.remove('overflow-hidden');
        pendingCallback = null;
    }

    modal.querySelectorAll('[data-close-quick-add-weight-category]').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });

    modal.addEventListener('cancel', function () {
        document.body.classList.remove('overflow-hidden');
        pendingCallback = null;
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
        formData.append('tracking_mode', 'weight_pool');

        fetch(storeUrl, {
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
                    var callback = pendingCallback;
                    closeModal();
                    if (callback) callback(result.data);
                    return;
                }

                if (result.status === 422 && result.data.errors) {
                    showErrors(result.data.errors);
                    return;
                }

                generalError.textContent = result.data.message || 'حدث خطأ أثناء حفظ التصنيف.';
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

    // نقطة الدخول العامة: أي زر "+" بجانب حقل اختيار تصنيف الذهب بالصفحة يستدعيها بدل فتح
    // المودال يدويًا، ويمرر callback يستقبل بيانات التصنيف الجديد ({id, name, karat}) بعد نجاح
    // الحفظ ليحدّث حقله (وأي حقول أخرى مشابهة بنفس الصفحة) بنفسه — المودال لا يعرف شكل تلك الحقول.
    window.openWeightCategoryQuickAdd = function (callback) {
        pendingCallback = callback || null;
        resetFields();
        clearErrors();
        if (!modal.open) modal.showModal();
        document.body.classList.add('overflow-hidden');
        window.setTimeout(function () {
            var nameInput = form.querySelector('[data-field="name"]');
            if (nameInput) nameInput.focus();
        }, 50);
    };
})();
</script>
