<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class StoreSyncLog extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'jewelry_item_id', 'direction', 'event', 'payload', 'status', 'response_code', 'error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function jewelryItem(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }
}
