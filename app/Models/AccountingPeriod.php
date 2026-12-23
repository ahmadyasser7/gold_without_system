<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class AccountingPeriod extends Model
{
    use BelongsToWorkspace;

    protected $fillable = ['fiscal_year_id', 'name', 'starts_on', 'ends_on', 'status'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(AccountingFiscalYear::class, 'fiscal_year_id');
    }

    public static function forDate(\DateTimeInterface $date): AccountingPeriod
    {
        $fiscalYear = AccountingFiscalYear::ensureForDate($date);

        return $fiscalYear->periods()
            ->whereDate('starts_on', '<=', $date->format('Y-m-d'))
            ->whereDate('ends_on', '>=', $date->format('Y-m-d'))
            ->firstOrFail();
    }
}
