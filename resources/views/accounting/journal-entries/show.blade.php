@extends('layouts.app')

@section('title', 'قيد '.$journalEntry->entry_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
    ][$journalEntry->status];

    $totalDebit = $journalEntry->lines->sum('debit');
    $totalCredit = $journalEntry->lines->sum('credit');
    $difference = (float) $totalDebit - (float) $totalCredit;
    $isUnbalanced = abs($difference) > 0.01;
    if ($journalEntry->is_imbalance_exception) {
        $statusPill = ['استثناء معتمد', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'];
    }
@endphp

<div class="mx-auto max-w-[1100px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('accounting.journal-entries.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                القيود اليومية
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-mono text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $journalEntry->entry_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                        @if ($journalEntry->reversalOf)
                            <a href="{{ route('accounting.journal-entries.show', $journalEntry->reversalOf) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 transition hover:bg-white/15 hover:text-white">
                                <i data-lucide="undo-2" class="h-3 w-3"></i>
                                عكس للقيد {{ $journalEntry->reversalOf->entry_no }}
                            </a>
                        @endif
                        @if ($journalEntry->reversedBy)
                            <a href="{{ route('accounting.journal-entries.show', $journalEntry->reversedBy) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 transition hover:bg-white/15 hover:text-white">
                                <i data-lucide="undo-2" class="h-3 w-3"></i>
                                مُعكوس بالقيد {{ $journalEntry->reversedBy->entry_no }}
                            </a>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $journalEntry->entry_date->format('Y/m/d') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="book-text" class="h-3.5 w-3.5"></i>
                            {{ $journalEntry->sourceLabel() }}
                        </span>
                        @if ($journalEntry->description)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($journalEntry->description, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('accounting.journal-entries.print', $journalEntry) }}" target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
                    @if ($journalEntry->status === 'draft')
                        @if ($journalEntry->isManualEntry() && ! $journalEntry->reversal_of_entry_id)
                            @if (current_employee_can_route('accounting.journal-entries.edit'))
                            <a href="{{ route('accounting.journal-entries.edit', $journalEntry) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                تعديل المسودة
                            </a>
                            @endif
                        @endif
                        <a href="#cancel-journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                            <i data-lucide="circle-x" class="h-3.5 w-3.5"></i>
                            إلغاء القيد
                        </a>
                        @if (! $isUnbalanced)
                            <form method="POST" action="{{ route('accounting.journal-entries.post', $journalEntry) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                    ترحيل القيد
                                </button>
                            </form>
                        @endif
                    @elseif ($journalEntry->isManualEntry() && $journalEntry->status === 'posted' && ! $journalEntry->reversedBy)
                        <form method="POST" action="{{ route('accounting.journal-entries.reverse', $journalEntry) }}" data-confirm="إنشاء قيد عكسي لهذا القيد وترحيله فورًا؟ لا يمكن التراجع عن هذا الإجراء.">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                                عكس القيد
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ $errors->first() }}
        </div>
    @endif

    @if ($journalEntry->status === 'canceled')
        <section class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"><i data-lucide="circle-x" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-red-900">هذه المسودة ملغاة</h2>
                    <p class="mt-1 text-sm leading-6 text-red-800">{{ $journalEntry->cancellation_reason }}</p>
                    <p class="mt-2 text-xs text-red-600">
                        ألغاها {{ $journalEntry->canceledBy?->name ?: 'مستخدم النظام' }}
                        @if ($journalEntry->canceled_at)
                            — {{ $journalEntry->canceled_at->format('Y-m-d H:i') }}
                        @endif
                    </p>
                </div>
            </div>
        </section>
    @endif

    @if ($journalEntry->status === 'draft')
        <section id="cancel-journal-entry" class="scroll-mt-5 rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"><i data-lucide="circle-x" class="h-5 w-5"></i></span>
                <div class="flex-1">
                    <h2 class="font-extrabold text-red-900">إلغاء مسودة القيد</h2>
                    <p class="mt-1 text-xs leading-5 text-red-700">سيتم تغيير حالة القيد إلى ملغى ولن يمكن تعديله أو ترحيله. لا يتم إنشاء قيد عكسي.</p>
                    @if (current_employee_can_route('accounting.journal-entries.cancel'))
                    <form method="POST" action="{{ route('accounting.journal-entries.cancel', $journalEntry) }}" class="mt-4 space-y-3" data-confirm="هل أنت متأكد من إلغاء مسودة هذا القيد؟">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="cancellation_reason" class="mb-1.5 block text-xs font-bold text-red-900">سبب الإلغاء</label>
                            <textarea id="cancellation_reason" name="cancellation_reason" rows="3" required minlength="5" maxlength="2000" placeholder="اكتب سبب إلغاء القيد..." class="w-full rounded-xl border border-red-200 bg-white px-3.5 py-3 text-sm text-slate-700 outline-none transition focus:border-red-400 focus:ring-4 focus:ring-red-100">{{ old('cancellation_reason') }}</textarea>
                            @error('cancellation_reason') <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-red-800">
                            <i data-lucide="circle-x" class="h-4 w-4"></i>
                            تأكيد إلغاء المسودة
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($journalEntry->status === 'draft' && $isUnbalanced)
        <section class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"><i data-lucide="scale" class="h-5 w-5"></i></span>
                <div class="flex-1">
                    <h2 class="font-extrabold text-red-900">المسودة غير متوازنة</h2>
                    <p class="mt-1 text-sm leading-6 text-red-800">الفرق الحالي {{ number_format($difference, 2) }}. لا يمكن ترحيل مسودة غير متوازنة أو اعتمادها كاستثناء؛ عدّل أسطرها أولًا حتى يتساوى المدين والدائن.</p>
                </div>
            </div>
        </section>
    @elseif ($journalEntry->is_imbalance_exception)
        <section class="rounded-2xl border border-amber-300 bg-amber-50 p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><i data-lucide="shield-check" class="h-5 w-5"></i></span>
                <div>
                    <h2 class="font-extrabold text-amber-900">استثناء عدم توازن معتمد</h2>
                    <p class="mt-1 text-sm leading-6 text-amber-800">{{ $journalEntry->imbalance_exception_reason }}</p>
                    <p class="mt-2 text-xs text-amber-700">الفرق: <strong>{{ number_format((float) $journalEntry->imbalance_exception_difference, 2) }}</strong> — اعتمده {{ $journalEntry->imbalanceExceptionApprovedBy->name ?? '—' }} في {{ $journalEntry->imbalance_exception_approved_at?->format('Y/m/d h:i A') }}</p>
                </div>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[300px_minmax(0,1fr)]">
        {{-- الإحصائيات والمعلومات --}}
        <div class="space-y-3 lg:sticky lg:top-5">
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="list" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">عدد الأسطر</p>
                    <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $journalEntry->lines->count() }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="arrow-down-to-line" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">إجمالي مدين</p>
                    <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($totalDebit, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                    <i data-lucide="arrow-up-from-line" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">إجمالي دائن</p>
                    <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($totalCredit, 2) }}</p>
                </div>
            </div>

            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="file-text" class="h-4 w-4"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">معلومات القيد</h2>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500">المصدر</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $journalEntry->sourceLabel() }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">الفترة المحاسبية</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $journalEntry->period->name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">أنشأه</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $journalEntry->createdBy->name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ $journalEntry->status === 'posted' ? 'رحّله' : 'تاريخ الترحيل' }}</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">
                            @if ($journalEntry->status === 'posted')
                                {{ $journalEntry->postedBy->name ?? '—' }} — {{ $journalEntry->posted_at?->format('Y/m/d h:i A') }}
                            @else
                                —
                            @endif
                        </p>
                    </div>
                    @if ($journalEntry->description)
                        <div>
                            <p class="text-xs font-medium text-slate-500">الوصف</p>
                            <p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">{{ $journalEntry->description }}</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- أسطر القيد --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="book-text" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">أسطر القيد</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">الحساب</th>
                            <th class="px-5 py-3.5">وصف السطر</th>
                            <th class="px-5 py-3.5">مدين</th>
                            <th class="px-5 py-3.5">دائن</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($journalEntry->lines as $line)
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5 text-slate-700">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ $line->account->code }}</span>
                                    {{ $line->account->name_ar }}
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $line->description ?: '—' }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $line->debit > 0 ? number_format($line->debit, 2) : '—' }}</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $line->credit > 0 ? number_format($line->credit, 2) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50/80 text-sm font-extrabold text-slate-800">
                        <tr>
                            <td colspan="2" class="px-5 py-3.5">الإجمالي</td>
                            <td class="px-5 py-3.5">{{ number_format($totalDebit, 2) }}</td>
                            <td class="px-5 py-3.5">{{ number_format($totalCredit, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
@endsection
