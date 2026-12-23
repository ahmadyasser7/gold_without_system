<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentVoucher extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'voucher_no', 'cash_account_id', 'counter_account_id', 'journal_entry_id',
        'voucher_date', 'payee_type', 'customer_id', 'supplier_id', 'employee_id', 'employee_payment_type',
        'payee_name', 'amount', 'method', 'reference', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'return_receipt_voucher_id', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'counter_account_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function returnReceiptVoucher(): BelongsTo
    {
        return $this->belongsTo(ReceiptVoucher::class, 'return_receipt_voucher_id');
    }

    /** سند القبض الذي هذا السند إرجاعٌ له (يُنشأ بـCashDocumentPostingService::returnReceipt)، وnull لسند صرف عادي. */
    public function returnedReceiptVoucher(): HasOne
    {
        return $this->hasOne(ReceiptVoucher::class, 'return_payment_voucher_id');
    }

    /** دفعات تسوية القطع المستحقة التي أنتجها هذا السند (تُنشأ عند الحفظ لسند مرتبط بقطع). */
    public function duePayments(): HasMany
    {
        return $this->hasMany(CustomerPayoutPayment::class);
    }

    public function payeeLabel(): string
    {
        return match ($this->payee_type) {
            'customer' => $this->customer?->name ?? '—',
            'supplier' => $this->supplier?->name ?? '—',
            'employee' => $this->employee?->name ?? '—',
            default => $this->payee_name ?? '—',
        };
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('payment_voucher', 'PV'), now()->year);
        $max = static::where('voucher_no', 'like', $prefix.'%')->max('voucher_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
