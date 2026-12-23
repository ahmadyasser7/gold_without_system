<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionSale extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'exhibition_id', 'sale_no', 'customer_id', 'exhibition_customer_id', 'walk_in_name', 'walk_in_phone', 'cash_account_id',
        'total', 'status', 'notes', 'created_by_employee_id', 'journal_entry_id', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function exhibitionCustomer(): BelongsTo
    {
        return $this->belongsTo(ExhibitionCustomer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExhibitionSaleItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ExhibitionReturn::class);
    }

    public function partyName(): string
    {
        return $this->customer?->name ?: $this->exhibitionCustomer?->name ?: (string) ($this->walk_in_name ?: 'عميل نقدي');
    }

    public static function nextNumber(Exhibition $exhibition): string
    {
        $prefix = sprintf('%s-%s-', $exhibition->code, Setting::documentPrefix('exhibition_sale', 'SI'));
        $max = static::where('exhibition_id', $exhibition->id)->where('sale_no', 'like', $prefix.'%')->max('sale_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%04d', $next);
    }
}
