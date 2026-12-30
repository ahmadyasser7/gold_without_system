@extends('layouts.app')

@php
    $isSupplier = ($partyType ?? 'customer') === 'supplier';
    $party = [
        'singular' => $isSupplier ? 'المورد' : 'العميل',
        'singularBare' => $isSupplier ? 'مورد' : 'عميل',
        'plural' => $isSupplier ? 'الموردين' : 'العملاء',
        'pluralBare' => $isSupplier ? 'موردين' : 'عملاء',
        'indexRoute' => $isSupplier ? 'suppliers.index' : 'customers.index',
        'searchRoute' => $isSupplier ? 'suppliers.search' : 'customers.search',
        'storeRoute' => $isSupplier ? 'suppliers.store' : 'customers.store',
        'importTemplateRoute' => $isSupplier ? 'suppliers.import.template' : 'customers.import.template',
        'importUploadRoute' => $isSupplier ? 'suppliers.import.upload' : 'customers.import.upload',
        'editRoute' => $isSupplier ? 'suppliers.edit' : 'customers.edit',
        'updateRoute' => $isSupplier ? 'suppliers.update' : 'customers.update',
        'destroyRoute' => $isSupplier ? 'suppliers.destroy' : 'customers.destroy',
        'restoreRoute' => $isSupplier ? 'suppliers.restore' : 'customers.restore',
        'forceDestroyRoute' => $isSupplier ? 'suppliers.force-destroy' : 'customers.force-destroy',
        'statementRoute' => $isSupplier ? 'supplier-statement' : 'customer-statement',
        'statementKey' => $isSupplier ? 'supplier_id' : 'customer_id',
        'selectedInput' => $isSupplier ? 'suppliers' : 'customers',
        'formPartial' => $isSupplier ? 'suppliers._form' : 'customers._form',
    ];
@endphp

