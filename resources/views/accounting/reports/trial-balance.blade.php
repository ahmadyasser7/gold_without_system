@extends('layouts.app')

@section('title', 'ميزان المراجعة')

@section('content')
@php
    $difference = round($totalDebit - $totalCredit, 2);
    $differenceDetailsTotal = round((float) ($differenceDetails['total'] ?? 0), 2);
    $unexplainedDifference = round($difference - $differenceDetailsTotal, 2);
    $hasActiveFilters = ! empty($from) || ! empty($to);
    $hasActivity = fn ($account) => ($balances[$account->id]['debit'] ?? 0) != 0 || ($balances[$account->id]['credit'] ?? 0) != 0;
    $rootAccounts = $childrenByParent->get(0, collect())->filter($hasActivity);
@endphp

<div class="mx-auto max-w-[1500px] space-y-5 print:max-w-none print:space-y-3">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7 print:rounded-none print:bg-none print:bg-white print:px-0 print:py-3 print:text-[#7F1D2D] print:shadow-none">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035] print:hidden"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl print:hidden"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2] print:text-[#7F1D2D]">
                    <i data-lucide="landmark" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">ميزان المراجعة</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65 print:text-slate-600">أرصدة جميع الحسابات المدينة والدائنة خلال الفترة المحددة، للتحقق من توازن القيود.</p>
            </div>
        </div>
    </section>

    @if ($rootAccounts->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="scale" class="h-7 w-7"></i>
            </span>
            <h3 class="mt-4 font-bold text-slate-700">لا توجد حسابات لها حركة خلال هذي الفترة</h3>
        </section>
    @else
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[320px_1fr] print:block">
            <aside class="space-y-5 print:hidden">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="list-filter" class="h-4 w-4"></i></span>
                        الفترة الزمنية
                    </h2>
                    <form method="GET" class="space-y-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">من تاريخ</label>
                            <input type="date" name="from" value="{{ $from }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">إلى تاريخ</label>
                            <input type="date" name="to" value="{{ $to }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                                <i data-lucide="filter" class="h-4 w-4"></i>
                                تحديث
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('accounting.reports.trial-balance') }}" title="إعادة تعيين الفلاتر" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="scale" class="h-4 w-4"></i></span>
                        الإجماليات
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="arrow-down-to-line" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">إجمالي المدين</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($totalDebit, 2) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="arrow-up-from-line" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">إجمالي الدائن</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($totalCredit, 2) }}</p>
                            </div>
                        </div>
                        <{{ abs($difference) > 0.01 ? 'button' : 'div' }}
                            @if (abs($difference) > 0.01) type="button" data-difference-toggle aria-expanded="false" aria-controls="trial-balance-difference-details" @endif
                            class="flex w-full items-center gap-3 rounded-xl border {{ abs($difference) > 0.01 ? 'border-red-200 bg-red-50/40 text-right transition hover:bg-red-50' : 'border-emerald-200 bg-emerald-50/40' }} p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ abs($difference) > 0.01 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                                <i data-lucide="{{ abs($difference) > 0.01 ? 'triangle-alert' : 'check-circle' }}" class="h-[18px] w-[18px]"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium {{ abs($difference) > 0.01 ? 'text-red-700' : 'text-[#16856B]' }}">الفرق</p>
                                <p class="mt-0.5 text-lg font-extrabold {{ abs($difference) > 0.01 ? 'text-red-700' : 'text-[#16856B]' }}">{{ number_format($difference, 2) }}</p>
                                @if (abs($difference) > 0.01)<p class="mt-1 text-[10px] font-bold text-red-600">اضغط لعرض أسباب الفرق</p>@endif
                            </div>
                            @if (abs($difference) > 0.01)<i data-lucide="chevron-down" data-difference-chevron class="h-4 w-4 shrink-0 text-red-500 transition-transform"></i>@endif
                        </{{ abs($difference) > 0.01 ? 'button' : 'div' }}>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <button type="button" data-open-trialBalancePrintModal
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                            <i data-lucide="printer" class="h-4 w-4"></i>
                            طباعة
                        </button>
                        <button type="button" data-open-trialBalanceExportModal
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-bold text-[#16856B] transition hover:bg-emerald-100">
                            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                            Excel
                        </button>
                    </div>
                </section>
            </aside>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm print:border print:shadow-none" data-report-tabs>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 print:hidden">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="scale" class="h-4 w-4"></i></span>
                        <h2 class="text-sm font-bold text-slate-800">أرصدة الحسابات</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" data-expand-all class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                            <i data-lucide="unfold-vertical" class="h-3.5 w-3.5"></i>
                            فتح الكل
                        </button>
                        <button type="button" data-collapse-all class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                            <i data-lucide="fold-vertical" class="h-3.5 w-3.5"></i>
                            طي الكل
                        </button>
                    </div>
                </div>

                {{-- تبديل تفصيلي/رئيسية فقط — data-report-tabs (نفس المكوّن المستخدم بدفتر الأستاذ
                    وسجل الإصدارات، bindReportTabs() بـapp.js)، بدون أي JS جديد. --}}
                <div class="flex items-center gap-1.5 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 print:hidden">
                    <button type="button" data-report-tab="detailed" class="rounded-lg px-3 py-1.5 text-xs font-bold transition">
                        تفصيلي
                    </button>
                    <button type="button" data-report-tab="summary" class="rounded-lg px-3 py-1.5 text-xs font-bold transition">
                        حسابات رئيسية فقط
                    </button>
                </div>

                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs font-bold text-slate-500 print:hidden">
                    <span>الحساب</span>
                    <div class="flex items-center gap-6">
                        <span class="w-28 text-left">مدين</span>
                        <span class="w-28 text-left">دائن</span>
                        <span class="w-28 text-left">الختامي مدين</span>
                        <span class="w-28 text-left">الختامي دائن</span>
                    </div>
                </div>

                <div data-report-panel="detailed" class="divide-y divide-slate-100">
                    @foreach ($rootAccounts as $account)
                        @include('accounting.reports._trial-balance-node', ['account' => $account, 'childrenByParent' => $childrenByParent, 'balances' => $balances, 'hasActivity' => $hasActivity, 'splitClosing' => true])
                    @endforeach
                </div>

                {{-- حسابات رئيسية فقط: نفس المستوى الأول (rootAccounts) بس بدون توسيع لأبنائها —
                    الرصيد المعروض أصلًا rollup تراكمي لكل الفروع (computeBalance() بـ
                    FinancialReportService يجمع كل الأبناء بغض النظر عن العمق)، فمجرد عرض
                    المستوى الأول هنا يعطي نفس الأرقام الإجمالية بدون تفاصيل الفروع. --}}
                <div data-report-panel="summary" class="hidden divide-y divide-slate-100">
                    @foreach ($rootAccounts as $account)
                        @php
                            $summaryBalance = $balances[$account->id] ?? ['debit' => 0, 'credit' => 0, 'closing_balance' => 0];
                            $summaryNet = round($summaryBalance['debit'] - $summaryBalance['credit'], 2);
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 transition hover:bg-[#A8B0BB]/[0.035]">
                            <div class="flex min-w-0 flex-1 items-center gap-2.5">
                                <span class="inline-flex shrink-0 rounded-lg bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-500">{{ $account->code }}</span>
                                <span class="truncate text-sm font-extrabold text-slate-800">{{ $account->name_ar }}</span>
                            </div>
                            <div class="flex shrink-0 items-center gap-6 text-sm">
                                <span class="w-28 text-left font-extrabold text-slate-800">{{ $summaryBalance['debit'] > 0 ? number_format($summaryBalance['debit'], 2) : '—' }}</span>
                                <span class="w-28 text-left font-extrabold text-slate-800">{{ $summaryBalance['credit'] > 0 ? number_format($summaryBalance['credit'], 2) : '—' }}</span>
                                <span class="w-28 text-left font-extrabold text-[#7F1D2D]">{{ $summaryNet > 0 ? number_format($summaryNet, 2) : '—' }}</span>
                                <span class="w-28 text-left font-extrabold text-[#7F1D2D]">{{ $summaryNet < 0 ? number_format(-$summaryNet, 2) : '—' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        @if (abs($difference) > 0.01)
            <section id="trial-balance-difference-details" data-difference-details class="scroll-mt-24 hidden overflow-hidden rounded-2xl border border-red-200 bg-white shadow-sm print:hidden">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-red-100 bg-red-50/60 px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"><i data-lucide="search-check" class="h-5 w-5"></i></span>
                        <div>
                            <h2 class="text-sm font-extrabold text-red-900">تفاصيل أسباب الفرق</h2>
                            <p class="mt-1 text-xs leading-5 text-red-700">الحسابات المستبعدة والقيود غير المتوازنة المؤثرة على الفترة المحددة.</p>
                        </div>
                    </div>
                    <div class="rounded-xl border border-red-200 bg-white px-4 py-2 text-left">
                        <p class="text-[10px] font-bold text-red-600">مجموع الأسباب</p>
                        <p class="font-mono text-base font-extrabold text-red-800">{{ number_format($differenceDetailsTotal, 2) }}</p>
                    </div>
                </div>

                <div class="space-y-6 p-5">
                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800">حسابات الحيازة المستبعدة</h3>
                                <p class="mt-1 text-xs text-slate-500">لا تظهر هذه الحسابات في ميزان المراجعة، لذلك يظهر أثر الطرف المقابل وحده.</p>
                            </div>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $differenceDetails['hidden_accounts']->count() }} حساب</span>
                        </div>
                        @if ($differenceDetails['hidden_accounts']->isNotEmpty())
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50 text-xs font-bold text-slate-500"><tr><th class="px-4 py-3 text-right">الحساب</th><th class="px-4 py-3 text-left">مدين</th><th class="px-4 py-3 text-left">دائن</th><th class="px-4 py-3 text-left">تأثيره على الفرق</th><th class="px-4 py-3"></th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($differenceDetails['hidden_accounts'] as $row)
                                            <tr>
                                                <td class="px-4 py-3"><span class="me-2 rounded bg-slate-100 px-2 py-1 font-mono text-[11px] font-bold text-slate-500">{{ $row['code'] }}</span><span class="font-bold text-slate-800">{{ $row['name'] }}</span></td>
                                                <td class="px-4 py-3 text-left font-semibold text-slate-700">{{ number_format($row['debit'], 2) }}</td>
                                                <td class="px-4 py-3 text-left font-semibold text-slate-700">{{ number_format($row['credit'], 2) }}</td>
                                                <td class="px-4 py-3 text-left font-extrabold {{ $row['impact'] < 0 ? 'text-red-700' : 'text-amber-700' }}">{{ number_format($row['impact'], 2) }}</td>
                                                <td class="px-4 py-3 text-left"><a href="{{ route('accounting.reports.general-ledger', ['account_id' => [$row['id']], 'from' => $from, 'to' => $to]) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#7F1D2D] hover:underline">كشف الحساب <i data-lucide="arrow-up-left" class="h-3.5 w-3.5"></i></a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">لا توجد حركة على حسابات حيازة مستبعدة خلال هذه الفترة.</p>
                        @endif
                    </div>

                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <div><h3 class="text-sm font-extrabold text-slate-800">القيود غير المتوازنة</h3><p class="mt-1 text-xs text-slate-500">قيود مُرحّلة لا يتساوى فيها إجمالي المدين مع إجمالي الدائن.</p></div>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $differenceDetails['unbalanced_entries']->count() }} قيد</span>
                        </div>
                        @if ($differenceDetails['unbalanced_entries']->isNotEmpty())
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-slate-50 text-xs font-bold text-slate-500"><tr><th class="px-4 py-3 text-right">القيد</th><th class="px-4 py-3 text-center">التاريخ</th><th class="px-4 py-3 text-left">مدين</th><th class="px-4 py-3 text-left">دائن</th><th class="px-4 py-3 text-left">الفرق</th><th class="px-4 py-3"></th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($differenceDetails['unbalanced_entries'] as $entry)
                                            <tr>
                                                <td class="px-4 py-3"><p class="font-mono text-xs font-bold text-slate-800">{{ $entry['entry_no'] }}</p><p class="mt-1 max-w-xs truncate text-xs text-slate-500">{{ $entry['description'] ?: '—' }}</p></td>
                                                <td class="px-4 py-3 text-center text-xs text-slate-600">{{ $entry['entry_date']->format('Y-m-d') }}</td>
                                                <td class="px-4 py-3 text-left font-semibold text-slate-700">{{ number_format($entry['debit'], 2) }}</td>
                                                <td class="px-4 py-3 text-left font-semibold text-slate-700">{{ number_format($entry['credit'], 2) }}</td>
                                                <td class="px-4 py-3 text-left font-extrabold text-red-700">{{ number_format($entry['difference'], 2) }}</td>
                                                <td class="px-4 py-3 text-left"><a href="{{ route('accounting.journal-entries.show', $entry['id']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#7F1D2D] hover:underline">عرض القيد <i data-lucide="arrow-up-left" class="h-3.5 w-3.5"></i></a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700">لا توجد قيود غير متوازنة خلال هذه الفترة.</p>
                        @endif
                    </div>

                    @if (abs($unexplainedDifference) > 0.01)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800">يوجد فرق غير مفسر بقيمة {{ number_format($unexplainedDifference, 2) }} ويحتاج مراجعة إضافية.</div>
                    @endif
                </div>
            </section>
        @endif
    @endif
