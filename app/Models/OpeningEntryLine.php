<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class OpeningEntryLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'opening_entry_id',
        'accounting_account_id',
        'party_type',
        'customer_id',
        'supplier_id',
        'employee_id',
        'debit',
        'credit',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function openingEntry(): BelongsTo
    {
        return $this->belongsTo(OpeningEntry::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function party(): Customer|Supplier|Employee|null
    {
        return match ($this->party_type) {
            'customer' => $this->customer,
            'supplier' => $this->supplier,
            'employee' => $this->employee,
            default => null,
        };
    }
}
