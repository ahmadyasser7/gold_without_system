@extends('layouts.app')

@section('title', 'سندات العرض')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "offer-vouchers-hero", "title": "سندات العرض", "description": "أدخل قطعًا للمخزون بدون فاتورة رسمية من عميل أو مورد فردي، وتابع تسديد قيمتها لصاحبها لاحقًا (فوري أو مؤجل). اضغط \"سند عرض جديد\" للبدء."},
    {"id": "offer-vouchers-import", "title": "استيراد قطع من إكسل", "description": "ارفع ملف إكسل يحتوي أسطر قطع جاهزة بدل إدخالها يدويًا واحدة واحدة. عمود \"الصنف\" لازم يطابق اسم صنف موجود بالنظام بالضبط، و\"التكلفة\" إجباري لكل صف، وتقدر تراجع وتعدّل القطع قبل الحفظ النهائي."},
    {"id": "offer-vouchers-stats", "title": "ملخص السندات", "description": "إجمالي عدد سندات العرض، كم منها لسه مسودة، وإجمالي قيمة القطع المُرحّلة فعليًا للمخزون."},
    {"id": "offer-vouchers-filters", "title": "البحث والفلترة", "description": "ابحث برقم السند أو اسم الطرف، وضيّق النتائج بالحالة (مسودة/مُرحّل/ملغى) أو رتّبها بالأحدث/الأقدم."},
    {"id": "offer-vouchers-table", "title": "قائمة السندات", "description": "كل سندات العرض مع الطرف وتوقيت السداد (فوري/مؤجل) والحالة. اضغط على أي سند لعرض تفاصيله."}
]
</script>
@endpush
@php
    $statusStyles = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100', 'dot' => 'bg-amber-500'],
        'posted' => ['label' => 'مُرحّل', 'class' => 'bg-emerald-50 text-[#16856B] ring-emerald-100', 'dot' => 'bg-emerald-500'],
        'canceled' => ['label' => 'ملغى', 'class' => 'bg-slate-100 text-slate-500 ring-slate-200', 'dot' => 'bg-slate-400'],
    ];
    $hasActiveFilters = $search !== '' || $status !== 'all' || $sort !== 'newest' || $selectedVouchers->isNotEmpty();
@endphp

