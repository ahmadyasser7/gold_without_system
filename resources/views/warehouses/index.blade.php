@extends('layouts.app')

@section('title', 'المستودعات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "warehouses-hero", "title": "صفحة المستودعات", "description": "أدر مستودعاتك وتابع عدد القطع المسجّلة بكل واحد. اضغط \"إضافة مستودع جديد\" لفتح نافذة الإضافة وتحديد حساباته المحاسبية."},
    {"id": "warehouses-stats", "title": "ملخص المستودعات", "description": "نظرة سريعة على عدد المستودعات المسجّلة، وإجمالي عدد القطع الموزّعة عليها كلها."},
    {"id": "warehouses-table", "title": "قائمة المستودعات", "description": "كل مستودع مع نوعه (عادي أو عرض/أمانة) وعدد قطعه. من عمود الإجراءات تقدر تعدّل بيانات المستودع وحساباته أو تحذفه."}
]
</script>
@endpush
@php
    $totalItems = $warehouses->sum('items_count');
    $accountOptionMapper = fn ($account) => ['id' => $account->id, 'label' => $account->code.' — '.$account->name_ar];
    $inventoryAccountOptions = $inventoryAccounts->map($accountOptionMapper)->values()->all();
    $revenueAccountOptions = $revenueAccounts->map($accountOptionMapper)->values()->all();
    $costOfSalesAccountOptions = $costOfSalesAccounts->map($accountOptionMapper)->values()->all();
    $liabilityAccountOptions = $liabilityAccounts->map($accountOptionMapper)->values()->all();
    $depositAccountOptions = $depositAccounts->map($accountOptionMapper)->values()->all();
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="warehouses-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="warehouse" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">المستودعات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أدر مستودعاتك وتابع عدد القطع المسجّلة بكل واحد منها.</p>
            </div>

            <button type="button" data-open-warehouse-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة مستودع جديد
            </button>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-onboarding-id="warehouses-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="warehouse" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد المستودعات</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($warehouses->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="boxes" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي القطع بالمخزون</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#7F1D2D]">{{ number_format($totalItems) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="warehouses-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة المستودعات</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($warehouses->isNotEmpty())
                    {{ $warehouses->count() }} مستودع مسجّل
                @else
                    لا توجد نتائج للعرض
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الاسم</th>
                        <th class="px-5 py-3.5">النوع</th>
                        <th class="px-5 py-3.5">عدد القطع</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($warehouses as $warehouse)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="warehouse" class="h-[18px] w-[18px]"></i>
                                    </span>
                                    <p class="font-bold text-slate-800">{{ $warehouse->name }}</p>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($warehouse->type === 'offer')
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#A8B0BB]/10 px-2.5 py-1.5 text-xs font-bold text-[#7F1D2D]">
                                        <i data-lucide="handshake" class="h-3.5 w-3.5"></i>
                                        عرض / أمانة
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-600">
                                        <i data-lucide="warehouse" class="h-3.5 w-3.5 text-slate-400"></i>
                                        عادي
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-bold text-slate-600">
                                    <i data-lucide="boxes" class="h-3.5 w-3.5 text-slate-400"></i>
                                    {{ number_format($warehouse->items_count) }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('warehouses.index', ['edit' => $warehouse->id]) }}"
                                        title="تعديل المستودع" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <form method="POST" action="{{ route('warehouses.destroy', $warehouse) }}" data-confirm="هل تريد حذف هذا المستودع؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف المستودع"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                            <i data-lucide="archive" class="h-[17px] w-[17px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="warehouse" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد مستودعات بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول مستودع لتنظيم مخزونك.</p>
                                <button type="button" data-open-warehouse-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة مستودع جديد</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="warehouseCreateModal" class="warehouse-dialog m-auto max-h-[88vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any()) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="warehouse" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة مستودع جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل اسم المستودع لإضافته إلى النظام</p>
            </div>
        </div>
        <button type="button" data-close-warehouse-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('warehouses.store') }}" class="px-5 py-5 sm:px-6">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المستودع</label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('name')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">رمز المستودع</label>
                <input type="text" name="code" value="{{ old('code') }}" required maxlength="10" placeholder="مثال: 01"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('code')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @php $createType = old('type', 'inventory'); @endphp
        <label class="mb-1.5 mt-4 block text-xs font-semibold text-slate-600">نوع المستودع</label>
        <div class="grid grid-cols-2 gap-2" data-wh-type-group>
            <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm font-bold transition {{ $createType === 'inventory' ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                <input type="radio" name="type" value="inventory" class="hidden" data-wh-type-radio @checked($createType === 'inventory')>
                <i data-lucide="warehouse" class="h-4 w-4"></i> عادي
            </label>
            <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm font-bold transition {{ $createType === 'offer' ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                <input type="radio" name="type" value="offer" class="hidden" data-wh-type-radio @checked($createType === 'offer')>
                <i data-lucide="handshake" class="h-4 w-4"></i> عرض / أمانة
            </label>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" data-wh-type-fields="inventory">
            <x-search-select name="inventory_account_id" label="حساب المخزون"
                :selected="old('inventory_account_id')" :options="$inventoryAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="revenue_account_id" label="حساب الإيرادات"
                :selected="old('revenue_account_id')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="cost_of_sales_account_id" label="حساب تكلفة المبيعات"
                :selected="old('cost_of_sales_account_id')" :options="$costOfSalesAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="manufacturing_revenue_account_id" label="حساب إيراد المصنعية"
                :selected="old('manufacturing_revenue_account_id')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" data-wh-type-fields="offer" hidden>
            <x-search-select name="offer_holding_account_id" label="حساب مخزن سجل الأمانات (الحيازة)"
                :selected="old('offer_holding_account_id')" :options="$inventoryAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_cost_account_id" label="حساب تكلفة بيع الأمانات"
                :selected="old('offer_cost_account_id')" :options="$costOfSalesAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_revenue_account_id" label="حساب إيراد مبيعات الأمانات"
                :selected="old('offer_revenue_account_id')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_liability_customer_account_id" label="حساب سندات الأمانات — مصدرها عميل"
                :selected="old('offer_liability_customer_account_id')" :options="$liabilityAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_liability_supplier_account_id" label="حساب سندات الأمانات — مصدرها مورد"
                :selected="old('offer_liability_supplier_account_id')" :options="$liabilityAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        </div>

        <div class="mt-4">
            <x-search-select name="deposit_account_id" label="حساب العربون المُرحّل"
                :selected="old('deposit_account_id')" :options="$depositAccountOptions"
                placeholder="— الحساب الافتراضي —" searchPlaceholder="ابحث بالاسم أو الكود..." />
            <p class="mt-1.5 text-[11px] font-semibold leading-5 text-slate-400">
                يترحّل عليه عربون حجوزات قطع هذا المستودع. لو تُرك فاضي يُستخدم حساب «عربون مبيعات مؤقت» الافتراضي.
            </p>
        </div>

        <div class="mt-5 flex items-center gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-warehouse-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="warehouseEditModal" class="warehouse-dialog m-auto max-h-[88vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($editingWarehouse) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل: {{ $editingWarehouse->name ?? '' }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">حدّث بيانات المستودع وحساباته</p>
            </div>
        </div>
        <button type="button" data-close-warehouse-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ $editingWarehouse ? route('warehouses.update', $editingWarehouse) : '#' }}" class="px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المستودع</label>
                <input type="text" name="name" value="{{ old('name', $editingWarehouse->name ?? '') }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('name')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">رمز المستودع</label>
                <input type="text" name="code" value="{{ old('code', $editingWarehouse->code ?? '') }}" required maxlength="10" placeholder="مثال: 01"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('code')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @php $editType = old('type', $editingWarehouse->type ?? 'inventory'); @endphp
        <label class="mb-1.5 mt-4 block text-xs font-semibold text-slate-600">نوع المستودع</label>
        <div class="grid grid-cols-2 gap-2" data-wh-type-group>
            <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm font-bold transition {{ $editType === 'inventory' ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                <input type="radio" name="type" value="inventory" class="hidden" data-wh-type-radio @checked($editType === 'inventory')>
                <i data-lucide="warehouse" class="h-4 w-4"></i> عادي
            </label>
            <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-3 py-2.5 text-sm font-bold transition {{ $editType === 'offer' ? 'border-[#A8B0BB] bg-[#A8B0BB]/10 text-[#7F1D2D]' : 'border-slate-200 text-slate-500 hover:bg-slate-50' }}">
                <input type="radio" name="type" value="offer" class="hidden" data-wh-type-radio @checked($editType === 'offer')>
                <i data-lucide="handshake" class="h-4 w-4"></i> عرض / أمانة
            </label>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" data-wh-type-fields="inventory" @if($editType !== 'inventory') hidden @endif>
            <x-search-select name="inventory_account_id" label="حساب المخزون"
                :selected="old('inventory_account_id', $editingWarehouse->inventory_account_id ?? '')" :options="$inventoryAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="revenue_account_id" label="حساب الإيرادات"
                :selected="old('revenue_account_id', $editingWarehouse->revenue_account_id ?? '')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="cost_of_sales_account_id" label="حساب تكلفة المبيعات"
                :selected="old('cost_of_sales_account_id', $editingWarehouse->cost_of_sales_account_id ?? '')" :options="$costOfSalesAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="manufacturing_revenue_account_id" label="حساب إيراد المصنعية"
                :selected="old('manufacturing_revenue_account_id', $editingWarehouse->manufacturing_revenue_account_id ?? '')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" data-wh-type-fields="offer" @if($editType !== 'offer') hidden @endif>
            <x-search-select name="offer_holding_account_id" label="حساب مخزن سجل الأمانات (الحيازة)"
                :selected="old('offer_holding_account_id', $editingWarehouse->offer_holding_account_id ?? '')" :options="$inventoryAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_cost_account_id" label="حساب تكلفة بيع الأمانات"
                :selected="old('offer_cost_account_id', $editingWarehouse->offer_cost_account_id ?? '')" :options="$costOfSalesAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_revenue_account_id" label="حساب إيراد مبيعات الأمانات"
                :selected="old('offer_revenue_account_id', $editingWarehouse->offer_revenue_account_id ?? '')" :options="$revenueAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_liability_customer_account_id" label="حساب سندات الأمانات — مصدرها عميل"
                :selected="old('offer_liability_customer_account_id', $editingWarehouse->offer_liability_customer_account_id ?? '')" :options="$liabilityAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />

            <x-search-select name="offer_liability_supplier_account_id" label="حساب سندات الأمانات — مصدرها مورد"
                :selected="old('offer_liability_supplier_account_id', $editingWarehouse->offer_liability_supplier_account_id ?? '')" :options="$liabilityAccountOptions"
                placeholder="— بدون —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        </div>

        <div class="mt-4">
            <x-search-select name="deposit_account_id" label="حساب العربون المُرحّل"
                :selected="old('deposit_account_id', $editingWarehouse->deposit_account_id ?? '')" :options="$depositAccountOptions"
                placeholder="— الحساب الافتراضي —" searchPlaceholder="ابحث بالاسم أو الكود..." />
            <p class="mt-1.5 text-[11px] font-semibold leading-5 text-slate-400">
                يترحّل عليه عربون حجوزات قطع هذا المستودع. لو تُرك فاضي يُستخدم حساب «عربون مبيعات مؤقت» الافتراضي.
            </p>
        </div>

        <div class="mt-5 flex items-center gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ التعديلات
            </button>
            <button type="button" data-close-warehouse-edit-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function wireDialog(modalId, openSelector, closeSelector, opts) {
            var modal = document.getElementById(modalId);
            if (!modal) return;

            function openModal() {
                if (!modal.open) modal.showModal();
                document.body.classList.add('overflow-hidden');
            }

            function closeModal() {
                modal.close();
                document.body.classList.remove('overflow-hidden');
                if (opts && opts.clearEditParam) {
                    var url = new URL(window.location.href);
                    url.searchParams.delete('edit');
                    window.history.replaceState({}, '', url);
                }
            }

            document.querySelectorAll(openSelector).forEach(function (button) {
                button.addEventListener('click', openModal);
            });

            document.querySelectorAll(closeSelector).forEach(function (button) {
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
        }

        wireDialog('warehouseCreateModal', '[data-open-warehouse-modal]', '[data-close-warehouse-modal]');
        wireDialog('warehouseEditModal', '[data-open-warehouse-edit-modal]', '[data-close-warehouse-edit-modal]', { clearEditParam: true });

        document.querySelectorAll('[data-wh-type-group]').forEach(function (group) {
            var form = group.closest('form');
            if (!form) return;

            function applyType(type) {
                form.querySelectorAll('[data-wh-type-fields]').forEach(function (fieldset) {
                    fieldset.hidden = fieldset.dataset.whTypeFields !== type;
                });
                group.querySelectorAll('label').forEach(function (label) {
                    var radio = label.querySelector('[data-wh-type-radio]');
                    var active = radio && radio.value === type;
                    label.classList.toggle('border-[#A8B0BB]', active);
                    label.classList.toggle('bg-[#A8B0BB]/10', active);
                    label.classList.toggle('text-[#7F1D2D]', active);
                    label.classList.toggle('border-slate-200', !active);
                    label.classList.toggle('text-slate-500', !active);
                });
            }

            group.querySelectorAll('[data-wh-type-radio]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (radio.checked) applyType(radio.value);
                });
            });
        });
    });
</script>
@endsection
