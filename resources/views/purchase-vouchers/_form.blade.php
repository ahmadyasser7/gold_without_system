{{--
    معالج إنشاء/تعديل سند الشراء — ثلاث خطوات بنفس الصفحة (تنقّل JS فقط)، والإرسال مرة واحدة
    بالنهاية حتى لا تتكوّن مسودات ناقصة أو صور يتيمة:
    1) بيانات العميل (مسجل أو نقدي)  2) القطع (بطاقة فاتورة الشراء) + صور الهوية  3) حفظ / معاينة.
    $voucher = null عند الإنشاء.
--}}
@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600';

    $customerType = old('customer_type', $voucher->customer_type ?? \App\Models\PurchaseVoucher::TYPE_REGISTERED);
    $selectedCustomerId = old('customer_id', $voucher->customer_id ?? null);
    $selectedCustomer = $selectedCustomerId ? \App\Models\Customer::find($selectedCustomerId) : null;

    $existingImages = $voucher ? $voucher->images()->get()->keyBy('id') : collect();

    // أسطر القطع لبطاقة فاتورة الشراء المشتركة (purchases/_line-card): من old() بعد خطأ، أو قطع السند عند التعديل
    if (is_array(old('lines'))) {
        $categoryNames = \App\Models\ProductCategory::pluck('name', 'id');
        $existingLines = collect(old('lines'))->map(fn ($row) => (object) [
            'id' => $row['id'] ?? null,
            'category_id' => $row['category_id'] ?? null,
            'category' => ! empty($row['category_id']) && $categoryNames->has($row['category_id']) ? (object) ['name' => $categoryNames[$row['category_id']]] : null,
            'name' => $row['name'] ?? null,
            'extra_number' => $row['extra_number'] ?? null,
            'model_number' => $row['model_number'] ?? null,
            'karat' => $row['karat'] ?? null,
            'purity' => $row['purity'] ?? null,
            'color' => $row['color'] ?? null,
            'weight_g' => $row['weight_g'] ?? null,
            'cost' => $row['cost'] ?? null,
            'additional_cost' => $row['additional_cost'] ?? null,
            'sell_price' => $row['sell_price'] ?? null,
            'card_price' => $row['card_price'] ?? null,
            'condition' => $row['condition'] ?? 'new',
            'description' => $row['description'] ?? null,
            'variantValues' => collect($row['variants'] ?? [])->map(fn ($v) => (object) ['variant_definition_id' => $v['variant_definition_id'] ?? null, 'value' => $v['value'] ?? null]),
            'images' => collect($row['keep_image_ids'] ?? [])->map(fn ($id) => $existingImages->get((int) $id))->filter()->values(),
        ])->values();
    } else {
        $existingLines = $voucher ? $voucher->items : collect();
    }

    $idImages = is_array(old('keep_id_image_ids'))
        ? collect(old('keep_id_image_ids'))->map(fn ($id) => $existingImages->get((int) $id))->filter()->values()
        : ($voucher ? $voucher->idImages : collect());

    $stepOneKeys = ['customer_type', 'customer_id', 'customer_name', 'customer_phone', 'customer_id_number', 'customer_nationality_country_id', 'customer_birth_date', 'voucher_date', 'notes'];
    $voucherImageUrl = $voucher ? fn ($image) => route('purchase-vouchers.image', [$voucher, $image]) : null;
    $errorStep = 1;
    if ($errors->any()) {
        $errorStep = collect($errors->keys())->contains(fn ($key) => in_array($key, $stepOneKeys, true)) ? 1 : 2;
    }
    $steps = [1 => 'بيانات العميل', 2 => 'القطع وصور الهوية', 3 => 'الحفظ'];

    // حدود PHP الفعلية: max_file_uploads يُسقط الملفات الزائدة بصمت، وpost_max_size يرمي 413 ويضيّع الفورم
    $iniBytes = function (string $value): int {
        $value = trim($value);
        $number = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    };
    $maxUploadFiles = max(1, (int) ini_get('max_file_uploads'));
    $maxPostBytes = $iniBytes((string) ini_get('post_max_size')) ?: 8 * 1024 ** 2;
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <p class="mt-2 text-xs text-red-600">ملاحظة: الصور الجديدة لا تُحفظ عند وجود خطأ — أعد اختيارها قبل الحفظ.</p>
    </div>
