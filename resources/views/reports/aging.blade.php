@extends('layouts.app')

@section('title', 'تقرير أعمار الديون')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "report-aging-hero", "title": "تقرير أعمار الديون", "description": "أرصدة الموردين، دائني سندات العرض (أرصدة لصالح العملاء)، والمدينين — مين عليه فلوس ومنذ متى."},
    {"id": "report-aging-filters", "title": "الفلاتر", "description": "احسب كل الأرصدة كما بتاريخ محدد بدل التاريخ الحالي."},
    {"id": "report-aging-sections", "title": "الأقسام الثلاثة", "description": "الموردون، دائنو سندات العرض، والمدينون — كل قسم مصنّف بفئات عمرية حسب مدة عدم الحركة (0-30، 31-60، 61-90، أكثر من 90 يوم)."},
    {"id": "report-aging-print", "title": "طباعة أو تصدير", "description": "اطبع التقرير أو صدّره Excel باختيار الأقسام المطلوبة."}
]
</script>
@endpush
@php
    $bucketColors = [
        '0-30 يوم' => 'bg-emerald-50 text-[#16856B]',
        '31-60 يوم' => 'bg-sky-50 text-sky-700',
        '61-90 يوم' => 'bg-amber-50 text-amber-700',
        'أكثر من 90 يوم' => 'bg-red-50 text-red-700',
        'بدون تاريخ' => 'bg-slate-100 text-slate-500',
    ];
@endphp

