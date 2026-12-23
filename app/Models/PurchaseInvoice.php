<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class PurchaseInvoice extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'invoice_no', 'party_type', 'customer_id', 'supplier_id', 'walk_in_name', 'walk_in_phone',
        'walk_in_identity_number', 'walk_in_nationality_country_id', 'walk_in_birth_date',
        'invoice_date', 'payment_timing', 'cash_account_id', 'payment_method',
        'tax_mode', 'subtotal', 'tax_amount', 'total', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'journal_entry_id',
        'posted_by_employee_id', 'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'walk_in_birth_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'posted_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    /** سند الشراء الذي أُنشئت منه هذه الفاتورة (إن وُجد). */
    public function purchaseVoucher(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PurchaseVoucher::class);
    }

    public function walkInNationality(): BelongsTo
    {
        return $this->belongsTo(CountryRiskRating::class, 'walk_in_nationality_country_id');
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

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceLine::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'posted_by_employee_id');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'canceled_by_employee_id');
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id');
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'document', 'document_type', 'document_id');
    }

    /**
     * مجموع المرتجعات المُرحّلة على هذه الفاتورة (شاملة الضريبة) = إجمالي مدين قيد كل مرتجع (قيد المرتجع لا يحوي مدينًا غير التسوية).
     * يتطلب تحميل purchaseReturns.journalEntry.lines مسبقًا لتفادي الاستعلامات المتكررة.
     */
    public function postedReturnsTotal(): float
    {
        return round((float) $this->purchaseReturns
            ->where('status', 'posted')
            ->sum(fn ($r) => (float) ($r->journalEntry?->lines->sum('debit') ?? 0)), 2);
    }

    /**
     * لقطة السداد من الدفعات الفعلية: [status|null, paid, remaining]. status: unpaid|partial|paid، وnull لغير المُرحّلة.
     * المتبقي = الإجمالي − المرتجعات المُرحّلة − المدفوع (سالب = رصيد دائن للمورد). نفس صيغ الـaccessors أدناه (مصدر واحد للحقيقة).
     */
    public function paymentSnapshot(): array
    {
        if ($this->status !== 'posted') {
            return [null, 0.0, 0.0];
        }
        // المرتجعات تُحسب مرة واحدة (استعلام لكل فاتورة) ثم تُشتق منها الحالة والمتبقي.
        $total = round((float) $this->total, 2);
        $paid = $this->paid_amount;
        $returned = $this->returned_amount;
        $settled = round($paid + $returned, 2);
        $status = $settled <= 0 ? 'unpaid' : ($settled >= $total ? 'paid' : 'partial');

        return [$status, $paid, round($total - $returned - $paid, 2)];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchaseInvoicePayment::class);
    }

    /** الدفعات الفعّالة (غير الملغاة) فقط. */
    public function activePayments(): HasMany
    {
        return $this->payments()->whereNull('canceled_at');
    }

    /** الفاتورة الفورية تُسدَّد تلقائيًا عند الترحيل بلا صفوف دفعات؛ الآجلة تُسدَّد بالدفعات فقط. */
    public function isImmediate(): bool
    {
        return $this->payment_timing === 'immediate';
    }

    /** المدفوع: الإجمالي للفورية، ومجموع الدفعات الفعّالة للآجلة (غير المرحّلة = 0). */
    public function getPaidAmountAttribute(): float
    {
        if ($this->status !== 'posted') {
            return 0.0;
        }

        return $this->isImmediate()
            ? round((float) $this->total, 2)
            : round((float) ($this->relationLoaded('payments')
                ? $this->payments->whereNull('canceled_at')->sum('amount')
                : $this->activePayments()->sum('amount')), 2);
    }

    /** قيمة المرتجعات المرحّلة على هذه الفاتورة (شاملة الضريبة). */
    public function getReturnedAmountAttribute(): float
    {
        return $this->status === 'posted' ? app(\App\Services\PurchasePaymentService::class)->postedReturnsAmount($this) : 0.0;
    }

    /** المتبقي = الإجمالي − المرتجعات المرحّلة − المدفوع. سالب = رصيد دائن (زيادة دفع / مبلغ مستحق الاسترداد). */
    public function getRemainingAmountAttribute(): float
    {
        if ($this->status !== 'posted') {
            return 0.0;
        }

        return round((float) $this->total - $this->returned_amount - $this->paid_amount, 2);
    }

    /** الرصيد الدائن للطرف: القيمة الموجبة عندما يصير المتبقي سالبًا، وإلا 0. */
    public function getCreditBalanceAttribute(): float
    {
        return max(0.0, round(-$this->remaining_amount, 2));
    }

    /** paid | partial | unpaid (null للمسودة والملغاة). مسدد = مدفوع + مرتجع ≥ الإجمالي. */
    public function getPaymentStatusAttribute(): ?string
    {
        if ($this->status !== 'posted') {
            return null;
        }

        $settled = round($this->paid_amount + $this->returned_amount, 2);
        if ($settled <= 0) {
            return 'unpaid';
        }

        return $settled >= round((float) $this->total, 2) ? 'paid' : 'partial';
    }

    public function partyName(): string
    {
        if ($this->isCashCustomer()) {
            return (string) ($this->walk_in_name ?: 'عميل نقدي');
        }

        return $this->party_type === 'customer'
            ? (string) $this->customer?->name
            : (string) $this->supplier?->name;
    }

    public function isCashCustomer(): bool
    {
        return $this->party_type === 'customer' && $this->customer_id === null;
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('purchase_invoice', 'PI'), now()->year);
        $max = static::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
