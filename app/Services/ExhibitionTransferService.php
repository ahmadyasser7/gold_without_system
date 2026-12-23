<?php

namespace App\Services;

use App\Models\Exhibition;
use App\Models\ExhibitionClosingReport;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionProduct;
use App\Models\ExhibitionProductReturnGroup;
use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use App\Models\ExhibitionSupplier;
use App\Models\ExhibitionTransferVoucher;
use App\Models\ExhibitionTransferVoucherItem;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Support\ImageCompressor;
use Illuminate\Support\Facades\Storage;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExhibitionTransferService
{
    /** @var array<int, string> صور رُفعت بسند جارٍ — تُحذف من القرص لو تراجع السند */
    private array $storedImagePaths = [];

    public function __construct(
        private ExhibitionExpenseService $expenseService,
        private ExhibitionSalePostingService $salePostingService,
    ) {}

    /**
     * نقل قطعة من المخزون الرئيسي للمعرض (مسار أ).
     */
    public function transferFromInventory(Exhibition $exhibition, JewelryItem $item, array $data, ?ExhibitionTransferVoucher $voucher = null): ExhibitionProduct
    {
        if ($item->status !== 'in_stock') {
            throw ValidationException::withMessages(['item' => 'القطعة "'.$item->item_code.'" غير متوفرة للنقل حاليًا.']);
        }

        return DB::transaction(function () use ($exhibition, $item, $data, $voucher) {
            $product = ExhibitionProduct::create([
                'exhibition_id' => $exhibition->id,
                'transfer_voucher_id' => $voucher?->id,
                'source_type' => 'inventory',
                'origin' => 'saudi',
                'jewelry_item_id' => $item->id,
                'item_code' => $item->item_code,
                'category_id' => $item->category_id,
                'name' => $item->name,
                'extra_number' => $item->extra_number,
                'model_number' => $item->model_number,
                'karat' => $item->karat,
                'weight_g' => $item->weight_g,
                'cost_price' => $item->cost,
                'exhibition_price' => $data['exhibition_price'],
                'declared_value' => $data['declared_value'] ?? null,
                'quantity' => 1,
                'remaining_quantity' => 1,
                'status' => 'available',
                'notes' => $data['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($item->variantValues as $variantValue) {
                $product->variantValues()->create([
                    'variant_definition_id' => $variantValue->variant_definition_id,
                    'value' => $variantValue->value,
                ]);
            }

            foreach ($item->images as $image) {
                $product->images()->create(['path' => $image->path, 'sort_order' => $image->sort_order]);
            }

            $item->update(['status' => 'in_exhibition']);

            $voucher
                ? $this->logMovement($item, 'to_exhibition', 'exhibition_transfer_voucher', $voucher->id, $voucher->voucher_no, $exhibition->name, null, now())
                : $this->logMovement($item, 'to_exhibition', 'exhibition', $exhibition->id, $exhibition->code, $exhibition->name, null, now());

            return $product;
        });
    }

    /**
     * إدخال قطعة خارجية (مسار ب) — بدون ربط بالمخزون الرئيسي.
     */
    public function addExternalProduct(Exhibition $exhibition, ExhibitionSupplier $supplier, array $data, ?ExhibitionTransferVoucher $voucher = null): ExhibitionProduct
    {
        if ($supplier->exhibition_id !== $exhibition->id) {
            throw ValidationException::withMessages(['exhibition_supplier_id' => 'المورد لا ينتمي لهذا المعرض.']);
        }

        // القطعة الخارجية كميتها دائمًا 1 — النسخة الثانية تُدخل كقطعة مستقلة.
        $quantity = 1;

        $product = ExhibitionProduct::create([
            'exhibition_id' => $exhibition->id,
            'transfer_voucher_id' => $voucher?->id,
            'source_type' => 'external',
            'origin' => $voucher?->origin ?? ($data['origin'] ?? 'exhibition'),
            'exhibition_supplier_id' => $supplier->id,
            'item_code' => ExhibitionProduct::nextExternalCode(),
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'extra_number' => $data['extra_number'] ?? null,
            'model_number' => $data['model_number'] ?? null,
            'karat' => $data['karat'] ?? null,
            'weight_g' => $data['weight_g'] ?? null,
            'diamond_weight' => $data['diamond_weight'] ?? null,
            'colored_stone_weight' => $data['colored_stone_weight'] ?? null,
            'large_stone_weight' => $data['large_stone_weight'] ?? null,
            'cost_price' => $data['cost_price'] ?? 0,
            'exhibition_price' => $data['exhibition_price'],
            'declared_value' => $data['declared_value'] ?? null,
            'quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'status' => 'available',
            'notes' => $data['notes'] ?? null,
            'created_by_employee_id' => current_employee()?->id,
        ]);

        foreach (array_values($data['images'] ?? []) as $order => $file) {
            $path = ImageCompressor::compressAndStoreUpload($file, 'exhibition-products');
            $this->storedImagePaths[] = $path;
            $product->images()->create(['path' => $path, 'sort_order' => $order]);
        }

        return $product;
    }

    /**
     * سند نقل قطع للمعرض: أسطر من المخزون وأسطر خارجية في transaction واحدة — أي سطر فاسد
     * يلغي السند كله. القفل على صف المعرض يسلسل السندات المتزامنة فيبقى ترقيم السند وكود
     * القطع الخارجية بدون تكرار.
     *
     * @param  array{voucher_date: string, notes?: ?string}  $header
     * @param  array<int, array<string, mixed>>  $lines  كل سطر فيه type = inventory|external
     */
    public function createTransferVoucher(Exhibition $exhibition, array $header, array $lines): ExhibitionTransferVoucher
    {
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'أضف قطعة واحدة على الأقل للسند.']);
        }

        $this->storedImagePaths = [];

        try {
            return $this->runTransferVoucher($exhibition, $header, $lines);
        } catch (\Throwable $e) {
            foreach ($this->storedImagePaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }
    }

    private function runTransferVoucher(Exhibition $exhibition, array $header, array $lines): ExhibitionTransferVoucher
    {
        return DB::transaction(function () use ($exhibition, $header, $lines) {
            $exhibition = Exhibition::lockForUpdate()->findOrFail($exhibition->id);
            if ($exhibition->status === 'closed') {
                throw ValidationException::withMessages(['exhibition' => 'المعرض مُقفل — لا يمكن نقل قطع إليه.']);
            }

            $voucher = ExhibitionTransferVoucher::create([
                'exhibition_id' => $exhibition->id,
                'voucher_type' => 'transfer',
                'source_kind' => $header['source_kind'] ?? null,
                'origin' => ($header['source_kind'] ?? null) === 'external' && in_array($header['origin'] ?? null, ['saudi', 'exhibition'], true)
                    ? $header['origin']
                    : (($header['source_kind'] ?? null) === 'external' ? 'exhibition' : 'saudi'),
                'voucher_no' => ExhibitionTransferVoucher::nextNumber($exhibition),
                'voucher_date' => $header['voucher_date'],
                'notes' => $header['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            $seenItemIds = [];
            foreach ($lines as $line) {
                if (($line['type'] ?? null) === 'inventory') {
                    $itemId = (int) $line['jewelry_item_id'];
                    if (in_array($itemId, $seenItemIds, true)) {
                        throw ValidationException::withMessages(['lines' => 'القطعة نفسها مكررة داخل السند.']);
                    }
                    $seenItemIds[] = $itemId;

                    $item = JewelryItem::lockForUpdate()->findOrFail($itemId);
                    $product = $this->transferFromInventory($exhibition, $item, $line, $voucher);
                } else {
                    $supplier = ExhibitionSupplier::findOrFail($line['exhibition_supplier_id']);
                    $product = $this->addExternalProduct($exhibition, $supplier, $line, $voucher);
                }

                $voucher->lines()->create([
                    'exhibition_product_id' => $product->id,
                    'exhibition_price' => $product->exhibition_price,
                    'declared_value' => $product->declared_value,
                ]);
            }

            return $voucher;
        });
    }

    /**
     * القطع الموجودة فعليًا بالمعرض حاليًا (متوفرة ولها كمية متبقية)، للمصدر المطلوب — هي
     * المصدر الوحيد لاختيار قطع سندات الجرد والمرتجع. سند الجرد يستثني القطع المجرودة سابقًا.
     */
    public function presentProducts(Exhibition $exhibition, string $sourceKind, ?int $supplierId = null, bool $excludeCounted = false)
    {
        return ExhibitionProduct::query()
            ->where('exhibition_id', $exhibition->id)
            ->where('source_type', $sourceKind)
            ->where('status', 'available')
            ->where('remaining_quantity', '>', 0)
            ->when($supplierId, fn ($q) => $q->where('exhibition_supplier_id', $supplierId))
            ->when($excludeCounted, fn ($q) => $q->whereDoesntHave('voucherItems', fn ($iq) => $iq->whereHas('voucher', fn ($vq) => $vq->where('voucher_type', 'stocktake'))));
    }

    /**
     * سند جرد بعد المعرض: يثبّت أن هذي القطع متبقية داخل المعرض. لا يغيّر أي حالة ولا مخزون —
     * يُسمح بعدة سندات جرد، لكن القطعة اللي جُردت بسند سابق تُرفض برقم ذاك السند.
     *
     * @param  array{voucher_date: string, notes?: ?string}  $header
     * @param  array<int, int>  $productIds
     */
    public function createStocktakeVoucher(Exhibition $exhibition, array $header, array $productIds, string $sourceKind): ExhibitionTransferVoucher
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if ($productIds === []) {
            throw ValidationException::withMessages(['product_ids' => 'اختر قطعة واحدة على الأقل للجرد.']);
        }

        return DB::transaction(function () use ($exhibition, $header, $productIds, $sourceKind) {
            $exhibition = Exhibition::lockForUpdate()->findOrFail($exhibition->id);

            $products = ExhibitionProduct::where('exhibition_id', $exhibition->id)->whereIn('id', $productIds)->lockForUpdate()->get();
            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages(['product_ids' => 'إحدى القطع لا تنتمي لهذا المعرض.']);
            }

            foreach ($products as $product) {
                if ($product->source_type !== $sourceKind) {
                    throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$product->item_code.'" ليست من نوع المصدر المختار.']);
                }
                if ($product->status !== 'available' || $product->remaining_quantity <= 0) {
                    throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$product->item_code.'" غير موجودة بالمعرض حاليًا (حالتها: '.$product->statusLabel().').']);
                }
            }

            $counted = ExhibitionTransferVoucherItem::query()
                ->whereIn('exhibition_product_id', $productIds)
                ->whereHas('voucher', fn ($q) => $q->where('voucher_type', 'stocktake'))
                ->with('voucher:id,voucher_no', 'exhibitionProduct:id,item_code')
                ->first();
            if ($counted) {
                throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$counted->exhibitionProduct->item_code.'" جُردت سابقًا بالسند '.$counted->voucher->voucher_no.'.']);
            }

            $origins = $products->pluck('origin')->unique();

            $voucher = ExhibitionTransferVoucher::create([
                'exhibition_id' => $exhibition->id,
                'voucher_type' => 'stocktake',
                'source_kind' => $sourceKind,
                'origin' => $origins->count() === 1 ? $origins->first() : 'saudi',
                'voucher_no' => ExhibitionTransferVoucher::nextNumber($exhibition, 'stocktake'),
                'voucher_date' => $header['voucher_date'],
                'notes' => $header['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($products as $product) {
                $voucher->lines()->create([
                    'exhibition_product_id' => $product->id,
                    'exhibition_price' => $product->exhibition_price,
                    'declared_value' => $product->declared_value,
                ]);
            }

            return $voucher;
        });
    }

    /**
     * سند مرتجع (حركة مخزون فعلية). المخزون: القطع ترجع للمخزون الرئيسي (نفس شروط pullBack).
     * الخارجية: ترجع للمورد المختار — سند لمورد واحد، وتُسحب من كمية المعرض وتصير "مُرجعة".
     * يشتغل قبل الإقفال وبعده؛ بعد الإقفال غالبًا ما فيه قطع موجودة فيُرفض بسبب الحالة.
     *
     * @param  array{voucher_date: string, notes?: ?string}  $header
     * @param  array<int, int>  $productIds
     */
    public function createReturnVoucher(Exhibition $exhibition, array $header, array $productIds, string $sourceKind = 'inventory', ?int $supplierId = null): ExhibitionTransferVoucher
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if ($productIds === []) {
            throw ValidationException::withMessages(['product_ids' => 'اختر قطعة واحدة على الأقل للإرجاع.']);
        }
        if ($sourceKind === 'external' && ! $supplierId) {
            throw ValidationException::withMessages(['exhibition_supplier_id' => 'اختر المورد الذي ستُرجَع له القطع.']);
        }

        return DB::transaction(function () use ($exhibition, $header, $productIds, $sourceKind, $supplierId) {
            $exhibition = Exhibition::lockForUpdate()->findOrFail($exhibition->id);

            if ($sourceKind === 'external') {
                $supplier = ExhibitionSupplier::findOrFail($supplierId);
                if ($supplier->exhibition_id !== $exhibition->id) {
                    throw ValidationException::withMessages(['exhibition_supplier_id' => 'المورد لا ينتمي لهذا المعرض.']);
                }
            }

            $products = ExhibitionProduct::where('exhibition_id', $exhibition->id)
                ->whereIn('id', $productIds)->lockForUpdate()->get();
            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages(['product_ids' => 'إحدى القطع لا تنتمي لهذا المعرض.']);
            }

            foreach ($products as $product) {
                if ($product->source_type !== $sourceKind) {
                    throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$product->item_code.'" ليست من نوع المصدر المختار.']);
                }
                if ($sourceKind === 'external' && (int) $product->exhibition_supplier_id !== (int) $supplierId) {
                    throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$product->item_code.'" لا تتبع المورد المختار.']);
                }
                if ($product->status !== 'available') {
                    throw ValidationException::withMessages(['product_ids' => 'القطعة "'.$product->item_code.'" غير موجودة بالمعرض للإرجاع (حالتها: '.$product->statusLabel().').']);
                }
            }

            $origins = $products->pluck('origin')->unique();

            $voucher = ExhibitionTransferVoucher::create([
                'exhibition_id' => $exhibition->id,
                'voucher_type' => 'return',
                'source_kind' => $sourceKind,
                'origin' => $origins->count() === 1 ? $origins->first() : 'saudi',
                'voucher_no' => ExhibitionTransferVoucher::nextNumber($exhibition, 'return'),
                'voucher_date' => $header['voucher_date'],
                'notes' => $header['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($products as $product) {
                if ($sourceKind === 'inventory') {
                    $this->pullBack($product, $voucher);
                } else {
                    // لا تُحدَّث returned_quantity — ذاك الحقل لمرتجعات البيع فقط (يدخل بحساب تكلفة المبيعات).
                    $product->update(['remaining_quantity' => 0, 'status' => 'returned']);
                }

                $voucher->lines()->create([
                    'exhibition_product_id' => $product->id,
                    'exhibition_price' => $product->exhibition_price,
                    'declared_value' => $product->declared_value,
                ]);
            }

            return $voucher;
        });
    }

    /**
     * سحب قطعة غير مباعة من المعرض — ترجع القطعة الأصلية (لو من المخزون) لحالة "متوفرة".
     */
    public function pullBack(ExhibitionProduct $product, ?ExhibitionTransferVoucher $voucher = null): void
    {
        if ($product->status !== 'available') {
            throw ValidationException::withMessages(['product' => 'لا يمكن سحب القطعة "'.$product->item_code.'" — حالتها الحالية: '.$product->statusLabel().'.']);
        }

        if ($product->sold_quantity > 0 || $product->returned_quantity > 0) {
            throw ValidationException::withMessages(['product' => 'لا يمكن سحب هذه القطعة — عليها عمليات بيع/إرجاع سابقة.']);
        }

        DB::transaction(function () use ($product, $voucher) {
            if ($product->source_type === 'inventory' && $product->jewelryItem) {
                $product->jewelryItem->update(['status' => 'in_stock']);
                $voucher
                    ? $this->logMovement($product->jewelryItem, 'from_exhibition', 'exhibition_transfer_voucher', $voucher->id, $voucher->voucher_no, $product->exhibition->name, null, now())
                    : $this->logMovement($product->jewelryItem, 'from_exhibition', 'exhibition', $product->exhibition_id, $product->exhibition->code, $product->exhibition->name, null, now());
            }

            $product->update(['status' => 'archived', 'remaining_quantity' => 0]);
        });
    }

    /**
     * بيع بالمعرض — يُرحّل فورًا بدون مسودة، وبدون أي أثر محاسبي.
     */
    public function sell(Exhibition $exhibition, array $data): ExhibitionSale
    {
        if ($exhibition->status !== 'active') {
            throw ValidationException::withMessages(['exhibition' => 'المعرض غير نشط حاليًا.']);
        }

        $productIds = collect($data['lines'])->pluck('exhibition_product_id')->unique();
        $products = ExhibitionProduct::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($data['lines'] as $line) {
            $product = $products->get($line['exhibition_product_id']);
            $qty = (int) $line['qty'];
            if (! $product || $product->exhibition_id !== $exhibition->id) {
                throw ValidationException::withMessages(['lines' => 'إحدى القطع لا تنتمي لهذا المعرض.']);
            }
            if ($product->status !== 'available' || $qty > $product->remaining_quantity) {
                throw ValidationException::withMessages(['lines' => 'القطعة "'.$product->item_code.'" غير متوفرة بالكمية المطلوبة.']);
            }
        }

        $hasParty = ! empty($data['customer_id']) || ! empty($data['exhibition_customer_id']);
        if (! $hasParty && empty($data['cash_account_id'])) {
            throw ValidationException::withMessages(['cash_account_id' => 'اختر الصندوق المستلم للبيع النقدي.']);
        }

        return DB::transaction(function () use ($exhibition, $data, $products, $hasParty) {
            $total = 0;
            foreach ($data['lines'] as $line) {
                $total += round((float) $line['unit_price'] * (int) $line['qty'], 2);
            }

            $sale = ExhibitionSale::create([
                'exhibition_id' => $exhibition->id,
                'sale_no' => ExhibitionSale::nextNumber($exhibition),
                'customer_id' => $data['customer_id'] ?? null,
                'exhibition_customer_id' => $data['exhibition_customer_id'] ?? null,
                'walk_in_name' => $data['walk_in_name'] ?? null,
                'walk_in_phone' => $data['walk_in_phone'] ?? null,
                'cash_account_id' => $hasParty ? null : ($data['cash_account_id'] ?? null),
                'total' => round($total, 2),
                'status' => 'posted',
                'notes' => $data['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($data['lines'] as $line) {
                $product = $products->get($line['exhibition_product_id']);
                $qty = (int) $line['qty'];
                $unitPrice = (float) $line['unit_price'];

                $sale->lines()->create([
                    'exhibition_product_id' => $product->id,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => round($unitPrice * $qty, 2),
                ]);

                $remaining = $product->remaining_quantity - $qty;
                $product->update([
                    'remaining_quantity' => $remaining,
                    'sold_quantity' => $product->sold_quantity + $qty,
                    'status' => $remaining <= 0 ? 'sold_out' : 'available',
                ]);

                if ($product->source_type === 'inventory' && $product->jewelryItem) {
                    $product->jewelryItem->update(['status' => 'sold']);
                    $this->logMovement($product->jewelryItem, 'exhibition_sale_out', 'exhibition_sale', $sale->id, $sale->sale_no, $sale->partyName(), $unitPrice * $qty, now());
                }
            }

            return $sale;
        });
    }

    /**
     * إلغاء فاتورة بيع بالمعرض — يرجّع كل الكميات والحالات (لا حذف).
     */
    public function cancelSale(ExhibitionSale $sale): void
    {
        if ($sale->status !== 'posted') {
            throw ValidationException::withMessages(['sale' => 'هذي الفاتورة ملغاة بالفعل.']);
        }

        // لو الفاتورة أصلاً ترحّلت محاسبيًا (يعني المعرض اتقفل ورحّل قيوده)، الإلغاء العادي
        // ما يكفي — لازم قيد عكسي صريح بدل ما نخلي القيد المُرحّل يعكس واقع ما عاد صحيح.
        // ما بنيناها هنا عمدًا (نطاق أوسع)؛ الحل المؤقت الآمن: امنع الإلغاء بعد الترحيل.
        if ($sale->journal_entry_id) {
            throw ValidationException::withMessages(['sale' => 'هذي الفاتورة مُرحّلة محاسبيًا بالفعل (المعرض مُقفل) — لا يمكن إلغاؤها. استخدم مرتجع بيع بدل الإلغاء لو المعرض لسه مفتوح، أو قيد تسوية يدوي لو مُقفل.']);
        }

        if ($sale->exhibition->status === 'closed') {
            throw ValidationException::withMessages(['sale' => 'المعرض مُقفل — لا يمكن إلغاء فواتيره.']);
        }

        // الإلغاء يرجّع كمية كل الأسطر كاملة، فلو عليها مرتجع سابق تنعدّ الكمية المرتجعة مرتين.
        if ($sale->returns()->exists()) {
            throw ValidationException::withMessages(['sale' => 'هذي الفاتورة عليها مرتجع بيع — لا يمكن إلغاؤها. أنشئ مرتجعًا لباقي الكميات بدل الإلغاء.']);
        }

        DB::transaction(function () use ($sale) {
            $sale->loadMissing('lines.exhibitionProduct.jewelryItem');

            foreach ($sale->lines as $line) {
                $product = $line->exhibitionProduct;
                $product->update([
                    'remaining_quantity' => $product->remaining_quantity + $line->qty,
                    'sold_quantity' => max(0, $product->sold_quantity - $line->qty),
                    'status' => 'available',
                ]);

                if ($product->source_type === 'inventory' && $product->jewelryItem) {
                    $product->jewelryItem->update(['status' => 'in_exhibition']);
                    $this->logMovement($product->jewelryItem, 'from_exhibition', 'exhibition_sale', $sale->id, $sale->sale_no, $sale->partyName(), null, now());
                }
            }

            $sale->update(['status' => 'canceled']);
        });
    }

    /**
     * مرتجع بالمعرض — نهائي بمجرد الإنشاء، بوجهة مستقلة لكل سطر.
     */
    public function postReturn(ExhibitionSale $sale, array $data): ExhibitionReturn
    {
        if ($sale->status !== 'posted') {
            throw ValidationException::withMessages(['sale' => 'لا يمكن إنشاء مرتجع لفاتورة غير مُرحّلة.']);
        }

        $sale->loadMissing('exhibition');
        $lineIds = collect($data['lines'])->pluck('exhibition_sale_item_id')->unique();
        $saleItems = $sale->lines()->whereIn('id', $lineIds)->get()->keyBy('id');

        foreach ($data['lines'] as $line) {
            $saleItem = $saleItems->get($line['exhibition_sale_item_id']);
            $qty = (int) $line['qty'];
            if (! $saleItem) {
                throw ValidationException::withMessages(['lines' => 'أحد الأسطر لا ينتمي لهذه الفاتورة.']);
            }
            if ($qty > ($saleItem->qty - $saleItem->returnedQty())) {
                throw ValidationException::withMessages(['lines' => 'الكمية المطلوب إرجاعها أكبر من المتاح لهذا السطر.']);
            }
            if ($line['return_to'] === 'main_inventory' && $saleItem->exhibitionProduct->source_type !== 'inventory') {
                throw ValidationException::withMessages(['lines' => 'قطعة خارجية لا يمكن إرجاعها للمخزون الرئيسي.']);
            }
        }

        return DB::transaction(function () use ($sale, $data, $saleItems) {
            $return = ExhibitionReturn::create([
                'exhibition_sale_id' => $sale->id,
                'return_no' => ExhibitionReturn::nextNumber($sale->exhibition),
                'refund_method' => $data['refund_method'],
                'notes' => $data['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($data['lines'] as $line) {
                $saleItem = $saleItems->get($line['exhibition_sale_item_id']);
                $qty = (int) $line['qty'];
                $returnTo = $line['return_to'];
                $product = $saleItem->exhibitionProduct;

                $return->lines()->create([
                    'exhibition_sale_item_id' => $saleItem->id,
                    'exhibition_product_id' => $product->id,
                    'qty' => $qty,
                    'return_to' => $returnTo,
                ]);

                $product->update(['returned_quantity' => $product->returned_quantity + $qty]);

                match ($returnTo) {
                    'exhibition_stock' => $product->update([
                        'remaining_quantity' => $product->remaining_quantity + $qty,
                        'status' => 'available',
                    ]),
                    'main_inventory' => $this->returnToMainInventory($product, $return),
                    'damaged' => $this->markDamaged($product, $return),
                    'excluded' => $product->update(['status' => 'archived']),
                };
            }

            return $return;
        });
    }

    private function returnToMainInventory(ExhibitionProduct $product, ExhibitionReturn $return): void
    {
        $product->update(['status' => 'returned']);

        if ($product->jewelryItem) {
            $product->jewelryItem->update(['status' => 'in_stock']);
            $this->logMovement($product->jewelryItem, 'exhibition_return_in', 'exhibition_return', $return->id, $return->return_no, $return->exhibitionSale->partyName(), null, now());
        }
    }

    private function markDamaged(ExhibitionProduct $product, ExhibitionReturn $return): void
    {
        $product->update(['status' => 'damaged']);

        if ($product->jewelryItem) {
            $product->jewelryItem->update(['status' => 'damaged']);
            $this->logMovement($product->jewelryItem, 'exhibition_return_in', 'exhibition_return', $return->id, $return->return_no, $return->exhibitionSale->partyName(), null, now());
        }
    }

    /**
     * إرجاع الفائض جملة حسب المورد — لقطع "الخارجية" المتوفرة فقط.
     */
    public function bulkReturnBySupplier(Exhibition $exhibition, ExhibitionSupplier $supplier, array $data): ExhibitionProductReturnGroup
    {
        if ($supplier->exhibition_id !== $exhibition->id) {
            throw ValidationException::withMessages(['exhibition_supplier_id' => 'المورد لا ينتمي لهذا المعرض.']);
        }

        $products = ExhibitionProduct::whereIn('id', $data['exhibition_product_ids'])->get();

        foreach ($products as $product) {
            if ($product->exhibition_supplier_id !== $supplier->id || $product->status !== 'available') {
                throw ValidationException::withMessages(['exhibition_product_ids' => 'القطعة "'.$product->item_code.'" لا تنتمي لهذا المورد أو غير متوفرة.']);
            }
        }

        return DB::transaction(function () use ($exhibition, $supplier, $data, $products) {
            $group = ExhibitionProductReturnGroup::create([
                'exhibition_id' => $exhibition->id,
                'exhibition_supplier_id' => $supplier->id,
                'return_no' => ExhibitionProductReturnGroup::nextNumber($exhibition),
                'return_date' => $data['return_date'],
                'notes' => $data['notes'] ?? null,
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach ($products as $product) {
                $group->lines()->create(['exhibition_product_id' => $product->id]);

                // ملاحظة: لا تُحدَّث returned_quantity هنا — هذا الحقل يُمثّل حصريًا كميات "بيعت ثم رُجّعت"
                // (عبر مرتجع بيع فعلي) وتُستخدم في حساب تكلفة المبيعات بتقرير الإغلاق؛ الإرجاع الجملة هنا
                // لقطع لم تُبع أصلًا، فقط تُسحب من كمية "المتوفر بالمعرض" دون التأثير على ذلك الحساب.
                $product->update([
                    'remaining_quantity' => 0,
                    'status' => 'returned',
                ]);
            }

            return $group;
        });
    }

    /**
     * إغلاق المعرض النهائي — تحديد وجهة كل قطعة متبقية إجباريًا، ثم إنشاء تقرير التسوية المُجمّد.
     *
     * @param  array<int, array{action:string, target_exhibition_id?:int, target_warehouse_id?:int}>  $destinations  keyed by exhibition_product_id
     */
    public function closeExhibition(Exhibition $exhibition, array $destinations, bool $postAccounting = false): ExhibitionClosingReport
    {
        if (! in_array($exhibition->status, ['draft', 'active'], true)) {
            throw ValidationException::withMessages(['exhibition' => 'هذا المعرض مُقفل بالفعل.']);
        }

        $remaining = $exhibition->products()->where('remaining_quantity', '>', 0)->get();

        foreach ($remaining as $product) {
            if (empty($destinations[$product->id]['action'])) {
                throw ValidationException::withMessages(['destinations' => 'يجب تحديد وجهة للقطعة "'.$product->item_code.'" قبل الإغلاق.']);
            }
        }

        return DB::transaction(function () use ($exhibition, $remaining, $destinations, $postAccounting) {
            // إعادة فحص الحالة تحت قفل: ضغطتان متزامنتان على "إقفال" لا تُنفَّذان معًا
            if (! Exhibition::whereKey($exhibition->id)->lockForUpdate()->whereIn('status', ['draft', 'active'])->exists()) {
                throw ValidationException::withMessages(['exhibition' => 'هذا المعرض مُقفل بالفعل.']);
            }

            foreach ($remaining as $product) {
                $this->applyClosingDestination($product, $destinations[$product->id]);
            }

            if ($postAccounting) {
                $this->postAllAccounting($exhibition);
            }

            $report = $this->buildClosingReport($exhibition);
            $report->update(['accounting_posted' => $postAccounting]);

            $exhibition->update(['status' => 'closed', 'closed_at' => now()]);

            return $report;
        });
    }

    /**
     * يرحّل كل ما لم يُرحَّل بعد بهذا المعرض — كل مصروف بتاريخه الأصلي، وكل فاتورة/مرتجع
     * بيع بتاريخ إنشائه — يُستدعى فقط لو المستخدم اختار "ترحيل" وقت الإقفال، أبدًا تلقائيًا
     * وقت إنشاء أي منها. راجع خطة "توسيع وحدة المعارض".
     */
    private function postAllAccounting(Exhibition $exhibition): void
    {
        foreach ($exhibition->expenses()->where('status', 'draft')->get() as $expense) {
            $this->expenseService->postExpense($expense);
        }

        foreach ($exhibition->sales()->where('status', 'posted')->whereNull('journal_entry_id')->get() as $sale) {
            $this->salePostingService->postSale($sale);
        }

        $returns = ExhibitionReturn::whereHas('exhibitionSale', fn ($q) => $q->where('exhibition_id', $exhibition->id))
            ->whereNull('journal_entry_id')
            ->get();
        foreach ($returns as $return) {
            $this->salePostingService->postReturn($return);
        }
    }

    private function applyClosingDestination(ExhibitionProduct $product, array $destination): void
    {
        $action = $destination['action'];

        switch ($action) {
            case 'return_to_stock':
                if ($product->jewelryItem) {
                    $product->jewelryItem->update(['status' => 'in_stock']);
                    $this->logMovement($product->jewelryItem, 'from_exhibition', 'exhibition', $product->exhibition_id, $product->exhibition->code, $product->exhibition->name, null, now());
                }
                $product->update(['status' => 'archived', 'remaining_quantity' => 0]);
                break;

            case 'receive_as_stock':
                // قطعة المخزون موجودة أصلًا بمخزونها (تُرجَع لا تُنشأ نسخة جديدة منها)
                if ($product->source_type !== 'external') {
                    throw ValidationException::withMessages(['destinations' => 'خيار "استلام كمخزون" للقطع الخارجية فقط.']);
                }
                $category = ProductCategory::findOrFail($product->category_id);
                $warehouse = Warehouse::where('type', 'inventory')->findOrFail($destination['target_warehouse_id']);
                $newItem = JewelryItem::create([
                    'item_code' => JewelryItem::nextCode($category, $warehouse),
                    'category_id' => $product->category_id,
                    'warehouse_id' => $destination['target_warehouse_id'],
                    'exhibition_product_id' => $product->id,
                    'name' => $product->name,
                    'extra_number' => $product->extra_number,
                    'model_number' => $product->model_number,
                    'karat' => $product->karat,
                    'weight_g' => $product->weight_g,
                    'cost' => $product->cost_price,
                    'additional_cost' => 0,
                    'sell_price' => $product->exhibition_price,
                    'card_price' => $product->exhibition_price,
                    'condition' => 'new',
                    'status' => 'in_stock',
                ]);

                foreach ($product->variantValues as $variantValue) {
                    $newItem->variantValues()->create([
                        'variant_definition_id' => $variantValue->variant_definition_id,
                        'value' => $variantValue->value,
                    ]);
                }
                foreach ($product->images as $image) {
                    $newItem->images()->create(['path' => $image->path, 'sort_order' => $image->sort_order]);
                }

                $this->logMovement($newItem, 'from_exhibition', 'exhibition', $product->exhibition_id, $product->exhibition->code, $product->exhibition->name, null, now());
                $product->update(['status' => 'archived', 'remaining_quantity' => 0]);
                break;

            case 'return_to_supplier':
                if ($product->source_type !== 'external') {
                    throw ValidationException::withMessages(['destinations' => 'خيار "إرجاع للمورد" للقطع الخارجية فقط.']);
                }
                $product->update(['status' => 'returned', 'remaining_quantity' => 0]);
                break;

            case 'transfer_to_exhibition':
                $product->update(['exhibition_id' => $destination['target_exhibition_id']]);
                break;

            case 'damaged':
                if ($product->jewelryItem) {
                    $product->jewelryItem->update(['status' => 'damaged']);
                }
                $product->update(['status' => 'damaged', 'remaining_quantity' => 0]);
                break;

            case 'missing':
                if ($product->jewelryItem) {
                    $product->jewelryItem->update(['status' => 'missing']);
                }
                $product->update(['status' => 'lost', 'remaining_quantity' => 0]);
                break;

            default:
                $product->update(['status' => 'archived', 'remaining_quantity' => 0]);
        }
    }

    private function buildClosingReport(Exhibition $exhibition): ExhibitionClosingReport
    {
        $exhibition->loadMissing('products', 'sales.lines', 'expenses');

        $sales = ExhibitionSale::where('exhibition_id', $exhibition->id)->where('status', 'posted')->get();
        $grossSales = round((float) $sales->sum('total'), 2);

        $returnedValue = 0.0;
        foreach ($sales as $sale) {
            foreach ($sale->lines as $line) {
                $returnedValue += $line->returnedQty() * (float) $line->unit_price;
            }
        }
        $returnedValue = round($returnedValue, 2);

        $netSales = round($grossSales - $returnedValue, 2);

        $cogs = round($exhibition->products->sum(fn ($p) => (float) $p->cost_price * max(0, $p->sold_quantity - $p->returned_quantity)), 2);
        $grossProfit = round($netSales - $cogs, 2);

        // نحتسب كل مصروف مُسجَّل (مسودة أو مُرحّل)، لا المُرحّل فقط — التقرير يعكس الواقع
        // التجاري الفعلي بغض النظر عن قرار الترحيل المحاسبي وقت الإقفال.
        $totalExpenses = round((float) ExhibitionExpense::where('exhibition_id', $exhibition->id)->where('status', '!=', 'canceled')->get()->sum(fn ($e) => $e->total()), 2);
        $netProfit = round($grossProfit - $totalExpenses, 2);

        $expensesByCategory = ExhibitionExpense::where('exhibition_id', $exhibition->id)->where('status', '!=', 'canceled')
            ->get()->groupBy('category')->map(fn ($g) => round((float) $g->sum(fn ($e) => $e->total()), 2));

        $snapshot = [
            'sales_count' => $sales->count(),
            'gross_sales' => $grossSales,
            'returned_value' => $returnedValue,
            'products_total' => $exhibition->products->count(),
            'products_sold_out' => $exhibition->products->where('status', 'sold_out')->count(),
            'products_remaining' => $exhibition->products->sum('remaining_quantity'),
            'expenses_by_category' => $expensesByCategory,
        ];

        return ExhibitionClosingReport::create([
            'exhibition_id' => $exhibition->id,
            'net_sales' => $netSales,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'snapshot' => $snapshot,
            'created_by_employee_id' => current_employee()?->id,
        ]);
    }

    private function logMovement(JewelryItem $item, string $type, string $refType, int $refId, string $refNo, string $partyName, ?float $amount, $movedAt): void
    {
        ItemMovement::create([
            'jewelry_item_id' => $item->id,
            'movement_type' => $type,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'ref_no' => $refNo,
            'party_name' => $partyName,
            'amount' => $amount,
            'created_by_employee_id' => current_employee()?->id,
            'moved_at' => $movedAt,
        ]);
    }
}
