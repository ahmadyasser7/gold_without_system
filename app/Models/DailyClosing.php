<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class DailyClosing extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'closing_date', 'cash_account_id', 'closed_by_employee_id', 'closed_at',
        'reopened_by_employee_id', 'reopened_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'closed_by_employee_id');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reopened_by_employee_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(DailyClosingCashSnapshot::class);
    }

    public function isReopened(): bool
    {
        return $this->reopened_at !== null;
    }
}
