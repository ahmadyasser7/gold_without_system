@extends('layouts.app')

@section('title', 'حجز قطعة بعربون')

@section('content')
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $customerType = old('customer_type', 'walk_in');
    $existingParty = $selectedCustomer ? ['id' => $selectedCustomer->id, 'name' => $selectedCustomer->name, 'number' => $selectedCustomer->number, 'type' => 'customer'] : null;
    $paymentMode = old('payment_mode', 'single');
    $existingSplits = old('payment_splits', []);
    $paymentMethods = ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
@endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('customer-reservations.index'),
        'title' => 'إنشاء حجز بعربون',
        'badge' => ['label' => 'حجز جديد', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('customer-reservations.store') }}">
        @csrf
        <div class="space-y-5">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="user" class="h-4 w-4"></i></span>
                        <div><h2 class="text-sm font-bold text-slate-800">بيانات العميل واستلام العربون</h2><p class="text-[11px] text-slate-400">نفس البحث السريع المستخدم في فاتورة البيع</p></div>
                    </div>
                    <div class="space-y-4 p-5">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع العميل</label>
                            <input type="hidden" name="customer_type" id="reservation-customer-type" value="{{ $customerType }}">
                            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                                <button type="button" data-reservation-customer-type="registered" class="rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $customerType === 'registered' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500' }}"><i data-lucide="user-check" class="me-1 inline h-3.5 w-3.5"></i>عميل مسجل</button>
                                <button type="button" data-reservation-customer-type="walk_in" class="rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $customerType === 'walk_in' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500' }}"><i data-lucide="store" class="me-1 inline h-3.5 w-3.5"></i>عميل نقدي</button>
                            </div>
                        </div>

                        <div id="reservation-registered" class="{{ $customerType === 'registered' ? '' : 'hidden' }}">
                            @include('partials._party-search-field', [
                                'fieldKey' => 'reservation_customer', 'allowTypeToggle' => false,
                                'singleType' => 'customer', 'customerSearchUrl' => route('customers.search'),
                                'hiddenIdName' => 'customer_id', 'hiddenTypeName' => 'reservation_party_type',
                                'required' => false, 'showQuickAdd' => true, 'selected' => $existingParty,
                            ])
                        </div>

                        <div id="reservation-walk-in" class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $customerType === 'walk_in' ? '' : 'hidden' }}">
                            <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم العميل</label><input name="walk_in_name" value="{{ old('walk_in_name') }}" class="{{ $field }}" placeholder="اسم العميل النقدي"></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الجوال</label><input name="walk_in_phone" value="{{ old('walk_in_phone') }}" class="{{ $field }}" placeholder="05xxxxxxxx" dir="ltr"></div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50/40 p-4">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                                <div><p class="text-xs font-bold text-slate-700">طريقة استلام العربون</p><p class="text-[11px] text-slate-400">دفعة واحدة أو توزيع العربون على أكثر من وسيلة</p></div>
                                <input type="hidden" name="payment_mode" id="reservation-payment-mode" value="{{ $paymentMode }}">
                                <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1">
                                    <button type="button" data-reservation-payment-mode="single" class="rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $paymentMode === 'single' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500' }}"><i data-lucide="credit-card" class="me-1 inline h-3.5 w-3.5"></i>دفع مفرد</button>
                                    <button type="button" data-reservation-payment-mode="split" class="rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $paymentMode === 'split' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500' }}"><i data-lucide="wallet-cards" class="me-1 inline h-3.5 w-3.5"></i>دفع مختلط</button>
                                </div>
                            </div>

                            <div id="reservation-single-payment" class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $paymentMode === 'split' ? 'hidden' : '' }}">
                                <x-search-select name="payment_method" id="reservation-payment-method" label="طريقة الدفع" :selected="old('payment_method', 'cash')" :options="collect($paymentMethods)->map(fn($label,$id)=>['id'=>$id,'label'=>$label])->values()" required />
                                <x-search-select name="cash_account_id" id="reservation-cash-account" label="الحساب المستلم" :selected="old('cash_account_id')" :options="$cashAccounts->map(fn($account)=>['id'=>$account->id,'label'=>$account->name])" placeholder="اختر الصندوق أو البنك..." required />
                                <div id="reservation-card-type" class="sm:col-span-2 {{ old('payment_method', 'cash') === 'card' ? '' : 'hidden' }}">
                                    <x-search-select name="card_type_id" label="نوع البطاقة" :selected="old('card_type_id')" :options="$cardTypes->map(fn($card)=>['id'=>$card->id,'label'=>$card->name,'sublabel'=>rtrim(rtrim(number_format($card->fee_percentage,2),'0'),'.').'%'])" placeholder="اختر نوع البطاقة..." />
                                </div>
                            </div>

                            <div id="reservation-split-payment" class="{{ $paymentMode === 'split' ? '' : 'hidden' }}">
                                <div class="mb-2 flex items-center justify-between gap-3"><p class="text-xs font-semibold text-slate-600">وسائل الدفع — يجب أن يساوي مجموعها مبلغ العربون</p><button type="button" id="reservation-add-split" class="inline-flex items-center gap-1 text-xs font-bold text-[#7F1D2D]"><i data-lucide="plus" class="h-3.5 w-3.5"></i>إضافة وسيلة</button></div>
                                <div id="reservation-split-status" class="mb-2 hidden rounded-lg px-3 py-2 text-xs font-bold"></div>
                                <div id="reservation-split-rows" class="space-y-2">
                                    @foreach ($existingSplits as $splitIndex => $split)
                                        @include('customer-reservations._payment-split-row', ['index' => $splitIndex, 'split' => $split])
                                    @endforeach
                                </div>
                                <template id="reservation-split-template">
                                    @include('customer-reservations._payment-split-row', ['index' => '__INDEX__', 'split' => []])
                                </template>
                            </div>
                        </div>
                        <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label><textarea name="notes" rows="3" class="{{ $field }}" placeholder="تفاصيل إضافية عن الحجز...">{{ old('notes') }}</textarea></div>
                    </div>
                </section>

                <aside class="h-fit overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:sticky lg:top-24">
                    <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4"><h2 class="text-sm font-bold text-slate-800">ملخص الحجز</h2><p class="text-[11px] text-slate-400">العربون وحساب ترحيله ومدة الحجز</p></div>
                    <div class="space-y-4 p-5">
                        <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ العربون</label><input id="reservation-deposit-amount" type="number" step="0.01" min="0.01" name="deposit_amount" value="{{ old('deposit_amount') }}" class="{{ $field }}" required></div>
                        <div>
                            <x-search-select name="deposit_account_id" id="reservation-deposit-account"
                                label="حساب ترحيل العربون"
                                :selected="old('deposit_account_id', $defaultDepositAccountId)"
                                :options="$depositAccounts->map(fn($account) => ['id' => $account->id, 'label' => $account->code.' — '.$account->name_ar])"
                                placeholder="اختر حساب ترحيل العربون..." searchPlaceholder="ابحث بالاسم أو الكود..." required />
                            <p class="mt-1.5 text-[11px] leading-5 text-slate-400">الحساب الدائن في قيد سند القبض — يُقترح من إعداد مستودع القطعة وتقدر تغيّره قبل الترحيل.</p>
                        </div>
                        <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">الحجز حتى</label><input type="datetime-local" name="expires_at" value="{{ old('expires_at', now()->addDays(3)->format('Y-m-d\TH:i')) }}" class="{{ $field }}" required></div>
                        <div class="rounded-xl bg-amber-50 p-3 text-[11px] leading-5 text-amber-800"><i data-lucide="info" class="me-1 inline h-3.5 w-3.5"></i>سعر الوحدة في بطاقة القطعة هو السعر المتفق عليه، ويجب ألا يتجاوز العربون هذا السعر.</div>
                        <button id="reservation-submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-extrabold text-white shadow-lg transition hover:bg-[#681825] disabled:cursor-not-allowed disabled:opacity-50"><i data-lucide="calendar-check" class="h-4 w-4"></i>حجز القطعة واستلام العربون</button>
                        <a href="{{ route('customer-reservations.index') }}" class="block text-center text-xs font-bold text-slate-500">إلغاء والعودة</a>
                    </div>
                </aside>
            </div>

            <section class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="gem" class="h-4 w-4"></i></span>
                    <div><h2 class="text-sm font-bold text-slate-800">القطعة المحجوزة</h2><p class="text-[11px] text-slate-400">ابحث بالكود أو الرقم الإضافي أو الموديل — الحجز يقبل قطعة واحدة</p></div>
                </div>
                @include('partials._sale-item-picker', ['initialItems' => $initialItems, 'maxItems' => 1, 'pickerLabel' => 'اختر القطعة المتوفرة المراد حجزها'])
            </section>
        </div>
    </form>
