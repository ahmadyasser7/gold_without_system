@extends('layouts.app')

@php
    $isReceipt = $voucherType === 'receipt';
    $title = $isReceipt ? 'تفاصيل سند القبض' : 'تفاصيل سند الصرف';
    $indexRoute = $isReceipt ? 'accounting.receipt-vouchers.index' : 'accounting.payment-vouchers.index';
    $printRoute = $isReceipt ? 'accounting.receipt-vouchers.print' : 'accounting.payment-vouchers.print';
    $partyType = $isReceipt ? $voucher->payer_type : $voucher->payee_type;
    $partyName = $isReceipt ? $voucher->payerLabel() : $voucher->payeeLabel();
    $partyTypeLabels = ['customer' => 'عميل', 'supplier' => 'مورد', 'employee' => 'موظف', 'other' => 'جهة أخرى'];
    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-100 text-amber-800'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-100 text-emerald-800'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-200 text-slate-600'],
    ];
    $status = $statusStyles[$voucher->status] ?? ['label' => $voucher->status, 'class' => 'bg-slate-100 text-slate-700'];
    $employeePaymentLabels = ['salary' => 'راتب', 'advance' => 'سلفة', 'custody' => 'عهدة', 'expense_reimbursement' => 'تعويض مصروف'];

    // الإرجاع (ترحيل عكسي): سند القبض يُرجَع بسند صرف عكسي، وسند الصرف بسند قبض عكسي، والسند العكسي نفسه لا يُرجَع.
    $isReturned = $isReceipt ? (bool) $voucher->return_payment_voucher_id : (bool) $voucher->return_receipt_voucher_id;
    $returnVoucher = $isReceipt ? $voucher->returnPaymentVoucher : $voucher->returnReceiptVoucher;
    $returnVoucherRoute = $isReceipt ? 'accounting.payment-vouchers.show' : 'accounting.receipt-vouchers.show';
    $returnedReceipt = $isReceipt ? null : $voucher->returnedReceiptVoucher;
    $returnBlockReason = $isReceipt ? $voucher->returnBlockReason() : null;
    $returnAction = null;
    if ($isReceipt) {
        if (! $isReturned && $returnBlockReason === null) {
            $returnAction = ['url' => route('accounting.receipt-vouchers.reverse', $voucher), 'confirm' => 'إنشاء سند صرف عكسي لإرجاع سند القبض؟'];
        }
    } elseif ($voucher->status === 'posted' && ! $isReturned && ! $returnedReceipt && in_array($voucher->payee_type, ['customer', 'other'], true)) {
        $returnAction = ['url' => route('accounting.payment-vouchers.return-receipt', $voucher), 'confirm' => 'إنشاء سند قبض عكسي لإرجاع سند الصرف؟'];
    }
    $showReturnHint = $isReceipt && $voucher->status === 'posted' && ! $isReturned && $returnBlockReason !== null;
@endphp

