<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciation extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'asset_id', 'depreciation_date', 'period_year', 'amount', 'status', 'notes',
        'journal_entry_id', 'created_by_employee_id', 'posted_by_employee_id', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'depreciation_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'posted_by_employee_id');
    }
}
