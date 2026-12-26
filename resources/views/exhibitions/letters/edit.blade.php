@extends('layouts.app')

@section('title', 'تعديل خطاب '.$letter->letter_no)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-letter-edit-port", "title": "المرحلة والمنفذ", "description": "المرحلة والجهة ثابتتان بعد الإنشاء ولا تُعدَّلان. اسم المنفذ (مطار/ميناء) إلزامي."},
    {"id": "exhibition-letter-edit-data", "title": "بيانات الخطاب", "description": "الحقول المعروضة تعتمد على مرحلة الخطاب. في الخروج: كل الحقول إلزامية. في الرجوع: كلها إلزامية عدا رقم بيان الصادر وتاريخه (اختياريان). النموذج لا يمنع الإرسال بحقل فارغ، لكن النظام يرفض الحفظ برسالة \"الحقل مطلوب\" لو تُرك إلزامي فارغًا."},
    {"id": "exhibition-letter-edit-products", "title": "القطع المشمولة", "description": "اختياري: افتراضيًا يشمل الخطاب كل قطع المعرض الحالية. ألغِ الخيار لتحديد قطع بعينها، وعند الحفظ يُعاد بناء جدول القطع ونص الخطاب."},
    {"id": "exhibition-letter-edit-actions", "title": "حفظ التعديلات", "description": "التعديل متاح فقط للخطاب في حالة مسودة. بعد الحفظ ترجع لصفحة الخطاب لاعتماده كصادر."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
@php $d = old('data', $letter->data); $selectedIds = old('product_ids'); @endphp
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.letters.show', $letter),
        'title' => 'تعديل خطاب '.$letter->letter_no,
    ])

    @if ($errors->any() || session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') ?: 'يوجد أخطاء بالنموذج.' }}
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.letters.update', $letter) }}">
        @csrf
        @method('PUT')

        <div data-onboarding-id="exhibition-letter-edit-port" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">{{ $letter->stageLabel() }} — {{ $letter->typeLabel() }}</h2>
                <p class="text-[11px] text-slate-400">المرحلة والجهة ثابتتان بعد الإنشاء — أنشئ خطابًا جديدًا لو تبي تغيّرهما</p>
            </div>
            <div class="p-5">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المنفذ (مطار/ميناء) <span class="text-red-500">*</span></label>
                <input type="text" name="port_name" required value="{{ old('port_name', $letter->port_name) }}" class="{{ $field }}">
            </div>
        </div>

        <div data-onboarding-id="exhibition-letter-edit-data" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">البيانات</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                @if ($letter->stage === 'departure')
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">مدة العرض</label><input type="text" name="data[duration]" value="{{ $d['duration'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">الدولة المقام فيها المعرض</label><input type="text" name="data[exhibition_country]" value="{{ $d['exhibition_country'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المرافق</label><input type="text" name="data[escort_name]" value="{{ $d['escort_name'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">جنسية المرافق</label><input type="text" name="data[escort_nationality]" value="{{ $d['escort_nationality'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إقامة المرافق</label><input type="text" name="data[escort_residency_no]" value="{{ $d['escort_residency_no'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">وظيفة المرافق</label><input type="text" name="data[escort_job]" value="{{ $d['escort_job'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المحرر</label><input type="text" name="data[editor_name]" value="{{ $d['editor_name'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">صفة المحرر</label><input type="text" name="data[editor_title]" value="{{ $d['editor_title'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">عملة القيمة</label><input type="text" name="data[currency_label]" value="{{ $d['currency_label'] ?? 'دولار أمريكي' }}" class="{{ $field }}"></div>
                @else
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إيصال المحجوزات</label><input type="text" name="data[receipt_no]" value="{{ $d['receipt_no'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الإيصال</label><input type="text" name="data[receipt_date]" value="{{ $d['receipt_date'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المرافق</label><input type="text" name="data[escort_name]" value="{{ $d['escort_name'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إقامة المرافق</label><input type="text" name="data[escort_residency_no]" value="{{ $d['escort_residency_no'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">وظيفة المرافق</label><input type="text" name="data[escort_job]" value="{{ $d['escort_job'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">وصف التغليف</label><input type="text" name="data[package_description]" value="{{ $d['package_description'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">مكان إقامة المعرض</label><input type="text" name="data[exhibition_country]" value="{{ $d['exhibition_country'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم بيان الصادر</label><input type="text" name="data[statement_no]" value="{{ $d['statement_no'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ بيان الصادر</label><input type="text" name="data[statement_date]" value="{{ $d['statement_date'] ?? '' }}" class="{{ $field }}"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">عملة القيمة</label><input type="text" name="data[currency_label]" value="{{ $d['currency_label'] ?? 'دولار أمريكي' }}" class="{{ $field }}"></div>
                @endif
            </div>
        </div>

        <div data-onboarding-id="exhibition-letter-edit-products" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">القطع المشمولة بالخطاب</h2>
                <span class="text-[11px] text-slate-400">{{ $products->count() }} قطعة بالمعرض</span>
            </div>
            <div class="p-5">
                <label class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" id="use-all-products" {{ $selectedIds ? '' : 'checked' }} class="h-4 w-4 rounded border-slate-300">
                    استخدام كل قطع المعرض الحالية ({{ $products->count() }} قطعة)
                </label>
                <div id="manual-products" class="{{ $selectedIds ? '' : 'hidden' }} max-h-64 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach ($products as $product)
                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" {{ $selectedIds && in_array($product->id, $selectedIds) ? 'checked' : '' }} class="h-3.5 w-3.5 rounded border-slate-300">
                            <span class="font-mono">{{ $product->item_code }}</span> — {{ $product->name }} ({{ $product->karat }} عيار، {{ number_format($product->weight_g, 2) }} جم)
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end" data-onboarding-id="exhibition-letter-edit-actions">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-6 py-3 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ التعديلات
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    var useAll = document.getElementById('use-all-products');
    var manual = document.getElementById('manual-products');
    useAll.addEventListener('change', function () {
        manual.classList.toggle('hidden', useAll.checked);
        manual.querySelectorAll('input[type=checkbox]').forEach(function (cb) { cb.disabled = useAll.checked; });
    });
    manual.querySelectorAll('input[type=checkbox]').forEach(function (cb) { cb.disabled = useAll.checked; });
})();
</script>
@endsection
