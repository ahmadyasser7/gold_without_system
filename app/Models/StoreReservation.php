<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class StoreReservation extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'reservation_no', 'customer_id', 'status', 'tax_mode',
        'subtotal', 'tax', 'total', 'expires_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StoreReservationLine::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(StoreReservationReturn::class);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('store_reservation', 'SR'), now()->year);
        $max = static::where('reservation_no', 'like', $prefix.'%')->max('reservation_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
