@php
    $noStock = current_workspace_is_no_stock();
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $reservation = $availableReservation ?? null;
    $existingCustomer = $invoice->customer ?? $reservation?->customer;
    $existingCustomerType = isset($invoice) ? ($invoice->customer_id ? 'registered' : 'walk_in') : ($reservation?->customer_id ? 'registered' : 'walk_in');
    $existingParty = $existingCustomer
        ? ['id' => $existingCustomer->id, 'name' => $existingCustomer->name, 'number' => $existingCustomer->number, 'type' => 'customer']
        : null;
    $existingSplits = old('payment_splits', $invoice->payment_allocations ?? []);
    $paymentMode = old('payment_mode', ! empty($invoice->payment_allocations ?? null) ? 'split' : 'single');
    // «وزن بدون مخزون»: الترتيب نقد ثم شبكة ثم تحويل بنكي؛ بقية المساحات تبقى على ترتيبها.
    $paymentMethodLabels = current_workspace_is_no_stock()
        ? ['cash' => 'نقدًا', 'card' => 'شبكة', 'transfer' => 'تحويل بنكي']
        : ['cash' => 'نقدًا', 'transfer' => 'تحويل بنكي', 'card' => 'شبكة'];
    // طريقة الدفع إلزامية، و«آجل» خيار صريح (على حساب العميل المسجّل). مسودة قديمة بلا طريقة لعميل مسجّل = آجل.
    $paymentMethodLabels['credit'] = 'آجل (على حساب العميل)';
    $selectedPaymentMethod = (string) old('payment_method', isset($invoice)
        ? ($invoice->payment_method ?: ($invoice->customer_id && empty($invoice->payment_allocations) ? 'credit' : ''))
        : '');
    $walkInHasTaxNumber = (bool) old('walk_in_has_tax_number', $invoice->walk_in_has_tax_number ?? false);
    $walkInTaxFieldsVisible = old('customer_type', $existingCustomerType) === 'walk_in' && $walkInHasTaxNumber;
@endphp

