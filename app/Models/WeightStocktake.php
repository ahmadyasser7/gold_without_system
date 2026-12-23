<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * جلسة عدّ لجرد رصيد الوزن العام (المرحلة 7) — سجل تدقيقي بسيط بدون أي حالة
 * "posted" وبدون أثر محاسبي، أداة مقارنة/عرض فقط. راجع WeightStocktakeLine
 * لتفاصيل كل (تصنيف×مستودع) مُعدود بالجلسة.
 */
class WeightStocktake extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['weight_stocktake_no', 'stocktake_date', 'notes', 'created_by_employee_id'];

    protected function casts(): array
    {
        return [
            'stocktake_date' => 'date',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(WeightStocktakeLine::class);
    }

    public function createdByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('weight_stocktake', 'WST'), now()->year);
        $max = static::where('weight_stocktake_no', 'like', $prefix.'%')->max('weight_stocktake_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
