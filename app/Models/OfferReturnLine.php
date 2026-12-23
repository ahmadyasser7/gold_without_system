<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class OfferReturnLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'offer_return_id', 'offer_voucher_line_id', 'jewelry_item_id', 'reason',
        'line_type', 'weight_g_returned',
    ];

    protected function casts(): array
    {
        return [
            'weight_g_returned' => 'decimal:3',
        ];
    }

    public function offerReturn(): BelongsTo
    {
        return $this->belongsTo(OfferReturn::class);
    }

    public function offerVoucherLine(): BelongsTo
    {
        return $this->belongsTo(OfferVoucherLine::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }
}