@section('title', $party['plural'])

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "parties-hero", "title": "{{ $party['plural'] }}", "description": "قائمة كل {{ $party['plural'] }} المسجّلين بالنظام مع أرصدتهم الحالية. اضغط \"إضافة {{ $party['singularBare'] }} جديد\" لإضافة واحد يدويًا، أو انتقل لعرض المؤرشفين من الزر المجاور."},
    {"id": "parties-import", "title": "استيراد {{ $party['plural'] }} من إكسل", "description": "ارفع ملف إكسل أو CSV يحوي بيانات {{ $party['plural'] }} من نظامك السابق لإنشائهم دفعة واحدة بدل الإدخال اليدوي. الاسم فقط حقل إلزامي، وباقي الأعمدة اختيارية."},
    {"id": "parties-stats", "title": "ملخص الأرصدة", "description": "عدد {{ $party['plural'] }} ضمن نتائج الفلترة الحالية، وإجمالي الأرصدة المدينة والدائنة لهم جميعًا."},
    {"id": "parties-filters", "title": "البحث والفلترة", "description": "ابحث بالاسم أو رقم {{ $party['singular'] }} أو ID، وتقدر تحدد أكثر من {{ $party['singularBare'] }} معًا، وتضيّق النتائج بحالة الرصيد أو ترتّبها."},
    {"id": "parties-table", "title": "قائمة {{ $party['plural'] }}", "description": "كل {{ $party['plural'] }} مع رصيدهم الحالي وبيانات التواصل. تقدر تبدّل بين عرض جدول أو بطاقات، وتفتح كشف الحساب أو تعدّل بيانات أي {{ $party['singularBare'] }} من هنا."}
]
</script>
@endpush
@php
    $hasCustomerFilter = $selectedCustomerIds->isNotEmpty();
    $hasActiveFilters = $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' || $sort !== 'number';
    $archiveMode = $archiveMode ?? false;
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="parties-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="{{ $isSupplier ? 'truck' : 'users-round' }}" class="h-4 w-4"></i>
                    إدارة علاقات {{ $party['plural'] }}
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">{{ $party['plural'] }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">ابحث في بيانات {{ $party['plural'] }} وتابع أرصدتهم وأدر ملفاتهم من مكان واحد.</p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-auto">
                <a href="{{ route($party['indexRoute'], $archiveMode ? [] : ['status' => 'archived']) }}"
                    class="group inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm font-extrabold text-white transition hover:border-[#A8B0BB]/45 hover:bg-white/15">
                    <i data-lucide="{{ $archiveMode ? 'users' : 'archive' }}" class="h-4 w-4"></i>
                    {{ $archiveMode ? $party['plural'] : 'المؤرشفون' }}
                </a>
                @if (! $archiveMode)
                <button type="button" data-open-party-import-modal data-onboarding-id="parties-import"
                    class="group inline-flex items-center justify-center gap-2.5 rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-sm font-extrabold text-white shadow-[0_10px_28px_rgba(0,0,0,.10)] backdrop-blur transition hover:-translate-y-0.5 hover:border-[#A8B0BB]/45 hover:bg-white/15 focus:outline-none focus:ring-4 focus:ring-white/15">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#A8B0BB]/15 text-[#A8B0BB]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                    </span>
                    استيراد Excel
                </button>

            <button type="button" data-open-customer-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة {{ $party['singularBare'] }} جديد
            </button>
                @endif
            </div>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="parties-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="{{ $isSupplier ? 'truck' : 'users' }}" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">{{ $party['plural'] }} في النتائج</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['count']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="trending-up" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">{{ $isSupplier ? 'إجمالي المستحق للموردين' : 'إجمالي الأرصدة المدينة' }}</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($summary['debit'], 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="trending-down" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">{{ $isSupplier ? 'إجمالي الأرصدة المدينة' : 'إجمالي الأرصدة الدائنة' }}</p>
                <p class="mt-0.5 text-lg font-extrabold text-[#16856B]">{{ number_format($summary['credit'], 2) }} <span class="text-[10px] font-semibold">ر.س</span></p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-onboarding-id="parties-filters">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">البحث والفلترة</h2>
                <p class="text-[11px] text-slate-400">خصّص النتائج للوصول إلى {{ $party['singular'] }} بسرعة</p>
            </div>
        </div>

        <form id="customerFiltersForm" method="GET" action="{{ route($party['indexRoute']) }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[minmax(320px,1.8fr)_minmax(160px,.7fr)_minmax(160px,.7fr)_auto]">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            @if ($archiveMode)
                <input type="hidden" name="status" value="archived">
            @endif

            <div class="relative">
                <label for="customer_search" class="mb-1.5 block text-xs font-semibold text-slate-600">بحث في {{ $party['plural'] }}</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="customer_search" type="search" autocomplete="off"
                        data-customer-search-url="{{ route($party['searchRoute'], $archiveMode ? ['status' => 'archived'] : []) }}"
                        placeholder="اكتب رقم ID، رقم {{ $party['singular'] }} أو اسم {{ $party['singular'] }}..."
                        aria-autocomplete="list" aria-controls="customerSearchResults" aria-expanded="false"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-10 ps-9 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                </div>

                <div id="customerSearchResults" role="listbox"
                    class="absolute inset-x-0 top-[calc(100%+6px)] z-50 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_38px_rgba(15,23,42,.16)]">
                    <div data-customer-results class="max-h-72 overflow-y-auto p-1.5"></div>
                    <div class="border-t border-slate-100 bg-slate-50 px-3 py-2 text-[10px] text-slate-400">
                        يمكنك اختيار أكثر من {{ $party['singularBare'] }}، وسيُحدّث العرض تلقائيًا.
                    </div>
                </div>

                <div id="selectedCustomerInputs">
                    @foreach ($selectedCustomerIds as $customerId)
                        <input type="hidden" name="{{ $party['selectedInput'] }}[]" value="{{ $customerId }}">
                    @endforeach
                </div>

                @if ($selectedCustomers->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($selectedCustomers as $selectedCustomer)
                            <button type="button" data-remove-customer="{{ $selectedCustomer->id }}"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-[#7F1D2D]/10 bg-[#7F1D2D]/[0.06] px-2.5 py-1.5 text-xs font-semibold text-[#7F1D2D] transition hover:bg-red-50">
                                <span>{{ $selectedCustomer->name }}</span>
                                <span class="font-mono text-[10px] text-[#7F1D2D]/55">#{{ $selectedCustomer->number }}</span>
                                <i data-lucide="x" class="h-3.5 w-3.5"></i>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <x-search-select name="balance" label="حالة الرصيد"
                    :selected="$balanceFilter"
                    :options="[
                        ['id' => 'all', 'label' => 'كل الأرصدة'],
                        ['id' => 'debit', 'label' => $isSupplier ? 'مستحق للمورد' : 'رصيد مدين'],
                        ['id' => 'credit', 'label' => $isSupplier ? 'رصيد مدين' : 'رصيد دائن'],
                        ['id' => 'zero', 'label' => 'رصيد صفري'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div>
                <x-search-select name="sort" label="ترتيب حسب"
                    :selected="$sort"
                    :options="[
                        ['id' => 'number', 'label' => 'رقم '.$party['singular']],
                        ['id' => 'name', 'label' => 'الاسم أبجديًا'],
                        ['id' => 'newest', 'label' => 'الأحدث إضافة'],
                    ]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 md:flex-none">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    تطبيق
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route($party['indexRoute'], $archiveMode ? ['status' => 'archived'] : []) }}" title="إعادة تعيين الفلاتر"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="parties-table">
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-800">قائمة {{ $party['plural'] }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">
                    @if ($customers->total())
                        عرض {{ $customers->firstItem() }}–{{ $customers->lastItem() }} من أصل {{ $customers->total() }} {{ $party['singularBare'] }}
                    @else
                        لا توجد نتائج للعرض
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-search-select name="per_page" label="عدد الصفوف"
                    :selected="$perPage"
                    :options="[
                        ['id' => 20, 'label' => '20'],
                        ['id' => 50, 'label' => '50'],
                        ['id' => 100, 'label' => '100'],
                        ['id' => 150, 'label' => '150'],
                    ]"
                    formId="customerFiltersForm"
                    onchange="document.getElementById('customerFiltersForm').requestSubmit()"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />

                <span class="mx-0.5 h-7 w-px bg-slate-200"></span>

                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" aria-label="طريقة العرض">
                    <a href="{{ route($party['indexRoute'], array_merge(request()->except('page'), ['view' => 'table'])) }}"
                        title="عرض كجدول" aria-label="عرض كجدول"
                        class="inline-flex h-8 w-9 items-center justify-center rounded-lg transition {{ $viewMode === 'table' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'bg-[#7F1D2D]/[0.06] text-[#7F1D2D] hover:bg-[#7F1D2D]/10' }}">
                        <i data-lucide="list" class="h-4 w-4"></i>
                    </a>
                    <a href="{{ route($party['indexRoute'], array_merge(request()->except('page'), ['view' => 'cards'])) }}"
                        title="عرض كبطاقات" aria-label="عرض كبطاقات"
                        class="inline-flex h-8 w-9 items-center justify-center rounded-lg transition {{ $viewMode === 'cards' ? 'bg-[#7F1D2D] text-[#CDD3DA] shadow-sm' : 'bg-[#7F1D2D]/[0.06] text-[#7F1D2D] hover:bg-[#7F1D2D]/10' }}">
                        <i data-lucide="layout-grid" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>
        </div>

        @if ($viewMode === 'table')
        <div class="overflow-x-auto" data-view-mode="table">
            <table class="w-full min-w-[950px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">رقم {{ $party['singular'] }}</th>
                        <th class="px-5 py-3.5">{{ $party['singular'] }}</th>
                        <th class="px-5 py-3.5">معلومات التواصل</th>
                        <th class="px-5 py-3.5">الرقم الضريبي</th>
                        <th class="px-5 py-3.5">الرصيد الحالي</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">#{{ $customer->number }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ $isSupplier ? '#' : route('customers.show', $customer) }}" class="flex items-center gap-3 {{ $isSupplier ? 'pointer-events-none' : 'group/link' }}">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-sm font-extrabold text-[#D1D6DD] shadow-sm">
                                        {{ mb_substr($customer->name, 0, 1) }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-800 {{ $isSupplier ? '' : 'group-hover/link:text-[#7F1D2D] group-hover/link:underline' }}">{{ $customer->name }}</p>
                                        <p class="mt-0.5 max-w-[220px] truncate text-xs text-slate-400">{{ $customer->address }}</p>
                                    </div>
                                </a>
                            </td>
                            <td class="px-5 py-4">
                                <div class="space-y-1 text-xs">
                                    <p class="flex items-center gap-1.5 text-slate-600">
                                        <i data-lucide="phone" class="h-3.5 w-3.5 text-slate-400"></i>
                                        <span dir="ltr">{{ $customer->phone ?: 'غير مسجل' }}</span>
                                    </p>
                                    @if ($customer->email)
                                        <p class="flex items-center gap-1.5 text-slate-400">
                                            <i data-lucide="mail" class="h-3.5 w-3.5"></i>
                                            <span dir="ltr">{{ $customer->email }}</span>
                                        </p>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $customer->tax_number }}</td>
                            <td class="px-5 py-4">
                                @if ($customer->balance > 0)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-2.5 py-1.5 font-bold text-[#7F1D2D]">
                                        {{ number_format($customer->balance, 2) }}
                                        <span class="text-[10px] font-semibold">{{ $isSupplier ? 'مستحق له' : 'مدين' }}</span>
                                    </span>
                                @elseif ($customer->balance < 0)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 font-bold text-[#16856B]">
                                        {{ number_format(abs($customer->balance), 2) }}
                                        <span class="text-[10px] font-semibold">{{ $isSupplier ? 'مدين' : 'دائن' }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1.5 font-semibold text-slate-500">0.00</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route($party['statementRoute'], [$party['statementKey'] => $customer->id]) }}"
                                        title="كشف الحساب" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                        <i data-lucide="file-text" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    @if ($archiveMode)
                                        <form method="POST" action="{{ route($party['restoreRoute'], $customer->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="استعادة {{ $party['singular'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[#16856B] transition hover:bg-emerald-50">
                                                <i data-lucide="archive-restore" class="h-[17px] w-[17px]"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route($party['forceDestroyRoute'], $customer->id) }}" data-confirm="حذف نهائي لـ{{ $party['singular'] }} وحسابه من شجرة الحسابات؟ لا يمكن التراجع عن هذا الإجراء." data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="حذف نهائي" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50 hover:text-red-700">
                                                <i data-lucide="trash-2" class="h-[17px] w-[17px]"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button"
                                            data-open-party-edit-modal
                                            data-action="{{ route($party['updateRoute'], $customer) }}"
                                            data-name="{{ e($customer->name) }}"
                                            data-phone="{{ e($customer->phone) }}"
                                            data-email="{{ e($customer->email) }}"
                                            data-commercial-register="{{ e($customer->commercial_register) }}"
                                            data-tax-number="{{ e($customer->tax_number) }}"
                                            data-address="{{ e($customer->address) }}"
                                            data-address-country="{{ e($customer->{($isSupplier ? '' : 'address_').'country'}) }}"
                                            data-address-city="{{ e($customer->{($isSupplier ? '' : 'address_').'city'}) }}"
                                            data-address-district="{{ e($customer->{($isSupplier ? '' : 'address_').'district'}) }}"
                                            data-address-street="{{ e($customer->{($isSupplier ? '' : 'address_').'street'}) }}"
                                            data-address-building-no="{{ e($customer->{($isSupplier ? '' : 'address_').'building_no'}) }}"
                                            data-address-additional-no="{{ e($customer->{($isSupplier ? '' : 'address_').'additional_no'}) }}"
                                            data-address-postal-code="{{ e($customer->{($isSupplier ? '' : 'address_').'postal_code'}) }}"
                                            data-address-short-address="{{ $isSupplier ? e($customer->short_address) : '' }}"
                                            data-notes="{{ e($customer->notes) }}"
                                            title="تعديل {{ $party['singular'] }}"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                            <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                        </button>
                                        <form method="POST" action="{{ route($party['destroyRoute'], $customer) }}" data-confirm="هل تريد أرشفة {{ $party['singular'] }}؟" data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="أرشفة {{ $party['singular'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                                <i data-lucide="archive" class="h-[17px] w-[17px]"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="{{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? 'search-x' : 'users-round' }}" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">
                                    {{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? 'لا توجد نتائج مطابقة' : "لا يوجد {$party['pluralBare']} بعد" }}
                                </h3>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? "جرّب تغيير {$party['plural']} المحددين أو إعادة تعيين الفلاتر." : "ابدأ بإضافة أول {$party['singularBare']} إلى النظام." }}
                                </p>
                                @if ($hasCustomerFilter || $search !== '' || $balanceFilter !== 'all')
                                    <a href="{{ route($party['indexRoute']) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-[#7F1D2D] hover:underline">
                                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                        إعادة تعيين الفلاتر
                                    </a>
                                @else
                                    <button type="button" data-open-customer-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة {{ $party['singularBare'] }} جديد</button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @else
            <div class="bg-slate-50/60 p-4 sm:p-5" data-view-mode="cards">
                @if ($customers->isNotEmpty())
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($customers as $customer)
                            <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-[#A8B0BB]/50 hover:shadow-[0_12px_28px_rgba(15,23,42,.08)]">
                                <div class="flex items-start justify-between border-b border-slate-100 p-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-base font-extrabold text-[#D1D6DD] shadow-sm">
                                            {{ mb_substr($customer->name, 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate font-extrabold text-slate-800">{{ $customer->name }}</h3>
                                            <p class="mt-1 flex items-center gap-1.5 text-[11px] text-slate-400">
                                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-slate-600">#{{ $customer->number }}</span>
                                                <span>ID: {{ $customer->id }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    @if ($customer->balance > 0)
                                        <span class="shrink-0 rounded-lg bg-red-50 px-2 py-1 text-xs font-bold text-[#7F1D2D]">{{ number_format($customer->balance, 2) }} {{ $isSupplier ? 'مستحق له' : 'مدين' }}</span>
                                    @elseif ($customer->balance < 0)
                                        <span class="shrink-0 rounded-lg bg-emerald-50 px-2 py-1 text-xs font-bold text-[#16856B]">{{ number_format(abs($customer->balance), 2) }} {{ $isSupplier ? 'مدين' : 'دائن' }}</span>
                                    @else
                                        <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-500">0.00</span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 gap-3 p-4 text-xs sm:grid-cols-2">
                                    <div class="flex min-w-0 items-center gap-2 text-slate-600">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400">
                                            <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                                        </span>
                                        <span class="truncate" dir="ltr">{{ $customer->phone ?: 'غير مسجل' }}</span>
                                    </div>
                                    <div class="flex min-w-0 items-center gap-2 text-slate-600">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400">
                                            <i data-lucide="mail" class="h-3.5 w-3.5"></i>
                                        </span>
                                        <span class="truncate" dir="ltr">{{ $customer->email ?: 'غير مسجل' }}</span>
                                    </div>
                                    <div class="flex min-w-0 items-center gap-2 text-slate-600">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400">
                                            <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                                        </span>
                                        <span class="truncate">{{ $customer->address }}</span>
                                    </div>
                                    <div class="flex min-w-0 items-center gap-2 text-slate-600">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-400">
                                            <i data-lucide="badge-percent" class="h-3.5 w-3.5"></i>
                                        </span>
                                        <span class="truncate font-mono">{{ $customer->tax_number }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
                                    <a href="{{ route($party['statementRoute'], [$party['statementKey'] => $customer->id]) }}"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-sky-200 hover:text-sky-700">
                                        <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                                        كشف الحساب
                                    </a>
                                    @if ($archiveMode)
                                        <form method="POST" action="{{ route($party['restoreRoute'], $customer->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="استعادة {{ $party['singular'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-emerald-200 bg-white text-[#16856B] transition hover:bg-emerald-50">
                                                <i data-lucide="archive-restore" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route($party['forceDestroyRoute'], $customer->id) }}" data-confirm="حذف نهائي لـ{{ $party['singular'] }} وحسابه من شجرة الحسابات؟ لا يمكن التراجع عن هذا الإجراء." data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="حذف نهائي" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 bg-white text-red-500 transition hover:bg-red-50 hover:text-red-700">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button"
                                            data-open-party-edit-modal
                                            data-action="{{ route($party['updateRoute'], $customer) }}"
                                            data-name="{{ e($customer->name) }}"
                                            data-phone="{{ e($customer->phone) }}"
                                            data-email="{{ e($customer->email) }}"
                                            data-commercial-register="{{ e($customer->commercial_register) }}"
                                            data-tax-number="{{ e($customer->tax_number) }}"
                                            data-address="{{ e($customer->address) }}"
                                            data-address-country="{{ e($customer->{($isSupplier ? '' : 'address_').'country'}) }}"
                                            data-address-city="{{ e($customer->{($isSupplier ? '' : 'address_').'city'}) }}"
                                            data-address-district="{{ e($customer->{($isSupplier ? '' : 'address_').'district'}) }}"
                                            data-address-street="{{ e($customer->{($isSupplier ? '' : 'address_').'street'}) }}"
                                            data-address-building-no="{{ e($customer->{($isSupplier ? '' : 'address_').'building_no'}) }}"
                                            data-address-additional-no="{{ e($customer->{($isSupplier ? '' : 'address_').'additional_no'}) }}"
                                            data-address-postal-code="{{ e($customer->{($isSupplier ? '' : 'address_').'postal_code'}) }}"
                                            data-address-short-address="{{ $isSupplier ? e($customer->short_address) : '' }}"
                                            data-notes="{{ e($customer->notes) }}"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-[#A8B0BB]/50 hover:text-[#7F1D2D]"
                                            title="تعديل {{ $party['singular'] }}">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </button>
                                        <form method="POST" action="{{ route($party['destroyRoute'], $customer) }}" data-confirm="هل تريد أرشفة {{ $party['singular'] }}؟" data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="أرشفة {{ $party['singular'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                                                <i data-lucide="archive" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm">
                            <i data-lucide="{{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? 'search-x' : 'users-round' }}" class="h-7 w-7"></i>
                        </span>
                        <h3 class="mt-4 font-bold text-slate-700">{{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? 'لا توجد نتائج مطابقة' : "لا يوجد {$party['pluralBare']} بعد" }}</h3>
                        <p class="mt-1 text-xs text-slate-400">{{ $hasCustomerFilter || $search !== '' || $balanceFilter !== 'all' ? "جرّب تغيير {$party['plural']} المحددين أو إعادة تعيين الفلاتر." : "ابدأ بإضافة أول {$party['singularBare']} إلى النظام." }}</p>
                    </div>
                @endif
            </div>
        @endif

        @if ($customers->hasPages())
            <div class="border-t border-slate-100 bg-white px-4 py-4 sm:px-5">
                {{ $customers->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>

<dialog id="customerCreateModal" class="customer-dialog m-auto w-[calc(100%-2rem)] {{ $isSupplier ? 'max-w-5xl' : 'max-w-2xl' }} overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any()) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="{{ $isSupplier ? 'truck' : 'user-plus' }}" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة {{ $party['singularBare'] }} جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل بيانات {{ $party['singular'] }} الأساسية لإضافته إلى النظام</p>
            </div>
        </div>
        <button type="button" data-close-customer-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route($party['storeRoute']) }}" class="max-h-[calc(100vh-9rem)] overflow-y-auto px-5 py-5 sm:px-6">
        @csrf
        @include($party['formPartial'], ['isModal' => true, 'customer' => null, 'supplier' => null])
    </form>
</dialog>

<dialog id="partyEditModal" class="customer-dialog m-auto w-[calc(100%-2rem)] {{ $isSupplier ? 'max-w-5xl' : 'max-w-2xl' }} overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل {{ $party['singular'] }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">عدّل بيانات {{ $party['singular'] }} بدون مغادرة الصفحة الحالية</p>
            </div>
        </div>
        <button type="button" data-close-party-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="#" data-party-edit-form class="max-h-[calc(100vh-9rem)] overflow-y-auto px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        @php
            $editFieldClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
            $editWide = $isSupplier ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2';
        @endphp
        <div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 {{ $isSupplier ? 'lg:grid-cols-4' : '' }}">
            <div class="{{ $editWide }}">
                <label for="edit_party_name" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    اسم {{ $party['singular'] }} <span class="text-red-500">*</span>
                </label>
                <input id="edit_party_name" type="text" name="name" required data-party-edit-field="name"
                    class="{{ $editFieldClass }}">
            </div>

            <div>
                <label for="edit_party_phone" class="mb-1.5 block text-sm font-semibold text-slate-700">
                    رقم الجوال @unless($isSupplier) <span class="text-red-500">*</span> @endunless
                </label>
                <div class="relative">
                    <i data-lucide="phone" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="edit_party_phone" type="text" name="phone" data-party-edit-field="phone"
                        @required(! $isSupplier) inputmode="tel" dir="ltr" class="{{ $editFieldClass }} pe-10">
                </div>
            </div>

            <div>
                <label for="edit_party_email" class="mb-1.5 block text-sm font-semibold text-slate-700">البريد الإلكتروني</label>
                <div class="relative">
                    <i data-lucide="mail" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input id="edit_party_email" type="email" name="email" data-party-edit-field="email"
                        dir="ltr" class="{{ $editFieldClass }} pe-10">
                </div>
            </div>

            <div>
                <label for="edit_party_commercial_register" class="mb-1.5 block text-sm font-semibold text-slate-700">السجل التجاري</label>
                <input id="edit_party_commercial_register" type="text" name="commercial_register"
                    data-party-edit-field="commercialRegister" inputmode="numeric" class="{{ $editFieldClass }}">
            </div>

            <div>
                <label for="edit_party_tax_number" class="mb-1.5 block text-sm font-semibold text-slate-700">الرقم الضريبي</label>
                <input id="edit_party_tax_number" type="text" name="tax_number"
                    data-party-edit-field="taxNumber" inputmode="numeric" class="{{ $editFieldClass }}">
            </div>

            @if ($isSupplier)
            <div class="{{ $editWide }}">
                <div class="mt-1 flex items-center gap-2 border-t border-slate-100 pt-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="map-pin" class="h-4 w-4"></i></span>
                    <p class="text-sm font-bold text-slate-700">العنوان الوطني</p>
                    <span class="text-[11px] text-slate-400">— اختياري، ويظهر في المستندات والفواتير</span>
                </div>
                <p class="mt-2 hidden rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800" data-party-edit-legacy></p>
            </div>
            @foreach ([
                ['country', 'addressCountry', 'الدولة', false], ['city', 'addressCity', 'المدينة', false],
                ['district', 'addressDistrict', 'الحي', false], ['street', 'addressStreet', 'الشارع', false],
                ['building_no', 'addressBuildingNo', 'رقم المبنى', true], ['additional_no', 'addressAdditionalNo', 'الرقم الإضافي', true],
                ['postal_code', 'addressPostalCode', 'الرمز البريدي', true], ['short_address', 'addressShortAddress', 'العنوان المختصر', true],
            ] as [$supField, $supKey, $supLabel, $supLtr])
            <div>
                <label for="edit_party_{{ $supField }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $supLabel }}</label>
                <input id="edit_party_{{ $supField }}" type="text" name="{{ $supField }}" data-party-edit-field="{{ $supKey }}"
                    @if ($supLtr) dir="ltr" @endif @if (in_array($supField, ['building_no', 'additional_no', 'postal_code'], true)) inputmode="numeric" @endif
                    class="{{ $editFieldClass }}">
            </div>
            @endforeach
            @else
            <div class="sm:col-span-2">
                <p class="text-sm font-semibold text-slate-700">العنوان</p>
                <p class="mt-1 hidden rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800" data-party-edit-legacy></p>
            </div>
            <div>
                <label for="edit_party_address_country" class="mb-1.5 block text-sm font-semibold text-slate-700">الدولة</label>
                <input id="edit_party_address_country" type="text" name="address_country" data-party-edit-field="addressCountry" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_city" class="mb-1.5 block text-sm font-semibold text-slate-700">المدينة</label>
                <input id="edit_party_address_city" type="text" name="address_city" data-party-edit-field="addressCity" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_district" class="mb-1.5 block text-sm font-semibold text-slate-700">الحي</label>
                <input id="edit_party_address_district" type="text" name="address_district" data-party-edit-field="addressDistrict" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_street" class="mb-1.5 block text-sm font-semibold text-slate-700">الشارع</label>
                <input id="edit_party_address_street" type="text" name="address_street" data-party-edit-field="addressStreet" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_building_no" class="mb-1.5 block text-sm font-semibold text-slate-700">رقم المبنى</label>
                <input id="edit_party_address_building_no" type="text" name="address_building_no" data-party-edit-field="addressBuildingNo" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_additional_no" class="mb-1.5 block text-sm font-semibold text-slate-700">الرقم الإضافي</label>
                <input id="edit_party_address_additional_no" type="text" name="address_additional_no" data-party-edit-field="addressAdditionalNo" class="{{ $editFieldClass }}">
            </div>
            <div>
                <label for="edit_party_address_postal_code" class="mb-1.5 block text-sm font-semibold text-slate-700">الرمز البريدي</label>
                <input id="edit_party_address_postal_code" type="text" name="address_postal_code" data-party-edit-field="addressPostalCode" class="{{ $editFieldClass }}">
            </div>
            @endif

            <div class="{{ $editWide }}">
                <label for="edit_party_notes" class="mb-1.5 block text-sm font-semibold text-slate-700">ملاحظات</label>
                <textarea id="edit_party_notes" name="notes" rows="3" data-party-edit-field="notes"
                    class="{{ $editFieldClass }} resize-none"></textarea>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <button type="button" data-close-party-edit-modal
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(127,29,45,.24)] focus:outline-none focus:ring-4 focus:ring-[#A8B0BB]/20">
                <i data-lucide="check" class="h-4 w-4"></i>
                حفظ التعديلات
            </button>
        </div>
    </form>
</dialog>

<dialog id="partyImportModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-xl overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">استيراد {{ $party['plural'] }} من Excel</h2>
                <p class="mt-0.5 text-xs text-slate-400">ارفع ملفًا من نظامك السابق وسيتم إنشاء {{ $party['plural'] }} دفعة واحدة.</p>
            </div>
        </div>
        <button type="button" data-close-party-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route($party['importUploadRoute']) }}" enctype="multipart/form-data" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf

        <div class="rounded-2xl border border-[#A8B0BB]/25 bg-[#A8B0BB]/[0.08] p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-[#7F1D2D]">ابدأ بالقالب الجاهز</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">القالب يحتوي على الأعمدة المطلوبة ويقبل رقم العميل/المورد القديم اختياريًا.</p>
                </div>
                <a href="{{ route($party['importTemplateRoute']) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-xs font-extrabold text-[#7F1D2D] shadow-sm ring-1 ring-[#A8B0BB]/25 transition hover:-translate-y-0.5 hover:bg-[#F2F4F6]">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    تحميل القالب
                </a>
            </div>
        </div>

        <label class="block">
            <span class="mb-2 block text-sm font-bold text-slate-700">ملف Excel أو CSV</span>
            <span class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center transition hover:border-[#A8B0BB] hover:bg-[#F2F4F6]/60">
                <i data-lucide="cloud-upload" class="mb-2 h-8 w-8 text-[#7F1D2D]"></i>
                <span class="text-sm font-extrabold text-slate-700" data-excel-file-label>اختر الملف للاستيراد</span>
                <span class="mt-1 text-xs text-slate-400">xlsx, xls, csv — حتى 5MB</span>
                <input type="file" name="excel_file" accept=".xlsx,.xls,.csv,.txt" required class="sr-only" data-excel-file-input>
            </span>
        </label>

        <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500 sm:grid-cols-4">
            <span class="rounded-lg bg-slate-50 px-3 py-2">الاسم مطلوب</span>
            <span class="rounded-lg bg-slate-50 px-3 py-2">الرقم اختياري</span>
            <span class="rounded-lg bg-slate-50 px-3 py-2">الجوال اختياري</span>
            <span class="rounded-lg bg-slate-50 px-3 py-2">الرقم الضريبي اختياري</span>
            <span class="rounded-lg bg-slate-50 px-3 py-2">الرصيد الافتتاحي اختياري</span>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <button type="button" data-close-party-import-modal
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-slate-50">
                إلغاء
            </button>
            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-extrabold text-white shadow-[0_12px_28px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5 hover:bg-[#681825]">
                <i data-lucide="upload" class="h-4 w-4"></i>
                استيراد الآن
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('customerFiltersForm');
        var input = document.getElementById('customer_search');
        var dropdown = document.getElementById('customerSearchResults');
        var resultsBox = dropdown ? dropdown.querySelector('[data-customer-results]') : null;
        var inputsBox = document.getElementById('selectedCustomerInputs');
        var selectedInputName = @json($party['selectedInput'].'[]');
        var partySingular = @json($party['singular']);
        var partyPlural = @json($party['plural']);

        if (!form || !input || !dropdown || !resultsBox || !inputsBox) return;

        var searchTimer;
        var requestController;
        var selectedIds = new Set(
            Array.from(inputsBox.querySelectorAll('input[name="' + selectedInputName + '"]')).map(function (field) {
                return String(field.value);
            })
        );

        function setDropdownOpen(isOpen) {
            dropdown.classList.toggle('hidden', !isOpen);
            input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function statusMessage(message, className) {
            resultsBox.replaceChildren();
            var element = document.createElement('div');
            element.className = className || 'px-3 py-4 text-center text-xs text-slate-400';
            element.textContent = message;
            resultsBox.appendChild(element);
            setDropdownOpen(true);
        }

        function selectCustomer(customer) {
            var id = String(customer.id);
            if (selectedIds.has(id)) return;

            selectedIds.add(id);
            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = selectedInputName;
            field.value = id;
            inputsBox.appendChild(field);

            input.value = '';
            input.disabled = true;
            statusMessage('جارٍ تحديث قائمة ' + partyPlural + '...', 'px-3 py-4 text-center text-xs font-semibold text-[#7F1D2D]');
            form.requestSubmit();
        }

        function renderResults(customers) {
            resultsBox.replaceChildren();

            if (!customers.length) {
                statusMessage('لا يوجد ' + partySingular + ' مطابق لرقم ID أو الاسم المدخل.');
                return;
            }

            customers.forEach(function (customer) {
                var isSelected = selectedIds.has(String(customer.id));
                var option = document.createElement('button');
                option.type = 'button';
                option.role = 'option';
                option.disabled = isSelected;
                option.className = 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-right transition ' +
                    (isSelected ? 'cursor-default bg-slate-50 opacity-55' : 'hover:bg-[#7F1D2D]/[0.055]');

                var avatar = document.createElement('span');
                avatar.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D] text-xs font-extrabold text-[#A8B0BB]';
                avatar.textContent = customer.name.charAt(0);

                var details = document.createElement('span');
                details.className = 'min-w-0 flex-1';

                var name = document.createElement('span');
                name.className = 'block truncate text-sm font-bold text-slate-700';
                name.textContent = customer.name;

                var identifiers = document.createElement('span');
                identifiers.className = 'mt-0.5 flex items-center gap-2 text-[10px] text-slate-400';
                identifiers.textContent = 'ID: ' + customer.id + '  •  رقم ' + partySingular + ': ' + customer.number;

                var state = document.createElement('span');
                state.className = isSelected
                    ? 'shrink-0 text-[10px] font-bold text-[#16856B]'
                    : 'shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500';
                state.textContent = isSelected ? 'محدد' : 'اختيار';

                details.append(name, identifiers);
                option.append(avatar, details, state);
                option.addEventListener('click', function () {
                    selectCustomer(customer);
                });
                resultsBox.appendChild(option);
            });

            setDropdownOpen(true);
        }

        input.addEventListener('input', function () {
            var term = input.value.trim();
            window.clearTimeout(searchTimer);

            if (requestController) requestController.abort();
            if (!term) {
                setDropdownOpen(false);
                resultsBox.replaceChildren();
                return;
            }

            statusMessage('جارٍ البحث...');
            searchTimer = window.setTimeout(function () {
                requestController = new AbortController();
                var url = new URL(input.dataset.customerSearchUrl, window.location.origin);
                url.searchParams.set('q', term);

                fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: requestController.signal,
                })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Search failed');
                        return response.json();
                    })
                    .then(renderResults)
                    .catch(function (error) {
                        if (error.name !== 'AbortError') {
                            statusMessage('تعذر تحميل النتائج، حاول مرة أخرى.');
                        }
                    });
            }, 250);
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setDropdownOpen(false);
            if (event.key === 'Enter') {
                event.preventDefault();
                var firstOption = resultsBox.querySelector('button:not(:disabled)');
                if (firstOption && !dropdown.classList.contains('hidden')) {
                    firstOption.click();
                }
            }
        });

        document.querySelectorAll('[data-remove-customer]').forEach(function (button) {
            button.addEventListener('click', function () {
                var id = String(button.dataset.removeCustomer);
                var field = Array.from(inputsBox.querySelectorAll('input[name="' + selectedInputName + '"]')).find(function (item) {
                    return String(item.value) === id;
                });
                if (field) field.remove();
                button.disabled = true;
                form.requestSubmit();
            });
        });

        document.addEventListener('click', function (event) {
            if (!dropdown.contains(event.target) && event.target !== input) {
                setDropdownOpen(false);
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('partyEditModal');
        if (!modal) return;

        var form = modal.querySelector('[data-party-edit-form]');
        var fields = {};

        modal.querySelectorAll('[data-party-edit-field]').forEach(function (field) {
            fields[field.dataset.partyEditField] = field;
        });

        function setField(name, value) {
            if (fields[name]) fields[name].value = value || '';
        }

        function openModal(button) {
            form.action = button.dataset.action;
            setField('name', button.dataset.name);
            setField('phone', button.dataset.phone);
            setField('email', button.dataset.email);
            setField('commercialRegister', button.dataset.commercialRegister);
            setField('taxNumber', button.dataset.taxNumber);
            setField('address', button.dataset.address);
            ['addressCountry', 'addressCity', 'addressDistrict', 'addressStreet', 'addressBuildingNo', 'addressAdditionalNo', 'addressPostalCode', 'addressShortAddress'].forEach(function (key) {
                setField(key, button.dataset[key]);
            });
            var legacy = modal.querySelector('[data-party-edit-legacy]');
            if (legacy) {
                var hasParts = ['addressCountry', 'addressCity', 'addressDistrict', 'addressStreet', 'addressBuildingNo', 'addressAdditionalNo', 'addressPostalCode', 'addressShortAddress'].some(function (key) { return button.dataset[key]; });
                var show = !hasParts && button.dataset.address;
                legacy.textContent = show ? 'العنوان السابق: ' + button.dataset.address + ' — أدخل العنوان المفصّل ليحلّ محله.' : '';
                legacy.classList.toggle('hidden', !show);
            }
            setField('notes', button.dataset.notes);

            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
            if (fields.name) fields.name.focus();
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-party-edit-modal]').forEach(function (button) {
            button.addEventListener('click', function () {
                openModal(button);
            });
        });

        document.querySelectorAll('[data-close-party-edit-modal]').forEach(function (button) {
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
    });

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('customerCreateModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-customer-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-customer-modal]').forEach(function (button) {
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

        if (modal.hasAttribute('data-open-on-load')) openModal();
    });

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('partyImportModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-party-import-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-party-import-modal]').forEach(function (button) {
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
    });
</script>
@endsection
