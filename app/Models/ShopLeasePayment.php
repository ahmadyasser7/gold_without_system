<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopLeasePayment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['shop_lease_id', 'due_date', 'amount', 'paid_at', 'notes'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_at' => 'date', 'amount' => 'decimal:2'];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(ShopLease::class, 'shop_lease_id');
    }

    /** paid | due (استحق ولم يُسدَّد) | upcoming */
    public function status(): string
    {
        if ($this->paid_at) {
            return 'paid';
        }

        return $this->due_date->lte(today()) ? 'due' : 'upcoming';
    }
}
