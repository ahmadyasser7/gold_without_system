@extends('layouts.app')

@section('title', 'فاتورة بيع '.$salesInvoice->invoice_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$salesInvoice->status];

    $taxModeLabel = ['none' => 'بدون ضريبة', 'exclusive' => 'ضريبة 15% غير شامل', 'inclusive' => 'ضريبة 15% شامل', 'mixed' => 'حسب عيار كل سطر'][$salesInvoice->tax_mode] ?? $salesInvoice->tax_mode;
    $paymentMethodLabel = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'][$salesInvoice->payment_method] ?? ($salesInvoice->customer_id && empty($salesInvoice->payment_allocations) ? 'آجل' : '—');

    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('sales-invoices.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                فواتير البيع
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $salesInvoice->invoice_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                        @if ($salesInvoice->source_type === 'price_quote' && current_workspace_is_no_stock() && $salesInvoice->priceQuote)
                            <a href="{{ route('price-quotes.show', $salesInvoice->priceQuote) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 transition hover:bg-white/15 hover:text-white">
                                <i data-lucide="tags" class="h-3.5 w-3.5"></i>
                                من عرض السعر {{ $salesInvoice->priceQuote->quote_no }}
                            </a>
                        @endif
                        @if ($salesInvoice->source_type === 'quotation')
                            <a href="{{ route('quotations.show', $salesInvoice->quotation) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 transition hover:bg-white/15 hover:text-white">
                                <i data-lucide="shield-check" class="h-3 w-3"></i>
                                من سند {{ $salesInvoice->quotation->quotation_no }}
                            </a>
                        @endif
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i>
                            {{ $salesInvoice->partyName() }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $salesInvoice->created_at->format('Y/m/d') }}
                        </span>
                        @if ($salesInvoice->seller)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="badge" class="h-3.5 w-3.5"></i>
                                البائع: {{ $salesInvoice->seller->label() }}
                            </span>
                        @endif
                        @if ($salesInvoice->notes)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($salesInvoice->notes, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($salesInvoice->status === 'draft')
                        <form method="POST" action="{{ route('sales-invoices.post', $salesInvoice) }}" data-confirm="ترحيل الفاتورة سيُخرج القطع من المخزون ويرحّل القيد المحاسبي، ولا يمكن التراجع إلا عبر مرتجع. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#162A44] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                ترحيل الفاتورة
                            </button>
                        </form>
                        @if (current_employee_can_route('sales-invoices.edit'))
                        <a href="{{ route('sales-invoices.edit', $salesInvoice) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @if (current_employee_can_route('sales-invoices.cancel'))
                        <form method="POST" action="{{ route('sales-invoices.cancel', $salesInvoice) }}" data-confirm="إلغاء هذي الفاتورة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @elseif ($salesInvoice->status === 'posted' && current_employee_can_route('sales-returns.create'))
                        <a href="{{ route('sales-returns.create', ['invoice_id' => $salesInvoice->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                            إنشاء مرتجع
                        </a>
                    @endif

                    {{--
                        المرحلة 3 من ميزة "سجل مخاطر العميل": متاح بغض النظر عن حالة ترحيل الفاتورة
                        (draft أو posted — بدون قفل، قرار معتمد صراحة). لا يظهر إلا لزبون نقدي
                        (customer_id فارغ) عنده اسم مُسجَّل فعليًا على الفاتورة.
                    --}}
                    @if (! $salesInvoice->customer_id && $salesInvoice->walk_in_name && current_employee_can_route('sales-invoices.convert-to-customer'))
                        <form method="POST" action="{{ route('sales-invoices.convert-to-customer', $salesInvoice) }}" data-confirm="سيتم إنشاء عميل مسجّل جديد ببيانات الزبون النقدي («{{ $salesInvoice->walk_in_name }}») وربط هذه الفاتورة به فقط. القيد المحاسبي المُرحَّل (إن وُجد) لن يتأثر إطلاقًا. متابعة؟">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                                <i data-lucide="user-plus" class="h-3.5 w-3.5"></i>
                                تحويل لعميل مسجّل
                            </button>
                        </form>
                    @endif

                    @if ($salesInvoice->journalEntry && current_employee_can_route('accounting.journal-entries.index'))
                        <a href="#journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                            القيد المحاسبي
                        </a>
                    @endif
                    <a href="{{ route('sales-invoices.print', $salesInvoice) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
                    @php $zs = $salesInvoice->status === 'posted' ? \App\Models\WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id) : null; @endphp
                    @if ($zs && $zs->canSubmit() && ! in_array($salesInvoice->zatca_status, ['reported', 'cleared'], true) && ! $zs->excludes($salesInvoice))
                        <form method="POST" action="{{ route('reports.zatca.retry') }}" onsubmit="return confirm('إرسال هذه الفاتورة إلى هيئة الزكاة الآن؟');" class="inline">@csrf<input type="hidden" name="type" value="invoice"><input type="hidden" name="id" value="{{ $salesInvoice->id }}">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300/40 bg-emerald-500/20 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-500/30"><i data-lucide="send" class="h-3.5 w-3.5"></i>إرسال للهيئة</button>
                        </form>
                    @endif
                    @if ($zs && $zs->canSubmit() && in_array($salesInvoice->zatca_status, ['reported', 'cleared'], true))
                        <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300/40 bg-emerald-500/20 px-4 py-2.5 text-xs font-bold text-white"><i data-lucide="circle-check" class="h-3.5 w-3.5"></i>أُرسلت للهيئة ({{ $salesInvoice->zatca_status === 'cleared' ? 'مُعتمدة' : 'مُبلَّغ عنها' }})</span>
                    @elseif ($zs && $zs->canSubmit() && $salesInvoice->zatca_status === 'rejected')
                        <span class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/40 bg-red-500/20 px-4 py-2.5 text-xs font-bold text-white">رفضتها الهيئة — راجع تقرير زاتكا</span>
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

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-1">
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="list" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                    <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $salesInvoice->lines->count() }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="coins" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">المجموع الفرعي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($salesInvoice->subtotal, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <i data-lucide="percent" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الضريبة</p>
                    <p class="mt-0.5 text-lg font-extrabold text-amber-700">{{ number_format($salesInvoice->tax, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-[#1E3A5F]/15 bg-[#1E3A5F]/[0.04] p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#1E3A5F] text-[#D1D6DD]">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الإجمالي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-[#1E3A5F]">{{ number_format($salesInvoice->total, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                </div>
            </div>
            @if((float)$salesInvoice->deposit_applied > 0)
            <a href="{{ route('customer-reservations.show',$salesInvoice->customerReservation) }}" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><i data-lucide="hand-coins" class="h-5 w-5"></i></span>
                <div><p class="text-xs text-amber-700">العربون المخصوم</p><p class="font-extrabold text-amber-900">{{ number_format($salesInvoice->deposit_applied,2) }} ر.س</p><p class="text-[11px] text-amber-700">المتبقي للدفع {{ number_format(max(0,(float)$salesInvoice->total-(float)$salesInvoice->deposit_applied),2) }} ر.س</p></div>
            </a>
            @endif
        </div>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.07] text-[#1E3A5F]">
                    <i data-lucide="file-text" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">معلومات الفاتورة</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">العميل</p>
                    <div class="mt-1.5 inline-flex items-center gap-2 rounded-lg bg-slate-50 py-1.5 pe-3 ps-1.5">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#1E3A5F] to-[#0F1D30] text-[10px] font-extrabold text-[#D1D6DD]">
                            {{ mb_substr($salesInvoice->partyName(), 0, 1) }}
                        </span>
                        <span class="text-sm font-bold text-slate-800">{{ $salesInvoice->partyName() }}</span>
                    </div>
                </div>
            @php
                $buyerDocument = $salesInvoice->customer
                    ? \App\Support\IdentityTypes::describe($salesInvoice->customer->identity_type, $salesInvoice->customer->identity_number)
                    : \App\Support\IdentityTypes::describe($salesInvoice->walk_in_identity_type, $salesInvoice->walk_in_identity_number);
            @endphp
            @if ($buyerDocument && current_workspace_is_no_stock())
                <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">وثيقة العميل</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $buyerDocument }}</p>
                </div>
            @endif

                @if ($salesInvoice->walk_in_has_tax_number)
                    <div>
                        <p class="text-xs font-medium text-slate-500">الرقم الضريبي</p>
                        <p dir="ltr" class="mt-1.5 text-left text-sm font-bold tabular-nums text-slate-800">{{ $salesInvoice->walk_in_tax_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">رقم السجل التجاري</p>
                        <p dir="ltr" class="mt-1.5 text-left text-sm font-bold tabular-nums text-slate-800">{{ $salesInvoice->walk_in_commercial_register }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-medium text-slate-500">العنوان الوطني</p>
                        <p class="mt-1.5 text-sm font-bold leading-6 text-slate-800">{{ $salesInvoice->walk_in_national_address }}</p>
                    </div>
                @endif
                <div>
                    <p class="text-xs font-medium text-slate-500">القناة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $salesInvoice->channel === 'storefront' ? 'المتجر الإلكتروني' : 'نظام الموظفين' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">مصدر الفاتورة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ ['quotation' => 'تحويل من سند أمانة', 'price_quote' => 'تحويل من عرض سعر'][$salesInvoice->source_type] ?? 'بيع مباشر' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">وضع الضريبة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $taxModeLabel }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">طريقة الدفع</p>
                    @if (! empty($salesInvoice->payment_allocations))
                        <div class="mt-1.5 space-y-0.5">
                            @foreach ($salesInvoice->payment_allocations as $allocation)
                                <p class="text-sm font-bold text-slate-800">
                                    {{ ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'][$allocation['method']] ?? $allocation['method'] }}
                                    — {{ $splitCashAccountNames[$allocation['cash_account_id']] ?? '—' }}
                                    @if (! empty($allocation['card_type_id']))
                                        ({{ $splitCardTypeNames[$allocation['card_type_id']] ?? '—' }})
                                    @elseif (! empty($allocation['card_label']))
                                        ({{ $allocation['card_label'] }})
                                    @endif
                                    :
                                    <span class="text-[#1E3A5F]">{{ number_format($allocation['amount'], 2) }}</span>
                                </p>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-sm font-bold text-slate-800">
                            {{ $paymentMethodLabel }}{{ $salesInvoice->cashAccount ? ' — '.$salesInvoice->cashAccount->name : '' }}{{ $salesInvoice->cardType ? ' ('.$salesInvoice->cardType->name.')' : ($salesInvoice->card_label ? ' ('.$salesInvoice->card_label.')' : '') }}
                        </p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">أنشأها</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $salesInvoice->createdBy->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">تاريخ الترحيل</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $salesInvoice->posted_at?->format('Y/m/d h:i A') ?? '—' }}</p>
                </div>
                @if ($salesInvoice->notes)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-medium text-slate-500">ملاحظات</p>
                        <p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">{{ $salesInvoice->notes }}</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.07] text-[#1E3A5F]">
                <i data-lucide="gem" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">بنود الفاتورة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $salesInvoice->lines->count() }} قطعة)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">العيار / الوزن</th>
                        <th class="px-5 py-3.5">النوع</th>
                        <th class="px-5 py-3.5">سعر الوحدة</th>
                        <th class="px-5 py-3.5">الضريبة</th>
                        <th class="px-5 py-3.5">الإجمالي</th>
                        <th class="px-5 py-3.5">حالة القطعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($salesInvoice->lines as $line)
                        @if ($line->line_type === 'weight_pool')
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 font-mono text-xs font-bold text-amber-700"><i data-lucide="scale" class="-mt-0.5 me-1 inline h-3 w-3"></i> ذهب بالوزن</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ filled($line->description) ? $line->description : ($line->category->name ?? '—') }}</p>
                                    <p class="text-[11px] text-slate-400">{{ filled($line->description) ? ($line->category->name ?? '—').' — ' : '' }}مستودع: {{ $line->warehouse->name ?? '—' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    {{ number_format((float) $line->weight_g, 3) }} جم
                                    @if (filled($line->stones_weight_g) && (float) $line->stones_weight_g > 0)<span class="block text-[11px] text-slate-400">فصوص {{ number_format((float) $line->stones_weight_g, 3) }} جم</span>@endif
                                    @if ($line->category?->karat) / {{ $line->category->karat }} عيار @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if (current_workspace_is_no_stock())
                                        —
                                    @else
                                        <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold bg-slate-100 text-slate-500">جرام {{ number_format((float) $line->gold_price_per_gram, 2) }} + مصنعية {{ number_format((float) $line->manufacturing_fee, 2) }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->unit_price, 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ number_format($line->line_tax, 2) }}@if ($line->tax_mode)<span class="block text-[10px] font-semibold text-slate-400">{{ ['none' => 'بدون ضريبة', 'inclusive' => 'شامل الضريبة', 'exclusive' => 'غير شامل الضريبة'][$line->tax_mode] ?? '' }}</span>@endif</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->line_total, 2) }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-500">
                                    @if ($line->cogs_locked !== null && ! current_workspace_is_no_stock())
                                        تكلفة مقفلة: {{ number_format((float) $line->cogs_locked, 2) }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @else
                            <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#1E3A5F] transition hover:bg-[#1E3A5F]/10">{{ $line->jewelryItem->item_code }}</a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $line->jewelryItem->name ?: $line->jewelryItem->category->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $line->jewelryItem->category->name }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    @php $bits = array_filter([$line->jewelryItem->karat ? $line->jewelryItem->karat.' عيار' : null, $line->jewelryItem->weight_g ? $line->jewelryItem->weight_g.' جم' : null]); @endphp
                                    {{ $bits ? implode(' / ', $bits) : '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $line->item_condition === 'used' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">{{ $line->item_condition === 'used' ? 'مستعمل' : 'جديد' }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->unit_price, 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ number_format($line->line_tax, 2) }}@if ($line->tax_mode)<span class="block text-[10px] font-semibold text-slate-400">{{ ['none' => 'بدون ضريبة', 'inclusive' => 'شامل الضريبة', 'exclusive' => 'غير شامل الضريبة'][$line->tax_mode] ?? '' }}</span>@endif</td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($line->line_total, 2) }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($salesInvoice->journalEntry)
        <section id="journal-entry" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.07] text-[#1E3A5F]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">القيد المحاسبي {{ $salesInvoice->journalEntry->entry_no }}</h2>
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
                        @foreach ($salesInvoice->journalEntry->lines as $jl)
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
