@extends('layouts.app')

@section('title', 'فاتورة بيع جديدة')

@section('content')
<div class="mx-auto max-w-[1500px]">
    @include('partials._form-page-header', [
        'backRoute' => route('sales-invoices.index'),
        'title' => 'إنشاء فاتورة بيع',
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

    <form method="POST" action="{{ route('sales-invoices.store') }}">
        @csrf
        <div class="space-y-5">
            @if (current_workspace_is_no_stock())
            {{-- «وزن بدون مخزون»: الأسطر والملخص في الصفحة، وبيانات المشتري والدفع في نافذة «إتمام البيع». --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="relative min-w-0 overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-wrap items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-800">القطع المباعة</h2>
                        <p class="text-[11px] text-slate-400">{{ current_workspace_is_no_stock() ? 'أضف أسطر الذهب بالوزن: التصنيف والوزن وسعر البيع' : 'أضف قطعًا مفردة من المخزون أو أسطر ذهب بالوزن — يمكن الجمع بين النوعين بنفس الفاتورة' }}</p>
                    </div>
                    @unless (current_workspace_is_no_stock())
                    <button type="button" data-open-sales-invoice-import-modal
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/[0.05]">
                        <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
                        استيراد من إكسل
                    </button>
                    @endunless
                </div>

                @include('partials._sale-line-type-tabs')
                </div>
                @include('partials._sale-summary-sidebar', ['taxMode' => in_array(\App\Models\Setting::current()->sales_default_tax_mode, ['none', 'exclusive', 'inclusive'], true) ? \App\Models\Setting::current()->sales_default_tax_mode : 'exclusive', 'saveLabel' => 'حفظ كمسودة', 'cancelRoute' => route('sales-invoices.index'), 'checkout' => true])
            </div>
            @include('partials._nostock-checkout-dialog', [
                'innerView' => 'sales-invoices._header-fields',
                'dialogTitle' => 'إتمام البيع',
                'buttons' => [
                    ['label' => 'حفظ وترحيل', 'name' => 'post_after_save', 'value' => '1', 'primary' => true],
                ],
            ])
            @else
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                @include('sales-invoices._header-fields')

                @include('partials._sale-summary-sidebar', ['taxMode' => in_array(\App\Models\Setting::current()->sales_default_tax_mode, ['none', 'exclusive', 'inclusive'], true) ? \App\Models\Setting::current()->sales_default_tax_mode : 'exclusive', 'saveLabel' => 'حفظ كمسودة', 'cancelRoute' => route('sales-invoices.index')])
            </div>

            <div class="relative overflow-visible rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-wrap items-center gap-3 rounded-t-2xl border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold text-slate-800">القطع المباعة</h2>
                        <p class="text-[11px] text-slate-400">{{ current_workspace_is_no_stock() ? 'أضف أسطر الذهب بالوزن: التصنيف والوزن وسعر البيع' : 'أضف قطعًا مفردة من المخزون أو أسطر ذهب بالوزن — يمكن الجمع بين النوعين بنفس الفاتورة' }}</p>
                    </div>
                    @unless (current_workspace_is_no_stock())
                    <button type="button" data-open-sales-invoice-import-modal
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/[0.05]">
                        <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
                        استيراد من إكسل
                    </button>
                    @endunless
                </div>

                @include('partials._sale-line-type-tabs')
            </div>
            @endif
        </div>
    </form>
</div>

<dialog id="salesInvoiceImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">استيراد قطع لفاتورة البيع من إكسل</h2>
                <p class="mt-0.5 text-xs text-slate-400">تُضاف القطع المتوفرة تلقائيًا للقائمة أعلاه للمراجعة قبل الحفظ</p>
            </div>
        </div>
        <button type="button" data-close-sales-invoice-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div class="relative">
        <form method="POST" action="{{ route('sales-invoices.import.upload') }}" enctype="multipart/form-data" data-import-form class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
            @csrf

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المُعرِّف المستخدم بالملف</label>
                <input type="hidden" name="identifier_type" value="item_code" data-identifier-type-field>
                {{-- grid-cols-2 بدون breakpoint مقصود: زرّان قصار جوّا مودال max-w-md، آمن حتى بأضيق شاشة --}}
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-identifier-type-btn="item_code"
                        class="identifier-type-btn rounded-xl border border-[#7F1D2D] bg-[#7F1D2D] px-3 py-2 text-xs font-bold text-[#CDD3DA] transition">كود القطعة</button>
                    <button type="button" data-identifier-type-btn="extra_number"
                        class="identifier-type-btn rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-50">الرقم الإضافي</button>
                </div>
            </div>

            @if (current_employee_can_route('sales-invoices.import.template'))
            <a href="{{ route('sales-invoices.import.template', ['identifier_type' => 'item_code']) }}" data-import-template-link class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل قالب فارغ بالأعمدة الصحيحة
            </a>
            @endif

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
        var importModal = document.getElementById('salesInvoiceImportModal');
        if (importModal) {
            function openImportModal() {
                if (!importModal.open) importModal.showModal();
                document.body.classList.add('overflow-hidden');
            }

            function closeImportModal() {
                importModal.close();
                document.body.classList.remove('overflow-hidden');
            }

            document.querySelectorAll('[data-open-sales-invoice-import-modal]').forEach(function (button) {
                button.addEventListener('click', openImportModal);
            });

            document.querySelectorAll('[data-close-sales-invoice-import-modal]').forEach(function (button) {
                button.addEventListener('click', closeImportModal);
            });

            importModal.addEventListener('cancel', function () {
                document.body.classList.remove('overflow-hidden');
            });

            importModal.addEventListener('click', function (event) {
                var rect = importModal.getBoundingClientRect();
                var isBackdrop = event.clientX < rect.left || event.clientX > rect.right ||
                    event.clientY < rect.top || event.clientY > rect.bottom;
                if (isBackdrop) closeImportModal();
            });

            var fileInput = importModal.querySelector('[data-excel-file-input]');
            var fileLabel = importModal.querySelector('[data-excel-file-label]');
            if (fileInput && fileLabel) {
                fileInput.addEventListener('change', function () {
                    if (fileInput.files.length) fileLabel.textContent = fileInput.files[0].name;
                });
            }

            var importForm = importModal.querySelector('[data-import-form]');
            var importLoading = importModal.querySelector('[data-import-loading]');
            var importSubmit = importModal.querySelector('[data-import-submit]');
            if (importForm && importLoading) {
                importForm.addEventListener('submit', function () {
                    importLoading.classList.remove('hidden', 'opacity-0');
                    importLoading.classList.add('flex');
                    if (importSubmit) importSubmit.disabled = true;
                });
            }

            var identifierTypeField = importModal.querySelector('[data-identifier-type-field]');
            var identifierTypeBtns = importModal.querySelectorAll('[data-identifier-type-btn]');
            var templateLink = importModal.querySelector('[data-import-template-link]');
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
        }
    });
</script>
@endsection
