@php
    // تصحيح مرتجع مُرحّل: القابل للتعديل هو التاريخ والملاحظات وسبب كل سطر فقط. مجموعة القطع
    // المرتجعة غير قابلة للتغيير (راجع decisions.md) فتُعرض للقراءة بلا أي حقل يوهم بالتعديل.
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
@endphp

<div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs leading-6 text-amber-800">
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
        <i data-lucide="triangle-alert" class="h-4 w-4"></i>
    </span>
    <span>
        <span class="block text-sm font-extrabold">هذا المرتجع مُرحّل</span>
        القابل للتصحيح: <span class="font-bold">تاريخ المرتجع والملاحظات وسبب كل قطعة</span>. حفظ التعديل يعيد بناء القيد المحاسبي في مكانه بنفس رقم المستند.
        <span class="mt-1 block">
            مجموعة القطع المرتجعة لا تُعدَّل بعد الترحيل: إضافة قطعة تُرجع تاريخ خروجها من المخزون للخلف، وحذف سطر يُعيد قطعة للمخزون بتاريخ ماضٍ — والاثنان يعيدان كتابة تاريخ المخزون.
            لقطع إضافية أنشئ <span class="font-bold">مرتجعًا جديدًا</span>.
        </span>
    </span>
</div>

@if ($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $updateUrl }}">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-5">
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
                        <i data-lucide="undo-2" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">بيانات المرتجع</h2>
                        <p class="text-[11px] text-slate-400">{{ $partyLabel }}: <span class="font-bold text-slate-600">{{ $partyName }}</span></p>
                        @if ($partyNote ?? null)
                            <p class="mt-0.5 text-[11px] font-semibold text-amber-700">{{ $partyNote }}</p>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ المرتجع</label>
                        <div class="relative">
                            <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input type="date" name="return_date" value="{{ old('return_date', $returnDate->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                        </div>
                        @error('return_date')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                        <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes', $notes) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">القطع المرتجعة</h2>
                        <p class="text-[11px] text-slate-400">{{ $lines->count() }} قطعة — مقفلة بعد الترحيل، والسبب وحده قابل للتصحيح</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($lines as $line)
                        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-[11px] font-extrabold text-slate-500">
                                    <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                </span>
                                <div class="min-w-0">
                                    <p dir="ltr" class="truncate text-left text-sm font-extrabold tabular-nums text-slate-800">{{ $line->jewelryItem?->item_code ?? '—' }}</p>
                                    <p class="truncate text-[11px] text-slate-500">
                                        {{ $line->jewelryItem?->name ?: '—' }}
                                        <span class="text-slate-300">•</span>
                                        {{ number_format((float) ($line->jewelryItem?->cost ?? 0), 2) }} ر.س
                                    </p>
                                </div>
                            </div>
                            <div class="sm:w-80">
                                <label class="mb-1 block text-xs font-medium text-slate-600">سبب الإرجاع</label>
                                <input type="text" name="reasons[{{ $line->id }}]" value="{{ old('reasons.'.$line->id, $line->reason) }}" maxlength="500" class="{{ $field }}" placeholder="سبب إرجاع هذه القطعة">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="lg:sticky lg:top-24 lg:self-start">
            <div class="overflow-hidden rounded-2xl border border-amber-200/80 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-amber-100 bg-amber-50/60 px-5 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <i data-lucide="pencil" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">سبب التصحيح</h2>
                        <p class="text-[11px] text-slate-400">يُحفظ بسجل العمليات مع قبل/بعد</p>
                    </div>
                </div>
                <div class="p-5">
                    <textarea name="correction_reason" rows="3" required minlength="10"
                        class="w-full resize-none rounded-xl border border-amber-200 bg-amber-50/60 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-amber-400 focus:ring-4 focus:ring-amber-100"
                        placeholder="اكتب سببًا واضحًا لا يقل عن 10 أحرف">{{ old('correction_reason') }}</textarea>
                    @error('correction_reason')
                        <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-l from-[#7F1D2D] to-[#5B1520] px-5 py-3 text-sm font-extrabold text-[#E8EBEF] shadow-[0_10px_28px_rgba(127,29,45,.23)] transition hover:-translate-y-0.5">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ التصحيح وإعادة بناء القيد
            </button>
            <a href="{{ $cancelUrl }}" class="mt-2.5 flex w-full items-center justify-center rounded-2xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                إلغاء
            </a>
            <p class="mt-2.5 flex items-start gap-1.5 text-[11px] leading-5 text-slate-400">
                <i data-lucide="info" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
                <span>المرتجع يبقى مُرحّلًا بنفس رقمه، ويُعاد بناء قيده فور الحفظ.</span>
            </p>
        </div>
    </div>
</form>
