<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ItemVariantValue extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['jewelry_item_id', 'variant_definition_id', 'value'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class, 'jewelry_item_id');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ProductVariantDefinition::class, 'variant_definition_id');
    }
}
