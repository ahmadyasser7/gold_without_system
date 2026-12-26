@extends('layouts.app')

@section('title', 'إنشاء خطاب — '.$exhibition->name)

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "exhibition-letter-create-type", "title": "نوع الخطاب والمنفذ", "description": "اختر المرحلة (خروج أو رجوع) والجهة (جمارك أو مباحث) — لهما قيمة افتراضية دائمًا. اسم المنفذ (مطار/ميناء) إلزامي. تغيير المرحلة يبدّل مجموعة الحقول أدناه."},
    {"id": "exhibition-letter-create-departure", "title": "بيانات خطاب الخروج", "description": "كل حقول هذه المجموعة إلزامية: مدة العرض، الدولة، وبيانات المرافق (الاسم، الجنسية، رقم الإقامة، الوظيفة)، والمحرر (الاسم والصفة)، وعملة القيمة. تُعبّأ بعضها تلقائيًا من آخر خطاب للمعرض. ملاحظة: النموذج لا يمنع الإرسال بحقل فارغ، والنظام يرفض الحفظ برسالة \"الحقل مطلوب\" لو تُرك أي منها فارغًا."},
    {"id": "exhibition-letter-create-return", "title": "بيانات خطاب الرجوع", "description": "إلزامي: رقم إيصال المحجوزات وتاريخه، وبيانات المرافق (الاسم، رقم الإقامة، الوظيفة)، ووصف التغليف، ومكان إقامة المعرض، وعملة القيمة. اختياري: رقم بيان الصادر وتاريخه. النظام يرفض الحفظ لو تُرك حقل إلزامي فارغًا."},
    {"id": "exhibition-letter-create-products", "title": "القطع المشمولة", "description": "اختياري: افتراضيًا يشمل الخطاب كل قطع المعرض الحالية. ألغِ الخيار لتحديد قطع بعينها يدويًا. يُبنى جدول القطع بالخطاب من هذه القطع."},
    {"id": "exhibition-letter-create-actions", "title": "إنشاء الخطاب", "description": "يُنشأ الخطاب كمسودة بنص جاهز يمكنك مراجعته وتعديله ثم اعتماده كصادر من صفحة الخطاب."}
]
</script>
@endpush
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
@php
    $lastData = $lastLetter?->data ?? [];
