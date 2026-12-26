@extends('layouts.app')

@section('title', 'تصميم كروت القطع')

@section('content')
@php
    $editingDesign = request()->filled('edit') ? $cardDesigns->firstWhere('id', (int) request('edit')) : null;
@endphp
<div class="mx-auto max-w-[1200px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="layout-template" class="h-4 w-4"></i>
                    إعدادات النظام
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">تصميم كروت القطع</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">صمّم بطاقات (تكت) بمقاسات دقيقة تُلصق على القطع — اسحب حقول القطعة والباركود والـQR على الكانفاس، واطبعها لاحقًا من صفحة "طباعة الكروت" بالمخزون.</p>
            </div>

            <div class="flex shrink-0 items-center gap-2 self-start sm:self-auto">
                <a href="{{ route('settings.instructions') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/[0.16]">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                    التعليمات
                </a>
                @if ($otherBranches->isNotEmpty())
                    <button type="button" data-open-card-design-import-modal
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/[0.16]">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        استدعاء من فرع آخر
                    </button>
                @endif
                <button type="button" data-open-card-design-modal
                    class="group inline-flex items-center justify-center gap-2.5 rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                    </span>
                    تصميم جديد
                </button>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة التصاميم</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($cardDesigns->isNotEmpty())
                    {{ $cardDesigns->count() }} تصميم مسجّل
                @else
                    لا توجد تصاميم بعد
                @endif
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">الاسم</th>
                        <th class="px-5 py-3.5">المقاس (مم)</th>
                        <th class="px-5 py-3.5">عناصر البطاقة</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cardDesigns as $design)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="layout-template" class="h-[18px] w-[18px]"></i>
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $design->name }}</p>
                                        @if ($design->is_default)
                                            <span class="mt-0.5 inline-flex items-center gap-1 rounded-lg bg-[#A8B0BB]/10 px-1.5 py-0.5 text-[10px] font-bold text-[#7F1D2D]"><i data-lucide="star" class="h-2.5 w-2.5"></i> افتراضي</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ rtrim(rtrim(number_format($design->width_mm, 2), '0'), '.') }} × {{ rtrim(rtrim(number_format($design->height_mm, 2), '0'), '.') }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ count($design->elements()) }} عنصر</td>
                            <td class="px-5 py-4">
                                @if ($design->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">
                                        <i data-lucide="circle-check-big" class="h-3.5 w-3.5"></i> مفعّل
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500">معطّل</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('settings.card-designs.index', ['edit' => $design->id]) }}"
                                        title="تعديل الاسم والمقاس" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <a href="{{ route('settings.card-designs.builder', $design) }}"
                                        title="فتح المصمم" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil-ruler" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <form method="POST" action="{{ route('settings.card-designs.destroy', $design) }}" data-confirm="هل تريد حذف تصميم &quot;{{ $design->name }}&quot;؟" data-confirm-tone="danger">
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
                                    <i data-lucide="layout-template" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد تصاميم بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">أنشئ أول تصميم بطاقة وابدأ بسحب العناصر عليه.</p>
                                <button type="button" data-open-card-design-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">تصميم جديد</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="cardDesignCreateModal" class="card-design-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any() && old('_form') === 'card_design_create') data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="layout-template" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تصميم جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">حدّد الاسم والمقاس، وبعدها تفتح المصمم لإضافة العناصر</p>
            </div>
        </div>
        <button type="button" data-close-card-design-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('settings.card-designs.store') }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        <input type="hidden" name="_form" value="card_design_create">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم التصميم</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: تكت الذهب القياسي"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العرض (مم)</label>
                <input type="number" step="0.5" min="5" max="500" name="width_mm" value="{{ old('width_mm', 50) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('width_mm')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الطول (مم)</label>
                <input type="number" step="0.5" min="5" max="500" name="height_mm" value="{{ old('height_mm', 25) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('height_mm')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">لون الخلفية (اختياري)</label>
            <input type="color" name="background_color" value="{{ old('background_color', '#ffffff') }}"
                class="h-11 w-20 cursor-pointer rounded-xl border border-slate-200 bg-slate-50/70 p-1">
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default')) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            اجعله التصميم الافتراضي بصفحة الطباعة
        </label>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                إنشاء وفتح المصمم
            </button>
            <button type="button" data-close-card-design-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="cardDesignEditModal" class="card-design-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($editingDesign) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="pencil" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">تعديل: {{ $editingDesign->name ?? '' }}</h2>
                <p class="mt-0.5 text-xs text-slate-400">حدّث الاسم والمقاس ليطابق حجم اللاصقة الفعلي</p>
            </div>
        </div>
        <button type="button" data-close-card-design-edit-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ $editingDesign ? route('settings.card-designs.update', $editingDesign) : '#' }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="card_design_edit">
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم التصميم</label>
            <input type="text" name="name" value="{{ old('name', $editingDesign->name ?? '') }}" required
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العرض (مم)</label>
                <input type="number" step="0.5" min="5" max="500" name="width_mm" value="{{ old('width_mm', $editingDesign->width_mm ?? 50) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('width_mm')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الطول (مم)</label>
                <input type="number" step="0.5" min="5" max="500" name="height_mm" value="{{ old('height_mm', $editingDesign->height_mm ?? 25) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                @error('height_mm')
                    <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <p class="text-[11px] text-slate-400">غيّر المقاس هنا ليطابق حجم اللاصقة الحقيقي المُحمَّل بالطابعة — نفس المقاس يُستخدم تلقائيًا بطباعة HTML وبالطباعة المباشرة (Zebra) معًا.</p>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">لون الخلفية (اختياري)</label>
            <input type="color" name="background_color" value="{{ old('background_color', $editingDesign->background_color ?? '#ffffff') }}"
                class="h-11 w-20 cursor-pointer rounded-xl border border-slate-200 bg-slate-50/70 p-1">
        </div>

        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $editingDesign->is_default ?? false)) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            اجعله التصميم الافتراضي بصفحة الطباعة
        </label>

        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editingDesign->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-[#7F1D2D] focus:ring-[#7F1D2D]">
            مفعّل
        </label>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ التعديلات
            </button>
            <button type="button" data-close-card-design-edit-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<dialog id="cardDesignImportModal" class="card-design-dialog m-auto w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl">
    <div class="flex items-start justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
        <div>
            <h2 class="text-lg font-extrabold text-slate-800">استدعاء تصميم من فرع آخر</h2>
            <p class="mt-0.5 text-xs text-slate-400">يُنسخ التصميم لهذا الفرع، وتعدّل عليه بعدها بدون التأثير على الأصل.</p>
        </div>
        <button type="button" data-close-card-design-import-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>
    <div class="max-h-[60vh] space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
        @foreach ($otherBranches as $branch)
            <div>
                <h3 class="mb-2 text-xs font-bold text-slate-500">{{ $branch->name }}</h3>
                <div class="space-y-2">
                    @foreach ($branch->designs as $d)
                        <form method="POST" action="{{ route('settings.card-designs.import') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-3">
                            @csrf
                            <input type="hidden" name="design_id" value="{{ $d->id }}">
                            <div>
                                <p class="text-sm font-bold text-slate-800">{{ $d->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ rtrim(rtrim(number_format($d->width_mm, 2), '0'), '.') }} × {{ rtrim(rtrim(number_format($d->height_mm, 2), '0'), '.') }} مم · {{ count($d->elements()) }} عنصر</p>
                            </div>
                            <button type="submit" class="rounded-lg bg-[#7F1D2D] px-3.5 py-2 text-xs font-bold text-white transition hover:bg-[#681825]">استدعاء</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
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

        wireDialog('cardDesignCreateModal', '[data-open-card-design-modal]', '[data-close-card-design-modal]');
        wireDialog('cardDesignImportModal', '[data-open-card-design-import-modal]', '[data-close-card-design-import-modal]');
        wireDialog('cardDesignEditModal', '[data-open-card-design-edit-modal]', '[data-close-card-design-edit-modal]', { clearEditParam: true });
    });
</script>
@endsection
