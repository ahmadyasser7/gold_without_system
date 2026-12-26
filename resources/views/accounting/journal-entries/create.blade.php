@extends('layouts.app')

@section('title', 'قيد يدوي جديد')

@section('content')
@php($initialLines = old('lines', []))
<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('accounting.journal-entries.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                القيود اليومية
            </a>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="book-text" class="h-4 w-4"></i>
                        الحسابات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">قيد يدوي جديد</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">أضف سطرين على الأقل، بحيث يساوي مجموع المدين مجموع الدائن.</p>
                </div>

                <button type="button" data-modal-open="je-import-modal"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                    استيراد أسطر من إكسل
                </button>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('accounting.journal-entries.store') }}" id="je-entry-form" data-autosave-url="{{ route('accounting.journal-entries.autosave') }}">
        @csrf
        <input type="hidden" name="autosave_entry_id" id="je-autosave-entry-id" value="{{ old('autosave_entry_id') }}">

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="file-text" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">بيانات القيد</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ</label>
                    <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وصف عام للقيد <span class="font-normal text-slate-400">(اختياري)</span></label>
                    <input type="text" name="description" value="{{ old('description') }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
            </div>
        </section>

        <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="book-text" class="h-4 w-4"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">أسطر القيد</h2>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
                    <div id="je-autosave-status" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-400">
                        <i data-lucide="cloud" class="h-3.5 w-3.5"></i>
                        <span>{{ old('autosave_entry_id') ? 'مسودة محفوظة تلقائيًا' : 'يبدأ الحفظ التلقائي بعد إكمال أول سطر' }}</span>
                    </div>
                    <div id="je-balance-indicator" class="text-xs font-bold text-slate-400"></div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="je-lines-table">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الحساب</th>
                            <th class="min-w-52 px-5 py-3">وصف السطر</th>
                            <th class="w-32 px-5 py-3">مدين</th>
                            <th class="w-32 px-5 py-3">دائن</th>
                            <th class="w-10 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody id="je-lines-body" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-3.5">
                <button type="button" id="je-add-line"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    إضافة سطر
                </button>
            </div>
        </section>

        <div class="mt-5 flex items-center justify-end gap-2">
            <a href="{{ route('accounting.journal-entries.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-100">إلغاء</a>
            <button type="submit" id="je-save-balanced"
                class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 disabled:cursor-not-allowed disabled:opacity-40">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ كمسودة
            </button>
        </div>
    </form>
</div>

{{-- مودل: استيراد أسطر من إكسل --}}
<div id="je-import-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div data-modal-backdrop class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>

    <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                </span>
                <h2 class="font-bold text-slate-800">استيراد أسطر قيد من إكسل</h2>
            </div>
            <button type="button" data-modal-close class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('accounting.journal-entries.import.upload') }}" enctype="multipart/form-data" class="space-y-4 px-5 py-5">
            @csrf

            <a href="{{ route('accounting.journal-entries.import.template') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل قالب فارغ بالأعمدة الصحيحة
            </a>

            <label class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-xs font-semibold text-slate-500 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                <i data-lucide="cloud-upload" class="h-6 w-6"></i>
                <span data-je-import-file-label>اضغط لاختيار ملف الإكسل</span>
                <input type="file" name="excel_file" accept=".xlsx,.xls" required class="hidden" data-je-import-file-input>
            </label>

            <p class="text-[11px] leading-5 text-slate-400">"كود الحساب" لازم يطابق كود حساب موجود بدليل الحسابات ويقبل الترحيل اليدوي. الأسطر الصالحة تُعبّى تلقائيًا بنموذج القيد أعلاه — راجعها وأضف سطر الموازنة قبل الحفظ.</p>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="upload" class="h-4 w-4"></i>
                رفع وتعبئة النموذج
            </button>
        </form>
    </div>
</div>

<template id="je-line-row-template">
    <tr>
        <td class="px-5 py-2">
            <x-search-select name="lines[__i__][accounting_account_id]" label="الحساب" :hideLabel="true" :required="true" class="je-account-select"
                :inputAttributes="['data-account-field' => true]"
                :options="$accounts->map(fn ($acc) => ['id' => $acc->id, 'label' => $acc->code.' — '.$acc->name_ar])"
                placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..." />
        </td>
        <td class="px-5 py-2">
            <input type="text" maxlength="500" name="lines[__i__][description]" data-description-field
                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/10" placeholder="اكتب وصف هذا السطر...">
        </td>
        <td class="px-5 py-2">
            <input type="number" step="0.01" min="0" name="lines[__i__][debit]"
                class="je-debit-input w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/10">
        </td>
        <td class="px-5 py-2">
            <input type="number" step="0.01" min="0" name="lines[__i__][credit]"
                class="je-credit-input w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:ring-2 focus:ring-[#A8B0BB]/10">
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" class="je-remove-line text-slate-400 transition hover:text-red-600">
                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
            </button>
        </td>
    </tr>
