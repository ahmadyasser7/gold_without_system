<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class CustomerPayoutPayment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'customer_payout_id', 'payment_no', 'payment_date', 'cash_account_id',
        'amount', 'status', 'notes', 'created_by_employee_id', 'posted_at', 'journal_entry_id', 'payment_voucher_id',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function customerPayout(): BelongsTo
    {
        return $this->belongsTo(CustomerPayout::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CustomerPayoutPaymentAllocation::class);
    }
}
