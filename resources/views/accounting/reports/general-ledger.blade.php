@extends('layouts.app')

@section('title', 'دفتر الأستاذ')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">دفتر الأستاذ</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">اختر حسابًا أو أكثر لتتبّع حركاته مع الرصيد المتحرك خلال فترة محددة.</p>
            </div>
            @if ($ledgers->isNotEmpty() || $partyLedger)
                <a href="{{ route('accounting.reports.general-ledger.print', ['account_id' => $ledgers->pluck('account.id')->all(), 'from' => $from, 'to' => $to, 'party_type' => $partyLedger ? $partyType : null, 'party' => $partyLedger ? $partyInput : null]) }}" target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15 print:hidden">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    طباعة
                </a>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5 print:hidden">
        <form id="ledgerFiltersForm" method="GET" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(260px,1.6fr)_minmax(160px,.8fr)_minmax(160px,.8fr)_auto]">
            <div class="relative" id="accountPickerWrap">
                <label for="account_search" class="mb-1.5 block text-xs font-semibold text-slate-600">الحسابات</label>

                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="account_search" type="search" autocomplete="off"
                        placeholder="ابحث بكود الحساب أو اسمه..."
                        aria-autocomplete="list" aria-controls="accountSearchResults" aria-expanded="false"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <div id="accountSearchResults" role="listbox"
                    class="absolute inset-x-0 top-[calc(100%+6px)] z-50 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                    <div data-account-results class="max-h-72 overflow-y-auto p-1.5"></div>
                    <div class="border-t border-slate-100 bg-slate-50 px-3 py-2 text-[10px] text-slate-400">
                        اختر حساب أو أكثر، ثم اضغط "عرض" لتحميل دفاترها.
                    </div>
                </div>

                <div id="selectedAccountInputs">
                    @foreach ($ledgers as $ledger)
                        <input type="hidden" name="account_id[]" value="{{ $ledger['account']->id }}">
                    @endforeach
                </div>

                <div id="selectedAccountChips" class="mt-2 flex flex-wrap gap-1.5 {{ $ledgers->isEmpty() ? 'hidden' : '' }}">
                    @foreach ($ledgers as $ledger)
                        <button type="button" data-remove-account="{{ $ledger['account']->id }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#7F1D2D] transition hover:bg-red-50">
                            <span>{{ $ledger['account']->code }} — {{ $ledger['account']->name_ar }}</span>
                            <i data-lucide="x" class="h-3.5 w-3.5"></i>
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="from" class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div>
                <label for="to" class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>

            <div class="grid gap-3 sm:grid-cols-[140px_minmax(0,1fr)] md:col-span-4">
                <div>
                    <label for="party_type" class="mb-1.5 block text-xs font-semibold text-slate-600">حركة طرف</label>
                    <select id="party_type" name="party_type" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white">
                        <option value="">— بدون —</option>
                        <option value="customer" @selected($partyType === 'customer')>عميل</option>
                        <option value="supplier" @selected($partyType === 'supplier')>مورد</option>
                    </select>
                </div>
                <div>
                    <label for="party" class="mb-1.5 block text-xs font-semibold text-slate-600">العميل / المورد (رقم أو اسم)</label>
                    <input id="party" name="party" value="{{ $partyInput }}" list="partyOptionsList" autocomplete="off" placeholder="اكتب رقم الطرف أو اسمه ثم اختره من القائمة"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white">
                    <datalist id="partyOptionsList">
                        @foreach ($partyOptions['customer'] as $p)
                            <option value="{{ $p->number }} — {{ $p->name }}" label="عميل"></option>
                        @endforeach
                        @foreach ($partyOptions['supplier'] as $p)
                            <option value="{{ $p->number }} — {{ $p->name }}" label="مورد"></option>
                        @endforeach
                    </datalist>
                    @if ($partyType && $partyInput !== '' && ! $partyLedger)
                        <p class="mt-1 text-xs font-semibold text-red-600">لم أجد {{ $partyType === 'customer' ? 'عميلًا' : 'موردًا' }} بهذا الرقم أو الاسم.</p>
                    @endif
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 md:flex-none">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    عرض
                </button>
                @if ($ledgers->isNotEmpty() || $from || $to || $partyLedger)
                    <a href="{{ route('accounting.reports.general-ledger') }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($partyLedger)
        @include('accounting.reports._party-ledger-section')
    @endif

    @if ($ledgers->isEmpty() && ! $partyLedger)
        <div class="rounded-2xl border border-slate-200/80 bg-white px-6 py-16 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <i data-lucide="book-open" class="h-7 w-7"></i>
            </span>
            <h3 class="mt-4 font-bold text-slate-700">اختر حسابًا واحدًا أو أكثر لعرض حركاته</h3>
            <p class="mt-1 text-xs text-slate-400">استخدم مربع البحث أعلاه لاختيار الحسابات، وحدّد الفترة الزمنية إذا لزم الأمر، ثم اضغط "عرض".</p>
        </div>
    @elseif ($ledgers->isEmpty())
        {{-- حركة طرف فقط --}}
    @elseif ($ledgers->count() === 1)
        @php $ledger = $ledgers->first(); @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:border print:shadow-none">
            @include('accounting.reports._general-ledger-section', ['ledger' => $ledger])
        </section>
    @else
        {{-- أكثر من حساب: كل حساب بتاب مستقل بدل تكديسها فوق بعض — حساب فيه بيانات كثيرة
             ما يمنع الوصول للحساب اللي بعده --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[240px_minmax(0,1fr)] print:block" data-report-tabs>
            <aside class="lg:sticky lg:top-[136px] lg:self-start print:hidden">
                <nav class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm">
                    @foreach ($ledgers as $ledger)
                        <button type="button" data-report-tab="acc-{{ $ledger['account']->id }}"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                            <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-500">{{ $ledger['account']->code }}</span>
                            <span class="truncate">{{ $ledger['account']->name_ar }}</span>
                        </button>
                    @endforeach
                </nav>
            </aside>

            <div class="space-y-5 print:space-y-3">
                @foreach ($ledgers as $ledger)
                    <section data-report-panel="acc-{{ $ledger['account']->id }}"
                        class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:mb-4 print:block print:border print:shadow-none">
                        @include('accounting.reports._general-ledger-section', ['ledger' => $ledger])
                    </section>
                @endforeach
            </div>
        </div>
    @endif

    {{-- إحصائيات إجماليات المدين والدائن: تحت آخر شيء، بحسب الحسابات المختارة والفترة المفلترة --}}
    @if ($ledgers->isNotEmpty())
        @php
            $sumDebit = round((float) $ledgers->sum('total_debit'), 2);
            $sumCredit = round((float) $ledgers->sum('total_credit'), 2);
            $sumMovements = $ledgers->sum(fn ($l) => $l['rows']->count());
            $sumNet = round($sumDebit - $sumCredit, 2);
        @endphp
        <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:break-inside-avoid print:border print:shadow-none" data-testid="gl-grand-totals">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D] print:hidden"><i data-lucide="calculator" class="h-4 w-4"></i></span>
                    <div>
                        <h2 class="font-bold text-slate-800">إجماليات المدين والدائن</h2>
                        <p class="mt-0.5 text-xs text-slate-400">
                            {{ $ledgers->count() === 1 ? 'للحساب المختار' : 'لـ'.$ledgers->count().' حسابات مختارة' }}
                            @if ($from || $to)
                                · الفترة: {{ $from ?: 'البداية' }} ← {{ $to ?: 'اليوم' }}
                            @else
                                · كل الفترات
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-px bg-slate-100 sm:grid-cols-4">
                <div class="bg-white px-5 py-4">
                    <p class="text-[11px] font-bold text-slate-400">إجمالي المدين</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800" data-testid="gl-grand-debit">{{ number_format($sumDebit, 2) }}</p>
                </div>
                <div class="bg-white px-5 py-4">
                    <p class="text-[11px] font-bold text-slate-400">إجمالي الدائن</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800" data-testid="gl-grand-credit">{{ number_format($sumCredit, 2) }}</p>
                </div>
                <div class="bg-white px-5 py-4">
                    <p class="text-[11px] font-bold text-slate-400">الفرق (مدين − دائن)</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800" data-testid="gl-grand-net">{{ number_format($sumNet, 2) }}</p>
                </div>
                <div class="bg-white px-5 py-4">
                    <p class="text-[11px] font-bold text-slate-400">عدد الحركات</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($sumMovements) }}</p>
                </div>
            </div>

            @if ($ledgers->count() > 1)
                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="w-full min-w-[640px] text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الحساب</th>
                                <th class="px-5 py-3">الحركات</th>
                                <th class="px-5 py-3">مدين</th>
                                <th class="px-5 py-3">دائن</th>
                                <th class="px-5 py-3">الرصيد الختامي</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($ledgers as $ledger)
                                <tr data-testid="gl-grand-row">
                                    <td class="px-5 py-3 text-slate-700"><span class="me-1.5 rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-500">{{ $ledger['account']->code }}</span>{{ $ledger['account']->name_ar }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $ledger['rows']->count() }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ number_format($ledger['total_debit'], 2) }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ number_format($ledger['total_credit'], 2) }}</td>
                                    <td class="px-5 py-3 font-bold text-slate-800">{{ number_format($ledger['closing_balance'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-100 bg-slate-50/60 font-extrabold text-slate-900">
                                <td class="px-5 py-3.5">الإجمالي</td>
                                <td class="px-5 py-3.5">{{ number_format($sumMovements) }}</td>
                                <td class="px-5 py-3.5">{{ number_format($sumDebit, 2) }}</td>
                                <td class="px-5 py-3.5">{{ number_format($sumCredit, 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-400">—</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('ledgerFiltersForm');
        var input = document.getElementById('account_search');
        var dropdown = document.getElementById('accountSearchResults');
        var resultsBox = dropdown ? dropdown.querySelector('[data-account-results]') : null;
        var inputsBox = document.getElementById('selectedAccountInputs');
        var chipsBox = document.getElementById('selectedAccountChips');

        if (!form || !input || !dropdown || !resultsBox || !inputsBox || !chipsBox) return;

        var accounts = @json($accounts->map(fn ($acc) => ['id' => $acc->id, 'code' => $acc->code, 'name' => $acc->name_ar]));
        var selectedIds = new Set(
            Array.from(inputsBox.querySelectorAll('input[name="account_id[]"]')).map(function (field) {
                return String(field.value);
            })
        );

        function setDropdownOpen(isOpen) {
            dropdown.classList.toggle('hidden', !isOpen);
            input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function statusMessage(message) {
            resultsBox.replaceChildren();
            var element = document.createElement('div');
            element.className = 'px-3 py-4 text-center text-xs text-slate-400';
            element.textContent = message;
            resultsBox.appendChild(element);
            setDropdownOpen(true);
        }

        function removeAccount(id, chipEl) {
            var field = Array.from(inputsBox.querySelectorAll('input[name="account_id[]"]')).find(function (item) {
                return String(item.value) === id;
            });
            if (field) field.remove();
            selectedIds.delete(id);
            if (chipEl) chipEl.remove();
            if (!chipsBox.children.length) chipsBox.classList.add('hidden');
        }

        function addChip(account) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.dataset.removeAccount = String(account.id);
            chip.className = 'inline-flex items-center gap-1.5 rounded-lg border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#7F1D2D] transition hover:bg-red-50';

            var label = document.createElement('span');
            label.textContent = account.code + ' — ' + account.name;

            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', 'x');
            icon.className = 'h-3.5 w-3.5';

            chip.append(label, icon);
            chip.addEventListener('click', function () {
                removeAccount(String(account.id), chip);
            });

            chipsBox.appendChild(chip);
            chipsBox.classList.remove('hidden');
            if (window.lucide) window.lucide.createIcons();
        }

        function selectAccount(account) {
            var id = String(account.id);
            if (selectedIds.has(id)) return;

            selectedIds.add(id);

            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'account_id[]';
            field.value = id;
            inputsBox.appendChild(field);

            addChip(account);

            var term = input.value.trim();
            if (term) {
                renderResults(term);
            } else {
                setDropdownOpen(false);
            }
        }

        function renderResults(term) {
            var normalized = term.trim().toLowerCase();
            var matches = accounts.filter(function (account) {
                return account.code.toLowerCase().indexOf(normalized) !== -1
                    || account.name.toLowerCase().indexOf(normalized) !== -1;
            }).slice(0, 30);

            resultsBox.replaceChildren();

            if (!matches.length) {
                statusMessage('لا يوجد حساب مطابق للكود أو الاسم المدخل.');
                return;
            }

            matches.forEach(function (account) {
                var isSelected = selectedIds.has(String(account.id));
                var option = document.createElement('button');
                option.type = 'button';
                option.role = 'option';
                option.disabled = isSelected;
                option.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition ' +
                    (isSelected ? 'cursor-default bg-slate-50 opacity-55' : 'hover:bg-[#7F1D2D]/[0.055]');

                var codeBadge = document.createElement('span');
                codeBadge.className = 'shrink-0 rounded-lg bg-slate-100 px-2 py-1 font-mono text-[10px] font-bold text-slate-600';
                codeBadge.textContent = account.code;

                var name = document.createElement('span');
                name.className = 'min-w-0 flex-1 truncate text-sm font-bold text-slate-700';
                name.textContent = account.name;

                var state = document.createElement('span');
                state.className = isSelected
                    ? 'shrink-0 text-[10px] font-bold text-[#16856B]'
                    : 'shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500';
                state.textContent = isSelected ? 'محدد' : 'اختيار';

                option.append(codeBadge, name, state);
                option.addEventListener('click', function () {
                    selectAccount(account);
                });
                resultsBox.appendChild(option);
            });

            setDropdownOpen(true);
        }

        input.addEventListener('input', function () {
            var term = input.value.trim();
            if (!term) {
                setDropdownOpen(false);
                resultsBox.replaceChildren();
                return;
            }
            renderResults(term);
        });

        input.addEventListener('focus', function () {
            if (input.value.trim()) renderResults(input.value.trim());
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

        document.querySelectorAll('[data-remove-account]').forEach(function (button) {
            button.addEventListener('click', function () {
                removeAccount(String(button.dataset.removeAccount), button);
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
