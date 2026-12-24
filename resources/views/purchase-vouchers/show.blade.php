@extends('layouts.app')

@section('title', 'سند شراء '.$voucher->voucher_no)

@section('content')
<div class="mx-auto max-w-[1400px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative">
            <a href="{{ route('purchase-vouchers.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-white/70 transition hover:text-white">
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                سندات الشراء
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">
                            <span class="text-[#D7DCE2]">#</span><span dir="ltr">{{ $voucher->voucher_no }}</span>
                        </h1>
                        @if ($voucher->isLocked())
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15">
                                <i data-lucide="lock" class="h-3 w-3"></i> مقفل
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-400/15 px-2.5 py-1 text-xs font-bold text-emerald-100 ring-1 ring-emerald-300/25">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> مفتوح
                            </span>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/70">
                        <span class="flex items-center gap-1.5"><i data-lucide="user" class="h-3.5 w-3.5"></i> {{ $voucher->partyName() ?: '—' }}</span>
                        <span class="flex items-center gap-1.5"><i data-lucide="calendar-days" class="h-3.5 w-3.5"></i> {{ $voucher->voucher_date->format('Y/m/d') }}</span>
                        @if ($voucher->createdBy)
                            <span class="flex items-center gap-1.5"><i data-lucide="pencil" class="h-3.5 w-3.5"></i> {{ $voucher->createdBy->name }}</span>
                        @endif
                        @if ($voucher->isLocked())
                            <span class="flex items-center gap-1.5"><i data-lucide="lock" class="h-3.5 w-3.5"></i> قُفل {{ $voucher->locked_at->format('Y/m/d H:i') }}{{ $voucher->lockedBy ? ' — '.$voucher->lockedBy->name : '' }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('purchase-vouchers.print', $voucher) }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="printer" class="h-4 w-4"></i> طباعة
                    </a>
                    @unless ($voucher->isLocked())
                        @if (current_employee_can_route('purchase-vouchers.edit'))
                        <a href="{{ route('purchase-vouchers.edit', $voucher) }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/15">
                            <i data-lucide="pencil" class="h-4 w-4"></i> تعديل
                        </a>
                        @endif
                        <form method="POST" action="{{ route('purchase-vouchers.lock', $voucher) }}" data-confirm="بعد القفل لا يمكن تعديل السند أو حذفه نهائيًا. متابعة؟" data-confirm-tone="warning">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] transition hover:bg-[#C3C9D1]">
                                <i data-lucide="lock" class="h-4 w-4"></i> قفل السند
                            </button>
                        </form>
                        <form method="POST" action="{{ route('purchase-vouchers.destroy', $voucher) }}" data-confirm="حذف سند الشراء {{ $voucher->voucher_no }}؟ سيتوقف رابط المشاركة أيضًا." data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="حذف" aria-label="حذف السند" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white transition hover:bg-red-500/80">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        {{-- المستند --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6 lg:col-span-2">
            @include('purchase-vouchers._document', [
                'mode' => 'internal',
                'idRevealed' => true,
                'imageUrl' => fn ($image) => route('purchase-vouchers.image', [$voucher, $image]),
            ])
        </section>

        {{-- المشاركة --}}
        <aside class="space-y-5 lg:sticky lg:top-[140px]">
            @unless (current_workspace_is_no_stock())
            {{-- فاتورة الشراء --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-3 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="shopping-cart" class="h-4 w-4"></i></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">فاتورة الشراء</h2>
                        <p class="text-[11px] text-slate-400">تُدخل القطع للمخزون بالقيد المحاسبي</p>
                    </div>
                </div>

                @if ($voucher->purchaseInvoice)
                    <a href="{{ route('purchase-invoices.show', $voucher->purchaseInvoice) }}"
                        class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 px-3.5 py-3 text-sm transition hover:bg-slate-50">
                        <span class="font-mono font-bold text-slate-700" dir="ltr">{{ $voucher->purchaseInvoice->invoice_no }}</span>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ ['draft' => 'bg-amber-50 text-amber-700', 'posted' => 'bg-emerald-50 text-[#16856B]', 'canceled' => 'bg-slate-100 text-slate-500'][$voucher->purchaseInvoice->status] ?? 'bg-slate-100 text-slate-500' }}">
                            {{ ['draft' => 'مسودة', 'posted' => 'مُرحّلة', 'canceled' => 'ملغاة'][$voucher->purchaseInvoice->status] ?? $voucher->purchaseInvoice->status }}
                        </span>
                    </a>
                @endif

                @if ($voucher->canCreatePurchaseInvoice())
                    @if ($canCreateInvoice)
                        {{-- المستودع مرحلة مستقلة: الزر يفتح مودال اختيار المستودع، ثم تُفتح الفاتورة بالمستودع مسنَدًا لكل القطع --}}
                        <button type="button" data-open-invoice-warehouse-modal
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                            {{ $voucher->purchaseInvoice ? 'إنشاء فاتورة شراء جديدة' : 'إنشاء فاتورة شراء' }}
                        </button>
                        <p class="mt-2 text-[11px] leading-5 text-slate-400">تختار المستودع أولًا ثم تُفتح فاتورة معبّأة بالعميل والقطع وصورها. عند حفظها يُربط السند بها ويُقفل.</p>
                    @else
                        <p class="text-xs text-slate-400">ليس لديك صلاحية إنشاء فواتير الشراء.</p>
                    @endif
                @endif
            </section>
            @endunless

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="share-2" class="h-4 w-4"></i></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">مشاركة السند مع العميل</h2>
                        <p class="text-[11px] text-slate-400">رابط خاص بهذا السند فقط، بدون مدة انتهاء</p>
                    </div>
                </div>

                <button type="button" data-copy="{{ $shareUrl }}" data-copied-label="تم نسخ الرابط"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                    <i data-lucide="share-2" class="h-4 w-4"></i>
                    <span data-copy-text>مشاركة (نسخ الرابط)</span>
                </button>
                <input type="text" readonly value="{{ $shareUrl }}" dir="ltr" aria-label="رابط المشاركة" onclick="this.select()"
                    class="mt-2 w-full truncate rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left font-mono text-[11px] text-slate-500 outline-none">

                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                    <p class="flex items-center gap-1.5 text-xs font-bold text-amber-800"><i data-lucide="key-round" class="h-3.5 w-3.5"></i> رمز المشاركة</p>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="font-mono text-2xl font-extrabold tracking-[0.3em] text-slate-800" dir="ltr">{{ $voucher->share_pin }}</span>
                        <button type="button" data-copy="{{ $voucher->share_pin }}" data-copied-label="تم النسخ" title="نسخ الرمز"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-white px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                            <i data-lucide="copy" class="h-3.5 w-3.5"></i> <span data-copy-text>نسخ</span>
                        </button>
                    </div>
                    <p class="mt-2 text-[11px] leading-5 text-amber-800/80">لا يظهر أي شيء من السند عند فتح الرابط قبل إدخال هذا الرمز. أعطِ الرمز للعميل بشكل منفصل عن الرابط.</p>
                </div>

                <form method="POST" action="{{ route('purchase-vouchers.share-blur', $voucher) }}" class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5" data-share-blur-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="share_blur_id" value="{{ $voucher->share_blur_id ? 0 : 1 }}">
                    <label class="flex cursor-pointer items-start justify-between gap-3">
                        <span class="min-w-0">
                            <span class="block text-xs font-bold text-slate-700">تمويه صورة الهوية</span>
                            <span class="mt-0.5 block text-[11px] leading-5 text-slate-500">
                                {{ $voucher->share_blur_id
                                    ? 'العميل يرى صورة هويته مموّهة بعد إدخال الرمز.'
                                    : 'العميل يرى صورة هويته بوضوح بعد إدخال الرمز.' }}
                            </span>
                        </span>
                        <input type="checkbox" class="peer sr-only" @checked($voucher->share_blur_id) onchange="this.form.submit()">
                        <span class="relative mt-0.5 h-5 w-9 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-[#7F1D2D] after:absolute after:start-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-4 rtl:peer-checked:after:-translate-x-4"></span>
                    </label>
                    <noscript>
                        <button type="submit" class="mt-2 w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600">
                            {{ $voucher->share_blur_id ? 'إلغاء التمويه' : 'تفعيل التمويه' }}
                        </button>
                    </noscript>
                </form>

                <form method="POST" action="{{ route('purchase-vouchers.regenerate-share', $voucher) }}" class="mt-4" data-confirm="سيتوقف الرابط والرمز الحاليان فورًا ويُنشأ رابط ورمز جديدان. متابعة؟" data-confirm-tone="warning">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                        إلغاء الرابط الحالي وإنشاء رابط جديد
                    </button>
                </form>
            </section>
        </aside>
    </div>
</div>

@if ($voucher->canCreatePurchaseInvoice() && $canCreateInvoice)
    @php
        $warehouseOptions = collect($warehouses ?? [])->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])->values()->all();
        // المقترح من الخادم؛ وإن وُجد مستودع وحيد يُحدَّد تلقائيًا. القيمة غير المتاحة تُصفَّر تلقائيًا بمكوّن البحث.
        $selectedWarehouseId = $suggestedWarehouseId ?? (count($warehouseOptions) === 1 ? $warehouseOptions[0]['id'] : null);
    @endphp
    {{-- مودال اختيار المستودع قبل إنشاء فاتورة الشراء — نفس نمط excelImportModal بصفحة فواتير الشراء --}}
    <dialog id="invoiceWarehouseModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="warehouse" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">اختيار المستودع</h2>
                    <p class="mt-0.5 text-xs text-slate-400">قبل إنشاء فاتورة الشراء من السند {{ $voucher->voucher_no }}</p>
                </div>
            </div>
            <button type="button" data-close-invoice-warehouse-modal aria-label="إغلاق"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <form method="GET" action="{{ route('purchase-invoices.create') }}" class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
            <input type="hidden" name="purchase_voucher" value="{{ $voucher->id }}">

            <p class="text-xs leading-6 text-slate-500">حدّد المستودع الذي ستُستلم فيه قطع السند؛ يمكنك تغييره لكل قطعة داخل الفاتورة.</p>

            @if ($warehouseOptions)
                <x-search-select name="warehouse_id" label="المستودع *"
                    :required="true" :selected="$selectedWarehouseId" :options="$warehouseOptions"
                    placeholder="اختر المستودع..." searchPlaceholder="ابحث عن مستودع..." />
            @else
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs font-semibold leading-6 text-amber-800" role="alert">
                    لا يوجد مستودع مخزون متاح لك. أضِف مستودعًا أو اطلب صلاحية الوصول إليه ثم أعد المحاولة.
                </div>
            @endif

            <div class="flex items-center gap-2 pt-1">
                <button type="submit" @disabled(! $warehouseOptions)
                    class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0">
                    <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                    إنشاء الفاتورة
                </button>
                <button type="button" data-close-invoice-warehouse-modal
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50 hover:text-slate-800">
                    إلغاء
                </button>
            </div>
        </form>
    </dialog>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
            ta.remove();
        });
    }

    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        var label = btn.querySelector('[data-copy-text]');
        var original = label.textContent;
        btn.addEventListener('click', function () {
            copyText(btn.dataset.copy).then(function () {
                label.textContent = btn.dataset.copiedLabel;
            }).catch(function () {
                label.textContent = 'تعذّر النسخ — انسخ يدويًا';
            }).finally(function () {
                window.setTimeout(function () { label.textContent = original; }, 2000);
            });
        });
    });

    // مودال اختيار المستودع قبل إنشاء فاتورة الشراء (يُرسل GET لصفحة إنشاء الفاتورة)
    var warehouseModal = document.getElementById('invoiceWarehouseModal');
    if (warehouseModal) {
        function openWarehouseModal() {
            if (!warehouseModal.open) warehouseModal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeWarehouseModal() {
            warehouseModal.close();
        }

        document.querySelectorAll('[data-open-invoice-warehouse-modal]').forEach(function (button) {
            button.addEventListener('click', openWarehouseModal);
        });

        warehouseModal.querySelectorAll('[data-close-invoice-warehouse-modal]').forEach(function (button) {
            button.addEventListener('click', closeWarehouseModal);
        });

        // close يُطلق عند الإغلاق بأي طريقة (زر، Esc، الخلفية) فيُعاد التمرير للصفحة دائمًا
        warehouseModal.addEventListener('close', function () {
            document.body.classList.remove('overflow-hidden');
        });

        // الخلفية = نقرة هدفها الـdialog نفسه وخارج صندوقه (نقرات الكيبورد على الأزرار بإحداثيات 0 لا تُغلق المودال)
        warehouseModal.addEventListener('click', function (event) {
            if (event.target !== warehouseModal) return;
            var rect = warehouseModal.getBoundingClientRect();
            var isBackdrop = event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom;
            if (isBackdrop) closeWarehouseModal();
        });
    }
});
</script>
@endsection
