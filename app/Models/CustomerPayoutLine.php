<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class CustomerPayoutLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'customer_payout_id', 'jewelry_item_id', 'offer_voucher_line_id', 'amount',
        'cost_amount', 'sale_amount', 'profit_amount', 'profit_share_percent', 'profit_share_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'sale_amount' => 'decimal:2',
            'profit_amount' => 'decimal:2',
            'profit_share_percent' => 'decimal:2',
            'profit_share_amount' => 'decimal:2',
        ];
    }

    public function customerPayout(): BelongsTo
    {
        return $this->belongsTo(CustomerPayout::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    public function offerVoucherLine(): BelongsTo
    {
        return $this->belongsTo(OfferVoucherLine::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CustomerPayoutPaymentAllocation::class);
    }

    public function paidAmount(): float
    {
        if (array_key_exists('paid_amount', $this->attributes)) {
            return round((float) $this->attributes['paid_amount'], 2);
        }

        if ($this->relationLoaded('allocations')) {
            return round((float) $this->allocations
                ->filter(fn ($allocation) => $allocation->relationLoaded('payment') && $allocation->payment?->status === 'posted')
                ->sum('amount'), 2);
        }

        return round((float) $this->allocations()
            ->whereHas('payment', fn ($query) => $query->where('status', 'posted'))
            ->sum('amount'), 2);
    }

    public function remainingAmount(): float
    {
        return round(max((float) $this->amount - $this->paidAmount(), 0), 2);
    }
}
