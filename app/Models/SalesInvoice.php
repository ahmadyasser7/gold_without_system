<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'invoice_no', 'customer_id', 'walk_in_name', 'walk_in_phone',
        'walk_in_has_tax_number', 'walk_in_national_address', 'walk_in_tax_number', 'walk_in_commercial_register',
        // بيانات هوية العميل النقدي فوق حد المعاملة النقدية — المرحلة 3 من ميزة "سجل مخاطر
        // العميل" (راجع customer_risk_record_design_approved.md).
        'walk_in_identity_type', 'walk_in_identity_number', 'walk_in_nationality_country_id',
        'channel', 'seller_id', 'seller_name', 'seller_phone',
        'source_type', 'source_id', 'customer_reservation_id',
        'status', 'tax_mode', 'subtotal', 'tax', 'total', 'deposit_applied',
        'payment_method', 'payment_type', 'payment_gateway_fee', 'payment_net_amount',
        'cash_account_id', 'card_type_id', 'card_label', 'payment_allocations',
        'zatca_uuid', 'zatca_icv', 'zatca_status', 'zatca_qr',
        'zatca_invoice_hash', 'zatca_submitted_at', 'zatca_response', 'zatca_cleared_xml',
        'notes', 'created_by_employee_id', 'posted_at', 'journal_entry_id',
        'posted_by_employee_id', 'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'deposit_applied' => 'decimal:2',
            'payment_gateway_fee' => 'decimal:2',
            'payment_net_amount' => 'decimal:2',
            'payment_allocations' => 'array',
            'posted_at' => 'datetime',
            'zatca_submitted_at' => 'datetime',
            'canceled_at' => 'datetime',
            'walk_in_has_tax_number' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function walkInNationalityCountry(): BelongsTo
    {
        return $this->belongsTo(CountryRiskRating::class, 'walk_in_nationality_country_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'seller_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function cardType(): BelongsTo
    {
        return $this->belongsTo(CardType::class);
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

    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id');
    }

    public function attachments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'document', 'document_type', 'document_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'source_id');
    }

    public function priceQuote(): BelongsTo
    {
        return $this->belongsTo(PriceQuote::class, 'source_id');
    }

    public function customerReservation(): BelongsTo
    {
        return $this->belongsTo(CustomerReservation::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesInvoiceLine::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function partyName(): string
    {
        return $this->customer?->name ?: (string) ($this->walk_in_name ?: 'عميل نقدي');
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('sales_invoice', 'SI'), $year);

        // التسلسل يكمل من آخر رقم في المساحة بأي بادئة: تغيير البادئة (مثل UWS-SI) لا يعيد العدّ من 000001.
        return $prefix.sprintf('%06d', \App\Support\DocumentSequence::last(static::class, 'invoice_no', $year) + 1);
    }
}
