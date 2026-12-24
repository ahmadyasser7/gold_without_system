@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $variantDefinitionOptions = $variantDefinitions->map(fn ($vd) => ['id' => $vd->id, 'label' => $vd->name.($vd->unit ? ' ('.$vd->unit.')' : '')])->values()->all();
@endphp

<div class="space-y-6">
    <div>
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]">
                <i data-lucide="gem" class="h-3.5 w-3.5"></i>
            </span>
            <h3 class="text-sm font-bold text-slate-800">البيانات الأساسية</h3>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <x-search-select name="category_id" label="الصنف" :required="true"
                    :selected="old('category_id', $item->category_id ?? '')"
                    :options="$categories->map(fn ($cat) => ['id' => $cat->id, 'label' => $cat->name])"
                    placeholder="اختر صنف..." searchPlaceholder="ابحث..." />
            </div>

            @if (\App\Support\DocumentEditFeatures::nameIsItemCode())
                {{-- مفتاح «اسم القطعة = رقمها»: الحقل مخفي والاسم المحفوظ لا يتغير من هذه الشاشة --}}
                <input type="hidden" name="name" value="{{ old('name', $item->name ?? '') }}">
            @else
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اسم القطعة</label>
                <input type="text" name="name" value="{{ old('name', $item->name ?? '') }}" class="{{ $field }}" placeholder="مثال: خاتم سوليتير">
            </div>
            @endif

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم إضافي</label>
                <input type="text" name="extra_number" value="{{ old('extra_number', $item->extra_number ?? '') }}" class="{{ $field }}">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">رقم الموديل</label>
                <input type="text" name="model_number" value="{{ old('model_number', $item->model_number ?? '') }}" class="{{ $field }}">
            </div>

            <div>
                <x-search-select name="warehouse_id" label="المستودع" :required="true"
                    :selected="old('warehouse_id', $item->warehouse_id ?? '')"
                    :options="$warehouses->map(fn ($wh) => ['id' => $wh->id, 'label' => $wh->name])"
                    placeholder="اختر مستودع..." searchPlaceholder="ابحث..." />
            </div>

            <div>
                <x-search-select name="condition" label="الحالة (جديد/مستعمل)" :required="true"
                    :selected="old('condition', $item->condition ?? 'new')"
                    :options="[['id' => 'new', 'label' => 'جديد'], ['id' => 'used', 'label' => 'مستعمل']]"
                    placeholder="اختر..." searchPlaceholder="ابحث..." />
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">العيار</label>
                <input type="text" name="karat" value="{{ old('karat', $item->karat ?? '') }}" class="{{ $field }}" placeholder="مثال: 21">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">النقاء</label>
                <input type="text" name="purity" value="{{ old('purity', $item->purity ?? '') }}" class="{{ $field }}" placeholder="مثال: VS1">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">اللون</label>
                <input type="text" name="color" value="{{ old('color', $item->color ?? '') }}" class="{{ $field }}" placeholder="مثال: أبيض أو D">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الوزن (جرام)</label>
                <input type="number" step="0.001" lang="en" dir="ltr" inputmode="decimal" name="weight_g" value="{{ old('weight_g', $item->weight_g ?? '') }}" class="{{ $field }} text-left tabular-nums">
            </div>
        </div>
    </div>

    <div>
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]">
                <i data-lucide="wallet" class="h-3.5 w-3.5"></i>
            </span>
            <h3 class="text-sm font-bold text-slate-800">التكلفة والتسعير</h3>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" data-item-price-editor>
            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                <div class="mb-2 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-slate-500 shadow-sm"><i data-lucide="package-check" class="h-3.5 w-3.5"></i></span>
                    <label class="block text-xs font-bold text-slate-700">التكلفة من المورد</label>
                </div>
                @php $costEditable = \App\Support\DocumentEditFeatures::itemCostEditable(); @endphp
                <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="cost" value="{{ old('cost', $item->cost ?? '') }}" required @unless ($costEditable) readonly title="تعديل التكلفة من هذه الشاشة معطّل (الإعدادات ← المميزات)" @endunless class="{{ $field }} item-cost text-left tabular-nums {{ $costEditable ? '' : 'cursor-not-allowed opacity-70' }}" placeholder="0.00">
                <p class="mt-1.5 text-[10px] text-slate-400">السعر الأساسي لشراء القطعة من المورد.</p>
            </div>
            @if (\App\Support\DocumentEditFeatures::showAdditionalCost())
            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                <div class="mb-2 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-slate-500 shadow-sm"><i data-lucide="truck" class="h-3.5 w-3.5"></i></span>
                    <label class="block text-xs font-bold text-slate-700">التكلفة الإضافية</label>
                </div>
                <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="additional_cost" value="{{ old('additional_cost', $item->additional_cost ?? 0) }}" class="{{ $field }} item-additional-cost text-left tabular-nums" placeholder="0.00">
                <p class="mt-1.5 text-[10px] text-slate-400">مثل الشحن والجمارك وأي مصاريف إضافية.</p>
            </div>
            @else
                {{-- مخفي بإعداد «مميزات»: تبقى القيمة المحفوظة --}}
                <input type="hidden" name="additional_cost" value="{{ old('additional_cost', $item->additional_cost ?? 0) }}" class="item-additional-cost">
            @endif
            <div class="rounded-2xl border border-[#A8B0BB]/30 bg-gradient-to-bl from-[#A8B0BB]/[0.07] to-white p-4">
                <div class="mb-2 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]"><i data-lucide="coins" class="h-3.5 w-3.5"></i></span>
                    <label class="block text-xs font-bold text-slate-700">سعر البيع</label>
                </div>
                <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="sell_price" value="{{ old('sell_price', $item->sell_price ?? '') }}" required class="{{ $field }} item-sell-price text-left tabular-nums" data-price-target="sell_price" placeholder="0.00">
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#A8B0BB]/20 pt-3">
                    <span class="text-[11px] font-bold text-slate-500">حاسبة سريعة</span>
                    @include('purchases._price-mini-calc', ['target' => 'sell_price'])
                </div>
            </div>
            <div class="rounded-2xl border border-[#14532D]/15 bg-gradient-to-bl from-[#14532D]/[0.045] to-white p-4">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]"><i data-lucide="credit-card" class="h-3.5 w-3.5"></i></span>
                        <label class="block text-xs font-bold text-slate-700">سعر الكرت</label>
                    </div>
                    <span class="rounded-md bg-slate-100 px-2 py-1 text-[9px] font-bold text-slate-400">اختياري</span>
                </div>
                <input type="number" step="0.01" lang="en" dir="ltr" inputmode="decimal" name="card_price" value="{{ old('card_price', $item->card_price ?? '') }}" class="{{ $field }} item-card-price text-left tabular-nums" data-price-target="card_price" placeholder="0.00">
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#14532D]/10 pt-3">
                    <span class="text-[11px] font-bold text-slate-500">حاسبة سريعة</span>
                    @include('purchases._price-mini-calc', ['target' => 'card_price'])
                </div>
            </div>
        </div>
        @if (isset($item))
            <p class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                التكلفة الكلية (محسوبة): <span class="font-bold text-slate-700">{{ number_format($item->total_cost, 2) }}</span> —
                الربح الإجمالي: <span class="font-bold text-[#14532D]">{{ number_format($item->sell_price - $item->cost, 2) }}</span> —
                الربح الفعلي: <span class="font-bold text-[#14532D]">{{ number_format($item->sell_price - $item->total_cost, 2) }}</span>
            </p>
        @endif
    </div>

    <div>
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]">
                <i data-lucide="diamond" class="h-3.5 w-3.5"></i>
            </span>
            <h3 class="text-sm font-bold text-slate-800">المتغيرات الديناميكية</h3>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <table class="w-full text-sm" id="variants-table">
                <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5">المتغير</th>
                        <th class="px-3 py-2.5">القيمة</th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody id="variants-body" class="divide-y divide-slate-100">
                    @if (isset($item))
                        @foreach ($item->variantValues as $vv)
                            <tr>
                                <td class="px-3 py-2">
                                    <x-search-select name="variants[{{ $loop->index }}][variant_definition_id]" label="المتغير" :hideLabel="true"
                                        :selected="$vv->variant_definition_id" :options="$variantDefinitionOptions"
                                        placeholder="اختر..." searchPlaceholder="ابحث..." />
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="variants[{{ $loop->index }}][value]" value="{{ $vv->value }}" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-sm">
                                </td>
                                <td class="px-3 py-2"><button type="button" class="remove-variant text-xs font-semibold text-red-500 hover:text-red-700">حذف</button></td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
        <button type="button" id="add-variant" class="mt-2.5 rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-[#A8B0BB] hover:text-[#14532D]">
            + إضافة متغير
        </button>

        <template id="variant-row-template">
            <tr>
                <td class="px-3 py-2">
                    <x-search-select name="variants[__i__][variant_definition_id]" label="المتغير" :hideLabel="true"
                        :options="$variantDefinitionOptions"
                        placeholder="اختر..." searchPlaceholder="ابحث..." />
                </td>
                <td class="px-3 py-2">
                    <input type="text" name="variants[__i__][value]" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-sm">
                </td>
                <td class="px-3 py-2"><button type="button" class="remove-variant text-xs font-semibold text-red-500 hover:text-red-700">حذف</button></td>
            </tr>
        </template>
    </div>

    <div>
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]">
                <i data-lucide="image" class="h-3.5 w-3.5"></i>
            </span>
            <h3 class="text-sm font-bold text-slate-800">الصور</h3>
        </div>
        @php
            $imageList = isset($item) ? $item->images : collect();
            // الصورة الرئيسية = أول صورة بالترتيب (نفس ما تعتمده القوائم والمستندات: images->first())
            $mainImageId = $imageList->first()?->id;
            $hasSeveralImages = $imageList->count() > 1;
        @endphp
        <div class="flex flex-wrap gap-3" data-item-images>
            @foreach ($imageList as $img)
                <div class="relative h-20 w-20" data-item-image data-image-id="{{ $img->id }}">
                    <button type="button" data-zoom-image="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" title="تكبير الصورة"
                        class="h-20 w-20 cursor-zoom-in overflow-hidden rounded-xl border border-slate-200 transition hover:border-[#A8B0BB]">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($img->path) }}" class="h-full w-full object-cover">
                    </button>
                    @if ($hasSeveralImages)
                        {{-- «invisible» لا «hidden» عمدًا: تبديل display بين hidden وflex يتعارض بين أصناف Tailwind --}}
                        <span data-main-chip class="pointer-events-none absolute inset-x-1 bottom-1 rounded-md bg-[#14532D] py-0.5 text-center text-[10px] font-bold leading-4 text-white {{ $img->id === $mainImageId ? '' : 'invisible' }}">
                            <i data-lucide="star" class="inline-block h-3 w-3 fill-current align-[-2px]"></i> رئيسية
                        </span>
                        <button type="button" data-set-main-image="{{ $img->id }}" title="تعيين كصورة رئيسية" aria-label="تعيين كصورة رئيسية"
                            class="absolute bottom-1 right-1 flex h-6 w-6 items-center justify-center rounded-full bg-white/95 text-amber-500 shadow ring-1 ring-slate-200 transition hover:bg-amber-50 {{ $img->id === $mainImageId ? 'invisible pointer-events-none' : '' }}">
                            <i data-lucide="star" class="h-3.5 w-3.5"></i>
                        </button>
                    @endif
                    {{-- زر الحذف مرتبط بنموذج حذف مستقل خارج هذا النموذج (items/edit.blade.php) عبر خاصية form --}}
                    <button type="submit" form="item-image-delete-{{ $img->id }}" title="حذف الصورة" aria-label="حذف الصورة" data-remove-item-image
                        class="absolute -left-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white text-red-600 shadow ring-1 ring-red-200 transition hover:bg-red-600 hover:text-white">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
            @endforeach
            <label title="إضافة صورة"
                class="flex h-20 w-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/50 text-slate-400 transition hover:border-[#14532D] hover:text-[#14532D] focus-within:border-[#14532D] focus-within:text-[#14532D]">
                <i data-lucide="image-plus" class="h-5 w-5"></i>
                <span class="text-[11px] font-semibold">إضافة صورة</span>
                <input type="file" name="images[]" multiple accept="image/*" class="sr-only" data-item-image-input>
            </label>
        </div>
        <div class="mt-3 hidden flex-wrap gap-3" data-image-previews></div>
        <p class="mt-2 hidden text-xs font-semibold text-[#14532D]" data-image-hint>الصور الجديدة لا تُحفظ إلا بعد الضغط على «حفظ» أسفل الصفحة.</p>
        @if ($hasSeveralImages)
            <input type="hidden" name="main_image_id" value="{{ $mainImageId }}" data-main-image-input>
            <p class="mt-2 text-xs text-slate-500">الصورة المعلَّمة «رئيسية» هي التي تظهر في القوائم والمستندات، والبقية فرعية. للتغيير اضغط ★ على الصورة المطلوبة.</p>
            <p class="mt-1 hidden text-xs font-semibold text-[#14532D]" data-main-hint>الصورة الرئيسية الجديدة لا تُحفظ إلا بعد الضغط على «حفظ» أسفل الصفحة.</p>
        @endif
        @if (isset($item) && $item->images->count())
            <dialog data-item-image-viewer class="w-full max-w-3xl rounded-2xl border-0 bg-transparent p-0 backdrop:bg-black/70">
                <div class="relative flex items-center justify-center rounded-2xl bg-white p-4 shadow-xl">
                    <button type="button" data-viewer-close aria-label="إغلاق" class="absolute left-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-lg font-bold text-slate-600 shadow hover:bg-white">&times;</button>
                    <button type="button" data-viewer-prev aria-label="السابق" class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-slate-700 shadow hover:bg-white">&rsaquo;</button>
                    <img src="" alt="" class="max-h-[80vh] max-w-full object-contain" data-viewer-img>
                    <button type="button" data-viewer-next aria-label="التالي" class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-slate-700 shadow hover:bg-white">&lsaquo;</button>
                </div>
            </dialog>
            <script>
                (function () {
                    var box = document.currentScript.parentNode;
                    var dlg = box.querySelector('[data-item-image-viewer]');
                    var imgs = Array.prototype.map.call(box.querySelectorAll('[data-zoom-image]'), function (b) { return b.getAttribute('data-zoom-image'); });
                    var viewer = dlg.querySelector('[data-viewer-img]');
                    var i = 0;
                    function show(n) { i = (n + imgs.length) % imgs.length; viewer.src = imgs[i]; }
                    box.querySelectorAll('[data-zoom-image]').forEach(function (b, n) {
                        b.addEventListener('click', function () { show(n); dlg.showModal(); });
                    });
                    dlg.querySelector('[data-viewer-prev]').addEventListener('click', function () { show(i - 1); });
                    dlg.querySelector('[data-viewer-next]').addEventListener('click', function () { show(i + 1); });
                    dlg.querySelector('[data-viewer-close]').addEventListener('click', function () { dlg.close(); });
                    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
                    dlg.addEventListener('keydown', function (e) {
                        if (e.key === 'ArrowRight') show(i - 1);
                        if (e.key === 'ArrowLeft') show(i + 1);
                    });
                })();
            </script>
        @endif
        <script>
            // تثبيت الصورة الرئيسية: يغيّر الحقل المخفي وعلامات الصور فقط، والحفظ الفعلي مع «حفظ» الرئيسي.
            (function () {
                var box = document.currentScript.parentNode;
                var input = box.querySelector('[data-main-image-input]');
                if (!input) return;
                var hint = box.querySelector('[data-main-hint]');
                var initial = String(input.value);

                function select(id) {
                    id = String(id);
                    input.value = id;
                    box.querySelectorAll('[data-item-image]').forEach(function (tile) {
                        var isMain = tile.getAttribute('data-image-id') === id;
                        var chip = tile.querySelector('[data-main-chip]');
                        var btn = tile.querySelector('[data-set-main-image]');
                        if (chip) chip.classList.toggle('invisible', !isMain);
                        if (btn) {
                            btn.classList.toggle('invisible', isMain);
                            btn.classList.toggle('pointer-events-none', isMain);
                        }
                    });
                    if (hint) hint.classList.toggle('hidden', id === initial);
                }

                box.querySelectorAll('[data-set-main-image]').forEach(function (btn) {
                    btn.addEventListener('click', function () { select(btn.getAttribute('data-set-main-image')); });
                });
            })();
        </script>
        <script>
            // معاينة الصور المختارة قبل الحفظ: تتراكم عبر عدة اختيارات ويمكن إزالة أي منها قبل الإرسال.
            (function () {
                var box = document.currentScript.parentNode;
                var input = box.querySelector('[data-item-image-input]');
                var wrap = box.querySelector('[data-image-previews]');
                var hint = box.querySelector('[data-image-hint]');
                if (!input || !wrap || !hint) return;
                var kept = [];
                var urls = [];

                function sync() {
                    try {
                        var dt = new DataTransfer();
                        kept.forEach(function (f) { dt.items.add(f); });
                        input.files = dt.files;
                    } catch (err) { /* متصفح قديم بلا DataTransfer: يبقى الاختيار الأخير فقط */ }
                }

                function render() {
                    urls.forEach(function (u) { URL.revokeObjectURL(u); });
                    urls = [];
                    wrap.innerHTML = '';
                    var has = kept.length > 0;
                    wrap.classList.toggle('hidden', !has);
                    wrap.classList.toggle('flex', has);
                    hint.classList.toggle('hidden', !has);
                    kept.forEach(function (file, n) {
                        var url = URL.createObjectURL(file);
                        urls.push(url);
                        var cell = document.createElement('div');
                        cell.className = 'relative h-20 w-20';
                        var img = document.createElement('img');
                        img.src = url;
                        img.alt = '';
                        img.className = 'h-full w-full rounded-xl border-2 border-dashed border-[#14532D]/40 object-cover';
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.title = 'إزالة من القائمة';
                        rm.setAttribute('aria-label', 'إزالة الصورة من القائمة');
                        rm.setAttribute('data-remove-new-image', '');
                        rm.className = 'absolute -left-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white text-base font-bold leading-none text-slate-600 shadow ring-1 ring-slate-200 transition hover:bg-slate-100';
                        rm.textContent = '×';
                        rm.addEventListener('click', function () {
                            kept.splice(n, 1);
                            sync();
                            render();
                        });
                        cell.appendChild(img);
                        cell.appendChild(rm);
                        wrap.appendChild(cell);
                    });
                }

                input.addEventListener('change', function () {
                    kept = kept.concat(Array.prototype.slice.call(input.files || []));
                    sync();
                    render();
                });
            })();
        </script>
    </div>

    <div>
        <div class="mb-3 flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#14532D]/[0.07] text-[#14532D]">
                <i data-lucide="layout-grid" class="h-3.5 w-3.5"></i>
            </span>
            <h3 class="text-sm font-bold text-slate-800">إعدادات المتجر الإلكتروني</h3>
        </div>
        <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="show_in_store" value="1" class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ old('show_in_store', $item->show_in_store ?? false) ? 'checked' : '' }}>
                تظهر بالمتجر
            </label>
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="is_featured" value="1" class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ old('is_featured', $item->is_featured ?? false) ? 'checked' : '' }}>
                مميزة
            </label>
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                <input type="checkbox" name="is_private" value="1" class="h-4 w-4 rounded border-slate-300 text-[#14532D] focus:ring-[#A8B0BB]" {{ old('is_private', $item->is_private ?? false) ? 'checked' : '' }}>
                خاصة (تحتاج كود دخول)
            </label>
        </div>
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold text-slate-600">الوصف</label>
        <textarea name="description" rows="3" class="{{ $field }}">{{ old('description', $item->description ?? '') }}</textarea>
    </div>
