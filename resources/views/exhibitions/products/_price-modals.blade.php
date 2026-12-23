@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp

{{-- مودال مشترك لتعديل سعر قطعة واحدة — يُعبَّأ ديناميكيًا من بيانات الزر المضغوط بالجدول
     (كل بيانات القطعة محمّلة أصلًا بالصفحة، فلا حاجة لطلب شبكة إضافي لمجرد فتح المودال). --}}
<dialog id="priceEditModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <form id="priceEditForm" method="POST" class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="pencil" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">تعديل سعر القطعة</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        <span data-price-edit-code class="font-mono font-bold text-[#7F1D2D]"></span>
                        <span data-price-edit-name></span>
                    </p>
                </div>
            </div>
            <button type="button" data-close-price-edit-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5">
            <div class="mb-4 flex items-center justify-between rounded-xl bg-slate-50/70 px-4 py-2.5 text-xs text-slate-500">
                <span>السعر الحالي</span>
                <span data-price-edit-current class="font-mono font-bold text-slate-800"></span>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">السعر الجديد</label>
                    <input type="number" step="0.01" min="0" name="new_price" required data-price-edit-new-price class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة المُصرّح بها @include('partials._help-tip', ['text' => 'القيمة اللي تُذكر عن القطعة في خطابات الجمارك والمباحث عند إخراجها للمعرض. تختلف عن سعر البيع، ولا تدخل في فواتير البيع ولا في المحاسبة.'])</label>
                    <select name="declared_value_mode" id="priceEditDeclaredMode" class="{{ $field }}">
                        <option value="keep">تبقى كما هي</option>
                        <option value="match_price">= السعر الجديد</option>
                        <option value="percent_of_price">نسبة % من السعر الجديد</option>
                    </select>
                </div>

                <div id="priceEditDeclaredPercentField" class="hidden">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">النسبة %</label>
                    <input type="number" step="0.01" min="0" max="100" name="declared_value_percent" class="{{ $field }}">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">سبب التعديل (اختياري)</label>
                    <textarea name="reason" rows="2" maxlength="255" placeholder="مثال: تعديل حسب سعر السوق اليوم" class="{{ $field }} resize-none"></textarea>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4">
            <button type="button" data-close-price-edit-modal class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                <i data-lucide="check" class="h-4 w-4"></i>
                حفظ السعر
            </button>
        </div>
    </form>
</dialog>

{{-- مودال مشترك لعرض سجل تعديلات سعر قطعة — يُحمَّل محتواه بfetch عند الفتح (partial
     exhibitions.products._price-log-list) عشان يعكس آخر حالة فعلية للسجل والتراجع دائمًا. --}}
<dialog id="priceLogModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex max-h-[calc(100vh-3rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="history" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">سجل تعديلات السعر</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        <span data-price-log-code class="font-mono font-bold text-[#7F1D2D]"></span>
                        <span data-price-log-name></span>
                    </p>
                </div>
            </div>
            <button type="button" data-close-price-log-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5" data-price-log-content>
            <p class="px-4 py-8 text-center text-xs text-slate-400">جارٍ التحميل...</p>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ===== مودال تعديل السعر =====
    var editModal = document.getElementById('priceEditModal');
    var editForm = document.getElementById('priceEditForm');
    var declaredMode = document.getElementById('priceEditDeclaredMode');
    var declaredPercentField = document.getElementById('priceEditDeclaredPercentField');

    if (editModal && editForm) {
        function openEditModal(btn) {
            editForm.action = btn.dataset.updateUrl;
            editForm.querySelector('[data-price-edit-new-price]').value = btn.dataset.currentPrice || '';
            editForm.querySelector('[name="reason"]').value = '';
            declaredMode.value = 'keep';
            declaredPercentField.classList.add('hidden');
            editForm.querySelector('[name="declared_value_percent"]').value = '';

            editModal.querySelector('[data-price-edit-code]').textContent = btn.dataset.productCode || '';
            editModal.querySelector('[data-price-edit-name]').textContent = btn.dataset.productName ? ' — ' + btn.dataset.productName : '';
            editModal.querySelector('[data-price-edit-current]').textContent = Number(btn.dataset.currentPrice || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            if (!editModal.open) editModal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeEditModal() {
            editModal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-price-edit]').forEach(function (btn) {
            btn.addEventListener('click', function () { openEditModal(btn); });
        });

        editModal.querySelectorAll('[data-close-price-edit-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeEditModal);
        });

        editModal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        editModal.addEventListener('click', function (event) {
            if (event.target === editModal) closeEditModal();
        });

        declaredMode.addEventListener('change', function () {
            declaredPercentField.classList.toggle('hidden', declaredMode.value !== 'percent_of_price');
        });
    }

    // ===== مودال سجل التعديلات =====
    var logModal = document.getElementById('priceLogModal');
    var logContent = logModal ? logModal.querySelector('[data-price-log-content]') : null;

    if (logModal && logContent) {
        function openLogModal(btn) {
            logModal.querySelector('[data-price-log-code]').textContent = btn.dataset.productCode || '';
            logModal.querySelector('[data-price-log-name]').textContent = btn.dataset.productName ? ' — ' + btn.dataset.productName : '';
            logContent.innerHTML = '<p class="px-4 py-8 text-center text-xs text-slate-400">جارٍ التحميل...</p>';

            if (!logModal.open) logModal.showModal();
            document.body.classList.add('overflow-hidden');

            fetch(btn.dataset.logsUrl, { headers: { Accept: 'text/html' } })
                .then(function (res) {
                    if (!res.ok) throw new Error('server');
                    return res.text();
                })
                .then(function (html) {
                    logContent.innerHTML = html;
                    if (window.lucide) window.lucide.createIcons();
                })
                .catch(function () {
                    logContent.innerHTML = '<p class="px-4 py-8 text-center text-xs text-red-500">تعذّر تحميل السجل، حاول مرة أخرى.</p>';
                });
        }

        function closeLogModal() {
            logModal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-price-log]').forEach(function (btn) {
            btn.addEventListener('click', function () { openLogModal(btn); });
        });

        logModal.querySelectorAll('[data-close-price-log-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeLogModal);
        });

        logModal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        logModal.addEventListener('click', function (event) {
            if (event.target === logModal) closeLogModal();
        });
    }
});
</script>
