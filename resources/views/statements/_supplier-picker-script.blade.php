<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('statementFiltersForm');
        var input = document.getElementById('supplier_search');
        var dropdown = document.getElementById('supplierSearchResults');
        var resultsBox = dropdown ? dropdown.querySelector('[data-supplier-results]') : null;
        var inputsBox = document.getElementById('selectedSupplierInputs');

        if (!form || !input || !dropdown || !resultsBox || !inputsBox) return;

        var allToggle = document.getElementById('all_suppliers');
        var pickerBody = document.getElementById('supplierPickerBody');
        function syncAllToggle() {
            if (!allToggle) return;
            var isAll = allToggle.checked;
            input.disabled = isAll;
            if (pickerBody) {
                pickerBody.classList.toggle('opacity-40', isAll);
                pickerBody.classList.toggle('pointer-events-none', isAll);
            }
        }
        if (allToggle) {
            allToggle.addEventListener('change', function () {
                syncAllToggle();
                form.requestSubmit();
            });
            syncAllToggle();
        }

        var searchTimer;
        var requestController;
        var selectedIds = new Set(
            Array.from(inputsBox.querySelectorAll('input[name="supplier_id[]"]')).map(function (field) {
                return String(field.value);
            })
        );

        function setDropdownOpen(isOpen) {
            dropdown.classList.toggle('hidden', !isOpen);
            input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function statusMessage(message, className) {
            resultsBox.replaceChildren();
            var element = document.createElement('div');
            element.className = className || 'px-3 py-4 text-center text-xs text-slate-400';
            element.textContent = message;
            resultsBox.appendChild(element);
            setDropdownOpen(true);
        }

        function selectSupplier(supplier) {
            var id = String(supplier.id);
            if (selectedIds.has(id)) return;

            selectedIds.add(id);
            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'supplier_id[]';
            field.value = id;
            inputsBox.appendChild(field);

            input.value = '';
            input.disabled = true;
            statusMessage('جارٍ تحديث كشوفات الحساب...', 'px-3 py-4 text-center text-xs font-semibold text-[#14532D]');
            form.requestSubmit();
        }

        function renderResults(suppliers) {
            resultsBox.replaceChildren();

            if (!suppliers.length) {
                statusMessage('لا يوجد مورد مطابق لرقم ID أو الاسم المدخل.');
                return;
            }

            suppliers.forEach(function (supplier) {
                var isSelected = selectedIds.has(String(supplier.id));
                var option = document.createElement('button');
                option.type = 'button';
                option.role = 'option';
                option.disabled = isSelected;
                option.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition ' +
                    (isSelected ? 'cursor-default bg-slate-50 opacity-55' : 'hover:bg-[#14532D]/[0.055]');

                var avatar = document.createElement('span');
                avatar.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-xs font-extrabold text-[#A8B0BB]';
                avatar.textContent = supplier.name.charAt(0);

                var details = document.createElement('span');
                details.className = 'min-w-0 flex-1';

                var name = document.createElement('span');
                name.className = 'block truncate text-sm font-bold text-slate-700';
                name.textContent = supplier.name;

                var identifiers = document.createElement('span');
                identifiers.className = 'mt-0.5 flex items-center gap-2 text-[10px] text-slate-400';
                identifiers.textContent = 'ID: ' + supplier.id + '  •  رقم مورد: ' + supplier.number;

                var state = document.createElement('span');
                state.className = isSelected
                    ? 'shrink-0 text-[10px] font-bold text-[#16856B]'
                    : 'shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500';
                state.textContent = isSelected ? 'محدد' : 'اختيار';

                details.append(name, identifiers);
                option.append(avatar, details, state);
                option.addEventListener('click', function () {
                    selectSupplier(supplier);
                });
                resultsBox.appendChild(option);
            });

            setDropdownOpen(true);
        }

        input.addEventListener('input', function () {
            var term = input.value.trim();
            window.clearTimeout(searchTimer);

            if (requestController) requestController.abort();
            if (!term) {
                setDropdownOpen(false);
                resultsBox.replaceChildren();
                return;
            }

            statusMessage('جارٍ البحث...');
            searchTimer = window.setTimeout(function () {
                requestController = new AbortController();
                var url = new URL(input.dataset.supplierSearchUrl, window.location.origin);
                url.searchParams.set('q', term);

                fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: requestController.signal,
                })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Search failed');
                        return response.json();
                    })
                    .then(renderResults)
                    .catch(function (error) {
                        if (error.name !== 'AbortError') {
                            statusMessage('تعذر تحميل النتائج، حاول مرة أخرى.');
                        }
                    });
            }, 250);
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setDropdownOpen(false);
            if (event.key === 'Enter') {
                event.preventDefault();
                var firstOption = resultsBox.querySelector('button:not(:disabled)');
                if (firstOption && !dropdown.classList.contains('hidden')) {
                    firstOption.click();
                }
            }
        });

        document.querySelectorAll('[data-remove-supplier]').forEach(function (button) {
            button.addEventListener('click', function () {
                var id = String(button.dataset.removeSupplier);
                var field = Array.from(inputsBox.querySelectorAll('input[name="supplier_id[]"]')).find(function (item) {
                    return String(item.value) === id;
                });
                if (field) field.remove();
                selectedIds.delete(id);
                button.disabled = true;
                form.requestSubmit();
            });
        });

        document.addEventListener('click', function (event) {
            if (!dropdown.contains(event.target) && event.target !== input) {
                setDropdownOpen(false);
            }
        });
    });
</script>
