<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class CustomerPayout extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'payout_no', 'party_type', 'customer_id', 'supplier_id', 'payout_date',
        'cash_account_id', 'total_amount', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'journal_entry_id', 'payment_voucher_id',
    ];

    protected function casts(): array
    {
        return [
            'payout_date' => 'date',
            'total_amount' => 'decimal:2',
            'posted_at' => 'datetime',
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

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CustomerPayoutLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayoutPayment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function postedPayments(): HasMany
    {
        return $this->hasMany(CustomerPayoutPayment::class)->where('status', 'posted');
    }

    public function paidAmount(): float
    {
        if (array_key_exists('paid_amount', $this->attributes)) {
            $value = $this->attributes['paid_amount'];
        } elseif ($this->relationLoaded('payments')) {
            $value = $this->payments->where('status', 'posted')->sum('amount');
        } else {
            $value = $this->postedPayments()->sum('amount');
        }

        return round((float) $value, 2);
    }

    public function remainingAmount(): float
    {
        return round(max((float) $this->total_amount - $this->paidAmount(), 0), 2);
    }

    public function completionPercentage(): float
    {
        $total = (float) $this->total_amount;

        return $total <= 0 ? 100.0 : round(min($this->paidAmount() / $total * 100, 100), 2);
    }

    public function settlementStatus(): string
    {
        if ($this->status === 'canceled') {
            return 'canceled';
        }
        if ($this->status === 'draft') {
            return 'draft';
        }

        if ($this->remainingAmount() <= 0.009) {
            return 'paid';
        }

        return $this->paidAmount() > 0 ? 'partial' : 'unpaid';
    }

    public function partyName(): string
    {
        return $this->party_type === 'customer'
            ? (string) $this->customer?->name
            : (string) $this->supplier?->name;
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('customer_payout', 'CP'), now()->year);
        $max = static::where('payout_no', 'like', $prefix.'%')->max('payout_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