</div>

<div class="mt-6 flex items-center gap-2">
    <button type="submit"
        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#14532D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#0F4427] focus:outline-none focus:ring-4 focus:ring-[#14532D]/15">
        حفظ
    </button>
    <a href="{{ route('items.index') }}"
        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
        إلغاء
    </a>
</div>

<script>
    (function () {
        var editor = document.querySelector('[data-item-price-editor]');
        if (!editor) return;

        function setActiveToggle(group, activeBtn) {
            group.querySelectorAll('button').forEach(function (btn) {
                var active = btn === activeBtn;
                btn.classList.toggle('bg-[#14532D]', active);
                btn.classList.toggle('text-[#CDD3DA]', active);
            });
        }

        function syncControls(calcRoot) {
            var copyingSellPrice = calcRoot.dataset.mode === 'copy_sell';
            var valueInput = calcRoot.querySelector('.calc-value-input');
            var baseGroup = calcRoot.querySelector('.calc-base-group');
            if (valueInput) {
                valueInput.disabled = copyingSellPrice;
                valueInput.classList.toggle('opacity-40', copyingSellPrice);
            }
            if (baseGroup) {
                baseGroup.classList.toggle('pointer-events-none', copyingSellPrice);
                baseGroup.classList.toggle('opacity-40', copyingSellPrice);
            }
        }

        function recompute(calcRoot) {
            var mode = calcRoot.dataset.mode || 'multiply';
            var valueInput = calcRoot.querySelector('.calc-value-input');
            if (mode !== 'copy_sell' && valueInput.value === '') return;

            var sellPriceInput = editor.querySelector('.item-sell-price');
            var targetInput = editor.querySelector('[data-price-target="' + calcRoot.dataset.priceTarget + '"]');
            if (mode === 'copy_sell' && (!sellPriceInput || sellPriceInput.value === '')) {
                if (targetInput) targetInput.value = '';
                return;
            }

            var value = parseFloat(valueInput.value) || 0;
            var cost = parseFloat(editor.querySelector('.item-cost').value) || 0;
            var additionalCost = parseFloat(editor.querySelector('.item-additional-cost').value) || 0;
            var baseAmount = calcRoot.dataset.base === 'total_cost' ? cost + additionalCost : cost;
            var result = mode === 'copy_sell'
                ? (parseFloat(sellPriceInput.value) || 0)
                : (mode === 'percent' ? baseAmount * (1 + value / 100) : baseAmount * value);
            if (targetInput) {
                targetInput.value = Math.round(result * 100) / 100;

                if (calcRoot.dataset.priceTarget === 'sell_price') {
                    var cardCalc = editor.querySelector('.price-mini-calc[data-price-target="card_price"]');
                    if (cardCalc && cardCalc.dataset.mode === 'copy_sell') {
                        recompute(cardCalc);
                    }
                }
            }
        }

        editor.querySelectorAll('.price-mini-calc').forEach(function (calcRoot) {
            syncControls(calcRoot);
            if (calcRoot.dataset.mode === 'copy_sell') recompute(calcRoot);
        });

        editor.addEventListener('click', function (event) {
            var modeBtn = event.target.closest('.calc-mode-btn');
            var baseBtn = event.target.closest('.calc-base-btn');
            if (modeBtn) {
                var calcRoot = modeBtn.closest('.price-mini-calc');
                calcRoot.dataset.mode = modeBtn.dataset.mode;
                setActiveToggle(modeBtn.parentElement, modeBtn);
                syncControls(calcRoot);
                recompute(calcRoot);
            } else if (baseBtn) {
                var calcRoot = baseBtn.closest('.price-mini-calc');
                calcRoot.dataset.base = baseBtn.dataset.base;
                setActiveToggle(baseBtn.parentElement, baseBtn);
                recompute(calcRoot);
            }
        });

        editor.addEventListener('input', function (event) {
            if (event.target.classList.contains('calc-value-input')) {
                recompute(event.target.closest('.price-mini-calc'));
            }
            if (event.target.classList.contains('item-cost') || event.target.classList.contains('item-additional-cost')) {
                editor.querySelectorAll('.price-mini-calc').forEach(recompute);
            }
            if (event.target.classList.contains('item-sell-price')) {
                var cardCalc = editor.querySelector('.price-mini-calc[data-price-target="card_price"]');
                if (cardCalc && cardCalc.dataset.mode === 'copy_sell') recompute(cardCalc);
            }
        });
    })();

    (function () {
        var body = document.getElementById('variants-body');
        var template = document.getElementById('variant-row-template');
        var addBtn = document.getElementById('add-variant');
        var counter = {{ isset($item) ? $item->variantValues->count() : 0 }};

        function addRow() {
            var html = template.innerHTML.replaceAll('__i__', counter++);
            var wrapper = document.createElement('tbody');
            wrapper.innerHTML = html;
            body.appendChild(wrapper.firstElementChild);
            if (window.lucide) window.lucide.createIcons();
            if (window.bindSearchSelects) window.bindSearchSelects();
        }

        addBtn.addEventListener('click', addRow);
        body.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-variant')) {
                e.target.closest('tr').remove();
            }
        });
    })();
</script>
