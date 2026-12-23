<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * قطعة بسند شراء — نفس حقول سطر فاتورة الشراء حتى تنتقل كما هي عند «إنشاء فاتورة شراء».
 * المتغيرات بجدول line_variant_values المشترك (morph) — لا تُحذف تلقائيًا مع القطعة.
 */
class PurchaseVoucherItem extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'purchase_voucher_id', 'category_id', 'name', 'extra_number', 'model_number', 'warehouse_id',
        'karat', 'purity', 'color', 'weight_g', 'cost', 'additional_cost', 'sell_price', 'card_price',
        'condition', 'description', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'cost' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'card_price' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(PurchaseVoucher::class, 'purchase_voucher_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function variantValues(): MorphMany
    {
        return $this->morphMany(LineVariantValue::class, 'lineable');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PurchaseVoucherImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** اسم العرض: الاسم المدخل، وإلا اسم الصنف. */
    public function displayName(): string
    {
        return (string) ($this->name ?: $this->category?->name ?: 'قطعة');
    }
}