<div class="{{ $noStock ? '' : 'overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm' }}">
    <div class="{{ $noStock ? 'hidden' : 'flex' }} items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1E3A5F]/[0.08] text-[#1E3A5F]">
            <i data-lucide="user" class="h-4 w-4"></i>
        </span>
        <div>
            <h2 class="text-sm font-bold text-slate-800">{{ $noStock ? 'بيانات المشتري والدفع' : 'بيانات العميل والدفع' }}</h2>
            <p class="text-[11px] text-slate-400">اختر عميلًا مسجّلًا أو أدخل بيانات عميل نقدي</p>
        </div>
    </div>

    <div class="p-5">
        @if(!isset($invoice) && !$reservation && ($availableReservations ?? collect())->isNotEmpty())
            <div class="mb-4">
                <button type="button" data-open-reservation-picker class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-extrabold text-amber-800 transition hover:border-amber-300 hover:bg-amber-100">
                    <i data-lucide="calendar-search" class="h-4 w-4"></i>
                    استدعاء حجز وعربون
                    <span class="rounded-full bg-white px-2 py-0.5 text-[10px] text-amber-700">{{ $availableReservations->count() }}</span>
                </button>
            </div>

            <dialog id="reservationPickerModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-4xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-l from-amber-50 to-white px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700"><i data-lucide="calendar-days" class="h-5 w-5"></i></span>
                        <div><h2 class="font-extrabold text-slate-800">اختيار حجز وعربون</h2><p class="mt-0.5 text-xs text-slate-400">اختر الحجز لإضافة العميل والقطعة وخصم رصيد العربون تلقائيًا.</p></div>
                    </div>
                    <button type="button" data-close-reservation-picker class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>
                <div class="p-5">
                    <div class="relative mb-4">
                        <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="search" data-reservation-search class="{{ $field }} ps-10" placeholder="ابحث برقم الحجز أو العميل أو كود القطعة...">
                    </div>
                    <div class="max-h-[60vh] space-y-2 overflow-y-auto" data-reservation-list>
                        @foreach($availableReservations as $available)
                            <a href="{{ route('sales-invoices.create', ['customer_reservation' => $available->id]) }}" data-reservation-row data-reservation-search-text="{{ mb_strtolower($available->reservation_no.' '.$available->partyName().' '.$available->jewelryItem->item_code) }}" class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 px-4 py-3 transition hover:border-amber-300 hover:bg-amber-50 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-center">
                                <div><p class="text-[10px] font-semibold text-slate-400">رقم الحجز</p><p class="font-mono text-xs font-bold text-slate-700">{{ $available->reservation_no }}</p></div>
                                <div><p class="text-[10px] font-semibold text-slate-400">العميل</p><p class="text-xs font-bold text-slate-700">{{ $available->partyName() }}</p></div>
                                <div><p class="text-[10px] font-semibold text-slate-400">القطعة</p><p class="font-mono text-xs font-bold text-slate-700">{{ $available->jewelryItem->item_code }}</p></div>
                                <div class="rounded-lg bg-amber-100 px-3 py-2 text-center"><p class="text-[10px] font-semibold text-amber-700">العربون المتاح</p><p class="text-sm font-extrabold text-amber-900">{{ number_format($available->remainingDeposit(), 2) }}</p></div>
                            </a>
                        @endforeach
                        <p data-reservation-empty class="hidden py-8 text-center text-xs text-slate-400">لا توجد حجوزات مطابقة للبحث.</p>
                    </div>
                </div>
            </dialog>
        @endif
        <div class="mb-4">
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع العميل</label>
            <input type="hidden" name="customer_type" id="customer-type-hidden" value="{{ old('customer_type', $existingCustomerType) }}">
            <div class="{{ $noStock ? 'flex w-full' : 'inline-flex' }} rounded-xl border border-slate-200 bg-slate-50 p-1">
                @if ($noStock)
                <button type="button" data-customer-type-btn="walk_in" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 {{ $noStock ? 'flex-1 justify-center' : '' }} text-xs font-bold transition {{ old('customer_type', $existingCustomerType) === 'walk_in' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="store" class="h-3.5 w-3.5"></i> عميل نقدي
                </button>
                <button type="button" data-customer-type-btn="registered" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 {{ $noStock ? 'flex-1 justify-center' : '' }} text-xs font-bold transition {{ old('customer_type', $existingCustomerType) === 'registered' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="user-check" class="h-3.5 w-3.5"></i> عميل مسجّل
                </button>
                @else
                <button type="button" data-customer-type-btn="registered" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 {{ $noStock ? 'flex-1 justify-center' : '' }} text-xs font-bold transition {{ old('customer_type', $existingCustomerType) === 'registered' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="user-check" class="h-3.5 w-3.5"></i> عميل مسجّل
                </button>
                <button type="button" data-customer-type-btn="walk_in" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 {{ $noStock ? 'flex-1 justify-center' : '' }} text-xs font-bold transition {{ old('customer_type', $existingCustomerType) === 'walk_in' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                    <i data-lucide="store" class="h-3.5 w-3.5"></i> عميل نقدي
                </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div id="registered-customer-field" class="sm:col-span-2 {{ old('customer_type', $existingCustomerType) === 'walk_in' ? 'hidden' : '' }}">
                @include('partials._party-search-field', [
                    'fieldKey' => 'party',
                    'allowTypeToggle' => false,
                    'singleType' => 'customer',
                    'customerSearchUrl' => route('customers.search'),
                    'hiddenIdName' => 'party_id',
                    'hiddenTypeName' => 'party_type_display',
                    'required' => false,
                    'showQuickAdd' => true,
                    'selected' => $existingParty,
                ])
            </div>

            <div id="walk-in-name-field" class="{{ old('customer_type', $existingCustomerType) === 'walk_in' ? '' : 'hidden' }}">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $noStock ? 'اسم المشتري' : 'اسم العميل النقدي' }}</label>
                <input type="text" name="walk_in_name" value="{{ old('walk_in_name', $invoice->walk_in_name ?? $reservation?->walk_in_name ?? '') }}" class="{{ $field }}">
            </div>
            <div id="walk-in-phone-field" class="{{ old('customer_type', $existingCustomerType) === 'walk_in' ? '' : 'hidden' }}">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $noStock ? 'رقم الجوال' : 'جوال العميل النقدي (اختياري)' }}</label>
                <input type="text" name="walk_in_phone" value="{{ old('walk_in_phone', $invoice->walk_in_phone ?? $reservation?->walk_in_phone ?? '') }}" class="{{ $field }}">
            </div>

            {{-- «وزن بدون مخزون»: لا رقم ضريبي للعميل النقدي؛ يبقى الـDOM مخفيًا ليعمل سكربت التبديل. --}}
            <div class="{{ $noStock ? 'hidden' : 'contents' }}">
            <div id="walk-in-tax-toggle-field" class="sm:col-span-2 {{ old('customer_type', $existingCustomerType) === 'walk_in' ? '' : 'hidden' }}">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 transition hover:border-[#A8B0BB] hover:bg-white">
                    <input type="checkbox" id="walk-in-has-tax-number" name="walk_in_has_tax_number" value="1" @checked($walkInHasTaxNumber)
                        class="h-4 w-4 rounded border-slate-300 text-[#1E3A5F] focus:ring-[#1E3A5F]/20">
                    <span>
                        <span class="block text-sm font-bold text-slate-700">هل يوجد رقم ضريبي؟</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">فعّل الخيار لإضافة بيانات المنشأة للفاتورة النقدية</span>
                    </span>
                </label>
            </div>

            <div id="walk-in-tax-details" class="sm:col-span-2 {{ $walkInTaxFieldsVisible ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 gap-4 rounded-xl border border-[#1E3A5F]/10 bg-[#1E3A5F]/[0.025] p-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">العنوان الوطني <span class="text-red-600">*</span></label>
                        <input type="text" name="walk_in_national_address" value="{{ old('walk_in_national_address', $invoice->walk_in_national_address ?? '') }}" maxlength="500" data-walk-in-tax-input class="{{ $field }}" placeholder="المدينة، الحي، الشارع، رقم المبنى، الرمز البريدي">
                        @error('walk_in_national_address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الرقم الضريبي <span class="text-red-600">*</span></label>
                        <input type="text" name="walk_in_tax_number" value="{{ old('walk_in_tax_number', $invoice->walk_in_tax_number ?? '') }}" maxlength="50" inputmode="numeric" dir="ltr" data-walk-in-tax-input class="{{ $field }} text-left tabular-nums" placeholder="3xxxxxxxxxxxxxx">
                        @error('walk_in_tax_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم السجل التجاري <span class="text-red-600">*</span></label>
                        <input type="text" name="walk_in_commercial_register" value="{{ old('walk_in_commercial_register', $invoice->walk_in_commercial_register ?? '') }}" maxlength="50" inputmode="numeric" dir="ltr" data-walk-in-tax-input class="{{ $field }} text-left tabular-nums" placeholder="رقم السجل التجاري">
                        @error('walk_in_commercial_register') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
            </div>

            {{--
                المرحلة 3 من ميزة "سجل مخاطر العميل" (راجع customer_risk_record_design_approved.md):
                حقول هوية إضافية للزبون النقدي — تظهر فقط عند customer_type=walk_in ومبلغ الفاتورة
                يتجاوز حد المعاملة النقدية (cashTransactionThreshold). لو الحد فارغًا بالإعدادات
                (null)، هذا القسم يبقى مخفيًا دائمًا ولا يُطبَّق عليه أي تحقق (الميزة معطّلة تلقائيًا).
                التحقق الفعلي والمُلزم بالسيرفر — هذا فقط تجربة استخدام أسرع (نفس نمط split payment أعلاه).
            --}}
            @if ($noStock)
            <div id="walk-in-document-field" class="sm:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ old('customer_type', isset($invoice) && $invoice->customer_id ? 'registered' : 'walk_in') === 'walk_in' ? '' : 'hidden' }}">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع الوثيقة</label>
                    <select name="walk_in_identity_type" data-walk-in-identity-input class="{{ $field }}">
                        <option value="">— اختر —</option>
                        @foreach (\App\Support\IdentityTypes::labels() as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(old('walk_in_identity_type', $invoice->walk_in_identity_type ?? '') === $typeKey)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @error('walk_in_identity_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الوثيقة</label>
                    <input type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number', $invoice->walk_in_identity_number ?? '') }}" maxlength="50" dir="ltr" data-walk-in-identity-input class="{{ $field }} text-left tabular-nums">
                    @error('walk_in_identity_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            @endif

            <div id="walk-in-identity-field" class="sm:col-span-2 hidden">
                <div class="grid grid-cols-1 gap-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4 {{ $noStock ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }}">
                    <p class="flex items-start gap-2 text-xs font-semibold text-amber-800 {{ $noStock ? 'sm:col-span-2' : 'sm:col-span-3' }}">
                        <i data-lucide="triangle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                        مبلغ الفاتورة يتجاوز حد المعاملة النقدية — {{ $noStock ? 'أدخل وثيقة العميل النقدي وجنسيته قبل الحفظ.' : 'أدخل بيانات هوية العميل النقدي قبل الحفظ.' }}
                    </p>
                    @unless ($noStock)
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع الهوية <span class="text-red-600">*</span></label>
                        <select name="walk_in_identity_type" data-walk-in-identity-input class="{{ $field }}">
                            <option value="">— اختر —</option>
                            <option value="national_id" @selected(old('walk_in_identity_type', $invoice->walk_in_identity_type ?? '') === 'national_id')>هوية وطنية</option>
                            <option value="iqama" @selected(old('walk_in_identity_type', $invoice->walk_in_identity_type ?? '') === 'iqama')>هوية مقيم</option>
                            <option value="passport" @selected(old('walk_in_identity_type', $invoice->walk_in_identity_type ?? '') === 'passport')>جواز سفر</option>
                        </select>
                        @error('walk_in_identity_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الهوية <span class="text-red-600">*</span></label>
                        <input type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number', $invoice->walk_in_identity_number ?? '') }}" maxlength="50" inputmode="numeric" dir="ltr" data-walk-in-identity-input class="{{ $field }} text-left tabular-nums">
                        @error('walk_in_identity_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    <div>
                        <x-search-select name="walk_in_nationality_country_id" id="walk-in-nationality-select" label="الجنسية"
                            :selected="old('walk_in_nationality_country_id', $invoice->walk_in_nationality_country_id ?? '')"
                            :options="($countries ?? collect())->map(fn ($c) => ['id' => $c->id, 'label' => $c->country_name_ar])"
                            placeholder="اختر الجنسية..." searchPlaceholder="ابحث..." />
                        @error('walk_in_nationality_country_id')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            @if($reservation)
            <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-4">
                <input type="hidden" name="customer_reservation_id" value="{{ $reservation->id }}">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-bold text-amber-700">عربون مرتبط — {{ $reservation->reservation_no }}</p><p class="mt-1 text-sm font-extrabold text-slate-800">الرصيد المتاح {{ number_format($reservation->remainingDeposit(),2) }} ر.س</p></div><div class="w-52"><label class="mb-1 block text-xs font-bold text-slate-600">العربون المستخدم بالفاتورة</label><input id="deposit-applied-input" type="number" name="deposit_applied" step="0.01" value="{{ old('deposit_applied', $invoice->deposit_applied ?? $reservation->remainingDeposit()) }}" readonly class="{{ $field }} cursor-not-allowed bg-slate-100"></div></div>
                <p class="mt-2 text-[11px] text-amber-700">سيُخصم هذا المبلغ تلقائيًا من المطلوب دفعه، ويُقفل حساب العربون عند ترحيل الفاتورة.</p>
            </div>
            @endif

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">نمط الدفع</label>
                <input type="hidden" name="payment_mode" id="payment-mode-hidden" value="{{ $paymentMode }}">
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                    <button type="button" data-payment-mode-btn="single" class="payment-mode-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $paymentMode !== 'split' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                        <i data-lucide="wallet" class="h-3.5 w-3.5"></i> دفعة واحدة
                    </button>
                    <button type="button" data-payment-mode-btn="split" class="payment-mode-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $paymentMode === 'split' ? 'bg-[#1E3A5F] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                        <i data-lucide="wallet-cards" class="h-3.5 w-3.5"></i> دفع مختلط
                    </button>
                </div>
            </div>

            <div id="payment-single-panel" class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2 {{ $paymentMode === 'split' ? 'hidden' : '' }}">
                <div>
                <x-search-select name="payment_method" id="payment-method-select" label="طريقة الدفع *"
                    :selected="$selectedPaymentMethod"
                    :options="collect($paymentMethodLabels)->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values()->all()"
                    placeholder="— اختر طريقة الدفع —" searchPlaceholder="ابحث..." />
                @error('payment_method')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
                </div>
                <div id="cash-account-field" class="{{ in_array($selectedPaymentMethod, ['', 'credit'], true) ? 'hidden' : '' }}">
                    <x-search-select name="cash_account_id" id="sales-cash-account-select" label="الحساب المستلم"
                        :selected="old('cash_account_id', $invoice->cash_account_id ?? '')"
                        :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                        placeholder="اختر صندوق أو حساب بنكي..." searchPlaceholder="ابحث..." />
                    @error('cash_account_id')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div id="card-type-field" class="sm:col-span-2 {{ old('payment_method', $invoice->payment_method ?? '') === 'card' ? '' : 'hidden' }}">
                    @if ($cardFeesEnabled)
                        <x-search-select name="card_type_id" label="نوع البطاقة"
                            :selected="old('card_type_id', $invoice->card_type_id ?? '')"
                            :options="$cardTypes->map(fn ($ct) => ['id' => $ct->id, 'label' => $ct->name, 'sublabel' => $ct->feeLabel()])"
                            placeholder="اختر نوع البطاقة..." searchPlaceholder="ابحث..." />
                        @error('card_type_id')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    @else
                        <x-search-select name="card_label" label="نوع البطاقة"
                            :selected="old('card_label', $invoice->card_label ?? '')"
                            :options="collect($cardLabels)->map(fn ($label) => ['id' => $label, 'label' => $label])"
                            placeholder="اختر نوع البطاقة..." searchPlaceholder="ابحث..." />
                    @endif
                </div>
            </div>

            <div id="payment-split-panel" class="sm:col-span-2 {{ $paymentMode === 'split' ? '' : 'hidden' }}">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-600">وسائل الدفع <span class="font-normal text-slate-400">— يجب أن يساوي المجموع المبلغ المطلوب بعد خصم العربون</span></p>
                    <button type="button" id="add-payment-split" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E3A5F] hover:underline">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i> إضافة وسيلة
                    </button>
                </div>
                <div id="split-payment-status" class="mb-2 hidden items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-bold">
                    <span id="split-status-icon-ok" class="hidden"><i data-lucide="check-circle" class="h-3.5 w-3.5"></i></span>
                    <span id="split-status-icon-bad" class="hidden"><i data-lucide="triangle-alert" class="h-3.5 w-3.5"></i></span>
                    <span id="split-payment-status-text"></span>
                </div>
                <div id="payment-split-rows" class="space-y-2">
                    @foreach ($existingSplits as $splitIndex => $split)
                        <div class="payment-split-row rounded-xl border border-slate-200 bg-slate-50/50 p-3" data-split-row>
                            <div class="grid grid-cols-1 items-end gap-2 sm:grid-cols-[1fr_1fr_140px_auto]">
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">طريقة الدفع</label>
                                    <select name="payment_splits[{{ $splitIndex }}][method]" data-split-method required class="{{ $field }}">
                                        <option value="" @selected(empty($split['method']))>— اختر طريقة الدفع —</option>
                                        @foreach ($paymentMethodLabels as $value => $label)
                                            <option value="{{ $value }}" @selected(($split['method'] ?? '') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">الصندوق</label>
                                    <select name="payment_splits[{{ $splitIndex }}][cash_account_id]" class="{{ $field }}">
                                        @foreach ($cashAccounts as $ca)
                                            <option value="{{ $ca->id }}" @selected((string) ($split['cash_account_id'] ?? '') === (string) $ca->id)>{{ $ca->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">المبلغ</label>
                                    <input type="number" step="0.01" min="0.01" name="payment_splits[{{ $splitIndex }}][amount]" value="{{ $split['amount'] ?? '' }}" placeholder="0.00" data-split-amount class="{{ $field }}">
                                </div>
                                <button type="button" data-remove-split title="حذف وسيلة الدفع" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </div>
                            <div data-split-card-type-field class="mt-2 {{ ($split['method'] ?? '') === 'card' ? '' : 'hidden' }}">
                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">نوع البطاقة</label>
                                @if ($cardFeesEnabled)
                                    <select name="payment_splits[{{ $splitIndex }}][card_type_id]" class="{{ $field }}">
                                        <option value="">— اختر —</option>
                                        @foreach ($cardTypes as $ct)
                                            <option value="{{ $ct->id }}" @selected((string) ($split['card_type_id'] ?? '') === (string) $ct->id)>{{ $ct->name }} ({{ $ct->feeLabel() }})</option>
                                        @endforeach
                                    </select>
                                @else
                                    <select name="payment_splits[{{ $splitIndex }}][card_label]" class="{{ $field }}">
                                        <option value="">— اختر —</option>
                                        @foreach ($cardLabels as $label)
                                            <option value="{{ $label }}" @selected(($split['card_label'] ?? '') === $label)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <template id="payment-split-row-template">
                <div class="payment-split-row rounded-xl border border-slate-200 bg-slate-50/50 p-3" data-split-row>
                    <div class="grid grid-cols-1 items-end gap-2 sm:grid-cols-[1fr_1fr_140px_auto]">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">طريقة الدفع</label>
                            <select name="payment_splits[__INDEX__][method]" data-split-method required class="{{ $field }}">
                                <option value="" selected>— اختر طريقة الدفع —</option>
                                @foreach ($paymentMethodLabels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">الصندوق</label>
                            <select name="payment_splits[__INDEX__][cash_account_id]" class="{{ $field }}">
                                @foreach ($cashAccounts as $ca)
                                    <option value="{{ $ca->id }}">{{ $ca->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">المبلغ</label>
                            <input type="number" step="0.01" min="0.01" name="payment_splits[__INDEX__][amount]" placeholder="0.00" data-split-amount class="{{ $field }}">
                        </div>
                        <button type="button" data-remove-split title="حذف وسيلة الدفع" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <div data-split-card-type-field class="mt-2 hidden">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">نوع البطاقة</label>
                        @if ($cardFeesEnabled)
                            <select name="payment_splits[__INDEX__][card_type_id]" class="{{ $field }}">
                                <option value="">— اختر —</option>
                                @foreach ($cardTypes as $ct)
                                    <option value="{{ $ct->id }}">{{ $ct->name }} ({{ $ct->feeLabel() }})</option>
                                @endforeach
                            </select>
                        @else
                            <select name="payment_splits[__INDEX__][card_label]" class="{{ $field }}">
                                <option value="">— اختر —</option>
                                @foreach ($cardLabels as $label)
                                    <option value="{{ $label }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>
            </template>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes', $invoice->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var reservationModal = document.getElementById('reservationPickerModal');
    var reservationSearch = reservationModal ? reservationModal.querySelector('[data-reservation-search]') : null;
    document.querySelectorAll('[data-open-reservation-picker]').forEach(function (button) {
        button.addEventListener('click', function () {
            reservationModal.showModal();
            document.body.classList.add('overflow-hidden');
            window.setTimeout(function () { if (reservationSearch) reservationSearch.focus(); }, 0);
        });
    });
    document.querySelectorAll('[data-close-reservation-picker]').forEach(function (button) {
        button.addEventListener('click', function () { reservationModal.close(); document.body.classList.remove('overflow-hidden'); });
    });
    if (reservationModal) reservationModal.addEventListener('cancel', function () { document.body.classList.remove('overflow-hidden'); });
    if (reservationSearch) reservationSearch.addEventListener('input', function () {
        var term = reservationSearch.value.trim().toLocaleLowerCase('ar');
        var visible = 0;
        reservationModal.querySelectorAll('[data-reservation-row]').forEach(function (row) {
            var matches = !term || row.dataset.reservationSearchText.indexOf(term) !== -1;
            row.classList.toggle('hidden', !matches);
            if (matches) visible++;
        });
        reservationModal.querySelector('[data-reservation-empty]').classList.toggle('hidden', visible > 0);
    });
    var hidden = document.getElementById('customer-type-hidden');
    var registeredField = document.getElementById('registered-customer-field');
    var walkInName = document.getElementById('walk-in-name-field');
    var walkInPhone = document.getElementById('walk-in-phone-field');
    var walkInTaxToggleField = document.getElementById('walk-in-tax-toggle-field');
    var walkInTaxToggle = document.getElementById('walk-in-has-tax-number');
    var walkInTaxDetails = document.getElementById('walk-in-tax-details');
    var walkInTaxInputs = walkInTaxDetails.querySelectorAll('[data-walk-in-tax-input]');

    function syncWalkInTaxDetails() {
        var isWalkIn = hidden.value === 'walk_in';
        var showTaxDetails = isWalkIn && walkInTaxToggle.checked;
        walkInTaxToggleField.classList.toggle('hidden', !isWalkIn);
        walkInTaxDetails.classList.toggle('hidden', !showTaxDetails);
        walkInTaxInputs.forEach(function (input) { input.required = showTaxDetails; });
    }

    // المرحلة 3 من ميزة "سجل مخاطر العميل": حقول هوية الزبون النقدي فوق حد المعاملة النقدية.
    // cashThreshold يُمرَّر من الكنترولر (Setting::current()->cash_transaction_threshold) — لو
    // null فالقسم يبقى مخفيًا دائمًا مهما كان المبلغ (الميزة معطّلة حتى يُعبَّأ الحد بالإعدادات).
    var walkInIdentityField = document.getElementById('walk-in-identity-field');
    var walkInDocumentField = document.getElementById('walk-in-document-field');
    var walkInIdentityInputs = document.querySelectorAll('[data-walk-in-identity-input]');
    var walkInNationalitySelectWrap = document.getElementById('walk-in-nationality-select')
        ? document.getElementById('walk-in-nationality-select').closest('[data-search-select]')
        : null;
    var cashThreshold = @json($cashTransactionThreshold !== null ? (float) $cashTransactionThreshold : null);
    var currentInvoiceTotal = 0;

    function syncWalkInIdentityFields() {
        var isWalkIn = hidden.value === 'walk_in';
        var overThreshold = cashThreshold !== null && currentInvoiceTotal > cashThreshold;
        var show = isWalkIn && overThreshold;
        walkInIdentityField.classList.toggle('hidden', !show);
        if (walkInDocumentField) walkInDocumentField.classList.toggle('hidden', !isWalkIn);
        walkInIdentityInputs.forEach(function (input) { input.required = show; });
        if (walkInNationalitySelectWrap) {
            if (show) walkInNationalitySelectWrap.setAttribute('data-ss-required', '');
            else walkInNationalitySelectWrap.removeAttribute('data-ss-required');
        }
    }

    document.addEventListener('invoice-total:changed', function (event) {
        currentInvoiceTotal = event.detail.total;
        syncWalkInIdentityFields();
    });

    document.querySelectorAll('[data-customer-type-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var type = btn.dataset.customerTypeBtn;
            hidden.value = type;
            document.querySelectorAll('[data-customer-type-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#1E3A5F]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            registeredField.classList.toggle('hidden', type !== 'registered');
            walkInName.classList.toggle('hidden', type !== 'walk_in');
            walkInPhone.classList.toggle('hidden', type !== 'walk_in');
            syncWalkInTaxDetails();
            syncWalkInIdentityFields();
        });
    });

    walkInTaxToggle.addEventListener('change', syncWalkInTaxDetails);
    syncWalkInTaxDetails();
    syncWalkInIdentityFields();

    var paymentMethod = document.getElementById('payment-method-select');
    var paymentDefaults = @json($warehousePaymentDefaults ?? []);
    var currentWarehouseIds = [];
    var applyingPaymentDefault = false;
    var cashAccountField = document.getElementById('sales-cash-account-select');
    var cashAccountWasChanged = @json(old('cash_account_id') !== null || isset($invoice));
    var preserveExistingSplits = @json(old('payment_splits') !== null || isset($invoice));
    var cashField = document.getElementById('cash-account-field');
    var cardTypeField = document.getElementById('card-type-field');

    function setSearchSelectValue(field, value) {
        if (!field) return;
        var wrap = field.closest('[data-search-select]');
        applyingPaymentDefault = true;
        if (wrap && typeof wrap._setSearchSelectValue === 'function') {
            wrap._setSearchSelectValue(value || '');
        } else if (wrap) {
            var option = JSON.parse(wrap.dataset.options || '[]').find(function (candidate) { return String(candidate.id) === String(value); });
            field.value = option ? String(value) : '';
            var display = wrap.querySelector('[data-ss-display]');
            if (display) { display.textContent = option ? option.label : display.dataset.placeholder; display.classList.toggle('text-slate-400', !option); display.classList.toggle('text-slate-700', !!option); display.classList.toggle('font-semibold', !!option); }
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
        applyingPaymentDefault = false;
    }

    function defaultAccount(method) {
        var general = (paymentDefaults['*'] || {})[method] || null;
        if (currentWarehouseIds.length !== 1) return general;
        var defaults = paymentDefaults[String(currentWarehouseIds[0])] || paymentDefaults[currentWarehouseIds[0]];
        return (defaults && defaults[method]) || general;
    }

    function applySinglePaymentDefault(force) {
        if (!force && cashAccountWasChanged) return;
        var accountId = defaultAccount(paymentMethod.value);
        setSearchSelectValue(cashAccountField, accountId);
    }

    function applySplitPaymentDefaults(force) {
        if (preserveExistingSplits && !force) return;
        document.querySelectorAll('#payment-split-rows [data-split-row]').forEach(function (row) {
            if (!force && row.dataset.accountChanged === '1') return;
            var method = row.querySelector('[data-split-method]');
            var account = row.querySelector('select[name$="[cash_account_id]"]');
            var accountId = method ? defaultAccount(method.value) : null;
            if (account) account.value = accountId ? String(accountId) : '';
        });
    }

    cashAccountField.addEventListener('change', function () { if (!applyingPaymentDefault) cashAccountWasChanged = true; });
    paymentMethod.addEventListener('change', function () {
        cashField.classList.toggle('hidden', !paymentMethod.value || paymentMethod.value === 'credit');
        cardTypeField.classList.toggle('hidden', paymentMethod.value !== 'card');
        cashAccountWasChanged = false;
        applySinglePaymentDefault(true);
    });

    document.addEventListener('items:changed', function (event) {
        currentWarehouseIds = event.detail && event.detail.warehouseIds ? event.detail.warehouseIds : [];
        applySinglePaymentDefault(false);
        applySplitPaymentDefaults(false);
    });

    var paymentModeHidden = document.getElementById('payment-mode-hidden');
    var singlePanel = document.getElementById('payment-single-panel');
    var splitPanel = document.getElementById('payment-split-panel');
    var splitRows = document.getElementById('payment-split-rows');
    var splitTemplate = document.getElementById('payment-split-row-template');
    var addSplitBtn = document.getElementById('add-payment-split');
    var splitRowCounter = splitRows ? splitRows.querySelectorAll('[data-split-row]').length : 0;

    // تحقق حي: مجموع وسائل الدفع بالدفع المختلط يجب يطابق إجمالي الفاتورة قبل ما نسمح بالحفظ —
    // بالإضافة للتحقق الفعلي (والملزم) بالسيرفر SalesInvoiceController::resolvePayment()، هذا فقط
    // تجربة استخدام أسرع (تمنع المستخدم يكتشف الخطأ إلا بعد الحفظ).
    var statusBox = document.getElementById('split-payment-status');
    var statusText = document.getElementById('split-payment-status-text');
    var statusIconOk = document.getElementById('split-status-icon-ok');
    var statusIconBad = document.getElementById('split-status-icon-bad');
    var latestTotal = 0;
    var depositInput = document.getElementById('deposit-applied-input');

    function payableTotal() {
        return Math.max(0, Math.round((latestTotal - (depositInput ? (parseFloat(depositInput.value) || 0) : 0)) * 100) / 100);
    }

    function checkSplitMatch() {
        // يُستعلَم بكل استدعاء لا مرة وحدة أول تحميل — الزر نفسه بجزئية _sale-summary-sidebar
        // اللي تُدرَج بالصفحة بعد هذي الجزئية بالترتيب، فما يكون موجود بالـDOM وقت تنفيذ هذا السكربت.
        var submitBtns = document.querySelectorAll('[data-invoice-submit]');
        if (!submitBtns.length) return;

        if (paymentModeHidden.value !== 'split') {
            if (statusBox) statusBox.classList.add('hidden');
            submitBtns.forEach(function (b) { b.disabled = false; });
            return;
        }

        var sum = 0;
        splitRows.querySelectorAll('[data-split-amount]').forEach(function (input) {
            sum += parseFloat(input.value) || 0;
        });
        sum = Math.round(sum * 100) / 100;
        var due = payableTotal();
        var diff = Math.round((due - sum) * 100) / 100;
        var matches = Math.abs(diff) <= 0.01;

        if (statusBox && statusText) {
            statusBox.classList.remove('hidden');
            statusBox.classList.add('flex');
            statusBox.classList.toggle('bg-emerald-50', matches);
            statusBox.classList.toggle('text-[#16856B]', matches);
            statusBox.classList.toggle('bg-red-50', !matches);
            statusBox.classList.toggle('text-red-700', !matches);
            if (statusIconOk) statusIconOk.classList.toggle('hidden', !matches);
            if (statusIconBad) statusIconBad.classList.toggle('hidden', matches);
            statusText.textContent = matches
                ? 'المبلغ مطابق للمتبقي بعد العربون (' + due.toFixed(2) + ')'
                : (diff > 0 ? 'ناقص ' : 'زايد ') + Math.abs(diff).toFixed(2) + ' ر.س عن المتبقي (' + due.toFixed(2) + ')';
        }

        submitBtns.forEach(function (b) { b.disabled = !matches; });
    }

    document.addEventListener('invoice-total:changed', function (event) {
        latestTotal = event.detail.total;
        checkSplitMatch();
    });
    if (depositInput) depositInput.addEventListener('input', checkSplitMatch);

    document.querySelectorAll('[data-payment-mode-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.dataset.paymentModeBtn;
            paymentModeHidden.value = mode;
            document.querySelectorAll('[data-payment-mode-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#1E3A5F]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            singlePanel.classList.toggle('hidden', mode !== 'single');
            splitPanel.classList.toggle('hidden', mode !== 'split');
            if (mode === 'split' && splitRows.children.length === 0) {
                addSplitRow();
                addSplitRow();
            }
            checkSplitMatch();
        });
    });

    function addSplitRow() {
        var row = splitTemplate.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[name]').forEach(function (field) {
            field.name = field.name.replace('__INDEX__', splitRowCounter);
        });
        splitRowCounter++;
        splitRows.appendChild(row);
        if (window.lucide) window.lucide.createIcons();
        checkSplitMatch();
    }

    if (addSplitBtn) addSplitBtn.addEventListener('click', addSplitRow);

    if (splitRows) {
        splitRows.addEventListener('click', function (event) {
            var removeBtn = event.target.closest('[data-remove-split]');
            if (!removeBtn) return;
            var row = removeBtn.closest('[data-split-row]');
            if (row) row.remove();
            checkSplitMatch();
        });

        splitRows.addEventListener('input', function (event) {
            if (!event.target.matches('[data-split-amount]')) return;
            checkSplitMatch();
        });

        splitRows.addEventListener('change', function (event) {
            var methodSelect = event.target.closest('[data-split-method]');
            if (!methodSelect) {
                if (event.target.matches('select[name$="[cash_account_id]"]')) event.target.closest('[data-split-row]').dataset.accountChanged = '1';
                return;
            }
            var row = methodSelect.closest('[data-split-row]');
            var cardTypeRowField = row ? row.querySelector('[data-split-card-type-field]') : null;
            if (cardTypeRowField) cardTypeRowField.classList.toggle('hidden', methodSelect.value !== 'card');
            var splitAccount = row ? row.querySelector('select[name$="[cash_account_id]"]') : null;
            var accountId = defaultAccount(methodSelect.value);
            if (splitAccount) { splitAccount.value = accountId ? String(accountId) : ''; row.dataset.accountChanged = '0'; }
        });
    }

    checkSplitMatch();
})();
</script>
