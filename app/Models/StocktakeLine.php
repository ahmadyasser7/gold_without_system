<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class StocktakeLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['stocktake_id', 'jewelry_item_id', 'found', 'note'];

    protected function casts(): array
    {
        return ['found' => 'boolean'];
    }

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class, 'jewelry_item_id');
    }
}
