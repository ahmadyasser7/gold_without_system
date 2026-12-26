@extends('layouts.app')

@section('title', 'بيع بالمعرض — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-sale-create-customer", "title": "بيانات العميل", "description": "اختر نوع العميل: زبون نقدي، عميل مسجّل، أو عميل معرض. للزبون النقدي: الاسم والصندوق المستلم إلزاميان والجوال اختياري. للعميل المسجّل أو عميل المعرض: اختيار العميل إلزامي. الملاحظات اختيارية دائمًا."},
    {"id": "exhibition-sale-create-items", "title": "القطع المباعة", "description": "ابحث عن القطع المتوفرة بالمعرض وأضفها. إضافة قطعة واحدة على الأقل إلزامية، وكل سطر يحتاج كمية (1 فأكثر) وسعر وحدة، ويمكنك تعديلهما قبل الحفظ."},
    {"id": "exhibition-sale-create-summary", "title": "الملخص والترحيل", "description": "يعرض عدد القطع والإجمالي. زر \"ترحيل الفاتورة الآن\" يرحّل الفاتورة فورًا بدون مسودة وبدون أي أثر محاسبي."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition),
        'title' => 'بيع بالمعرض — '.$exhibition->name,
        'badge' => ['label' => 'ترحيل فوري', 'class' => 'bg-emerald-50 text-[#16856B]'],
    ])

    @if ($errors->any() || session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            @if (session('error'))
                {{ session('error') }}
            @else
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.sales.store', $exhibition) }}">
        @csrf
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-5">
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="exhibition-sale-create-customer">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                            <i data-lucide="user" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">بيانات العميل</h2>
                            <p class="text-[11px] text-slate-400">عميل نقدي أو عميل مسجّل بالنظام</p>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="mb-4">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع العميل</label>
                            <input type="hidden" name="customer_type" id="customer-type-hidden" value="{{ old('customer_type', 'walk_in') }}">
                            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
                                <button type="button" data-customer-type-btn="walk_in" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('customer_type', 'walk_in') === 'walk_in' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                                    <i data-lucide="store" class="h-3.5 w-3.5"></i> زبون نقدي
                                </button>
                                <button type="button" data-customer-type-btn="registered" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('customer_type') === 'registered' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                                    <i data-lucide="user-check" class="h-3.5 w-3.5"></i> عميل مسجّل
                                </button>
                                <button type="button" data-customer-type-btn="exhibition" class="customer-type-btn inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('customer_type') === 'exhibition' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">
                                    <i data-lucide="badge-check" class="h-3.5 w-3.5"></i> عميل معرض
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div id="walk-in-name-field" data-customer-field="walk_in" class="{{ old('customer_type', 'walk_in') === 'walk_in' ? '' : 'hidden' }}">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الزبون</label>
                                <input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}" class="{{ $field }}">
                            </div>
                            <div id="walk-in-phone-field" data-customer-field="walk_in" class="{{ old('customer_type', 'walk_in') === 'walk_in' ? '' : 'hidden' }}">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">جوال الزبون (اختياري)</label>
                                <input type="text" name="walk_in_phone" value="{{ old('walk_in_phone') }}" class="{{ $field }}">
                            </div>
                            <div id="walk-in-cash-account-field" data-customer-field="walk_in" class="sm:col-span-2 {{ old('customer_type', 'walk_in') === 'walk_in' ? '' : 'hidden' }}">
                                <x-search-select name="cash_account_id" label="الصندوق المستلم"
                                    :selected="old('cash_account_id')"
                                    :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                                    placeholder="اختر الصندوق..." searchPlaceholder="ابحث..." />
                            </div>

                            <div id="registered-customer-field" data-customer-field="registered" class="sm:col-span-2 {{ old('customer_type') === 'registered' ? '' : 'hidden' }}">
                                @include('partials._party-search-field', [
                                    'fieldKey' => 'party',
                                    'allowTypeToggle' => false,
                                    'singleType' => 'customer',
                                    'customerSearchUrl' => route('customers.search'),
                                    'hiddenIdName' => 'party_id',
                                    'hiddenTypeName' => 'party_type_display',
                                    'required' => false,
                                    'showQuickAdd' => true,
                                ])
                            </div>

                            <div id="exhibition-customer-field" data-customer-field="exhibition" class="sm:col-span-2 {{ old('customer_type') === 'exhibition' ? '' : 'hidden' }}">
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-slate-600">عميل المعرض</label>
                                    <button type="button" data-open-exh-customer-modal class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#7F1D2D]/[0.08] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white">
                                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                                <x-search-select name="exhibition_customer_id" id="exh-customer-select" label="عميل المعرض" :hideLabel="true"
                                    :selected="old('exhibition_customer_id')"
                                    :options="$exhibitionCustomers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name.($c->phone ? ' — '.$c->phone : '')])"
                                    placeholder="اختر عميل المعرض..." searchPlaceholder="ابحث..." />
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                                <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="exhibition-sale-create-items">
                    <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                            <i data-lucide="gem" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">القطع المباعة</h2>
                            <p class="text-[11px] text-slate-400">ابحث عن قطع متوفرة بالمعرض وأضفها، وعدّل الكمية أو السعر قبل الحفظ</p>
                        </div>
                    </div>

                    @include('partials._exhibition-sale-item-picker', ['searchUrl' => route('exhibitions.sales.sellable-items', $exhibition)])
                </div>
            </div>

            <div class="side-col" data-onboarding-id="exhibition-sale-create-summary">
                <div class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                            <i data-lucide="calculator" class="h-4 w-4 text-[#7F1D2D]"></i>
                            ملخص الفاتورة
                        </h2>
                    </div>
                    <div class="space-y-3 px-5 py-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">عدد القطع</span>
                            <span class="font-bold text-slate-700" id="summary-items-count">0</span>
                        </div>
                        <div class="border-t border-slate-100"></div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-700">الإجمالي</span>
                            <span class="text-lg font-extrabold text-[#7F1D2D]"><span id="summary-total">0.00</span> <small class="text-xs text-slate-400">ر.س</small></span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(127,29,45,.3)]">
                    <i data-lucide="check-circle" class="h-4 w-4"></i>
                    ترحيل الفاتورة الآن
                </button>
                <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400">
                    <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                    فواتير المعرض تُرحّل فورًا بدون مسودة، وبدون أي أثر محاسبي.
                </p>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var hidden = document.getElementById('customer-type-hidden');
    var customerFields = document.querySelectorAll('[data-customer-field]');

    document.querySelectorAll('[data-customer-type-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var type = btn.dataset.customerTypeBtn;
            hidden.value = type;
            document.querySelectorAll('[data-customer-type-btn]').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            customerFields.forEach(function (el) {
                el.classList.toggle('hidden', el.dataset.customerField !== type);
            });
        });
    });

    var root = document.querySelector('[data-exhibition-sale-picker]');
    function recalc() {
        var rows = root.querySelectorAll('[data-qty]');
        var total = 0;
        var count = 0;
        rows.forEach(function (qtyInput) {
            var tr = qtyInput.closest('tr');
            var price = parseFloat(tr.querySelector('[data-unit-price]').value) || 0;
            var qty = parseInt(qtyInput.value, 10) || 0;
            total += price * qty;
            count += qty;
        });
        document.getElementById('summary-items-count').textContent = count;
        document.getElementById('summary-total').textContent = total.toFixed(2);
    }
    root.addEventListener('items:changed', recalc);
    recalc();
})();
</script>

