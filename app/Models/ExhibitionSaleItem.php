<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionSaleItem extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['exhibition_sale_id', 'exhibition_product_id', 'qty', 'unit_price', 'line_total'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function exhibitionSale(): BelongsTo
    {
        return $this->belongsTo(ExhibitionSale::class);
    }

    public function exhibitionProduct(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProduct::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(ExhibitionReturnItem::class);
    }

    public function returnedQty(): int
    {
        return (int) $this->returnItems()->sum('qty');
    }
}