<div class="mx-auto max-w-[1600px]">
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
        {{-- العمود الأيمن: البنر + الإحصائيات + الفلترة --}}
        <aside class="space-y-5 lg:col-span-1">
            <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)]" data-onboarding-id="offer-vouchers-hero">
                <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
                <div class="pointer-events-none absolute bottom-0 left-10 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

                <div class="relative">
                    <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                        <i data-lucide="gift" class="h-4 w-4"></i>
                        إدارة المشتريات
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl">سندات العرض</h1>
                    <p class="mt-1.5 text-sm leading-6 text-white/65">أدخل قطعًا للمخزون بدون فاتورة رسمية من عميل أو مورد فردي، وتابع تسديد قيمتها لصاحبها.</p>

                    <a href="{{ route('offer-vouchers.create') }}"
                        class="group mt-4 inline-flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                            <i data-lucide="plus" class="h-4 w-4"></i>
                        </span>
                        سند عرض جديد
                    </a>
                    <button type="button" data-open-excel-import-modal data-onboarding-id="offer-vouchers-import"
                        class="mt-2.5 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-white/15">
                        <i data-lucide="upload" class="h-3.5 w-3.5"></i>
                        استيراد قطع من ملف إكسل
                    </button>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="offer-vouchers-stats">
                <div class="group flex items-center gap-3 p-4 transition hover:bg-slate-50/70">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition group-hover:scale-105">
                        <i data-lucide="gift" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي السندات</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-slate-800">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-amber-50/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition group-hover:scale-105">
                        <i data-lucide="circle-alert" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">سندات مسودة</p>
                    </div>
                    <p class="shrink-0 text-xl font-extrabold text-amber-700">{{ number_format($summary['draft']) }}</p>
                </div>
                <div class="border-t border-slate-100"></div>
                <div class="group flex items-center gap-3 p-4 transition hover:bg-red-50/30">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D] transition group-hover:scale-105">
                        <i data-lucide="wallet" class="h-5 w-5"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500">إجمالي القطع المُرحّلة</p>
                    </div>
                    <p class="shrink-0 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['posted_value'], 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="offer-vouchers-filters">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                        <p class="text-[11px] text-slate-400">اعثر على السند المطلوب بحسب رقمه أو حالته</p>
                    </div>
                </div>

                <form method="GET" id="ovFiltersForm" class="space-y-3">
                    @include('partials._multi-search-field', [
                        'fieldKey' => 'ov',
                        'label' => 'رقم السند أو الطرف أو الهاتف',
                        'placeholder' => 'اكتب رقم السند أو اسم الطرف أو هاتفه...',
                        'searchUrl' => route('offer-vouchers.search'),
                        'arrayParamName' => 'vouchers',
                        'search' => $search,
                        'selectedItems' => $selectedVouchers,
                        'formId' => 'ovFiltersForm',
                    ])

                    <x-search-select id="ov_status" name="status" label="الحالة"
                        :selected="$status"
                        :options="[
                            ['id' => 'all', 'label' => 'كل الحالات'],
                            ['id' => 'draft', 'label' => 'مسودة'],
                            ['id' => 'posted', 'label' => 'مُرحّل'],
                            ['id' => 'canceled', 'label' => 'ملغى'],
                        ]"
                        placeholder="كل الحالات" searchPlaceholder="ابحث..." />

                    <x-search-select id="ov_sort" name="sort" label="ترتيب حسب"
                        :selected="$sort"
                        :options="[
                            ['id' => 'newest', 'label' => 'الأحدث أولًا'],
                            ['id' => 'oldest', 'label' => 'الأقدم أولًا'],
                        ]"
                        placeholder="الأحدث أولًا" searchPlaceholder="ابحث..." />

                    <div class="flex gap-2 pt-1">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                            <i data-lucide="filter" class="h-4 w-4"></i>
                            تطبيق
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('offer-vouchers.index') }}" title="إعادة تعيين الفلاتر"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>
        </aside>

        {{-- العمود الأيسر: جدول السندات --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2" data-onboarding-id="offer-vouchers-table">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                    <i data-lucide="list" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="font-bold text-slate-800">قائمة سندات العرض</h2>
                    <p class="mt-0.5 text-xs text-slate-400">
                        @if ($vouchers->total())
                            عرض {{ $vouchers->firstItem() }}–{{ $vouchers->lastItem() }} من أصل {{ $vouchers->total() }} سند
                        @else
                            لا توجد نتائج للعرض
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px] text-sm">
                    <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">رقم السند</th>
                            <th class="px-5 py-3.5">الطرف</th>
                            <th class="px-5 py-3.5">التاريخ</th>
                            <th class="px-5 py-3.5">التوقيت</th>
                            <th class="px-5 py-3.5">عدد القطع</th>
                            <th class="px-5 py-3.5">الإجمالي</th>
                            <th class="px-5 py-3.5">الحالة</th>
                            <th class="px-5 py-3.5">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($vouchers as $v)
                            @php $st = $statusStyles[$v->status]; @endphp
                            <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                                            <i data-lucide="gift" class="h-4 w-4"></i>
                                        </span>
                                        <span class="font-mono text-xs font-bold text-slate-700">{{ $v->voucher_no }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-xs font-extrabold text-[#D1D6DD]">
                                            {{ mb_substr($v->partyName(), 0, 1) }}
                                        </span>
                                        <span class="font-bold text-slate-700">{{ $v->partyName() }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-500">{{ $v->voucher_date->format('Y/m/d') }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">{{ $v->payment_timing === 'immediate' ? 'فوري' : 'مؤجل' }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex min-w-9 items-center justify-center rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $v->lines_count }}</span>
                                </td>
                                <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($v->subtotal, 2) }} <span class="text-[10px] font-semibold text-slate-400">ر.س</span></td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $st['class'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                        {{ $st['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('offer-vouchers.show', $v) }}" title="عرض التفاصيل"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                            <i data-lucide="file-text" class="h-[17px] w-[17px]"></i>
                                        </a>
                                        @if ($v->status === 'draft' && \App\Support\DocumentEditFeatures::allowed(\App\Support\DocumentEditFeatures::FAMILY_OFFER, 'draft'))
                                            @if (current_employee_can_route('offer-vouchers.edit'))
                                            <a href="{{ route('offer-vouchers.edit', $v) }}" title="تعديل"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                                <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                            </a>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <i data-lucide="{{ $hasActiveFilters ? 'search-x' : 'gift' }}" class="h-7 w-7"></i>
                                    </span>
                                    <h3 class="mt-4 font-bold text-slate-700">{{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد سندات عرض بعد' }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $hasActiveFilters ? 'جرّب تغيير معايير البحث أو إعادة تعيين الفلاتر.' : 'ابدأ بإنشاء أول سند عرض.' }}</p>
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('offer-vouchers.index') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                            إعادة تعيين الفلاتر
                                        </a>
                                    @else
                                        <a href="{{ route('offer-vouchers.create') }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                            <i data-lucide="plus" class="h-4 w-4"></i>
                                            إنشاء سند عرض جديد
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($vouchers->hasPages())
                <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                    {{ $vouchers->onEachSide(1)->links() }}
                </div>
            @endif
        </section>
    </div>
</div>

<dialog id="excelImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any()) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-base font-extrabold text-slate-800">استيراد قطع من ملف إكسل</h2>
                <p class="mt-0.5 text-xs text-slate-400">تُضاف القطع كأسطر جاهزة تراجعها قبل الحفظ</p>
            </div>
        </div>
        <button type="button" data-close-excel-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <div class="relative">
        <form method="POST" action="{{ route('offer-vouchers.import.upload') }}" enctype="multipart/form-data" data-import-form class="max-h-[calc(100vh-9rem)] space-y-4 overflow-y-auto px-5 py-5">
            @csrf
            @if ($errors->any())
                <div class="rounded-xl bg-red-50 px-3.5 py-3 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <x-search-select name="warehouse_id" label="المستودع (لكل القطع المستوردة بهذا الملف) *"
                :required="true"
                :options="collect($warehouses ?? [])->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])->values()->all()"
                placeholder="اختر..." searchPlaceholder="ابحث..." />

            <a href="{{ route('offer-vouchers.import.template') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7F1D2D] hover:underline">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                تحميل قالب فارغ بالأعمدة الصحيحة
            </a>

            <label class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center text-xs font-semibold text-slate-500 transition hover:border-[#A8B0BB] hover:text-[#7F1D2D]">
                <i data-lucide="cloud-upload" class="h-6 w-6"></i>
                <span data-excel-file-label>اضغط لاختيار ملف الإكسل</span>
                <input type="file" name="excel_file" accept=".xlsx,.xls" required class="hidden" data-excel-file-input>
            </label>

            <p class="text-[11px] leading-5 text-slate-400">عمود "الصنف" لازم يطابق اسم صنف موجود بالنظام بالضبط، و"التكلفة" إجباري لكل صف. لإضافة صورة القطعة أدرجها داخل خلية عمود "صورة القطعة" بنفس صف القطعة. ورقة "التعليمات" بالقالب تشرح كل عمود. تقدر تراجع وتعدّل أي قطعة بعد الرفع مباشرة قبل الحفظ.</p>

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
        var modal = document.getElementById('excelImportModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-excel-import-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-excel-import-modal]').forEach(function (button) {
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

        if (modal.hasAttribute('data-open-on-load')) openModal();
    });
</script>
@endsection