<dialog id="exhCustomerModal" class="w-full max-w-sm rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-900/40">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <h3 class="text-sm font-bold text-slate-800">إضافة عميل معرض</h3>
        <button type="button" data-close-exh-customer-modal class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100"><i data-lucide="x" class="h-4 w-4"></i></button>
    </div>
    <div class="space-y-3 px-5 py-5">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم <span class="text-red-500">*</span></label>
            <input type="text" id="new-exh-customer-name" class="{{ $field }}">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">جوال (اختياري)</label>
            <input type="text" id="new-exh-customer-phone" dir="ltr" class="{{ $field }}">
        </div>
        <p id="exh-customer-modal-error" class="hidden text-xs text-red-600"></p>
    </div>
    <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4">
        <button type="button" data-close-exh-customer-modal class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</button>
        <button type="button" id="save-exh-customer-btn" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
            <i data-lucide="check" class="h-4 w-4"></i>
            حفظ العميل
        </button>
    </div>
</dialog>

<script>
(function () {
    var modal = document.getElementById('exhCustomerModal');
    var nameInput = document.getElementById('new-exh-customer-name');
    var phoneInput = document.getElementById('new-exh-customer-phone');
    var errorEl = document.getElementById('exh-customer-modal-error');
    var select = document.getElementById('exh-customer-select');

    document.querySelectorAll('[data-open-exh-customer-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            nameInput.value = '';
            phoneInput.value = '';
            errorEl.classList.add('hidden');
            modal.showModal();
            nameInput.focus();
        });
    });
    modal.querySelectorAll('[data-close-exh-customer-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () { modal.close(); });
    });
    modal.addEventListener('click', function (e) {
        var rect = modal.getBoundingClientRect();
        var isBackdrop = e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
        if (isBackdrop) modal.close();
    });

    document.getElementById('save-exh-customer-btn').addEventListener('click', function () {
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var formData = new FormData();
        formData.append('name', nameInput.value);
        formData.append('phone', phoneInput.value);

        fetch('{{ route('exhibition-customers.store', $exhibition) }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '' },
            body: formData,
        })
            .then(function (r) { return r.json().then(function (data) { return { status: r.status, data: data }; }); })
            .then(function (result) {
                if (result.status === 201) {
                    if (window.addSearchSelectOption) {
                        window.addSearchSelectOption(select, { id: result.data.id, label: result.data.name });
                    }
                    modal.close();
                    return;
                }
                errorEl.textContent = (result.data.errors && Object.values(result.data.errors)[0][0]) || 'حدث خطأ.';
                errorEl.classList.remove('hidden');
            });
    });
})();
</script>
@endsection
