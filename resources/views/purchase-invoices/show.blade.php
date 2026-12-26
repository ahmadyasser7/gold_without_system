@extends('layouts.app')

@section('title', 'فاتورة شراء '.$purchaseInvoice->invoice_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'posted' => ['مُرحّل', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'canceled' => ['ملغى', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
    ][$purchaseInvoice->status];

    $taxModeLabel = ['no_tax' => 'بدون ضريبة', 'vat_15' => 'ضريبة 15% غير شامل', 'vat_15_inclusive' => 'ضريبة 15% شامل'][$purchaseInvoice->tax_mode] ?? $purchaseInvoice->tax_mode;
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('purchase-invoices.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                فواتير الشراء
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $purchaseInvoice->invoice_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="{{ $purchaseInvoice->party_type === 'customer' ? 'user' : 'truck' }}" class="h-3.5 w-3.5"></i>
                            {{ $purchaseInvoice->partyName() }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ $purchaseInvoice->invoice_date->format('Y/m/d') }}
                        </span>
                        @if ($purchaseInvoice->purchaseVoucher)
                            <a href="{{ route('purchase-vouchers.show', $purchaseInvoice->purchaseVoucher) }}" class="flex items-center gap-1.5 underline-offset-2 hover:text-white hover:underline">
                                <i data-lucide="file-signature" class="h-3.5 w-3.5"></i>
                                من سند الشراء <span dir="ltr">{{ $purchaseInvoice->purchaseVoucher->voucher_no }}</span>
                            </a>
                        @endif
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i>
                            {{ $purchaseInvoice->payment_timing === 'immediate' ? 'فوري' : 'آجل' }}
                        </span>
                        @if ($purchaseInvoice->notes)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($purchaseInvoice->notes, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($purchaseInvoice->status === 'draft')
                        <form method="POST" action="{{ route('purchase-invoices.post', $purchaseInvoice) }}" data-confirm="ترحيل الفاتورة سينشئ القطع بالمخزون ويرحّل القيد المحاسبي، ولا يمكن التراجع إلا عبر مرتجع. متابعة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                                <i data-lucide="check-circle" class="h-3.5 w-3.5"></i>
                                ترحيل الفاتورة
                            </button>
                        </form>
                        @if (\App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_PURCHASE, 'draft'))
                        @if (current_employee_can_route('purchase-invoices.edit'))
                        <a href="{{ route('purchase-invoices.edit', $purchaseInvoice) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            تعديل
                        </a>
                        @endif
                        @endif
                        @if (current_employee_can_route('purchase-invoices.cancel'))
                        <form method="POST" action="{{ route('purchase-invoices.cancel', $purchaseInvoice) }}" data-confirm="إلغاء هذي الفاتورة؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                                <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                                إلغاء
                            </button>
                        </form>
                        @endif
                    @elseif ($purchaseInvoice->status === 'posted')
                        @if ($canEditPosted ?? false)
                            @if (current_employee_can_route('purchase-invoices.edit'))
                            <a href="{{ route('purchase-invoices.edit', $purchaseInvoice) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15" title="تصحيح الفاتورة وإعادة بناء قيدها وأثرها على المخزون بلا إلغاء ترحيل">
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                تعديل الفاتورة المرحّلة
                            </a>
                            @endif
                        @endif
                        <a href="{{ route('purchase-returns.create', ['invoice_id' => $purchaseInvoice->id]) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                            إنشاء مرتجع
                        </a>
                    @endif

                    @if ($purchaseInvoice->journalEntry)
                        <a href="#journal-entry" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                            القيد المحاسبي
                        </a>
                    @endif
                    <a href="{{ route('purchase-invoices.print', $purchaseInvoice) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                        طباعة
                    </a>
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
                    <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $purchaseInvoice->lines->count() }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="coins" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">المجموع الفرعي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($purchaseInvoice->subtotal, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <i data-lucide="percent" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الضريبة</p>
                    <p class="mt-0.5 text-lg font-extrabold text-amber-700">{{ number_format($purchaseInvoice->tax_amount, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الإجمالي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($purchaseInvoice->total, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                </div>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="file-text" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">معلومات الفاتورة</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">الطرف المصدر</p>
                    <div class="mt-1.5 inline-flex items-center gap-2 rounded-lg bg-slate-50 py-1.5 pe-3 ps-1.5">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[10px] font-extrabold text-[#D1D6DD]">
                            {{ mb_substr($purchaseInvoice->partyName(), 0, 1) }}
                        </span>
                        <span class="text-sm font-bold text-slate-800">{{ $purchaseInvoice->partyName() }}</span>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">نوع الطرف</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->isCashCustomer() ? 'عميل نقدي' : ($purchaseInvoice->party_type === 'customer' ? 'عميل' : 'مورد') }}</p>
                </div>
                @if ($purchaseInvoice->isCashCustomer() && $purchaseInvoice->walk_in_phone)
                    <div>
                        <p class="text-xs font-medium text-slate-500">رقم الجوال</p>
                        <p dir="ltr" class="mt-1.5 text-left text-sm font-bold tabular-nums text-slate-800">{{ $purchaseInvoice->walk_in_phone }}</p>
                    </div>
                @endif
                @if ($purchaseInvoice->isCashCustomer() && $purchaseInvoice->walk_in_identity_number)
                    <div>
                        <p class="text-xs font-medium text-slate-500">رقم الهوية</p>
                        <p dir="ltr" class="mt-1.5 text-left text-sm font-bold tabular-nums text-slate-800">{{ $purchaseInvoice->walk_in_identity_number }}</p>
                    </div>
                @endif
                @if ($purchaseInvoice->isCashCustomer() && $purchaseInvoice->walkInNationality)
                    <div>
                        <p class="text-xs font-medium text-slate-500">الجنسية</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->walkInNationality->country_name_ar }}</p>
                    </div>
                @endif
                @if ($purchaseInvoice->isCashCustomer() && $purchaseInvoice->walk_in_birth_date)
                    <div>
                        <p class="text-xs font-medium text-slate-500">تاريخ الميلاد</p>
                        <p class="mt-1.5 text-sm font-bold tabular-nums text-slate-800">{{ $purchaseInvoice->walk_in_birth_date->format('Y/m/d') }}</p>
                    </div>
                @endif
                <div>
                    <p class="text-xs font-medium text-slate-500">تاريخ الفاتورة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->invoice_date->format('Y/m/d') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">توقيت التسديد</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->payment_timing === 'immediate' ? 'فوري — '.(['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'بطاقة'][$purchaseInvoice->payment_method] ?? 'نقدًا').' ('.($purchaseInvoice->cashAccount->name ?? '—').')' : 'آجل' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">وضع الضريبة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $taxModeLabel }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">أنشأها</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->createdBy->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">تاريخ الترحيل</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $purchaseInvoice->posted_at?->format('Y/m/d h:i A') ?? '—' }}</p>
                </div>
                @if ($purchaseInvoice->notes)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-medium text-slate-500">ملاحظات</p>
                        <p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">{{ $purchaseInvoice->notes }}</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        @include('partials._document-lines-viewer', ['lines' => $purchaseInvoice->lines, 'title' => 'بنود الفاتورة', 'showPayout' => false, 'showGemDetails' => true, 'cardPrintItemIds' => $cardPrintItemIds ?? []])
    </section>

    @if ($purchaseInvoice->journalEntry)
        <section id="journal-entry" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">القيد المحاسبي {{ $purchaseInvoice->journalEntry->entry_no }}</h2>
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
                        @foreach ($purchaseInvoice->journalEntry->lines as $jl)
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
