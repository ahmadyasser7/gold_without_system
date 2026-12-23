<dialog id="openingBalanceCreateModal"
    class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-4xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl"
    @if($errors->any() && ! $errors->has('excel_file')) data-open-on-load @endif>
    <form id="openingBalanceCreateForm" method="POST" action="{{ route('opening-balances.store') }}"
        class="flex max-h-[calc(100vh-3rem)] flex-col">
        @csrf

        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800">مستند رصيد افتتاحي جديد</h2>
                    <p class="mt-0.5 text-xs text-slate-400">أضف أرصدة العملاء أو الموردين واحفظ المستند كمسودة للمراجعة</p>
                </div>
            </div>
            <button type="button" data-close-opening-balance-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <fieldset>
                <legend class="mb-2 block text-sm font-bold text-slate-700">نوع الطرف</legend>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="customers" class="peer sr-only"
                            @checked(old('entry_type', 'customers') === 'customers')>
                        <span class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                                <i data-lucide="users" class="h-4 w-4"></i>
                            </span>
                            <span>
                                <span class="block text-sm font-extrabold text-slate-700">العملاء</span>
                                <span class="mt-0.5 block text-[10px] text-slate-400">أرصدة مدينة أو دائنة للعملاء</span>
                            </span>
                        </span>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="suppliers" class="peer sr-only"
                            @checked(old('entry_type') === 'suppliers')>
                        <span class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700">
                                <i data-lucide="truck" class="h-4 w-4"></i>
                            </span>
                            <span>
                                <span class="block text-sm font-extrabold text-slate-700">الموردون</span>
                                <span class="mt-0.5 block text-[10px] text-slate-400">أرصدة مستحقة أو مدينة للموردين</span>
                            </span>
                        </span>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="employees" class="peer sr-only"
                            @checked(old('entry_type') === 'employees')>
                        <span class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                <i data-lucide="user" class="h-4 w-4"></i>
                            </span>
                            <span>
                                <span class="block text-sm font-extrabold text-slate-700">الموظفون</span>
                                <span class="mt-0.5 block text-[10px] text-slate-400">سلف وذمم الموظفين التاريخية</span>
                            </span>
                        </span>
                    </label>
                </div>
            </fieldset>

            <div class="mt-6 rounded-2xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-700">تفاصيل الأرصدة</h3>
                        <p class="mt-0.5 text-[10px] text-slate-400">يمكنك إضافة أكثر من طرف في المستند نفسه</p>
                    </div>
                    <button type="button" id="add-opening-balance-line"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#7F1D2D]/[0.07] px-3 py-2 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        إضافة سطر
                    </button>
                </div>

                <div id="opening-balance-lines" class="divide-y divide-slate-100"></div>

                <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-4 py-3">
                    <span class="text-xs font-semibold text-slate-500">إجمالي مبالغ المستند</span>
                    <span class="text-base font-extrabold text-[#7F1D2D]">
                        <span id="opening-balance-total">0.00</span>
                        <span class="text-[10px] font-semibold">ر.س</span>
                    </span>
                </div>
            </div>

            <div class="mt-5">
                <label for="opening_balance_notes" class="mb-1.5 block text-sm font-bold text-slate-700">ملاحظات</label>
                <textarea id="opening_balance_notes" name="notes" rows="3"
                    placeholder="أي تفاصيل أو ملاحظات إضافية عن المستند..."
                    class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-white px-5 py-4 sm:px-6">
            <button type="button" data-close-opening-balance-modal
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

