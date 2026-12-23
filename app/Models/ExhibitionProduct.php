<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionProduct extends Model
{
    use BelongsToWorkspace;

    public const STATUS_LABELS = [
        'available' => 'متوفرة',
        'reserved' => 'محجوزة',
        'sold_out' => 'نفدت الكمية',
        'returned' => 'مُرجعة',
        'damaged' => 'تالفة',
        'lost' => 'مفقودة',
        'archived' => 'مؤرشفة',
    ];

    protected $fillable = [
        'exhibition_id', 'transfer_voucher_id', 'source_type', 'origin', 'jewelry_item_id', 'exhibition_supplier_id',
        'item_code', 'category_id', 'name', 'extra_number', 'model_number',
        'karat', 'weight_g', 'diamond_weight', 'colored_stone_weight', 'large_stone_weight',
        'cost_price', 'exhibition_price', 'declared_value',
        'quantity', 'sold_quantity', 'returned_quantity', 'remaining_quantity',
        'status', 'notes', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'diamond_weight' => 'decimal:3',
            'colored_stone_weight' => 'decimal:3',
            'large_stone_weight' => 'decimal:3',
            'cost_price' => 'decimal:2',
            'exhibition_price' => 'decimal:2',
            'declared_value' => 'decimal:2',
        ];
    }

    /**
     * وزن الذهب الصافي — يُستخدم بخطابات الجمارك/المباحث. المعادلة المعتمدة من الشركة:
     * وزن الذهب الإجمالي ناقص (مجموع أوزان كل الأحجار مجتمعة × 0.2) كتقدير لوزن الأحجار
     * المطروح من الوزن الإجمالي للقطعة.
     */
    public function netGoldWeight(): float
    {
        $stonesWeight = (float) $this->diamond_weight + (float) $this->colored_stone_weight + (float) $this->large_stone_weight;

        return round((float) $this->weight_g - ($stonesWeight * 0.2), 3);
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function voucherItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExhibitionTransferVoucherItem::class);
    }

    public function transferVoucher(): BelongsTo
    {
        return $this->belongsTo(ExhibitionTransferVoucher::class, 'transfer_voucher_id');
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    public function exhibitionSupplier(): BelongsTo
    {
        return $this->belongsTo(ExhibitionSupplier::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(ExhibitionSaleItem::class);
    }

    public function priceLogs(): HasMany
    {
        return $this->hasMany(ExhibitionProductPriceLog::class)->latest('id');
    }

    /**
     * آخر صف بسجل تسعير هذي القطعة إن كان قابلاً للتراجع (أي صف غير undo نفسه) —
     * أساس أهلية زر "تراجع". تُستخدم أيضًا داخل معاملة undoProductPrice للتحقق
     * من الأهلية وقت التنفيذ الفعلي (لتفادي race condition)، مو فقط لعرض الزر بالواجهة.
     */
    public function latestUndoablePriceLog(): ?ExhibitionProductPriceLog
    {
        $latest = $this->priceLogs()->first();

        if (! $latest || $latest->action_type === 'undo') {
            return null;
        }

        return $latest;
    }

    public function variantValues(): MorphMany
    {
        return $this->morphMany(LineVariantValue::class, 'lineable');
    }

    public function images(): MorphMany
    {
        return $this->morphMany(LineImage::class, 'lineable')->orderBy('sort_order');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public static function nextExternalCode(): string
    {
        $year = now()->year;
        $count = static::where('source_type', 'external')->whereYear('created_at', $year)->count();

        return sprintf('%s-%d-%06d', Setting::documentPrefix('exhibition_external_product', 'EXT'), $year, $count + 1);
    }
}
