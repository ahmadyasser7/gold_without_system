@php
    $isModal = $isModal ?? false;
    $isSupplierForm = $isSupplierForm ?? false;
    $partyName = $isSupplierForm ? 'المورد' : 'العميل';
    $indexRoute = $isSupplierForm ? 'suppliers.index' : 'customers.index';
    $fieldClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $errorClass = 'border-red-300 bg-red-50/50 focus:border-red-400 focus:ring-red-100';
    // نموذج المورد أعرض: 4 أعمدة على الشاشات الكبيرة (نافذة max-w-5xl)
    $wideSpan = $isSupplierForm ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2';
@endphp

<div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 {{ $isSupplierForm ? 'lg:grid-cols-4' : '' }}">
    <div class="{{ $wideSpan }}">
        <label for="{{ $isModal ? 'new_' : '' }}customer_name" class="mb-1.5 block text-sm font-semibold text-slate-700">
            اسم {{ $partyName }} <span class="text-red-500">*</span>
        </label>
        <input id="{{ $isModal ? 'new_' : '' }}customer_name" type="text" name="name"
            value="{{ old('name', $customer->name ?? '') }}" required autofocus
            placeholder="مثال: مؤسسة الرؤية للذهب"
            class="{{ $fieldClass }} @error('name') {{ $errorClass }} @enderror">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="{{ $isModal ? 'new_' : '' }}customer_phone" class="mb-1.5 block text-sm font-semibold text-slate-700">
            رقم الجوال @unless($isSupplierForm) <span class="text-red-500">*</span> @endunless
        </label>
        <div class="relative">
            <i data-lucide="phone" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="{{ $isModal ? 'new_' : '' }}customer_phone" type="text" name="phone"
                value="{{ old('phone', $customer->phone ?? '') }}" @required(!$isSupplierForm) inputmode="tel" dir="ltr"
                placeholder="05xxxxxxxx" class="{{ $fieldClass }} pe-10 @error('phone') {{ $errorClass }} @enderror">
        </div>
        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="{{ $isModal ? 'new_' : '' }}customer_email" class="mb-1.5 block text-sm font-semibold text-slate-700">البريد الإلكتروني</label>
        <div class="relative">
            <i data-lucide="mail" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="{{ $isModal ? 'new_' : '' }}customer_email" type="email" name="email"
                value="{{ old('email', $customer->email ?? '') }}" dir="ltr"
                placeholder="name@example.com" class="{{ $fieldClass }} pe-10 @error('email') {{ $errorClass }} @enderror">
        </div>
        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="{{ $isModal ? 'new_' : '' }}customer_commercial_register" class="mb-1.5 block text-sm font-semibold text-slate-700">السجل التجاري</label>
        <input id="{{ $isModal ? 'new_' : '' }}customer_commercial_register" type="text" name="commercial_register"
            value="{{ old('commercial_register', $customer->commercial_register ?? '') }}" inputmode="numeric"
            placeholder="رقم السجل التجاري" class="{{ $fieldClass }} @error('commercial_register') {{ $errorClass }} @enderror">
        @error('commercial_register') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="{{ $isModal ? 'new_' : '' }}customer_tax_number" class="mb-1.5 block text-sm font-semibold text-slate-700">الرقم الضريبي</label>
        <input id="{{ $isModal ? 'new_' : '' }}customer_tax_number" type="text" name="tax_number"
            value="{{ old('tax_number', $customer->tax_number ?? '') }}" inputmode="numeric"
            placeholder="الرقم الضريبي" class="{{ $fieldClass }} @error('tax_number') {{ $errorClass }} @enderror">
        @error('tax_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    @if ($isSupplierForm)
    @php
        // العنوان الوطني للمورد (نفس أعمدة نموذج V2: building_no/street/district/city/postal_code/additional_no/short_address/country)
        $supplierAddressParts = [
            ['country', 'الدولة', 'السعودية'],
            ['city', 'المدينة', 'الرياض'],
            ['district', 'الحي', 'الملك فهد'],
            ['street', 'الشارع', 'شارع الملك فهد'],
            ['building_no', 'رقم المبنى', '1234'],
            ['additional_no', 'الرقم الإضافي', '5678'],
            ['postal_code', 'الرمز البريدي', '12345'],
            ['short_address', 'العنوان المختصر', 'RRRD1234'],
        ];
        $supplierHasParts = collect(array_column($supplierAddressParts, 0))->reject(fn ($f) => $f === 'country')->contains(fn ($f) => filled($customer->{$f} ?? null));
    @endphp
    <div class="{{ $wideSpan }}" data-testid="supplier-national-address">
        <div class="mt-1 flex items-center gap-2 border-t border-slate-100 pt-4">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="map-pin" class="h-4 w-4"></i></span>
            <p class="text-sm font-bold text-slate-700">العنوان الوطني</p>
            <span class="text-[11px] text-slate-400">— اختياري، ويظهر في المستندات والفواتير</span>
        </div>
        @if (! empty($customer->address) && ! $supplierHasParts)
            <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">العنوان السابق: {{ $customer->address }} — أدخل العنوان المفصّل أدناه ليحلّ محله.</p>
        @endif
    </div>
    @foreach ($supplierAddressParts as [$field, $label, $placeholder])
        <div>
            <label for="{{ $isModal ? 'new_' : '' }}supplier_{{ $field }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $label }}</label>
            <input id="{{ $isModal ? 'new_' : '' }}supplier_{{ $field }}" type="text" name="{{ $field }}"
                value="{{ old($field, $customer->{$field} ?? ($field === 'country' && empty($customer?->id) ? 'السعودية' : '')) }}"
                @if (in_array($field, ['building_no', 'additional_no', 'postal_code'], true)) inputmode="numeric" dir="ltr" @endif
                @if ($field === 'short_address') dir="ltr" @endif
                placeholder="{{ $placeholder }}" class="{{ $fieldClass }} @error($field) {{ $errorClass }} @enderror">
            @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endforeach

    @else
    @php
        $addressParts = [
            ['address_country', 'الدولة', 'السعودية', 'sm:col-span-1'],
            ['address_city', 'المدينة', 'الرياض', 'sm:col-span-1'],
            ['address_district', 'الحي', 'الملك فهد', 'sm:col-span-1'],
            ['address_street', 'الشارع', 'شارع الملك فهد', 'sm:col-span-1'],
            ['address_building_no', 'رقم المبنى', '1234', 'sm:col-span-1'],
            ['address_additional_no', 'الرقم الإضافي', '5678', 'sm:col-span-1'],
            ['address_postal_code', 'الرمز البريدي', '12345', 'sm:col-span-1'],
        ];
        $hasParts = collect(\App\Models\Customer::ADDRESS_PART_FIELDS)->contains(fn ($f) => filled($customer->{$f} ?? null));
    @endphp
    <div class="sm:col-span-2">
        <p class="mb-1 text-sm font-semibold text-slate-700">العنوان</p>
        @if (! empty($customer->address) && ! $hasParts)
            <p class="mb-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">العنوان السابق: {{ $customer->address }} — أدخل العنوان المفصّل أدناه ليحلّ محله.</p>
        @endif
    </div>
    @foreach ($addressParts as [$field, $label, $placeholder, $span])
        <div class="{{ $span }}">
            <label for="{{ $isModal ? 'new_' : '' }}customer_{{ $field }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $label }}</label>
            <input id="{{ $isModal ? 'new_' : '' }}customer_{{ $field }}" type="text" name="{{ $field }}"
                value="{{ old($field, $customer->{$field} ?? ($field === 'address_country' && empty($customer?->id) ? 'السعودية' : '')) }}"
                @if (in_array($field, ['address_building_no', 'address_additional_no', 'address_postal_code'], true)) inputmode="numeric" @endif
                placeholder="{{ $placeholder }}" class="{{ $fieldClass }} @error($field) {{ $errorClass }} @enderror">
            @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endforeach
    @endif

    <div class="{{ $wideSpan }}">
        <label for="{{ $isModal ? 'new_' : '' }}customer_notes" class="mb-1.5 block text-sm font-semibold text-slate-700">ملاحظات</label>
        <textarea id="{{ $isModal ? 'new_' : '' }}customer_notes" name="notes" rows="3"
            placeholder="أي معلومات إضافية عن {{ $partyName }}..."
            class="{{ $fieldClass }} resize-none @error('notes') {{ $errorClass }} @enderror">{{ old('notes', $customer->notes ?? '') }}</textarea>
        @error('notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
    @if ($isModal)
        <button type="button" data-close-customer-modal
            class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            إلغاء
        </button>
    @else
        <a href="{{ route($indexRoute) }}"
            class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            إلغاء
        </a>
    @endif
    <button type="submit"
        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20">
        <i data-lucide="check" class="h-4 w-4"></i>
        {{ $isModal ? "حفظ {$partyName}" : 'حفظ التعديلات' }}
    </button>
</div>
