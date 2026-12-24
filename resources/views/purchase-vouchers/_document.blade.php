{{--
    جسم مستند سند الشراء — مشترك بين المعاينة الداخلية، والطباعة، ورابط المشاركة العام.
    بدون data-lucide (الصفحات المستقلة لا تحمّل app.js) — SVG خام فقط.
    المتغيرات: $voucher, $setting, $imageUrl (Closure), $idRevealed (bool), $mode ('internal'|'print'|'shared').
--}}
@php
    $companyName = $setting->company_name ?: config('app.name');
    $showId = $idRevealed ?? true;
    $isShared = ($mode ?? 'internal') === 'shared';
@endphp

<article class="pv-document text-slate-800">
    {{-- الرأس: الشركة + عنوان المستند --}}
    <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#14532D] pb-4">
        <div class="flex items-center gap-3">
            @if ($setting->company_logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->company_logo) }}" alt="{{ $companyName }}" class="h-14 w-14 rounded-lg object-contain">
            @endif
            <div>
                <p class="text-base font-extrabold text-slate-900">{{ $companyName }}</p>
                @if ($setting->company_address)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $setting->company_address }}</p>
                @endif
                @if ($setting->tax_number)
                    <p class="mt-0.5 text-xs text-slate-500">الرقم الضريبي: <span dir="ltr" class="tabular-nums">{{ $setting->tax_number }}</span></p>
                @endif
            </div>
        </div>
        <div class="text-left">
            <p class="text-xl font-extrabold text-[#14532D]">سند شراء</p>
            <p class="mt-1 font-mono text-sm font-bold text-slate-700" dir="ltr">{{ $voucher->voucher_no }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $voucher->voucher_date->format('Y/m/d') }}</p>
        </div>
    </header>

    {{-- بيانات العميل --}}
    <section class="mt-5">
        <h2 class="mb-2 text-sm font-extrabold text-[#14532D]">بيانات العميل</h2>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-4">
            <div>
                <dt class="text-[11px] font-medium text-slate-500">الاسم</dt>
                <dd class="mt-0.5 text-sm font-bold">{{ $voucher->partyName() ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-500">نوع العميل</dt>
                <dd class="mt-0.5 text-sm font-bold">{{ $voucher->isCash() ? 'عميل نقدي' : 'عميل مسجل' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-500">رقم الجوال</dt>
                <dd class="mt-0.5 text-sm font-bold tabular-nums" dir="ltr" style="text-align: right">{{ $voucher->partyPhone() ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-500">رقم الهوية</dt>
                <dd class="mt-0.5 text-sm font-bold tabular-nums" dir="ltr" style="text-align: right">
                    @if (! $voucher->customer_id_number)
                        —
                    @elseif ($showId)
                        {{ $voucher->customer_id_number }}
                    @else
                        {{ str_repeat('•', max(0, mb_strlen($voucher->customer_id_number) - 4)).mb_substr($voucher->customer_id_number, -4) }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-500">الجنسية</dt>
                <dd class="mt-0.5 text-sm font-bold">{{ $voucher->nationality?->country_name_ar ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-medium text-slate-500">تاريخ الميلاد</dt>
                <dd class="mt-0.5 text-sm font-bold tabular-nums" dir="ltr" style="text-align: right">
                    @if (! $voucher->customer_birth_date)
                        —
                    @elseif ($showId)
                        {{ $voucher->customer_birth_date->format('Y/m/d') }}
                    @else
                        ••••/••/••
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    {{-- القطع: المواصفات + التكلفة (المبلغ المدفوع للعميل). المستودع (إن وُجد) وأسعار البيع للموظف فقط (وضع internal). --}}
    @php
        $isInternal = ($mode ?? 'internal') === 'internal';
        $money = fn ($v) => number_format((float) $v, 2).' '.($setting->currency ?: 'ر.س');
    @endphp
    <section class="mt-5">
        <h2 class="mb-2 text-sm font-extrabold text-[#14532D]">القطع ({{ $voucher->items->count() }})</h2>
        <div class="space-y-3">
            @foreach ($voucher->items as $item)
                @php
                    $specs = array_filter([
                        'الصنف' => $item->category?->name,
                        'العيار' => $item->karat,
                        'النقاء' => $item->purity,
                        'اللون' => $item->color,
                        'الوزن' => $item->weight_g !== null ? rtrim(rtrim(number_format((float) $item->weight_g, 3), '0'), '.').' جم' : null,
                        'الحالة' => $item->condition === 'used' ? 'مستعمل' : 'جديد',
                    ], fn ($v) => $v !== null && $v !== '');
                    foreach ($item->variantValues as $variant) {
                        if ($variant->definition) {
                            $specs[$variant->definition->name] = $variant->value;
                        }
                    }
                @endphp
                <div class="pv-avoid-break rounded-xl border border-slate-200 p-3">
                    <div class="mb-2 flex flex-wrap items-start justify-between gap-2">
                        <p class="flex items-start gap-2 text-sm font-bold">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#14532D] text-[11px] font-extrabold text-white">{{ $loop->iteration }}</span>
                            <span class="pt-0.5">{{ $item->displayName() }}</span>
                        </p>
                        <p class="text-sm font-extrabold text-slate-800 tabular-nums">{{ $money($item->cost) }}</p>
                    </div>
                    @if ($specs)
                        <dl class="mb-2 flex flex-wrap gap-1.5 text-[11px]">
                            @foreach ($specs as $label => $value)
                                <div class="rounded-md bg-slate-100 px-2 py-1"><dt class="inline text-slate-500">{{ $label }}:</dt> <dd class="inline font-bold text-slate-700">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($item->description)
                        <p class="mb-2 whitespace-pre-line text-xs leading-6 text-slate-600">{{ $item->description }}</p>
                    @endif
                    @if ($isInternal)
                        <dl class="mb-2 grid grid-cols-2 gap-2 rounded-lg border border-dashed border-slate-200 bg-slate-50/60 p-2 text-[11px] sm:grid-cols-4">
                            {{-- المستودع يُحدَّد عند إنشاء الفاتورة لا في السند: يُعرض فقط لسندات قديمة سُجّل لها مستودع --}}
                            @if ($item->warehouse)
                            <div><dt class="text-slate-500">المستودع</dt><dd class="font-bold">{{ $item->warehouse->name }}</dd></div>
                            @endif
                            @if (\App\Support\DocumentEditFeatures::showAdditionalCost())
                            @unless (current_workspace_is_no_stock())<div><dt class="text-slate-500">تكلفة إضافية</dt><dd class="font-bold tabular-nums">{{ $money($item->additional_cost) }}</dd></div>@endunless
                            @endif
                            @unless (current_workspace_is_no_stock())<div><dt class="text-slate-500">سعر البيع</dt><dd class="font-bold tabular-nums">{{ $money($item->sell_price) }}</dd></div>@endunless
                            @unless (current_workspace_is_no_stock())<div><dt class="text-slate-500">سعر الكرت</dt><dd class="font-bold tabular-nums">{{ $item->card_price !== null ? $money($item->card_price) : '—' }}</dd></div>@endunless
                            @if ($item->extra_number || $item->model_number)
                                <div class="col-span-2 sm:col-span-4 text-slate-500">رقم إضافي: <span class="font-bold text-slate-700" dir="ltr">{{ $item->extra_number ?: '—' }}</span> · رقم الموديل: <span class="font-bold text-slate-700" dir="ltr">{{ $item->model_number ?: '—' }}</span></div>
                            @endif
                        </dl>
                    @endif
                    @if ($item->images->isNotEmpty())
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($item->images as $img)
                                <a href="{{ $imageUrl($img) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                    <img src="{{ $imageUrl($img) }}" alt="صورة القطعة {{ $loop->parent->iteration }}" loading="lazy" class="aspect-square w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex items-center justify-between rounded-xl bg-[#14532D]/[0.05] px-4 py-3">
            <span class="text-sm font-bold text-slate-700">إجمالي المبلغ المدفوع للعميل</span>
            <span class="text-base font-extrabold text-[#14532D] tabular-nums">{{ $money($voucher->items->sum('cost')) }}</span>
        </div>
    </section>

    {{-- صور الهوية --}}
    <section class="pv-avoid-break mt-5">
        <h2 class="mb-2 flex items-center gap-2 text-sm font-extrabold text-[#14532D]">
            صورة هوية العميل
            @unless ($showId)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 ring-1 ring-amber-100">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    مموّهة
                </span>
            @endunless
        </h2>
        @if ($voucher->idImages->isEmpty())
            <p class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">لا توجد صور هوية.</p>
        @else
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($voucher->idImages as $img)
                    @if ($showId || $img->blurred_path)
                        <a href="{{ $imageUrl($img) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <img src="{{ $imageUrl($img) }}" alt="صورة الهوية {{ $loop->iteration }}" loading="lazy" class="max-h-72 w-full object-contain">
                        </a>
                    @else
                        <div class="flex h-40 items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-xs font-bold text-slate-400">الصورة محجوبة</div>
                    @endif
                @endforeach
            </div>
        @endif

        {{-- الرمز يُطلب ببوابة الرابط (share-gate) لا هنا؛ التمويه بعد الفتح قرار صاحب السند --}}
        @if ($isShared && ! $showId)
            <p class="pv-no-print mt-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[11px] leading-6 text-slate-500">
                صورة الهوية معروضة مموّهة لحماية بياناتك.
            </p>
        @endif
    </section>

    @if ($voucher->notes)
        <section class="pv-avoid-break mt-5">
            <h2 class="mb-2 text-sm font-extrabold text-[#14532D]">ملاحظات</h2>
            <p class="whitespace-pre-line rounded-xl border border-slate-200 p-3 text-sm leading-7">{{ $voucher->notes }}</p>
        </section>
    @endif

    @unless ($isShared)
        <footer class="pv-avoid-break mt-10 grid grid-cols-2 gap-10 text-center text-xs text-slate-500">
            <div><div class="mb-1 h-12 border-b border-slate-300"></div>توقيع العميل</div>
            <div><div class="mb-1 h-12 border-b border-slate-300"></div>توقيع المستلم</div>
        </footer>
    @endunless
</article>
