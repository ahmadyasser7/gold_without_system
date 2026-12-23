<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class StoreReservationReturn extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'return_no', 'store_reservation_id', 'customer_id', 'outcome', 'reason', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(StoreReservation::class, 'store_reservation_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('store_reservation_return', 'SRR'), now()->year);
        $max = static::where('return_no', 'like', $prefix.'%')->max('return_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
