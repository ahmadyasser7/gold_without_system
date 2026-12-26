@extends('layouts.app')

@section('title', 'الأصول الثابتة')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "assets-hero", "title": "الأصول الثابتة", "description": "سجل الأصول الثابتة (أثاث، أجهزة، معدات...) مع حساب الإهلاك وصافي القيمة تلقائيًا. اضغط \"إضافة أصل جديد\" لفتح نموذج الإضافة — يُنشئ قيدًا محاسبيًا مُرحّلاً فورًا."},
    {"id": "assets-stats", "title": "ملخص الأصول", "description": "عدد الأصول المسجّلة، إجمالي تكلفتها التاريخية، وإجمالي القيمة المتبقية (صافي القيمة الدفترية) بعد خصم الإهلاك المتراكم."},
    {"id": "assets-table", "title": "قائمة الأصول", "description": "كل أصل مع حسابه المرتبط، تاريخ شرائه، مبلغه، نسبة ومدة إهلاكه، ومجمع الإهلاك المرحّل. من هنا تقدر تعرض تفاصيل الأصل وسجل إهلاكه، تعدّله، أو تحذفه."}
]
</script>
@endpush
@php
    $accountOptions = $accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])->values()->all();
    $accumulatedDepreciationAccountOptions = $accumulatedDepreciationAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])->values()->all();
    $depreciationExpenseAccountOptions = $depreciationExpenseAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])->values()->all();
    $cashAccountOptions = $cashAccounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name])->values()->all();
    $quickParentOptions = collect($quickAccountParents)->map(fn ($parents) => $parents->map(fn ($a) => [
        'id' => $a->id,
        'label' => $a->code.' — '.$a->name_ar,
    ])->values()->all())->all();
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="assets-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="briefcase" class="h-4 w-4"></i>
                    الحسابات
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">الأصول الثابتة</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">سجل الأصول الثابتة (أثاث، أجهزة، معدات...) مع حساب الإهلاك وصافي القيمة تلقائيًا — كل أصل جديد يُرحّل قيده المحاسبي فورًا.</p>
            </div>

            <button type="button" data-open-asset-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة أصل جديد
            </button>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" data-onboarding-id="assets-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="briefcase" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد الأصول</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($summary['count']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي تكلفة الأصول</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#7F1D2D]">{{ number_format($summary['total_cost'], 2) }} ر.س</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="trending-down" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي القيمة المتبقية</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($summary['total_book_value'], 2) }} ر.س</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="assets-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة الأصول</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($assets->isNotEmpty())
                    {{ $assets->count() }} أصل مسجّل
                @else
                    لا توجد نتائج للعرض
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">اسم الأصل</th>
                        <th class="px-5 py-3.5">الحساب المرتبط</th>
                        <th class="px-5 py-3.5">تاريخ الشراء</th>
                        <th class="px-5 py-3.5">مبلغ الأصل</th>
                        <th class="px-5 py-3.5">العمر الإنتاجي</th>
                        <th class="px-5 py-3.5">نسبة الاهلاك</th>
                        <th class="px-5 py-3.5">مجمع الإهلاك المرحّل</th>
                        <th class="px-5 py-3.5">القيمة المتبقية</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($assets as $asset)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="briefcase" class="h-[18px] w-[18px]"></i>
                                    </span>
                                    <p class="font-bold text-slate-800">{{ $asset->name }}</p>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $asset->accountingAccount->name_ar }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $asset->purchase_date->format('Y-m-d') }}</td>
                            <td class="px-5 py-4 font-bold text-slate-700">{{ number_format($asset->cost, 2) }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ rtrim(rtrim(number_format($asset->useful_life_years, 2), '0'), '.') }} سنة</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ rtrim(rtrim(number_format($asset->depreciation_rate, 2), '0'), '.') }}%</td>
                            <td class="px-5 py-4 font-bold text-amber-700">{{ number_format($asset->accumulatedDepreciation(), 2) }}</td>
                            <td class="px-5 py-4 font-bold text-[#16856B]">{{ number_format($asset->netBookValue(), 2) }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('assets.show', $asset) }}"
                                        title="تفاصيل الأصل وسجل الإهلاك" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-sky-50 hover:text-sky-700">
                                        <i data-lucide="eye" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <a href="{{ route('assets.index', ['edit' => $asset->id]) }}"
                                        title="تعديل الأصل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <form method="POST" action="{{ route('assets.destroy', $asset) }}"
                                        data-confirm="حذف الأصل &quot;{{ $asset->name }}&quot; سينشئ قيدًا عكسيًا يلغي أثره المحاسبي بالكامل. متأكد تبي تكمل؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف الأصل"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                            <i data-lucide="trash-2" class="h-[17px] w-[17px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="briefcase" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد أصول مسجّلة بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول أصل ثابت لتتبع إهلاكه وقيمته المتبقية.</p>
                                <button type="button" data-open-asset-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة أصل جديد</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="assetCreateModal" class="asset-dialog m-auto max-h-[88vh] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && old('_form') === 'asset_create') data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="briefcase" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة أصل جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">يُنشئ قيدًا محاسبيًا مُرحّلاً فورًا (مدين حساب الأصل، دائن الصندوق/البنك)</p>
            </div>
        </div>
        <button type="button" data-close-asset-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('assets.store') }}" class="px-5 py-5 sm:px-6">
        @csrf
        <input type="hidden" name="_form" value="asset_create">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الأصل</label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="مثال: أثاث مكتب الاستقبال"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('name')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="asset-account-field" name="accounting_account_id" label="الحساب المرتبط بشجرة الحسابات" placeholder="اختر حساب أصل..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('accounting_account_id')" :options="$accountOptions" />
                    <button type="button" data-quick-account="asset" data-target-field="asset-account-field" title="إضافة حساب أصل جديد" class="mb-0 inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('accounting_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="asset-accumulated-field" name="accumulated_depreciation_account_id" label="حساب مجمع الإهلاك" placeholder="اختر حساب المجمع..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('accumulated_depreciation_account_id')" :options="$accumulatedDepreciationAccountOptions" />
                    <button type="button" data-quick-account="accumulated" data-target-field="asset-accumulated-field" title="إضافة حساب مجمع إهلاك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('accumulated_depreciation_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="asset-expense-field" name="depreciation_expense_account_id" label="حساب مصروف الإهلاك" placeholder="اختر حساب المصروف..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('depreciation_expense_account_id')" :options="$depreciationExpenseAccountOptions" />
                    <button type="button" data-quick-account="expense" data-target-field="asset-expense-field" title="إضافة حساب مصروف إهلاك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('depreciation_expense_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="asset-cash-field" name="cash_account_id" label="دفع من (الصندوق/البنك)" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                        :selected="old('cash_account_id')" :options="$cashAccountOptions" />
                    <button type="button" data-quick-account="cash" data-target-field="asset-cash-field" title="إضافة صندوق أو بنك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('cash_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الشراء</label>
                <input type="date" name="purchase_date" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required lang="en" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('purchase_date')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ الأصل</label>
                <div class="relative">
                    <input type="text" name="cost" value="{{ old('cost') }}" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" data-english-number dir="ltr" autocomplete="off" placeholder="0.00"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-left text-sm font-bold tabular-nums text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                </div>
                @error('cost')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة المتبقية (غير القابلة للإهلاك)</label>
                <div class="relative">
                    <input type="text" name="residual_value" value="{{ old('residual_value', 0) }}" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" data-english-number dir="ltr" autocomplete="off" placeholder="0.00"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pe-3.5 ps-10 text-left text-sm font-bold tabular-nums text-slate-700 outline-none transition placeholder:text-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400">ر.س</span>
                </div>
                <p class="mt-1 text-[10px] text-slate-400">لن ينخفض صافي قيمة الأصل عن هذا المبلغ.</p>
                @error('residual_value')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العمر الإنتاجي (سنوات)</label>
                <input type="text" name="useful_life_years" value="{{ old('useful_life_years', 5) }}" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" data-english-number dir="ltr" autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('useful_life_years')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة الاهلاك السنوية (%)</label>
                <input type="text" name="depreciation_rate" value="{{ old('depreciation_rate', 20) }}" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" data-english-number dir="ltr" autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('depreciation_rate')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات (اختياري)</label>
                <textarea name="notes" rows="2"
                    class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="mt-5 flex items-center gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ وترحيل القيد
            </button>
            <button type="button" data-close-asset-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="assetEditModal" class="asset-dialog m-auto max-h-[88vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($editingAsset) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل: {{ $editingAsset->name ?? '' }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">يمكن تعديل جميع البيانات؛ ويحفظ النظام القيم قبل وبعد ويربط التعديل بالقيد المحاسبي.</p>
            </div>
        </div>
        <button type="button" data-close-asset-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ $editingAsset ? route('assets.update', $editingAsset) : '#' }}" class="px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="asset_edit">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الأصل</label>
                <input type="text" name="name" value="{{ old('name', $editingAsset->name ?? '') }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('name')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="edit-asset-account-field" name="accounting_account_id" label="حساب الأصل" placeholder="اختر حساب أصل..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('accounting_account_id', $editingAsset->accounting_account_id ?? '')" :options="$accountOptions" />
                    <button type="button" data-quick-account="asset" data-target-field="edit-asset-account-field" title="إضافة حساب أصل جديد" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('accounting_account_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ الشراء</label>
                <input type="date" name="purchase_date" value="{{ old('purchase_date', $editingAsset?->purchase_date?->format('Y-m-d')) }}" required lang="en" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('purchase_date')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">قيمة الأصل</label>
                <input type="text" name="cost" value="{{ old('cost', $editingAsset->cost ?? '') }}" inputmode="decimal" data-english-number dir="ltr" autocomplete="off" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm font-bold tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('cost')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="edit-asset-cash-field" name="cash_account_id" label="دفع من (الصندوق/البنك)" placeholder="اختر صندوق..." searchPlaceholder="ابحث باسم الصندوق..."
                        :selected="old('cash_account_id', $editingAsset->cash_account_id ?? '')" :options="$cashAccountOptions" />
                    <button type="button" data-quick-account="cash" data-target-field="edit-asset-cash-field" title="إضافة صندوق أو بنك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('cash_account_id')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="edit-asset-accumulated-field" name="accumulated_depreciation_account_id" label="حساب مجمع الإهلاك" placeholder="اختر حساب المجمع..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('accumulated_depreciation_account_id', $editingAsset->accumulated_depreciation_account_id ?? '')" :options="$accumulatedDepreciationAccountOptions" />
                    <button type="button" data-quick-account="accumulated" data-target-field="edit-asset-accumulated-field" title="إضافة حساب مجمع إهلاك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('accumulated_depreciation_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-end gap-2">
                    <x-search-select class="min-w-0 flex-1" id="edit-asset-expense-field" name="depreciation_expense_account_id" label="حساب مصروف الإهلاك" placeholder="اختر حساب المصروف..." searchPlaceholder="ابحث بالاسم أو الكود..."
                        :selected="old('depreciation_expense_account_id', $editingAsset->depreciation_expense_account_id ?? '')" :options="$depreciationExpenseAccountOptions" />
                    <button type="button" data-quick-account="expense" data-target-field="edit-asset-expense-field" title="إضافة حساب مصروف إهلاك" class="inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl border border-[#7F1D2D]/15 bg-[#7F1D2D]/[0.06] text-[#7F1D2D] transition hover:bg-[#7F1D2D] hover:text-white"><i data-lucide="plus" class="h-4 w-4"></i></button>
                </div>
                @error('depreciation_expense_account_id')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">القيمة المتبقية</label>
                <input type="text" name="residual_value" value="{{ old('residual_value', $editingAsset->residual_value ?? 0) }}" inputmode="decimal" data-english-number dir="ltr" autocomplete="off"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('residual_value')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">العمر الإنتاجي (سنوات)</label>
                    <input type="text" name="useful_life_years" value="{{ old('useful_life_years', $editingAsset->useful_life_years ?? '') }}" inputmode="decimal" data-english-number dir="ltr" autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    @error('useful_life_years')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
            </div>

            <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة الاهلاك (%)</label>
                    <input type="text" name="depreciation_rate" value="{{ old('depreciation_rate', $editingAsset->depreciation_rate ?? '') }}" inputmode="decimal" data-english-number dir="ltr" autocomplete="off"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-left text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                    @error('depreciation_rate')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات (اختياري)</label>
                <textarea name="notes" rows="2"
                    class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">{{ old('notes', $editingAsset->notes ?? '') }}</textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ سريان التعديل</label>
                <input type="date" name="adjustment_date" value="{{ old('adjustment_date', now()->format('Y-m-d')) }}" required lang="en" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm tabular-nums text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('adjustment_date')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">سبب التعديل</label>
                <textarea name="correction_reason" rows="2" minlength="10" required placeholder="اكتب سببًا واضحًا للتعديل (10 أحرف على الأقل)"
                    class="w-full resize-none rounded-xl border border-amber-200 bg-amber-50/50 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:bg-white focus:ring-4 focus:ring-amber-100">{{ old('correction_reason') }}</textarea>
                @error('correction_reason')<p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-5 flex items-center gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ التعديلات
            </button>
            <button type="button" data-close-asset-edit-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="assetQuickAccountModal" class="asset-dialog m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="font-extrabold text-slate-800" data-quick-title>إضافة حساب جديد</h2>
            <p class="mt-1 text-xs text-slate-400">سيُضاف الحساب إلى شجرة الحسابات ويُختار تلقائيًا في الأصل.</p>
        </div>
        <button type="button" data-close-quick-account class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
    </div>
    <form data-quick-account-form class="space-y-4 px-5 py-5">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم الحساب</label>
            <input type="text" name="name" required maxlength="150" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB] focus:bg-white" placeholder="مثال: أثاث المكتب">
        </div>
        <div data-quick-cash-type class="hidden">
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">النوع</label>
            <select name="type" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]">
                <option value="cash">صندوق نقدي</option>
                <option value="bank">حساب بنكي</option>
            </select>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">المجموعة الأب في شجرة الحسابات</label>
            <select name="parent_id" required data-quick-parent class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm outline-none focus:border-[#A8B0BB]"></select>
        </div>
        <p data-quick-error class="hidden rounded-xl bg-red-50 px-3 py-2 text-xs font-semibold text-red-700"></p>
        <div class="flex gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-[#7F1D2D] px-4 py-2.5 text-sm font-bold text-white">حفظ واختيار الحساب</button>
            <button type="button" data-close-quick-account class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-600">إلغاء</button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function englishNumber(value) {
            var normalized = String(value || '')
                .replace(/[٠-٩]/g, function (digit) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)); })
                .replace(/[۰-۹]/g, function (digit) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)); })
                .replace(/٫/g, '.')
                .replace(/[٬,\s]/g, '')
                .replace(/[^0-9.]/g, '');
            var decimalPosition = normalized.indexOf('.');
            if (decimalPosition !== -1) {
                normalized = normalized.slice(0, decimalPosition + 1)
                    + normalized.slice(decimalPosition + 1).replace(/[.]/g, '');
            }
            return normalized;
        }

        document.querySelectorAll('.asset-dialog [data-english-number]').forEach(function (input) {
            var normalize = function () {
                var normalized = englishNumber(input.value);
                if (input.value !== normalized) input.value = normalized;
            };
            input.addEventListener('input', normalize);
            input.addEventListener('change', normalize);
            normalize();
        });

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

        wireDialog('assetCreateModal', '[data-open-asset-modal]', '[data-close-asset-modal]');
        wireDialog('assetEditModal', '[data-open-asset-edit-modal]', '[data-close-asset-edit-modal]', { clearEditParam: true });

        var quickModal = document.getElementById('assetQuickAccountModal');
        var quickForm = quickModal ? quickModal.querySelector('[data-quick-account-form]') : null;
        var quickParents = @json($quickParentOptions);
        var quickKind = null;
        var quickTarget = null;
        var quickTitles = {
            asset: 'إضافة حساب أصل ثابت',
            accumulated: 'إضافة حساب مجمع إهلاك',
            expense: 'إضافة حساب مصروف إهلاك',
            cash: 'إضافة صندوق أو حساب بنكي'
        };

        document.querySelectorAll('[data-quick-account]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!quickModal || !quickForm) return;
                quickKind = button.dataset.quickAccount;
                quickTarget = document.getElementById(button.dataset.targetField);
                quickForm.reset();
                quickModal.querySelector('[data-quick-title]').textContent = quickTitles[quickKind] || 'إضافة حساب جديد';
                quickModal.querySelector('[data-quick-cash-type]').classList.toggle('hidden', quickKind !== 'cash');
                var parentSelect = quickModal.querySelector('[data-quick-parent]');
                parentSelect.replaceChildren();
                (quickParents[quickKind] || []).forEach(function (parent) {
                    var option = document.createElement('option');
                    option.value = parent.id;
                    option.textContent = parent.label;
                    parentSelect.appendChild(option);
                });
                var error = quickModal.querySelector('[data-quick-error]');
                error.classList.toggle('hidden', parentSelect.options.length > 0);
                error.textContent = parentSelect.options.length ? '' : 'لا توجد مجموعة مناسبة في شجرة الحسابات. أنشئ المجموعة الأب أولًا.';
                quickForm.querySelector('button[type="submit"]').disabled = parentSelect.options.length === 0;
                quickModal.showModal();
                window.setTimeout(function () { quickForm.elements.name.focus(); }, 0);
            });
        });

        document.querySelectorAll('[data-close-quick-account]').forEach(function (button) {
            button.addEventListener('click', function () { if (quickModal.open) quickModal.close(); });
        });

        if (quickForm) quickForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var submit = quickForm.querySelector('button[type="submit"]');
            var error = quickModal.querySelector('[data-quick-error]');
            submit.disabled = true;
            error.classList.add('hidden');
            var payload = new FormData(quickForm);
            if (quickKind !== 'cash') payload.append('kind', quickKind);
            var url = quickKind === 'cash'
                ? @json(route('assets.quick-cash-accounts.store'))
                : @json(route('assets.quick-accounts.store'));

            fetch(url, {
                method: 'POST',
                body: payload,
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' }
            }).then(function (response) {
                return response.json().then(function (data) { return { ok: response.ok, data: data }; });
            }).then(function (result) {
                if (!result.ok) {
                    var messages = result.data.errors ? Object.values(result.data.errors).flat() : [result.data.message || 'تعذر إضافة الحساب.'];
                    throw new Error(messages.join(' '));
                }
                window.addSearchSelectOption(quickTarget, result.data);
                quickModal.close();
            }).catch(function (exception) {
                error.textContent = exception.message;
                error.classList.remove('hidden');
            }).finally(function () {
                submit.disabled = false;
            });
        });
    });
</script>
@endsection
