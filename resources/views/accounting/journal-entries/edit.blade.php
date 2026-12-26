@extends('layouts.app')

@section('title', 'تعديل القيد '.$journalEntry->entry_no)

@section('content')
@php
    $totalDebit = (float) $journalEntry->lines->sum('debit');
    $totalCredit = (float) $journalEntry->lines->sum('credit');
    $isPosted = $journalEntry->status === 'posted';
    $isSourceLinked = filled($journalEntry->source_type);
    $canAutosave = ! $isPosted && ! $isSourceLinked;
    $isUnbalanced = abs($totalDebit - $totalCredit) > 0.01;
    $initialLines = old('lines', $journalEntry->lines->map(fn ($line) => [
        'line_id' => $line->id,
        'accounting_account_id' => $line->accounting_account_id,
        'description' => $line->description,
        'debit' => (float) $line->debit ?: null,
        'credit' => (float) $line->credit ?: null,
    ])->all());
@endphp

<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative">
            <a href="{{ route('accounting.journal-entries.show', $journalEntry) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                تفاصيل القيد
            </a>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="pencil-line" class="h-4 w-4"></i>
                        تعديل {{ $isPosted ? 'قيد مُرحّل' : 'مسودة قيد' }}
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">القيد {{ $journalEntry->entry_no }}</h1>
                    <p class="mt-1.5 text-sm text-white/65">{{ $journalEntry->entry_date->format('Y/m/d') }} — {{ $journalEntry->sourceLabel() }}</p>
                </div>
                <div class="rounded-xl border px-4 py-2.5 text-xs font-bold {{ $isUnbalanced ? 'border-red-300/20 bg-red-400/10 text-red-100' : 'border-emerald-300/20 bg-emerald-400/10 text-emerald-100' }}">
                    {{ $isUnbalanced ? 'الفرق الحالي' : 'القيد متوازن' }}: {{ number_format($totalDebit - $totalCredit, 2) }}
                </div>
            </div>
        </div>
    </section>

    <div class="flex items-start gap-3 rounded-2xl border {{ $isPosted ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-blue-200 bg-blue-50 text-blue-800' }} px-4 py-3.5 text-sm">
        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
        @if ($isPosted && $isSourceLinked)
            <p><strong>تنبيه مهم:</strong> هذا قيد مُرحّل ناتج من «{{ $journalEntry->sourceLabel() }}». التعديل هنا يغيّر الأثر المحاسبي فقط ولا يغيّر بيانات المستند المصدر. سيُطلب سبب التعديل ويُحفظ قبل/بعد في سجل النشاط، ولن يُقبل قيد غير متوازن.</p>
        @elseif ($isPosted)
            <p><strong>تنبيه:</strong> هذا قيد مُرحّل. سيُطلب سبب التعديل ويُحفظ كامل التصحيح في سجل النشاط، ولن يُقبل الحفظ إلا بتساوي المدين والدائن.</p>
        @else
            <p><strong>مسودة قابلة للتعديل:</strong> يمكنك تعديل التاريخ والوصف والحسابات والمبالغ وإضافة أو حذف الأسطر، بشرط أن يبقى القيد متوازنًا.</p>
        @endif
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('accounting.journal-entries.update', $journalEntry) }}" id="je-entry-form" data-autosave-url="{{ route('accounting.journal-entries.autosave') }}">
        @csrf
        @method('PUT')
        @if ($canAutosave)<input type="hidden" id="je-autosave-entry-id" value="{{ $journalEntry->id }}">@endif

        <section class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="file-pen-line" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">بيانات القيد</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-600">تاريخ القيد <span class="text-red-500">*</span></label>
                    <input type="date" name="entry_date" required value="{{ old('entry_date', $journalEntry->entry_date->format('Y-m-d')) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-bold text-slate-600">وصف عام للقيد <span class="font-normal text-slate-400">(اختياري)</span></label>
                    <input type="text" name="description" maxlength="500" value="{{ old('description', $journalEntry->description) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10" placeholder="وصف القيد...">
                </div>
                @if ($isPosted)
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-bold text-amber-800">سبب تعديل القيد المرحّل <span class="text-red-500">*</span></label>
                        <textarea name="correction_reason" rows="3" required minlength="10" maxlength="2000"
                            class="w-full rounded-xl border border-amber-200 bg-amber-50/50 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-200/30" placeholder="اكتب سببًا واضحًا للتعديل لا يقل عن 10 أحرف...">{{ old('correction_reason') }}</textarea>
                    </div>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="book-text" class="h-4 w-4"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">أسطر القيد</h2>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
                    @if ($canAutosave)
                        <div id="je-autosave-status" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#16856B]">
                            <i data-lucide="cloud-check" class="h-3.5 w-3.5"></i><span>المسودة محفوظة تلقائيًا</span>
                        </div>
                    @endif
                    <div id="je-balance-indicator" class="text-xs font-bold text-red-600"></div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الحساب</th>
                            <th class="px-5 py-3">بيان السطر</th>
                            <th class="w-36 px-5 py-3">مدين</th>
                            <th class="w-36 px-5 py-3">دائن</th>
                            <th class="w-10 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody id="je-lines-body" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-3.5">
                <button type="button" id="je-add-line" class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    إضافة سطر جديد لنفس القيد
                </button>
                <p class="mt-2 text-[11px] font-semibold text-slate-400">يمكنك إضافة أكثر من سطر مدين أو دائن، وسيبقى رقم القيد نفسه. لن يُقبل الحفظ حتى يتساوى إجمالي المدين مع إجمالي الدائن.</p>
            </div>
        </section>

        <div class="mt-5 flex items-center justify-end gap-2">
            <a href="{{ route('accounting.journal-entries.show', $journalEntry) }}" class="rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-100">إلغاء</a>
            <button type="submit" id="je-save" disabled class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-40">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ التعديل
            </button>
        </div>
    </form>
