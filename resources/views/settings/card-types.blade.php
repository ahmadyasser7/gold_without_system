@extends('layouts.app')

@section('title', 'أنواع البطاقات')

@section('content')
@php
    $accountOptions = $accounts->map(fn ($a) => ['id' => $a->id, 'label' => $a->name_ar, 'sublabel' => $a->code])->values()->all();
    $editingCardType = request()->filled('edit') ? $cardTypes->firstWhere('id', (int) request('edit')) : null;
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="credit-card" class="h-4 w-4"></i>
                    إعدادات النظام
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">أنواع البطاقات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">فعّل رسوم البطاقات لتعريف كل نوع (مدى، فيزا، ماستركارد...) بنسبته ومبلغه الثابت وحسابه المحاسبي، وتُحسب الرسوم تلقائيًا عند الدفع بالشبكة في فواتير البيع. وعند إلغاء التفعيل تظهر في الفاتورة تسميات ثابتة بدون رسوم.</p>
            </div>

            @if ($cardFeesEnabled)
            <button type="button" data-open-card-type-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة نوع بطاقة
            </button>
            @endif
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <form method="POST" action="{{ route('settings.card-types.toggle') }}" class="flex flex-wrap items-center justify-between gap-4">
            @csrf
            @method('PUT')
            <div class="max-w-2xl">
                <h2 class="font-bold text-slate-800">تفعيل رسوم البطاقات</h2>
                <p class="mt-1 text-xs leading-6 text-slate-500">
                    @if ($cardFeesEnabled)
                        مفعّل: تُعرّف أنواع البطاقات أدناه (الاسم، النسبة، المبلغ الثابت لكل عملية، حساب الرسوم) وتُربط بطريقة الدفع «شبكة» في فواتير البيع، وتُقيَّد الرسوم تلقائيًا.
                    @else
                        ملغى: تظهر في فاتورة البيع تسميات ثابتة (بطاقة، مدى، فيزا، ماستر كارد) للتوثيق فقط، بدون حساب أي رسوم.
                    @endif
                </p>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-3">
                <input type="hidden" name="card_fees_enabled" value="{{ $cardFeesEnabled ? 0 : 1 }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-extrabold shadow-sm transition {{ $cardFeesEnabled ? 'bg-slate-100 text-slate-600 hover:bg-slate-200' : 'bg-[#7F1D2D] text-white hover:bg-[#681825]' }}">
                    <i data-lucide="{{ $cardFeesEnabled ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4"></i>
                    {{ $cardFeesEnabled ? 'إلغاء التفعيل' : 'تفعيل رسوم البطاقات' }}
                </button>
            </label>
        </form>
    </section>

    @if ($cardFeesEnabled)

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة أنواع البطاقات</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($cardTypes->isNotEmpty())
                    {{ $cardTypes->count() }} نوع مسجّل
                @else
                    لا توجد أنواع مسجّلة بعد
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الاسم</th>
                        <th class="px-5 py-3.5">نسبة الرسوم</th>
                        <th class="px-5 py-3.5">الحساب المحاسبي</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cardTypes as $cardType)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="credit-card" class="h-[18px] w-[18px]"></i>
                                    </span>
                                    <p class="font-bold text-slate-800">{{ $cardType->name }}</p>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ $cardType->feeLabel() }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $cardType->accountingAccount->name_ar }}</td>
                            <td class="px-5 py-4">
                                @if ($cardType->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">
                                        <i data-lucide="circle-check-big" class="h-3.5 w-3.5"></i> مفعّل
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500">معطّل</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('settings.card-types.index', ['edit' => $cardType->id]) }}"
                                        title="تعديل" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <form method="POST" action="{{ route('settings.card-types.destroy', $cardType) }}" data-confirm="هل تريد حذف نوع البطاقة &quot;{{ $cardType->name }}&quot;؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                            <i data-lucide="trash-2" class="h-[17px] w-[17px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="credit-card" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد أنواع بطاقات بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول نوع بطاقة (زي فيزا أو مدى) وحدّد نسبة رسومها.</p>
                                <button type="button" data-open-card-type-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة نوع بطاقة</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>

<dialog id="cardTypeCreateModal" class="card-type-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && old('_form') === 'card_type_create') data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="credit-card" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة نوع بطاقة</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل بيانات النوع لإضافته للنظام</p>
            </div>
        </div>
        <button type="button" data-close-card-type-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('settings.card-types.store') }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        <input type="hidden" name="_form" value="card_type_create">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: فيزا"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة الرسوم (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="fee_percentage" value="{{ old('fee_percentage', 0) }}"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('fee_percentage')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ ثابت لكل عملية (ر.س)</label>
            <input type="number" step="0.01" min="0" name="fee_fixed" value="{{ old('fee_fixed', 0) }}"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            <p class="mt-1 text-[11px] text-slate-400">يُضاف إلى النسبة على كل دفعة بطاقة. اتركه 0 إن لم يوجد.</p>
            @error('fee_fixed')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-search-select name="accounting_account_id" label="الحساب المحاسبي (مصروف الرسوم)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                :selected="old('accounting_account_id')" :options="$accountOptions" />
            @error('accounting_account_id')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-card-type-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="cardTypeEditModal" class="card-type-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($editingCardType) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل: {{ $editingCardType->name ?? '' }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">حدّث بيانات نوع البطاقة</p>
            </div>
        </div>
        <button type="button" data-close-card-type-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ $editingCardType ? route('settings.card-types.update', $editingCardType) : '#' }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
            <input type="text" name="name" value="{{ old('name', $editingCardType->name ?? '') }}" required
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نسبة الرسوم (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="fee_percentage" value="{{ old('fee_percentage', $editingCardType->fee_percentage ?? 0) }}"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('fee_percentage')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">مبلغ ثابت لكل عملية (ر.س)</label>
            <input type="number" step="0.01" min="0" name="fee_fixed" value="{{ old('fee_fixed', $editingCardType->fee_fixed ?? 0) }}"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            <p class="mt-1 text-[11px] text-slate-400">يُضاف إلى النسبة على كل دفعة بطاقة. اتركه 0 إن لم يوجد.</p>
            @error('fee_fixed')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-search-select name="accounting_account_id" label="الحساب المحاسبي (مصروف الرسوم)" placeholder="اختر حساب..." searchPlaceholder="ابحث بالاسم أو الكود..."
                :selected="old('accounting_account_id', $editingCardType->accounting_account_id ?? '')" :options="$accountOptions" />
            @error('accounting_account_id')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editingCardType->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            مفعّل
        </label>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ التعديلات
            </button>
            <button type="button" data-close-card-type-edit-modal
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

        wireDialog('cardTypeCreateModal', '[data-open-card-type-modal]', '[data-close-card-type-modal]');
        wireDialog('cardTypeEditModal', '[data-open-card-type-edit-modal]', '[data-close-card-type-edit-modal]', { clearEditParam: true });
    });
</script>
@endsection
