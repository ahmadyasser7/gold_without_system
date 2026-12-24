@php $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10'; @endphp

<div class="space-y-4">
    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الاسم</label>
        <input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" required class="{{ $field }}" placeholder="مثال: خاتم">
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">بادئة الكود (حروف إنجليزية)</label>
        <input type="text" name="code_prefix" value="{{ old('code_prefix', $category->code_prefix ?? '') }}" required maxlength="10" class="{{ $field }} uppercase" placeholder="مثال: RG">
    </div>

    @php $trackingMode = old('tracking_mode', $category->tracking_mode ?? 'serialized'); @endphp
    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">نوع التتبّع</label>
        <select name="tracking_mode" data-category-tracking-mode class="{{ $field }}">
            <option value="serialized" {{ $trackingMode === 'serialized' ? 'selected' : '' }}>قطعة مفردة</option>
            <option value="weight_pool" {{ $trackingMode === 'weight_pool' ? 'selected' : '' }}>ذهب بالوزن</option>
        </select>
        @error('tracking_mode')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div data-category-karat-field {{ $trackingMode === 'weight_pool' ? '' : 'hidden' }}>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">العيار</label>
        <input type="number" name="karat" value="{{ old('karat', $category->karat ?? '') }}" min="1" max="999" placeholder="مثال: 21" class="{{ $field }}">
        @error('karat')
            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if (isset($category))
        <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
            التصنيف مفعّل
        </label>
    @endif
</div>

<div class="mt-6 flex items-center gap-2">
    <button type="submit"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#14532D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#0F4427] focus:outline-none focus:ring-4 focus:ring-[#14532D]/15">
        حفظ
    </button>
    <a href="{{ route('categories.index') }}"
        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
        إلغاء
    </a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var trackingModeSelect = document.querySelector('[data-category-tracking-mode]');
        var karatField = document.querySelector('[data-category-karat-field]');
        if (trackingModeSelect && karatField) {
            trackingModeSelect.addEventListener('change', function () {
                karatField.hidden = trackingModeSelect.value !== 'weight_pool';
            });
        }
    });
</script>
