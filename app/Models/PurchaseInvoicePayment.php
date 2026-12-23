<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** دفعة على فاتورة شراء آجلة = ربط الفاتورة بسند صرف مُرحّل (انظر PurchasePaymentService). */
class PurchaseInvoicePayment extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'purchase_invoice_id', 'payment_voucher_id', 'reversal_receipt_voucher_id', 'amount', 'payment_date',
        'idempotency_key', 'created_by_employee_id', 'canceled_at', 'canceled_by_employee_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'canceled_at' => 'datetime',
        ];
    }

    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class);
    }

    public function reversalReceiptVoucher(): BelongsTo
    {
        return $this->belongsTo(ReceiptVoucher::class, 'reversal_receipt_voucher_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'canceled_by_employee_id');
    }
}
