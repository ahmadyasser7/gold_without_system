@extends('layouts.app')

@section('title', 'مصروف معرض جديد — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-expense-create-category", "title": "التصنيف والتاريخ", "description": "التصنيف وتاريخ المصروف كلاهما إلزامي. التصنيف يحدد حساب المصروف المحاسبي تلقائيًا، والمصروف يُربط بمركز تكلفة هذا المعرض."},
    {"id": "exhibition-expense-create-amount", "title": "المبلغ والضريبة", "description": "المبلغ إلزامي ويجب أن يكون أكبر من صفر. الضريبة اختيارية (الافتراضي صفر)."},
    {"id": "exhibition-expense-create-payment", "title": "الدفع الفوري (اختياري)", "description": "اترك \"المبلغ المدفوع الآن\" صفرًا لو لم يُدفع شيء بعد. عند إدخال مبلغ أكبر من صفر يظهر حقل الصندوق ويصبح اختيار الصندوق إلزاميًا، ويجب أن يكون تاريخ المصروف في يوم غير مقفل محاسبيًا."},
    {"id": "exhibition-expense-create-actions", "title": "الحفظ كمسودة", "description": "يُحفظ المصروف كمسودة يمكنك تعديلها أو إلغاؤها من صفحته، ويترحّل محاسبيًا تلقائيًا عند إقفال المعرض. الملاحظات اختيارية."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.expenses.index', $exhibition),
        'title' => 'مصروف جديد — '.$exhibition->name,
        'badge' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700'],
    ])

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.expenses.store', $exhibition) }}">
        @csrf
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">بيانات المصروف</h2>
                    <p class="text-[11px] text-slate-400">يُربط تلقائيًا بحساب المصروف ومركز تكلفة هذا المعرض</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div data-onboarding-id="exhibition-expense-create-category">
                    <x-search-select name="category" label="التصنيف *" :required="true"
                        :selected="old('category')"
                        :options="collect(\App\Models\ExhibitionExpense::CATEGORY_LABELS)->map(fn ($label, $key) => ['id' => $key, 'label' => $label])->values()"
                        placeholder="اختر التصنيف..." searchPlaceholder="ابحث..." />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ المصروف <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="date" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                    </div>
                </div>

                <div data-onboarding-id="exhibition-expense-create-amount">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الضريبة (اختياري)</label>
                    <input type="number" step="0.01" min="0" name="tax_amount" value="{{ old('tax_amount', 0) }}" class="{{ $field }}">
                </div>

                <div data-onboarding-id="exhibition-expense-create-payment">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المبلغ المدفوع الآن (اختياري)</label>
                    <input type="number" step="0.01" min="0" name="paid_now" id="paid-now-input" value="{{ old('paid_now', 0) }}" class="{{ $field }}">
                </div>
                <div id="cash-account-field" class="hidden">
                    <x-search-select name="cash_account_id" label="الصندوق"
                        :selected="old('cash_account_id')"
                        :options="$cashAccounts->map(fn ($ca) => ['id' => $ca->id, 'label' => $ca->name])"
                        placeholder="اختر صندوق..." searchPlaceholder="ابحث..." />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                    <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-5 py-4" data-onboarding-id="exhibition-expense-create-actions">
                <a href="{{ route('exhibitions.expenses.index', $exhibition) }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ كمسودة
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var paidNow = document.getElementById('paid-now-input');
    var cashField = document.getElementById('cash-account-field');
    function toggle() {
        cashField.classList.toggle('hidden', !(parseFloat(paidNow.value) > 0));
    }
    paidNow.addEventListener('input', toggle);
    toggle();
})();
</script>
@endsection