@endif

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" id="pvWizard" data-initial-step="{{ $errorStep }}"
    data-max-files="{{ $maxUploadFiles }}" data-max-post-bytes="{{ $maxPostBytes }}" novalidate>
    @csrf
    @if ($voucher)
        @method('PUT')
    @endif
    <input type="hidden" name="after_save" value="index" data-after-save>

    {{-- مؤشر الخطوات --}}
    <ol class="mb-5 grid grid-cols-3 gap-2 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm">
        @foreach ($steps as $n => $stepLabel)
            <li data-step-indicator="{{ $n }}" class="flex items-center justify-center gap-2 rounded-xl px-2 py-2.5 text-center text-xs font-bold text-slate-400 transition sm:justify-start sm:px-3.5 sm:text-sm">
                <span data-step-number class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-extrabold">{{ $n }}</span>
                <span class="hidden sm:inline">{{ $stepLabel }}</span>
            </li>
        @endforeach
    </ol>

    {{-- الخطوة 1: بيانات العميل --}}
    <section data-step="1" class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="user" class="h-4 w-4"></i></span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">بيانات العميل</h2>
                <p class="text-[11px] text-slate-400">اختر عميلًا مسجلًا أو أدخل بيانات عميل نقدي يدويًا</p>
            </div>
        </div>

        <div class="mb-4">
            <label class="{{ $label }}">نوع العميل <span class="text-red-500">*</span></label>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1" data-customer-type-group>
                <button type="button" data-customer-type-btn="registered" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition">
                    <i data-lucide="user-check" class="h-3.5 w-3.5"></i> عميل مسجل
                </button>
                <button type="button" data-customer-type-btn="cash" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition">
                    <i data-lucide="banknote" class="h-3.5 w-3.5"></i> عميل نقدي
                </button>
            </div>
            <input type="hidden" name="customer_type" value="{{ $customerType }}" data-customer-type>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div data-registered-fields class="sm:col-span-2">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @include('partials._party-search-field', [
                        'fieldKey' => 'pv_customer',
                        'singleType' => 'customer',
                        'hiddenTypeName' => 'customer_lookup_type',
                        'hiddenIdName' => 'customer_id',
                        'customerSearchUrl' => route('customers.search'),
                        'selected' => $selectedCustomer ? ['id' => $selectedCustomer->id, 'name' => $selectedCustomer->name, 'number' => $selectedCustomer->number] : null,
                        'showQuickAdd' => true,
                    ])
                </div>
                <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="customer_id">اختر العميل المسجل.</p>
            </div>

            <div data-cash-fields>
                <label for="pv_customer_name" class="{{ $label }}">اسم العميل <span class="text-red-500">*</span></label>
                <input type="text" id="pv_customer_name" name="customer_name" value="{{ old('customer_name', $voucher->customer_name ?? '') }}" maxlength="150" class="{{ $field }}" placeholder="الاسم كما في الهوية">
                <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="customer_name">اكتب اسم العميل.</p>
            </div>

            <div data-cash-fields>
                <label for="pv_customer_phone" class="{{ $label }}">رقم الجوال <span class="text-red-500">*</span></label>
                <input type="tel" id="pv_customer_phone" name="customer_phone" value="{{ old('customer_phone', $voucher->customer_phone ?? '') }}" maxlength="30" lang="en" dir="ltr" inputmode="tel" class="{{ $field }} text-left tabular-nums" placeholder="05xxxxxxxx">
                <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="customer_phone">اكتب رقم جوال العميل.</p>
            </div>

            <div>
                <label for="pv_id_number" class="{{ $label }}">رقم الهوية <span class="text-red-500">*</span></label>
                <input type="text" id="pv_id_number" name="customer_id_number" value="{{ old('customer_id_number', $voucher->customer_id_number ?? '') }}" maxlength="30" lang="en" dir="ltr" inputmode="numeric" class="{{ $field }} text-left tabular-nums" placeholder="1xxxxxxxxx">
                <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="customer_id_number">اكتب رقم هوية العميل.</p>
            </div>

            <div>
                <x-search-select name="customer_nationality_country_id" id="pv_nationality" label="الجنسية *"
                    :selected="old('customer_nationality_country_id', $voucher->customer_nationality_country_id ?? '')"
                    :options="($countries ?? collect())->map(fn ($c) => ['id' => $c->id, 'label' => $c->country_name_ar])"
                    placeholder="اختر الجنسية..." searchPlaceholder="ابحث..." />
                <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="customer_nationality_country_id">اختر جنسية العميل.</p>
            </div>

            <div>
                <label for="pv_birth_date" class="{{ $label }}">تاريخ الميلاد <span class="text-[11px] font-normal text-slate-400">(اختياري)</span></label>
                <input type="date" id="pv_birth_date" name="customer_birth_date" value="{{ old('customer_birth_date', isset($voucher) ? $voucher->customer_birth_date?->format('Y-m-d') : '') }}" max="{{ now()->format('Y-m-d') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="pv_date" class="{{ $label }}">تاريخ السند <span class="text-red-500">*</span></label>
                <input type="date" id="pv_date" name="voucher_date" value="{{ old('voucher_date', isset($voucher) ? $voucher->voucher_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required class="{{ $field }}">
            </div>

            <div class="sm:col-span-2">
                <label for="pv_notes" class="{{ $label }}">ملاحظات</label>
                <textarea id="pv_notes" name="notes" rows="2" maxlength="2000" class="{{ $field }}" placeholder="اختياري">{{ old('notes', $voucher->notes ?? '') }}</textarea>
            </div>
        </div>
    </section>

    {{-- الخطوة 2: صور القطع والهوية --}}
    <section data-step="2" class="hidden space-y-5">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <p class="mb-3 text-[11px] leading-5 text-slate-500">نفس بيانات قطعة فاتورة الشراء — تنتقل كما هي عند «إنشاء فاتورة شراء» من السند. الصنف والوزن والتكلفة وصورة واحدة على الأقل إلزامية لكل قطعة. المستودع لا يُحدَّد هنا: يُختار لاحقًا عند «إنشاء فاتورة شراء» من السند.</p>
            <div class="mb-3 hidden rounded-xl bg-red-50 px-3.5 py-3 text-xs font-semibold leading-6 text-red-700" role="alert" data-lines-error></div>
            @php(view()->share('forceSerializedLines', true))
            @include('purchases._line-repeater', [
                'existingLines' => $existingLines,
                'lineImageUrl' => $voucherImageUrl,
                'withLineIds' => true,
                'hideWarehouse' => true,
            ])
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5" data-id-images-card>
            <div class="mb-3 flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="id-card" class="h-4 w-4"></i></span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">صورة هوية العميل <span class="text-red-500">*</span></h2>
                    <p class="text-[11px] text-slate-400">يمكنك إضافة الوجه والظهر. تظهر مموّهة في رابط المشاركة حتى يُدخل العميل رمزه.</p>
                </div>
            </div>
            <div data-image-drop-root data-max-images="5">
                <div class="mb-3 flex flex-wrap gap-3" data-previews>
                    @foreach ($idImages as $img)
                        <div class="group/img relative" data-existing-image>
                            <img src="{{ $voucherImageUrl($img) }}" alt="صورة الهوية" class="h-20 w-20 rounded-xl border border-slate-200 object-cover shadow-sm">
                            <input type="hidden" name="keep_id_image_ids[]" value="{{ $img->id }}">
                            <button type="button" data-remove-image class="absolute -top-1.5 -right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-white shadow transition hover:bg-red-600" title="حذف الصورة" aria-label="حذف الصورة">
                                <i data-lucide="x" class="h-3.5 w-3.5"></i>
                            </button>
                        </div>
                    @endforeach
                </div>
                @include('purchase-vouchers._dropzone', ['name' => 'id_images[]', 'hint' => 'اسحب صورة الهوية هنا أو اضغط للاختيار'])
            </div>
            <p class="mt-1.5 hidden text-xs font-semibold text-red-600" data-error-for="id_images">أضف صورة هوية العميل.</p>
        </div>
    </section>

    {{-- الخطوة 3: الحفظ --}}
    <section data-step="3" class="hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7F1D2D]/[0.07] text-[#7F1D2D]"><i data-lucide="clipboard-check" class="h-4 w-4"></i></span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">مراجعة وحفظ</h2>
                <p class="text-[11px] text-slate-400">راجع الملخص ثم احفظ السند أو احفظه واعرض المعاينة</p>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[11px] font-medium text-slate-500">العميل</dt>
                <dd class="mt-1 truncate text-sm font-bold text-slate-800" data-summary="customer">—</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[11px] font-medium text-slate-500">النوع</dt>
                <dd class="mt-1 text-sm font-bold text-slate-800" data-summary="type">—</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[11px] font-medium text-slate-500">عدد القطع</dt>
                <dd class="mt-1 text-sm font-bold text-slate-800" data-summary="items">0</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-[11px] font-medium text-slate-500">صور الهوية</dt>
                <dd class="mt-1 text-sm font-bold text-slate-800" data-summary="id_images">0</dd>
            </div>
        </dl>

        <p class="mt-4 hidden rounded-xl bg-red-50 px-3.5 py-3 text-xs font-semibold leading-6 text-red-700" role="alert" data-upload-limit-error></p>

        <div class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <button type="submit" data-submit="index"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15 disabled:cursor-wait disabled:opacity-60">
                <i data-lucide="save" class="h-4 w-4"></i>
                حفظ
            </button>
            <button type="submit" data-submit="preview"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#7F1D2D]/25 bg-white px-5 py-3 text-sm font-bold text-[#7F1D2D] transition hover:bg-[#7F1D2D]/[0.04] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/10 disabled:cursor-wait disabled:opacity-60">
                <i data-lucide="eye" class="h-4 w-4"></i>
                معاينة
            </button>
        </div>
        <p class="mt-2 text-center text-[11px] text-slate-400">«معاينة» تحفظ السند ثم تفتحه للعرض والطباعة والمشاركة.</p>
    </section>

    {{-- أزرار التنقل بين الخطوات --}}
    <div class="mt-5 flex items-center justify-between gap-3">
        <button type="button" data-prev class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
            <i data-lucide="arrow-right" class="h-4 w-4"></i>
            السابق
        </button>
        <button type="button" data-next class="inline-flex items-center gap-2 rounded-xl bg-[#7F1D2D] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#681825] focus:outline-none focus:ring-4 focus:ring-[#7F1D2D]/15">
            التالي
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </button>
    </div>
