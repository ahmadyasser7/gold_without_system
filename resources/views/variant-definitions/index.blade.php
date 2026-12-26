@extends('layouts.app')

@section('title', 'تعريفات المتغيرات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "variant-definitions-hero", "title": "صفحة تعريفات المتغيرات", "description": "أدر حقول الجواهر والأحجار الاختيارية (الماس، ماركيز، حجر ملون...) المستخدمة بقطع المخزون. اضغط \"إضافة متغير جديد\" لفتح نافذة الإضافة."},
    {"id": "variant-definitions-table", "title": "قائمة المتغيرات", "description": "كل متغير مع وحدته ونوع قيمته (رقم أو نص) وحالته. من عمود الإجراءات تقدر تعدّل المتغير عبر نافذة منبثقة أو تحذفه."}
]
</script>
@endpush
@php
    $editErrorId = old('_variant_id');
    $reopenEdit = $errors->any() && $editErrorId;
@endphp
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="variant-definitions-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تعريفات المتغيرات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أدر حقول الجواهر والأحجار الاختيارية (الماس، ماركيز، حجر ملون...) المستخدمة بقطع المخزون.</p>
            </div>

            <button type="button" data-open-variant-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة متغير جديد
            </button>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="sliders-horizontal" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي المتغيرات المعرّفة</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($definitions->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#16856B]">
                <i data-lucide="circle-check-big" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">المتغيرات المفعّلة</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#16856B]">{{ number_format($definitions->where('is_active', true)->count()) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="variant-definitions-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة المتغيرات</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($definitions->isNotEmpty())
                    {{ $definitions->count() }} متغير معرّف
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
                        <th class="px-5 py-3.5">الوحدة</th>
                        <th class="px-5 py-3.5">نوع القيمة</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($definitions as $def)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="diamond" class="h-[17px] w-[17px]"></i>
                                    </span>
                                    <p class="font-bold text-slate-800">{{ $def->name }}</p>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $def->unit ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
                                    {{ $def->value_type === 'number' ? 'رقم' : 'نص' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($def->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">
                                        <i data-lucide="circle-check-big" class="h-3.5 w-3.5"></i> مفعّل
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500">معطّل</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <button type="button" data-open-edit-modal
                                        data-id="{{ $def->id }}"
                                        data-name="{{ $def->name }}"
                                        data-unit="{{ $def->unit }}"
                                        data-value-type="{{ $def->value_type }}"
                                        data-is-active="{{ $def->is_active ? '1' : '0' }}"
                                        data-action="{{ route('variant-definitions.update', $def) }}"
                                        title="تعديل المتغير" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </button>
                                    <form method="POST" action="{{ route('variant-definitions.destroy', $def) }}" data-confirm="هل تريد حذف هذا المتغير؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف المتغير"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                            <i data-lucide="archive" class="h-[17px] w-[17px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                    <i data-lucide="sliders-horizontal" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد متغيرات معرّفة بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول متغير (مثل الماس أو الحجر الملون).</p>
                                <button type="button" data-open-variant-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة متغير جديد</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="variantCreateModal" class="variant-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && ! $reopenEdit) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="diamond" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة متغير جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل بيانات المتغير لإضافته إلى النظام</p>
            </div>
        </div>
        <button type="button" data-close-variant-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('variant-definitions.store') }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المتغير</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: الماس 1"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الوحدة (اختياري)</label>
            <input type="text" name="unit" value="{{ old('unit') }}" placeholder="مثال: قيراط"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
        </div>

        <x-search-select name="value_type" label="نوع القيمة" :required="true"
            :selected="old('value_type', 'number')"
            :options="[['id' => 'number', 'label' => 'رقم'], ['id' => 'text', 'label' => 'نص']]"
            placeholder="اختر..." searchPlaceholder="ابحث..." />

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-variant-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="variantEditModal" class="variant-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($reopenEdit) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="diamond" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل متغير</h2>
                <p id="variantEditSubtitle" class="mt-0.5 text-xs text-slate-400">تعديل بيانات المتغير</p>
            </div>
        </div>
        <button type="button" data-close-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" id="variantEditForm" action="{{ $reopenEdit ? route('variant-definitions.update', $editErrorId) : '' }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_variant_id" value="{{ $reopenEdit ? $editErrorId : '' }}">

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم المتغير</label>
            <input type="text" name="name" value="{{ $reopenEdit ? old('name') : '' }}" required placeholder="مثال: الماس 1"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @if ($reopenEdit)
                @error('name')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الوحدة (اختياري)</label>
            <input type="text" name="unit" value="{{ $reopenEdit ? old('unit') : '' }}" placeholder="مثال: قيراط"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
        </div>

        @php $editVt = $reopenEdit ? old('value_type', 'number') : 'number'; @endphp
        <x-search-select name="value_type" label="نوع القيمة" :required="true"
            :selected="$editVt"
            :options="[['id' => 'number', 'label' => 'رقم'], ['id' => 'text', 'label' => 'نص']]"
            placeholder="اختر..." searchPlaceholder="ابحث..." />

        <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#A8B0BB]" {{ ($reopenEdit ? old('is_active') : true) ? 'checked' : '' }}>
            مفعّل
        </label>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-edit-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function wireDialog(modal, openSelector, closeSelector) {
            if (!modal) return null;

            function openModal() {
                if (!modal.open) modal.showModal();
                document.body.classList.add('overflow-hidden');
            }

            function closeModal() {
                modal.close();
                document.body.classList.remove('overflow-hidden');
            }

            document.querySelectorAll(openSelector).forEach(function (button) {
                button.addEventListener('click', function () { openModal(button); });
            });

            modal.querySelectorAll(closeSelector).forEach(function (button) {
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

            return { open: openModal, close: closeModal };
        }

        var createModal = wireDialog(document.getElementById('variantCreateModal'), '[data-open-variant-modal]', '[data-close-variant-modal]');
        if (createModal && document.getElementById('variantCreateModal').hasAttribute('data-open-on-load')) {
            createModal.open();
        }

        var editModalEl = document.getElementById('variantEditModal');
        var editModal = wireDialog(editModalEl, '[data-open-edit-modal]', '[data-close-edit-modal]');
        if (editModal) {
            document.querySelectorAll('[data-open-edit-modal]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var form = document.getElementById('variantEditForm');
                    form.action = button.dataset.action;
                    form.querySelector('[name="_variant_id"]').value = button.dataset.id;
                    form.querySelector('[name="name"]').value = button.dataset.name || '';
                    form.querySelector('[name="unit"]').value = button.dataset.unit || '';
                    if (window.setSearchSelectValue) {
                        window.setSearchSelectValue(form.querySelector('[name="value_type"]'), button.dataset.valueType || 'number');
                    }
                    form.querySelector('[name="is_active"]').checked = button.dataset.isActive === '1';
                    document.getElementById('variantEditSubtitle').textContent = button.dataset.name || '';
                });
            });

            if (editModalEl.hasAttribute('data-open-on-load')) editModal.open();
        }
    });
</script>
@endsection
