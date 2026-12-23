<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * نسخة طباعة معتمدة "مجمَّدة" لسند نقل/جرد/مرتجع معرض — append-only، لا تُعدَّل
 * أي صف منه بعد إنشائه إطلاقًا (بدون updated_at بقصد، نفس نمط ExhibitionProductPriceLog).
 * عمود snapshot يحوي المحتوى والشكل البصري معًا (راجع تعليق الـmigration المنشئة له).
 */
class ExhibitionPrintSnapshot extends Model
{
    use BelongsToWorkspace;

    const UPDATED_AT = null;

    protected $fillable = [
        'workspace_id', 'exhibition_id', 'exhibition_transfer_voucher_id', 'type',
        'snapshot', 'employee_id', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(ExhibitionTransferVoucher::class, 'exhibition_transfer_voucher_id');
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
