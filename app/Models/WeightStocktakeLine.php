<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سطر عدّ واحد لـ(تصنيف×مستودع) ضمن جلسة WeightStocktake — المرحلة 7. راجع
 * تعليق migration الجدول لشرح expected/actual/difference.
 */
class WeightStocktakeLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'weight_stocktake_id', 'product_category_id', 'warehouse_id',
        'expected_weight_grams', 'actual_weight_grams', 'difference_grams',
    ];

    protected function casts(): array
    {
        return [
            'expected_weight_grams' => 'decimal:3',
            'actual_weight_grams' => 'decimal:3',
            'difference_grams' => 'decimal:3',
        ];
    }

    public function weightStocktake(): BelongsTo
    {
        return $this->belongsTo(WeightStocktake::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
