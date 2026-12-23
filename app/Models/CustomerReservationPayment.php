<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** دفعة عربون إضافية على حجز قائم، لها سند قبض مستقل. */
class CustomerReservationPayment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'customer_reservation_id', 'amount', 'cash_account_id', 'method', 'notes',
        'receipt_voucher_id', 'created_by_employee_id',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(CustomerReservation::class, 'customer_reservation_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function receiptVoucher(): BelongsTo
    {
        return $this->belongsTo(ReceiptVoucher::class);
    }
}
