@extends('layouts.app')

@section('title', 'مصروف — '.$expense->categoryLabel())

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-expense-show-hero", "title": "رأس المصروف", "description": "يعرض التصنيف وحالة المصروف (مسودة / مُرحّل / ملغى) وحالة السداد وتاريخه. وهو مسودة تظهر أزرار التعديل والإلغاء، ويترحّل محاسبيًا تلقائيًا عند إقفال المعرض."},
    {"id": "exhibition-expense-show-summary", "title": "ملخص المبالغ", "description": "المبلغ والضريبة والإجمالي والمتبقي للسداد. المتبقي يظهر بالأحمر ما دام هناك مبلغ غير مسدد."},
    {"id": "exhibition-expense-show-info", "title": "معلومات المصروف", "description": "الحساب المحاسبي المرتبط بالتصنيف، والصندوق المستخدم عند الدفع الفوري، ومن أنشأ المصروف، والملاحظات إن وُجدت."},
    {"id": "exhibition-expense-show-add-payment", "title": "تسديد دفعة إضافية", "description": "يظهر فقط للمصروف المُرحّل الذي بقي عليه متبقٍ. أدخل تاريخ الدفعة والمبلغ (لا يزيد عن المتبقي) والصندوق، وكلها إلزامية."}
]
</script>
@endpush
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$expense->status];
    $paymentStyles = [
        'unpaid' => ['label' => 'غير مسدد', 'class' => 'bg-red-50 text-red-700'],
        'partial' => ['label' => 'مسدد جزئيًا', 'class' => 'bg-amber-50 text-amber-700'],
        'paid' => ['label' => 'مسدد بالكامل', 'class' => 'bg-emerald-50 text-[#16856B]'],
    ][$expense->payment_status];
@endphp

<div class="mx-auto max-w-[1100px] space-y-5">
    <section data-onboarding-id="exhibition-expense-show-hero" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('exhibitions.expenses.index', $exhibition) }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                مصاريف المعرض
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">{{ $expense->categoryLabel() }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $paymentStyles['class'] }}">{{ $paymentStyles['label'] }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i> {{ $expense->expense_date->format('Y/m/d') }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="building-2" class="h-3.5 w-3.5"></i> {{ $exhibition->name }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($expense->status === 'draft')
                        <span class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white/80">
                            <i data-lucide="info" class="h-3.5 w-3.5"></i>
                            يترحّل محاسبيًا تلقائيًا عند إقفال المعرض
                        </span>
                        @if (current_employee_can_route('exhibitions.expenses.edit'))
                        <a href="{{ route('exhibitions.expenses.edit', [$exhibition, $expense]) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @if (current_employee_can_route('exhibitions.expenses.cancel'))
                        <form method="POST" action="{{ route('exhibitions.expenses.cancel', [$exhibition, $expense]) }}" data-confirm="إلغاء هذا المصروف؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @endif
                    @if ($expense->journalEntry)
                        <a href="#journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                            القيد المحاسبي
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (session('error'))
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    <section data-onboarding-id="exhibition-expense-show-summary" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">المبلغ</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($expense->amount, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">الضريبة</p>
            <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($expense->tax_amount, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">الإجمالي</p>
            <p class="mt-1 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($expense->total(), 2) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">المتبقي</p>
            <p class="mt-1 text-lg font-extrabold {{ $expense->remaining() > 0 ? 'text-red-600' : 'text-[#16856B]' }}">{{ number_format($expense->remaining(), 2) }}</p>
        </div>
    </section>

    <section data-onboarding-id="exhibition-expense-show-info" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="file-text" class="h-4 w-4"></i></span>
            <h2 class="text-sm font-bold text-slate-800">معلومات المصروف</h2>
        </div>
        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs font-medium text-slate-500">الحساب المحاسبي</p>
                <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $expense->account->code }} — {{ $expense->account->name_ar }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">الصندوق (عند الدفع الفوري)</p>
                <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $expense->cashAccount->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">أنشأه</p>
                <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $expense->createdBy->name ?? '—' }}</p>
            </div>
            @if ($expense->notes)
                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium text-slate-500">ملاحظات</p>
                    <p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">{{ $expense->notes }}</p>
                </div>
            @endif
        </div>
    </section>

    @if ($expense->status === 'posted' && $expense->remaining() > 0)
        <section data-onboarding-id="exhibition-expense-show-add-payment" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="banknote" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">تسديد دفعة إضافية</h2>
            </div>
            <form method="POST" action="{{ route('exhibitions.expenses.add-payment', [$exhibition, $expense]) }}" class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الدفعة</label>
                    <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none transition focus:border-[#A8B0BB]">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ (المتبقي {{ number_format($expense->remaining(), 2) }})</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $expense->remaining() }}" name="amount" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none transition focus:border-[#A8B0BB]">
                </div>
                <div>
                    <x-search-select name="cash_account_id" label="الصندوق" :required="true"
                        :selected="old('cash_account_id')"
                        :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                        placeholder="اختر صندوق..." searchPlaceholder="ابحث..." />
                </div>
                <div class="flex items-end">
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        تسجيل الدفعة
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if ($expense->payments->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="history" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">سجل الدفعات</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($expense->payments as $payment)
                    <div class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="text-xs text-slate-500">{{ $payment->payment_date->format('Y/m/d') }}</span>
                        <span class="text-xs text-slate-500">{{ $payment->cashAccount->name }}</span>
                        <span class="font-bold text-slate-700">{{ number_format($payment->amount, 2) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($expense->journalEntry)
        <section id="journal-entry" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="book-open" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">القيد المحاسبي {{ $expense->journalEntry->entry_no }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">الحساب</th>
                            <th class="px-5 py-3">مدين</th>
                            <th class="px-5 py-3">دائن</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($expense->journalEntry->lines as $jl)
                            <tr>
                                <td class="px-5 py-2.5 text-slate-700">{{ $jl->account->code }} — {{ $jl->account->name_ar }}</td>
                                <td class="px-5 py-2.5 font-semibold text-slate-700">{{ $jl->debit > 0 ? number_format($jl->debit, 2) : '—' }}</td>
                                <td class="px-5 py-2.5 font-semibold text-slate-700">{{ $jl->credit > 0 ? number_format($jl->credit, 2) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
