<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class CashTransfer extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'transfer_no', 'from_cash_account_id', 'to_cash_account_id', 'journal_entry_id',
        'transfer_date', 'amount', 'reference', 'status', 'notes', 'created_by_employee_id', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'from_cash_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'to_cash_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('cash_transfer', 'CT'), now()->year);
        $max = static::where('transfer_no', 'like', $prefix.'%')->max('transfer_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
