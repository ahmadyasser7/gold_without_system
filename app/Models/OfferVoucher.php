<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class OfferVoucher extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'voucher_no', 'party_type', 'customer_id', 'supplier_id', 'voucher_date',
        'payment_timing', 'cash_account_id', 'subtotal', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'journal_entry_id',
        'posted_by_employee_id', 'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
            'subtotal' => 'decimal:2',
            'posted_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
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

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'canceled_by_employee_id');
    }

    public function offerReturns(): HasMany
    {
        return $this->hasMany(OfferReturn::class);
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id');
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'document', 'document_type', 'document_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OfferVoucherLine::class);
    }

    /**
     * الطرف صاحب الأمانة شاملًا المؤرشف (soft-deleted) — أرشفة عميل/مورد ما تمنع ترحيل
     * مرتجع سنده أو دفعة صرفه أو بيع قطعته لاحقًا، والالتزام لازم يبقى على حسابه هو.
     */
    public function party(): Customer|Supplier|null
    {
        return $this->party_type === 'customer'
            ? $this->customer()->withTrashed()->first()
            : $this->supplier()->withTrashed()->first();
    }

    public function partyName(): string
    {
        return $this->party_type === 'customer'
            ? (string) $this->customer?->name
            : (string) $this->supplier?->name;
    }

    public function partyPhone(): ?string
    {
        return $this->party_type === 'customer'
            ? $this->customer?->phone
            : $this->supplier?->phone;
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('offer_voucher', 'OV'), now()->year);
        $max = static::where('voucher_no', 'like', $prefix.'%')->max('voucher_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
