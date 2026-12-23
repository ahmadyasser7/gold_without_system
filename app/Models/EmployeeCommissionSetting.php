<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class EmployeeCommissionSetting extends Model
{
    use BelongsToWorkspace;

    public const METHODS = [
        'invoice_percent' => 'نسبة من إجمالي الفاتورة',
        'profit_percent' => 'نسبة من الربح',
        'fixed_per_invoice' => 'مبلغ ثابت لكل فاتورة',
        'gem_rates' => 'حسب وزن الذهب ونوع الحجر',
    ];

    protected $fillable = [
        'employee_id',
        'enabled',
        'method',
        'invoice_percent',
        'profit_percent',
        'fixed_per_invoice',
        'gold_rate',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'invoice_percent' => 'decimal:2',
            'profit_percent' => 'decimal:2',
            'fixed_per_invoice' => 'decimal:2',
            'gold_rate' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function variantRates(): HasMany
    {
        return $this->hasMany(EmployeeCommissionVariantRate::class);
    }
}
