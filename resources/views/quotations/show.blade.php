@extends('layouts.app')

@section('title', 'سند أمانة '.$quotation->quotation_no)

@section('content')
@php
    $statusPill = [
        'draft' => ['مسودة', 'bg-amber-400/15 text-amber-100 ring-1 ring-amber-300/25', 'bg-amber-300'],
        'sent' => ['مُرسل', 'bg-sky-400/15 text-sky-100 ring-1 ring-sky-300/25', 'bg-sky-300'],
        'approved' => ['موافَق عليه', 'bg-emerald-400/15 text-emerald-100 ring-1 ring-emerald-300/25', 'bg-emerald-300'],
        'expired' => ['منتهي', 'bg-white/10 text-white/60 ring-1 ring-white/15', 'bg-white/40'],
        'converted' => ['مُحوَّل لفاتورة', 'bg-[#A8B0BB]/20 text-[#E8EBEF] ring-1 ring-[#A8B0BB]/30', 'bg-[#A8B0BB]'],
        'canceled' => ['ملغى', 'bg-red-400/15 text-red-100 ring-1 ring-red-300/25', 'bg-red-300'],
    ][$quotation->status];

    $taxModeLabel = ['none' => 'بدون ضريبة', 'exclusive' => 'ضريبة 15% غير شامل', 'inclusive' => 'ضريبة 15% شامل'][$quotation->tax_mode] ?? $quotation->tax_mode;

    $canAct = in_array($quotation->status, ['draft', 'sent', 'approved'], true);
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('quotations.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                سندات الأمانة
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span>{{ $quotation->quotation_no }}
                        </h1>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $statusPill[1] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $statusPill[2] }}"></span>
                            {{ $statusPill[0] }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i>
                            {{ $quotation->customer->name }}
                        </span>
                        @if ($quotation->valid_until)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                                صالح حتى {{ $quotation->valid_until->format('Y/m/d') }}
                            </span>
                        @endif
                        @if ($quotation->gold_rate_sar)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="coins" class="h-3.5 w-3.5"></i>
                                سعر الذهب: {{ number_format($quotation->gold_rate_sar, 2) }} ر.س
                            </span>
                        @endif
                        @if ($quotation->notes)
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="message-square" class="h-3.5 w-3.5"></i>
                                {{ \Illuminate\Support\Str::limit($quotation->notes, 60) }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canAct)
                        <button type="button" data-open-convert-modal class="inline-flex items-center gap-1.5 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-xs font-extrabold text-[#5B1520] shadow-[0_8px_20px_rgba(168,176,187,.25)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                            <i data-lucide="receipt" class="h-3.5 w-3.5"></i>
                            تحويل لفاتورة بيع
                        </button>
                        <a href="{{ route('quotation-returns.create', ['party_id' => $quotation->customer_id]) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="undo-2" class="h-3.5 w-3.5"></i>
                            مرتجع جزئي
                        </a>
                        <button type="button" data-open-cancel-modal class="inline-flex items-center gap-1.5 rounded-xl border border-red-300/30 bg-red-400/10 px-4 py-2.5 text-xs font-bold text-red-100 transition hover:bg-red-400/20">
                            <i data-lucide="x-circle" class="h-3.5 w-3.5"></i>
                            إلغاء السند كاملًا
                        </button>
                    @endif
                    <a href="{{ route('quotations.print', $quotation) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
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
                    <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ $quotation->lines->count() }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <i data-lucide="coins" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">المجموع الفرعي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($quotation->subtotal, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <i data-lucide="percent" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الضريبة</p>
                    <p class="mt-0.5 text-lg font-extrabold text-amber-700">{{ number_format($quotation->tax, 2) }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-4 shadow-sm">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#D1D6DD]">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">الإجمالي</p>
                    <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($quotation->total, 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                </div>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">معلومات السند</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">العميل</p>
                    <div class="mt-1.5 inline-flex items-center gap-2 rounded-lg bg-slate-50 py-1.5 pe-3 ps-1.5">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[10px] font-extrabold text-[#D1D6DD]">
                            {{ mb_substr($quotation->customer->name, 0, 1) }}
                        </span>
                        <span class="text-sm font-bold text-slate-800">{{ $quotation->customer->name }}</span>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">صالح حتى</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $quotation->valid_until?->format('Y/m/d') ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">وضع الضريبة</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $taxModeLabel }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">سعر الذهب وقت الحجز</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $quotation->gold_rate_sar ? number_format($quotation->gold_rate_sar, 2).' ر.س' : '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">أنشأه</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $quotation->createdBy->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">تاريخ الإنشاء</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-800">{{ $quotation->created_at->format('Y/m/d h:i A') }}</p>
                </div>
                @if ($quotation->notes)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-medium text-slate-500">ملاحظات</p>
                        <p class="mt-1.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">{{ $quotation->notes }}</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        @include('partials._document-lines-viewer', ['lines' => $quotation->lines, 'title' => 'القطع المحجوزة', 'showPayout' => false])
    </section>

    @if ($quotation->returns->isNotEmpty())
        @php
            $returnStatusPill = [
                'draft' => ['مسودة', 'bg-amber-50 text-amber-700'],
                'posted' => ['مُرحّل', 'bg-emerald-50 text-[#16856B]'],
                'canceled' => ['ملغى', 'bg-slate-100 text-slate-500'],
            ];
        @endphp
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="undo-2" class="h-4 w-4"></i>
                </span>
                <h2 class="text-sm font-bold text-slate-800">مرتجعات سند الأمانة</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($quotation->returns as $ret)
                    @php $rst = $returnStatusPill[$ret->status]; @endphp
                    <a href="{{ route('quotation-returns.show', $ret) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 text-sm transition hover:bg-[#A8B0BB]/[0.035]">
                        <span class="flex items-center gap-2.5">
                            <span class="font-mono text-xs font-bold text-slate-700">{{ $ret->return_no }}</span>
                            <span class="inline-flex rounded-lg px-2 py-0.5 text-[11px] font-bold {{ $rst[1] }}">{{ $rst[0] }}</span>
                        </span>
                        <span class="text-xs text-slate-500">{{ $ret->reason ?: 'بدون سبب مذكور' }}</span>
                        <span class="text-xs text-slate-400">{{ $ret->posted_at?->format('Y/m/d h:i A') ?? $ret->return_date->format('Y/m/d') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if ($canAct)
    <dialog id="convertModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
        <form method="POST" action="{{ route('quotations.convert', $quotation) }}">
            @csrf
            <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB]"><i data-lucide="receipt" class="h-4 w-4"></i></span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-800">تحويل لفاتورة بيع</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">سيتم إنشاء فاتورة بيع مسودة بنفس القطع</p>
                    </div>
                </div>
                <button type="button" data-close-convert-modal class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
            </div>
            <div class="space-y-4 px-5 py-5">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وضع الضريبة</label>
                    <input type="hidden" name="tax_mode" id="convert-tax-mode" value="{{ $quotation->tax_mode }}">
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" data-convert-tax-btn="none" class="convert-tax-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ $quotation->tax_mode === 'none' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">بدون ضريبة</button>
                        <button type="button" data-convert-tax-btn="exclusive" class="convert-tax-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ $quotation->tax_mode === 'exclusive' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">+ ضريبة 15%</button>
                        <button type="button" data-convert-tax-btn="inclusive" class="convert-tax-btn rounded-xl border px-2 py-2 text-[11px] font-bold transition {{ $quotation->tax_mode === 'inclusive' ? 'border-[#7F1D2D] bg-[#7F1D2D] text-[#CDD3DA]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">شامل الضريبة</button>
                    </div>
                </div>
                <x-search-select name="payment_method" id="convert-payment-method" label="طريقة الدفع (اختياري)"
                    :options="[
                        ['id' => 'cash', 'label' => 'نقدًا'],
                        ['id' => 'transfer', 'label' => 'تحويل بنكي'],
                        ['id' => 'card', 'label' => 'شبكة'],
                    ]"
                    placeholder="— بدون تحديد —" searchPlaceholder="ابحث..." />
                <div id="convert-cash-account-field" class="hidden">
                    <x-search-select name="cash_account_id" label="الصندوق"
                        :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                        placeholder="اختر صندوق..." searchPlaceholder="ابحث..." />
                </div>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
                <button type="button" data-close-convert-modal class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                    <i data-lucide="check" class="h-4 w-4"></i>
                    تأكيد التحويل
                </button>
            </div>
        </form>
    </dialog>

    <dialog id="cancelModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
        @if (current_employee_can_route('quotations.cancel'))
        <form method="POST" action="{{ route('quotations.cancel', $quotation) }}">
            @csrf
            @method('PATCH')
            <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600"><i data-lucide="x-circle" class="h-4 w-4"></i></span>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-800">إلغاء السند</h2>
                        <p class="mt-0.5 text-[11px] text-slate-400">سيتم تحرير القطع المحجوزة لتعود متوفرة للبيع</p>
                    </div>
                </div>
                <button type="button" data-close-cancel-modal class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
            </div>
            <div class="px-5 py-5">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">سبب الإلغاء (اختياري)</label>
                <textarea name="reason" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10"></textarea>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
                <button type="button" data-close-cancel-modal class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">تراجع</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                    <i data-lucide="x-circle" class="h-4 w-4"></i>
                    تأكيد الإلغاء
                </button>
            </div>
        </form>
        @endif
    </dialog>

    <script>
    (function () {
        function bindModal(modalId, openAttr, closeAttr) {
            var modal = document.getElementById(modalId);
            if (!modal) return;
            document.querySelectorAll('[' + openAttr + ']').forEach(function (btn) {
                btn.addEventListener('click', function () { modal.showModal(); });
            });
            modal.querySelectorAll('[' + closeAttr + ']').forEach(function (btn) {
                btn.addEventListener('click', function () { modal.close(); });
            });
            modal.addEventListener('click', function (e) {
                var rect = modal.getBoundingClientRect();
                var isBackdrop = e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
                if (isBackdrop) modal.close();
            });
        }
        bindModal('convertModal', 'data-open-convert-modal', 'data-close-convert-modal');
        bindModal('cancelModal', 'data-open-cancel-modal', 'data-close-cancel-modal');

        var taxHidden = document.getElementById('convert-tax-mode');
        document.querySelectorAll('[data-convert-tax-btn]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                taxHidden.value = btn.dataset.convertTaxBtn;
                document.querySelectorAll('[data-convert-tax-btn]').forEach(function (b) {
                    var active = b === btn;
                    b.classList.toggle('border-[#7F1D2D]', active);
                    b.classList.toggle('bg-[#7F1D2D]', active);
                    b.classList.toggle('text-[#CDD3DA]', active);
                    b.classList.toggle('border-slate-200', !active);
                    b.classList.toggle('text-slate-500', !active);
                });
            });
        });

        var paymentMethod = document.getElementById('convert-payment-method');
        var cashField = document.getElementById('convert-cash-account-field');
        if (paymentMethod && cashField) {
            paymentMethod.addEventListener('change', function () {
                cashField.classList.toggle('hidden', paymentMethod.value !== 'cash');
            });
        }
    })();
    </script>
@endif
@endsection
