@extends('layouts.app')

@section('title', 'تقرير مراقبة الحسابات')

@section('content')
@php
    $score = $data['health_score'];
    $scoreClass = $score >= 80 ? 'text-[#16856B]' : ($score >= 50 ? 'text-amber-700' : 'text-red-700');
    $scoreRing = $score >= 80 ? 'ring-emerald-100 bg-emerald-50' : ($score >= 50 ? 'ring-amber-100 bg-amber-50' : 'ring-red-100 bg-red-50');
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                الحسابات
            </div>
            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير مراقبة الحسابات</h1>
            <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">فحص سريع لصحة النظام المحاسبي: روابط الصناديق، وتوازن القيود.</p>
        </div>
    </section>

    <section class="flex items-center gap-5 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full text-2xl font-extrabold ring-4 {{ $scoreRing }} {{ $scoreClass }}">
            {{ $score }}
        </div>
        <div>
            <p class="font-bold text-slate-800">نتيجة صحة النظام المحاسبي</p>
            <p class="mt-0.5 text-xs text-slate-400">من 100 — كل ما زادت النتيجة، كان الوضع أفضل</p>
            <div class="mt-2 h-2 w-56 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $score >= 80 ? 'bg-emerald-500' : ($score >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ min(100, max(0, $score)) }}%"></div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['unmapped_cash_accounts'] > 0 ? 'border-red-200 bg-red-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $data['unmapped_cash_accounts'] > 0 ? 'text-red-700' : 'text-[#16856B]' }}">صناديق بدون ربط بحساب محاسبي</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['unmapped_cash_accounts'] > 0 ? 'text-red-700' : 'text-[#16856B]' }}">{{ $data['unmapped_cash_accounts'] }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['unmapped_cash_accounts'] > 0 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                <i data-lucide="{{ $data['unmapped_cash_accounts'] > 0 ? 'triangle-alert' : 'check-circle' }}" class="h-4 w-4"></i>
            </span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">عدد القيود اليدوية المُرحّلة</p>
                <p class="mt-1 text-lg font-extrabold text-slate-800">{{ $data['manual_entries_count'] }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="book-text" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['unbalanced_entries'] > 0 ? 'border-red-200 bg-red-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $data['unbalanced_entries'] > 0 ? 'text-red-700' : 'text-[#16856B]' }}">قيود غير متوازنة</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['unbalanced_entries'] > 0 ? 'text-red-700' : 'text-[#16856B]' }}">{{ $data['unbalanced_entries'] }}</p>
                @if ($data['unbalanced_entries'] > 0)
                    <a href="#unbalanced-entries" class="mt-2 inline-flex items-center gap-1 text-xs font-extrabold text-red-700 hover:underline">
                        عرض القيود وتعديلها
                        <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['unbalanced_entries'] > 0 ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                <i data-lucide="{{ $data['unbalanced_entries'] > 0 ? 'triangle-alert' : 'check-circle' }}" class="h-4 w-4"></i>
            </span>
        </div>

        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['incomplete_warehouses']->isNotEmpty() ? 'border-red-200 bg-red-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $data['incomplete_warehouses']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">مستودعات ناقصة حسابات مطلوبة</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['incomplete_warehouses']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">{{ $data['incomplete_warehouses']->count() }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['incomplete_warehouses']->isNotEmpty() ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                <i data-lucide="{{ $data['incomplete_warehouses']->isNotEmpty() ? 'triangle-alert' : 'check-circle' }}" class="h-4 w-4"></i>
            </span>
        </div>

        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['posted_group_accounts']->isNotEmpty() ? 'border-red-200 bg-red-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $data['posted_group_accounts']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">حسابات "مجموعة" عليها ترحيل مباشر</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['posted_group_accounts']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">{{ $data['posted_group_accounts']->count() }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['posted_group_accounts']->isNotEmpty() ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                <i data-lucide="{{ $data['posted_group_accounts']->isNotEmpty() ? 'triangle-alert' : 'check-circle' }}" class="h-4 w-4"></i>
            </span>
        </div>

        <div class="flex items-start justify-between gap-2 rounded-2xl border {{ $data['inactive_linked_accounts']->isNotEmpty() ? 'border-red-200 bg-red-50/40' : 'border-emerald-200 bg-emerald-50/40' }} p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium {{ $data['inactive_linked_accounts']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">حسابات معطّلة لسه مرتبطة بمستودع/صندوق</p>
                <p class="mt-1 text-lg font-extrabold {{ $data['inactive_linked_accounts']->isNotEmpty() ? 'text-red-700' : 'text-[#16856B]' }}">{{ $data['inactive_linked_accounts']->count() }}</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $data['inactive_linked_accounts']->isNotEmpty() ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-[#16856B]' }}">
                <i data-lucide="{{ $data['inactive_linked_accounts']->isNotEmpty() ? 'triangle-alert' : 'check-circle' }}" class="h-4 w-4"></i>
            </span>
        </div>

        <div class="flex items-start justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-amber-800">استثناءات عدم التوازن المعتمدة</p>
                <p class="mt-1 text-lg font-extrabold text-amber-800">{{ $data['approved_imbalance_exceptions']->count() }}</p>
                @if ($data['approved_imbalance_exceptions']->isNotEmpty())
                    <a href="#approved-imbalance-exceptions" class="mt-2 inline-flex items-center gap-1 text-xs font-extrabold text-amber-800 hover:underline">عرض سجل الاستثناءات <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i></a>
                @endif
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"><i data-lucide="shield-check" class="h-4 w-4"></i></span>
        </div>
    </div>

    @if ($data['unbalanced_entry_rows']->isNotEmpty())
        <section id="unbalanced-entries" class="scroll-mt-5 overflow-hidden rounded-2xl border border-red-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-red-100 bg-red-50/60 px-5 py-4">
                <div>
                    <h2 class="font-bold text-red-800">القيود غير المتوازنة</h2>
                    <p class="mt-1 text-xs text-red-600">صحّح القيد حتى يصبح الفرق صفرًا، أو اعتمد المشكلة كاستثناء رقابي موثق إذا كان التجاوز مقصودًا.</p>
                </div>
                <span class="rounded-lg bg-red-100 px-2.5 py-1 text-xs font-extrabold text-red-700">{{ $data['unbalanced_entry_rows']->count() }} قيود</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">رقم القيد</th>
                            <th class="px-5 py-3">التاريخ والمصدر</th>
                            <th class="px-5 py-3">إجمالي المدين</th>
                            <th class="px-5 py-3">إجمالي الدائن</th>
                            <th class="px-5 py-3">الفرق</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($data['unbalanced_entry_rows'] as $entry)
                            <tr class="transition hover:bg-red-50/30">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('accounting.journal-entries.show', $entry['id']) }}" class="font-mono text-xs font-extrabold text-[#7F1D2D] hover:underline">{{ $entry['entry_no'] }}</a>
                                    @if ($entry['description'])
                                        <p class="mt-1 max-w-xs truncate text-xs text-slate-400">{{ $entry['description'] }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    <p class="font-bold">{{ $entry['entry_date']->format('Y/m/d') }}</p>
                                    <p class="mt-1 text-slate-400">{{ $entry['source_label'] }}</p>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-700">{{ number_format($entry['total_debit'], 2) }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-700">{{ number_format($entry['total_credit'], 2) }}</td>
                                <td class="px-5 py-3.5 font-extrabold {{ $entry['difference'] > 0 ? 'text-red-700' : 'text-amber-700' }}">{{ number_format($entry['difference'], 2) }}</td>
                                <td class="px-5 py-3.5 text-left">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('accounting.journal-entries.show', $entry['id']) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">عرض</a>
                                        @if ($entry['is_manual_entry'])
                                            <a href="{{ route('accounting.journal-entries.edit', $entry['id']) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#7F1D2D] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                            تعديل
                                            </a>
                                        @endif
                                        <button type="button"
                                            class="js-open-imbalance-exception rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100"
                                            data-action="{{ route('accounting.journal-entries.imbalance-exception.post', $entry['id']) }}"
                                            data-entry-no="{{ $entry['entry_no'] }}"
                                            data-difference="{{ number_format($entry['difference'], 2) }}">
                                            اعتماد استثناء
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div id="imbalance-exception-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-amber-100 bg-amber-50 px-5 py-4">
                    <div>
                        <h3 class="font-extrabold text-amber-900">اعتماد استثناء رقابي</h3>
                        <p id="imbalance-exception-summary" class="mt-1 text-xs text-amber-700"></p>
                    </div>
                    <button type="button" class="js-close-imbalance-exception rounded-lg p-1.5 text-amber-700 hover:bg-amber-100" aria-label="إغلاق">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <form id="imbalance-exception-form" method="POST" class="space-y-4 p-5"
                    data-confirm="اعتماد هذه المشكلة كاستثناء رقابي؟ لن يُنشأ قيد جديد ولن تتغير أسطر القيد الحالي.">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">سبب اعتماد الاستثناء <span class="text-red-600">*</span></label>
                        <textarea id="imbalance-exception-reason" name="exception_reason" rows="4" required minlength="10" maxlength="2000"
                            placeholder="اكتب سببًا رقابيًا واضحًا..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100"></textarea>
                    </div>
                    <div class="rounded-xl border border-amber-100 bg-amber-50/70 px-4 py-3 text-xs leading-6 text-amber-800">
                        سيبقى القيد كما هو، ويُنقل إلى سجل الاستثناءات المعتمدة مع حفظ السبب واسم المعتمد والتاريخ والفرق. لن يُنشأ قيد جديد.
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="js-close-imbalance-exception rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 hover:bg-slate-100">إلغاء</button>
                        <button type="submit" class="rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-amber-700">تأكيد الاعتماد الرقابي</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($data['approved_imbalance_exceptions']->isNotEmpty())
        <section id="approved-imbalance-exceptions" class="scroll-mt-5 overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-amber-100 bg-amber-50/60 px-5 py-4">
                <div>
                    <h2 class="font-bold text-amber-900">استثناءات عدم التوازن المعتمدة</h2>
                    <p class="mt-1 text-xs text-amber-700">هذه القيود لا تُحتسب ضمن أخطاء صحة النظام، وتبقى ظاهرة هنا لأغراض الرقابة والتتبع.</p>
                </div>
                <span class="rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-800">{{ $data['approved_imbalance_exceptions']->count() }} استثناء</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">رقم القيد</th>
                            <th class="px-5 py-3">التاريخ</th>
                            <th class="px-5 py-3">مدين / دائن</th>
                            <th class="px-5 py-3">الفرق</th>
                            <th class="px-5 py-3">سبب الاستثناء</th>
                            <th class="px-5 py-3">الاعتماد</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($data['approved_imbalance_exceptions'] as $entry)
                            <tr class="transition hover:bg-amber-50/30">
                                <td class="px-5 py-3.5 font-mono text-xs font-extrabold text-[#7F1D2D]">{{ $entry['entry_no'] }}</td>
                                <td class="px-5 py-3.5 text-xs font-bold text-slate-600">{{ $entry['entry_date']->format('Y/m/d') }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">{{ number_format($entry['total_debit'], 2) }} / {{ number_format($entry['total_credit'], 2) }}</td>
                                <td class="px-5 py-3.5 font-extrabold text-amber-800">{{ number_format($entry['difference'], 2) }}</td>
                                <td class="max-w-xs px-5 py-3.5 text-xs leading-5 text-slate-600">{{ $entry['reason'] }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    <p class="font-bold">{{ $entry['approved_by'] ?? '—' }}</p>
                                    <p class="mt-1 text-slate-400">{{ $entry['approved_at']?->format('Y/m/d h:i A') }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-left"><a href="{{ route('accounting.journal-entries.show', $entry['id']) }}" class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-50">عرض</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($data['incomplete_warehouses']->isNotEmpty() || $data['posted_group_accounts']->isNotEmpty() || $data['inactive_linked_accounts']->isNotEmpty())
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">تفاصيل المشاكل المكتشفة</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($data['incomplete_warehouses'] as $warehouse)
                    <div class="flex items-center gap-3 px-5 py-3.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-700"><i data-lucide="warehouse" class="h-4 w-4"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-800">{{ $warehouse['name'] }}</p>
                            <p class="text-xs text-slate-400">مستودع "{{ $warehouse['type'] === 'offer' ? 'عرض/أمانة' : 'عادي' }}" ناقص أحد حساباته المطلوبة — رتّبه من صفحة المستودعات</p>
                        </div>
                        <a href="{{ route('warehouses.index', ['edit' => $warehouse['id']]) }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">فتح المستودع</a>
                    </div>
                @endforeach

                @foreach ($data['posted_group_accounts'] as $account)
                    <div class="flex items-center gap-3 px-5 py-3.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-700"><i data-lucide="list-tree" class="h-4 w-4"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-800">{{ $account['code'] }} — {{ $account['name_ar'] }}</p>
                            <p class="text-xs text-slate-400">حساب مجموعة عليه ترحيل مباشر — راجعه من شجرة الحسابات</p>
                        </div>
                    </div>
                @endforeach

                @foreach ($data['inactive_linked_accounts'] as $account)
                    <div class="flex items-center gap-3 px-5 py-3.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-700"><i data-lucide="link-2-off" class="h-4 w-4"></i></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-800">{{ $account['code'] }} — {{ $account['name_ar'] }}</p>
                            <p class="text-xs text-slate-400">حساب معطّل لسه مرتبط بمستودع أو صندوق نشط — فصله أو فعّله من شجرة الحسابات</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if ($data['unbalanced_entry_rows']->isNotEmpty())
    <script>
        (function () {
            var modal = document.getElementById('imbalance-exception-modal');
            var form = document.getElementById('imbalance-exception-form');
            var summary = document.getElementById('imbalance-exception-summary');
            var reason = document.getElementById('imbalance-exception-reason');

            document.querySelectorAll('.js-open-imbalance-exception').forEach(function (button) {
                button.addEventListener('click', function () {
                    form.action = button.dataset.action;
                    summary.textContent = 'القيد ' + button.dataset.entryNo + ' — الفرق ' + button.dataset.difference;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    setTimeout(function () { reason.focus(); }, 50);
                });
            });

            document.querySelectorAll('.js-close-imbalance-exception').forEach(function (button) {
                button.addEventListener('click', function () {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                });
            });

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        })();
    </script>
@endif
@endsection