</div>

<script>
(function () {
    document.querySelectorAll('[data-branch-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var children = button.closest('[data-node]')?.querySelector(':scope > [data-children]');
            if (!children) return;
            var collapsed = children.classList.toggle('hidden');
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            button.classList.toggle('rotate-[-90deg]', collapsed);
        });
    });

    var expandAllBtn = document.querySelector('[data-expand-all]');
    if (expandAllBtn) {
        expandAllBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-children]').forEach(function (el) { el.classList.remove('hidden'); });
            document.querySelectorAll('[data-branch-toggle]').forEach(function (btn) {
                btn.setAttribute('aria-expanded', 'true');
                btn.classList.remove('rotate-[-90deg]');
            });
        });
    }

    var collapseAllBtn = document.querySelector('[data-collapse-all]');
    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-children]').forEach(function (el) { el.classList.add('hidden'); });
            document.querySelectorAll('[data-branch-toggle]').forEach(function (btn) {
                btn.setAttribute('aria-expanded', 'false');
                btn.classList.add('rotate-[-90deg]');
            });
        });
    }

    var differenceToggle = document.querySelector('[data-difference-toggle]');
    var differenceDetails = document.querySelector('[data-difference-details]');
    if (differenceToggle && differenceDetails) {
        differenceToggle.addEventListener('click', function () {
            var opening = differenceDetails.classList.contains('hidden');
            differenceDetails.classList.toggle('hidden', !opening);
            differenceToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
            differenceToggle.querySelector('[data-difference-chevron]')?.classList.toggle('rotate-180', opening);
            if (opening) {
                window.setTimeout(function () { differenceDetails.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
            }
        });
    }
})();
</script>

@include('partials._trial-balance-print-modal', ['from' => $from, 'to' => $to])
@include('partials._trial-balance-export-modal', ['from' => $from, 'to' => $to])
@endsection
