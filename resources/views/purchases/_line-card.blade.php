@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $lineVariants = $line?->variantValues ?? collect();
    $lineImages = $line?->images ?? collect();
    $importErrors = $line->_import_errors ?? [];
    $pendingImagePath = $line->_pending_image_path ?? null;
    // بارامترات اختيارية (سند الشراء): رابط الصور الموجودة، صور منقولة من سند شراء، ومعرّف السطر
    $lineImageUrl = $lineImageUrl ?? fn ($img) => \Illuminate\Support\Facades\Storage::url($img->path);
    $voucherImages = $line->_voucher_images ?? collect();
    $withLineIds = $withLineIds ?? false;
    // تصحيح فاتورة مُرحّلة: سطر قطعته تحركت (بيع، مرتجع، أمانة، جرد، حجز، معرض…) يُقفل ماليًا
    // ويُمنع حذفه — الخادم يرفضه أصلًا، والقفل هنا يشرح السبب ويوجّه للمخرج الصحيح.
    $lockedReason = ($line?->id ?? null) ? (($lockedLineReasons ?? [])[$line->id] ?? null) : null;
    // الصنف مقفل على كل سطر مُرحّل قائم (لا المتحرك فقط): بادئة item_code مشتقة منه.
    $categoryLocked = (bool) $lockedReason || (($lockExistingCategory ?? false) && ! empty($line?->id));
    // نسبة الربح تُقرأ حيًّا وقت إنشاء سند الصرف، فتبقى قابلة للتصحيح حتى بعد بيع القطعة —
    // وتُقفل فقط إذا صار لها سطر سند صرف جمّد النسبة ومبالغها.
    $profitShareLocked = ($line?->id ?? null) ? in_array($line->id, $lockedProfitShareLines ?? [], true) : false;
    // كائنات old()/الاستيراد/سند الشراء (stdClass) لا تملك حقول تقسيم الربح — ?? يمنع خطأ خاصية غير معرّفة
    $profitShareEnabled = (bool) ($line->profit_share_enabled ?? (($line->profit_share_percent ?? null) !== null));
    $categoryOptions = collect($categories)->map(fn ($cat) => ['id' => $cat->id, 'label' => $cat->name])->values()->all();
    // سند الشراء لا يحدد المستودع (يُختار لاحقًا عند إنشاء الفاتورة منه): يُخفى الحقل فلا يُرسَل ولا يُتحقق منه.
    // الفواتير وسندات العرض لا تمرّره فيبقى false وتبقى كما هي.
    $hideWarehouse = $hideWarehouse ?? false;
    $warehouseOptions = collect($warehouses ?? [])->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])->values()->all();
    $variantDefinitionOptions = collect($variantDefinitions)->map(fn ($vd) => ['id' => $vd->id, 'label' => $vd->name])->values()->all();
    $weightPoolCategoryOptions = collect($categories)->where('tracking_mode', 'weight_pool')
        ->map(fn ($cat) => ['id' => $cat->id, 'label' => $cat->name, 'sublabel' => $cat->karat ? 'عيار '.$cat->karat : null])
        ->values()->all();
    $lineType = $line->line_type ?? (current_workspace_is_weight() && ! ($forceSerializedLines ?? false) ? 'weight_pool' : 'serialized');
    // مفاتيح «مميزات» (الإعدادات): اسم القطعة = رقمها، إظهار التكلفة الإضافية، والمتغيرات المثبّتة للبند الجديد.
    $nameIsCode = \App\Support\DocumentEditFeatures::nameIsItemCode();
    $showAdditionalCost = \App\Support\DocumentEditFeatures::showAdditionalCost();
    $pinnedVariantRows = $line === null
        ? collect($variantDefinitions)->whereIn('id', \App\Support\DocumentEditFeatures::pinnedVariantIds())->values()
        : collect();
