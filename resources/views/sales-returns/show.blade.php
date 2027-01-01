@extends('layouts.app')

@section('title', 'مرتجع بيع '.$salesReturn->return_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$salesReturn->status];

    $itemStatusBadge = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'reserved' => 'bg-amber-50 text-amber-700',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];

    // المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": سطر weight_pool ما له jewelryItem
    // أصلًا — قيمته تُحسب بنسبة الوزن المرتجع من (سعر الجرام×الوزن + المصنعية) لسطر
    // الفاتورة الأصلي (نفس معادلة SalesDocumentPostingService::postSalesReturn() بالضبط).
    $weightLineAmount = function ($l) {
        $original = $l->salesInvoiceLine;

        if (! $original || (float) $original->weight_g <= 0) {
            return 0.0;
        }

        $ratio = (float) $l->weight_g_returned / (float) $original->weight_g;
        $originalAmount = ((float) $original->weight_g * (float) $original->gold_price_per_gram) + (float) $original->manufacturing_fee;

        return round($originalAmount * $ratio, 2);
    };

    $totalReturned = $salesReturn->lines->sum(fn ($l) => $l->line_type === 'weight_pool'
        ? $weightLineAmount($l)
        : (float) optional($l->salesInvoiceLine)?->grossAmount($salesReturn->salesInvoice?->tax_mode)
    );
    $settlementLabels = [
        'cash_refund' => 'رد مباشر'.($salesReturn->cashAccount ? ' — '.$salesReturn->cashAccount->name : ''),
        'receivable_reversal' => 'إلغاء مديونية العميل',
        'customer_credit' => 'مبلغ مستحق للعميل',
        'reopen_reservation' => 'إعادة فتح الحجز والعربون',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#1E3A5F] to-[#0F1D30] px-5 py-6 text-white shadow-[0_14px_35px_rgba(22,42,68,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('sales-returns.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                مرتجعات البيع
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $salesReturn->return_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i>
                            {{ $salesReturn->salesInvoice->partyName() }}
                        </span>
                        @if ($salesReturn->salesInvoice->walk_in_phone)
                            <span dir="ltr" class="flex items-center gap-1.5 tabular-nums">
                                <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                                {{ $salesReturn->salesInvoice->walk_in_phone }}
                            </span>
                        @endif
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $salesReturn->return_date->format('Y/m/d') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="receipt" class="h-3.5 w-3.5"></i>
                            <a href="{{ route('sales-invoices.show', $salesReturn->salesInvoice) }}" class="hover:underline">فاتورة {{ $salesReturn->salesInvoice->invoice_no }}</a>
                        </span>
                        @if ($salesReturn->notes)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($salesReturn->notes, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($salesReturn->status === 'draft')
                        <form method="POST" action="{{ route('sales-returns.post', $salesReturn) }}" data-confirm="ترحيل المرتجع سيرحّل القيد المحاسبي، ولا يمكن التراجع. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#162A44] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                ترحيل المرتجع
                            </button>
                        </form>
                        @if (current_employee_can_route('sales-returns.edit'))
                        <a href="{{ route('sales-returns.edit', $salesReturn) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @if (current_employee_can_route('sales-returns.cancel'))
                        <form method="POST" action="{{ route('sales-returns.cancel', $salesReturn) }}" data-confirm="إلغاء هذا المرتجع؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @endif

                    @if ($salesReturn->journalEntry)
                        <a href="#journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                            القيد المحاسبي
                        </a>
                    @endif
                    <a href="{{ route('sales-returns.print', $salesReturn) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
                    @php $zs = $salesReturn->status === 'posted' ? \App\Models\WorkspaceZatcaSetting::forWorkspace((int) current_workspace()->id) : null; @endphp
                    @if ($zs && $zs->canSubmit() && ! in_array($salesReturn->zatca_status, ['reported', 'cleared'], true) && ! $zs->excludes($salesReturn))
                        <form method="POST" action="{{ route('reports.zatca.retry') }}" onsubmit="return confirm('إرسال هذا المرتجع إلى هيئة الزكاة الآن؟');" class="inline">@csrf<input type="hidden" name="type" value="return"><input type="hidden" name="id" value="{{ $salesReturn->id }}">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300/40 bg-emerald-500/20 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-500/30"><i data-lucide="send" class="h-3.5 w-3.5"></i>إرسال للهيئة</button>
                        </form>
                    @endif
                    @if ($zs && $zs->canSubmit() && in_array($salesReturn->zatca_status, ['reported', 'cleared'], true))
                        <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300/40 bg-emerald-500/20 px-4 py-2.5 text-xs font-bold text-white"><i data-lucide="circle-check" class="h-3.5 w-3.5"></i>أُرسلت للهيئة ({{ $salesReturn->zatca_status === 'cleared' ? 'مُعتمدة' : 'مُبلَّغ عنها' }})</span>
                    @elseif ($zs && $zs->canSubmit() && $salesReturn->zatca_status === 'rejected')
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

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="list" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد القطع</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $salesReturn->lines->count() }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="hand-coins" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">تسوية المرتجع</p>
                <p class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $settlementLabels[$salesReturn->settlement_type] ?? 'غير محددة' }}</p>
                @if ((float) $salesReturn->deposit_reopened > 0)
                    <p class="mt-1 text-[11px] font-semibold text-amber-700">عربون معاد: {{ number_format($salesReturn->deposit_reopened, 2) }}</p>
                @endif
                @if ($salesReturn->paymentVoucher)
                    <a href="{{ route('accounting.payment-vouchers.show', $salesReturn->paymentVoucher) }}" class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[#1E3A5F] hover:underline">
                        {{ $salesReturn->paymentVoucher->voucher_no }}
                        <i data-lucide="external-link" class="h-3 w-3"></i>
                    </a>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-[#1E3A5F]/15 bg-[#1E3A5F]/[0.04] p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#1E3A5F] text-[#D1D6DD]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي المبلغ المرتجع</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#1E3A5F]">{{ number_format($totalReturned, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="calendar-clock" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">تاريخ الترحيل</p>
                <p class="mt-0.5 text-sm font-extrabold text-slate-800">{{ $salesReturn->posted_at?->format('Y/m/d h:i A') ?? '—' }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.07] text-[#1E3A5F]">
                <i data-lucide="package" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">القطع المرتجعة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $salesReturn->lines->count() }} قطعة)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">كود القطعة</th>
                        <th class="px-5 py-3.5">القطعة</th>
                        <th class="px-5 py-3.5">رقم الفاتورة</th>
                        <th class="px-5 py-3.5">سعر البيع</th>
                        <th class="px-5 py-3.5">السبب</th>
                        <th class="px-5 py-3.5">حالة القطعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($salesReturn->lines as $line)
                        <tr class="transition hover:bg-[#A8B0BB]/[0.035]">
                            @if ($line->line_type === 'weight_pool')
                                @php($original = $line->salesInvoiceLine)
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
                                        <i data-lucide="scale" class="h-3 w-3"></i> ذهب بالوزن
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $original?->category?->name ?? '—' }}{{ $original?->category?->karat ? ' (عيار '.$original->category->karat.')' : '' }}</p>
                                    <p class="text-[11px] text-slate-400">{{ number_format((float) $line->weight_g_returned, 3) }} جم مرتجعة</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($original?->salesInvoice)
                                        <a href="{{ route('sales-invoices.show', $original->salesInvoice) }}" class="font-mono text-xs font-bold text-[#1E3A5F] hover:underline">{{ $original->salesInvoice->invoice_no }}</a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format($weightLineAmount($line), 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $line->reason ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-500">—</span>
                                </td>
                            @else
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('items.show', $line->jewelryItem) }}" class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#1E3A5F] transition hover:bg-[#1E3A5F]/10">{{ $line->jewelryItem->item_code }}</a>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800">{{ $line->jewelryItem->name ?: $line->jewelryItem->category->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $line->jewelryItem->category->name }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($line->salesInvoiceLine?->salesInvoice)
                                        <a href="{{ route('sales-invoices.show', $line->salesInvoiceLine->salesInvoice) }}" class="font-mono text-xs font-bold text-[#1E3A5F] hover:underline">{{ $line->salesInvoiceLine->salesInvoice->invoice_no }}</a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800">{{ number_format(optional($line->salesInvoiceLine)?->netAmount($salesReturn->salesInvoice?->tax_mode) ?? 0, 2) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $line->reason ?: '—' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $itemStatusBadge[$line->jewelryItem->status] ?? 'bg-slate-100 text-slate-500' }}">{{ $line->jewelryItem->statusLabel() }}</span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($salesReturn->journalEntry)
        <section id="journal-entry" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.07] text-[#1E3A5F]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">القيد المحاسبي {{ $salesReturn->journalEntry->entry_no }}</h2>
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
                        @foreach ($salesReturn->journalEntry->lines as $jl)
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
