<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class CardType extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['name', 'fee_percentage', 'fee_fixed', 'accounting_account_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'fee_percentage' => 'decimal:2',
            'fee_fixed' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** رسوم عملية واحدة: نسبة من المبلغ + مبلغ ثابت على كل عملية (دفعة بطاقة). */
    public function feeFor(float $amount): float
    {
        return round($amount * (float) $this->fee_percentage / 100 + (float) $this->fee_fixed, 2);
    }

    /** نص مختصر للرسوم للعرض بالقوائم، مثل «1.5% + 1 ر.س». */
    public function feeLabel(): string
    {
        $trim = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $parts = [];
        if ((float) $this->fee_percentage > 0) {
            $parts[] = $trim($this->fee_percentage).'%';
        }
        if ((float) $this->fee_fixed > 0) {
            $parts[] = $trim($this->fee_fixed).' ر.س';
        }

        return $parts ? implode(' + ', $parts) : 'بدون رسوم';
    }

    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class);
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }
}
