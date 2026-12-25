<?php

namespace App\Http\Controllers;

use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherImage;
use App\Models\PurchaseVoucherItem;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\Setting;
use App\Models\VariantPrice;
use App\Models\Warehouse;
use App\Services\EmployeeScopeService;
use App\Services\PurchaseVoucherImageService;
use App\Support\CurrentWorkspace;
use App\Support\PurchaseLineRules;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

/**
 * سندات الشراء — مستند توثيق فقط (بيانات العميل + صور القطع + صور الهوية) بلا قيد ولا مخزون.
 * السند يُعدَّل ويُحذف حتى يُقفل، والقفل نهائي. رابط المشاركة العام في SharedPurchaseVoucherController.
 */
class PurchaseVoucherController extends Controller
{
    /** مسارات الملفات المرفوعة بالطلب الحالي — تُحذف لو فشل الـtransaction حتى لا تبقى ملفات يتيمة. */
    private array $storedPaths = [];

    public function __construct(private PurchaseVoucherImageService $images) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $type = in_array($request->query('type'), ['registered', 'cash'], true) ? $request->query('type') : 'all';
        $status = in_array($request->query('status'), ['open', 'locked'], true) ? $request->query('status') : 'all';
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';

        // فلاتر واجهة V2 (من/إلى تاريخ + عدد الصفوف) — اختيارية ولا تغيّر سلوك الواجهة القديمة بدونها.
        $dateFrom = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('from')) ? str_replace('/', '-', (string) $request->query('from')) : '';
        $dateTo = preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', (string) $request->query('to')) ? str_replace('/', '-', (string) $request->query('to')) : '';
        $per = in_array((int) $request->query('per'), [25, 50, 100], true) ? (int) $request->query('per') : (ui_v2() ? 25 : 20);

        $applyFilters = function ($query) use ($search, $type, $dateFrom, $dateTo) {
            return $query
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('voucher_no', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_phone', 'like', "%{$search}%")
                            ->orWhere('customer_id_number', 'like', "%{$search}%")
                            ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                    });
                })
                ->when($type !== 'all', fn ($q) => $q->where('customer_type', $type))
                ->when($dateFrom !== '', fn ($q) => $q->whereDate('voucher_date', '>=', $dateFrom))
                ->when($dateTo !== '', fn ($q) => $q->whereDate('voucher_date', '<=', $dateTo));
        };

        $vouchers = $applyFilters(PurchaseVoucher::query()
            ->with('customer:id,name,phone', 'supplier:id,name,phone')
            ->withCount(['items', 'images']))
            ->when($status === 'locked', fn ($q) => $q->whereNotNull('locked_at'))
            ->when($status === 'open', fn ($q) => $q->whereNull('locked_at'))
            ->orderBy('voucher_date', $sort === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->paginate($per)
            ->withQueryString();

        // أعداد تبويبات الحالة (تحترم البحث والنوع والتاريخ، لا الحالة نفسها).
        $lockedCount = $applyFilters(PurchaseVoucher::query())->whereNotNull('locked_at')->count();
        $allCount = $applyFilters(PurchaseVoucher::query())->count();
        $statusCounts = ['all' => $allCount, 'open' => $allCount - $lockedCount, 'locked' => $lockedCount];
        $filters = ['from' => $dateFrom, 'to' => $dateTo, 'per' => $per];

        $summary = [
            'total' => PurchaseVoucher::count(),
            'locked' => PurchaseVoucher::whereNotNull('locked_at')->count(),
            'this_month' => PurchaseVoucher::whereBetween('voucher_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
        ];

        return view('purchase-vouchers.index', compact('vouchers', 'summary', 'search', 'type', 'status', 'sort', 'statusCounts', 'filters'));
    }

    public function create()
    {
        return view('purchase-vouchers.create', ['voucher' => null, ...$this->lineFormData()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $voucher = null;

        try {
            DB::transaction(function () use ($request, $validated, &$voucher) {
                $voucher = PurchaseVoucher::create([
                    ...$this->headerAttributes($validated),
                    'voucher_no' => PurchaseVoucher::nextNumber(),
                    'share_token' => PurchaseVoucher::newShareToken(),
                    'share_pin' => PurchaseVoucher::newSharePin(),
                    'share_expires_at' => PurchaseVoucher::newShareExpiration(),
                    'created_by_employee_id' => current_employee()?->id,
                ]);

                $this->syncItemsAndImages($request, $voucher, $validated);
            });
        } catch (Throwable $e) {
            if ($voucher?->id) {
                $this->images->deleteAllFor($voucher);
            }

            throw $e;
        }

        return $this->redirectAfterSave($request, $voucher, 'تم حفظ سند الشراء رقم '.$voucher->voucher_no);
    }

    public function show(PurchaseVoucher $purchaseVoucher)
    {
        $purchaseVoucher->load([
            'customer', 'supplier', 'items.images', 'items.category', 'items.warehouse', 'items.variantValues.definition',
            'idImages', 'createdBy', 'lockedBy', 'purchaseInvoice',
        ]);
        $employee = current_employee();

        // المستودع مرحلة مستقلة عند «إنشاء فاتورة شراء» (مودال بصفحة السند) لا خطوة بإدخال القطع
        $warehouses = $this->availableWarehouses();

        return view('purchase-vouchers.show', [
            'voucher' => $purchaseVoucher,
            'setting' => Setting::current(),
            'warehouses' => $warehouses,
            'suggestedWarehouseId' => $this->suggestedWarehouseId($purchaseVoucher, $warehouses),
            'shareUrl' => route('shared.purchase-vouchers.show', $purchaseVoucher->share_token),
            'canCreateInvoice' => $employee && ($employee->is_admin
                || ! app(\App\Services\PagePermissionService::class)->hasAnyConfigured($employee)
                || app(\App\Services\PagePermissionService::class)->can($employee, 'purchase_invoices', 'create')),
        ]);
    }

    public function print(PurchaseVoucher $purchaseVoucher)
    {
        $purchaseVoucher->load(['customer', 'supplier', 'items.images', 'items.category', 'items.variantValues.definition', 'idImages']);

        return view('purchase-vouchers.document', [
            'voucher' => $purchaseVoucher,
            'setting' => Setting::current(),
            'mode' => 'print',
            'idRevealed' => true,
            'imageUrl' => fn (PurchaseVoucherImage $image) => route('purchase-vouchers.image', [$purchaseVoucher, $image]),
        ]);
    }

    public function edit(PurchaseVoucher $purchaseVoucher)
    {
        if ($purchaseVoucher->isLocked()) {
            return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('error', 'السند مقفل ولا يمكن تعديله.');
        }

        $purchaseVoucher->load(['customer', 'items.category', 'items.variantValues', 'items.images', 'idImages']);

        return view('purchase-vouchers.edit', ['voucher' => $purchaseVoucher, ...$this->lineFormData()]);
    }

    public function update(Request $request, PurchaseVoucher $purchaseVoucher)
    {
        if ($purchaseVoucher->isLocked()) {
            return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('error', 'السند مقفل ولا يمكن تعديله.');
        }

        $validated = $this->validated($request, $purchaseVoucher);

        $filesToDelete = [];

        try {
            DB::transaction(function () use ($request, $validated, $purchaseVoucher, &$filesToDelete) {
                $purchaseVoucher->update($this->headerAttributes($validated));
                $filesToDelete = $this->syncItemsAndImages($request, $purchaseVoucher, $validated);
            });
        } catch (Throwable $e) {
            Storage::disk(PurchaseVoucherImage::DISK)->delete($this->storedPaths);

            throw $e;
        }

        // حذف الملفات بعد نجاح الـtransaction فقط، حتى لا نفقد صورًا لو فشل الحفظ
        Storage::disk(PurchaseVoucherImage::DISK)->delete($filesToDelete);

        return $this->redirectAfterSave($request, $purchaseVoucher, 'تم تحديث سند الشراء رقم '.$purchaseVoucher->voucher_no);
    }

    public function destroy(PurchaseVoucher $purchaseVoucher)
    {
        if ($purchaseVoucher->isLocked()) {
            return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('error', 'السند مقفل ولا يمكن حذفه.');
        }

        $purchaseVoucher->delete();

        return redirect()->route('purchase-vouchers.index')->with('status', 'تم حذف سند الشراء رقم '.$purchaseVoucher->voucher_no);
    }

    public function lock(PurchaseVoucher $purchaseVoucher)
    {
        if (! $purchaseVoucher->isLocked()) {
            $purchaseVoucher->update([
                'locked_at' => now(),
                'locked_by_employee_id' => current_employee()?->id,
            ]);
        }

        return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('status', 'تم قفل السند — لا يمكن تعديله أو حذفه بعد الآن.');
    }

    public function regenerateShare(PurchaseVoucher $purchaseVoucher)
    {
        $purchaseVoucher->update([
            'share_token' => PurchaseVoucher::newShareToken(),
            'share_pin' => PurchaseVoucher::newSharePin(),
            'share_expires_at' => PurchaseVoucher::newShareExpiration(),
        ]);

        return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('status', 'تم إنشاء رابط ورمز مشاركة جديدين — الرابط القديم لم يعد يعمل.');
    }

    public function updateShareBlur(Request $request, PurchaseVoucher $purchaseVoucher)
    {
        $validated = $request->validate([
            'share_blur_id' => ['required', 'boolean'],
        ]);

        $purchaseVoucher->update(['share_blur_id' => $validated['share_blur_id']]);

        return redirect()->route('purchase-vouchers.show', $purchaseVoucher)->with('status', $validated['share_blur_id']
            ? 'صورة الهوية ستظهر مموّهة في رابط المشاركة.'
            : 'صورة الهوية ستظهر بوضوح في رابط المشاركة بعد إدخال الرمز.');
    }

    public function image(PurchaseVoucher $purchaseVoucher, PurchaseVoucherImage $image)
    {
        abort_unless($image->purchase_voucher_id === $purchaseVoucher->id, 404);
        abort_unless(Storage::disk(PurchaseVoucherImage::DISK)->exists($image->path), 404);

        return Storage::disk(PurchaseVoucherImage::DISK)->response($image->path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function validated(Request $request, ?PurchaseVoucher $voucher = null): array
    {
        $workspaceId = CurrentWorkspace::id();
        $noStock = current_workspace_is_no_stock();
        // وزن بدون مخزون: العميل/المورد المسجّل لا يحتاج هوية/جنسية/ميلاد/صورة هوية (للنقدي فقط)
        $kycOptional = $noStock && $request->input('customer_type') === PurchaseVoucher::TYPE_REGISTERED;
        $existingItemIds = $voucher ? $voucher->items()->pluck('id')->all() : [];
        $existingImages = $voucher ? $voucher->images()->get(['id', 'kind', 'purchase_voucher_item_id'])->keyBy('id') : collect();

        // نفس قواعد سطر فاتورة الشراء (البطاقة نفسها) حتى تنتقل القطعة للفاتورة بلا أخطاء تحقق
        $validator = validator($request->all(), [
            'customer_type' => ['required', Rule::in([PurchaseVoucher::TYPE_REGISTERED, PurchaseVoucher::TYPE_CASH])],
            'customer_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('customer_type') === PurchaseVoucher::TYPE_REGISTERED && ! ($noStock && $request->filled('supplier_id'))),
                // عميل محذوف (soft delete) مقبول فقط لو هو نفسه عميل السند الحالي، حتى يبقى السند قابلًا للتعديل
                Rule::exists('customers', 'id')->where(fn ($q) => $q->where('workspace_id', $workspaceId)
                    ->where(fn ($w) => $w->whereNull('deleted_at')->when($voucher?->customer_id, fn ($c, $id) => $c->orWhere('id', $id)))),
            ],
            'supplier_id' => $noStock ? [
                'nullable',
                Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('workspace_id', $workspaceId)
                    ->where(fn ($w) => $w->whereNull('deleted_at')->when($voucher?->supplier_id, fn ($c, $id) => $c->orWhere('id', $id)))),
            ] : ['prohibited'],
            'customer_name' => ['nullable', 'required_if:customer_type,'.PurchaseVoucher::TYPE_CASH, 'string', 'max:150'],
            'customer_phone' => ['nullable', 'required_if:customer_type,'.PurchaseVoucher::TYPE_CASH, 'string', 'max:30'],
            'customer_id_number' => [$kycOptional ? 'nullable' : 'required', 'string', 'max:30'],
            'customer_nationality_country_id' => [$kycOptional ? 'nullable' : 'required', 'integer', Rule::exists('country_risk_ratings', 'id')],
            'customer_birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'voucher_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.id' => ['nullable', 'integer', Rule::in($existingItemIds)],
            'lines.*.category_id' => ['required', TenantRule::exists('product_categories')],
            'lines.*.name' => ['nullable', 'string', 'max:150'],
            'lines.*.extra_number' => ['nullable', 'string', 'max:50'],
            'lines.*.model_number' => ['nullable', 'string', 'max:50'],
            'lines.*.karat' => ['nullable', 'string', 'max:20'],
            'lines.*.purity' => ['nullable', 'string', 'max:50'],
            'lines.*.color' => ['nullable', 'string', 'max:50'],
            'lines.*.weight_g' => ['required', 'numeric', 'min:0'],
            'lines.*.cost' => ['required', 'numeric', 'min:0'],
            'lines.*.additional_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.sell_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.card_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.condition' => ['required', 'in:new,used'],
            'lines.*.description' => ['nullable', 'string', 'max:2000'],
            'lines.*.variants' => ['nullable', 'array'],
            'lines.*.variants.*.variant_definition_id' => ['nullable', TenantRule::exists('product_variant_definitions')],
            'lines.*.variants.*.value' => ['nullable', 'string', 'max:100'],
            'lines.*.keep_image_ids' => ['nullable', 'array'],
            'lines.*.keep_image_ids.*' => ['integer', Rule::in($existingImages->keys()->all())],
            'lines.*.images' => ['nullable', 'array', 'max:10'],
            'lines.*.images.*' => ['image', 'max:5120'],
            'keep_id_image_ids' => ['nullable', 'array'],
            'keep_id_image_ids.*' => ['integer', Rule::in($existingImages->keys()->all())],
            'id_images' => ['nullable', 'array', 'max:5'],
            'id_images.*' => ['image', 'max:5120'],
            'after_save' => ['nullable', Rule::in(['index', 'preview'])],
        ], [
            'customer_id.required' => 'اختر العميل أو المورد.',
            'supplier_id.prohibited' => 'المورد غير مدعوم في هذا النوع من مساحات العمل.',
            'customer_name.required_if' => 'اكتب اسم العميل النقدي.',
            'customer_phone.required_if' => 'اكتب رقم جوال العميل.',
            'customer_id_number.required' => 'اكتب رقم هوية العميل.',
            'customer_nationality_country_id.required' => 'اختر جنسية العميل.',
            'customer_birth_date.before_or_equal' => 'تاريخ الميلاد لا يمكن أن يكون بعد اليوم.',
            'lines.required' => 'أضف قطعة واحدة على الأقل.',
            'lines.*.category_id.required' => 'اختر صنف كل قطعة.',
            'lines.*.weight_g.required' => 'اكتب وزن كل قطعة.',
            'lines.*.cost.required' => 'اكتب تكلفة كل قطعة.',
            'lines.*.images.*.image' => 'ملفات صور القطع يجب أن تكون صورًا.',
            'lines.*.images.*.max' => 'حجم صورة القطعة يجب ألا يتجاوز 5 ميجابايت.',
            'id_images.*.image' => 'ملفات صور الهوية يجب أن تكون صورًا.',
            'id_images.*.max' => 'حجم صورة الهوية يجب ألا يتجاوز 5 ميجابايت.',
        ], [
            'voucher_date' => 'تاريخ السند',
            'customer_phone' => 'رقم الجوال',
            'customer_id_number' => 'رقم الهوية',
            'customer_nationality_country_id' => 'الجنسية',
            'customer_birth_date' => 'تاريخ الميلاد',
            'notes' => 'الملاحظات',
        ]);

        // العدّ بنفس تصفية syncItemsAndImages — صورة لا تخص هذي القطعة (أو هوية) لا تُحتسب
        $validator->after(function (Validator $v) use ($request, $existingImages, $kycOptional, $noStock) {
            if ($request->input('customer_type') === PurchaseVoucher::TYPE_REGISTERED && $request->filled('customer_id') && ! $request->filled('supplier_id')) {
                $customer = \App\Models\Customer::withTrashed()->find((int) $request->input('customer_id'));
                if ($customer && trim((string) $customer->phone) === '') {
                    $v->errors()->add('customer_id', 'العميل «'.$customer->name.'» ليس له رقم جوال — أضفه من صفحة العملاء أولًا.');
                }
            }

            foreach ((array) $request->input('lines', []) as $key => $line) {
                $itemId = (int) ($line['id'] ?? 0);
                $kept = collect((array) ($line['keep_image_ids'] ?? []))
                    ->filter(fn ($id) => ($image = $existingImages->get((int) $id))
                        && $image->kind === PurchaseVoucherImage::KIND_ITEM
                        && $itemId && $image->purchase_voucher_item_id === $itemId)
                    ->count();
                $new = count((array) $request->file("lines.$key.images", []));
                if (! $noStock && $kept + $new === 0) {
                    $v->errors()->add("lines.$key.images", 'أضف صورة واحدة على الأقل لكل قطعة.');
                }
            }

            $keptId = collect((array) $request->input('keep_id_image_ids', []))
                ->filter(fn ($id) => $existingImages->get((int) $id)?->kind === PurchaseVoucherImage::KIND_ID)
                ->count();
            $newId = count((array) $request->file('id_images', []));
            if (! $kycOptional && $keptId + $newId === 0) {
                $v->errors()->add('id_images', 'أضف صورة هوية العميل.');
            }
        });

        return $validator->validate();
    }

    private function headerAttributes(array $validated): array
    {
        $isCash = $validated['customer_type'] === PurchaseVoucher::TYPE_CASH;
        $kycOff = current_workspace_is_no_stock() && ! $isCash;

        return [
            'customer_type' => $validated['customer_type'],
            'customer_id' => $isCash || ! empty($validated['supplier_id']) ? null : $validated['customer_id'],
            'supplier_id' => $isCash ? null : ($validated['supplier_id'] ?? null),
            'customer_name' => $isCash ? trim($validated['customer_name']) : null,
            'customer_phone' => $isCash ? ($validated['customer_phone'] ?? null) : null,
            'customer_id_number' => $kycOff ? null : ($validated['customer_id_number'] ?? null),
            'customer_nationality_country_id' => $kycOff ? null : ($validated['customer_nationality_country_id'] ?? null),
            'customer_birth_date' => $kycOff ? null : ($validated['customer_birth_date'] ?? null),
            'voucher_date' => $validated['voucher_date'],
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function syncItemsAndImages(Request $request, PurchaseVoucher $voucher, array $validated): array
    {
        $existingImages = $voucher->images()->get()->keyBy('id');

        // صور الهوية المحتفظ بها: فقط ما هو فعلًا من نوع هوية
        $keptImageIds = collect($validated['keep_id_image_ids'] ?? [])->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $existingImages->get($id)?->kind === PurchaseVoucherImage::KIND_ID);

        $keptItemIds = [];
        $sort = 0;

        foreach ($validated['lines'] as $key => $row) {
            $item = ! empty($row['id'])
                ? $voucher->items()->findOrFail($row['id'])
                : new PurchaseVoucherItem(['purchase_voucher_id' => $voucher->id]);

            // المستودع لا يُقبل من الطلب ولا يُكتب هنا: القطعة الجديدة بلا مستودع، والقطعة القديمة تحتفظ بقيمتها
            // المحفوظة سلفًا كما هي (سندات قبل هذا التغيير). المستودع يُختار عند إنشاء فاتورة الشراء.
            $item->fill([
                'category_id' => $row['category_id'],
                'name' => $row['name'] ?? null,
                'extra_number' => $row['extra_number'] ?? null,
                'model_number' => $row['model_number'] ?? null,
                'karat' => $row['karat'] ?? null,
                'purity' => $row['purity'] ?? null,
                'color' => $row['color'] ?? null,
                'weight_g' => $row['weight_g'],
                'cost' => $row['cost'],
                'additional_cost' => $row['additional_cost'] ?? 0,
                'sell_price' => $row['sell_price'] ?? 0,
                'card_price' => $row['card_price'] ?? null,
                'condition' => $row['condition'],
                'description' => $row['description'] ?? null,
                'sort_order' => $sort++,
            ])->save();
            $keptItemIds[] = $item->id;

            // نفس منطق فاتورة الشراء: تُتجاهل المتغيرات الفارغة أو غير الموجبة
            $item->variantValues()->delete();
            foreach ($row['variants'] ?? [] as $variant) {
                if (empty($variant['variant_definition_id']) || ! isset($variant['value']) || $variant['value'] === '' || (float) $variant['value'] <= 0) {
                    continue;
                }
                $item->variantValues()->create([
                    'variant_definition_id' => $variant['variant_definition_id'],
                    'value' => $variant['value'],
                ]);
            }

            // صور القطعة المحتفظ بها: فقط صور قطع تخص هذي القطعة نفسها
            $keep = collect($row['keep_image_ids'] ?? [])->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $existingImages->get($id)?->kind === PurchaseVoucherImage::KIND_ITEM
                    && $existingImages[$id]->purchase_voucher_item_id === $item->id);
            $keptImageIds = $keptImageIds->merge($keep);

            $order = (int) $keep->map(fn ($id) => $existingImages[$id]->sort_order)->max() + 1;
            foreach ($request->file("lines.$key.images", []) as $file) {
                $this->storeImage($voucher, $file, PurchaseVoucherImage::KIND_ITEM, $item->id, $order++);
            }
        }

        $idOrder = (int) $existingImages->where('kind', PurchaseVoucherImage::KIND_ID)->max('sort_order') + 1;
        foreach ($request->file('id_images', []) as $file) {
            $this->storeImage($voucher, $file, PurchaseVoucherImage::KIND_ID, null, $idOrder++);
        }

        $removedImages = $existingImages->reject(fn ($image) => $keptImageIds->contains($image->id));
        PurchaseVoucherImage::whereIn('id', $removedImages->keys())->delete();

        // line_variant_values جدول morph مشترك بلا cascade — تُحذف يدويًا قبل حذف القطعة
        $removedItems = $voucher->items()->whereNotIn('id', $keptItemIds)->get();
        foreach ($removedItems as $removedItem) {
            $removedItem->variantValues()->delete();
            $removedItem->delete();
        }

        return $removedImages->flatMap(fn ($image) => array_filter([$image->path, $image->blurred_path]))->values()->all();
    }

    /**
     * بيانات بطاقة القطعة المشتركة (purchases/_line-card). السند بلا مستودع، فالقائمة فارغة عمدًا
     * (البطاقة تقرأ $warehouses دائمًا) — والمستودع يُختار عند إنشاء الفاتورة (show + PurchaseInvoiceController::create).
     */
    private function lineFormData(): array
    {
        return [
            'countries' => \App\Models\CountryRiskRating::orderBy('country_name_ar')->get(['id', 'country_name_ar']),
            'categories' => ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'warehouses' => collect(),
            'variantDefinitions' => ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get(),
            'variantPrices' => VariantPrice::pluck('price', 'variant_definition_id'),
        ];
    }

    /** مستودعات الجرد المسموحة للموظف — نفس مصدر PurchaseInvoiceController::formData. */
    private function availableWarehouses(): Collection
    {
        $allowedWarehouseIds = app(EmployeeScopeService::class)->allowedWarehouseIds();

        return Warehouse::where('type', 'inventory')
            ->when($allowedWarehouseIds !== null, fn ($q) => $q->whereIn('id', $allowedWarehouseIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * المستودع المقترح مسبقًا بمودال إنشاء الفاتورة: المستودع المشترك لكل القطع إن كان وحيدًا ومحفوظًا
     * (سندات قديمة) وضمن المسموح، وإلا المستودع الوحيد المتاح، وإلا لا اقتراح.
     */
    private function suggestedWarehouseId(PurchaseVoucher $voucher, Collection $warehouses): ?int
    {
        $saved = $voucher->items->pluck('warehouse_id');

        if ($saved->isNotEmpty() && $saved->every(fn ($id) => $id !== null) && $saved->unique()->count() === 1) {
            $common = (int) $saved->first();
            if ($warehouses->contains('id', $common)) {
                return $common;
            }
        }

        return $warehouses->count() === 1 ? (int) $warehouses->first()->id : null;
    }

    private function storeImage(PurchaseVoucher $voucher, $file, string $kind, ?int $itemId, int $order): void
    {
        $image = $this->images->store($voucher, $file, $kind, $itemId, $order);
        array_push($this->storedPaths, ...array_filter([$image->path, $image->blurred_path]));
    }

    private function redirectAfterSave(Request $request, PurchaseVoucher $voucher, string $message)
    {
        return $request->input('after_save') === 'preview'
            ? redirect()->route('purchase-vouchers.show', $voucher)->with('status', $message)
            : redirect()->route('purchase-vouchers.index')->with('status', $message);
    }
}
