@extends('layouts.app')

@section('title', 'شجرة الحسابات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "coa-hero", "title": "شجرة الحسابات", "description": "هيكل الحسابات المحاسبي المستخدم بكل القيود والتقارير المالية بالنظام. اضغط \"إضافة حساب\" لإضافة حساب جديد للشجرة."},
    {"id": "coa-stats", "title": "ملخص الحسابات", "description": "إجمالي الحسابات، حسابات المجموعة (غير قابلة للترحيل المباشر)، الحسابات القابلة للترحيل، النشطة، والحسابات المخصّصة اللي أضفتها بنفسك."},
    {"id": "coa-filters", "title": "تصفية الشجرة", "description": "ابحث بالكود أو اسم الحساب، وصفّي حسب نوع الحساب أو حالته (نشط/متوقف)."},
    {"id": "coa-tree", "title": "شجرة الحسابات", "description": "الشجرة الهرمية الكاملة للحسابات. اضغط على أي فرع لطيّه أو فتحه، أو استخدم زري \"فتح الكل\"/\"طي الكل\" أعلى الجدول."}
]
</script>
@endpush
<div class="mx-auto max-w-[1300px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="coa-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="landmark" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">شجرة الحسابات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">هيكل الحسابات المحاسبي المستخدم بكل القيود والتقارير المالية بالنظام.</p>
            </div>

            @if (! $isEmpty)
                <button type="button" data-open-account-modal
                    class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                    </span>
                    إضافة حساب
                </button>
            @endif
        </div>
    </section>

    @if (session('status'))
        <div class="flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-[#16856B]">
            <i data-lucide="check-circle" class="h-4 w-4"></i>
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            <i data-lucide="circle-alert" class="h-4 w-4"></i>
            {{ session('error') }}
        </div>
    @endif

    @if ($isEmpty)
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#7F1D2D]/[0.07] text-[#7F1D2D]">
                <i data-lucide="landmark" class="h-7 w-7"></i>
            </span>
            <h3 class="mt-4 font-bold text-slate-700">شجرة الحسابات فاضية</h3>
            <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">تقدر تبدأ بالقالب الافتراضي المُعدّ لمحل مجوهرات، ويتضمن كل الحسابات الأساسية اللي يحتاجها النظام.</p>
            <form method="POST" action="{{ route('accounting.accounts.initialize') }}" class="mt-5">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-2.5 text-sm font-bold text-[#E8EBEF] shadow-[0_8px_20px_rgba(127,29,45,.18)] transition hover:-translate-y-0.5">
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    تهيئة الشجرة الافتراضية
                </button>
            </form>
        </section>
    @else
        @php
            $rootAccounts = $childrenByParent->get(0, collect())->filter(fn ($a) => isset($visibleIds[$a->id]));
        @endphp
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[320px_1fr]">
            <aside class="space-y-5">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-onboarding-id="coa-stats">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i></span>
                        ملخص الحسابات
                    </h2>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><i data-lucide="list" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">إجمالي الحسابات</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($stats['total']) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><i data-lucide="folder-tree" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">حسابات المجموعة</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($stats['groups']) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><i data-lucide="notebook-tabs" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">حسابات قابلة للترحيل</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($stats['postable']) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#16856B]"><i data-lucide="circle-check-big" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">الحسابات النشطة</p>
                                <p class="mt-0.5 text-lg font-extrabold text-slate-800">{{ number_format($stats['active']) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.04] p-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#7F1D2D] text-[#D1D6DD]"><i data-lucide="pencil" class="h-[18px] w-[18px]"></i></span>
                            <div>
                                <p class="text-xs font-medium text-slate-500">حسابات مخصّصة</p>
                                <p class="mt-0.5 text-lg font-extrabold text-[#7F1D2D]">{{ number_format($stats['custom']) }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-onboarding-id="coa-filters">
                    <h2 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.08] text-[#7F1D2D]"><i data-lucide="list-filter" class="h-4 w-4"></i></span>
                        تصفية الشجرة
                    </h2>
                    <form method="GET" class="space-y-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-600">البحث</label>
                            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="الكود أو اسم الحساب"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                        </div>
                        <div>
                            <x-search-select name="type" label="نوع الحساب"
                                :selected="$filters['type']"
                                :options="collect(\App\Models\AccountingAccount::TYPES)->map(fn ($label, $key) => ['id' => $key, 'label' => $label])"
                                placeholder="كل أنواع الحسابات" searchPlaceholder="ابحث..." />
                        </div>
                        <div>
                            <x-search-select name="active" label="الحالة"
                                :selected="$filters['active']"
                                :options="[
                                    ['id' => '1', 'label' => 'نشط'],
                                    ['id' => '0', 'label' => 'متوقف'],
                                ]"
                                placeholder="كل الحالات" searchPlaceholder="ابحث..." />
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                                <i data-lucide="search-check" class="h-4 w-4"></i>
                                عرض النتائج
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('accounting.accounts.index') }}" title="مسح الفلاتر"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2.5 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">
                                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </section>
            </aside>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="coa-tree">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="folder-tree" class="h-4 w-4"></i></span>
                        <h2 class="text-sm font-bold text-slate-800">شجرة الحسابات</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" data-expand-all class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                            <i data-lucide="unfold-vertical" class="h-3.5 w-3.5"></i>
                            فتح الكل
                        </button>
                        <button type="button" data-collapse-all class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                            <i data-lucide="fold-vertical" class="h-3.5 w-3.5"></i>
                            طي الكل
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($rootAccounts as $account)
                        @include('accounting.accounts._tree-node', ['account' => $account, 'visibleIds' => $visibleIds, 'childrenByParent' => $childrenByParent, 'accountNetBalances' => $accountNetBalances])
                    @empty
                        <div class="p-10 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="search-x" class="h-6 w-6"></i></span>
                            <p class="mt-3 text-sm font-semibold text-slate-600">لا توجد حسابات مطابقة لخيارات البحث.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>

