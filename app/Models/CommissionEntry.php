<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionEntry extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'employee_id',
        'sales_invoice_id',
        'method',
        'amount',
        'reversed_amount',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reversed_amount' => 'decimal:2',
            'details' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function netAmount(): float
    {
        return round((float) $this->amount - (float) $this->reversed_amount, 2);
    }
}
