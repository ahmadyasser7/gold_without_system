@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    // قفل أجزاء الرأس عند تصحيح فاتورة مُرحّلة جمّد مستندٌ لاحق بياناتها (مرتجع مُرحّل أو سند
    // شراء مرتبط). الحقول المخفية تبقى داخل المجموعة فتُرسل بقيمها الحالية بلا تغيير، والخادم
    // يرفض أي تلاعب — القفل هنا شرح وتجربة استخدام لا حماية.
    $lockParty = $lockParty ?? false;
    $lockSettlement = $lockSettlement ?? false;
    $headerLockNote = $headerLockNote ?? null;
    $lockedBox = 'pointer-events-none select-none opacity-60';
@endphp

<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#14532D]/[0.08] text-[#14532D]">
            <i data-lucide="truck" class="h-4 w-4"></i>
        </span>
        <div>
            <h2 class="text-sm font-bold text-slate-800">بيانات الطرف المصدر</h2>
            <p class="text-[11px] text-slate-400">حدّد مصدر القطع (عميل أو مورد) وطريقة التسديد المتفق عليها</p>
        </div>
    </div>

    <div class="p-5">
        @if ($headerLockNote)
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-6 text-amber-800">
                <i data-lucide="lock" class="mt-1 h-3.5 w-3.5 shrink-0"></i>
                <span>{{ $headerLockNote }}</span>
            </div>
        @endif
        @php
            $existingParty = null;
            if (isset($invoice)) {
                $existingParty = $invoice->party_type === 'customer'
                    ? ($invoice->customer ? ['id' => $invoice->customer->id, 'name' => $invoice->customer->name, 'number' => $invoice->customer->number, 'type' => 'customer'] : null)
                    : ($invoice->supplier ? ['id' => $invoice->supplier->id, 'name' => $invoice->supplier->name, 'number' => $invoice->supplier->number, 'type' => 'supplier'] : null);
            }
            $existingPartyType = isset($invoice) && $invoice->isCashCustomer()
                ? 'cash_customer'
                : ($invoice->party_type ?? 'supplier');

            // تعبئة مسبقة عند «إنشاء فاتورة شراء» من سند شراء (فاتورة جديدة فقط)
            $partyPrefill = ! isset($invoice) ? ($partyPrefill ?? null) : null;
            if ($partyPrefill) {
                $existingParty = $partyPrefill['selected'];
                $existingPartyType = $partyPrefill['type'];
            }
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {{-- المجموعة المقفلة تُغلَّف بصندوق حقيقي (لا display:contents) لأن opacity و
                 pointer-events لا تنطبقان على عنصر بلا صندوق عرض. تُرسم فقط عند القفل حتى لا
                 يتغير تخطيط صفحة الإنشاء والمسودة. --}}
            @if ($lockParty)
            <div class="sm:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $lockedBox }}" aria-disabled="true">
            @endif
            @include('partials._party-search-field', [
                'fieldKey' => 'party',
                'allowTypeToggle' => true,
                'initialType' => old('party_type', $existingPartyType),
                'customerSearchUrl' => route('customers.search'),
                'supplierSearchUrl' => route('suppliers.search'),
                'hiddenIdName' => 'party_id',
                'hiddenTypeName' => 'party_type',
                'selected' => $existingParty,
                'showQuickAdd' => true,
                'allowCashCustomer' => true,
                'locked' => $lockParty,
            ])

            <div id="cash-customer-name-field" class="{{ old('party_type', $existingPartyType) === 'cash_customer' ? '' : 'hidden' }}">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم العميل النقدي</label>
                <input type="text" name="walk_in_name" value="{{ old('walk_in_name', $invoice->walk_in_name ?? ($partyPrefill['walk_in_name'] ?? '')) }}" maxlength="150" @readonly($lockParty) @if ($lockParty) tabindex="-1" @endif class="{{ $field }}" placeholder="اكتب اسم العميل">
            </div>

            <div id="cash-customer-phone-field" class="{{ old('party_type', $existingPartyType) === 'cash_customer' ? '' : 'hidden' }}">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الجوال (اختياري)</label>
                <input type="tel" name="walk_in_phone" value="{{ old('walk_in_phone', $invoice->walk_in_phone ?? ($partyPrefill['walk_in_phone'] ?? '')) }}" maxlength="30" lang="en" dir="ltr" inputmode="tel" @readonly($lockParty) @if ($lockParty) tabindex="-1" @endif class="{{ $field }} text-left tabular-nums" placeholder="05xxxxxxxx">
            </div>
            <div id="cash-customer-identity-fields" class="sm:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-3 {{ old('party_type', $existingPartyType) === 'cash_customer' ? '' : 'hidden' }}">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الهوية <span class="text-red-600">*</span></label>
                    <input type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number', $invoice->walk_in_identity_number ?? ($partyPrefill['walk_in_identity_number'] ?? '')) }}" maxlength="50" inputmode="numeric" dir="ltr" lang="en" @readonly($lockParty) @if ($lockParty) tabindex="-1" @endif class="{{ $field }} text-left tabular-nums">
                    @error('walk_in_identity_number') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <x-search-select name="walk_in_nationality_country_id" id="cash-customer-nationality-select" label="الجنسية *"
                        :selected="old('walk_in_nationality_country_id', $invoice->walk_in_nationality_country_id ?? ($partyPrefill['walk_in_nationality_country_id'] ?? ''))"
                        :options="($countries ?? collect())->map(fn ($c) => ['id' => $c->id, 'label' => $c->country_name_ar])"
                        placeholder="اختر الجنسية..." searchPlaceholder="ابحث..." />
                    @error('walk_in_nationality_country_id') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الميلاد (اختياري)</label>
                    <input type="date" name="walk_in_birth_date" value="{{ old('walk_in_birth_date', isset($invoice) ? $invoice->walk_in_birth_date?->format('Y-m-d') : ($partyPrefill['walk_in_birth_date'] ?? '')) }}" max="{{ now()->format('Y-m-d') }}" @readonly($lockParty) @if ($lockParty) tabindex="-1" @endif class="{{ $field }}">
                    @error('walk_in_birth_date') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            @if ($lockParty)
            </div>
            @endif

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الفاتورة</label>
                <div class="relative">
                    <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', isset($invoice) ? $invoice->invoice_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                </div>
            </div>

            @if ($lockSettlement)
            <div class="sm:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $lockedBox }}" aria-disabled="true">
            @endif
            @include('partials._payment-timing-field', [
                'timingFieldKey' => 'purchase_invoice',
                'locked' => $lockSettlement,
                'selectedTiming' => $invoice->payment_timing ?? 'deferred',
                'deferredHint' => 'يُسدد لاحقًا على حساب الطرف المصدر',
                'immediateHint' => 'يُسدد نقدًا الآن من الصندوق',
            ])

            <div id="cash-account-field" class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2 {{ old('payment_timing', $invoice->payment_timing ?? 'deferred') === 'immediate' ? '' : 'hidden' }}">
                <x-search-select name="payment_method" id="purchase-payment-method-select" label="طريقة السداد" :disabled="$lockSettlement"
                    :selected="old('payment_method', $invoice->payment_method ?? (isset($invoice) ? '' : 'cash'))"
                    :options="[
                        ['id' => 'cash', 'label' => 'نقدًا'],
                        ['id' => 'transfer', 'label' => 'تحويل بنكي'],
                        ['id' => 'card', 'label' => 'بطاقة'],
                    ]"
                    placeholder="اختر طريقة السداد..." searchPlaceholder="ابحث..." />
                <x-search-select name="cash_account_id" id="purchase-cash-account-select" label="الحساب المسدَّد منه" :disabled="$lockSettlement"
                    :selected="old('cash_account_id', $invoice->cash_account_id ?? '')"
                    :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                    placeholder="اختر صندوق أو حساب بنكي..." searchPlaceholder="ابحث..." />
            </div>
            @if ($lockSettlement)
            </div>
            @endif

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes', $invoice->notes ?? ($partyPrefill['notes'] ?? '')) }}</textarea>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var hidden = document.getElementById('purchase_invoice_hidden');
        var partyType = document.getElementById('party_type');
        var cashCustomerNameField = document.getElementById('cash-customer-name-field');
        var cashCustomerPhoneField = document.getElementById('cash-customer-phone-field');
        var cashCustomerIdentityFields = document.getElementById('cash-customer-identity-fields');
        var cashCustomerIdentityInput = cashCustomerIdentityFields.querySelector('input[name=walk_in_identity_number]');
        var cashCustomerNameInput = cashCustomerNameField.querySelector('input');
        var cashField = document.getElementById('cash-account-field');
        var timingGroup = document.querySelector('[data-payment-timing-group="purchase_invoice"]');
        var deferredButton = timingGroup.querySelector('[data-payment-timing-btn="deferred"]');
        var immediateButton = timingGroup.querySelector('[data-payment-timing-btn="immediate"]');

        function syncCashCustomer() {
            var cashCustomer = partyType.value === 'cash_customer';
            deferredButton.disabled = cashCustomer;
            deferredButton.classList.toggle('cursor-not-allowed', cashCustomer);
            deferredButton.classList.toggle('opacity-40', cashCustomer);
            cashCustomerNameField.classList.toggle('hidden', !cashCustomer);
            cashCustomerPhoneField.classList.toggle('hidden', !cashCustomer);
            cashCustomerIdentityFields.classList.toggle('hidden', !cashCustomer);
            cashCustomerNameInput.required = cashCustomer;
            cashCustomerIdentityInput.required = cashCustomer && !'{{ isset($invoice) && $invoice->status !== 'draft' ? '1' : '' }}';
            if (cashCustomer && hidden.value !== 'immediate') immediateButton.click();
        }

        // طريقة السداد → الحساب الافتراضي لها (من افتراضيات الاستلام)، ما لم يغيّره المستخدم يدويًا.
        var methodField = document.getElementById('purchase-payment-method-select');
        var accountField = document.getElementById('purchase-cash-account-select');
        var paymentDefaults = @json($paymentDefaults ?? []);
        var accountChanged = @json(old('cash_account_id') !== null || isset($invoice));
        var applyingDefault = false;

        function setSearchSelectValue(field, value) {
            if (!field) return;
            var wrap = field.closest('[data-search-select]');
            applyingDefault = true;
            if (wrap && typeof wrap._setSearchSelectValue === 'function') {
                wrap._setSearchSelectValue(value || '');
            } else if (wrap) {
                var option = JSON.parse(wrap.dataset.options || '[]').find(function (candidate) { return String(candidate.id) === String(value); });
                field.value = option ? String(value) : '';
                var display = wrap.querySelector('[data-ss-display]');
                if (display) { display.textContent = option ? option.label : display.dataset.placeholder; display.classList.toggle('text-slate-400', !option); display.classList.toggle('text-slate-700', !!option); display.classList.toggle('font-semibold', !!option); }
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
            applyingDefault = false;
        }

        function applyPaymentDefault(force) {
            if (!force && accountChanged) return;
            setSearchSelectValue(accountField, methodField ? paymentDefaults[methodField.value] : null);
        }

        if (accountField) accountField.addEventListener('change', function () { if (!applyingDefault) accountChanged = true; });
        if (methodField) methodField.addEventListener('change', function () { accountChanged = false; applyPaymentDefault(true); });

        hidden.addEventListener('change', function () {
            cashField.classList.toggle('hidden', hidden.value !== 'immediate');
            if (hidden.value === 'immediate' && accountField && !accountField.value) applyPaymentDefault(true);
        });
        partyType.addEventListener('change', syncCashCustomer);
        syncCashCustomer();
    })();
</script>
