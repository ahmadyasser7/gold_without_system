<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class ReceiptVoucher extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'voucher_no', 'cash_account_id', 'counter_account_id', 'journal_entry_id',
        'voucher_date', 'payer_type', 'customer_id', 'supplier_id', 'employee_id', 'payer_name', 'amount', 'method',
        'reference', 'status', 'notes', 'created_by_employee_id', 'posted_at', 'return_payment_voucher_id', 'returned_at',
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

    /** سند الصرف العكسي الذي أنشأه إرجاع هذا السند (null لسند لم يُرجَع). */
    public function returnPaymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class, 'return_payment_voucher_id');
    }

    /**
     * سبب منع إرجاع هذا السند بترحيل عكسي، أو null إن كان قابلًا للإرجاع. مصدر واحد تستعمله الخدمة
     * (CashDocumentPostingService::returnReceipt) والواجهة معًا حتى لا ينحرف ما يظهره الزر عمّا يقبله الخادم.
     *
     * يُرجَع سند قبض عميل أو جهة أخرى أو مورّد مُرحّل فقط (الموظف لا). ويُمنع: ما أُرجع مسبقًا، وما هو نفسه إرجاع
     * لسند صرف، وسند العربون/دفعاته (له مسار استرداد الحجز الخاص).
     */
    public function returnBlockReason(): ?string
    {
        if ($this->status !== 'posted') {
            return 'إرجاع سند القبض متاح للسندات المرحّلة فقط.';
        }

        if ($this->return_payment_voucher_id || $this->returned_at) {
            return 'تم إرجاع هذا السند مسبقًا.';
        }

        if (! $this->journal_entry_id) {
            return 'لا يمكن إرجاع سند قبض بدون قيد محاسبي مرتبط.';
        }

        if (! in_array($this->payer_type, ['customer', 'supplier', 'other'], true)) {
            return 'إرجاع سند القبض متاح لسندات العملاء والموردين والجهات الأخرى فقط.';
        }

        if (PaymentVoucher::where('return_receipt_voucher_id', $this->id)->exists()) {
            return 'هذا السند هو إرجاع لسند صرف، ولا يمكن إرجاعه مرة أخرى.';
        }

        if ($this->isReservationDeposit()) {
            return 'هذا السند عربون حجز، ويُسترد من شاشة الحجز لا من هنا.';
        }

        return null;
    }

    public function canBeReturned(): bool
    {
        return $this->returnBlockReason() === null;
    }

    /**
     * هل هو سند عربون/دفعة حجز؟ ثلاثة مصادر ربط: سند العربون الأول (`customer_reservations.receipt_voucher_id`)،
     * ودفعاته الإضافية (`customer_reservation_payments.receipt_voucher_id`)، وسندات توزيع الدفع المتعدد المحفوظة داخل
     * JSON العمود `customer_reservations.payment_allocations` (المسح بـPHP لا JSON_CONTAINS كي يعمل على MySQL وSQLite).
     */
    public function isReservationDeposit(): bool
    {
        if (CustomerReservation::where('receipt_voucher_id', $this->id)->exists()
            || CustomerReservationPayment::where('receipt_voucher_id', $this->id)->exists()) {
            return true;
        }

        return CustomerReservation::whereNotNull('payment_allocations')
            ->pluck('payment_allocations')
            ->contains(fn ($allocations) => collect($allocations)
                ->contains(fn ($allocation) => (int) ($allocation['receipt_voucher_id'] ?? 0) === (int) $this->id));
    }

    public function payerLabel(): string
    {
        return match ($this->payer_type) {
            'customer' => $this->customer?->name ?? '—',
            'supplier' => $this->supplier?->name ?? '—',
            'employee' => $this->employee?->name ?? '—',
            default => $this->payer_name ?? '—',
        };
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('receipt_voucher', 'RV'), now()->year);
        $max = static::where('voucher_no', 'like', $prefix.'%')->max('voucher_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
