<dialog id="openingBalanceImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">استيراد رصيد افتتاحي من إكسل</h2>
                <p class="mt-0.5 text-xs text-slate-400">كل صفوف الملف تصير أسطر مستند مسودة واحد تراجعه قبل التأكيد</p>
            </div>
        </div>
        <button type="button" data-close-opening-balance-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div class="relative">
        <form method="POST" action="{{ route('opening-balances.import.upload') }}" enctype="multipart/form-data" data-import-form class="space-y-4 px-5 py-5">
            @csrf
            @if ($errors->any())
                <div class="rounded-xl bg-red-50 px-3.5 py-3 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <fieldset>
                <legend class="mb-2 block text-xs font-bold text-slate-600">نوع الطرف</legend>
                <div class="grid grid-cols-3 gap-2.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="customers" class="peer sr-only" data-import-type-radio checked>
                        <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-bold text-slate-600 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:text-[#7F1D2D] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <i data-lucide="users" class="h-3.5 w-3.5"></i>
                            عملاء
                        </span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="suppliers" class="peer sr-only" data-import-type-radio>
                        <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-bold text-slate-600 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:text-[#7F1D2D] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <i data-lucide="truck" class="h-3.5 w-3.5"></i>
                            موردون
                        </span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="entry_type" value="employees" class="peer sr-only" data-import-type-radio>
                        <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-xs font-bold text-slate-600 transition peer-checked:border-[#7F1D2D] peer-checked:bg-[#7F1D2D]/[0.055] peer-checked:text-[#7F1D2D] peer-checked:ring-4 peer-checked:ring-[#7F1D2D]/[0.06]">
                            <i data-lucide="user" class="h-3.5 w-3.5"></i>
                            موظفون
                        </span>
                    </label>
                </div>
            </fieldset>

            <a href="{{ route('opening-balances.import.template', 'customers') }}" data-import-template-link
                data-template-customers="{{ route('opening-balances.import.template', 'customers') }}"
                data-template-suppliers="{{ route('opening-balances.import.template', 'suppliers') }}"
                data-template-employees="{{ route('opening-balances.import.template', 'employees') }}"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل قالب فارغ بالأعمدة الصحيحة
            </a>

            <label class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-xs font-semibold text-slate-500 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                <i data-lucide="cloud-upload" class="h-6 w-6"></i>
                <span data-excel-file-label>اضغط لاختيار ملف الإكسل</span>
                <input type="file" name="excel_file" accept=".xlsx,.xls" required class="hidden" data-excel-file-input>
            </label>

            <p class="text-[11px] leading-5 text-slate-400">"رقم/اسم الطرف" لازم يطابق عميل أو مورد موجود بالنظام بالضبط. تقدر تراجع كل صف وتستثني الأخطاء قبل التأكيد النهائي.</p>

            <button type="submit" data-import-submit class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="upload" class="h-4 w-4"></i>
                رفع ومعاينة الأسطر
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
        var modal = document.getElementById('openingBalanceImportModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-opening-balance-import-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-opening-balance-import-modal]').forEach(function (button) {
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

        var templateLink = modal.querySelector('[data-import-template-link]');
        modal.querySelectorAll('[data-import-type-radio]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                var key = 'template' + radio.value.charAt(0).toUpperCase() + radio.value.slice(1);
                if (templateLink) templateLink.setAttribute('href', templateLink.dataset[key]);
            });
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

        if (@json($errors->has('excel_file'))) openModal();
    });
</script>