</div>

<script>
(function () {
    var hidden = document.getElementById('reservation-customer-type');
    var registered = document.getElementById('reservation-registered');
    var walkIn = document.getElementById('reservation-walk-in');
    document.querySelectorAll('[data-reservation-customer-type]').forEach(function (button) {
        button.addEventListener('click', function () {
            var type = button.dataset.reservationCustomerType;
            hidden.value = type;
            registered.classList.toggle('hidden', type !== 'registered');
            walkIn.classList.toggle('hidden', type !== 'walk_in');
            document.querySelectorAll('[data-reservation-customer-type]').forEach(function (candidate) {
                var active = candidate === button;
                candidate.classList.toggle('bg-[#7F1D2D]', active);
                candidate.classList.toggle('text-[#CDD3DA]', active);
                candidate.classList.toggle('shadow-sm', active);
                candidate.classList.toggle('text-slate-500', !active);
            });
        });
    });

    var paymentMode = document.getElementById('reservation-payment-mode');
    var singlePanel = document.getElementById('reservation-single-payment');
    var splitPanel = document.getElementById('reservation-split-payment');
    var splitRows = document.getElementById('reservation-split-rows');
    var splitTemplate = document.getElementById('reservation-split-template');
    var addSplit = document.getElementById('reservation-add-split');
    var splitStatus = document.getElementById('reservation-split-status');
    var depositAmount = document.getElementById('reservation-deposit-amount');
    var submitButton = document.getElementById('reservation-submit');
    var singleMethod = document.getElementById('reservation-payment-method');
    var singleCardType = document.getElementById('reservation-card-type');
    var singleCashAccount = document.getElementById('reservation-cash-account');
    var paymentDefaults = @json($warehousePaymentDefaults ?? []);
    var currentWarehouseIds = @json(collect($initialItems)->pluck('warehouse_id')->filter()->unique()->values());
    var applyingPaymentDefault = false;
    var depositAccountField = document.getElementById('reservation-deposit-account');
    var depositDefaults = @json($warehouseDepositDefaults ?? []);
    var fallbackDepositAccount = @json($defaultDepositAccountId);
    var depositAccountWasChanged = @json(old('deposit_account_id') !== null);
    var cashAccountWasChanged = @json(old('cash_account_id') !== null);
    var preserveExistingSplits = @json(old('payment_splits') !== null);
    var splitIndex = splitRows.querySelectorAll('[data-reservation-split-row]').length;

    function setSearchSelectValue(field, value) {
        if (!field) return;
        var wrap = field.closest('[data-search-select]');
        applyingPaymentDefault = true;
        if (wrap && typeof wrap._setSearchSelectValue === 'function') wrap._setSearchSelectValue(value || '');
        else if (wrap) {
            var option = JSON.parse(wrap.dataset.options || '[]').find(function (candidate) { return String(candidate.id) === String(value); });
            field.value = option ? String(value) : '';
            var display = wrap.querySelector('[data-ss-display]');
            if (display) { display.textContent = option ? option.label : display.dataset.placeholder; display.classList.toggle('text-slate-400', !option); display.classList.toggle('text-slate-700', !!option); display.classList.toggle('font-semibold', !!option); }
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
        applyingPaymentDefault = false;
    }

    function defaultAccount(method) {
        if (currentWarehouseIds.length !== 1) return null;
        var defaults = paymentDefaults[String(currentWarehouseIds[0])] || paymentDefaults[currentWarehouseIds[0]];
        return defaults ? defaults[method] : null;
    }

    function applyDepositAccountDefault() {
        if (depositAccountWasChanged) return;
        var accountId = fallbackDepositAccount;
        if (currentWarehouseIds.length === 1) {
            var warehouseDefault = depositDefaults[String(currentWarehouseIds[0])] || depositDefaults[currentWarehouseIds[0]];
            if (warehouseDefault) accountId = warehouseDefault;
        }
        setSearchSelectValue(depositAccountField, accountId);
    }

    function applySinglePaymentDefault(force) {
        if (!force && cashAccountWasChanged) return;
        var accountId = defaultAccount(singleMethod.value);
        setSearchSelectValue(singleCashAccount, accountId);
    }

    function applySplitPaymentDefaults(force) {
        if (preserveExistingSplits && !force) return;
        splitRows.querySelectorAll('[data-reservation-split-row]').forEach(function (row) {
            if (!force && row.dataset.accountChanged === '1') return;
            var method = row.querySelector('[data-reservation-split-method]');
            var account = row.querySelector('select[name$="[cash_account_id]"]');
            var accountId = method ? defaultAccount(method.value) : null;
            if (account) account.value = accountId ? String(accountId) : '';
        });
    }

    function updateSplitStatus() {
        if (paymentMode.value !== 'split') {
            splitStatus.classList.add('hidden');
            submitButton.disabled = false;
            return;
        }
        var target = Math.round((parseFloat(depositAmount.value) || 0) * 100) / 100;
        var total = 0;
        splitRows.querySelectorAll('[data-reservation-split-amount]').forEach(function (input) { total += parseFloat(input.value) || 0; });
        total = Math.round(total * 100) / 100;
        var difference = Math.round((target - total) * 100) / 100;
        var matches = target > 0 && Math.abs(difference) <= 0.01 && splitRows.querySelectorAll('[data-reservation-split-row]').length >= 2;
        splitStatus.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-red-50', 'text-red-700');
        splitStatus.classList.add(matches ? 'bg-emerald-50' : 'bg-red-50', matches ? 'text-emerald-700' : 'text-red-700');
        splitStatus.textContent = matches
            ? 'مجموع الدفعات مطابق لمبلغ العربون (' + target.toFixed(2) + ' ر.س)'
            : 'مجموع الدفعات ' + total.toFixed(2) + ' ر.س — المتبقي ' + difference.toFixed(2) + ' ر.س';
        submitButton.disabled = !matches;
    }

    function addSplitRow() {
        var row = splitTemplate.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[name]').forEach(function (field) { field.name = field.name.replace('__INDEX__', splitIndex); });
        splitIndex++;
        splitRows.appendChild(row);
        if (window.lucide) window.lucide.createIcons();
        updateSplitStatus();
    }

    function selectPaymentMode(mode) {
        paymentMode.value = mode;
        singlePanel.classList.toggle('hidden', mode !== 'single');
        splitPanel.classList.toggle('hidden', mode !== 'split');
        singlePanel.querySelectorAll('[name]').forEach(function (field) { field.disabled = mode !== 'single'; });
        splitPanel.querySelectorAll('[name]').forEach(function (field) { field.disabled = mode !== 'split'; });
        document.querySelectorAll('[data-reservation-payment-mode]').forEach(function (button) {
            var active = button.dataset.reservationPaymentMode === mode;
            button.classList.toggle('bg-[#7F1D2D]', active);
            button.classList.toggle('text-[#CDD3DA]', active);
            button.classList.toggle('shadow-sm', active);
            button.classList.toggle('text-slate-500', !active);
        });
        if (mode === 'split' && splitRows.children.length === 0) { addSplitRow(); addSplitRow(); }
        updateSplitStatus();
    }

    document.querySelectorAll('[data-reservation-payment-mode]').forEach(function (button) {
        button.addEventListener('click', function () { selectPaymentMode(button.dataset.reservationPaymentMode); });
    });
    addSplit.addEventListener('click', addSplitRow);
    depositAmount.addEventListener('input', updateSplitStatus);
    splitRows.addEventListener('input', updateSplitStatus);
    splitRows.addEventListener('click', function (event) {
        var removeButton = event.target.closest('[data-remove-reservation-split]');
        if (!removeButton) return;
        removeButton.closest('[data-reservation-split-row]').remove();
        updateSplitStatus();
    });
    splitRows.addEventListener('change', function (event) {
        var method = event.target.closest('[data-reservation-split-method]');
        if (!method) {
            if (event.target.matches('select[name$="[cash_account_id]"]')) event.target.closest('[data-reservation-split-row]').dataset.accountChanged = '1';
            return;
        }
        var row = method.closest('[data-reservation-split-row]');
        row.querySelector('[data-reservation-split-card]').classList.toggle('hidden', method.value !== 'card');
        var splitAccount = row.querySelector('select[name$="[cash_account_id]"]');
        var accountId = defaultAccount(method.value);
        if (splitAccount) { splitAccount.value = accountId ? String(accountId) : ''; row.dataset.accountChanged = '0'; }
    });
    singleCashAccount.addEventListener('change', function () { if (!applyingPaymentDefault) cashAccountWasChanged = true; });
    singleMethod.addEventListener('change', function () {
        singleCardType.classList.toggle('hidden', singleMethod.value !== 'card');
        cashAccountWasChanged = false;
        applySinglePaymentDefault(true);
    });
    if (depositAccountField) {
        depositAccountField.addEventListener('change', function () { if (!applyingPaymentDefault) depositAccountWasChanged = true; });
    }
    document.addEventListener('items:changed', function (event) {
        currentWarehouseIds = event.detail && event.detail.warehouseIds ? event.detail.warehouseIds : [];
        applySinglePaymentDefault(false);
        applySplitPaymentDefaults(false);
        applyDepositAccountDefault();
    });
    selectPaymentMode(paymentMode.value);
    applySinglePaymentDefault(false);
    applyDepositAccountDefault();
})();
</script>
@endsection
