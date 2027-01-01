@php
    $field = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-300 hover:border-slate-300 focus:border-[#A8B0BB] focus:bg-white focus:ring-4 focus:ring-[#A8B0BB]/10';
    $initialWeightLines = $initialWeightLines ?? [];
    $weightPoolCategories = ($weightPoolCategories ?? collect())->map(fn ($c) => [
        'id' => $c->id, 'name' => $c->name, 'karat' => $c->karat,
    ])->values();
    $inventoryWarehouses = ($inventoryWarehouses ?? collect())->map(fn ($w) => [
        'id' => $w->id, 'name' => $w->name,
    ])->values();
    $weightPoolBalances = $weightPoolBalances ?? collect();
    // مساحة «وزن»: نموذج مبسّط — المستخدم يُدخل «سعر البيع» فقط، والنظام يحسب قيمة الذهب (بسعر جرام اليوم) والمصنعية تلقائيًا.
    $simple = current_workspace_is_weight();
    $defaultWarehouseId = \App\Support\DocumentEditFeatures::defaultWeightWarehouseId();
    // «وزن بدون مخزون»: مستودع ثابت واحد لا يختاره المستخدم.
    $noStock = current_workspace_is_no_stock();
    if ($noStock) {
        $fixed = \App\Support\NoStockWorkspace::ensureWarehouse();
        $inventoryWarehouses = collect([['id' => $fixed->id, 'name' => $fixed->name]]);
        $defaultWarehouseId = (int) $fixed->id;
    }
    // اقتراحات «البيان» من فواتير وعروض هذه المساحة السابقة (الأكثر استعمالًا ثم الأحدث). النطاق بالمساحة تلقائي من BelongsToWorkspace.
    $descriptionSuggestions = collect();
    if ($noStock) {
        $descriptionSuggestions = \App\Models\SalesInvoiceLine::query()->whereNotNull('description')->where('description', '!=', '')
            ->selectRaw('description, count(*) as uses, max(id) as last_id')->groupBy('description')->get()
            ->concat(\App\Models\PriceQuoteLine::query()->whereNotNull('description')->where('description', '!=', '')
                ->selectRaw('description, count(*) as uses, max(id) as last_id')->groupBy('description')->get())
            ->groupBy(fn ($r) => trim($r->description))
            ->map(fn ($g, $text) => ['text' => $text, 'uses' => $g->sum('uses'), 'last' => $g->max('last_id')])
            ->sortByDesc(fn ($r) => [$r['uses'], $r['last']])->take(300)->pluck('text')->values();
    }
@endphp

<div data-sale-weight-pool-picker
    data-auto-tax="{{ current_workspace_is_weight() ? '1' : '0' }}"
    data-simple="{{ $simple ? '1' : '0' }}"
    data-no-stock="{{ $noStock ? '1' : '0' }}"
    data-categories="{{ json_encode($weightPoolCategories) }}"
    data-warehouses="{{ json_encode($inventoryWarehouses) }}"
    data-balances="{{ json_encode($weightPoolBalances) }}"
    data-initial-lines="{{ json_encode($initialWeightLines) }}">

    @if ($weightPoolCategories->isEmpty())
        <p class="m-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs font-semibold text-amber-800" data-weight-pool-empty-warning>
            <i data-lucide="triangle-alert" class="-mt-0.5 inline h-3.5 w-3.5"></i>
            لا يوجد أي تصنيف معلّم "ذهب بالوزن" حتى الآن — أضِف واحدًا من صفحة التصنيفات، أو بزر "+" بجانب حقل التصنيف أسفله.
        </p>
    @endif

    <div class="border-b border-slate-100 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $simple ? 'lg:grid-cols-5' : 'lg:grid-cols-6' }}">
            <div>
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label class="block text-xs font-semibold text-slate-600">تصنيف الذهب</label>
                    <button type="button" data-wp-quick-add-category class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#1E3A5F]/[0.08] text-[#1E3A5F] transition hover:bg-[#1E3A5F] hover:text-white" title="إضافة تصنيف ذهب بالوزن جديد">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
                <select data-wp-category class="{{ $field }}">
                    <option value="">اختر...</option>
                    @foreach ($weightPoolCategories as $cat)
                        <option value="{{ $cat['id'] }}">{{ $cat['name'] }}{{ $cat['karat'] ? ' (عيار '.$cat['karat'].')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div @if ($noStock) hidden @endif>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">المستودع</label>
                <select data-wp-warehouse class="{{ $field }}">
                    <option value="">اختر...</option>
                    @foreach ($inventoryWarehouses as $wh)
                        <option value="{{ $wh['id'] }}" @selected($defaultWarehouseId !== null && (int) $wh['id'] === $defaultWarehouseId)>{{ $wh['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">البيان</label>
                <input type="text" maxlength="255" data-wp-desc class="{{ $field }}" placeholder="مثال: خاتم ذهب"@if ($noStock && $descriptionSuggestions->isNotEmpty()) list="wp-desc-suggestions" autocomplete="off"@endif>
                @if ($noStock && $descriptionSuggestions->isNotEmpty())
                    <datalist id="wp-desc-suggestions">@foreach ($descriptionSuggestions as $text)<option value="{{ $text }}"></option>@endforeach</datalist>
                @endif
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-600">الوزن (جرام)</label>
                <input type="number" step="0.001" min="0.001" lang="en" dir="ltr" inputmode="decimal" data-wp-weight class="{{ $field }} text-left tabular-nums" placeholder="0.000">
            </div>
            @if ($noStock)
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">وزن الفصوص (جرام)</label>
                    <input type="number" step="0.001" min="0" lang="en" dir="ltr" inputmode="decimal" data-wp-stones class="{{ $field }} text-left tabular-nums" placeholder="0.000">
                </div>
            @endif
            @if ($simple)
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">سعر البيع (ر.س)</label>
                    <input type="number" step="0.01" min="0.01" lang="en" dir="ltr" inputmode="decimal" data-wp-sale class="{{ $field }} text-left tabular-nums" placeholder="0.00">
                    <p data-wp-price-suggestion class="mt-1 hidden text-[10px] font-semibold text-slate-400"></p>
                </div>
            @else
                <div data-wp-price-wrap>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">سعر الجرام</label>
                    <input type="number" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" data-wp-price class="{{ $field }} text-left tabular-nums" placeholder="0.00">
                    <p data-wp-price-suggestion class="mt-1 hidden text-[10px] font-semibold text-slate-400"></p>
                </div>
                <div data-wp-fee-wrap>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-600">المصنعية</label>
                    <input type="number" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" data-wp-fee value="0" class="{{ $field }} text-left tabular-nums" placeholder="0.00">
                </div>
            @endif
        </div>
        <p data-wp-balance-hint class="mt-2 hidden text-[11px] font-semibold"></p>
        @if ($simple)
            <div data-wp-rate-manual-wrap class="mt-3 hidden max-w-xs">
                <label class="mb-1.5 block text-xs font-semibold text-amber-700">سعر جرام الذهب اليوم غير متوفر — أدخله يدويًا لهذا السطر (ر.س)</label>
                <input type="number" step="0.01" min="0" lang="en" dir="ltr" inputmode="decimal" data-wp-rate-manual class="{{ $field }} text-left tabular-nums" placeholder="0.00">
            </div>
            <div data-wp-calc-box class="mt-3 hidden rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs">
                <p data-wp-calc-text class="font-bold text-slate-700"></p>
                <p data-wp-warn class="mt-1 hidden font-semibold text-amber-700"></p>
            </div>
        @endif
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button type="button" data-wp-add class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-l from-[#1E3A5F] to-[#162A44] px-4 py-2 text-xs font-extrabold text-[#E8EBEF] shadow-[0_8px_20px_rgba(30,58,95,.18)] transition hover:-translate-y-0.5">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i> <span data-wp-add-label>إضافة سطر ذهب بالوزن</span>
            </button>
            <button type="button" data-wp-cancel-edit class="hidden inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                <i data-lucide="x" class="h-3.5 w-3.5"></i> إلغاء التعديل
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-slate-50/80 text-right text-xs font-bold text-slate-500">
                <tr>
                    <th class="w-10 px-4 py-3"></th>
                    <th class="px-3 py-3">التصنيف</th>
                    <th class="px-3 py-3" @if ($noStock) hidden @endif>المستودع</th>
                    <th class="px-3 py-3">البيان</th>
                    <th class="px-3 py-3">الوزن</th>
                    <th class="px-3 py-3" @if (! $noStock) hidden @endif>وزن الفصوص</th>
                    <th class="px-3 py-3" @if ($noStock) hidden @endif>سعر الجرام</th>
                    <th class="px-3 py-3" @if ($noStock) hidden @endif>المصنعية</th>
                    <th class="px-3 py-3">{{ $noStock ? 'سعر البيع' : 'الإجمالي' }}</th>
                </tr>
            </thead>
            <tbody data-wp-rows class="divide-y divide-slate-100">
                <tr data-wp-empty-row>
                    <td colspan="9" class="px-5 py-8 text-center text-xs text-slate-400">لم تُضف أي أسطر ذهب بالوزن بعد.</td>
                </tr>
            </tbody>
        </table>
    </div>

</div>

{{-- مودال إضافة سريعة لتصنيف ذهب بالوزن جديد — راجع نفس المودال المستخدم بفاتورة الشراء/سند العرض. --}}
@include('partials._quick-add-weight-category-modal')

<script>
(function () {
    document.querySelectorAll('[data-sale-weight-pool-picker]').forEach(function (root) {
        if (root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        var categories = [], warehouses = [], balances = [], initialLines = [];
        try { categories = JSON.parse(root.dataset.categories || '[]'); } catch (e) {}
        try { warehouses = JSON.parse(root.dataset.warehouses || '[]'); } catch (e) {}
        try { balances = JSON.parse(root.dataset.balances || '[]'); } catch (e) {}
        try { initialLines = JSON.parse(root.dataset.initialLines || '[]'); } catch (e) {}

        // مساحة «وزن»: نموذج مبسّط (سعر البيع فقط) — سعر جرام اليوم والمصنعية يُحسبان تلقائيًا.
        var simple = root.dataset.simple === '1';
        var hiddenCls = '';

        var categoryById = {};
        categories.forEach(function (c) { categoryById[c.id] = c; });
        var warehouseById = {};
        warehouses.forEach(function (w) { warehouseById[w.id] = w; });

        var rowsBox = root.querySelector('[data-wp-rows]');
        var categorySelect = root.querySelector('[data-wp-category]');
        var warehouseSelect = root.querySelector('[data-wp-warehouse]');
        var descInput = root.querySelector('[data-wp-desc]');
        var weightInput = root.querySelector('[data-wp-weight]');
        var stonesInput = root.querySelector('[data-wp-stones]');
        var saleInput = root.querySelector('[data-wp-sale]');
        // بالنموذج المبسّط لا حقل ظاهر لسعر الجرام: نحتفظ بسعر جرام اليوم (أو اليدوي) في كائن بديل
        var priceInput = simple ? { value: '' } : root.querySelector('[data-wp-price]');
        var priceSuggestion = root.querySelector('[data-wp-price-suggestion]');
        var feeInput = simple ? { value: '0' } : root.querySelector('[data-wp-fee]');
        var calcBox = root.querySelector('[data-wp-calc-box]');
        var calcText = root.querySelector('[data-wp-calc-text]');
        var warnEl = root.querySelector('[data-wp-warn]');
        var manualWrap = root.querySelector('[data-wp-rate-manual-wrap]');
        var manualInput = root.querySelector('[data-wp-rate-manual]');
        var balanceHint = root.querySelector('[data-wp-balance-hint]');
        var addBtn = root.querySelector('[data-wp-add]');
        var addLabel = root.querySelector('[data-wp-add-label]');
        var cancelEditBtn = root.querySelector('[data-wp-cancel-edit]');
        var rowData = {};        // بيانات كل سطر مضاف (للتعديل بالقلم)
        var editingKey = null;   // السطر الجاري تعديله (بدون حذفه)
        var editingTr = null;

        // سعر الذهب اليومي (مرحلة 8) — يُجلب مرة واحدة فقط لكل تحميل صفحة (الخدمة نفسها
        // مكاشة بالخادم أيضًا)، ثم يُعاد استخدامه لأي تبديل تصنيف لاحق بدون طلب شبكة جديد.
        var goldPricesPromise = null;
        function loadGoldPrices() {
            if (!goldPricesPromise) {
                goldPricesPromise = fetch('{{ route('gold-price.current') }}', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .catch(function () { return { prices: {}, stale: true, fetched_at: null }; });
            }
            return goldPricesPromise;
        }

        function applySuggestedPrice() {
            var category = categoryById[categorySelect.value];
            if (!priceSuggestion) return;
            if (simple) { priceInput.value = ''; if (manualWrap) manualWrap.classList.add('hidden'); refreshCalc(); }
            if (!category || !category.karat) {
                priceSuggestion.classList.add('hidden');
                return;
            }

            priceSuggestion.textContent = 'جارِ جلب السعر المقترح لعيار ' + category.karat + '...';
            priceSuggestion.classList.remove('hidden');

            loadGoldPrices().then(function (data) {
                // تحقق إن التصنيف المختار لسه نفسه (المستخدم ما بدّله وقت انتظار الطلب)
                if (categoryById[categorySelect.value] !== category) return;

                var suggested = data && data.prices ? data.prices[category.karat] : null;
                if (!suggested) {
                    priceSuggestion.textContent = 'تعذّر جلب سعر مقترح لعيار ' + category.karat + ' حاليًا — أدخل السعر يدويًا.';
                    priceSuggestion.classList.remove('text-amber-600');
                    priceSuggestion.classList.add('text-slate-400');
                    if (simple && manualWrap) { manualWrap.classList.remove('hidden'); if (manualInput) manualInput.value = ''; }
                    return;
                }

                priceInput.value = suggested;
                if (simple) { if (manualWrap) manualWrap.classList.add('hidden'); refreshCalc(); }

                var time = '';
                if (data.fetched_at) {
                    try { time = new Date(data.fetched_at).toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit' }); } catch (e) {}
                }

                var text = 'سعر مقترح (' + formatNumber(suggested, 2) + ' ر.س/جم)' + (simple ? '' : '، قابل للتعديل') + (time ? ' — آخر تحديث ' + time : '');
                if (data.stale) text += ' — آخر سعر محفوظ، تعذّر التحديث اللحظي';

                priceSuggestion.textContent = text;
                priceSuggestion.classList.toggle('text-amber-600', !!data.stale);
                priceSuggestion.classList.toggle('text-slate-400', !data.stale);
            });
        }

        var counter = 0;

        function round2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }

        // النموذج المبسّط: قيمة الذهب = الوزن × سعر جرام اليوم، والمصنعية = سعر البيع − قيمة الذهب، ومصنعية الجرام = المصنعية ÷ الوزن.
        function refreshCalc() {
            if (!simple || !calcBox) return;
            var w = parseFloat(weightInput.value) || 0;
            var sale = parseFloat(saleInput.value) || 0;
            var rate = parseFloat(priceInput.value) || 0;
            if (!(w > 0 && sale > 0 && rate > 0)) { calcBox.classList.add('hidden'); return; }
            var gold = round2(w * rate);
            var fee = round2(sale - gold);
            var feePos = Math.max(0, fee);
            calcText.textContent = root.dataset.noStock === '1' ? '' : isBullionCategory(categoryById[categorySelect.value])
                ? 'قيمة الذهب ' + formatNumber(gold, 2)
                : 'قيمة الذهب ' + formatNumber(gold, 2) + ' + مصنعية ' + formatNumber(feePos, 2)
                    + ' (' + formatNumber(feePos / w, 2) + ' ر.س للجرام)';
            if (fee < 0) {
                warnEl.textContent = 'تنبيه: سعر البيع أقل من قيمة الذهب (' + formatNumber(gold, 2) + ' ر.س) بفارق ' + formatNumber(-fee, 2) + ' ر.س.';
                warnEl.classList.remove('hidden');
            } else {
                warnEl.classList.add('hidden');
            }
            calcBox.classList.toggle('hidden', root.dataset.noStock === '1' && fee >= 0);
        }

        function escapeHtml(s) {
            return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
        }
        function escapeAttr(s) { return escapeHtml(s); }

        function formatNumber(n, decimals) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        }

        function findBalance(categoryId, warehouseId) {
            for (var i = 0; i < balances.length; i++) {
                if (String(balances[i].category_id) === String(categoryId) && String(balances[i].warehouse_id) === String(warehouseId)) {
                    return balances[i];
                }
            }
            return null;
        }

        function updateBalanceHint() {
            var categoryId = categorySelect.value;
            var warehouseId = warehouseSelect.value;
            if (root.dataset.noStock === '1' || !categoryId || !warehouseId) {
                balanceHint.classList.add('hidden');
                return;
            }
            var balance = findBalance(categoryId, warehouseId);
            var available = balance ? parseFloat(balance.weight_grams) || 0 : 0;
            var requested = parseFloat(weightInput.value) || 0;
            var overAvailable = requested > 0 && requested > available;
            balanceHint.textContent = 'المتاح حاليًا بهذا المستودع: ' + formatNumber(available, 3) + ' جم'
                + (overAvailable ? ' — تنبيه: الوزن المطلوب أكبر من المتاح، سيُرفض الحفظ عند الترحيل.' : '');
            balanceHint.classList.remove('hidden');
            balanceHint.classList.toggle('text-red-600', overAvailable);
            balanceHint.classList.toggle('text-slate-400', !overAvailable);
        }

        categorySelect.addEventListener('change', updateBalanceHint);
        categorySelect.addEventListener('change', applySuggestedPrice);

        // «وزن بدون مخزون»: اختيار تصنيف سبائك عيار 24 يكتب البيان تلقائيًا. لا يستبدل نصًا كتبه المستخدم؛
        // يستبدل فقط الحقل الفارغ أو النص الذي كتبه النظام نفسه. التعديل بالقلم لا يمرّ من هنا (لا حدث change).
        var BULLION_DESC = 'سبيكة ذهبية عيار 999.9';
        // سبائك عيار 24 بمساحة «وزن بدون مخزون»: لا مصنعية — تُخفى من مربع الحساب وجدول الأسطر (الحساب الداخلي لا يتغير).
        function isBullionCategory(category) {
            return root.dataset.noStock === '1' && !!category && Number(category.karat) === 24 && /سبائك|سبيكة/.test(category.name || '');
        }
        var autoDesc = '';
        function applyBullionDescription() {
            if (root.dataset.noStock !== '1' || !descInput) return;
            var isBullion = isBullionCategory(categoryById[categorySelect.value]);
            var current = descInput.value.trim();
            if (isBullion) {
                if (current === '' || current === autoDesc) { descInput.value = BULLION_DESC; autoDesc = BULLION_DESC; }
            } else if (autoDesc !== '' && current === autoDesc) {
                descInput.value = '';
                autoDesc = '';
            }
        }
        categorySelect.addEventListener('change', applyBullionDescription);
        categorySelect.addEventListener('change', refreshCalc);
        warehouseSelect.addEventListener('change', updateBalanceHint);
        weightInput.addEventListener('input', updateBalanceHint);
        if (simple) {
            weightInput.addEventListener('input', refreshCalc);
            saleInput.addEventListener('input', refreshCalc);
            if (manualInput) manualInput.addEventListener('input', function () { priceInput.value = manualInput.value; refreshCalc(); });
        }


        var quickAddCategoryBtn = root.querySelector('[data-wp-quick-add-category]');
        if (quickAddCategoryBtn) {
            quickAddCategoryBtn.addEventListener('click', function () {
                if (!window.openWeightCategoryQuickAdd) return;
                window.openWeightCategoryQuickAdd(function (category) {
                    var newCategory = { id: category.id, name: category.name, karat: category.karat };
                    categories.push(newCategory);
                    categoryById[newCategory.id] = newCategory;

                    var opt = document.createElement('option');
                    opt.value = newCategory.id;
                    opt.textContent = newCategory.name + (newCategory.karat ? ' (عيار ' + newCategory.karat + ')' : '');
                    categorySelect.appendChild(opt);
                    categorySelect.value = newCategory.id;

                    updateBalanceHint();
                    applySuggestedPrice();
                    root.querySelectorAll('[data-weight-pool-empty-warning]').forEach(function (el) { el.remove(); });
                });
            });
        }

        function notifyChanged() {
            var warehouseIds = [];
            rowsBox.querySelectorAll('tr[data-row]').forEach(function (row) {
                var id = parseInt(row.dataset.warehouseId || '0', 10);
                if (id && warehouseIds.indexOf(id) === -1) warehouseIds.push(id);
            });
            root.dispatchEvent(new CustomEvent('items:changed', { bubbles: true, detail: { warehouseIds: warehouseIds } }));
        }

        function clearInputs() {
            if (descInput) descInput.value = '';
            autoDesc = '';
            weightInput.value = '';
            if (stonesInput) stonesInput.value = '';
            if (simple) { saleInput.value = ''; refreshCalc(); } else { priceInput.value = ''; feeInput.value = '0'; }
            updateBalanceHint();
        }

        function resetEditing() {
            if (editingTr) editingTr.classList.remove('bg-amber-50');
            editingKey = null;
            editingTr = null;
            if (addLabel) addLabel.textContent = 'إضافة سطر ذهب بالوزن';
            if (cancelEditBtn) cancelEditBtn.classList.add('hidden');
        }

        // القلم: يعيد بيانات السطر لحقول الإدخال، و«حفظ التعديل» يستبدل السطر في مكانه (لا حذف ولا تغيّر ترتيب).
        function startEdit(key, tr) {
            var d = rowData[key];
            if (!d) return;
            resetEditing();
            editingKey = key;
            editingTr = tr;
            tr.classList.add('bg-amber-50');
            categorySelect.value = d.category_id;
            warehouseSelect.value = d.warehouse_id;
            if (descInput) descInput.value = d.description || '';
            weightInput.value = d.weight_g;
            if (stonesInput) stonesInput.value = d.stones_weight_g || '';
            priceInput.value = d.gold_price_per_gram;
            if (simple) {
                // سعر جرام السطر المحفوظ يبقى هو المعتمد عند تعديل السطر (تغيير التصنيف يعيد جلب سعر اليوم)
                saleInput.value = d.sale_price;
                if (manualWrap) manualWrap.classList.add('hidden');
                refreshCalc();
            } else {
                feeInput.value = d.manufacturing_fee;
            }
            updateBalanceHint();
            if (addLabel) addLabel.textContent = 'حفظ التعديل';
            if (cancelEditBtn) cancelEditBtn.classList.remove('hidden');
            if (categorySelect.scrollIntoView) categorySelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', function () {
                resetEditing();
                clearInputs();
            });
        }

        function addRow(data, replaceTr) {
            var category = categoryById[data.category_id];
            var warehouse = warehouseById[data.warehouse_id];
            var description = (data.description || '').toString();
            var weightG = parseFloat(data.weight_g) || 0;
            var stonesG = parseFloat(data.stones_weight_g) || 0;
            var pricePerGram = parseFloat(data.gold_price_per_gram) || 0;
            var fee = parseFloat(data.manufacturing_fee) || 0;
            var salePrice = null;
            var total = Math.round((weightG * pricePerGram + fee + Number.EPSILON) * 100) / 100;
            if (simple) {
                // سعر البيع هو إجمالي السطر؛ المصنعية = سعر البيع − قيمة الذهب (صفر إن كان أقل)
                salePrice = parseFloat(data.sale_price !== undefined ? data.sale_price : data.unit_price) || 0;
                total = round2(salePrice);
                fee = Math.max(0, round2(salePrice - round2(weightG * pricePerGram)));
            }
            var key = data.key || ('wp-' + (counter++));
            rowData[key] = {
                category_id: data.category_id, warehouse_id: data.warehouse_id, description: description,
                weight_g: weightG, stones_weight_g: stonesG, gold_price_per_gram: pricePerGram, manufacturing_fee: fee, sale_price: salePrice,
                price_quote_line_id: data.price_quote_line_id || null,
            };

            var emptyRow = rowsBox.querySelector('[data-wp-empty-row]');
            if (emptyRow) emptyRow.remove();

            var tr = document.createElement('tr');
            tr.dataset.row = key;
            tr.dataset.warehouseId = data.warehouse_id;
            tr.dataset.cost = '0';
            tr.dataset.weight = '0';
            tr.dataset.condition = 'new';
            // مساحة «وزن»: ضريبة السطر تلقائية من العيار (24 بدون ضريبة، غيره شامل الضريبة) ولا يختارها المستخدم.
            var autoTax = root.dataset.autoTax === '1';
            var nsSel = document.getElementById('summary-tax-mode');
            var nsChosen = (root.dataset.noStock === '1' && nsSel && nsSel.value === 'exclusive') ? 'exclusive' : 'inclusive';
            var lineTaxMode = autoTax ? ((category && parseInt(category.karat, 10) === 24) ? 'none' : nsChosen) : '';
            if (lineTaxMode) tr.dataset.taxMode = lineTaxMode;
            var taxNote = lineTaxMode ? '<div data-wp-tax-note class="mt-0.5 text-[10px] font-semibold text-slate-400">' + (lineTaxMode === 'none' ? 'بدون ضريبة' : (lineTaxMode === 'exclusive' ? 'مضافة للقيمة' : 'شامل الضريبة')) + '</div>' : '';
            tr.innerHTML =
                '<td class="px-4 py-3">' +
                    '<input type="hidden" name="lines[' + key + '][line_type]" value="weight_pool">' +
                    '<input type="hidden" name="lines[' + key + '][product_category_id]" value="' + data.category_id + '">' +
                    '<input type="hidden" name="lines[' + key + '][warehouse_id]" value="' + data.warehouse_id + '">' +
                    '<input type="hidden" name="lines[' + key + '][description]" value="' + escapeAttr(description) + '">' +
                    '<input type="hidden" name="lines[' + key + '][weight_g]" value="' + weightG + '">' +
                    (stonesG > 0 ? '<input type="hidden" name="lines[' + key + '][stones_weight_g]" value="' + stonesG + '">' : '') +
                    '<input type="hidden" name="lines[' + key + '][gold_price_per_gram]" value="' + pricePerGram + '">' +
                    '<input type="hidden" name="lines[' + key + '][manufacturing_fee]" value="' + fee + '">' +
                    '<input type="hidden" data-unit-price name="lines[' + key + '][unit_price]" value="' + total + '">' +
                    (simple ? '<input type="hidden" name="lines[' + key + '][sale_price]" value="' + total + '">' : '') +
                    (data.price_quote_line_id ? '<input type="hidden" name="lines[' + key + '][price_quote_line_id]" value="' + data.price_quote_line_id + '">' : '') +
                    '<div class="flex items-center gap-1">' +
                        '<button type="button" data-wp-edit class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#1E3A5F]/[0.08] text-[#1E3A5F] transition hover:bg-[#1E3A5F] hover:text-white" title="تعديل السطر"><i data-lucide="pencil" class="h-4 w-4"></i></button>' +
                        '<button type="button" data-wp-remove class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-500 transition hover:bg-red-100 hover:text-red-600" title="إزالة"><i data-lucide="x" class="h-4 w-4"></i></button>' +
                    '</div>' +
                '</td>' +
                '<td class="px-3 py-3 text-xs font-bold text-slate-700">' + (category ? category.name : '—') + (category && category.karat ? ' <span class="text-slate-400">(عيار ' + category.karat + ')</span>' : '') + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600"' + (root.dataset.noStock === '1' ? ' hidden' : '') + '>' + (warehouse ? warehouse.name : '—') + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600" data-wp-cell-desc>' + (description ? escapeHtml(description) : '—') + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600" data-wp-cell-weight>' + formatNumber(weightG, 3) + ' جم</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600"' + (root.dataset.noStock === '1' ? '' : ' hidden') + '>' + (stonesG > 0 ? formatNumber(stonesG, 3) + ' جم' : '—') + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600' + hiddenCls + '"' + (root.dataset.noStock === '1' ? ' hidden' : '') + ' data-wp-cell-price>' + formatNumber(pricePerGram, 2) + '</td>' +
                '<td class="px-3 py-3 text-xs text-slate-600"' + (root.dataset.noStock === '1' ? ' hidden' : '') + ' data-wp-cell-fee>' + (isBullionCategory(category) ? '—' : formatNumber(fee, 2)) + '</td>' +
                '<td class="px-3 py-3 text-xs font-extrabold text-[#1E3A5F]" data-wp-cell-total>' + formatNumber(total, 2) + taxNote + '</td>';

            if (replaceTr && replaceTr.parentNode) {
                replaceTr.parentNode.replaceChild(tr, replaceTr);
            } else {
                rowsBox.appendChild(tr);
            }

            var editBtn = tr.querySelector('[data-wp-edit]');
            if (editBtn) editBtn.addEventListener('click', function () { startEdit(key, tr); });

            var removeBtn = tr.querySelector('[data-wp-remove]');
            removeBtn.addEventListener('click', function () {
                if (editingKey === key) { resetEditing(); clearInputs(); }
                delete rowData[key];
                tr.remove();
                if (!rowsBox.querySelector('tr')) {
                    rowsBox.innerHTML = '<tr data-wp-empty-row><td colspan="9" class="px-5 py-8 text-center text-xs text-slate-400">لم تُضف أي أسطر ذهب بالوزن بعد.</td></tr>';
                }
                notifyChanged();
            });

            if (window.lucide) window.lucide.createIcons();
            notifyChanged();
        }

        addBtn.addEventListener('click', function () {
            var categoryId = categorySelect.value;
            var warehouseId = warehouseSelect.value;
            var weightG = parseFloat(weightInput.value) || 0;
            var pricePerGram = parseFloat(priceInput.value) || 0;
            var salePriceIn = simple ? (parseFloat(saleInput.value) || 0) : 0;

            if (!categoryId) { alert('اختر تصنيف الذهب أولًا.'); return; }
            if (!warehouseId) { alert('اختر المستودع أولًا.'); return; }
            if (weightG <= 0) { alert('أدخل وزنًا أكبر من صفر.'); return; }
            if (pricePerGram < 0) { alert('سعر الجرام غير صالح.'); return; }
            if (simple && salePriceIn <= 0) { alert('أدخل سعر البيع.'); return; }
            if (simple && pricePerGram <= 0) { alert('سعر جرام الذهب اليوم غير متوفر — أدخله يدويًا في الحقل الظاهر.'); return; }

            var payload = {
                category_id: categoryId,
                warehouse_id: warehouseId,
                description: descInput ? descInput.value.trim() : '',
                weight_g: weightG,
                stones_weight_g: stonesInput ? (parseFloat(stonesInput.value) || 0) : 0,
                gold_price_per_gram: pricePerGram,
                manufacturing_fee: parseFloat(feeInput.value) || 0,
            };
            if (simple) payload.sale_price = salePriceIn;
            if (editingKey && editingTr) {
                payload.key = editingKey;
                payload.price_quote_line_id = rowData[editingKey] ? rowData[editingKey].price_quote_line_id : null;
                var replaced = editingTr;
                resetEditing();
                addRow(payload, replaced);
            } else {
                addRow(payload);
            }

            if (descInput) descInput.value = '';
            weightInput.value = '';
            if (stonesInput) stonesInput.value = '';
            if (simple) {
                saleInput.value = '';
                applySuggestedPrice(); // سعر جرام اليوم يعود فورًا للسطر التالي (نفس العيار بلا تبديل تصنيف)
            } else {
                priceInput.value = '';
                feeInput.value = '0';
            }
            updateBalanceHint();
        });

        initialLines.forEach(function (line) {
            addRow(line);
        });
    });
})();
</script>