</form>


<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pvWizard');
    if (!form) return;

    var current = parseInt(form.dataset.initialStep, 10) || 1;
    var steps = form.querySelectorAll('[data-step]');
    var prevBtn = form.querySelector('[data-prev]');
    var nextBtn = form.querySelector('[data-next]');
    var typeInput = form.querySelector('[data-customer-type]');
    var customerIdInput = document.getElementById('pv_customer_id');
    var customerSearchInput = document.getElementById('pv_customer_search');
    var nameInput = document.getElementById('pv_customer_name');

    function icons() { if (window.lucide) window.lucide.createIcons(); }

    // عدد عمليات تصغير الصور الجارية — التنقل والحفظ معطّلان حتى تنتهي كي لا تُرسل الصور ناقصة
    var pendingShrinks = 0;
    function setPending(delta) {
        pendingShrinks += delta;
        var busy = pendingShrinks > 0;
        form.querySelectorAll('[data-next], [data-submit]').forEach(function (b) {
            b.disabled = busy;
            b.classList.toggle('opacity-60', busy);
            b.classList.toggle('cursor-wait', busy);
        });
    }

    // ---------- نوع العميل ----------
    function applyCustomerType() {
        var type = typeInput.value === 'cash' ? 'cash' : 'registered';
        form.querySelectorAll('[data-customer-type-btn]').forEach(function (btn) {
            var active = btn.dataset.customerTypeBtn === type;
            btn.classList.toggle('bg-[#7F1D2D]', active);
            btn.classList.toggle('text-[#CDD3DA]', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-slate-500', !active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        form.querySelectorAll('[data-registered-fields]').forEach(function (el) { el.classList.toggle('hidden', type !== 'registered'); });
        form.querySelectorAll('[data-cash-fields]').forEach(function (el) { el.classList.toggle('hidden', type !== 'cash'); });
    }
    form.querySelectorAll('[data-customer-type-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            typeInput.value = btn.dataset.customerTypeBtn;
            applyCustomerType();
            clearErrors();
        });
    });

    // ---------- تصغير الصور بالمتصفح قبل الرفع ----------
    // صور الجوال 3–8MB؛ الخادم يصغّرها لـ1600px على أي حال، فالتصغير هنا لا ينقص الجودة لكنه يمنع
    // تجاوز post_max_size (413 يضيّع الفورم). createImageBitmap يطبّق اتجاه EXIF أيضًا.
    var MAX_SIDE = 1600;
    function shrinkImage(file) {
        if (!window.createImageBitmap || !HTMLCanvasElement.prototype.toBlob) return Promise.resolve(file);
        return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
            var scale = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
            if (scale === 1 && file.size < 1024 * 1024) { if (bmp.close) bmp.close(); return file; }
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(bmp.width * scale);
            canvas.height = Math.round(bmp.height * scale);
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(bmp, 0, 0, canvas.width, canvas.height);
            if (bmp.close) bmp.close();
            return new Promise(function (resolve) {
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) { resolve(file); return; }
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.85);
            });
        }).catch(function () { return file; });
    }

    // ---------- رفع الصور (تجميع عدة اختيارات + حذف صورة بعينها) ----------
    function bindDropRoot(root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';
        var input = root.querySelector('input[type=file]');
        var drop = root.querySelector('[data-drop]');
        var previews = root.querySelector('[data-previews]');
        var files = [];

        function sync() {
            var dt = new DataTransfer();
            files.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            previews.querySelectorAll('[data-new-image]').forEach(function (el) { el.remove(); });
            files.forEach(function (file, i) {
                var wrap = document.createElement('div');
                wrap.className = 'relative';
                wrap.setAttribute('data-new-image', '');
                var img = document.createElement('img');
                img.className = 'h-20 w-20 rounded-xl border-2 border-[#A8B0BB]/60 object-cover shadow-sm';
                img.alt = file.name;
                img.src = URL.createObjectURL(file);
                var rm = document.createElement('button');
                rm.type = 'button';
                rm.className = 'absolute -top-1.5 -right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-xs font-bold text-white shadow transition hover:bg-red-600';
                rm.title = 'حذف الصورة';
                rm.setAttribute('aria-label', 'حذف الصورة');
                rm.textContent = '×';
                rm.addEventListener('click', function () { files.splice(i, 1); sync(); refreshSummary(); });
                wrap.appendChild(img);
                wrap.appendChild(rm);
                previews.appendChild(wrap);
            });
        }

        var maxImages = parseInt(root.dataset.maxImages || '10', 10);
        var limitMsg = document.createElement('p');
        limitMsg.className = 'mt-1.5 hidden text-xs font-semibold text-amber-700';
        limitMsg.setAttribute('role', 'status');
        drop.insertAdjacentElement('afterend', limitMsg);

        function add(list) {
            var picked = Array.prototype.filter.call(list, function (f) { return f.type && f.type.indexOf('image/') === 0; });
            var room = maxImages - (files.length + previews.querySelectorAll('[data-existing-image]').length);
            limitMsg.classList.add('hidden');
            if (picked.length > room) {
                limitMsg.textContent = 'الحد الأقصى ' + maxImages + ' صور هنا — أُضيف ' + Math.max(room, 0) + ' فقط.';
                limitMsg.classList.remove('hidden');
                picked = picked.slice(0, Math.max(room, 0));
            }
            if (!picked.length) return;
            drop.classList.add('opacity-60', 'pointer-events-none');
            setPending(1);
            Promise.all(picked.map(shrinkImage)).then(function (shrunk) {
                shrunk.forEach(function (f) { files.push(f); });
                sync();
                clearErrors();
                refreshSummary();
            }).finally(function () {
                drop.classList.remove('opacity-60', 'pointer-events-none');
                setPending(-1);
            });
        }

        input.addEventListener('change', function () {
            var picked = Array.prototype.slice.call(input.files);
            input.value = '';
            add(picked);
        });
        ['dragenter', 'dragover'].forEach(function (ev) {
            drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('border-[#A8B0BB]', 'bg-[#A8B0BB]/[0.06]'); });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('border-[#A8B0BB]', 'bg-[#A8B0BB]/[0.06]'); });
        });
        drop.addEventListener('drop', function (e) { if (e.dataTransfer) add(e.dataTransfer.files); });

        root.imageCount = function () {
            return files.length + previews.querySelectorAll('[data-existing-image]').length;
        };
    }

    form.addEventListener('click', function (e) {
        var rmExisting = e.target.closest('[data-remove-image]');
        if (rmExisting) {
            rmExisting.closest('[data-existing-image]').remove();
            refreshSummary();
        }
    });

    form.querySelectorAll('[data-image-drop-root]').forEach(bindDropRoot);

    // صور بطاقات القطع (مكرر فاتورة الشراء): تصغير قبل أن يراها المكرر، وحد 10 صور للقطعة.
    // الالتقاط على مستوى الفورم يسبق مستمع المكرر؛ بعد التصغير نعيد إطلاق change ليعرض المعاينة.
    var MAX_LINE_IMAGES = 10;
    form.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.classList || !input.classList.contains('line-images-input')) return;
        if (input.dataset.shrunk === '1') { input.dataset.shrunk = ''; return; }
        e.stopPropagation();
        var card = input.closest('.line-card');
        var existing = card.querySelectorAll('[data-existing-image-wrap]').length;
        var picked = Array.prototype.filter.call(input.files, function (f) { return f.type && f.type.indexOf('image/') === 0; });
        var room = Math.max(MAX_LINE_IMAGES - existing, 0);
        var note = card.querySelector('[data-line-image-limit]');
        if (!note) {
            note = document.createElement('p');
            note.className = 'mt-1.5 text-xs font-semibold text-amber-700';
            note.setAttribute('data-line-image-limit', '');
            note.setAttribute('role', 'status');
            input.closest('label').insertAdjacentElement('afterend', note);
        }
        note.textContent = picked.length > room ? 'الحد الأقصى ' + MAX_LINE_IMAGES + ' صور للقطعة — أُضيف ' + room + ' فقط.' : '';
        picked = picked.slice(0, room);
        setPending(1);
        Promise.all(picked.map(shrinkImage)).then(function (shrunk) {
            var dt = new DataTransfer();
            shrunk.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            input.dataset.shrunk = '1';
            input.dispatchEvent(new Event('change', { bubbles: true }));
            clearErrors();
            refreshSummary();
        }).finally(function () { setPending(-1); });
    }, true);

    function lineImageCount(card) {
        var input = card.querySelector('.line-images-input');
        return card.querySelectorAll('[data-existing-image-wrap]').length + (input ? input.files.length : 0);
    }

    // ---------- التحقق لكل خطوة ----------
    var linesError = form.querySelector('[data-lines-error]');
    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach(function (el) { el.classList.add('hidden'); });
        linesError.classList.add('hidden');
        form.querySelectorAll('.line-card.ring-red-100').forEach(function (c) { c.classList.remove('border-red-300', 'ring-2', 'ring-red-100'); });
    }

    function showError(el) {
        if (!el) return;
        el.classList.remove('hidden');
    }

    function validateStep(step) {
        clearErrors();
        var ok = true, firstBad = null;
        if (step === 1) {
            if (typeInput.value === 'cash') {
                if (!nameInput.value.trim()) { ok = false; showError(form.querySelector('[data-error-for="customer_name"]')); firstBad = firstBad || nameInput; }
                var phoneInput = document.getElementById('pv_customer_phone');
                if (!phoneInput.value.trim()) { ok = false; showError(form.querySelector('[data-error-for="customer_phone"]')); firstBad = firstBad || phoneInput; }
            } else if (!customerIdInput || !customerIdInput.value) {
                ok = false; showError(form.querySelector('[data-error-for="customer_id"]')); firstBad = firstBad || customerSearchInput;
            }
            var idNumberInput = document.getElementById('pv_id_number');
            if (!idNumberInput.value.trim()) { ok = false; showError(form.querySelector('[data-error-for="customer_id_number"]')); firstBad = firstBad || idNumberInput; }
            var nationalityInput = form.querySelector('[name="customer_nationality_country_id"]');
            if (!nationalityInput || !nationalityInput.value) { ok = false; showError(form.querySelector('[data-error-for="customer_nationality_country_id"]')); firstBad = firstBad || document.getElementById('pv_nationality'); }
            var date = document.getElementById('pv_date');
            if (!date.value) { ok = false; firstBad = firstBad || date; date.reportValidity(); }
        }
        if (step === 2) {
            var problems = [];
            form.querySelectorAll('#lines-container .line-card').forEach(function (card, i) {
                var missing = [];
                function val(sel) { var el = card.querySelector(sel); return el ? String(el.value).trim() : ''; }
                if (!val('[name$="[category_id]"]')) missing.push('الصنف');
                if (val('[name$="[weight_g]"]') === '') missing.push('الوزن');
                if (val('[name$="[cost]"]') === '') missing.push('التكلفة');
                if (!lineImageCount(card)) missing.push('صورة واحدة على الأقل');
                if (missing.length) {
                    ok = false;
                    problems.push('القطعة ' + (i + 1) + ': ' + missing.join('، '));
                    card.classList.add('border-red-300', 'ring-2', 'ring-red-100');
                    var body = card.querySelector('.line-card-body');
                    if (body && body.classList.contains('hidden')) card.querySelector('[data-toggle-line-card]').click();
                    firstBad = firstBad || card;
                }
            });
            if (problems.length) {
                linesError.innerHTML = '';
                var title = document.createElement('p');
                title.textContent = 'أكمل بيانات القطع:';
                linesError.appendChild(title);
                problems.forEach(function (t) { var li = document.createElement('p'); li.textContent = '• ' + t; linesError.appendChild(li); });
                linesError.classList.remove('hidden');
            }
            var idRoot = form.querySelector('[data-id-images-card] [data-image-drop-root]');
            if (!idRoot.imageCount()) { ok = false; showError(form.querySelector('[data-error-for="id_images"]')); firstBad = firstBad || idRoot; }
        }
        if (firstBad) {
            firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (firstBad.focus) firstBad.focus({ preventScroll: true });
        }
        return ok;
    }

    // ---------- التنقل ----------
    function refreshSummary() {
        var isCash = typeInput.value === 'cash';
        var name = isCash ? nameInput.value.trim() : (customerIdInput && customerIdInput.value ? (form.querySelector('[data-party-selected-name]') || {}).textContent : '');
        form.querySelector('[data-summary="customer"]').textContent = name || '—';
        form.querySelector('[data-summary="type"]').textContent = isCash ? 'عميل نقدي' : 'عميل مسجل';
        form.querySelector('[data-summary="items"]').textContent = form.querySelectorAll('#lines-container .line-card').length;
        var idRoot = form.querySelector('[data-id-images-card] [data-image-drop-root]');
        form.querySelector('[data-summary="id_images"]').textContent = idRoot.imageCount ? idRoot.imageCount() : 0;
    }

    function show(step) {
        current = step;
        steps.forEach(function (el) { el.classList.toggle('hidden', parseInt(el.dataset.step, 10) !== step); });
        form.querySelectorAll('[data-step-indicator]').forEach(function (el) {
            var n = parseInt(el.dataset.stepIndicator, 10);
            var num = el.querySelector('[data-step-number]');
            el.classList.toggle('bg-[#7F1D2D]/[0.06]', n === step);
            el.classList.toggle('text-[#7F1D2D]', n <= step);
            el.classList.toggle('text-slate-400', n > step);
            num.classList.toggle('bg-[#7F1D2D]', n <= step);
            num.classList.toggle('text-white', n <= step);
            num.classList.toggle('bg-slate-100', n > step);
            if (n === step) el.setAttribute('aria-current', 'step'); else el.removeAttribute('aria-current');
        });
        prevBtn.classList.toggle('invisible', step === 1);
        nextBtn.classList.toggle('hidden', step === 3);
        if (step === 3) refreshSummary();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    nextBtn.addEventListener('click', function () {
        if (pendingShrinks > 0) return;
        if (validateStep(current)) show(current + 1);
    });
    prevBtn.addEventListener('click', function () {
        clearErrors();
        if (current > 1) show(current - 1);
    });

    // Enter بحقل نصي لا يرسل الفورم قبل الخطوة الأخيرة
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && current < 3) e.preventDefault();
    });

    var submitting = false;
    form.querySelectorAll('[data-submit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.querySelector('[data-after-save]').value = btn.dataset.submit;
        });
    });
    var limitError = form.querySelector('[data-upload-limit-error]');
    function uploadLimitProblem() {
        var count = 0, bytes = 0;
        form.querySelectorAll('input[type=file]').forEach(function (input) {
            Array.prototype.forEach.call(input.files, function (f) { count++; bytes += f.size; });
        });
        var maxFiles = parseInt(form.dataset.maxFiles, 10);
        var maxBytes = parseInt(form.dataset.maxPostBytes, 10) * 0.9;
        if (count > maxFiles) {
            return 'عدد الصور الجديدة (' + count + ') أكبر من الحد المسموح بالحفظ الواحد (' + maxFiles + '). احفظ السند بجزء من الصور، ثم افتحه بـ«تعديل» وأضف الباقي.';
        }
        if (bytes > maxBytes) {
            return 'حجم الصور الجديدة (' + (bytes / 1048576).toFixed(1) + ' ميجابايت) أكبر من الحد المسموح (' + (maxBytes / 1048576).toFixed(0) + ' ميجابايت). احذف بعض الصور أو أضفها لاحقًا بـ«تعديل».';
        }
        return null;
    }

    form.addEventListener('submit', function (e) {
        if (pendingShrinks > 0) { e.preventDefault(); return; }
        if (submitting || !validateStep(1)) { e.preventDefault(); if (!submitting) show(1); return; }
        if (!validateStep(2)) { e.preventDefault(); show(2); validateStep(2); return; }
        var problem = uploadLimitProblem();
        limitError.classList.toggle('hidden', !problem);
        if (problem) { e.preventDefault(); limitError.textContent = problem; return; }
        submitting = true;
        form.querySelectorAll('[data-submit]').forEach(function (b) { b.disabled = true; });
    });

    applyCustomerType();
    show(current);
});
</script>
