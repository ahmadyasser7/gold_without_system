<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionReturn extends Model
{
    use BelongsToWorkspace;

    public const REFUND_METHOD_LABELS = [
        'cash' => 'نقدي',
        'card' => 'شبكة',
        'transfer' => 'تحويل',
        'mixed' => 'مختلط',
        'store_credit' => 'رصيد بالمتجر',
        'other' => 'آخر',
    ];

    protected $fillable = [
        'exhibition_sale_id', 'return_no', 'refund_method', 'notes', 'created_by_employee_id',
        'journal_entry_id', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
        ];
    }

    public function exhibitionSale(): BelongsTo
    {
        return $this->belongsTo(ExhibitionSale::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ExhibitionReturnItem::class);
    }

    public function refundMethodLabel(): string
    {
        return self::REFUND_METHOD_LABELS[$this->refund_method] ?? $this->refund_method;
    }

    public static function nextNumber(Exhibition $exhibition): string
    {
        $prefix = sprintf('%s-%s-', $exhibition->code, Setting::documentPrefix('exhibition_return', 'SR'));
        $max = static::whereHas('exhibitionSale', fn ($q) => $q->where('exhibition_id', $exhibition->id))
            ->where('return_no', 'like', $prefix.'%')
            ->max('return_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%04d', $next);
    }
}
