<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class CustomerPayoutPaymentAllocation extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'customer_payout_payment_id', 'customer_payout_line_id',
        'amount', 'cost_amount', 'profit_share_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'profit_share_amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CustomerPayoutPayment::class, 'customer_payout_payment_id');
    }

    public function payoutLine(): BelongsTo
    {
        return $this->belongsTo(CustomerPayoutLine::class, 'customer_payout_line_id');
    }
}
