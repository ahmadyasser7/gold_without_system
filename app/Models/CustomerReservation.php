<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerReservation extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'reservation_no', 'customer_id', 'walk_in_name', 'walk_in_phone', 'jewelry_item_id',
        'status', 'agreed_price', 'deposit_amount', 'deposit_applied', 'deposit_refunded', 'deposit_account_id',
        'refundable', 'expires_at', 'cash_account_id', 'payment_method', 'payment_allocations', 'receipt_voucher_id',
        'notes', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2', 'deposit_amount' => 'decimal:2',
            'deposit_applied' => 'decimal:2', 'deposit_refunded' => 'decimal:2',
            'refundable' => 'boolean', 'expires_at' => 'datetime',
            'payment_allocations' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function jewelryItem(): BelongsTo
    {
        return $this->belongsTo(JewelryItem::class);
    }

    public function depositAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'deposit_account_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function receiptVoucher(): BelongsTo
    {
        return $this->belongsTo(ReceiptVoucher::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(CustomerReservationRefund::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerReservationPayment::class);
    }

    /** المتبقي على العميل من السعر المتفق عليه = السعر − (العربون المدفوع − المسترد). */
    public function remainingPrice(): float
    {
        return max(0.0, round((float) $this->agreed_price - (float) $this->deposit_amount + (float) $this->deposit_refunded, 2));
    }

    public function salesInvoice(): HasOne
    {
        return $this->hasOne(SalesInvoice::class);
    }

    public function partyName(): string
    {
        return $this->customer?->name ?: ($this->walk_in_name ?: 'عميل نقدي');
    }

    public function remainingDeposit(): float
    {
        return round((float) $this->deposit_amount - (float) $this->deposit_refunded - (float) $this->deposit_applied, 2);
    }

    public static function nextNumber(): string
    {
        $prefix = 'CR-'.now()->year.'-';
        $max = static::where('reservation_no', 'like', $prefix.'%')->max('reservation_no');

        return $prefix.sprintf('%06d', $max ? ((int) substr($max, strlen($prefix))) + 1 : 1);
    }
}
