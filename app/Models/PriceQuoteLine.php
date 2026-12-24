<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceQuoteLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'price_quote_id', 'product_category_id', 'description', 'weight_g', 'stones_weight_g',
        'gold_price_per_gram', 'manufacturing_fee', 'price', 'line_tax', 'tax_mode',
    ];

    protected function casts(): array
    {
        return [
            'weight_g' => 'decimal:3',
            'stones_weight_g' => 'decimal:3',
            'gold_price_per_gram' => 'decimal:2',
            'manufacturing_fee' => 'decimal:2',
            'price' => 'decimal:2',
            'line_tax' => 'decimal:2',
        ];
    }

    public function priceQuote(): BelongsTo
    {
        return $this->belongsTo(PriceQuote::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /** سعر جزء من وزن السطر بالتناسب مع السعر المعروض (4 جم من 10 جم بـ5000 = 2000). */
    public function priceForWeight(float $weight): float
    {
        return round((float) $this->price * $weight / (float) $this->weight_g, 2);
    }
}
