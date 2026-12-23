<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سجل append-only لتعديلات سعر قطعة معرض (يدوي/جماعي/تراجع) — لا تُعدَّل أي صف منه
 * بعد إنشائه إطلاقًا، وبدون updated_at بقصد (راجع تعليق الـmigration المنشئة له).
 */
class ExhibitionProductPriceLog extends Model
{
    use BelongsToWorkspace;

    const UPDATED_AT = null;

    protected $fillable = [
        'workspace_id', 'exhibition_id', 'exhibition_product_id', 'action_type',
        'old_price', 'new_price', 'old_declared_value', 'new_declared_value',
        'reason', 'undone_price_log_id', 'employee_id', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'old_price' => 'decimal:2',
            'new_price' => 'decimal:2',
            'old_declared_value' => 'decimal:2',
            'new_declared_value' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function exhibitionProduct(): BelongsTo
    {
        return $this->belongsTo(ExhibitionProduct::class);
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function undoneLog(): BelongsTo
    {
        return $this->belongsTo(self::class, 'undone_price_log_id');
    }
}