</template>

<script>
    (function () {
        var body = document.getElementById('je-lines-body');
        var template = document.getElementById('je-line-row-template');
        var addBtn = document.getElementById('je-add-line');
        var entryForm = document.getElementById('je-entry-form');
        var autosaveEntryId = document.getElementById('je-autosave-entry-id');
        var autosaveStatus = document.getElementById('je-autosave-status');
        var indicator = document.getElementById('je-balance-indicator');
        var saveBalanced = document.getElementById('je-save-balanced');
        var counter = 0;
        var autosaveTimer = null;
        var autosaveInFlight = false;
        var autosavePending = false;
        var finalSubmit = false;

        function updateBalance() {
            var debit = 0, credit = 0;
            body.querySelectorAll('.je-debit-input').forEach(function (i) { debit += parseFloat(i.value) || 0; });
            body.querySelectorAll('.je-credit-input').forEach(function (i) { credit += parseFloat(i.value) || 0; });
            var diff = debit - credit;
            var hasAmounts = debit > 0 || credit > 0;
            var balanced = hasAmounts && Math.abs(diff) <= 0.01;
            indicator.textContent = 'مدين: ' + debit.toFixed(2) + ' — دائن: ' + credit.toFixed(2) + ' — الفرق: ' + diff.toFixed(2);
            indicator.className = 'text-xs font-bold ' + (balanced ? 'text-[#16856B]' : 'text-red-600');
            saveBalanced.disabled = !balanced;
        }

        function addRow(line) {
            var html = template.innerHTML.replaceAll('__i__', counter++);
            var wrapper = document.createElement('tbody');
            wrapper.innerHTML = html;
            var row = wrapper.firstElementChild;
            line = line || {};
            row.querySelector('[data-account-field]').value = line.accounting_account_id || line.account_id || '';
            row.querySelector('[data-description-field]').value = line.description || '';
            row.querySelector('.je-debit-input').value = line.debit || '';
            row.querySelector('.je-credit-input').value = line.credit || '';
            body.appendChild(row);
            syncRowRequired(row);
            if (window.lucide) window.lucide.createIcons();
            if (window.bindSearchSelects) window.bindSearchSelects();
            return row;
        }

        function rowIsComplete(row) {
            var accountId = row.querySelector('[data-account-field]').value;
            var debit = parseFloat(row.querySelector('.je-debit-input').value) || 0;
            var credit = parseFloat(row.querySelector('.je-credit-input').value) || 0;
            return accountId !== '' && (debit > 0 || credit > 0);
        }

        function rowIsEmpty(row) {
            return row.querySelector('[data-account-field]').value === ''
                && row.querySelector('[data-description-field]').value.trim() === ''
                && (parseFloat(row.querySelector('.je-debit-input').value) || 0) === 0
                && (parseFloat(row.querySelector('.je-credit-input').value) || 0) === 0;
        }

        function syncRowRequired(row) {
            if (!row) return;
            var accountSelect = row.querySelector('[data-search-select]');
            if (accountSelect) accountSelect.toggleAttribute('data-ss-required', !rowIsEmpty(row));
        }

        function ensureTrailingRow() {
            var lastRow = body.lastElementChild;
            if (lastRow && rowIsComplete(lastRow)) addRow();
        }

        function setAutosaveStatus(message, state) {
            var text = autosaveStatus.querySelector('span');
            text.textContent = message;
            autosaveStatus.className = 'inline-flex items-center gap-1.5 text-[11px] font-semibold '
                + (state === 'saved' ? 'text-[#16856B]' : (state === 'error' ? 'text-red-600' : 'text-slate-400'));
        }

        function autosaveLines() {
            return Array.from(body.querySelectorAll('tr')).filter(function (row) {
                return row.querySelector('[data-account-field]').value !== '';
            }).map(function (row) {
                return {
                    accounting_account_id: row.querySelector('[data-account-field]').value,
                    description: row.querySelector('[data-description-field]').value,
                    debit: row.querySelector('.je-debit-input').value || null,
                    credit: row.querySelector('.je-credit-input').value || null
                };
            });
        }

        function canAutosave() {
            return autosaveEntryId.value !== '' || Array.from(body.querySelectorAll('tr')).some(rowIsComplete);
        }

        function performAutosave() {
            if (finalSubmit || !canAutosave()) return Promise.resolve();
            if (autosaveInFlight) {
                autosavePending = true;
                return Promise.resolve();
            }

            autosaveInFlight = true;
            autosavePending = false;
            setAutosaveStatus('جاري الحفظ التلقائي...', 'saving');

            return fetch(entryForm.dataset.autosaveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': entryForm.querySelector('input[name="_token"]').value
                },
                body: JSON.stringify({
                    autosave_entry_id: autosaveEntryId.value || null,
                    entry_date: entryForm.querySelector('[name="entry_date"]').value,
                    description: entryForm.querySelector('[name="description"]').value,
                    lines: autosaveLines()
                })
            }).then(function (response) {
                if (!response.ok) throw new Error('autosave_failed');
                return response.json();
            }).then(function (data) {
                if (!data.saved) return;
                autosaveEntryId.value = data.entry_id;
                setAutosaveStatus('تم الحفظ تلقائيًا ' + data.updated_at + ' — ' + data.entry_no, 'saved');
                if (data.edit_url && window.location.pathname.indexOf('/create') !== -1) {
                    window.history.replaceState({}, '', data.edit_url);
                }
            }).catch(function () {
                setAutosaveStatus('تعذر الحفظ التلقائي — ستتم إعادة المحاولة', 'error');
                autosavePending = true;
            }).finally(function () {
                autosaveInFlight = false;
                if (autosavePending && !finalSubmit) {
                    autosavePending = false;
                    window.setTimeout(performAutosave, 3000);
                }
            });
        }

        function scheduleAutosave() {
            if (finalSubmit || !canAutosave()) return;
            window.clearTimeout(autosaveTimer);
            setAutosaveStatus('توجد تغييرات بانتظار الحفظ...', 'waiting');
            autosaveTimer = window.setTimeout(performAutosave, 650);
        }

        addBtn.addEventListener('click', function () { addRow(); });
        body.addEventListener('click', function (e) {
            var btn = e.target.closest('.je-remove-line');
            if (btn) {
                btn.closest('tr').remove();
                updateBalance();
            }
        });
        body.addEventListener('input', function (event) {
            syncRowRequired(event.target.closest('tr'));
            updateBalance();
            ensureTrailingRow();
        });
        body.addEventListener('change', function (event) {
            syncRowRequired(event.target.closest('tr'));
            ensureTrailingRow();
        });
        entryForm.addEventListener('input', scheduleAutosave);
        entryForm.addEventListener('change', scheduleAutosave);
        entryForm.addEventListener('submit', function () {
            finalSubmit = true;
            window.clearTimeout(autosaveTimer);
            Array.from(body.querySelectorAll('tr')).forEach(function (row) {
                if (rowIsEmpty(row)) row.remove();
            });
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') performAutosave();
        });

        // مودل استيراد الإكسل
        var importModal = document.getElementById('je-import-modal');
        if (importModal) {
            document.querySelectorAll('[data-modal-open="je-import-modal"]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    importModal.classList.remove('hidden');
                    importModal.classList.add('flex');
                });
            });
            importModal.querySelectorAll('[data-modal-close], [data-modal-backdrop]').forEach(function (el) {
                el.addEventListener('click', function () {
                    importModal.classList.add('hidden');
                    importModal.classList.remove('flex');
                });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !importModal.classList.contains('hidden')) {
                    importModal.classList.add('hidden');
                    importModal.classList.remove('flex');
                }
            });
            var importFileInput = importModal.querySelector('[data-je-import-file-input]');
            var importFileLabel = importModal.querySelector('[data-je-import-file-label]');
            if (importFileInput && importFileLabel) {
                importFileInput.addEventListener('change', function () {
                    if (importFileInput.files.length) importFileLabel.textContent = importFileInput.files[0].name;
                });
            }
        }

        // تعبئة أسطر القيد من استيراد إكسل سابق (session، يُقرأ مرة وحدة عبر journal_entry_import)
        var initialLines = @json($initialLines);
        var importedLines = @json($importedLines ?? []);
        if (initialLines.length) {
            initialLines.forEach(addRow);
            ensureTrailingRow();
            updateBalance();
        } else if (importedLines.length) {
            importedLines.forEach(function (line) {
                addRow(line);
            });
            ensureTrailingRow();
            updateBalance();
        } else {
            addRow();
            addRow();
            updateBalance();
        }
    })();
</script>
@endsection
