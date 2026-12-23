<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class JewelryItemImage extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['jewelry_item_id', 'path', 'sort_order'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class, 'jewelry_item_id');
    }
}
