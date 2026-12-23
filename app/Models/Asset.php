<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'name', 'accounting_account_id', 'accumulated_depreciation_account_id',
        'depreciation_expense_account_id', 'cash_account_id', 'purchase_date',
        'cost', 'residual_value', 'useful_life_years', 'depreciation_rate', 'journal_entry_id',
        'created_by_employee_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'cost' => 'decimal:2',
            'residual_value' => 'decimal:2',
            'useful_life_years' => 'decimal:2',
            'depreciation_rate' => 'decimal:2',
        ];
    }

    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function accumulatedDepreciationAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'accumulated_depreciation_account_id');
    }

    public function depreciationExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'depreciation_expense_account_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(AssetDepreciation::class)->orderByDesc('depreciation_date')->orderByDesc('id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class)->orderByDesc('movement_date')->orderByDesc('id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function depreciableBase(): float
    {
        return round(max((float) $this->cost - (float) $this->residual_value, 0), 2);
    }

    public function accumulatedDepreciation(): float
    {
        $amount = $this->relationLoaded('depreciations')
            ? $this->depreciations->where('status', 'posted')->sum(fn (AssetDepreciation $row) => (float) $row->amount)
            : (float) $this->depreciations()->where('status', 'posted')->sum('amount');

        return round(min($amount, $this->depreciableBase()), 2);
    }

    public function remainingDepreciableAmount(): float
    {
        return round(max($this->depreciableBase() - $this->accumulatedDepreciation(), 0), 2);
    }

    public function annualDepreciationAmount(): float
    {
        return round($this->depreciableBase() * ((float) $this->depreciation_rate / 100), 2);
    }

    public function nextDepreciationAmount(): float
    {
        return round(min($this->annualDepreciationAmount(), $this->remainingDepreciableAmount()), 2);
    }

    public function netBookValue(): float
    {
        return (float) $this->cost - $this->accumulatedDepreciation();
    }
}