@endphp
<div class="line-card mb-4 overflow-hidden rounded-2xl border bg-white shadow-sm {{ $importErrors ? 'border-red-300 ring-2 ring-red-100' : 'border-slate-200' }}" data-li="{{ $li }}" data-page="{{ $page ?? 0 }}" @if(isset($page) && $page > 0) style="display:none" @endif>
    <div class="line-card-header flex cursor-pointer items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-3" data-toggle-line-card>
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-xs font-extrabold text-[#A8B0BB]">
                <span class="line-index">{{ is_numeric($li) ? $li + 1 : '' }}</span>
            </span>
            <span class="line-summary-chip truncate text-sm font-bold text-slate-600">{{ $line && ($line->name || $line->cost) ? ($line->name ?: ($line->category->name ?? 'قطعة')).' — '.number_format($line->cost, 2).' ر.س' : 'قطعة جديدة' }}</span>
            @if ($lockedReason)
                <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-amber-100 px-2 py-0.5 text-[10px] font-extrabold text-amber-800" title="{{ $lockedReason }}">
                    <i data-lucide="lock" class="h-3 w-3"></i> مقفلة ماليًا
                </span>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-1">
            <button type="button" class="btn-toggle-card flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100" title="طي / فتح">
                <i data-lucide="chevron-down" class="toggle-chevron h-4 w-4 transition-transform"></i>
            </button>
            <button type="button" class="remove-line-btn flex h-8 w-8 items-center justify-center rounded-lg text-red-400 transition hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:bg-transparent disabled:hover:text-slate-300"
                title="{{ $lockedReason ? 'لا يمكن حذف هذه القطعة — أنشئ مرتجع شراء' : 'حذف القطعة' }}" @disabled($lockedReason)>
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    </div>

    {{-- التقسيم بعرض البطاقة الفعلي (container queries) لا بعرض الشاشة — البطاقة تُعرض بصفحات بعروض مختلفة (فاتورة، سند عرض) --}}
    <div class="line-card-body @container p-4">
        @if ($importErrors)
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-xs text-red-700">
                <p class="mb-1 flex items-center gap-1.5 font-bold"><i data-lucide="triangle-alert" class="h-3.5 w-3.5"></i> يحتاج تصحيح قبل الحفظ:</p>
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($importErrors as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($withLineIds && ! empty($line->id))
            <input type="hidden" name="lines[{{ $li }}][id]" value="{{ $line->id }}">
        @endif
        @if ($lockedReason)
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-6 text-amber-800">
                <i data-lucide="lock" class="mt-1 h-3.5 w-3.5 shrink-0"></i>
                <span>
                    <span class="font-bold">القطعة مقفلة:</span> {{ $lockedReason }}
                    الصنف والمستودع والتكلفة والتكلفة الإضافية وسعر البيع وسعر الكرت والوزن والعيار والنقاء والحالة
                    غير قابلة للتعديل، ولا يمكن حذف السطر — استخدم <span class="font-bold">مرتجع شراء</span> لإخراج القطعة.
                    القابل للتصحيح: الاسم، الرقم الإضافي، رقم الموديل، اللون، الوصف، المتغيرات، والصور.
                </span>
            </div>
        @elseif ($categoryLocked)
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs leading-6 text-slate-600">
                <i data-lucide="lock" class="mt-1 h-3.5 w-3.5 shrink-0"></i>
                <span>
                    <span class="font-bold">الصنف مقفل بعد الترحيل:</span> بادئة كود القطعة مشتقة من الصنف،
                    وتغييره يترك الكود والملصق ورمز QR يشيران لصنف آخر. لتغيير الصنف: احذف السطر وأضف قطعة بالصنف الصحيح.
                </span>
            </div>
        @endif
        @unless ($lockExistingCategory ?? false)

        <div class="line-type-toggle mb-4 flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 p-1.5">
            <input type="hidden" name="lines[{{ $li }}][line_type]" value="{{ $lineType }}" class="line-type-input">
            <button type="button" class="line-type-btn flex-1 rounded-lg px-3 py-2 text-xs font-bold transition {{ $lineType === 'serialized' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-white' }}" data-line-type="serialized">
                <i data-lucide="gem" class="-mt-0.5 me-1 inline h-3.5 w-3.5"></i> قطعة مفردة
            </button>
            <button type="button" class="line-type-btn flex-1 rounded-lg px-3 py-2 text-xs font-bold transition {{ $lineType === 'weight_pool' ? 'bg-[#14532D] text-[#CDD3DA] shadow-sm' : 'text-slate-500 hover:bg-white' }}" data-line-type="weight_pool">
                <i data-lucide="scale" class="-mt-0.5 me-1 inline h-3.5 w-3.5"></i> ذهب بالوزن
            </button>
        </div>
        @endunless

        <div class="line-type-panel {{ $lineType === 'serialized' ? '' : 'hidden' }}" data-line-type-panel="serialized">
        {{-- كل الأقسام بعرض كامل فوق بعض: معلومات القطعة ← المتغيرات ← صور المنتج ← التكلفة والتسعير --}}
        <div class="flex flex-col gap-5">
            {{-- معلومات القطعة --}}
            <section class="@container rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:p-5" aria-labelledby="line-{{ $li }}-details-title">
                <div class="mb-4 flex items-start gap-3 border-b border-slate-200/80 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#14532D] shadow-sm ring-1 ring-slate-200/70">
                        <i data-lucide="gem" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h3 id="line-{{ $li }}-details-title" class="text-sm font-extrabold text-slate-800">معلومات القطعة</h3>
                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">بيانات التعريف والمواصفات والمخزون الخاصة بهذه القطعة.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 @sm:grid-cols-2 @2xl:grid-cols-3 @4xl:grid-cols-4">
                    <x-search-select name="lines[{{ $li }}][category_id]" label="الصنف" class="line-category" :required="true"
                        :selected="$line->category_id ?? ''" :options="$categoryOptions" :disabled="$categoryLocked"
                        placeholder="اختر..." searchPlaceholder="ابحث عن صنف..." />
                    @if ($nameIsCode)
                        {{-- مفتاح «اسم القطعة = رقمها»: الحقل مخفي، والاسم يُعتمد من رقم القطعة عند الترحيل --}}
                        <input type="hidden" name="lines[{{ $li }}][name]" value="{{ $line->name ?? '' }}" class="line-name">
                    @else
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">اسم القطعة</label>
                        <input type="text" name="lines[{{ $li }}][name]" value="{{ $line->name ?? '' }}" class="line-name {{ $field }}" placeholder="مثال: خاتم سوليتير">
                    </div>
                    @endif
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">رقم إضافي</label>
                        <input type="text" lang="en" dir="ltr" inputmode="numeric" name="lines[{{ $li }}][extra_number]" value="{{ $line->extra_number ?? '' }}" class="{{ $field }} text-left tabular-nums">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">رقم الموديل</label>
                        <input type="text" lang="en" dir="ltr" name="lines[{{ $li }}][model_number]" value="{{ $line->model_number ?? '' }}" class="{{ $field }} text-left tabular-nums">
                    </div>
                    @unless ($hideWarehouse)
                    <x-search-select name="lines[{{ $li }}][warehouse_id]" label="المستودع" :required="true"
                        :selected="$line->warehouse_id ?? ($defaultLineWarehouseId ?? '')" :options="$warehouseOptions" :disabled="(bool) $lockedReason"
                        placeholder="اختر..." searchPlaceholder="ابحث عن مستودع..." />
                    @endunless
                    <x-search-select name="lines[{{ $li }}][condition]" label="الحالة"
                        :selected="$line->condition ?? ($defaultLineCondition ?? 'new')" :disabled="(bool) $lockedReason"
                        :options="[['id' => 'new', 'label' => 'جديد'], ['id' => 'used', 'label' => 'مستعمل']]"
                        placeholder="اختر..." searchPlaceholder="ابحث..." />
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">العيار</label>
                        <input type="text" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][karat]" value="{{ $line->karat ?? '' }}" @readonly($lockedReason) class="{{ $field }} text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" placeholder="مثال: 21">
                    </div>
                    @if (request()->routeIs('purchase-invoices.*', 'purchase-vouchers.*'))
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">النقاء</label>
                            <input type="text" name="lines[{{ $li }}][purity]" value="{{ $line->purity ?? '' }}" @readonly($lockedReason) class="{{ $field }} {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" placeholder="مثال: VS1">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">اللون</label>
                            <input type="text" name="lines[{{ $li }}][color]" value="{{ $line->color ?? '' }}" class="{{ $field }}" placeholder="مثال: أبيض أو D">
                        </div>
                    @endif
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">الوزن (جرام)</label>
                        <input type="number" step="0.001" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][weight_g]" value="{{ $line->weight_g ?? '' }}" required @readonly($lockedReason) class="{{ $field }} line-weight text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="mb-1 block text-xs font-medium text-slate-600">الوصف</label>
                    <textarea name="lines[{{ $li }}][description]" rows="2" class="{{ $field }}" placeholder="وصف مختصر للقطعة...">{{ $line->description ?? '' }}</textarea>
                </div>

            </section>

            {{-- المتغيرات الديناميكية --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="line-{{ $li }}-variants-title">
                <div class="mb-4 flex items-start gap-3 border-b border-slate-200/80 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#14532D]/[0.07] text-[#14532D]">
                        <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h3 id="line-{{ $li }}-variants-title" class="text-sm font-extrabold text-slate-800">المتغيرات الديناميكية</h3>
                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">المواصفات الإضافية الخاصة بالقطعة.</p>
                    </div>
                </div>

                <div class="overflow-visible rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-1">
                    <table class="w-full text-xs">
                        <tbody class="variants-body">
                            @foreach ($pinnedVariantRows as $pi => $pinned)
                                <tr class="variant-row">
                                    <td class="py-1.5 pl-2">
                                        <x-search-select name="lines[{{ $li }}][variants][{{ $pi }}][variant_definition_id]" label="تعريف المتغير" :hideLabel="true" class="variant-def"
                                            :selected="$pinned->id" :options="$variantDefinitionOptions"
                                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                                    </td>
                                    <td class="py-1.5 pl-2">
                                        <input type="text" name="lines[{{ $li }}][variants][{{ $pi }}][value]" value="" class="variant-val w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                                    </td>
                                    <td class="w-12 py-1.5 text-left"><button type="button" class="remove-variant-btn text-red-500 transition hover:text-red-700">حذف</button></td>
                                </tr>
                            @endforeach
                            @foreach ($lineVariants as $vi => $vv)
                                <tr class="variant-row">
                                    <td class="py-1.5 pl-2">
                                        <x-search-select name="lines[{{ $li }}][variants][{{ $vi }}][variant_definition_id]" label="تعريف المتغير" :hideLabel="true" class="variant-def"
                                            :selected="$vv->variant_definition_id" :options="$variantDefinitionOptions"
                                            placeholder="اختر..." searchPlaceholder="ابحث..." />
                                    </td>
                                    <td class="py-1.5 pl-2">
                                        <input type="text" name="lines[{{ $li }}][variants][{{ $vi }}][value]" value="{{ $vv->value }}" class="variant-val w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                                    </td>
                                    <td class="w-12 py-1.5 text-left"><button type="button" class="remove-variant-btn text-red-500 transition hover:text-red-700">حذف</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="button" class="add-variant-btn mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2.5 text-xs font-bold text-slate-600 transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/[0.035] hover:text-[#14532D]">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> إضافة متغير جديد
                </button>
                <template class="variant-row-template">
                    <tr class="variant-row">
                        <td class="py-1.5 pl-2">
                            <x-search-select name="lines[{{ $li }}][variants][__vi__][variant_definition_id]" label="تعريف المتغير" :hideLabel="true" class="variant-def"
                                :options="$variantDefinitionOptions"
                                placeholder="اختر..." searchPlaceholder="ابحث..." />
                        </td>
                        <td class="py-1.5 pl-2">
                            <input type="text" name="lines[{{ $li }}][variants][__vi__][value]" class="variant-val w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs">
                        </td>
                        <td class="w-12 py-1.5 text-left"><button type="button" class="remove-variant-btn text-red-500 transition hover:text-red-700">حذف</button></td>
                    </tr>
                </template>
            </section>

            {{-- صور المنتج --}}
            <section class="@container rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="line-{{ $li }}-images-title">
                <div class="mb-4 flex items-start gap-3 border-b border-slate-200/80 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#14532D]/[0.07] text-[#14532D]"><i data-lucide="images" class="h-4 w-4"></i></span>
                    <div>
                        <h3 id="line-{{ $li }}-images-title" class="text-sm font-extrabold text-slate-800">صور المنتج</h3>
                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">أضف صورًا واضحة للقطعة؛ يمكنك تحديد أكثر من صورة دفعة واحدة.</p>
                    </div>
                </div>
                <div class="flex flex-col gap-3">
                    <div class="flex flex-wrap gap-3 empty:hidden">
                        <div class="line-images-preview flex flex-wrap gap-3">
                            @foreach ($lineImages as $img)
                                <div class="group/img relative" data-existing-image-wrap>
                                    <img src="{{ $lineImageUrl($img) }}" alt="صورة القطعة" class="h-20 w-20 rounded-xl border border-slate-200 object-cover shadow-sm">
                                    <input type="hidden" name="lines[{{ $li }}][keep_image_ids][]" value="{{ $img->id }}">
                                    {{-- ظاهر دائمًا على الجوال (لا hover)، وعلى الشاشات الأكبر عند المرور أو التركيز --}}
                                    <button type="button" class="remove-existing-image-btn absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white shadow transition hover:bg-red-600 sm:opacity-0 sm:group-hover/img:opacity-100 sm:focus:opacity-100" title="حذف الصورة">
                                        <i data-lucide="x" class="h-3 w-3"></i>
                                    </button>
                                </div>
                            @endforeach
                            @foreach ($voucherImages as $img)
                                <div class="group/img relative" data-existing-image-wrap>
                                    <img src="{{ route('purchase-vouchers.image', [$img->purchase_voucher_id, $img->id]) }}" alt="صورة من سند الشراء" title="من سند الشراء" class="h-20 w-20 rounded-xl border border-emerald-300 object-cover shadow-sm">
                                    <input type="hidden" name="lines[{{ $li }}][voucher_image_ids][]" value="{{ $img->id }}">
                                    <button type="button" class="remove-existing-image-btn absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white shadow transition hover:bg-red-600 sm:opacity-0 sm:group-hover/img:opacity-100 sm:focus:opacity-100" title="حذف الصورة">
                                        <i data-lucide="x" class="h-3 w-3"></i>
                                    </button>
                                </div>
                            @endforeach
                            @if ($pendingImagePath)
                                <div class="group/img relative">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($pendingImagePath) }}" alt="صورة القطعة من ملف الإكسل" class="h-20 w-20 rounded-xl border border-emerald-300 object-cover shadow-sm" title="من ملف الإكسل">
                                    <input type="hidden" name="lines[{{ $li }}][pending_image_path]" value="{{ $pendingImagePath }}">
                                </div>
                            @endif
                        </div>
                        <div class="line-images-new-preview flex flex-wrap gap-3"></div>
                    </div>
                    {{-- منطقة الرفع بعرض القسم كامل لتبقى الأيقونة والنص في منتصفه --}}
                    <label class="line-images-drop group flex w-full cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-4 py-5 text-center transition hover:border-[#A8B0BB] hover:bg-[#A8B0BB]/[0.035]">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-slate-400 shadow-sm transition group-hover:text-[#14532D]"><i data-lucide="image-plus" class="h-4 w-4"></i></span>
                        <span class="block text-xs font-bold text-slate-600">اسحب صور المنتج هنا أو اضغط للاختيار</span>
                        <span class="block text-[10px] text-slate-400">يمكنك اختيار عدة صور في المرة الواحدة</span>
                        <input type="file" name="lines[{{ $li }}][images][]" multiple accept="image/*" class="hidden line-images-input">
                    </label>
                </div>
            </section>

            {{-- التكلفة والتسعير --}}
            <section class="@container rounded-2xl border border-[#A8B0BB]/30 bg-gradient-to-bl from-[#A8B0BB]/[0.07] to-white p-4 sm:p-5" aria-labelledby="line-{{ $li }}-pricing-title">
                <div class="mb-4 flex items-start gap-3 border-b border-[#A8B0BB]/20 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#14532D] text-[#A8B0BB] shadow-sm">
                        <i data-lucide="wallet-cards" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h3 id="line-{{ $li }}-pricing-title" class="text-sm font-extrabold text-slate-800">التكلفة والتسعير</h3>
                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">أدخل التكلفة وحدد أسعار البيع والكرت من مكان واحد.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 @xl:grid-cols-2 @4xl:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="package-check" class="h-3.5 w-3.5"></i></span>
                            <label class="block text-xs font-bold text-slate-700">التكلفة من المورد</label>
                        </div>
                        <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][cost]" value="{{ $line->cost ?? '' }}" required @readonly($lockedReason) class="{{ $field }} line-cost text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" placeholder="0.00">
                    </div>
                    @if ($showAdditionalCost)
                    <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i data-lucide="truck" class="h-3.5 w-3.5"></i></span>
                                <label class="block text-xs font-bold text-slate-700">تكلفة إضافية</label>
                            </div>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400">اختياري</span>
                        </div>
                        <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][additional_cost]" value="{{ $line->additional_cost ?? 0 }}" @readonly($lockedReason) class="{{ $field }} line-additional-cost text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" placeholder="0.00">
                    </div>
                    @else
                        {{-- الحقل مخفي بإعداد «مميزات»: تبقى القيمة المحفوظة لتبقى الحسابات كما هي --}}
                        <input type="hidden" name="lines[{{ $li }}][additional_cost]" value="{{ $line->additional_cost ?? 0 }}" class="line-additional-cost">
                    @endif
                    @if (request()->routeIs('purchase-vouchers.*') && current_workspace_is_no_stock())
                        {{-- «وزن بدون مخزون»: سند الشراء توثيق بلا تسعير بيع؛ تبقى القيم المحفوظة --}}
                        <input type="hidden" name="lines[{{ $li }}][sell_price]" value="{{ $line->sell_price ?? '' }}" class="line-sell-price">
                        <input type="hidden" name="lines[{{ $li }}][card_price]" value="{{ $line->card_price ?? '' }}" class="line-card-price">
                    @else
                    <div class="rounded-xl border border-[#A8B0BB]/30 bg-white p-3 shadow-sm">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#A8B0BB]/10 text-[#14532D]"><i data-lucide="coins" class="h-3.5 w-3.5"></i></span>
                                <label class="block text-xs font-bold text-slate-700">سعر البيع</label>
                            </div>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400">اختياري</span>
                        </div>
                        <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][sell_price]" value="{{ $line->sell_price ?? '' }}" @readonly($lockedReason) class="{{ $field }} line-sell-price text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" data-price-target="sell_price" placeholder="0.00">
                        <p class="mt-1.5 hidden text-[10px] font-bold text-amber-600" data-price-warning-for="sell_price">
                            <i data-lucide="triangle-alert" class="inline h-3 w-3 align-[-1px]"></i> أقل من التكلفة الإجمالية
                        </p>
                        @unless ($lockedReason)
                            <div class="mt-3 border-t border-[#A8B0BB]/20 pt-3">
                                <span class="mb-2 block text-[10px] font-bold text-slate-400">حاسبة سريعة</span>
                                @include('purchases._price-mini-calc', ['target' => 'sell_price'])
                            </div>
                        @endunless
                    </div>
                    <div class="rounded-xl border border-[#14532D]/15 bg-white p-3 shadow-sm">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]"><i data-lucide="credit-card" class="h-3.5 w-3.5"></i></span>
                                <label class="block text-xs font-bold text-slate-700">سعر الكرت</label>
                            </div>
                            <span class="rounded-md bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400">اختياري</span>
                        </div>
                        <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][card_price]" value="{{ $line->card_price ?? '' }}" @readonly($lockedReason) class="{{ $field }} line-card-price text-left tabular-nums {{ $lockedReason ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" data-price-target="card_price" placeholder="0.00">
                        <p class="mt-1.5 hidden text-[10px] font-bold text-amber-600" data-price-warning-for="card_price">
                            <i data-lucide="triangle-alert" class="inline h-3 w-3 align-[-1px]"></i> أقل من التكلفة الإجمالية
                        </p>
                        @unless ($lockedReason)
                            <div class="mt-3 border-t border-[#14532D]/10 pt-3">
                                <span class="mb-2 block text-[10px] font-bold text-slate-400">حاسبة سريعة</span>
                                @include('purchases._price-mini-calc', ['target' => 'card_price'])
                            </div>
                        @endunless
                    </div>
                    @endif
                </div>

        @if (request()->routeIs('offer-vouchers.*'))
            <div class="mt-4 rounded-xl border border-[#A8B0BB]/35 bg-white/80 p-4">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#14532D] text-[#A8B0BB]"><i data-lucide="percent" class="h-3.5 w-3.5"></i></span>
                        <div>
                            <p class="text-xs font-extrabold text-slate-700">تقسيم الربح</p>
                            <p class="mt-0.5 text-[11px] leading-5 text-slate-500">اختياري — تُحسب النسبة من الربح الفعلي بعد البيع (صافي سعر البيع قبل الضريبة ناقص تكلفة القطعة)، وتُضاف لسند صرف مالك القطعة.</p>
                        </div>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 shadow-sm {{ $profitShareLocked ? 'pointer-events-none opacity-60' : '' }}">
                        {{-- القفل الحقيقي: checkbox مُعطّل لا يُرسل، فالحقل المخفي يحمل القيمة
                             الحالية بدل صفر ثابت — وإلا صفّر validated() النسبة فرُفض التعديل برسالة مضللة. --}}
                        <input type="hidden" name="lines[{{ $li }}][profit_share_enabled]" value="{{ $profitShareLocked && $profitShareEnabled ? 1 : 0 }}">
                        <input type="checkbox" name="lines[{{ $li }}][profit_share_enabled]" value="1" class="profit-share-toggle peer sr-only" @checked($profitShareEnabled) @disabled($profitShareLocked)>
                        <span class="relative h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-[#14532D] after:absolute after:start-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-all peer-checked:after:translate-x-4 rtl:peer-checked:after:-translate-x-4"></span>
                        <span class="profit-share-status text-[11px] font-bold {{ $profitShareEnabled ? 'text-[#16856B]' : 'text-slate-500' }}">{{ $profitShareEnabled ? 'مفعّل' : 'غير مفعّل' }}</span>
                    </label>
                </div>
                <div class="profit-share-fields max-w-xs {{ $profitShareEnabled ? '' : 'hidden' }}">
                    <label class="mb-1 block text-xs font-medium text-slate-600">نسبة مالك القطعة من الربح</label>
                    <div class="relative">
                        <input type="number" min="0" max="100" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][profit_share_percent]" value="{{ $line->profit_share_percent ?? '' }}" @readonly($profitShareLocked) class="profit-share-percent {{ $field }} pe-9 text-left tabular-nums {{ $profitShareLocked ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '' }}" placeholder="مثال: 30" @disabled(! $profitShareEnabled) @required($profitShareEnabled)>
                        <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-xs font-bold text-slate-400">%</span>
                    </div>
                    @if ($profitShareLocked)
                        <p class="mt-1.5 flex items-start gap-1.5 text-[11px] leading-5 text-amber-700">
                            <i data-lucide="lock" class="mt-0.5 h-3 w-3 shrink-0"></i>
                            النسبة مقفلة: قيد بيع القطعة (أو سند صرفها) ثبّت نصيب الربح كالتزام لمالكها — تعديلها الآن يترك فرقًا دائمًا بحساب الأمانات. استخدم قيد تصحيح محاسبي.
                        </p>
                    @endif
                </div>
            </div>
        @endif

            </section>
        </div>
        </div>

        <div class="line-type-panel {{ $lineType === 'weight_pool' ? '' : 'hidden' }}" data-line-type-panel="weight_pool">
            <section class="rounded-2xl border border-amber-200/70 bg-amber-50/40 p-4 sm:p-5">
                <div class="mb-4 flex items-start gap-3 border-b border-amber-200/60 pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-amber-600 shadow-sm ring-1 ring-amber-200">
                        <i data-lucide="scale" class="h-4 w-4"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800">استلام ذهب بالوزن</h3>
                        <p class="mt-0.5 text-[11px] leading-5 text-slate-500">يُضاف الوزن والتكلفة لرصيد التصنيف بالمستودع مباشرة (بدون إنشاء قطعة مفردة) — يُستخدم فقط للتصنيفات المعلّمة "ذهب بالوزن".</p>
                    </div>
                </div>

                @if (empty($weightPoolCategoryOptions))
                    <p class="rounded-xl border border-amber-200 bg-white px-3.5 py-3 text-xs font-semibold text-amber-800" data-weight-pool-empty-warning>
                        <i data-lucide="triangle-alert" class="-mt-0.5 inline h-3.5 w-3.5"></i>
                        لا يوجد أي تصنيف معلّم "ذهب بالوزن" حتى الآن — أضِف واحدًا من صفحة التصنيفات، أو بزر "+" بجانب حقل التصنيف أسفله.
                    </p>
                @endif

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <span class="block text-xs font-semibold text-slate-600">تصنيف الذهب <span class="text-red-500">*</span></span>
                            <button type="button" class="open-weight-category-quick-add inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#14532D]/[0.08] text-[#14532D] transition hover:bg-[#14532D] hover:text-white" title="إضافة تصنيف ذهب بالوزن جديد">
                                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                            </button>
                        </div>
                        <x-search-select name="lines[{{ $li }}][category_id]" label="تصنيف الذهب" :hideLabel="true" class="line-weight-category" :required="true"
                            :selected="$lineType === 'weight_pool' ? ($line->category_id ?? '') : ''" :options="$weightPoolCategoryOptions"
                            placeholder="اختر تصنيف ذهب بالوزن..." searchPlaceholder="ابحث..." />
                    </div>
                    @unless ($hideWarehouse)
                    <x-search-select name="lines[{{ $li }}][warehouse_id]" label="المستودع" class="line-weight-warehouse" :required="true"
                        :selected="($lineType === 'weight_pool' ? ($line->warehouse_id ?? '') : '') ?: (\App\Support\DocumentEditFeatures::defaultWeightWarehouseId() ?? '')" :options="$warehouseOptions"
                        placeholder="اختر..." searchPlaceholder="ابحث عن مستودع..." />
                    @endunless
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">الوزن (جرام)</label>
                        <input type="number" step="0.001" min="0" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][weight_g]" value="{{ $lineType === 'weight_pool' ? ($line->weight_g ?? '') : '' }}" required class="{{ $field }} line-weight-g text-left tabular-nums" placeholder="0.000">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">التكلفة الإجمالية</label>
                        <input type="number" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" name="lines[{{ $li }}][cost]" value="{{ $lineType === 'weight_pool' ? ($line->cost ?? '') : '' }}" required class="{{ $field }} line-weight-cost text-left tabular-nums" placeholder="0.00">
                        {{-- سعر الذهب اليومي مرجعي فقط (مرحلة 8) — بدون أي تعبئة تلقائية لحقل التكلفة، التكلفة الفعلية تبقى يدوية بالكامل حسب القرار المعتمد. --}}
                        <p class="mt-1 hidden text-[10px] font-semibold text-slate-400" data-wp-cost-hint></p>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="mb-1 block text-xs font-medium text-slate-600">ملاحظة (اختياري)</label>
                    <textarea name="lines[{{ $li }}][description]" rows="2" class="{{ $field }}" placeholder="ملاحظة اختيارية...">{{ $lineType === 'weight_pool' ? ($line->description ?? '') : '' }}</textarea>
                </div>
            </section>
        </div>
    </div>
</div>
