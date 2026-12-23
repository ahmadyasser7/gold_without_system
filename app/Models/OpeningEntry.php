<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class OpeningEntry extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'entry_no',
        'entry_type',
        'status',
        'journal_entry_id',
        'notes',
        'created_by_employee_id',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OpeningEntryLine::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    /**
     * ترقيم تلقائي: OBC-YYYY-000001 للعملاء، OBS-YYYY-000001 للموردين، OBE-YYYY-000001 للموظفين.
     */
    public static function nextNumber(string $entryType): string
    {
        $codePrefix = match ($entryType) {
            'customers' => Setting::documentPrefix('opening_entry_customers', 'OBC'),
            'suppliers' => Setting::documentPrefix('opening_entry_suppliers', 'OBS'),
            'employees' => Setting::documentPrefix('opening_entry_employees', 'OBE'),
        };
        $prefix = sprintf('%s-%d-', $codePrefix, now()->year);

        $max = static::where('entry_type', $entryType)
            ->where('entry_no', 'like', $prefix.'%')
            ->max('entry_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
