<label data-drop class="group flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-5 text-center transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/[0.035] focus-within:border-[#A8B0BB] focus-within:ring-4 focus-within:ring-[#A8B0BB]/10">
    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-slate-400 shadow-sm transition group-hover:text-[#7F1D2D]"><i data-lucide="image-plus" class="h-4 w-4"></i></span>
    <span class="text-xs font-bold text-slate-600">{{ $hint }}</span>
    <span class="text-[10px] text-slate-400">يمكنك اختيار عدة صور — الحد 5 ميجابايت للصورة</span>
    <input type="file" name="{{ $name }}" multiple accept="image/*" class="sr-only">
</label>