<template id="opening-balance-line-template">
    <div data-opening-balance-line class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-[minmax(220px,1.4fr)_minmax(130px,.55fr)_minmax(150px,.65fr)_40px] sm:items-end">
        <div class="relative" data-party-combobox>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600" data-party-label>الطرف</label>
            <input type="hidden" data-party-field required>
            <button type="button" data-party-toggle
                class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                <span data-party-display class="truncate text-slate-400">اختر العميل...</span>
                <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400"></i>
            </button>
            <div data-party-dropdown popover="auto" class="m-0 overflow-hidden rounded-xl border border-slate-200 bg-white p-0 shadow-[0_16px_38px_rgba(15,23,42,.16)]" style="position: fixed;">
                <div class="border-b border-slate-100 p-2">
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" data-party-search autocomplete="off" placeholder="ابحث بالاسم أو الرقم..."
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pe-2.5 ps-8 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB]">
                    </div>
                </div>
                <div data-party-options class="max-h-48 overflow-y-auto p-1"></div>
            </div>
        </div>
        <x-search-select name="" label="اتجاه الرصيد" :required="true"
            :inputAttributes="['data-direction-field' => true]"
            :selected="'debit'"
            :options="[['id' => 'debit', 'label' => 'مدين'], ['id' => 'credit', 'label' => 'دائن']]"
            placeholder="اختر..." searchPlaceholder="ابحث..." />
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
            <div class="relative">
                <input data-amount-field type="number" step="0.01" min="0.01" required inputmode="decimal"
                    placeholder="0.00"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-sm font-bold text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
            </div>
        </div>
        <button type="button" data-remove-line title="حذف السطر"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-lg text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
            &times;
        </button>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('openingBalanceCreateModal');
        var form = document.getElementById('openingBalanceCreateForm');
        var linesContainer = document.getElementById('opening-balance-lines');
        var lineTemplate = document.getElementById('opening-balance-line-template');
        var addLineButton = document.getElementById('add-opening-balance-line');
        var totalElement = document.getElementById('opening-balance-total');

        if (!modal || !form || !linesContainer || !lineTemplate || !addLineButton) return;

        var parties = {
            customers: @json($customerOptions),
            suppliers: @json($supplierOptions),
            employees: @json($employeeOptions),
        };
        var partyLabels = { customers: 'العميل', suppliers: 'المورد', employees: 'الموظف' };

        var oldLines = @json(old('lines', []));

        function selectedType() {
            return form.querySelector('input[name="entry_type"]:checked')?.value || 'customers';
        }

        function closeAllPartyDropdowns(except) {
            linesContainer.querySelectorAll('[data-party-dropdown]').forEach(function (dropdown) {
                if (dropdown !== except && dropdown.matches(':popover-open')) dropdown.hidePopover();
            });
        }

        function setupPartyCombobox(row, selectedValue) {
            var combobox = row.querySelector('[data-party-combobox]');
            var hiddenField = combobox.querySelector('[data-party-field]');
            var toggleButton = combobox.querySelector('[data-party-toggle]');
            var display = combobox.querySelector('[data-party-display]');
            var dropdown = combobox.querySelector('[data-party-dropdown]');
            var searchInput = combobox.querySelector('[data-party-search]');
            var optionsBox = combobox.querySelector('[data-party-options]');

            function placeholderText() {
                return 'اختر ' + partyLabels[selectedType()] + '...';
            }

            function currentList() {
                return parties[selectedType()];
            }

            function hasNumbers() {
                return selectedType() !== 'employees';
            }

            function selectParty(party) {
                hiddenField.value = party ? party.id : '';
                display.textContent = party ? (hasNumbers() ? ('#' + party.number + ' — ' + party.name) : party.name) : placeholderText();
                display.classList.toggle('text-slate-400', !party);
                display.classList.toggle('text-slate-700', !!party);
                display.classList.toggle('font-semibold', !!party);
            }

            function renderOptions(term) {
                var normalized = (term || '').trim().toLowerCase();
                var list = currentList().filter(function (party) {
                    if (!normalized) return true;
                    return party.name.toLowerCase().indexOf(normalized) !== -1
                        || (hasNumbers() && String(party.number).indexOf(normalized) !== -1);
                });

                optionsBox.replaceChildren();

                if (!list.length) {
                    var empty = document.createElement('p');
                    empty.className = 'px-3 py-4 text-center text-xs text-slate-400';
                    empty.textContent = 'لا توجد نتائج مطابقة';
                    optionsBox.appendChild(empty);
                    return;
                }

                list.forEach(function (party) {
                    var option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-right text-sm text-slate-700 transition hover:bg-[#7F1D2D]/[0.055]';
                    option.innerHTML = '<span class="truncate font-semibold">' + party.name + '</span>' +
                        (hasNumbers() ? '<span class="shrink-0 text-[11px] text-slate-400">#' + party.number + '</span>' : '');
                    option.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                        selectParty(party);
                        // إخفاء الـpopover يُؤجَّل خطوة واحدة — إخفاؤه فورًا بمعالج mousedown يخفي الزر
                        // قبل ما يوصّل المتصفح حدث click الطبيعي، فيعيد تحديد target للعنصر الظاهر تحته
                        // الآن (الـdialog نفسه)، وهذا كان يُطلق إغلاق المودال بالخطأ.
                        window.setTimeout(function () {
                            if (dropdown.matches(':popover-open')) dropdown.hidePopover();
                        }, 0);
                    });
                    optionsBox.appendChild(option);
                });
            }

            function positionDropdown() {
                var rect = toggleButton.getBoundingClientRect();
                dropdown.style.top = (rect.bottom + 4) + 'px';
                dropdown.style.left = rect.left + 'px';
                dropdown.style.width = rect.width + 'px';
            }
            // يُستخدم بالمستمع العام بالأسفل لإعادة تموضع القائمة أثناء التمرير بدل إغلاقها —
            // إغلاقها كانت تسبب خطأ حقيقي: أي سكرول داخلي (حتى التمرير التلقائي للمتصفح عند
            // الضغط على عنصر بالقائمة نفسها) يُطلق حدث scroll فيغلقها قبل ما يوصلها الضغط.
            dropdown._reposition = positionDropdown;

            function openDropdown() {
                renderOptions('');
                searchInput.value = '';
                // popover="auto" يخلي المتصفح يرسمها بأعلى طبقة (top layer) فوق الـ<dialog> نفسه
                // بدل ما تنقص بسبب overflow-hidden على المودل — نفس فكرة الـ<dialog> المتداخل
                positionDropdown();
                dropdown.showPopover();
                window.setTimeout(function () { searchInput.focus(); }, 0);
            }

            if (combobox.dataset.bound !== '1') {
                combobox.dataset.bound = '1';

                toggleButton.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (dropdown.matches(':popover-open')) {
                        dropdown.hidePopover();
                    } else {
                        openDropdown();
                    }
                });

                searchInput.addEventListener('input', function () {
                    renderOptions(searchInput.value);
                });

                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        e.stopPropagation();
                        toggleButton.focus();
                    }
                });
            }

            // إعادة الضبط للنوع الحالي (عملاء/موردون) وتعبئة القيمة المبدئية إن وُجدت
            var initial = currentList().find(function (p) { return String(p.id) === String(selectedValue || ''); });
            selectParty(initial || null);
        }

        function updateNames() {
            linesContainer.querySelectorAll('[data-opening-balance-line]').forEach(function (row, index) {
                row.querySelector('[data-party-field]').name = 'lines[' + index + '][party_id]';
                row.querySelector('[data-direction-field]').name = 'lines[' + index + '][direction]';
                row.querySelector('[data-amount-field]').name = 'lines[' + index + '][amount]';
            });
        }

        function updateTotal() {
            var total = Array.from(linesContainer.querySelectorAll('[data-amount-field]')).reduce(function (sum, field) {
                return sum + (Number(field.value) || 0);
            }, 0);
            totalElement.textContent = total.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        function updateRemoveButtons() {
            var buttons = linesContainer.querySelectorAll('[data-remove-line]');
            buttons.forEach(function (button) {
                button.disabled = buttons.length === 1;
                button.classList.toggle('cursor-not-allowed', buttons.length === 1);
                button.classList.toggle('opacity-40', buttons.length === 1);
            });
        }

        function addLine(values) {
            var row = lineTemplate.content.firstElementChild.cloneNode(true);
            var directionSelect = row.querySelector('[data-direction-field]');
            var amountInput = row.querySelector('[data-amount-field]');
            var partyLabel = row.querySelector('[data-party-label]');

            partyLabel.textContent = partyLabels[selectedType()];
            setupPartyCombobox(row, values?.party_id);
            amountInput.value = values?.amount || '';

            row.querySelector('[data-remove-line]').addEventListener('click', function () {
                row.remove();
                updateNames();
                updateTotal();
                updateRemoveButtons();
            });
            amountInput.addEventListener('input', updateTotal);

            linesContainer.appendChild(row);
            updateNames();
            updateTotal();
            updateRemoveButtons();
            if (window.lucide) window.lucide.createIcons();
            // اتجاه الرصيد صار حقل ذكي (x-search-select) — لازم ربطه بـbindSearchSelects() بعد
            // إدراج الصف (نفس النمط المتّبع بأي عنصر يُضاف ديناميكيًا)، وضبط قيمته عبر
            // setSearchSelectValue بدل .value المباشر عشان يتحدّث النص الظاهر بالحقل مو بس القيمة المرسلة.
            if (window.bindSearchSelects) window.bindSearchSelects();
            if (window.setSearchSelectValue) window.setSearchSelectValue(directionSelect, values?.direction || 'debit');
        }

        function refreshParties() {
            linesContainer.querySelectorAll('[data-opening-balance-line]').forEach(function (row) {
                row.querySelector('[data-party-label]').textContent = partyLabels[selectedType()];
                setupPartyCombobox(row, '');
            });
        }

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        addLineButton.addEventListener('click', function () {
            addLine();
        });

        form.querySelectorAll('input[name="entry_type"]').forEach(function (radio) {
            radio.addEventListener('change', refreshParties);
        });

        document.querySelectorAll('[data-open-opening-balance-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-opening-balance-modal]').forEach(function (button) {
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

        // popover="auto" يتكفّل تلقائيًا بإغلاق القائمة عند الضغط خارجها (light-dismiss) — يبقى بس نعيد
        // تموضعها عند التمرير/تغيير حجم النافذة لأنها موضّعة بإحداثيات محسوبة (fixed) ما تتبع الزر تلقائيًا
        // لو تحرك. (سبق أن كانت تُغلَق بدل تُعاد موضعتها — إغلاقها كان يسبب خطأ حقيقي: أي سكرول داخلي،
        // حتى التمرير التلقائي للمتصفح عند الضغط على عنصر بالقائمة نفسها، يُطلق حدث scroll فيغلقها
        // قبل ما يوصلها الضغط.)
        function repositionOpenPartyDropdowns() {
            linesContainer.querySelectorAll('[data-party-dropdown]').forEach(function (dropdown) {
                if (dropdown.matches(':popover-open') && dropdown._reposition) dropdown._reposition();
            });
        }
        window.addEventListener('scroll', repositionOpenPartyDropdowns, true);
        window.addEventListener('resize', repositionOpenPartyDropdowns);

        if (oldLines.length) {
            oldLines.forEach(addLine);
        } else {
            addLine();
        }

        if (modal.hasAttribute('data-open-on-load')) openModal();
    });
</script>