@endphp
<div class="mx-auto max-w-[900px]">
    @include('partials._form-page-header', [
        'backRoute' => route('exhibitions.show', $exhibition).'#letters',
        'title' => 'إنشاء خطاب — '.$exhibition->name,
    ])

    @if ($errors->any() || session('error'))
        <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') ?: 'يوجد أخطاء بالنموذج.' }}
        </div>
    @endif

    <form method="POST" action="{{ route('exhibitions.letters.store', $exhibition) }}">
        @csrf

        <div data-onboarding-id="exhibition-letter-create-type" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">نوع الخطاب</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المرحلة</label>
                    <input type="hidden" name="stage" id="stage-hidden" value="{{ old('stage', $stage) }}">
                    <div class="inline-flex w-full rounded-xl border border-slate-200 bg-slate-50 p-1">
                        <button type="button" data-stage-btn="departure" class="stage-btn flex-1 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('stage', $stage) === 'departure' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">خروج (تصدير مؤقت)</button>
                        <button type="button" data-stage-btn="return" class="stage-btn flex-1 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('stage', $stage) === 'return' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">رجوع</button>
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الجهة</label>
                    <input type="hidden" name="letter_type" id="type-hidden" value="{{ old('letter_type', $letterType) }}">
                    <div class="inline-flex w-full rounded-xl border border-slate-200 bg-slate-50 p-1">
                        <button type="button" data-type-btn="customs" class="type-btn flex-1 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('letter_type', $letterType) === 'customs' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">جمارك</button>
                        <button type="button" data-type-btn="investigations" class="type-btn flex-1 rounded-lg px-3.5 py-2 text-xs font-bold transition {{ old('letter_type', $letterType) === 'investigations' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-slate-100' }}">مباحث</button>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المنفذ (مطار/ميناء) <span class="text-red-500">*</span></label>
                    <input type="text" name="port_name" required placeholder="مثال: مطار الملك خالد الدولي" value="{{ old('port_name', $lastLetter?->port_name) }}" class="{{ $field }}">
                </div>
            </div>
        </div>

        {{-- حقول الخروج --}}
        <div id="departure-fields" data-onboarding-id="exhibition-letter-create-departure" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">بيانات خطاب الخروج</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">مدة العرض <span class="text-red-500">*</span></label>
                    <input type="text" name="data[duration]" placeholder="مثال: أسبوعين" value="{{ old('data.duration', 'أسبوعين') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">الدولة المقام فيها المعرض <span class="text-red-500">*</span></label>
                    <input type="text" name="data[exhibition_country]" value="{{ old('data.exhibition_country') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المرافق للشحنة <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_name]" value="{{ old('data.escort_name', $lastData['escort_name'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">جنسية المرافق <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_nationality]" value="{{ old('data.escort_nationality', $lastData['escort_nationality'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إقامة المرافق <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_residency_no]" value="{{ old('data.escort_residency_no', $lastData['escort_residency_no'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وظيفة المرافق <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_job]" value="{{ old('data.escort_job', $lastData['escort_job'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المحرر <span class="text-red-500">*</span></label>
                    <input type="text" name="data[editor_name]" value="{{ old('data.editor_name', $lastData['editor_name'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">صفة المحرر <span class="text-red-500">*</span></label>
                    <input type="text" name="data[editor_title]" placeholder="مثال: مدير عام" value="{{ old('data.editor_title', $lastData['editor_title'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">عملة القيمة <span class="text-red-500">*</span></label>
                    <input type="text" name="data[currency_label]" value="{{ old('data.currency_label', 'دولار أمريكي') }}" class="{{ $field }}">
                </div>
            </div>
        </div>

        {{-- حقول الرجوع --}}
        <div id="return-fields" data-onboarding-id="exhibition-letter-create-return" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">بيانات خطاب الرجوع</h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إيصال المحجوزات <span class="text-red-500">*</span></label>
                    <input type="text" name="data[receipt_no]" value="{{ old('data.receipt_no') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الإيصال <span class="text-red-500">*</span></label>
                    <input type="text" name="data[receipt_date]" placeholder="هجري، مثال: 08-12-1446 هـ" value="{{ old('data.receipt_date') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المرافق للشحنة <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_name]" value="{{ old('data.escort_name', $lastData['escort_name'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إقامة المرافق <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_residency_no]" value="{{ old('data.escort_residency_no', $lastData['escort_residency_no'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وظيفة المرافق <span class="text-red-500">*</span></label>
                    <input type="text" name="data[escort_job]" value="{{ old('data.escort_job', $lastData['escort_job'] ?? '') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وصف التغليف <span class="text-red-500">*</span></label>
                    <input type="text" name="data[package_description]" placeholder="مثال: كيس جمركي كبير" value="{{ old('data.package_description', 'كيس جمركي كبير') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">مكان إقامة المعرض <span class="text-red-500">*</span></label>
                    <input type="text" name="data[exhibition_country]" value="{{ old('data.exhibition_country') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم بيان الصادر (اختياري)</label>
                    <input type="text" name="data[statement_no]" value="{{ old('data.statement_no') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ بيان الصادر (اختياري)</label>
                    <input type="text" name="data[statement_date]" placeholder="هجري" value="{{ old('data.statement_date') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">عملة القيمة <span class="text-red-500">*</span></label>
                    <input type="text" name="data[currency_label]" value="{{ old('data.currency_label', 'دولار أمريكي') }}" class="{{ $field }}">
                </div>
            </div>
        </div>

        <div data-onboarding-id="exhibition-letter-create-products" class="mb-5 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">القطع المشمولة بالخطاب</h2>
                <span class="text-[11px] text-slate-400">{{ $products->count() }} قطعة بالمعرض</span>
            </div>
            <div class="p-5">
                <label class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" id="use-all-products" checked class="h-4 w-4 rounded border-slate-300">
                    استخدام كل قطع المعرض الحالية ({{ $products->count() }} قطعة)
                </label>
                <div id="manual-products" class="hidden max-h-64 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3">
                    @foreach ($products as $product)
                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="h-3.5 w-3.5 rounded border-slate-300">
                            <span class="font-mono">{{ $product->item_code }}</span> — {{ $product->name }} ({{ $product->karat }} عيار، {{ number_format($product->weight_g, 2) }} جم)
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end" data-onboarding-id="exhibition-letter-create-actions">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-6 py-3 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)]">
                <i data-lucide="file-plus-2" class="h-4 w-4"></i>
                إنشاء الخطاب (مسودة)
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    var stageHidden = document.getElementById('stage-hidden');
    var typeHidden = document.getElementById('type-hidden');
    var departureFields = document.getElementById('departure-fields');
    var returnFields = document.getElementById('return-fields');

    function updateStage() {
        var isDeparture = stageHidden.value === 'departure';
        departureFields.classList.toggle('hidden', ! isDeparture);
        returnFields.classList.toggle('hidden', isDeparture);
        // البطاقتان تشتركان بنفس أسماء الحقول (data[escort_name] ...) — تعطيل حقول البطاقة المخفية يمنع إرسالها فتطغى قيمها على البطاقة الظاهرة.
        departureFields.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = ! isDeparture; });
        returnFields.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = isDeparture; });
    }

    document.querySelectorAll('[data-stage-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            stageHidden.value = btn.dataset.stageBtn;
            document.querySelectorAll('.stage-btn').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
            updateStage();
        });
    });

    document.querySelectorAll('[data-type-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            typeHidden.value = btn.dataset.typeBtn;
            document.querySelectorAll('.type-btn').forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('bg-[#7F1D2D]', active);
                b.classList.toggle('text-[#CDD3DA]', active);
                b.classList.toggle('shadow-sm', active);
                b.classList.toggle('text-slate-500', !active);
            });
        });
    });

    updateStage();

    var useAll = document.getElementById('use-all-products');
    var manual = document.getElementById('manual-products');
    useAll.addEventListener('change', function () {
        manual.classList.toggle('hidden', useAll.checked);
        manual.querySelectorAll('input[type=checkbox]').forEach(function (cb) { cb.disabled = useAll.checked; });
    });
})();
</script>
@endsection
