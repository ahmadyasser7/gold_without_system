<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\JewelryItemImage;
use App\Support\ImageFileUsage;
use App\Support\JewelryItemPayload;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\Supplier;
use App\Services\EmployeeScopeService;
use App\Support\ImageCompressor;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class JewelryItemController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [20, 50, 75, 100, 150, 200], true)
            ? (int) $request->query('per_page')
            : 20;

        $sortableColumns = ['item_code', 'name', 'extra_number', 'model_number', 'karat', 'weight_g', 'sell_price', 'cost', 'status'];
        $sort = in_array($request->query('sort'), $sortableColumns, true) ? $request->query('sort') : null;
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $scope = app(EmployeeScopeService::class);
        $allowedWarehouseIds = $scope->allowedWarehouseIds();

        $priceColumn = hide_sell_price() ? 'cost' : 'sell_price';

        $items = JewelryItem::with(['category', 'warehouse', 'images', 'variantValues.definition', 'purchaseInvoiceLine.purchaseInvoice:id,invoice_no', 'offerVoucherLine.offerVoucher:id,voucher_no'])
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds))
            // «other» = تبويب «أخرى» بقائمة V2 (كل ما عدا متوفرة/محجوزة/مباعة)
            ->when($request->filled('status'), fn ($q) => $request->status === 'other'
                ? $q->whereNotIn('status', ['in_stock', 'reserved', 'sold'])
                : $q->where('status', $request->status))
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('karat'), fn ($q) => $q->where('karat', $request->karat))
            ->when($request->filled('condition'), fn ($q) => $q->where('condition', $request->condition))
            ->when($request->filled('weight_min'), fn ($q) => $q->where('weight_g', '>=', $request->weight_min))
            ->when($request->filled('weight_max'), fn ($q) => $q->where('weight_g', '<=', $request->weight_max))
            ->when($request->filled('price_min'), fn ($q) => $q->where($priceColumn, '>=', $request->price_min))
            ->when($request->filled('price_max'), fn ($q) => $q->where($priceColumn, '<=', $request->price_max))
            ->when($request->filled('source_type'), function ($q) use ($request) {
                match ($request->source_type) {
                    'purchase_invoice' => $q->whereNotNull('purchase_invoice_line_id'),
                    'offer_voucher' => $q->whereNotNull('offer_voucher_line_id'),
                    default => null,
                };
            })
            ->when($request->filled('party_id') && $request->filled('party_type'), function ($q) use ($request) {
                $column = $request->party_type === 'supplier' ? 'supplier_id' : 'customer_id';
                $partyId = $request->party_id;
                $q->where(function ($sq) use ($column, $partyId) {
                    $sq->whereHas('purchaseInvoiceLine.purchaseInvoice', fn ($iq) => $iq->where($column, $partyId))
                        ->orWhereHas('offerVoucherLine.offerVoucher', fn ($iq) => $iq->where($column, $partyId));
                });
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->search;
                $q->where(function ($sq) use ($term) {
                    $sq->where('item_code', 'like', "%{$term}%")
                        ->orWhere('extra_number', 'like', "%{$term}%")
                        ->orWhere('model_number', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%");
                });
            })
            ->when($sort === 'item_code', function ($q) use ($direction) {
                // نرتب برقم القطعة بعد استبعاد حروف المصدر/التصنيف من بداية الكود، حتى يكون الترتيب رقميًا بحتًا لا أبجديًا
                $q->orderByRaw(
                    "CAST(SUBSTR(item_code, LENGTH(item_code) - LENGTH(TRIM(item_code, '0123456789')) + 1) AS INTEGER) ".
                    ($direction === 'asc' ? 'asc' : 'desc')
                );
            })
            ->when($sort && $sort !== 'item_code', fn ($q) => $q->orderBy($sort, $direction))
            ->when(! $sort, fn ($q) => $q->orderByDesc('id'))
            ->paginate($perPage)
            ->withQueryString();

        $warehouses = $scope->warehouses();
        $categories = ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $karats = JewelryItem::whereNotNull('karat')->distinct()->orderBy('karat')->pluck('karat');

        $selectedParty = null;
        if ($request->filled('party_id') && $request->filled('party_type')) {
            $partyModel = $request->party_type === 'supplier'
                ? Supplier::find($request->party_id)
                : Customer::find($request->party_id);
            if ($partyModel) {
                $selectedParty = ['id' => $partyModel->id, 'name' => $partyModel->name, 'number' => $partyModel->number, 'type' => $request->party_type];
            }
        }

        $stats = [
            'total' => JewelryItem::count(),
            'in_stock' => JewelryItem::where('status', 'in_stock')->count(),
            'in_stock_value' => (float) JewelryItem::where('status', 'in_stock')->sum(hide_sell_price() ? 'cost' : 'sell_price'),
        ];

        // أعداد تبويبات الحالة (واجهة V2): الكل/متوفرة/محجوزة/مباعة/أخرى — ضمن نطاق مستودعات الموظف
        $byStatus = JewelryItem::query()
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $allowedWarehouseIds))
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $statusCounts = [
            'all' => (int) $byStatus->sum(),
            'in_stock' => (int) ($byStatus['in_stock'] ?? 0),
            'reserved' => (int) ($byStatus['reserved'] ?? 0),
            'sold' => (int) ($byStatus['sold'] ?? 0),
        ];
        $statusCounts['other'] = $statusCounts['all'] - $statusCounts['in_stock'] - $statusCounts['reserved'] - $statusCounts['sold'];

        return view('items.index', compact('items', 'warehouses', 'categories', 'karats', 'selectedParty', 'stats', 'perPage', 'statusCounts'));
    }

    /**
     * الموظف المقيّد بمستودعات محددة ما يقدر يشغّل إجراء جماعي على قطع خارج مستودعاته المسموحة،
     * حتى لو مرّر معرّفاتها مباشرة (مثلاً بتعديل الطلب يدويًا).
     */
    private function abortIfItemsOutsideScope(array $itemIds): void
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        if ($allowedWarehouseIds === null) {
            return;
        }

        abort_if(
            JewelryItem::whereIn('id', $itemIds)->whereNotIn('warehouse_id', $allowedWarehouseIds)->exists(),
            403,
            'بعض القطع المحددة خارج نطاق المستودعات المسموحة لك.'
        );
    }

    public function bulkAddToStore(Request $request)
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', TenantRule::exists('jewelry_items')],
        ]);

        $this->abortIfItemsOutsideScope($validated['item_ids']);

        $items = JewelryItem::whereIn('id', $validated['item_ids'])->get();
        $eligible = $items->where('status', 'in_stock');
        $skippedCount = $items->count() - $eligible->count();

        // تحديث فردي عمدًا (لا whereIn(...)->update()) — show_in_store من STORE_RELEVANT_FIELDS،
        // وتحديث جماعي عبر query builder لا يُطلق JewelryItemObserver فلا يُرسَل ويبهوك مزامنة للمتجر
        foreach ($eligible as $item) {
            $item->update(['show_in_store' => true]);
        }

        $message = 'تمت إضافة '.$eligible->count().' قطعة للمتجر الإلكتروني.';
        if ($skippedCount > 0) {
            $message .= ' تم تجاهل '.$skippedCount.' قطعة غير متوفرة بالمخزون (لا يمكن عرضها بالمتجر).';
        }

        return back()->with($skippedCount > 0 ? 'warning' : 'status', $message);
    }

    public function bulkChangeCategory(Request $request)
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', TenantRule::exists('jewelry_items')],
            'category_id' => ['required', TenantRule::exists('product_categories')],
        ]);

        $this->abortIfItemsOutsideScope($validated['item_ids']);

        $count = JewelryItem::whereIn('id', $validated['item_ids'])->update(['category_id' => $validated['category_id']]);

        return back()->with('status', 'تم تغيير صنف '.$count.' قطعة.');
    }

    public function bulkChangeSellPrice(Request $request)
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', TenantRule::exists('jewelry_items')],
            'mode' => ['required', 'in:markup,fixed'],
            'markup_percent' => ['nullable', 'required_if:mode,markup', 'numeric', 'gt:-100'],
            'fixed_amount' => ['nullable', 'required_if:mode,fixed', 'numeric', 'min:0'],
        ]);

        $this->abortIfItemsOutsideScope($validated['item_ids']);

        // تحديث فردي (وليس تحديث جماعي بالـquery builder) عمدًا — كل قطعة سعرها الجديد
        // مختلف بوضع "نسبة الهامش"، والأهم إن التحديث الجماعي لا يُطلق أحداث Eloquent
        // فلا يُشغِّل JewelryItemObserver الذي يرسل ويبهوك تحديث السعر لقطع المتجر الإلكتروني.
        $items = JewelryItem::whereIn('id', $validated['item_ids'])->get();

        foreach ($items as $item) {
            $newPrice = $validated['mode'] === 'markup'
                ? round((float) $item->total_cost * (1 + ((float) $validated['markup_percent'] / 100)), 2)
                : round((float) $validated['fixed_amount'], 2);

            $item->update(['sell_price' => max($newPrice, 0)]);
        }

        return back()->with('status', 'تم تحديث سعر البيع لـ'.$items->count().' قطعة.');
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        // قوائم F4 (كل الأصناف) / F2 (المتوفر) بلا نص بحث: list=1 يرجع أول 60 قطعة بترتيب الكود (قراءة فقط، نفس صلاحيات البحث).
        $listAll = $term === '' && $request->boolean('list');
        if ($term === '' && ! $listAll) {
            return response()->json([]);
        }

        $variantDefinitionId = $request->query('variant_definition_id');

        $items = JewelryItem::query()
            ->with(['category', 'images', 'variantValues.definition', 'purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($variantDefinitionId, function ($q) use ($variantDefinitionId, $term) {
                // اختيار وزن ديناميكي محدد (مثل قيراط الماس) يبحث فقط بقيمة ذاك النوع، لا بحث عام
                $q->whereHas('variantValues', function ($vq) use ($variantDefinitionId, $term) {
                    $vq->where('variant_definition_id', $variantDefinitionId)
                        ->where('value', 'like', "%{$term}%");
                });
            }, function ($q) use ($term) {
                $q->where(function ($sq) use ($term) {
                    $sq->where('item_code', 'like', "%{$term}%")
                        ->orWhere('extra_number', 'like', "%{$term}%")
                        ->orWhere('model_number', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('weight_g', 'like', "%{$term}%")
                        ->orWhereHas('purchaseInvoiceLine.purchaseInvoice.supplier', fn ($pq) => $pq->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('purchaseInvoiceLine.purchaseInvoice.customer', fn ($pq) => $pq->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('offerVoucherLine.offerVoucher.supplier', fn ($oq) => $oq->where('name', 'like', "%{$term}%"))
                        ->orWhereHas('offerVoucherLine.offerVoucher.customer', fn ($oq) => $oq->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($listAll, fn ($q) => $q->reorder('item_code'))
            ->when(! $listAll, fn ($q) => $q->orderByDesc('id'))
            ->limit($listAll ? 60 : 10)
            ->get()
            ->map(fn ($item) => JewelryItemPayload::from($item));

        return response()->json($items);
    }

    public function variantDefinitionOptions()
    {
        return response()->json(
            ProductVariantDefinition::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'unit'])
        );
    }

    /** حركة القطعة (قراءة فقط) لنافذة F3 في فاتورة البيع V2 — نفس بيانات تبويب الحركات بصفحة القطعة وبصلاحية عرض القطع. */
    public function movements(JewelryItem $item)
    {
        $moves = $item->movements()->with('createdBy:id,name')->orderByDesc('moved_at')->orderByDesc('id')->limit(100)->get();

        return response()->json([
            'item' => ['id' => $item->id, 'code' => $item->item_code, 'name' => $item->name, 'status' => $item->status, 'status_label' => $item->statusLabel()],
            'movements' => $moves->map(fn ($m) => [
                'date' => optional($m->moved_at)->format('Y/m/d H:i'), 'label' => $m->label(), 'ref_no' => $m->ref_no,
                'party' => $m->party_name, 'amount' => $m->amount !== null ? (float) $m->amount : null, 'by' => optional($m->createdBy)->name,
            ])->values(),
        ]);
    }

    public function show(JewelryItem $item)
    {
        $item->load([
            'category', 'warehouse', 'images', 'variantValues.definition',
            'purchaseInvoiceLine.purchaseInvoice', 'offerVoucherLine.offerVoucher',
            'movements.createdBy',
        ]);

        $prevItemId = JewelryItem::where('id', '>', $item->id)->min('id');
        $nextItemId = JewelryItem::where('id', '<', $item->id)->max('id');
        $imageUsage = ImageFileUsage::otherUsages($item->images);

        return view('items.show', compact('item', 'prevItemId', 'nextItemId', 'imageUsage'));
    }

    public function edit(JewelryItem $item)
    {
        if ($item->status === 'sold') {
            return redirect()->route('items.show', $item)->with('error', 'القطعة مباعة — لا يمكن تعديلها.');
        }

        $item->load(['variantValues.definition', 'images', 'category']);
        $categories = ProductCategory::orderBy('name')->get();
        $warehouses = app(EmployeeScopeService::class)->warehouses();
        $variantDefinitions = ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get();
        // الأماكن الأخرى التي تستخدم كل صورة: يعرضها تنبيه الحذف (الحذف يشملها كلها)
        $imageUsage = ImageFileUsage::otherUsages($item->images);

        return view('items.edit', compact('item', 'categories', 'warehouses', 'variantDefinitions', 'imageUsage'));
    }

    public function update(Request $request, JewelryItem $item)
    {
        if ($item->status === 'sold') {
            return redirect()->route('items.show', $item)->with('error', 'القطعة مباعة — لا يمكن تعديلها.');
        }

        $validated = $this->validated($request);
        // مفاتيح «مميزات»: التكلفة لا تتغير إذا كان تعديلها معطّلًا (الحقل readonly لكن نحمي الخادم)، والاسم لا يُمسّ
        // عند «اسم القطعة = رقمها». لا قيود محاسبية في أي حالة (قرار المستخدم).
        $nameIsCode = \App\Support\DocumentEditFeatures::nameIsItemCode();
        $costEditable = \App\Support\DocumentEditFeatures::itemCostEditable();

        DB::transaction(function () use ($item, $validated, $request, $nameIsCode, $costEditable) {
            $item->update([
                'category_id' => $validated['category_id'],
                'name' => $nameIsCode ? $item->name : ($validated['name'] ?? null),
                'extra_number' => $validated['extra_number'] ?? null,
                'model_number' => $validated['model_number'] ?? null,
                'warehouse_id' => $validated['warehouse_id'],
                'karat' => $validated['karat'] ?? null,
                'purity' => $validated['purity'] ?? null,
                'color' => $validated['color'] ?? null,
                'weight_g' => $validated['weight_g'] ?? null,
                'cost' => $costEditable ? $validated['cost'] : $item->cost,
                'additional_cost' => $validated['additional_cost'] ?? 0,
                'sell_price' => $validated['sell_price'],
                'card_price' => $validated['card_price'] ?? null,
                'condition' => $validated['condition'],
                'show_in_store' => $request->boolean('show_in_store'),
                'is_featured' => $request->boolean('is_featured'),
                'is_private' => $request->boolean('is_private'),
                'description' => $validated['description'] ?? null,
            ]);

            $item->variantValues()->delete();
            $this->syncVariants($item, $request);
            // الصورة الرئيسية أولًا (على الصور المحفوظة)، ثم تُلحق الصور الجديدة بعدها
            $this->applyMainImage($item, isset($validated['main_image_id']) ? (int) $validated['main_image_id'] : null);
            $this->storeImages($item, $request);
        });

        if ($request->input('_after') === 'show') {
            return redirect()->route('items.show', $item)->with('status', 'تم تحديث القطعة.');
        }

        return back()->with('status', 'تم تحديث القطعة.');
    }

    /**
     * إرجاع قطعة "مفقودة" يدويًا لحالة in_stock (لا يوجد رجوع تلقائي).
     */
    public function restoreMissing(JewelryItem $item)
    {
        if ($item->status !== 'missing') {
            return back()->with('error', 'هذي القطعة مو بحالة مفقودة.');
        }

        $item->update(['status' => 'in_stock']);

        ItemMovement::create([
            'jewelry_item_id' => $item->id,
            'movement_type' => 'restored',
            'created_by_employee_id' => current_employee()?->id,
            'moved_at' => now(),
        ]);

        return back()->with('status', 'تم إرجاع القطعة لحالة متوفرة بالمخزون.');
    }

    public function toggleStore(JewelryItem $item)
    {
        $item->update(['show_in_store' => ! $item->show_in_store]);

        return back()->with('status', $item->show_in_store ? 'تمت إضافة القطعة للمتجر الإلكتروني.' : 'تم إخفاء القطعة من المتجر الإلكتروني.');
    }

    public function addImages(Request $request, JewelryItem $item)
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['image', 'max:5120'],
        ]);

        $this->storeImages($item, $request);

        return back()->with('status', 'تمت إضافة الصورة بنجاح.');
    }

    /**
     * حذف صورة من القطعة. قرار المالك: تُحذف من كل مكان يستخدمها (قطع منسوخة، منتجات معارض، أسطر فواتير الشراء
     * وسندات العرض) ثم الملف نفسه، والواجهة تنبّه قبل التأكيد. لا يُشترط إبقاء صورة واحدة على الأقل.
     */
    public function removeImage(JewelryItem $item, JewelryItemImage $image)
    {
        if ($item->status === 'sold') {
            return back()->with('error', 'القطعة مباعة — لا يمكن تعديلها.');
        }

        abort_unless($image->jewelry_item_id === $item->id, 404);

        $others = ImageFileUsage::totalOthers(ImageFileUsage::otherUsages([$image])[$image->id] ?? []);
        ImageFileUsage::purge($image->path);

        return back()->with('status', $others > 0
            ? "تم حذف الصورة من القطعة ومن {$others} مكان آخر كان يستخدمها."
            : 'تم حذف الصورة.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', TenantRule::exists('product_categories')],
            'name' => ['nullable', 'string', 'max:150'],
            'extra_number' => ['nullable', 'string', 'max:50'],
            'model_number' => ['nullable', 'string', 'max:50'],
            'warehouse_id' => ['required', TenantRule::exists('warehouses')],
            'karat' => ['nullable', 'string', 'max:20'],
            'purity' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'weight_g' => ['nullable', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0'],
            'additional_cost' => ['nullable', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'card_price' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['required', 'in:new,used'],
            'description' => ['nullable', 'string', 'max:2000'],
            'variants' => ['nullable', 'array'],
            'variants.*.variant_definition_id' => ['nullable', TenantRule::exists('product_variant_definitions')],
            'variants.*.value' => ['nullable', 'string', 'max:100'],
            'images.*' => ['nullable', 'image', 'max:5120'],
            'main_image_id' => ['nullable', 'integer'],
        ]);
    }

    /**
     * تثبيت صورة رئيسية: النظام كله يعتبر الصورة الرئيسية أول صورة بالترتيب (`images()` مرتبة بـsort_order،
     * والقوائم والمستندات تأخذ `images->first()`)، فالتثبيت = إعادة ترقيم الصور لتصير المختارة 1 وبقية الصور
     * بترتيبها الحالي بعدها (فلا كتابة إن كان الترتيب كذلك أصلًا). يُتجاهل معرّف غير تابع لهذه القطعة أو قطعة بصورة واحدة.
     * (نسخ الصورة في المعارض/الأسطر لها ترتيبها الخاص ولا تتأثر.)
     */
    private function applyMainImage(JewelryItem $item, ?int $mainImageId): void
    {
        if (! $mainImageId) {
            return;
        }

        $images = $item->images()->reorder()->orderBy('sort_order')->orderBy('id')->get();
        $main = $images->firstWhere('id', $mainImageId);
        if ($images->count() < 2 || ! $main) {
            return;
        }

        $ordered = $images->reject(fn ($image) => $image->id === $main->id)->prepend($main)->values();
        foreach ($ordered as $position => $image) {
            if ((int) $image->sort_order !== $position + 1) {
                $image->update(['sort_order' => $position + 1]);
            }
        }
    }

    private function syncVariants(JewelryItem $item, Request $request): void
    {
        foreach ($request->input('variants', []) as $row) {
            if (empty($row['variant_definition_id']) || ! isset($row['value']) || $row['value'] === '' || (float) $row['value'] <= 0) {
                continue;
            }

            $item->variantValues()->create([
                'variant_definition_id' => $row['variant_definition_id'],
                'value' => $row['value'],
            ]);
        }
    }

    private function storeImages(JewelryItem $item, Request $request): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $nextOrder = $item->images()->max('sort_order') + 1;

        foreach ($request->file('images') as $file) {
            $path = ImageCompressor::compressAndStoreUpload($file, 'items');

            $item->images()->create([
                'path' => $path,
                'sort_order' => $nextOrder++,
            ]);
        }
    }
}
