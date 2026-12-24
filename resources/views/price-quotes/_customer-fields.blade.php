@php
    $type = old('customer_type', 'walk_in');
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp
{{-- محتوى نافذة «إتمام عرض السعر»: تبويبا عميل نقدي/مسجّل (النقدي افتراضي) + التاريخ والملاحظات. --}}
<div data-quote-customer>
    <input type="hidden" name="customer_type" value="{{ $type }}" data-quote-customer-type>
    <div class="mb-4 flex w-full rounded-xl border border-slate-200 bg-slate-50 p-1">
        <button type="button" data-quote-tab="walk_in" class="quote-tab inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $type === 'walk_in' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}"><i data-lucide="store" class="h-3.5 w-3.5"></i> عميل نقدي</button>
        <button type="button" data-quote-tab="registered" class="quote-tab inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $type === 'registered' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}"><i data-lucide="user-check" class="h-3.5 w-3.5"></i> عميل مسجّل</button>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2" data-quote-registered @if ($type !== 'registered') hidden @endif>
            @include('partials._party-search-field', [
                'fieldKey' => 'party',
                'allowTypeToggle' => false,
                'singleType' => 'customer',
                'customerSearchUrl' => route('customers.search'),
                'hiddenIdName' => 'party_id',
                'hiddenTypeName' => 'party_type_display',
                'required' => false,
                'showQuickAdd' => true,
                'selected' => null,
            ])
        </div>
        <div class="sm:col-span-2" data-quote-walk-in @if ($type !== 'walk_in') hidden @endif>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المشتري</label>
                    <input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}" maxlength="150" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الجوال</label>
                    <input type="text" name="walk_in_phone" value="{{ old('walk_in_phone') }}" maxlength="30" dir="ltr" class="{{ $field }} text-left">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع الوثيقة</label>
                    <select name="walk_in_identity_type" class="{{ $field }}">
                        <option value="">— اختر —</option>
                        @foreach (\App\Support\IdentityTypes::labels() as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(old('walk_in_identity_type') === $typeKey)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الوثيقة</label>
                    <input type="text" name="walk_in_identity_number" value="{{ old('walk_in_identity_number') }}" maxlength="50" dir="ltr" class="{{ $field }} text-left tabular-nums">
                </div>
            </div>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">طريقة الدفع <span class="text-red-500">*</span></label>
            <select name="payment_method" required class="{{ $field }}">
                <option value="">— اختر —</option>
                @foreach (['cash' => 'نقدًا', 'card' => 'شبكة', 'transfer' => 'تحويل بنكي'] as $methodKey => $methodLabel)
                    <option value="{{ $methodKey }}" @selected(old('payment_method') === $methodKey)>{{ $methodLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ العرض</label>
            <input type="date" name="quote_date" value="{{ old('quote_date', now()->toDateString()) }}" class="{{ $field }}">
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
            <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea>
        </div>
    </div>
</div>
<script>
(function () {
    var root = document.querySelector('[data-quote-customer]');
    var type = root.querySelector('[data-quote-customer-type]');
    root.querySelectorAll('[data-quote-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            type.value = btn.dataset.quoteTab;
            root.querySelector('[data-quote-registered]').hidden = type.value !== 'registered';
            root.querySelector('[data-quote-walk-in]').hidden = type.value !== 'walk_in';
            root.querySelectorAll('[data-quote-tab]').forEach(function (b) {
                var on = b === btn;
                ['bg-[#14532D]', 'text-[#CDD3DA]', 'shadow-sm'].forEach(function (c) { b.classList.toggle(c, on); });
                b.classList.toggle('text-slate-500', !on);
            });
        });
    });
})();
</script>
