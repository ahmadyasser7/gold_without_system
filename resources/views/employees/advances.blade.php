@extends('layouts.app')

@section('title', 'السلف')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "advances-hero", "title": "سلف الموظفين", "description": "سلف الموظفين المصروفة من سندات الصرف، ورصيدها الحالي المستحق على كل موظف."},
    {"id": "advances-filters", "title": "الفلترة", "description": "اختر موظفًا لعرض تفاصيل سلفه ضمن فترة تاريخ معيّنة، أو اترك الحقل فاضي لعرض ملخص كل الموظفين اللي عندهم سلف."},
    {"id": "advances-quick-add", "title": "إضافة سلفة سريعة", "description": "يفتح نموذج سريع يُنشئ سند صرف بنوع دفعة \"سلفة\" كمسودة — راجعه ورحّله لاحقًا من صفحة سندات الصرف. يظهر فقط بعد تعيين حساب \"سلف وعهد الموظفين\" من الإعدادات."},
    {"id": "advances-table", "title": "تفاصيل السلف", "description": "لو اخترت موظف: كل سنداته مع حالتها والرصيد المستحق عليه. ولو ما اخترت أحد: قائمة كل الموظفين اللي عندهم سلف مع رصيدهم المستحق حاليًا، بغض النظر عن فلتر التاريخ."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200'],
    ];
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="advances-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="hand-coins" class="h-4 w-4"></i>
                    الموظفون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">السلف</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">سلف الموظفين المصروفة من سندات الصرف، ورصيدها الحالي المستحق على كل موظف.</p>
            </div>

            @if ($advancesAccountId)
                <button type="button" data-modal-open="quick-advance-modal" data-onboarding-id="advances-quick-add"
                    class="group inline-flex shrink-0 items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                    </span>
                    إضافة سلفة
                </button>
            @else
                <div class="shrink-0 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-xs font-semibold text-white/80">
                    عشان تقدر تضيف سلفة سريعة، لازم تعيّن حساب "سلف وعهد الموظفين" أول من الإعدادات.
                </div>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="advances-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">الفلترة</h2>
                <p class="text-[11px] text-slate-400">اختر موظفًا لعرض تفاصيل سلفه، أو اتركه فاضي لعرض الكل</p>
            </div>
        </div>

        <form method="GET" action="{{ route('employees.advances') }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(240px,1.6fr)_minmax(160px,.8fr)_minmax(160px,.8fr)_auto]">
            <x-search-select name="employee_id" label="الموظف (اختياري)" placeholder="كل الموظفين..." searchPlaceholder="ابحث بالاسم..."
                :selected="$employee->id ?? null"
                :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])" />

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
                @if ($employee || $from || $to)
                    <a href="{{ route('employees.advances') }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($employee)
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="advances-table">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#082F1A] text-sm font-extrabold text-[#D1D6DD] shadow-sm">
                        {{ mb_substr($employee->name, 0, 1) }}
                    </span>
                    <div>
                        <h2 class="font-bold text-slate-800">{{ $employee->label() }}</h2>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $vouchers->count() }} سند سلفة</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-extrabold text-white">
                    الرصيد المستحق حاليًا: {{ number_format($balance, 2) }} ر.س
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">رقم السند</th>
                            <th class="px-5 py-3.5">المرجع</th>
                            <th class="px-5 py-3.5">المبلغ</th>
                            <th class="px-5 py-3.5">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($vouchers as $v)
                            @php $st = $statusStyles[$v->status]; @endphp
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5 text-slate-600">{{ $v->voucher_date }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $v->voucher_no }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $v->reference ?: '—' }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-800">{{ number_format($v->amount, 2) }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">{{ $st['label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="hand-coins" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">ما فيه سلف مسجّلة لهذا الموظف بهذي الفترة</h3>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="advances-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">الموظفون اللي عندهم سلف</h2>
                    <p class="mt-0.5 text-xs text-slate-400">الرصيد المستحق يشمل كل الحركة المرحّلة، بغض النظر عن فلتر التاريخ أعلاه</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">الموظف</th>
                            <th class="px-5 py-3.5">عدد السلف</th>
                            <th class="px-5 py-3.5">إجمالي الممنوح (مُرحّل)</th>
                            <th class="px-5 py-3.5">الرصيد المستحق حاليًا</th>
                            <th class="px-5 py-3.5">التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($summary as $row)
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5 font-bold text-slate-700">{{ $row['employee']->name }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $row['count'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ number_format($row['total_given'], 2) }}</td>
                                <td class="px-5 py-3.5 font-bold {{ $row['balance'] > 0 ? 'text-[#7F1D2D]' : 'text-slate-400' }}">{{ number_format($row['balance'], 2) }}</td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('employee-statement', ['employee_id' => $row['employee']->id]) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                                        عرض التفاصيل
                                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="hand-coins" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">ما فيه سلف مسجّلة بعد</h3>
                                    <p class="mt-1 text-xs text-slate-400">تُسجَّل السلفة من صفحة سندات الصرف باختيار "سلفة" كنوع الدفعة.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>

@if ($advancesAccountId)
    <div id="quick-advance-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center p-4">
        <div data-modal-backdrop class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>

        <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="hand-coins" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">إضافة سلفة</h2>
                </div>
                <button type="button" data-modal-close class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('accounting.payment-vouchers.store') }}" class="space-y-4 px-5 py-5">
                @csrf
                <input type="hidden" name="payee_type" value="employee">
                <input type="hidden" name="employee_payment_type" value="advance">
                <input type="hidden" name="counter_account_id" value="{{ $advancesAccountId }}">
                <input type="hidden" name="method" value="cash">

                <x-search-select name="employee_id" label="الموظف" :required="true"
                    :selected="$employee->id ?? null"
                    :options="$employees->map(fn ($e) => ['id' => $e->id, 'label' => $e->name])"
                    placeholder="اختر الموظف..." searchPlaceholder="ابحث بالاسم..." />

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <x-search-select name="cash_account_id" label="الصندوق" :required="true"
                    :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                    placeholder="اختر صندوق..." searchPlaceholder="ابحث..." />

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ</label>
                    <input type="date" name="voucher_date" value="{{ now()->format('Y-m-d') }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظة (اختياري)</label>
                    <textarea name="notes" rows="2"
                        class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10"></textarea>
                </div>

                <p class="text-[11px] leading-5 text-slate-400">يُحفظ كمسودة سند صرف — راجعه ورحّله من صفحة "سندات الصرف".</p>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" data-modal-close class="rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-100">إلغاء</button>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        حفظ كمسودة
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('quick-advance-modal');
            if (!modal) return;

            function openModal() {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.querySelectorAll('[data-modal-open="quick-advance-modal"]').forEach(function (btn) {
                btn.addEventListener('click', openModal);
            });
            modal.querySelectorAll('[data-modal-close], [data-modal-backdrop]').forEach(function (el) {
                el.addEventListener('click', closeModal);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });

            @if ($errors->any())
                openModal();
            @endif
        })();
    </script>
@endif
@endsection