<dialog id="accountCreateModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && ! old('_edit_account_id')) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="plus" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة حساب جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل بيانات الحساب لإضافته لشجرة الحسابات</p>
            </div>
        </div>
        <button type="button" data-close-account-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    @php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp

    <form method="POST" action="{{ route('accounting.accounts.store') }}" class="max-h-[calc(100vh-14rem)] space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
        @csrf
        <x-search-select name="parent_id" id="parent-select" label="الحساب الأب (اختياري)"
            :selected="old('parent_id')"
            :options="$groupAccounts->map(fn ($g) => ['id' => $g->id, 'label' => $g->code.' — '.$g->name_ar])"
            placeholder="— حساب رئيسي (بدون أب) —" searchPlaceholder="ابحث بالاسم أو الكود..." />
        @error('parent_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الكود</label>
                <input type="text" name="code" id="account-code-input" value="{{ old('code') }}" required placeholder="مثال: 1105" class="{{ $field }}">
                @error('code')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
                <input type="text" name="name_ar" value="{{ old('name_ar') }}" required class="{{ $field }}">
                @error('name_ar')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div id="type-field">
            <x-search-select name="account_type" label="نوع الحساب"
                :selected="old('account_type')"
                :options="collect(\App\Models\AccountingAccount::TYPES)->map(fn ($label, $key) => ['id' => $key, 'label' => $label])->values()"
                placeholder="اختر..." searchPlaceholder="ابحث..." />
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاتجاه الطبيعي</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D] has-[:checked]:text-[#CDD3DA]">
                    <input type="radio" name="normal_balance" value="debit" class="hidden" @checked(old('normal_balance', 'debit') === 'debit')>
                    مدين
                </label>
                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 transition has-[:checked]:border-[#7F1D2D] has-[:checked]:bg-[#7F1D2D] has-[:checked]:text-[#CDD3DA]">
                    <input type="radio" name="normal_balance" value="credit" class="hidden" @checked(old('normal_balance') === 'credit')>
                    دائن
                </label>
            </div>
        </div>

        <div class="flex flex-col gap-2 rounded-xl bg-slate-50 p-3.5">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_group" id="is-group" value="1" class="rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" @checked(old('is_group'))>
                حساب "مجموعة" (لا يقبل ترحيل مباشر)
            </label>
            <label id="manual-wrap" class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="allow_manual_entries" value="1" checked class="rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]">
                يقبل قيود يدوية
            </label>
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-account-modal class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="accountEditModal" class="customer-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && old('_edit_account_id')) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <h2 class="text-lg font-extrabold text-slate-800">تعديل حساب</h2>
        </div>
        <button type="button" data-close-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>
    @php $editingAccount = old('_edit_account_id') ? \App\Models\AccountingAccount::find(old('_edit_account_id')) : null; @endphp
    <form id="edit-form" method="POST" action="{{ $editingAccount ? route('accounting.accounts.update', $editingAccount) : '' }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_edit_account_id" id="edit-account-id" value="{{ old('_edit_account_id') }}">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
            <input type="text" name="name_ar" id="edit-name" value="{{ old('name_ar', $editingAccount->name_ar ?? '') }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name_ar')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
        </div>
        <div id="edit-system-note" class="hidden rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-700">
            حساب نظامي — الاسم بس القابل للتعديل.
        </div>
        <div id="edit-flags-wrap" class="flex flex-col gap-2 rounded-xl bg-slate-50 p-3.5">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_active" id="edit-active" value="1" class="rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" @checked(old('is_active', $editingAccount->is_active ?? true))>
                مفعّل
            </label>
            <label id="edit-manual-wrap" class="flex items-center gap-2 text-sm text-slate-600" style="display: {{ ($editingAccount->is_group ?? false) ? 'none' : 'flex' }}">
                <input type="checkbox" name="allow_manual_entries" id="edit-manual" value="1" class="rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" @checked(old('allow_manual_entries', $editingAccount->allow_manual_entries ?? true))>
                يقبل قيود يدوية
            </label>
        </div>
        <div class="flex items-center gap-2 pt-1">
            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825]">
                حفظ
            </button>
            <button type="button" data-close-edit-modal class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<script>
(function () {
    function bindDialog(modalId, openSelector, closeSelector) {
        var modal = document.getElementById(modalId);
        if (!modal) return null;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }
        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll(openSelector).forEach(function (btn) {
            btn.addEventListener('click', function () { openModal(); });
        });
        modal.querySelectorAll(closeSelector).forEach(function (btn) {
            btn.addEventListener('click', closeModal);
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

        return { open: openModal, close: closeModal };
    }

    var createModalCtl = bindDialog('accountCreateModal', '[data-open-account-modal]', '[data-close-account-modal]');
    if (createModalCtl && document.getElementById('accountCreateModal').hasAttribute('data-open-on-load')) {
        createModalCtl.open();
    }

    var editModalCtl = bindDialog('accountEditModal', null, '[data-close-edit-modal]');
    if (editModalCtl && document.getElementById('accountEditModal').hasAttribute('data-open-on-load')) {
        editModalCtl.open();
    }

    var parentSelect = document.getElementById('parent-select');
    var typeField = document.getElementById('type-field');
    var isGroup = document.getElementById('is-group');
    var manualWrap = document.getElementById('manual-wrap');
    var codeInput = document.getElementById('account-code-input');

    function syncTypeField() {
        typeField.style.display = parentSelect.value ? 'none' : 'block';
    }
    function syncManualWrap() {
        manualWrap.style.display = isGroup.checked ? 'none' : 'flex';
    }
    parentSelect.addEventListener('change', syncTypeField);
    isGroup.addEventListener('change', syncManualWrap);
    syncTypeField();
    syncManualWrap();

    // اقتراح كود الحساب تلقائيًا حسب الأب المختار — يبقى قابل للتعديل اليدوي، ولو المستخدم
    // عدّله بنفسه نتوقف عن الكتابة فوقه لما يتغيّر الأب بعدها (احترامًا لتعديله المتعمّد).
    var codeEditedManually = false;
    codeInput.addEventListener('input', function () {
        codeEditedManually = true;
    });

    parentSelect.addEventListener('change', function () {
        if (codeEditedManually) return;

        var url = new URL('{{ route('accounting.accounts.next-code') }}', window.location.origin);
        if (parentSelect.value) url.searchParams.set('parent_id', parentSelect.value);

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!codeEditedManually && data.code) codeInput.value = data.code;
            })
            .catch(function () {});
    });

    document.querySelectorAll('.edit-account-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var isSystem = btn.dataset.system === '1';
            document.getElementById('edit-form').action = '/accounting/accounts/' + btn.dataset.id;
            document.getElementById('edit-account-id').value = btn.dataset.id;
            document.getElementById('edit-name').value = btn.dataset.name;
            document.getElementById('edit-active').checked = btn.dataset.active === '1';
            document.getElementById('edit-manual').checked = btn.dataset.manual === '1';
            document.getElementById('edit-manual-wrap').style.display = btn.dataset.group === '1' ? 'none' : 'flex';
            document.getElementById('edit-system-note').classList.toggle('hidden', !isSystem);
            document.getElementById('edit-flags-wrap').classList.toggle('hidden', isSystem);
            if (editModalCtl) editModalCtl.open();
        });
    });

    document.querySelectorAll('[data-branch-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var children = button.closest('[data-node]')?.querySelector(':scope > [data-children]');
            if (!children) return;
            var collapsed = children.classList.toggle('hidden');
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            button.classList.toggle('rotate-[-90deg]', collapsed);
        });
    });

    var expandAllBtn = document.querySelector('[data-expand-all]');
    if (expandAllBtn) {
        expandAllBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-children]').forEach(function (el) { el.classList.remove('hidden'); });
            document.querySelectorAll('[data-branch-toggle]').forEach(function (btn) {
                btn.setAttribute('aria-expanded', 'true');
                btn.classList.remove('rotate-[-90deg]');
            });
        });
    }

    var collapseAllBtn = document.querySelector('[data-collapse-all]');
    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-children]').forEach(function (el) { el.classList.add('hidden'); });
            document.querySelectorAll('[data-branch-toggle]').forEach(function (btn) {
                btn.setAttribute('aria-expanded', 'false');
                btn.classList.add('rotate-[-90deg]');
            });
        });
    }
})();
</script>
@endsection
