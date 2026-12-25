<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ProductCategory extends Model
{
    use BelongsToWorkspace;

    public const TRACKING_MODES = ['serialized', 'weight_pool'];

    protected $fillable = ['name', 'code_prefix', 'sort_order', 'is_active', 'model_image', 'tracking_mode', 'karat'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'karat' => 'integer',
        ];
    }

    public function jewelryItems(): HasMany
    {
        return $this->hasMany(JewelryItem::class, 'category_id');
    }

    public function salesInvoiceLines(): HasMany
    {
        return $this->hasMany(SalesInvoiceLine::class, 'product_category_id');
    }

    public function weightBalances(): HasMany
    {
        return $this->hasMany(CategoryWeightBalance::class, 'product_category_id');
    }

    public function isWeightPool(): bool
    {
        return $this->tracking_mode === 'weight_pool';
    }
}
