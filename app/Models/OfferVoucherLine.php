<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use App\Models\Concerns\BelongsToWorkspace;

class OfferVoucherLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'offer_voucher_id', 'jewelry_item_id', 'category_id', 'line_type', 'name', 'extra_number', 'model_number', 'warehouse_id',
        'karat', 'weight_g', 'cost', 'additional_cost', 'sell_price', 'card_price', 'profit_share_percent',
        'condition', 'description',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'cost' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'sell_price' => 'decimal:2',
            'card_price' => 'decimal:2',
            'profit_share_percent' => 'decimal:2',
        ];
    }

    protected function totalCost(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->cost + (float) $this->additional_cost, 2));
    }

    public function offerVoucher(): BelongsTo
    {
        return $this->belongsTo(OfferVoucher::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function variantValues(): MorphMany
    {
        return $this->morphMany(LineVariantValue::class, 'lineable');
    }

    public function images(): MorphMany
    {
        return $this->morphMany(LineImage::class, 'lineable')->orderBy('sort_order');
    }
}
