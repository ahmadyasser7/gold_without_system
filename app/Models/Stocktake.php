<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class Stocktake extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'stocktake_no',
        'warehouse_id',
        'stocktake_date',
        'status',
        'created_by_employee_id',
        'notes',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'stocktake_date' => 'date',
            'posted_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StocktakeLine::class);
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('stocktake', 'ST'), now()->year);
        $max = static::where('stocktake_no', 'like', $prefix.'%')->max('stocktake_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
