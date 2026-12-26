@extends('layouts.app')

@section('title', 'التصنيفات')

@section('content')
@push('onboarding-steps')
<script type="application/json">
[
    {"id": "categories-hero", "title": "صفحة التصنيفات", "description": "أدر تصنيفات القطع (خاتم، عقد، سوار...) وبادئة الكود الخاصة بكل تصنيف. اضغط \"إضافة تصنيف جديد\" لفتح نافذة الإضافة السريعة."},
    {"id": "categories-stats", "title": "ملخص التصنيفات", "description": "نظرة سريعة على عدد التصنيفات المسجّلة، وإجمالي عدد القطع الموزّعة على كل هذي التصنيفات."},
    {"id": "categories-table", "title": "قائمة التصنيفات", "description": "كل تصنيف مع بادئة كوده، عدد القطع المرتبطة به، وحالته. من عمود الإجراءات تقدر تعدّل التصنيف أو تحذفه."}
]
</script>
@endpush
<div class="mx-auto max-w-[1600px] space-y-5">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#400F17] px-5 py-6 text-white shadow-[0_14px_35px_rgba(91,21,32,.16)] sm:px-7" data-onboarding-id="categories-hero">
        <div class="pointer-events-none absolute -left-10 -top-20 h-52 w-52 rounded-full border-[35px] border-white/[0.035]"></div>
        <div class="pointer-events-none absolute bottom-0 left-32 h-24 w-24 translate-y-1/2 rounded-full bg-[#A8B0BB]/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-[#D7DCE2]">
                    <i data-lucide="tag" class="h-4 w-4"></i>
                    إدارة المخزون
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-[1.75rem]">التصنيفات</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-white/65">أدر تصنيفات القطع (خاتم، عقد، سوار...) وبادئات الأكواد الخاصة بكل تصنيف.</p>
            </div>

            <button type="button" data-open-category-modal
                class="group inline-flex shrink-0 items-center justify-center gap-2.5 self-start rounded-xl bg-[#A8B0BB] px-5 py-3 text-sm font-extrabold text-[#5B1520] shadow-[0_10px_28px_rgba(168,176,187,.23)] transition hover:-translate-y-0.5 hover:bg-[#C3C9D1] hover:shadow-[0_14px_32px_rgba(168,176,187,.3)] focus:outline-none focus:ring-4 focus:ring-white/15 sm:self-auto">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#5B1520]/10 transition group-hover:rotate-90">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                </span>
                إضافة تصنيف جديد
            </button>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-onboarding-id="categories-stats">
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="tag" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">عدد التصنيفات</p>
                <p class="mt-0.5 text-xl font-extrabold text-slate-800">{{ number_format($categories->count()) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-[#7F1D2D]">
                <i data-lucide="package" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">إجمالي القطع المصنّفة</p>
                <p class="mt-0.5 text-xl font-extrabold text-[#7F1D2D]">{{ number_format($categories->sum('jewelry_items_count')) }}</p>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" data-onboarding-id="categories-table">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-bold text-slate-800">قائمة التصنيفات</h2>
            <p class="mt-0.5 text-xs text-slate-400">
                @if ($categories->isNotEmpty())
                    {{ $categories->count() }} تصنيف مسجّل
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
                        <th class="px-5 py-3.5">بادئة الكود</th>
                        <th class="px-5 py-3.5">عدد القطع</th>
                        <th class="px-5 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr class="group transition hover:bg-[#A8B0BB]/[0.035]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#7F1D2D] to-[#400F17] text-[#D1D6DD] shadow-sm">
                                        <i data-lucide="tag" class="h-[18px] w-[18px]"></i>
                                    </span>
                                    <p class="font-bold text-slate-800">{{ $category->name }}</p>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ $category->code_prefix }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-bold text-slate-600">
                                    <i data-lucide="package" class="h-3.5 w-3.5 text-slate-400"></i>
                                    {{ number_format($category->jewelry_items_count) }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($category->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#16856B]">
                                        <i data-lucide="circle-check-big" class="h-3.5 w-3.5"></i> مفعّل
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-bold text-slate-500">معطّل</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('categories.edit', $category) }}"
                                        title="تعديل التصنيف" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-[#A8B0BB]/10 hover:text-[#7F1D2D]">
                                        <i data-lucide="pencil" class="h-[17px] w-[17px]"></i>
                                    </a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="هل تريد حذف هذا التصنيف؟" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف التصنيف"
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
                                    <i data-lucide="tag" class="h-7 w-7"></i>
                                </span>
                                <h3 class="mt-4 font-bold text-slate-700">لا توجد تصنيفات بعد</h3>
                                <p class="mt-1 text-xs text-slate-400">ابدأ بإضافة أول تصنيف لتنظيم قطعك.</p>
                                <button type="button" data-open-category-modal class="mt-4 text-sm font-bold text-[#7F1D2D] hover:underline">إضافة تصنيف جديد</button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog id="categoryCreateModal" class="category-dialog m-auto w-[calc(100%-2rem)] max-w-md overflow-hidden rounded-2xl border-0 bg-white p-0 text-right shadow-2xl" @if($errors->any()) data-open-on-load @endif>
    <div class="flex items-start justify-between border-b border-slate-100 bg-gradient-to-l from-[#7F1D2D]/[0.055] to-white px-5 py-4 sm:px-6">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#7F1D2D] text-[#A8B0BB] shadow-sm">
                <i data-lucide="tag" class="h-5 w-5"></i>
            </span>
            <div>
                <h2 class="text-lg font-extrabold text-slate-800">إضافة تصنيف جديد</h2>
                <p class="mt-0.5 text-xs text-slate-400">أدخل بيانات التصنيف لإضافته إلى النظام</p>
            </div>
        </div>
        <button type="button" data-close-category-modal aria-label="إغلاق"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <form method="POST" action="{{ route('categories.store') }}" class="space-y-4 px-5 py-5 sm:px-6">
        @csrf
        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: خاتم"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">بادئة الكود (حروف إنجليزية)</label>
            <input type="text" name="code_prefix" value="{{ old('code_prefix') }}" required maxlength="10" placeholder="مثال: RG"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm uppercase text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('code_prefix')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع التتبّع</label>
            <select name="tracking_mode" data-category-tracking-mode
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
                <option value="serialized" {{ old('tracking_mode', 'serialized') === 'serialized' ? 'selected' : '' }}>قطعة مفردة</option>
                <option value="weight_pool" {{ old('tracking_mode') === 'weight_pool' ? 'selected' : '' }}>ذهب بالوزن</option>
            </select>
            @error('tracking_mode')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div data-category-karat-field {{ old('tracking_mode') === 'weight_pool' ? '' : 'hidden' }}>
            <label class="mb-1.5 block text-xs font-semibold text-slate-600">العيار</label>
            <input type="number" name="karat" value="{{ old('karat') }}" min="1" max="999" placeholder="مثال: 21"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10">
            @error('karat')
                <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
                حفظ
            </button>
            <button type="button" data-close-category-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </button>
        </div>
    </form>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('categoryCreateModal');
        if (!modal) return;

        function openModal() {
            if (!modal.open) modal.showModal();
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal.close();
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-category-modal]').forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-category-modal]').forEach(function (button) {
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

        var trackingModeSelect = modal.querySelector('[data-category-tracking-mode]');
        var karatField = modal.querySelector('[data-category-karat-field]');
        if (trackingModeSelect && karatField) {
            trackingModeSelect.addEventListener('change', function () {
                karatField.hidden = trackingModeSelect.value !== 'weight_pool';
            });
        }
    });
</script>
@endsection
