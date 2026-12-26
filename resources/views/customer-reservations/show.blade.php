@extends('layouts.app')

@section('title', 'حجز '.$reservation->reservation_no)

@section('content')
@php
    $statusPill = [
        'active' => ['نشط', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'partially_refunded' => ['مسترد جزئيًا', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'purchased' => ['تم الشراء', 'bg-sky-400/15 text-sky-100 ring-1 ring-sky-300/25', 'bg-sky-300'],
        'refunded' => ['مسترد بالكامل', 'bg-white/10 text-white/70 ring-1 ring-white/15', 'bg-white/50'],
        'canceled' => ['ملغى', 'bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
    ][$reservation->status] ?? [$reservation->status, 'bg-white/10 text-white/70 ring-1 ring-white/15', 'bg-white/50'];

    $canAct = in_array($reservation->status, ['active', 'partially_refunded'], true);
    $isExpired = $canAct && $reservation->expires_at->isPast();
    if ($isExpired) {
        $statusPill = ['منتهي المدة', 'bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'];
    }

    $methodLabels = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    $paymentAllocations = collect($reservation->payment_allocations ?? []);
    $isMixedPayment = $paymentAllocations->count() > 1;
    $remainingDeposit = (float) $reservation->remainingDeposit();
    $remainingPrice = $reservation->remainingPrice();
    $item = $reservation->jewelryItem;
    $itemName = $item->name ?: $item->category?->name ?: 'قطعة مجوهرات';
    $partyPhone = $reservation->customer?->phone ?: $reservation->walk_in_phone;
    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'reserved' => 'bg-amber-50 text-amber-700',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];
    $reservationStart = $reservation->created_at->timestamp;
    $reservationEnd = $reservation->expires_at->timestamp;
    $currentTime = now()->timestamp;
    $reservationDuration = max(1, $reservationEnd - $reservationStart);
    $elapsedDuration = max(0, min($reservationDuration, $currentTime - $reservationStart));
    $progressPercent = (int) round(($elapsedDuration / $reservationDuration) * 100);
    $durationLabel = function (int $seconds): string {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return collect([
            $days > 0 ? $days.' يوم' : null,
            $hours > 0 ? $hours.' ساعة' : null,
            $days === 0 && $minutes > 0 ? $minutes.' دقيقة' : null,
        ])->filter()->take(2)->implode(' و ') ?: 'أقل من دقيقة';
    };
    $timeStatusLabel = $isExpired
        ? 'انتهت المدة منذ '.$durationLabel($currentTime - $reservationEnd)
        : 'متبقي '.$durationLabel($reservationEnd - $currentTime);
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('customer-reservations.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                حجوزات العربون
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]"><span class="text-[#D7DCE2]">#</span>{{ $reservation->reservation_no }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>{{ $statusPill[0] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80">
                            <i data-lucide="shield-check" class="h-3 w-3"></i>
                            {{ $reservation->refundable ? 'قابل للاسترداد' : 'غير قابل للاسترداد' }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5"><i data-lucide="user" class="h-3.5 w-3.5"></i>{{ $reservation->partyName() }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>{{ $reservation->created_at->format('Y/m/d') }}</span>
                        <span class="flex items-center gap-1.5 {{ $isExpired ? 'font-bold text-red-200' : '' }}"><i data-lucide="clock-3" class="h-3.5 w-3.5"></i>الحجز حتى {{ $reservation->expires_at->format('Y/m/d h:i A') }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="gem" class="h-3.5 w-3.5"></i>{{ $item->item_code }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if (! $canAct && $reservation->salesInvoice)
                        <a href="{{ route('sales-invoices.show', $reservation->salesInvoice) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                            <i data-lucide="receipt-text" class="h-3.5 w-3.5"></i>عرض فاتورة البيع
                        </a>
                    @endif
                    <a href="{{ route('customer-reservations.print', $reservation) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>طباعة
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if (session('error') || $errors->any())
        <div class="flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <div>{{ session('error') ?: $errors->first() }}</div>
        </div>
    @endif

    <section id="reservation-actions" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isExpired ? 'bg-red-50 text-red-700' : 'bg-[#7F1D2D]/[0.07] text-[#7F1D2D]' }}">
                    <i data-lucide="{{ $isExpired ? 'clock-alert' : 'timer' }}" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">المدة الزمنية للحجز</h2>
                    <p class="mt-0.5 text-xs font-semibold {{ $isExpired ? 'text-red-600' : 'text-slate-400' }}">{{ $timeStatusLabel }}</p>
                </div>
            </div>

            @if ($canAct)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('sales-invoices.create', ['customer_reservation' => $reservation->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-[#681825]">
                        <i data-lucide="shopping-bag" class="h-3.5 w-3.5"></i>إصدار فاتورة بيع
                    </a>
                    <button type="button" data-reservation-panel-toggle="extend" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                        <i data-lucide="calendar-plus" class="h-3.5 w-3.5"></i>تمديد الحجز
                    </button>
                    @if ($remainingPrice > 0)
                        <button type="button" data-reservation-panel-toggle="payment" class="inline-flex items-center gap-1.5 rounded-xl border border-[#7F1D2D]/25 bg-[#7F1D2D]/[0.06] px-4 py-2.5 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">
                            <i data-lucide="plus-circle" class="h-3.5 w-3.5"></i>إضافة دفعة
                        </button>
                    @endif
                    @if ($reservation->refundable && $remainingDeposit > 0)
                        <button type="button" data-reservation-panel-toggle="refund" class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-700 transition hover:bg-red-100">
                            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>استرداد العربون
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <div class="px-5 py-5">
            <div class="relative h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="absolute inset-y-0 right-0 rounded-full transition-all duration-500 {{ $isExpired ? 'bg-red-500' : ($progressPercent >= 75 ? 'bg-amber-500' : 'bg-[#16856B]') }}" style="width: {{ $progressPercent }}%"></div>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-3 text-xs">
                <div><p class="text-slate-400">بداية الحجز</p><p class="mt-1 font-bold tabular-nums text-slate-700">{{ $reservation->created_at->format('Y/m/d H:i') }}</p></div>
                <div class="text-center"><p class="text-slate-400">المدة المنقضية</p><p class="mt-1 font-extrabold {{ $isExpired ? 'text-red-700' : 'text-[#7F1D2D]' }}">{{ $progressPercent }}%</p></div>
                <div class="text-left"><p class="text-slate-400">نهاية الحجز</p><p class="mt-1 font-bold tabular-nums {{ $isExpired ? 'text-red-700' : 'text-slate-700' }}">{{ $reservation->expires_at->format('Y/m/d H:i') }}</p></div>
            </div>

            @if ($isExpired)
                <div class="mt-4 flex items-start gap-2 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-xs leading-6 text-red-800">
                    <i data-lucide="circle-alert" class="mt-1 h-4 w-4 shrink-0"></i>
                    <p><span class="font-extrabold">انتهت مدة الحجز.</span> حاليًا تبقى القطعة محجوزة ويبقى العربون قائمًا حتى ينفّذ المستخدم إجراءً يدويًا: تمديد الحجز، إصدار فاتورة البيع، أو استرداد العربون إذا كان قابلًا للاسترداد.</p>
                </div>
            @endif

            @if ($canAct)
                <div data-reservation-panel="extend" class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 {{ $errors->has('expires_at') ? '' : 'hidden' }}">
                    <form method="POST" action="{{ route('customer-reservations.extend', $reservation) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf @method('PATCH')
                        <label class="min-w-0 flex-1"><span class="mb-1.5 block text-xs font-semibold text-slate-600">التاريخ والوقت الجديدان</span><input type="datetime-local" name="expires_at" value="{{ old('expires_at', $reservation->expires_at->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-[#7F1D2D] focus:ring-2 focus:ring-[#7F1D2D]/10" required></label>
                        <button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700"><i data-lucide="clock-3" class="h-4 w-4"></i>حفظ التمديد</button>
                    </form>
                </div>

                @if ($remainingPrice > 0)
                    <div data-reservation-panel="payment" class="mt-4 rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.03] p-4 {{ $errors->hasAny(['amount', 'cash_account_id', 'method', 'notes']) && old('_panel') === 'payment' ? '' : 'hidden' }}">
                        <form method="POST" action="{{ route('customer-reservations.payments.store', $reservation) }}" data-confirm="سيتم إنشاء سند قبض مستقل مُرحّل لهذه الدفعة. هل تريد المتابعة؟">
                            @csrf
                            <input type="hidden" name="_panel" value="payment">
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ الدفعة</span><input type="number" step="0.01" min="0.01" max="{{ $remainingPrice }}" name="amount" value="{{ old('_panel') === 'payment' ? old('amount') : '' }}" placeholder="حتى {{ number_format($remainingPrice, 2) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#7F1D2D] focus:ring-2 focus:ring-[#7F1D2D]/10" required></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">الحساب المستلم</span><select name="cash_account_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#7F1D2D]" required>@foreach ($cashAccounts as $account)<option value="{{ $account->id }}" @selected((string) old('cash_account_id') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة الدفع</span><select name="method" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#7F1D2D]"><option value="cash" @selected(old('method') === 'cash')>نقدًا</option><option value="transfer" @selected(old('method') === 'transfer')>تحويل بنكي</option><option value="card" @selected(old('method') === 'card')>شبكة</option></select></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظة (اختياري)</span><input name="notes" value="{{ old('_panel') === 'payment' ? old('notes') : '' }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#7F1D2D]"></label>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-3"><p class="text-xs text-[#7F1D2D]">المتبقي على العميل: <span class="font-extrabold">{{ number_format($remainingPrice, 2) }} ر.س</span></p><button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]"><i data-lucide="receipt" class="h-4 w-4"></i>حفظ الدفعة وإنشاء سند قبض</button></div>
                        </form>
                    </div>
                @endif

                @if ($reservation->refundable && $remainingDeposit > 0)
                    <div data-reservation-panel="refund" class="mt-4 rounded-xl border border-red-100 bg-red-50/50 p-4 {{ $errors->hasAny(['amount', 'cash_account_id', 'method', 'reason']) && old('_panel') !== 'payment' ? '' : 'hidden' }}">
                        <form method="POST" action="{{ route('customer-reservations.refund', $reservation) }}" data-confirm="سيتم إنشاء سند صرف مُرحّل. هل تريد المتابعة؟">
                            @csrf @method('PATCH')
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ الاسترداد</span><input type="number" step="0.01" min="0.01" max="{{ $remainingDeposit }}" name="amount" value="{{ old('amount', $remainingDeposit) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-red-400 focus:ring-2 focus:ring-red-100" required></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">الحساب المالي</span><select name="cash_account_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-red-400" required>@foreach ($cashAccounts as $account)<option value="{{ $account->id }}" @selected((string) old('cash_account_id') === (string) $account->id)>{{ $account->name }}</option>@endforeach</select></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة الاسترداد</span><select name="method" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-red-400"><option value="cash" @selected(old('method') === 'cash')>نقدًا</option><option value="transfer" @selected(old('method') === 'transfer')>تحويل بنكي</option><option value="card" @selected(old('method') === 'card')>شبكة</option></select></label>
                                <label><span class="mb-1.5 block text-xs font-semibold text-slate-600">السبب (اختياري)</span><input name="reason" value="{{ old('reason') }}" placeholder="مثال: طلب العميل" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-red-400"></label>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-3"><p class="text-xs text-red-700">المتاح للاسترداد: <span class="font-extrabold">{{ number_format($remainingDeposit, 2) }} ر.س</span></p><button class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-700"><i data-lucide="receipt" class="h-4 w-4"></i>استرداد وإنشاء سند صرف</button></div>
                        </form>
                    </div>
                @endif
            @endif
        </div>
    </section>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <div class="space-y-3">
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="tag" class="h-5 w-5"></i></span>
                <div><p class="text-xs font-medium text-slate-500">السعر المتفق عليه</p><p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($reservation->agreed_price, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="hand-coins" class="h-5 w-5"></i></span>
                <div><p class="text-xs font-medium text-slate-500">{{ $reservation->payments->isNotEmpty() ? 'إجمالي العربون المدفوع' : 'العربون الأصلي' }}</p><p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($reservation->deposit_amount, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
            </div>
            @if ((float) $reservation->deposit_applied > 0)
                <div class="flex items-center gap-3 rounded-2xl border border-sky-100 bg-sky-50 p-4 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><i data-lucide="badge-check" class="h-5 w-5"></i></span>
                    <div><p class="text-xs font-medium text-sky-700">المستخدم في فاتورة البيع</p><p class="mt-0.5 text-lg font-extrabold text-sky-800">{{ number_format($reservation->deposit_applied, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
                </div>
            @endif
            <div class="flex items-center gap-3 rounded-2xl border border-red-100 bg-red-50/60 p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"><i data-lucide="undo-2" class="h-5 w-5"></i></span>
                <div><p class="text-xs font-medium text-slate-500">المبلغ المسترد</p><p class="mt-0.5 text-lg font-extrabold text-red-700">{{ number_format($reservation->deposit_refunded, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]"><i data-lucide="wallet" class="h-5 w-5"></i></span>
                <div><p class="text-xs font-medium text-slate-500">رصيد العربون المتاح</p><p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($remainingDeposit, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-amber-100 bg-amber-50/60 p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><i data-lucide="hourglass" class="h-5 w-5"></i></span>
                <div><p class="text-xs font-medium text-slate-500">المتبقي على العميل</p><p class="mt-0.5 text-lg font-extrabold text-amber-700">{{ number_format($remainingPrice, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p></div>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="file-text" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">معلومات الحجز</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">العميل</p>
                    <div class="mt-1.5 inline-flex items-center gap-2 rounded-lg bg-slate-50 py-1.5 pe-3 ps-1.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[10px] font-extrabold text-[#D1D6DD]">{{ mb_substr($reservation->partyName(), 0, 1) }}</span>
                        <span class="text-sm font-bold text-slate-800">{{ $reservation->partyName() }}</span>
                    </div>
                </div>
                <div><p class="text-xs font-medium text-slate-500">نوع العميل</p><p class="mt-1.5 text-sm font-bold text-slate-800">{{ $reservation->customer ? 'عميل مسجل' : 'عميل نقدي' }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">رقم الجوال</p><p dir="ltr" class="mt-1.5 text-right text-sm font-bold tabular-nums text-slate-800">{{ $partyPhone ?: '—' }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">تاريخ إنشاء الحجز</p><p class="mt-1.5 text-sm font-bold text-slate-800">{{ $reservation->created_at->format('Y/m/d h:i A') }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">نهاية مدة الحجز</p><p class="mt-1.5 text-sm font-bold {{ $isExpired ? 'text-red-700' : 'text-slate-800' }}">{{ $reservation->expires_at->format('Y/m/d h:i A') }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">طريقة الدفع</p><p class="mt-1.5 text-sm font-bold text-slate-800">{{ $isMixedPayment ? 'دفع مختلط' : ($methodLabels[$reservation->payment_method] ?? $reservation->payment_method) }}</p></div>
                @if ($reservation->salesInvoice)
                    <div><p class="text-xs font-medium text-slate-500">فاتورة البيع المرتبطة</p><a href="{{ route('sales-invoices.show', $reservation->salesInvoice) }}" class="mt-1.5 inline-flex items-center gap-1 text-sm font-bold text-[#7F1D2D] hover:underline">{{ $reservation->salesInvoice->invoice_no }}<i data-lucide="external-link" class="h-3.5 w-3.5"></i></a></div>
                @endif
                @if ($reservation->notes)
                    <div class="sm:col-span-2 lg:col-span-3"><p class="text-xs font-medium text-slate-500">ملاحظات</p><p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm leading-6 text-slate-600">{{ $reservation->notes }}</p></div>
                @endif
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
            <h2 class="text-sm font-bold text-slate-800">القطعة المحجوزة</h2><span class="text-xs font-semibold text-slate-400">(1 قطعة)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500"><tr><th class="px-5 py-3.5">كود القطعة</th><th class="px-5 py-3.5">القطعة</th><th class="px-5 py-3.5">العيار / الوزن</th><th class="px-5 py-3.5">النوع</th><th class="px-5 py-3.5">السعر المتفق</th><th class="px-5 py-3.5">حالة القطعة</th></tr></thead>
                <tbody><tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                    <td class="px-5 py-3.5"><a href="{{ route('items.show', $item) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">{{ $item->item_code }}</a></td>
                    <td class="px-5 py-3.5"><p class="font-bold text-slate-800">{{ $itemName }}</p><p class="text-[11px] text-slate-400">{{ $item->category?->name ?: '—' }}</p></td>
                    <td class="px-5 py-3.5 text-xs text-slate-600">{{ collect([$item->karat ? $item->karat.' عيار' : null, $item->weight_g ? $item->weight_g.' جم' : null])->filter()->implode(' / ') ?: '—' }}</td>
                    <td class="px-5 py-3.5"><span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $item->condition === 'used' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">{{ $item->condition === 'used' ? 'مستعمل' : 'جديد' }}</span></td>
                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($reservation->agreed_price, 2) }} ر.س</td>
                    <td class="px-5 py-3.5"><span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$item->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $item->statusLabel() }}</span></td>
                </tr></tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="landmark" class="h-4 w-4"></i></span>
                <h2 class="text-sm font-bold text-slate-800">تفاصيل التحصيل</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @if ($paymentAllocations->isNotEmpty())
                    @foreach ($paymentAllocations as $allocation)
                        @php($voucher = $receiptVouchers->get($allocation['receipt_voucher_id'] ?? null))
                        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="{{ ($allocation['method'] ?? '') === 'cash' ? 'banknote' : (($allocation['method'] ?? '') === 'card' ? 'credit-card' : 'landmark') }}" class="h-4 w-4"></i></span><div><p class="text-sm font-bold text-slate-800">{{ $methodLabels[$allocation['method']] ?? $allocation['method'] }}</p><p class="text-xs text-slate-500">{{ $voucher?->cashAccount?->name ?: 'الحساب المالي غير محدد' }}</p></div></div>
                            <div class="flex flex-wrap items-center gap-2"><span class="font-extrabold text-[#7F1D2D]">{{ number_format($allocation['amount'], 2) }} ر.س</span>@if ($voucher)<a href="{{ route('accounting.receipt-vouchers.show', $voucher) }}" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">{{ $voucher->voucher_no }}</a><a target="_blank" href="{{ route('accounting.receipt-vouchers.print', $voucher) }}" class="rounded-lg border border-slate-200 p-1.5 text-slate-500 hover:text-[#7F1D2D]" title="طباعة سند القبض"><i data-lucide="printer" class="h-3.5 w-3.5"></i></a>@endif</div>
                        </div>
                    @endforeach
                @else
                    @php($voucher = $receiptVouchers->get($reservation->receipt_voucher_id))
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i data-lucide="wallet-cards" class="h-4 w-4"></i></span><div><p class="text-sm font-bold text-slate-800">{{ $methodLabels[$reservation->payment_method] ?? $reservation->payment_method }}</p><p class="text-xs text-slate-500">{{ $voucher?->cashAccount?->name ?: $reservation->cashAccount?->name ?: '—' }}</p></div></div>
                        <div class="flex flex-wrap items-center gap-2"><span class="font-extrabold text-[#7F1D2D]">{{ number_format($reservation->deposit_amount, 2) }} ر.س</span>@if ($voucher)<a href="{{ route('accounting.receipt-vouchers.show', $voucher) }}" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">{{ $voucher->voucher_no }}</a><a target="_blank" href="{{ route('accounting.receipt-vouchers.print', $voucher) }}" class="rounded-lg border border-slate-200 p-1.5 text-slate-500 hover:text-[#7F1D2D]" title="طباعة سند القبض"><i data-lucide="printer" class="h-3.5 w-3.5"></i></a>@endif</div>
                    </div>
                @endif
                @foreach ($reservation->payments as $payment)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="plus-circle" class="h-4 w-4"></i></span><div><p class="text-sm font-bold text-slate-800">دفعة إضافية — {{ $methodLabels[$payment->method] ?? $payment->method }}</p><p class="text-xs text-slate-500">{{ $payment->cashAccount?->name ?: '—' }} · {{ $payment->created_at->format('Y/m/d h:i A') }}@if ($payment->notes) · {{ $payment->notes }}@endif</p></div></div>
                        <div class="flex flex-wrap items-center gap-2"><span class="font-extrabold text-[#7F1D2D]">{{ number_format($payment->amount, 2) }} ر.س</span>@if ($payment->receiptVoucher)<a href="{{ route('accounting.receipt-vouchers.show', $payment->receiptVoucher) }}" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">{{ $payment->receiptVoucher->voucher_no }}</a><a target="_blank" href="{{ route('accounting.receipt-vouchers.print', $payment->receiptVoucher) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-bold text-slate-500 hover:text-[#7F1D2D]" title="طباعة سند القبض"><i data-lucide="printer" class="h-3.5 w-3.5"></i>طباعة السند</a>@endif</div>
                    </div>
                @endforeach
                <div class="flex flex-col gap-1 bg-slate-50/60 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-xs font-bold text-slate-500">حساب العربون المُرحّل</span>
                    <span class="text-xs font-bold text-slate-700">{{ $reservation->depositAccount ? $reservation->depositAccount->code.' — '.$reservation->depositAccount->name_ar : 'الحساب الافتراضي (عربون مبيعات مؤقت)' }}</span>
                </div>
            </div>
    </section>

    @if ($reservation->refunds->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-700"><i data-lucide="history" class="h-4 w-4"></i></span><h2 class="text-sm font-bold text-slate-800">عمليات الاسترداد</h2><span class="text-xs font-semibold text-slate-400">({{ $reservation->refunds->count() }})</span></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[700px] text-sm"><thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500"><tr><th class="px-5 py-3.5">التاريخ</th><th class="px-5 py-3.5">السبب</th><th class="px-5 py-3.5">الحساب المالي</th><th class="px-5 py-3.5">المبلغ</th><th class="px-5 py-3.5">سند الصرف</th></tr></thead><tbody class="divide-y divide-slate-100">@foreach ($reservation->refunds as $refund)<tr><td class="px-5 py-3.5 text-slate-600">{{ $refund->refunded_at->format('Y/m/d h:i A') }}</td><td class="px-5 py-3.5 font-semibold text-slate-800">{{ $refund->reason ?: 'استرداد عربون' }}</td><td class="px-5 py-3.5 text-slate-600">{{ $refund->cashAccount?->name ?: '—' }}</td><td class="px-5 py-3.5 font-extrabold text-red-700">{{ number_format($refund->amount, 2) }} ر.س</td><td class="px-5 py-3.5">@if ($refund->paymentVoucher)<a class="inline-flex items-center gap-1 font-bold text-[#7F1D2D] hover:underline" href="{{ route('accounting.payment-vouchers.show', $refund->paymentVoucher) }}">{{ $refund->paymentVoucher->voucher_no }}<i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>@else — @endif</td></tr>@endforeach</tbody></table></div>
        </section>
    @endif
</div>

<script>
    (function () {
        var buttons = document.querySelectorAll('[data-reservation-panel-toggle]');
        var panels = document.querySelectorAll('[data-reservation-panel]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var targetName = button.getAttribute('data-reservation-panel-toggle');
                var target = document.querySelector('[data-reservation-panel="' + targetName + '"]');
                if (! target) return;

                var shouldOpen = target.classList.contains('hidden');
                panels.forEach(function (panel) { panel.classList.add('hidden'); });
                if (shouldOpen) {
                    target.classList.remove('hidden');
                    var field = target.querySelector('input, select');
                    if (field) window.setTimeout(function () { field.focus(); }, 50);
                }
            });
        });
    })();
</script>
@endsection
