<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class EmployeeCommissionVariantRate extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'employee_commission_setting_id',
        'variant_definition_id',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
        ];
    }

    public function setting(): BelongsTo
    {
        return $this->belongsTo(EmployeeCommissionSetting::class, 'employee_commission_setting_id');
    }

    public function variantDefinition(): BelongsTo
    {
        return $this->belongsTo(ProductVariantDefinition::class, 'variant_definition_id');
    }
}