<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#082F1A] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="report-aging-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="hourglass" class="h-4 w-4"></i>
                    تقارير النظام
                </div>
                <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">تقرير أعمار الديون</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">مين عليه فلوس ومنذ متى — أرصدة الموردين ودائني سندات العرض والمدينين، مرتبة حسب مدة عدم الحركة.</p>

                @if ($asOf)
                    <div class="mt-3 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1 text-xs font-bold text-white/80 ring-1 ring-white/15">
                            <i data-lucide="calendar-days" class="h-3 w-3"></i>
                            حتى {{ $asOf }}
                        </span>
                    </div>
                @endif
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="text-[11px] font-bold text-white/50">تصدير التقرير</span>
                <button type="button" data-open-agingPrintModal data-onboarding-id="report-aging-print"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#A8B0BB] px-4 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    طباعة أو تصدير
                </button>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="report-aging-filters">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">حتى تاريخ</label>
                <input type="date" name="as_of" value="{{ $asOf }}" class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($asOf)
                    <a href="{{ route('reports.aging') }}" title="إلغاء" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">الموردون</p>
                <p class="mt-1 text-lg font-extrabold text-amber-700">{{ number_format($summary['suppliers_total'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">{{ number_format($summary['suppliers_count']) }} مورد</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="truck" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">دائنون سندات العرض</p>
                <p class="mt-1 text-lg font-extrabold text-purple-700">{{ number_format($summary['customer_credits_total'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">{{ number_format($summary['customer_credits_count']) }} عميل</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700"><i data-lucide="file-text" class="h-4 w-4"></i></span>
        </div>
        <div class="flex items-start justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div>
                <p class="text-xs font-medium text-slate-500">مدينون</p>
                <p class="mt-1 text-lg font-extrabold text-blue-700">{{ number_format($summary['customer_debits_total'], 2) }} <small class="text-[11px] font-semibold text-slate-400">ر.س</small></p>
                <p class="mt-0.5 text-[11px] font-semibold text-slate-400">{{ number_format($summary['customer_debits_count']) }} عميل</p>
            </div>
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><i data-lucide="users-round" class="h-4 w-4"></i></span>
        </div>
    </div>

    @php
        $agingSections = [
            ['rows' => $suppliers, 'title' => 'الموردون', 'icon' => 'truck', 'route' => 'supplier-statement', 'param' => 'supplier_id', 'empty' => 'لا يوجد موردون بأرصدة مفتوحة.'],
            ['rows' => $customerCredits, 'title' => 'دائنون سندات العرض', 'icon' => 'file-text', 'route' => 'customer-statement', 'param' => 'customer_id', 'empty' => 'لا يوجد عملاء بأرصدة دائنة.'],
            ['rows' => $customerDebits, 'title' => 'مدينون', 'icon' => 'users-round', 'route' => 'customer-statement', 'param' => 'customer_id', 'empty' => 'لا يوجد عملاء بأرصدة مدينة.'],
        ];

        // مفاتيح أقسام الطباعة يجب أن تطابق ReportController::AGING_SECTIONS.
        $agingPrintSections = [
            ['suppliers', 'الموردون', 'truck', $suppliers->count()],
            ['customer_credits', 'دائنون سندات العرض', 'file-text', $customerCredits->count()],
            ['customer_debits', 'مدينون', 'users-round', $customerDebits->count()],
        ];
    @endphp

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3" data-onboarding-id="report-aging-sections">
        @foreach ($agingSections as $section)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="{{ $section['icon'] }}" class="h-4 w-4"></i>
                    </span>
                    <h2 class="font-bold text-slate-800">{{ $section['title'] }} — {{ $section['rows']->count() }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                            <tr>
                                <th class="px-5 py-3">الاسم</th>
                                <th class="px-5 py-3">الرصيد</th>
                                <th class="px-5 py-3">آخر حركة</th>
                                <th class="px-5 py-3">الفئة العمرية</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($section['rows'] as $row)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-700">
                                        <a href="{{ route($section['route'], [$section['param'] => [$row['id']]]) }}" class="hover:underline">{{ $row['name'] }}</a>
                                        @if ($row['type'] === 'supplier' && $row['is_reversed'])
                                            <span class="mr-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-700">رصيد مدين لنا</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 font-bold text-slate-700">{{ number_format($row['balance'], 2) }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $row['last_activity'] ?? '—' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-xs font-bold {{ $bucketColors[$row['bucket']] ?? 'bg-slate-100 text-slate-500' }}">{{ $row['bucket'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-10 text-center text-slate-400">{{ $section['empty'] }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>

</div>

<dialog id="agingPrintModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="printer" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">طباعة أو تصدير تقرير أعمار الديون</h2>
                <p class="mt-0.5 text-xs text-slate-400">اختر الأقسام المطلوبة ثم عاين المستند قبل الطباعة</p>
            </div>
        </div>
        <button type="button" data-close-agingPrintModal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="GET" action="{{ route('reports.aging.export') }}" data-aging-print-form class="space-y-4 px-5 py-5">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">حتى تاريخ (اختياري)</label>
            <input type="date" name="as_of" value="{{ $asOf }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label class="block text-xs font-semibold text-slate-600">الأقسام المطلوبة</label>
                <button type="button" data-aging-toggle-all class="text-[11px] font-bold text-[#7F1D2D] transition hover:underline">تحديد الكل</button>
            </div>
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                @foreach ($agingPrintSections as [$key, $label, $icon, $count])
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 transition hover:ring-[#A8B0BB]">
                        <input type="checkbox" name="sections[]" value="{{ $key }}" checked data-aging-section
                            class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]/30">
                        <i data-lucide="{{ $icon }}" class="h-4 w-4 text-slate-400"></i>
                        <span data-aging-section-label class="flex-1">{{ $label }}</span>
                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $count }}</span>
                    </label>
                @endforeach
            </div>
            <p data-aging-sections-error class="mt-1.5 hidden text-[11px] font-bold text-red-600">اختر قسمًا واحدًا على الأقل.</p>
        </div>

        <div class="flex gap-2">
            <button type="button" data-aging-preview
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="eye" class="h-4 w-4"></i>
                معاينة وطباعة
            </button>
            <button type="submit"
                class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#A8B0BB] px-5 py-2.5 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1]">
                <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                تصدير Excel
            </button>
        </div>
    </form>
</dialog>

<dialog id="agingPreviewModal" class="customer-dialog m-auto h-[92vh] w-[calc(100%-2rem)] max-w-[1000px] overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex h-full flex-col">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-3.5">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                    <i data-lucide="eye" class="h-5 w-5"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">معاينة قبل الطباعة</h2>
                    <p data-aging-preview-caption class="mt-0.5 text-xs text-slate-400"></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" data-aging-print-frame disabled
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-4 py-2.5 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5 disabled:pointer-events-none disabled:opacity-60">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    طباعة
                </button>
                <a data-aging-preview-tab href="#" target="_blank" title="فتح في تبويب جديد"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                </a>
                <button type="button" data-aging-back-to-options title="رجوع للخيارات"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                    <i data-lucide="settings-2" class="h-4 w-4"></i>
                </button>
                <button type="button" data-close-agingPreviewModal aria-label="إغلاق"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        <div class="relative flex-1 bg-slate-100">
            <iframe data-aging-preview-frame class="h-full w-full bg-white" title="معاينة تقرير أعمار الديون"></iframe>
            <div data-aging-preview-loading class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-100/80 opacity-0 transition-opacity duration-200">
                <div class="flex flex-col items-center gap-3">
                    <span class="h-9 w-9 animate-spin rounded-full border-[3px] border-slate-200 border-t-[#7F1D2D]"></span>
                    <span class="text-xs font-bold text-slate-500">جارِ تجهيز المعاينة...</span>
                </div>
            </div>
        </div>
    </div>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('agingPrintModal');
        var preview = document.getElementById('agingPreviewModal');
        if (!modal || !preview || modal.dataset.bound === '1') return;
        modal.dataset.bound = '1';

        var printUrl = @json(route('reports.aging.print'));
        var form = modal.querySelector('[data-aging-print-form]');
        var sectionBoxes = Array.prototype.slice.call(form.querySelectorAll('[data-aging-section]'));
        var sectionsError = form.querySelector('[data-aging-sections-error]');
        var frame = preview.querySelector('[data-aging-preview-frame]');
        var loading = preview.querySelector('[data-aging-preview-loading]');
        var caption = preview.querySelector('[data-aging-preview-caption]');
        var previewTab = preview.querySelector('[data-aging-preview-tab]');
        var printFrameButton = preview.querySelector('[data-aging-print-frame]');
        var toggleAllButton = form.querySelector('[data-aging-toggle-all]');

        function selectedBoxes() {
            return sectionBoxes.filter(function (box) { return box.checked; });
        }

        function validate() {
            var ok = selectedBoxes().length > 0;
            sectionsError.classList.toggle('hidden', ok);
            toggleAllButton.textContent = selectedBoxes().length === sectionBoxes.length ? 'إلغاء التحديد' : 'تحديد الكل';
            return ok;
        }

        function buildUrl() {
            var params = new URLSearchParams();
            var asOf = form.querySelector('[name="as_of"]').value;
            if (asOf) params.append('as_of', asOf);
            selectedBoxes().forEach(function (box) { params.append('sections[]', box.value); });

            return printUrl + '?' + params.toString();
        }

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        function openPreview() {
            if (!validate()) return;

            caption.textContent = selectedBoxes().map(function (box) {
                return box.closest('label').querySelector('[data-aging-section-label]').textContent.trim();
            }).join(' · ');

            var url = buildUrl();
            previewTab.href = url;
            loading.style.opacity = '1';
            // الطباعة تُعطَّل حتى ينتهي تحميل الإطار — الضغط أثناء التحميل يطبع صفحة فارغة.
            printFrameButton.disabled = true;
            frame.src = url;
            modal.close();
            if (!preview.open) preview.showModal();
            document.body.classList.add('overflow-hidden');
        }

        frame.addEventListener('load', function () {
            loading.style.opacity = '0';
            printFrameButton.disabled = !frame.getAttribute('src');
        });

        toggleAllButton.addEventListener('click', function () {
            var checkAll = selectedBoxes().length < sectionBoxes.length;
            sectionBoxes.forEach(function (box) { box.checked = checkAll; });
            validate();
        });

        sectionBoxes.forEach(function (box) {
            box.addEventListener('change', validate);
        });

        validate();

        form.addEventListener('submit', function (e) {
            if (!validate()) e.preventDefault();
        });

        document.querySelectorAll('[data-open-agingPrintModal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });
        document.querySelectorAll('[data-close-agingPrintModal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        form.querySelector('[data-aging-preview]').addEventListener('click', openPreview);

        preview.querySelector('[data-close-agingPreviewModal]').addEventListener('click', function () {
            preview.close();
        });
        preview.querySelector('[data-aging-back-to-options]').addEventListener('click', function () {
            preview.close();
            openModal();
        });
        preview.querySelector('[data-aging-print-frame]').addEventListener('click', function () {
            if (!frame.contentWindow) return;
            frame.contentWindow.focus();
            frame.contentWindow.print();
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
        modal.addEventListener('close', function () {
            if (!preview.open) document.body.classList.remove('overflow-hidden');
        });
        preview.addEventListener('close', function () {
            frame.removeAttribute('src');
            if (!modal.open) document.body.classList.remove('overflow-hidden');
        });
    });
</script>
@endsection
