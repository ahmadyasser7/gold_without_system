<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionClosingReport extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'exhibition_id', 'net_sales', 'cogs', 'gross_profit', 'total_expenses', 'net_profit',
        'snapshot', 'created_by_employee_id', 'accounting_posted',
    ];

    protected function casts(): array
    {
        return [
            'net_sales' => 'decimal:2',
            'cogs' => 'decimal:2',
            'gross_profit' => 'decimal:2',
            'total_expenses' => 'decimal:2',
            'net_profit' => 'decimal:2',
            'snapshot' => 'array',
            'accounting_posted' => 'boolean',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }
}