</div>

<template id="je-line-row-template">
    <tr>
        <td class="px-5 py-2">
            <input type="hidden" name="lines[__i__][line_id]" data-line-id-field>
            <x-search-select name="lines[__i__][accounting_account_id]" label="الحساب" :hideLabel="true" :required="true"
                :inputAttributes="['data-account-field' => true]"
                :options="$accounts->map(fn ($acc) => ['id' => $acc->id, 'label' => $acc->code.' — '.$acc->name_ar])"
                placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..." />
        </td>
        <td class="px-5 py-2">
            <input type="text" maxlength="500" name="lines[__i__][description]" data-description-field
                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none focus:border-[#A8B0BB]" placeholder="بيان اختياري...">
        </td>
        <td class="px-5 py-2">
            <input type="number" step="0.01" min="0" name="lines[__i__][debit]" class="je-debit-input w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none focus:border-[#A8B0BB]">
        </td>
        <td class="px-5 py-2">
            <input type="number" step="0.01" min="0" name="lines[__i__][credit]" class="je-credit-input w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none focus:border-[#A8B0BB]">
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" class="je-remove-line text-slate-400 transition hover:text-red-600" title="حذف السطر"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
        </td>
    </tr>
</template>

<script>
    (function () {
        var body = document.getElementById('je-lines-body');
        var template = document.getElementById('je-line-row-template');
        var entryForm = document.getElementById('je-entry-form');
        var autosaveEntryId = document.getElementById('je-autosave-entry-id');
        var autosaveStatus = document.getElementById('je-autosave-status');
        var indicator = document.getElementById('je-balance-indicator');
        var saveButton = document.getElementById('je-save');
        var counter = 0;
        var canAutosave = @json($canAutosave);
        var autosaveTimer = null;
        var autosaveInFlight = false;
        var autosavePending = false;
        var finalSubmit = false;

        function updateBalance() {
            var debit = 0, credit = 0;
            body.querySelectorAll('.je-debit-input').forEach(function (input) { debit += parseFloat(input.value) || 0; });
            body.querySelectorAll('.je-credit-input').forEach(function (input) { credit += parseFloat(input.value) || 0; });
            var difference = debit - credit;
            var balanced = body.children.length >= 2 && Math.abs(difference) <= 0.01 && debit > 0;
            indicator.textContent = 'مدين: ' + debit.toFixed(2) + ' — دائن: ' + credit.toFixed(2) + ' — الفرق: ' + difference.toFixed(2);
            indicator.className = 'text-xs font-bold ' + (balanced ? 'text-[#16856B]' : 'text-red-600');
            saveButton.disabled = !balanced;
        }

        function addRow(line) {
            var html = template.innerHTML.replaceAll('__i__', counter++);
            var wrapper = document.createElement('tbody');
            wrapper.innerHTML = html;
            var row = wrapper.firstElementChild;
            line = line || {};
            row.querySelector('[data-line-id-field]').value = line.line_id || '';
            row.querySelector('[data-account-field]').value = line.accounting_account_id || '';
            row.querySelector('[data-description-field]').value = line.description || '';
            row.querySelector('.je-debit-input').value = line.debit || '';
            row.querySelector('.je-credit-input').value = line.credit || '';
            body.appendChild(row);
            syncRowRequired(row);
            if (window.bindSearchSelects) window.bindSearchSelects();
            if (window.lucide) window.lucide.createIcons();
            updateBalance();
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
            if (!autosaveStatus) return;
            autosaveStatus.querySelector('span').textContent = message;
            autosaveStatus.className = 'inline-flex items-center gap-1.5 text-[11px] font-semibold '
                + (state === 'saved' ? 'text-[#16856B]' : (state === 'error' ? 'text-red-600' : 'text-slate-400'));
        }

        function savableRows() {
            return Array.from(body.querySelectorAll('tr')).filter(function (row) {
                return row.querySelector('[data-account-field]').value !== '';
            });
        }

        function autosaveLines() {
            return savableRows().map(function (row) {
                return {
                    line_id: row.querySelector('[data-line-id-field]').value || null,
                    accounting_account_id: row.querySelector('[data-account-field]').value,
                    description: row.querySelector('[data-description-field]').value,
                    debit: row.querySelector('.je-debit-input').value || null,
                    credit: row.querySelector('.je-credit-input').value || null
                };
            });
        }

        function performAutosave() {
            if (!canAutosave || finalSubmit || autosaveInFlight) {
                if (autosaveInFlight) autosavePending = true;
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
                    autosave_entry_id: autosaveEntryId.value,
                    entry_date: entryForm.querySelector('[name="entry_date"]').value,
                    description: entryForm.querySelector('[name="description"]').value,
                    lines: autosaveLines()
                })
            }).then(function (response) {
                if (!response.ok) throw new Error('autosave_failed');
                return response.json();
            }).then(function (data) {
                savableRows().forEach(function (row, index) {
                    if (data.line_ids[index]) row.querySelector('[data-line-id-field]').value = data.line_ids[index];
                });
                setAutosaveStatus('تم الحفظ تلقائيًا ' + data.updated_at, 'saved');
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
            if (!canAutosave || finalSubmit) return;
            window.clearTimeout(autosaveTimer);
            setAutosaveStatus('توجد تغييرات بانتظار الحفظ...', 'waiting');
            autosaveTimer = window.setTimeout(performAutosave, 650);
        }

        document.getElementById('je-add-line').addEventListener('click', function () { addRow(); });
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
        body.addEventListener('click', function (event) {
            var button = event.target.closest('.je-remove-line');
            if (button) {
                button.closest('tr').remove();
                updateBalance();
            }
        });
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

        @json($initialLines).forEach(addRow);
        if (body.children.length === 0) {
            addRow();
            addRow();
        } else {
            ensureTrailingRow();
        }
    })();
</script>
@endsection
