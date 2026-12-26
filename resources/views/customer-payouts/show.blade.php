@extends('layouts.app')

@section('title', 'سند صرف '.$customerPayout->payout_no)

@section('content')
@php
    $paidAmount = $customerPayout->paidAmount();
    $remainingAmount = $customerPayout->remainingAmount();
    $completion = $customerPayout->completionPercentage();
    $settlementStatus = $customerPayout->settlementStatus();
    $statusPills = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-amber-300/25', 'bg-amber-300'],
        'unpaid' => ['غير مدفوع', 'bg-white/10 text-white/70 ring-white/15', 'bg-white/50'],
        'partial' => ['مدفوع جزئيًا', 'bg-sky-400/15 text-sky-100 ring-sky-300/25', 'bg-sky-300'],
        'paid' => ['مكتمل', 'bg-emerald-400/15 text-emerald-100 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-white/15', 'bg-white/40'],
    ];
    $statusPill = $statusPills[$settlementStatus];
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative">
            <a href="{{ route('customer-payouts.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white"><i data-lucide="arrow-right" class="h-3.5 w-3.5"></i> سندات صرف العملاء</a>
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight"><span class="text-[#D7DCE2]">#</span>{{ $customerPayout->payout_no }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}"><span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>{{ $statusPill[0] }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5"><i data-lucide="user" class="h-3.5 w-3.5"></i>{{ $customerPayout->partyName() }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>{{ $customerPayout->payout_date->format('Y/m/d') }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="gem" class="h-3.5 w-3.5"></i>{{ $customerPayout->lines->count() }} قطعة</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($customerPayout->status === 'posted' && $remainingAmount > 0)
                        <button type="button" data-open-payment-modal class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]"><i data-lucide="hand-coins" class="h-3.5 w-3.5"></i> دفع مبلغ آخر</button>
                    @endif
                    @if ($customerPayout->status === 'draft')
                        <form method="POST" action="{{ route('customer-payouts.post', $customerPayout) }}" data-confirm="ترحيل كامل مبلغ السند القديم؟">@csrf @method('PATCH')<button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520]"><i data-lucide="check-circle" class="h-3.5 w-3.5"></i> ترحيل كامل السند</button></form>
                        @if (current_employee_can_route('customer-payouts.edit'))
                        <a href="{{ route('customer-payouts.edit', $customerPayout) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white"><i data-lucide="pencil" class="h-3.5 w-3.5"></i> تعديل</a>
                        @endif
                    @endif
                    <a href="{{ route('customer-payouts.print', $customerPayout) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15"><i data-lucide="printer" class="h-3.5 w-3.5"></i> طباعة ملخص السند</a>
                </div>
            </div>
        </div>
    </section>

    @if (session('error'))<div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{{ session('error') }}</div>@endif
    @if (session('status'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-medium text-slate-500">إجمالي المستحق</p><p class="mt-1 text-lg font-extrabold text-slate-800">{{ number_format($customerPayout->total_amount, 2) }} ر.س</p></div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 shadow-sm"><p class="text-xs font-medium text-[#16856B]">إجمالي المدفوع</p><p class="mt-1 text-lg font-extrabold text-[#16856B]">{{ number_format($paidAmount, 2) }} ر.س</p></div>
        <div class="rounded-2xl border border-amber-100 bg-amber-50/40 p-4 shadow-sm"><p class="text-xs font-medium text-amber-700">المبلغ المتبقي</p><p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($remainingAmount, 2) }} ر.س</p></div>
        <div class="rounded-2xl border border-[#7F1D2D]/15 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between"><p class="text-xs font-medium text-slate-500">نسبة الاستكمال</p><p class="text-lg font-extrabold text-[#7F1D2D]">{{ number_format($completion, 0) }}%</p></div>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-l from-[#7F1D2D] to-[#A8B0BB]" style="width: {{ $completion }}%"></div></div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="package" class="h-4 w-4"></i></span><h2 class="text-sm font-bold text-slate-800">تفاصيل مستحقات القطع</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500"><tr><th class="px-5 py-3.5">القطعة</th><th class="px-5 py-3.5">التكلفة / نصيب الربح</th><th class="px-5 py-3.5">المستحق</th><th class="px-5 py-3.5">المدفوع</th><th class="px-5 py-3.5">المتبقي</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($customerPayout->lines as $line)
                        @php $item = $line->jewelryItem; $linePaid = $line->paidAmount(); $lineRemaining = $line->remainingAmount(); @endphp
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5"><p class="font-bold text-slate-800">{{ $item?->name ?: $item?->category?->name ?? '—' }}</p><p class="mt-0.5 font-mono text-[11px] text-[#7F1D2D]">{{ $item?->item_code }}</p></td>
                            <td class="px-5 py-3.5"><p class="font-semibold text-slate-600">التكلفة: {{ number_format($line->cost_amount ?? $line->amount, 2) }}</p>@if ($line->profit_share_percent !== null)<p class="mt-1 text-xs font-semibold text-[#16856B]">الربح ({{ number_format($line->profit_share_percent, 2) }}%): {{ number_format($line->profit_share_amount, 2) }}</p>@endif</td>
                            <td class="px-5 py-3.5 font-bold text-slate-700">{{ number_format($line->amount, 2) }}</td>
                            <td class="px-5 py-3.5 font-bold text-[#16856B]">{{ number_format($linePaid, 2) }}</td>
                            <td class="px-5 py-3.5 font-bold {{ $lineRemaining > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ number_format($lineRemaining, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="history" class="h-4 w-4"></i></span><div><h2 class="text-sm font-bold text-slate-800">سجل الدفعات</h2><p class="text-[11px] text-slate-400">كل دفعة لها قيد وطباعة مستقلة.</p></div></div>
            @if ($customerPayout->status === 'posted' && $remainingAmount > 0)<button type="button" data-open-payment-modal class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2 text-xs font-bold text-white hover:bg-[#681825]"><i data-lucide="plus" class="h-3.5 w-3.5"></i> دفع مبلغ آخر</button>@endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500"><tr><th class="px-5 py-3.5">رقم الدفعة</th><th class="px-5 py-3.5">التاريخ</th><th class="px-5 py-3.5">الصندوق</th><th class="px-5 py-3.5">المبلغ</th><th class="px-5 py-3.5">القيد</th><th class="px-5 py-3.5">أنشأها</th><th class="px-5 py-3.5">الإجراء</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customerPayout->payments->where('status', 'posted') as $payment)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#7F1D2D]">{{ $payment->payment_no }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $payment->payment_date->format('Y/m/d') }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $payment->cashAccount?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-extrabold text-[#16856B]">{{ number_format($payment->amount, 2) }} ر.س</td>
                            <td class="px-5 py-3.5">@if ($payment->journalEntry)<a href="{{ route('accounting.journal-entries.show', $payment->journalEntry) }}" class="font-mono text-xs font-bold text-sky-700 hover:underline">{{ $payment->journalEntry->entry_no }}</a>@elseif ($payment->payment_voucher_id && $payment->paymentVoucher)<a href="{{ route('accounting.payment-vouchers.show', $payment->paymentVoucher) }}" class="font-mono text-xs font-bold text-sky-700 hover:underline" title="دفعة من سند صرف — قيدها هو قيد السند">{{ $payment->paymentVoucher->voucher_no }}</a>@else<span class="text-slate-400">—</span>@endif</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $payment->createdBy?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5"><a href="{{ route('customer-payouts.payments.print', [$customerPayout, $payment]) }}" target="_blank" title="طباعة الدفعة" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700"><i data-lucide="printer" class="h-4 w-4"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">لا توجد دفعات مرحلة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

@if ($customerPayout->status === 'posted' && $remainingAmount > 0)
    <div id="payment-modal" class="fixed inset-0 z-[1100] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="payment-modal-title">
        <button type="button" data-close-payment-modal class="absolute inset-0 bg-slate-950/55 backdrop-blur-sm" aria-label="إغلاق"></button>
        <div class="relative z-10 w-full max-w-xl max-h-[calc(100vh-2rem)] overflow-y-auto rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div><h2 id="payment-modal-title" class="font-extrabold text-slate-800">دفع مبلغ آخر</h2><p class="mt-0.5 text-xs text-slate-400">المتبقي على السند {{ number_format($remainingAmount, 2) }} ر.س</p></div>
                <button type="button" data-close-payment-modal class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
            </div>
            <form method="POST" action="{{ route('customer-payouts.payments.pay', $customerPayout) }}" class="p-5">
                @csrf
                <div class="mb-5 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center text-xs">
                    <div><p class="text-slate-400">المستحق</p><p class="mt-1 font-extrabold text-slate-700">{{ number_format($customerPayout->total_amount, 2) }}</p></div>
                    <div><p class="text-slate-400">المدفوع</p><p class="mt-1 font-extrabold text-[#16856B]">{{ number_format($paidAmount, 2) }}</p></div>
                    <div><p class="text-slate-400">المتبقي</p><p class="mt-1 font-extrabold text-amber-700">{{ number_format($remainingAmount, 2) }}</p></div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الدفعة</label><input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" required class="{{ $field }}"></div>
                    <div><x-search-select id="additional_payment_cash" name="cash_account_id" label="الصندوق" :required="true" :selected="old('cash_account_id')" :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])" placeholder="اختر صندوق..." searchPlaceholder="ابحث..." /></div>
                    <div class="sm:col-span-2"><label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ الدفعة</label><input type="number" name="amount" value="{{ old('amount') }}" min="0.01" max="{{ number_format($remainingAmount, 2, '.', '') }}" step="0.01" required class="{{ $field }}" placeholder="الحد الأعلى {{ number_format($remainingAmount, 2) }}"></div>
                    <div class="sm:col-span-2"><label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label><textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea></div>
                </div>
                <div class="mt-5 flex justify-end gap-2"><button type="button" data-close-payment-modal class="rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 hover:bg-slate-100">إلغاء</button><button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#681825]"><i data-lucide="check-circle" class="h-4 w-4"></i> حفظ وترحيل الدفعة</button></div>
            </form>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('payment-modal');
        function openModal() { modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('overflow-hidden'); }
        function closeModal() { modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.classList.remove('overflow-hidden'); }
        document.querySelectorAll('[data-open-payment-modal]').forEach(function (button) { button.addEventListener('click', openModal); });
        modal.querySelectorAll('[data-close-payment-modal]').forEach(function (button) { button.addEventListener('click', closeModal); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') closeModal(); });
        @if (request()->boolean('pay') || session('open_payment_modal') || $errors->any()) openModal(); @endif
    });
    </script>
@endif
@endsection
