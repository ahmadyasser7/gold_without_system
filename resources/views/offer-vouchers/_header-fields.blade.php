@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    // قفل هوية الطرف عند تصحيح سند مُرحّل جمّده مستند لاحق (مرتجع مُرحّل، سند صرف مستحق، أو
    // قطعة انباعت). الحقول المخفية تبقى داخل المجموعة فتُرسل بقيمها الحالية، والخادم يرفض أي
    // تلاعب — القفل هنا شرح وتجربة استخدام لا حماية.
    $lockParty = $lockParty ?? false;
    $headerLockNote = $headerLockNote ?? null;
    $lockedBox = 'pointer-events-none select-none opacity-60';
@endphp

<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#7F1D2D]/[0.08] text-[#7F1D2D]">
            <i data-lucide="gift" class="h-4 w-4"></i>
        </span>
        <div>
            <h2 class="text-sm font-bold text-slate-800">بيانات الطرف المصدر</h2>
            <p class="text-[11px] text-slate-400">حدّد مصدر القطع (عميل أو مورد) — سند العرض دائمًا آجل، يُسدد لاحقًا عبر سند صرف</p>
        </div>
    </div>

    <div class="p-5">
        @php
            $existingParty = null;
            if (isset($voucher)) {
                $existingParty = $voucher->party_type === 'customer'
                    ? ($voucher->customer ? ['id' => $voucher->customer->id, 'name' => $voucher->customer->name, 'number' => $voucher->customer->number, 'type' => 'customer'] : null)
                    : ($voucher->supplier ? ['id' => $voucher->supplier->id, 'name' => $voucher->supplier->name, 'number' => $voucher->supplier->number, 'type' => 'supplier'] : null);
            }
        @endphp

        @if ($headerLockNote)
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-6 text-amber-800">
                <i data-lucide="lock" class="mt-1 h-3.5 w-3.5 shrink-0"></i>
                <span>{{ $headerLockNote }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {{-- المجموعة المقفلة تُغلَّف بصندوق حقيقي (لا display:contents) لأن opacity و
                 pointer-events لا تنطبقان على عنصر بلا صندوق عرض، وتُرسم فقط عند القفل حتى لا
                 يتغير تخطيط صفحة الإنشاء والمسودة. --}}
            @if ($lockParty)
            <div class="sm:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $lockedBox }}" aria-disabled="true">
            @endif
            @include('partials._party-search-field', [
                'fieldKey' => 'party',
                'allowTypeToggle' => true,
                'initialType' => old('party_type', $voucher->party_type ?? 'customer'),
                'customerSearchUrl' => route('customers.search'),
                'supplierSearchUrl' => route('suppliers.search'),
                'hiddenIdName' => 'party_id',
                'hiddenTypeName' => 'party_type',
                'selected' => $existingParty,
                'showQuickAdd' => true,
                'locked' => $lockParty,
            ])
            @if ($lockParty)
            </div>
            @endif

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">تاريخ السند</label>
                <div class="relative">
                    <i data-lucide="calendar-days" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="date" name="voucher_date" value="{{ old('voucher_date', isset($voucher) ? $voucher->voucher_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required class="{{ $field }} ps-9">
                </div>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">ملاحظات</label>
                <textarea name="notes" rows="2" class="{{ $field }}">{{ old('notes', $voucher->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>
</div>
