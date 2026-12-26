@extends('layouts.app')

@section('title', 'كشف حساب مورد')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "statements-supplier-hero", "title": "كشف حساب مورد", "description": "اختر موردًا أو أكثر لعرض كشف حساب مستقل لكل واحد منهم خلال فترة زمنية محددة، أو اعرض كشفًا كاملاً لكل الموردين دفعة واحدة."},
    {"id": "statements-supplier-filters", "title": "بحث كشف الحساب", "description": "حدد الفترة الزمنية (من/إلى تاريخ) واضغط \"تطبيق\" لعرض الكشوفات. بعد ظهور نتائج تقدر تطبع الكشف أو تصدّره Excel."},
    {"id": "statements-supplier-picker", "title": "اختيار الموردين", "description": "ابحث عن مورد برقم ID أو رقم المورد أو اسمه واختر أكثر من واحد، أو فعّل \"كشف كامل لجميع الموردين\" لعرض كل من له حركة مسجّلة."}
]
</script>
@endpush
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="statements-supplier-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="receipt" class="h-4 w-4"></i>
                تقارير الحسابات
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">كشف حساب مورد</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">اختر موردًا أو أكثر لعرض كشف حساب مستقل لكل واحد منهم خلال الفترة المحددة، أو اعرض كشفًا كاملاً لكل الموردين.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-[#7F1D2D]">
                    <i data-lucide="receipt" class="h-3.5 w-3.5"></i> الحركات المالية
                </span>
                <a href="{{ route('supplier-statement.items') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white/85 transition hover:bg-white/15">
                    <i data-lucide="gem" class="h-3.5 w-3.5"></i> القطع المسجلة
                </a>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="statements-supplier-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">بحث كشف الحساب</h2>
                <p class="text-[11px] text-slate-400">اختر موردًا واحدًا أو أكثر والفترة الزمنية لعرض حركاتهم المالية</p>
            </div>
        </div>

        <form id="statementFiltersForm" method="GET" action="{{ route('supplier-statement') }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(260px,1.6fr)_minmax(160px,.8fr)_minmax(160px,.8fr)_auto]">
            <div class="relative" id="supplierPickerWrap" data-onboarding-id="statements-supplier-picker">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="supplier_search" class="block text-xs font-semibold text-slate-600">الموردون</label>
                    <label class="flex cursor-pointer items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                        <input type="checkbox" id="all_suppliers" name="all" value="1" data-all-toggle {{ $all ? 'checked' : '' }}
                            class="h-3.5 w-3.5 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                        كشف كامل لجميع الموردين
                    </label>
                </div>
                <div id="supplierPickerBody">
                    <div class="relative">
                        <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input id="supplier_search" type="search" autocomplete="off"
                            data-supplier-search-url="{{ route('suppliers.search') }}"
                            placeholder="اكتب رقم ID، رقم مورد أو اسم مورد..."
                            aria-autocomplete="list" aria-controls="supplierSearchResults" aria-expanded="false"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    </div>

                    <div id="supplierSearchResults" role="listbox"
                        class="absolute inset-x-0 top-[calc(100%+6px)] z-50 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                        <div data-supplier-results class="max-h-72 overflow-y-auto p-1.5"></div>
                        <div class="border-t border-slate-100 bg-slate-50 px-3 py-2 text-[10px] text-slate-400">
                            يمكنك اختيار أكثر من مورد، وسيظهر كشف حساب مستقل لكل واحد.
                        </div>
                    </div>

                    <div id="selectedSupplierInputs">
                        @foreach ($statements as $statement)
                            <input type="hidden" name="supplier_id[]" value="{{ $statement['supplier']->id }}">
                        @endforeach
                    </div>

                    @if ($statements->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($statements as $statement)
                                <button type="button" data-remove-supplier="{{ $statement['supplier']->id }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#7F1D2D] transition hover:bg-red-50">
                                    <span>{{ $statement['supplier']->name }}</span>
                                    <span class="font-mono text-[10px] text-[#7F1D2D]/55">#{{ $statement['supplier']->number }}</span>
                                    <i data-lucide="x" class="h-3.5 w-3.5"></i>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <label for="from" class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input id="from" type="date" name="from" value="{{ $from }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>

            <div>
                <label for="to" class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input id="to" type="date" name="to" value="{{ $to }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 md:flex-none">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($statements->isNotEmpty())
                    <button type="submit" formaction="{{ route('supplier-statement.print') }}" formtarget="_blank" title="طباعة"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                        <i data-lucide="printer" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">طباعة</span>
                    </button>
                    <button type="button" onclick="var m=document.getElementById('excelModeModal');m.classList.remove('hidden');m.classList.add('flex')" title="تنزيل النتيجة Excel"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm font-bold text-[#16856B] transition hover:bg-emerald-100">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Excel</span>
                    </button>
                @endif
                @if ($statements->isNotEmpty() || $from || $to || $all)
                    <a href="{{ route('supplier-statement') }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($all)
        <div class="flex items-center gap-2 rounded-2xl border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.04] px-4 py-3 text-xs font-bold text-[#7F1D2D]">
            <i data-lucide="truck" class="h-4 w-4"></i>
            كشف كامل — {{ $statements->count() }} مورد له حركة مسجّلة
        </div>
    @endif

    @forelse ($statements as $statement)
        @php
            $supplier = $statement['supplier'];
            $entries = $statement['entries'];
            $openingBalance = $statement['openingBalance'];
            $totalDebit = $entries->sum('debit');
            $totalCredit = $entries->sum('credit');
            $closingBalance = $openingBalance + $totalCredit - $totalDebit;
            $running = $openingBalance;
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-sm font-extrabold text-[#D1D6DD] shadow-sm">
                        {{ mb_substr($supplier->name, 0, 1) }}
                    </span>
                    <div>
                        <h2 class="font-bold text-slate-800">{{ $supplier->name }}</h2>
                        <p class="mt-0.5 text-xs text-slate-400">
                            @if ($from && $to)
                                الفترة من {{ $from }} إلى {{ $to }}
                            @elseif ($from)
                                من {{ $from }}
                            @elseif ($to)
                                حتى {{ $to }}
                            @else
                                كل الحركات المسجّلة
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">#{{ $supplier->number }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1 text-xs font-bold text-[#7F1D2D]">مدين {{ number_format($totalDebit, 2) }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#16856B]">دائن {{ number_format($totalCredit, 2) }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-extrabold text-white">الرصيد {{ number_format($closingBalance, 2) }}</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">المرجع</th>
                            <th class="px-5 py-3.5">النوع</th>
                            <th class="px-5 py-3.5">مدين</th>
                            <th class="px-5 py-3.5">دائن</th>
                            <th class="px-5 py-3.5">الرصيد</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @if ($from)
                            <tr class="bg-slate-50/60">
                                <td class="px-5 py-3 text-slate-500" colspan="5">رصيد مُرحّل من فترة سابقة</td>
                                <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($openingBalance, 2) }}</td>
                            </tr>
                        @endif
                        @forelse ($entries as $row)
                            @php $running += $row['credit'] - $row['debit']; @endphp
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5 text-slate-600">{{ $row['date'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $row['ref_no'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $row['type'] }}</td>
                                <td class="px-5 py-3.5 font-semibold text-[#7F1D2D]">{{ $row['debit'] > 0 ? number_format($row['debit'], 2) : '—' }}</td>
                                <td class="px-5 py-3.5 font-semibold text-[#16856B]">{{ $row['credit'] > 0 ? number_format($row['credit'], 2) : '—' }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-800">{{ number_format($running, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="file-text" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">لا توجد حركات مالية بهذي الفترة</h3>
                                    <p class="mt-1 text-xs text-slate-400">جرّب توسيع الفترة الزمنية أو إزالة الفلاتر.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($entries->isNotEmpty())
                        <tfoot>
                            <tr class="border-t-2 border-slate-100 bg-slate-50/60">
                                <td class="px-5 py-3.5 font-bold text-slate-700" colspan="3">الإجمالي / الرصيد الختامي</td>
                                <td class="px-5 py-3.5 font-bold text-[#7F1D2D]">{{ number_format($totalDebit, 2) }}</td>
                                <td class="px-5 py-3.5 font-bold text-[#16856B]">{{ number_format($totalCredit, 2) }}</td>
                                <td class="px-5 py-3.5 font-extrabold text-slate-900">{{ number_format($closingBalance, 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>
    @empty
        <section class="rounded-2xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="truck" class="h-7 w-7"></i>
            </span>
            @if ($all)
                <h3 class="mt-4 font-bold text-slate-700">لا يوجد أي مورد له حركة مالية مسجّلة بعد</h3>
                <p class="mt-1 text-xs text-slate-400">سيظهر هنا كشف كامل لكل مورد فور تسجيل أول حركة مُرحّلة له.</p>
            @else
                <h3 class="mt-4 font-bold text-slate-700">اختر موردًا واحدًا أو أكثر لعرض كشوفات حساباتهم</h3>
                <p class="mt-1 text-xs text-slate-400">استخدم مربع البحث أعلاه لاختيار الموردين، أو فعّل "كشف كامل لجميع الموردين"، وحدّد الفترة الزمنية إذا لزم الأمر.</p>
            @endif
        </section>
    @endforelse
</div>

@include('statements._excel-mode-modal', ['exportRoute' => route('supplier-statement.export')])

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
            statusMessage('جارٍ تحديث كشوفات الحساب...', 'px-3 py-4 text-center text-xs font-semibold text-[#7F1D2D]');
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
                    (isSelected ? 'cursor-default bg-slate-50 opacity-55' : 'hover:bg-[#7F1D2D]/[0.055]');

                var avatar = document.createElement('span');
                avatar.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D] text-xs font-extrabold text-[#A8B0BB]';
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
@endsection
