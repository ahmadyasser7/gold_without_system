@extends('layouts.app')

@section('title', 'قطعة '.$item->item_code)

@section('content')
@php
    $statusPill = [
        'in_stock' => ['bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'reserved' => ['bg-sky-400/15 text-sky-100 ring-1 ring-sky-300/25', 'bg-sky-300'],
        'in_exhibition' => ['bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'sold' => ['bg-white/10 text-white/70 ring-1 ring-white/15', 'bg-white/50'],
        'returned' => ['bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'purchase_return' => ['bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
        'damaged' => ['bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
        'missing' => ['bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
        'store_reserved' => ['bg-violet-400/15 text-violet-100 ring-1 ring-violet-300/25', 'bg-violet-300'],
    ][$item->status] ?? ['bg-white/10 text-white/70 ring-1 ring-white/15', 'bg-white/50'];

    $badgeColors = [
        'in_stock' => 'bg-emerald-50 text-[#16856B]',
        'sold' => 'bg-slate-100 text-slate-500',
        'missing' => 'bg-red-50 text-red-700',
        'damaged' => 'bg-red-50 text-red-700',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('items.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                القطع (المخزون)
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-mono text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">{{ $item->item_code }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[0] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[1] }}"></span>
                            {{ $item->statusLabel() }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm font-bold text-white/90">{{ $item->name ?: $item->category->name }}</p>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="gem" class="h-3.5 w-3.5"></i>
                            {{ $item->category->name }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="warehouse" class="h-3.5 w-3.5"></i>
                            {{ $item->warehouse->name }}
                        </span>
                        @if ($item->karat)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="badge-percent" class="h-3.5 w-3.5"></i>
                                عيار {{ $item->karat }}
                            </span>
                        @endif
                        @if ($item->weight_g)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="scale" class="h-3.5 w-3.5"></i>
                                {{ number_format($item->weight_g, 3) }} جم
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($item->status !== 'sold')
                    <a href="{{ route('items.edit', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                        تعديل
                    </a>
                    @endif
                    @if ($item->status === 'missing')
                        <form method="POST" action="{{ route('items.restore-missing', $item) }}" data-confirm="إرجاع القطعة لحالة متوفرة بالمخزون؟">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                            <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                            إرجاع لمتوفرة
                        </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">
            <i data-lucide="check-circle" class="h-4 w-4"></i>
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="coins" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">التكلفة</p>
                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($item->cost, 2) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                <i data-lucide="banknote" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">التكلفة الإجمالية</p>
                <p class="mt-0.5 text-lg font-extrabold text-amber-700">{{ number_format($item->total_cost, 2) }}</p>
            </div>
        </div>
        @unless (hide_sell_price())
        <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">سعر البيع</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($item->sell_price, 2) }}</p>
            </div>
        </div>
        @endunless
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="credit-card" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">سعر الكرت</p>
                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ $item->card_price ? number_format($item->card_price, 2) : '—' }}</p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-1 lg:sticky lg:top-24 lg:self-start">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="info" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">معلومات القطعة</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-1">
                <div>
                    <p class="text-xs font-medium text-slate-500">الصنف</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->category->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">المستودع</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->warehouse->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">الرقم الإضافي</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->extra_number ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">رقم الموديل</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->model_number ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">النقاء</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->purity ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">اللون</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->color ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">حالة القطعة (جديد/مستعمل)</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $item->condition === 'used' ? 'مستعمل' : 'جديد' }}</p>
                </div>
                @if (\App\Support\DocumentEditFeatures::showAdditionalCost())
                    <div>
                        <p class="text-xs font-medium text-slate-500">تكلفة إضافية</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800">{{ number_format($item->additional_cost, 2) }}</p>
                    </div>
                @endif
                @if ($item->payout_status)
                    <div>
                        <p class="text-xs font-medium text-slate-500">استحقاق الدفع</p>
                        <p class="mt-1.5">
                            <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-bold {{ $item->payout_status === 'paid' ? 'bg-emerald-50 text-[#16856B]' : ($item->payout_status === 'partial' ? 'bg-violet-50 text-violet-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ $item->payoutStatusLabel() }}
                            </span>
                        </p>
                    </div>
                @endif
                <div>
                    <p class="text-xs font-medium text-slate-500">مصدر القطعة</p>
                    <div class="mt-1.5">
                        @if ($item->purchaseInvoiceLine?->purchaseInvoice)
                            <a href="{{ route('purchase-invoices.show', $item->purchaseInvoiceLine->purchaseInvoice) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">
                                <i data-lucide="shopping-cart" class="h-3.5 w-3.5"></i>
                                {{ $item->purchaseInvoiceLine->purchaseInvoice->invoice_no }}
                            </a>
                        @elseif ($item->offerVoucherLine?->offerVoucher)
                            <a href="{{ route('offer-vouchers.show', $item->offerVoucherLine->offerVoucher) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">
                                <i data-lucide="gift" class="h-3.5 w-3.5"></i>
                                {{ $item->offerVoucherLine->offerVoucher->voucher_no }}
                            </a>
                        @elseif ($item->customer)
                            <a href="{{ route('customers.show', $item->customer) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10" data-testid="item-customer-link">
                                <i data-lucide="user-round" class="h-3.5 w-3.5"></i>
                                عميل: #{{ $item->customer->number }} — {{ $item->customer->name }}
                            </a>
                        @else
                            <span class="text-sm text-slate-400">—</span>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @if ($item->show_in_store)
                        <span class="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-2 py-1 text-[11px] font-bold text-sky-700"><i data-lucide="store" class="h-3 w-3"></i> ظاهرة بالمتجر</span>
                    @endif
                    @if ($item->is_featured)
                        <span class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2 py-1 text-[11px] font-bold text-amber-700"><i data-lucide="star" class="h-3 w-3"></i> مميزة</span>
                    @endif
                    @if ($item->is_private)
                        <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600"><i data-lucide="lock" class="h-3 w-3"></i> خاصة</span>
                    @endif
                </div>
            </div>
        </section>

        <div class="space-y-5 lg:col-span-2">
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="image" class="h-4 w-4"></i>
                    </span>
                    <h2 class="text-sm font-bold text-slate-800">صور القطعة</h2>
                    <span class="text-xs font-semibold text-slate-400">({{ $item->images->count() }})</span>
                </div>
                <div class="p-5">
                    @if ($item->images->isEmpty())
                        <p class="text-sm text-slate-400">ما فيه صور مرفوعة لهذي القطعة.</p>
                    @else
                        <div class="flex flex-wrap gap-3">
                            @foreach ($item->images as $img)
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" target="_blank" class="block h-28 w-28 overflow-hidden rounded-xl border border-slate-200 transition hover:border-[#A8B0BB]/60">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" class="h-full w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            @if ($item->variantValues->isNotEmpty())
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                            <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                        </span>
                        <h2 class="text-sm font-bold text-slate-800">المتغيرات الديناميكية</h2>
                    </div>
                    <div class="flex flex-wrap gap-2 p-5">
                        @foreach ($item->variantValues as $vv)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600">
                                {{ optional($vv->definition)->name }}: {{ $vv->value }}{{ optional($vv->definition)->unit ? ' '.$vv->definition->unit : '' }}
                            </span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($item->description)
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                            <i data-lucide="message-square" class="h-4 w-4"></i>
                        </span>
                        <h2 class="text-sm font-bold text-slate-800">الوصف</h2>
                    </div>
                    <p class="p-5 text-sm leading-6 text-slate-600">{{ $item->description }}</p>
                </section>
            @endif
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="history" class="h-4 w-4"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">سجل القطعة</h2>
            <span class="text-xs font-semibold text-slate-400">({{ $item->movements->count() }})</span>
        </div>

        @if ($item->movements->isEmpty())
            <div class="px-6 py-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <i data-lucide="history" class="h-6 w-6"></i>
                </span>
                <p class="mt-3 text-sm text-slate-400">ما فيه حركات مسجلة لهذي القطعة بعد.</p>
            </div>
        @else
            @php
                $movementColors = [
                    'in' => 'bg-emerald-50 text-[#16856B]',
                    'out' => 'bg-red-50 text-red-700',
                    'return' => 'bg-amber-50 text-amber-700',
                    'adjust' => 'bg-sky-50 text-sky-700',
                ];
            @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3">نوع الحركة</th>
                            <th class="px-5 py-3">الطرف</th>
                            <th class="px-5 py-3">المستند</th>
                            <th class="px-5 py-3">القيمة</th>
                            <th class="px-5 py-3">بواسطة</th>
                            <th class="px-5 py-3">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($item->movements as $movement)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-lg px-2.5 py-1.5 text-xs font-bold {{ $movementColors[$movement->category()] ?? 'bg-slate-100 text-slate-500' }}">
                                        {{ $movement->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->party_name ?: '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($movement->documentUrl())
                                        <a href="{{ $movement->documentUrl() }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/10">
                                            {{ $movement->ref_no }}
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 font-semibold text-slate-700">{{ $movement->amount !== null ? number_format($movement->amount, 2) : '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $movement->createdBy->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $movement->moved_at->format('Y/m/d h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
