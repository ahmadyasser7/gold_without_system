<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * رصيد وزن مجمّع لكل (تصنيف×مستودع) — المرحلة 1 من ميزة "الذهب بالوزن".
 * يُستخدم فقط للتصنيفات المعلّمة weight_pool؛ باقي التصنيفات تبقى بنظام القطعة
 * المفردة (JewelryItem) بدون أي تغيير.
 */
class CategoryWeightBalance extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['product_category_id', 'warehouse_id', 'weight_grams', 'total_cost'];

    protected function casts(): array
    {
        return [
            'weight_grams' => 'decimal:3',
            'total_cost' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    protected function wacPerGram(): Attribute
    {
        return Attribute::get(fn () => (float) $this->weight_grams > 0
            ? round((float) $this->total_cost / (float) $this->weight_grams, 4)
            : 0.0);
    }

    /**
     * تجيب صف الرصيد للتصنيف/المستودع المحددين (تنشئه لو غير موجود) ثم تقفله
     * بـlockForUpdate داخل معاملة قائمة — لازم تُستدعى من داخل DB::transaction
     * (نفس أسلوب الأقفال المستخدم بـSalesDocumentPostingService/
     * PurchaseDocumentPostingService).
     */
    public static function lockFor(int $categoryId, int $warehouseId, int $workspaceId): self
    {
        $balance = self::firstOrCreate([
            'product_category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'workspace_id' => $workspaceId,
        ], [
            'weight_grams' => 0,
            'total_cost' => 0,
        ]);

        return self::whereKey($balance->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * المرحلة 2 (الشراء) من ميزة "الذهب بالوزن": تستقبل وزن/تكلفة سطر شراء (فاتورة
     * شراء أو سند عرض) لسطر معلّم weight_pool — تقفل صف الرصيد (أو تنشئه)، تزيد
     * الوزن والتكلفة الإجمالية عليه (فيتحدّث wacPerGram تلقائيًا لأنه accessor محسوب)،
     * وتسجّل صف تدقيق بـCategoryWeightMovement. لازم تُستدعى من داخل نفس DB::transaction
     * القائمة أصلًا بـPurchaseDocumentPostingService — القفل بلا معاملة عديم الفائدة.
     *
     * $movementMeta المتوقع: movement_type, ref_type, ref_id, ref_no, party_name,
     * created_by_employee_id, moved_at (نفس مفاتيح CategoryWeightMovement::$fillable
     * عدا الحقول اللي تُمرَّر صراحة هنا).
     */
    public static function receive(int $categoryId, int $warehouseId, int $workspaceId, float $weightG, float $cost, array $movementMeta): self
    {
        $balance = self::lockFor($categoryId, $warehouseId, $workspaceId);

        $balance->weight_grams = round((float) $balance->weight_grams + $weightG, 3);
        $balance->total_cost = round((float) $balance->total_cost + $cost, 2);
        $balance->save();

        CategoryWeightMovement::create(array_merge([
            'workspace_id' => $workspaceId,
            'product_category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'weight_g' => $weightG,
            'cost_amount' => $cost,
        ], $movementMeta));

        return $balance;
    }

    /**
     * المرحلة 3 (البيع) من ميزة "الذهب بالوزن": تخصم وزن سطر بيع (فاتورة بيع) من رصيد
     * (تصنيف×مستودع) معلّم weight_pool. تقفل صف الرصيد (نفس lockFor)، تتحقق أن الرصيد
     * كافٍ (فحص صارم ممنوع تجاوزه — بعكس فحص "السعر تحت التكلفة" اللي صار تنبيهًا فقط)،
     * تحسب COGS = الوزن_المطلوب × wacPerGram **الحالي وقت الاستدعاء نفسه** (يعني وقت
     * الترحيل، لأن هذي الدالة تُستدعى فقط من داخل postSalesInvoice())، تُنقص الوزن
     * والتكلفة من الرصيد بنفس هذا الـWAC، وتسجّل صف تدقيق بـCategoryWeightMovement.
     * القيمة المُرجَعة لازم تُخزَّن فورًا على عمود cogs_locked بسطر فاتورة البيع ولا
     * تُعاد حسابها لاحقًا أبدًا (ضروري لصحة المرتجعات بمرحلة لاحقة).
     *
     * لازم تُستدعى من داخل نفس DB::transaction القائمة أصلًا بـSalesDocumentPostingService
     * — القفل بلا معاملة عديم الفائدة (نفس تحذير receive() أعلاه).
     *
     * $movementMeta: نفس مفاتيح CategoryWeightMovement::$fillable المتبقية (movement_type،
     * ref_type، ref_id، ref_no، party_name، created_by_employee_id، moved_at).
     *
     * @return array{balance: self, cogs: float}
     */
    public static function deduct(int $categoryId, int $warehouseId, int $workspaceId, float $weightG, array $movementMeta): array
    {
        $balance = self::lockFor($categoryId, $warehouseId, $workspaceId);

        if ((float) $balance->weight_grams < $weightG - 0.0005) {
            $category = ProductCategory::find($categoryId);
            $warehouse = Warehouse::find($warehouseId);

            throw ValidationException::withMessages([
                'lines' => 'الوزن المتاح غير كافٍ لتصنيف "'.($category->name ?? '').'"'
                    .($category?->karat ? ' (عيار '.$category->karat.')' : '')
                    .' بمستودع "'.($warehouse->name ?? '').'" — المتاح '
                    .number_format((float) $balance->weight_grams, 3).' جم فقط، والمطلوب '
                    .number_format($weightG, 3).' جم.',
            ]);
        }

        $wac = $balance->wacPerGram;
        $cogs = round($weightG * $wac, 2);

        $balance->weight_grams = round((float) $balance->weight_grams - $weightG, 3);
        $balance->total_cost = round((float) $balance->total_cost - $cogs, 2);
        $balance->save();

        CategoryWeightMovement::create(array_merge([
            'workspace_id' => $workspaceId,
            'product_category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'weight_g' => $weightG,
            'cost_amount' => $cogs,
        ], $movementMeta));

        return ['balance' => $balance, 'cogs' => $cogs];
    }

    /**
     * نظير deduct() للقراءة فقط (معاينة القيد): نفس فحص كفاية الوزن ونفس حساب COGS = الوزن × WAC الحالي،
     * بدون إنشاء صف رصيد ولا قفل ولا تعديل ولا حركة. تُرجع تكلفة السطر كما سيُقفلها الترحيل لو تم الآن.
     */
    public static function peekCogs(int $categoryId, int $warehouseId, int $workspaceId, float $weightG): float
    {
        $balance = self::where('product_category_id', $categoryId)
            ->where('warehouse_id', $warehouseId)
            ->where('workspace_id', $workspaceId)
            ->first();

        if (! $balance || (float) $balance->weight_grams < $weightG - 0.0005) {
            $category = ProductCategory::find($categoryId);
            $warehouse = Warehouse::find($warehouseId);

            throw ValidationException::withMessages([
                'lines' => 'الوزن المتاح غير كافٍ لتصنيف "'.($category->name ?? '').'"'
                    .($category?->karat ? ' (عيار '.$category->karat.')' : '')
                    .' بمستودع "'.($warehouse->name ?? '').'" — المتاح '
                    .number_format((float) ($balance->weight_grams ?? 0), 3).' جم فقط، والمطلوب '
                    .number_format($weightG, 3).' جم.',
            ]);
        }

        return round($weightG * $balance->wacPerGram, 2);
    }

    /**
     * المرحلة 4 (مرتجع البيع) من ميزة "الذهب بالوزن": تُعيد وزن/تكلفة سطر مرتجع بيع
     * weight_pool لرصيد (تصنيف×مستودع) — نظير receive() بالضبط (نفس عملية الجمع)، لكن
     * موجودة كدالة منفصلة عشان توضيح القصد ومطابقة القرار المعتمد (راجع
     * gold_weight_pool_design_approved.md، بند 8: "الوزن+تكلفته يرجعون للرصيد"). $costAmount
     * يجب أن يكون cogs_reversed المحسوب بنسبة الوزن المرتجع من cogs_locked الأصلي المُثبَّت
     * وقت البيع (وليس WAC الحالي)، يُحسب بالمستدعي (postSalesReturn) قبل الاستدعاء.
     *
     * لازم تُستدعى من داخل نفس DB::transaction القائمة أصلًا بـSalesDocumentPostingService
     * — القفل بلا معاملة عديم الفائدة (نفس تحذير receive()/deduct() أعلاه).
     */
    public static function restore(int $categoryId, int $warehouseId, int $workspaceId, float $weightG, float $costAmount, array $movementMeta): self
    {
        $balance = self::lockFor($categoryId, $warehouseId, $workspaceId);

        $balance->weight_grams = round((float) $balance->weight_grams + $weightG, 3);
        $balance->total_cost = round((float) $balance->total_cost + $costAmount, 2);
        $balance->save();

        CategoryWeightMovement::create(array_merge([
            'workspace_id' => $workspaceId,
            'product_category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'weight_g' => $weightG,
            'cost_amount' => $costAmount,
        ], $movementMeta));

        return $balance;
    }

    /**
     * المرحلة 6 (مرتجع الشراء/الأمانة) من ميزة "الذهب بالوزن": تعكس تمامًا ما فعلته
     * receive() — تنقص وزن/تكلفة سطر مرتجع شراء أو مرتجع سند عرض weight_pool من رصيد
     * (تصنيف×مستودع). بعكس restore() (مرتجع بيع، اللي يزيد الرصيد لأن البيع كان قد
     * أنقصه)، هنا الشراء الأصلي كان قد زاد الرصيد فمرتجعه ينقصه. $costAmount يجب أن
     * يكون التكلفة المحسوبة بنسبة الوزن المرتجع من تكلفة سطر الشراء/الاستلام الأصلي
     * المُثبَّتة (وليس WAC الحالي بالرصيد) — تُحسب بالمستدعي (postPurchaseReturn/
     * postOfferReturn) قبل الاستدعاء، بنفس فلسفة cogs_reversed بمرتجع البيع.
     *
     * تتحقق أن الرصيد الفعلي الحالي كافٍ (فحص صارم ممنوع تجاوزه): فيزيائيًا ما يصح
     * إرجاع وزن أكتر مما موجود فعلًا بالحيازة الآن، خصوصًا لو جزء من نفس الكمية انباع
     * أو انتقل قبل هذا المرتجع.
     *
     * لازم تُستدعى من داخل نفس DB::transaction القائمة أصلًا بـPurchaseDocumentPostingService
     * — القفل بلا معاملة عديم الفائدة (نفس تحذير receive()/deduct()/restore() أعلاه).
     */
    public static function reverseReceive(int $categoryId, int $warehouseId, int $workspaceId, float $weightG, float $costAmount, array $movementMeta): self
    {
        $balance = self::lockFor($categoryId, $warehouseId, $workspaceId);

        if ((float) $balance->weight_grams < $weightG - 0.0005) {
            $category = ProductCategory::find($categoryId);
            $warehouse = Warehouse::find($warehouseId);

            throw ValidationException::withMessages([
                'lines' => 'الوزن الفعلي المتاح غير كافٍ لإرجاع تصنيف "'.($category->name ?? '').'"'
                    .($category?->karat ? ' (عيار '.$category->karat.')' : '')
                    .' بمستودع "'.($warehouse->name ?? '').'" — المتاح حاليًا '
                    .number_format((float) $balance->weight_grams, 3).' جم فقط، والمطلوب إرجاع '
                    .number_format($weightG, 3).' جم (قد يكون جزء من الكمية بيع أو انتقل مسبقًا).',
            ]);
        }

        $balance->weight_grams = round((float) $balance->weight_grams - $weightG, 3);
        $balance->total_cost = round((float) $balance->total_cost - $costAmount, 2);
        $balance->save();

        CategoryWeightMovement::create(array_merge([
            'workspace_id' => $workspaceId,
            'product_category_id' => $categoryId,
            'warehouse_id' => $warehouseId,
            'weight_g' => $weightG,
            'cost_amount' => $costAmount,
        ], $movementMeta));

        return $balance;
    }
}
