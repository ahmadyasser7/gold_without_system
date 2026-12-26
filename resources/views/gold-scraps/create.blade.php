@extends('layouts.app')

@section('title', 'إتلاف ذهب جديد')

@section('content')
<div class="mx-auto max-w-[860px] space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('gold-scraps.index') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
            <i data-lucide="arrow-right" class="h-[18px] w-[18px]"></i>
        </a>
        <div>
            <h1 class="text-lg font-extrabold text-slate-800">إتلاف ذهب جديد</h1>
            <p class="text-xs text-slate-400">تحويل من عيار أقل إلى عيار 24 — الوزن الناتج وفرق العيار يُحسبان تلقائيًا.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    @if ($targets->isEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
            لا يوجد تصنيف ذهب بالوزن بعيار 24. أنشئ تصنيفًا من «التصنيفات» (نوع التتبع: بالوزن، العيار 24) ثم عُد هنا.
        </div>
    @elseif ($balances->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-500 shadow-sm">
            لا يوجد رصيد وزن بعيار أقل من 24 لتحويله.
        </div>
    @else
        <form method="POST" action="{{ route('gold-scraps.store') }}" data-scrap-form class="space-y-5 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            @csrf
            @php $fieldClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">التاريخ</label>
                    <input type="date" name="scrap_date" value="{{ old('scrap_date', now()->format('Y-m-d')) }}" required class="{{ $fieldClass }}">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">التحويل إلى (عيار 24)</label>
                    <select name="target_category_id" required class="{{ $fieldClass }}">
                        @foreach ($targets as $target)
                            <option value="{{ $target->id }}" @selected((int) old('target_category_id') === $target->id)>{{ $target->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">التحويل من (التصنيف — المستودع)</label>
                    <select name="balance_id" required data-balance class="{{ $fieldClass }}">
                        <option value="">اختر العيار المراد إتلافه…</option>
                        @foreach ($balances as $balance)
                            <option value="{{ $balance->id }}" data-karat="{{ $balance->category->karat }}" data-available="{{ (float) $balance->weight_grams }}"
                                @selected((int) old('balance_id') === $balance->id)>
                                {{ $balance->category->name }} (عيار {{ $balance->category->karat }}) — {{ $balance->warehouse->name ?? '—' }} — المتاح {{ number_format((float) $balance->weight_grams, 3) }} جم
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">الوزن المراد إتلافه (جم)</label>
                    <input type="number" name="weight_g" step="0.001" min="0.001" lang="en" dir="ltr" inputmode="decimal" required data-weight
                        value="{{ old('weight_g') }}" class="{{ $fieldClass }} text-left tabular-nums">
                    <p class="mt-1 text-[11px] text-slate-400" data-available-hint></p>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">المصنعية (ر.س) — تُضاف لتكلفة عيار 24</label>
                    <input type="number" name="manufacturing_fee" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" data-fee
                        value="{{ old('manufacturing_fee') }}" placeholder="0.00" class="{{ $fieldClass }} text-left tabular-nums">
                    <p class="mt-1 text-[11px] text-slate-400" data-fee-hint></p>
                </div>
                <div data-fee-pay class="hidden grid-cols-1 gap-4 rounded-xl border border-amber-100 bg-amber-50/50 p-4 sm:col-span-2 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">تُدفع المصنعية من</label>
                        <select name="fee_payment_type" data-fee-type class="{{ $fieldClass }}">
                            <option value="cash" @selected(old('fee_payment_type', 'cash') === 'cash')>صندوق / بنك (سند صرف مُرحّل)</option>
                            <option value="supplier" @selected(old('fee_payment_type') === 'supplier')>مورد — آجل (ذمة عليه)</option>
                        </select>
                    </div>
                    <div data-fee-cash>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">الحساب المالي</label>
                        <select name="fee_cash_account_id" class="{{ $fieldClass }}">
                            @foreach ($cashAccounts as $cashAccount)
                                <option value="{{ $cashAccount->id }}" @selected((int) old('fee_cash_account_id') === $cashAccount->id)>{{ $cashAccount->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-fee-supplier class="hidden">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">المورد</label>
                        <select name="fee_supplier_id" class="{{ $fieldClass }}">
                            <option value="">اختر المورد…</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((int) old('fee_supplier_id') === $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-[11px] leading-5 text-amber-800 sm:col-span-2">يُرحَّل قيد: مدين حساب مخزون المستودع، ودائن الصندوق/البنك أو المورد.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">ملاحظات (اختياري)</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" maxlength="1000" class="{{ $fieldClass }}">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">المعامل (العيار ÷ 24)</p>
                    <p class="mt-0.5 text-lg font-extrabold text-slate-700 tabular-nums" data-factor>—</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">الناتج عيار 24 (جم)</p>
                    <p class="mt-0.5 text-lg font-extrabold text-[#16856B] tabular-nums" data-pure>—</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-slate-500">فرق العيار (جم)</p>
                    <p class="mt-0.5 text-lg font-extrabold text-red-600 tabular-nums" data-diff>—</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('gold-scraps.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-500 hover:bg-slate-100">إلغاء</a>
                <button type="submit" data-scrap-submit class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ وتحويل إلى عيار 24
                </button>
            </div>
        </form>

        <script>
            (function () {
                var form = document.querySelector('[data-scrap-form]');
                if (!form) return;
                var select = form.querySelector('[data-balance]');
                var weight = form.querySelector('[data-weight]');
                var hint = form.querySelector('[data-available-hint]');
                var factor = form.querySelector('[data-factor]');
                var pure = form.querySelector('[data-pure]');
                var diff = form.querySelector('[data-diff]');
                var fee = form.querySelector('[data-fee]');
                var feeHint = form.querySelector('[data-fee-hint]');
                var feePay = form.querySelector('[data-fee-pay]');
                var feeType = form.querySelector('[data-fee-type]');
                var feeCash = form.querySelector('[data-fee-cash]');
                var feeSupplier = form.querySelector('[data-fee-supplier]');

                function fmt(n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); }

                function update() {
                    var opt = select.options[select.selectedIndex];
                    var karat = opt ? parseFloat(opt.getAttribute('data-karat')) : NaN;
                    var available = opt ? parseFloat(opt.getAttribute('data-available')) : NaN;
                    var w = parseFloat(weight.value);

                    hint.textContent = isNaN(available) ? '' : 'المتاح: ' + fmt(available) + ' جم';
                    factor.textContent = isNaN(karat) ? '—' : (karat / 24).toFixed(4);
                    feeHint.textContent = '';
                    var showPay = parseFloat(fee.value) > 0;
                    feePay.classList.toggle('hidden', !showPay);
                    feePay.classList.toggle('grid', showPay);
                    feeCash.classList.toggle('hidden', feeType.value !== 'cash');
                    feeSupplier.classList.toggle('hidden', feeType.value !== 'supplier');
                    if (isNaN(karat) || isNaN(w) || w <= 0) { pure.textContent = '—'; diff.textContent = '—'; return; }
                    var p = Math.round(w * karat / 24 * 1000) / 1000;
                    pure.textContent = fmt(p);
                    diff.textContent = fmt(Math.round((w - p) * 1000) / 1000);
                    var f = parseFloat(fee.value);
                    if (!isNaN(f) && f > 0 && p > 0) { feeHint.textContent = 'مصنعية الجرام (عيار 24): ' + (f / p).toFixed(2) + ' ر.س'; }
                }

                select.addEventListener('change', update);
                weight.addEventListener('input', update);
                fee.addEventListener('input', update);
                feeType.addEventListener('change', update);
                form.addEventListener('submit', function () {
                    var btn = form.querySelector('[data-scrap-submit]');
                    if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }
                });
                update();
            })();
        </script>
    @endif
</div>
@endsection
