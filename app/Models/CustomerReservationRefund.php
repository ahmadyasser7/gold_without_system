<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReservationRefund extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'customer_reservation_id', 'amount', 'cash_account_id', 'method', 'reason',
        'payment_voucher_id', 'refunded_by_employee_id', 'refunded_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refunded_at' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(CustomerReservation::class, 'customer_reservation_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class);
    }
}