@section('title', $title)

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-6 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route($indexRoute) }}" class="mb-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white/65 transition hover:text-white">
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    العودة إلى قائمة السندات
                </a>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-[#D7DCE2]">
                        <i data-lucide="{{ $isReceipt ? 'arrow-down-to-line' : 'arrow-up-from-line' }}" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <h1 class="text-xl font-extrabold sm:text-2xl">{{ $title }}</h1>
                        <p class="mt-1 font-mono text-xs text-white/65" dir="ltr">{{ $voucher->voucher_no }}</p>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1.5 text-xs font-extrabold {{ $status['class'] }}">{{ $status['label'] }}</span>
                @if ($isReturned)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-800" data-testid="returned-badge">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i> مُرجَع
                    </span>
                @elseif ($returnedReceipt)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-800" data-testid="return-of-receipt-badge">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i> إرجاع لسند قبض
                    </span>
                @endif
                <a href="{{ route($printRoute, $voucher) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold transition hover:bg-white/15">
                    <i data-lucide="printer" class="h-4 w-4"></i> طباعة
                </a>
                @if ($returnAction)
                    <form method="POST" action="{{ $returnAction['url'] }}" data-confirm="{{ $returnAction['confirm'] }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-bold transition hover:bg-white/15">
                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i> إرجاع السند
                        </button>
                    </form>
                @endif
                @if ($voucher->status !== 'canceled' && ! $isReturned && ! $returnedReceipt)
                    <a href="{{ route($indexRoute, ['edit' => $voucher->id]) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                        <i data-lucide="pencil" class="h-4 w-4"></i> تعديل السند
                    </a>
                @endif
            </div>
        </div>
        @if ($showReturnHint)
            <p class="relative mt-4 flex items-start gap-1.5 border-t border-white/15 pt-3 text-[11px] leading-5 text-white/65" data-testid="return-block-reason">
                <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                <span>سبب عدم إتاحة الإرجاع: {{ $returnBlockReason }}</span>
            </p>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 class="font-extrabold text-slate-800">بيانات السند</h2>
            <p class="mt-1 text-xs text-slate-400">جميع البيانات المالية والتشغيلية المسجلة على السند.</p>
        </div>
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['رقم السند', $voucher->voucher_no, true],
                ['تاريخ السند', $voucher->voucher_date?->format('Y-m-d') ?? '—', true],
                ['نوع الطرف', $partyTypeLabels[$partyType] ?? $partyType, false],
                [$isReceipt ? 'المستلم منه' : 'المصروف إليه', $partyName, false],
                [$isReceipt ? 'الصندوق المستلم' : 'الصندوق الصارف', $voucher->cashAccount?->name ?? '—', false],
                ['الحساب المقابل', $voucher->counterAccount ? $voucher->counterAccount->code.' - '.$voucher->counterAccount->name_ar : '—', false],
                ['طريقة الدفع', $methodLabels[$voucher->method] ?? $voucher->method, false],
                ['المبلغ', number_format((float) $voucher->amount, 2).' ر.س', true],
                ['المرجع', $voucher->reference ?: '—', false],
            ] as [$label, $value, $ltr])
                <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                    <dt class="text-xs font-semibold text-slate-400">{{ $label }}</dt>
                    <dd class="mt-1.5 text-sm font-bold text-slate-700" @if($ltr) dir="ltr" @endif>{{ $value }}</dd>
                </div>
            @endforeach
            @if (! $isReceipt && $partyType === 'employee')
                <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                    <dt class="text-xs font-semibold text-slate-400">نوع دفعة الموظف</dt>
                    <dd class="mt-1.5 text-sm font-bold text-slate-700">{{ $employeePaymentLabels[$voucher->employee_payment_type] ?? '—' }}</dd>
                </div>
            @endif
            <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                <dt class="text-xs font-semibold text-slate-400">تاريخ الترحيل</dt>
                <dd class="mt-1.5 text-sm font-bold text-slate-700" dir="ltr">{{ $voucher->posted_at?->format('Y-m-d H:i') ?? '—' }}</dd>
            </div>
            <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                <dt class="text-xs font-semibold text-slate-400">القيد المحاسبي</dt>
                <dd class="mt-1.5 text-sm font-bold">
                    @if ($voucher->journalEntry)
                        <a href="{{ route('accounting.journal-entries.show', $voucher->journalEntry) }}" class="font-mono text-sky-700 hover:underline" dir="ltr">{{ $voucher->journalEntry->entry_no }}</a>
                    @else
                        <span class="text-slate-400">—</span>
                    @endif
                </dd>
            </div>
            @if ($isReturned)
                <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                    <dt class="text-xs font-semibold text-slate-400">{{ $isReceipt ? 'سند صرف الإرجاع' : 'سند قبض الإرجاع' }}</dt>
                    <dd class="mt-1.5 text-sm font-bold">
                        @if ($returnVoucher)
                            <a href="{{ route($returnVoucherRoute, $returnVoucher) }}" class="font-mono text-sky-700 hover:underline" dir="ltr">{{ $returnVoucher->voucher_no }}</a>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </dd>
                </div>
                <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                    <dt class="text-xs font-semibold text-slate-400">تاريخ الإرجاع</dt>
                    <dd class="mt-1.5 text-sm font-bold text-slate-700" dir="ltr">{{ $voucher->returned_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
            @endif
            @if ($returnedReceipt)
                <div class="border-b border-slate-100 px-5 py-4 sm:border-l sm:px-6">
                    <dt class="text-xs font-semibold text-slate-400">هذا السند إرجاع لسند القبض</dt>
                    <dd class="mt-1.5 text-sm font-bold">
                        <a href="{{ route('accounting.receipt-vouchers.show', $returnedReceipt) }}" class="font-mono text-sky-700 hover:underline" dir="ltr">{{ $returnedReceipt->voucher_no }}</a>
                    </dd>
                </div>
            @endif
        </dl>
        <div class="px-5 py-5 sm:px-6">
            <h3 class="text-xs font-semibold text-slate-400">الملاحظات</h3>
            <p class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $voucher->notes ?: 'لا توجد ملاحظات.' }}</p>
        </div>
    </section>

    @if (! $isReceipt && isset($linkedItems) && $linkedItems->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-testid="linked-items">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-extrabold text-slate-800">القطع المسددة بهذا السند</h2>
                <p class="mt-1 text-xs text-slate-400">تسوية المستحق على القطع مبنية على هذا السند، ولا قيد إضافي لها: قيد السند هو القيد.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr><th class="px-5 py-3">القطعة</th><th class="px-5 py-3">الاسم</th><th class="px-5 py-3">المبلغ المسدد</th><th class="px-5 py-3">حالة القطعة الآن</th><th class="px-5 py-3">سند التسوية</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($linkedItems as $linked)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs font-bold text-slate-700">{{ $linked['code'] }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $linked['name'] ?: '—' }}</td>
                                <td class="px-5 py-3 font-extrabold tabular-nums text-[#16856B]">{{ number_format($linked['amount'], 2) }} ر.س</td>
                                <td class="px-5 py-3 text-xs font-bold text-slate-600">{{ $linked['status_label'] }}</td>
                                <td class="px-5 py-3"><a href="{{ route('customer-payouts.show', $linked['payout_id']) }}" class="font-mono text-xs text-sky-700 hover:underline">{{ $linked['payout_no'] }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
