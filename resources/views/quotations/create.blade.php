@extends('layouts.app')

@section('title', 'سند أمانة جديد')

@section('content')
@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('quotations.index'),
        'title' => 'إنشاء سند أمانة',
        'badge' => ['label' => 'حجز فوري', 'class' => 'bg-sky-50 text-sky-700'],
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

    <form method="POST" action="{{ route('quotations.store') }}">
        @csrf
        <div class="space-y-5">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                            <i data-lucide="user" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">بيانات العميل والحجز</h2>
                            <p class="text-[11px] text-slate-400">القطع المختارة ستُحجز فورًا لهذا العميل ولن تظهر للبيع لأي عميل آخر</p>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @include('partials._party-search-field', [
                                'fieldKey' => 'party',
                                'allowTypeToggle' => false,
                                'singleType' => 'customer',
                                'customerSearchUrl' => route('customers.search'),
                                'hiddenIdName' => 'party_id',
                                'hiddenTypeName' => 'party_type',
                                'showQuickAdd' => true,
                            ])

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">صالح حتى</label>
                                <div class="relative">
                                    <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="date" name="valid_until" value="{{ old('valid_until') }}" class="{{ $field }} ps-9">
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">سعر الذهب وقت الحجز (اختياري — للتوثيق فقط)</label>
                                <div class="relative">
                                    <i data-lucide="coins" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="number" step="0.01" min="0" name="gold_rate_sar" value="{{ old('gold_rate_sar') }}" placeholder="سعر جرام الذهب بالريال" class="{{ $field }} ps-9">
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                                <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                @include('partials._sale-summary-sidebar', ['taxMode' => 'exclusive', 'saveLabel' => 'حجز القطع وحفظ السند', 'cancelRoute' => route('quotations.index')])
            </div>

            <div class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-800">القطع المطلوب حجزها</h2>
                        <p class="text-[11px] text-slate-400">ابحث عن قطع متوفرة بالمخزون وأضفها، ويمكنك تعديل سعر الوحدة قبل الحفظ</p>
                    </div>
                    <button type="button" data-open-quotation-import-modal
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/[0.05]">
                        <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
                        استيراد من إكسل
                    </button>
                </div>

                @include('partials._sale-item-picker', ['initialItems' => $initialItems ?? []])
            </div>
        </div>
    </form>
</div>

<dialog id="quotationImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">استيراد قطع لسند الأمانة من إكسل</h2>
                <p class="mt-0.5 text-xs text-slate-400">تُضاف القطع المتوفرة تلقائيًا للقائمة أعلاه للمراجعة قبل الحفظ</p>
            </div>
        </div>
        <button type="button" data-close-quotation-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div class="relative">
        <form method="POST" action="{{ route('quotations.import.upload') }}" enctype="multipart/form-data" data-import-form class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
            @csrf

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المُعرِّف المستخدم بالملف</label>
                <input type="hidden" name="identifier_type" value="item_code" data-identifier-type-field>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-identifier-type-btn="item_code"
                        class="identifier-type-btn rounded-xl border border-[#7F1D2D] bg-[#7F1D2D] px-3 py-2 text-xs font-bold text-[#CDD3DA] transition">كود القطعة</button>
                    <button type="button" data-identifier-type-btn="extra_number"
                        class="identifier-type-btn rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-50">الرقم الإضافي</button>
                </div>
            </div>

            <a href="{{ route('quotations.import.template', ['identifier_type' => 'item_code']) }}" data-import-template-link class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل قالب فارغ بالأعمدة الصحيحة
            </a>

            <label class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-xs font-semibold text-slate-500 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                <i data-lucide="cloud-upload" class="h-6 w-6"></i>
                <span data-excel-file-label>اضغط لاختيار ملف الإكسل</span>
                <input type="file" name="excel_file" accept=".xlsx,.xls" required class="hidden" data-excel-file-input>
            </label>

            <p class="text-[11px] leading-5 text-slate-400">اختر أعلاه هل تعرّف القطع بالملف بكود القطعة أو الرقم الإضافي، وحمّل القالب المطابق. القيمة إجبارية ولازم تطابق قطعة متوفرة بالمخزون بالضبط. عمود "سعر الوحدة" اختياري — لو تُرك فاضي يُستخدم سعر البيع المسجّل. أي قطعة غير موجودة أو غير متوفرة يتم تجاهلها مع بيان السبب بعد الرفع.</p>

            <button type="submit" data-import-submit class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="upload" class="h-4 w-4"></i>
                رفع ومعاينة القطع
            </button>
        </form>

        <div data-import-loading class="pointer-events-none absolute inset-0 hidden items-center justify-center rounded-b-2xl bg-white/85 opacity-0 backdrop-blur-[1px] transition-opacity duration-200">
            <div class="flex flex-col items-center gap-3">
                <span class="h-9 w-9 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#7F1D2D]"></span>
                <span class="text-xs font-bold text-slate-500">جارِ رفع الملف ومعالجته...</span>
            </div>
        </div>
    </div>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('quotationImportModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-quotation-import-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-quotation-import-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });

        modal.addEventListener('cancel', function () {
            document.body.classList.remove('overflow-hidden');
        });

        modal.addEventListener('click', function (event) {
            var rect = modal.getBoundingClientRect();
            var isBackdrop = event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom;
            if (isBackdrop) closeModal();
        });

        var fileInput = modal.querySelector('[data-excel-file-input]');
        var fileLabel = modal.querySelector('[data-excel-file-label]');
        if (fileInput && fileLabel) {
            fileInput.addEventListener('change', function () {
                if (fileInput.files.length) fileLabel.textContent = fileInput.files[0].name;
            });
        }

        var importForm = modal.querySelector('[data-import-form]');
        var importLoading = modal.querySelector('[data-import-loading]');
        var importSubmit = modal.querySelector('[data-import-submit]');
        if (importForm && importLoading) {
            importForm.addEventListener('submit', function () {
                importLoading.classList.remove('hidden', 'opacity-0');
                importLoading.classList.add('flex');
                if (importSubmit) importSubmit.disabled = true;
            });
        }

        var identifierTypeField = modal.querySelector('[data-identifier-type-field]');
        var identifierTypeBtns = modal.querySelectorAll('[data-identifier-type-btn]');
        var templateLink = modal.querySelector('[data-import-template-link]');
        var templateBaseUrl = templateLink ? templateLink.href.split('?')[0] : null;
        identifierTypeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.dataset.identifierTypeBtn;
                if (identifierTypeField) identifierTypeField.value = type;
                identifierTypeBtns.forEach(function (b) {
                    var active = b === btn;
                    b.classList.toggle('border-[#7F1D2D]', active);
                    b.classList.toggle('bg-[#7F1D2D]', active);
                    b.classList.toggle('text-[#CDD3DA]', active);
                    b.classList.toggle('border-slate-200', !active);
                    b.classList.toggle('text-slate-500', !active);
                });
                if (templateLink && templateBaseUrl) {
                    templateLink.href = templateBaseUrl + '?identifier_type=' + type;
                }
            });
        });
    });
</script>
@endsection
