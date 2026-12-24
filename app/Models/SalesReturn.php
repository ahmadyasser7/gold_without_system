<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'return_no', 'sales_invoice_id', 'return_date', 'settlement_type', 'cash_account_id',
        'deposit_reopened', 'commission_reversed', 'status', 'notes',
        'created_by_employee_id', 'posted_at', 'journal_entry_id', 'payment_voucher_id',
        'zatca_uuid', 'zatca_icv', 'zatca_status', 'zatca_qr',
        'zatca_invoice_hash', 'zatca_submitted_at', 'zatca_response', 'zatca_cleared_xml',
        'posted_by_employee_id', 'canceled_by_employee_id', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'deposit_reopened' => 'decimal:2',
            'commission_reversed' => 'decimal:2',
            'posted_at' => 'datetime',
            'zatca_submitted_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'posted_by_employee_id');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'canceled_by_employee_id');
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
     * قيمة المرتجع (بلا تخزين — تُحسب من أسطر الفاتورة الأصلية بنفس معادلة الترحيل بالضبط عبر SalesReturnLine::amounts).
     * تتطلب تحميل lines.salesInvoiceLine وsalesInvoice لتفادي استعلامات إضافية.
     *
     * @return array{subtotal: float, tax: float, total: float}
     */
    public function computedTotals(): array
    {
        $taxMode = (string) $this->salesInvoice?->tax_mode;
        $subtotal = 0.0;
        $tax = 0.0;
        foreach ($this->lines as $line) {
            $a = $line->amounts($taxMode);
            $subtotal += $a['subtotal'];
            $tax += $a['tax'];
        }
        $subtotal = round($subtotal, 2);
        $tax = round($tax, 2);

        return ['subtotal' => $subtotal, 'tax' => $tax, 'total' => round($subtotal + $tax, 2)];
    }

    /**
     * هل يمكن تصحيح هذا المرتجع المُرحَّل أو إلغاؤه بقيد عكسي؟ (قرار المالك: يُسمح ما لم يعتمد عليه مستند لاحق.)
     * تعريف متحفظ: يُمنع إذا لم تعد القطع/الوزن/الحجز/سند الرد كما تركها الترحيل. null = مسموح، وإلا نص السبب.
     * هذه الدالة الوحيدة المرجعية للشرط؛ غيّر التعريف هنا فقط.
     */
    public function blockingReason(): ?string
    {
        if ($this->status !== 'posted') {
            return 'الإلغاء بقيد عكسي والتصحيح متاحان للمرتجع المُرحَّل فقط.';
        }
        if (! $this->journal_entry_id) {
            return 'لا يوجد قيد مرتبط بهذا المرتجع.';
        }
        if (AccountingJournalEntry::where('reversal_of_entry_id', $this->journal_entry_id)->exists()) {
            return 'قيد هذا المرتجع معكوس مسبقًا.';
        }

        $this->loadMissing(['lines.jewelryItem', 'lines.salesInvoiceLine', 'salesInvoice.customerReservation']);
        $reopen = $this->settlement_type === 'reopen_reservation';
        foreach ($this->lines->where('line_type', '!=', 'weight_pool') as $line) {
            $expected = $reopen && (int) $line->jewelry_item_id === (int) $this->salesInvoice?->customerReservation?->jewelry_item_id ? 'reserved' : 'in_stock';
            if (! $line->jewelryItem || $line->jewelryItem->status !== $expected) {
                return 'القطعة '.($line->jewelryItem->item_code ?? '').' لم تعد كما أعادها المرتجع (بيعت أو حُجزت أو نُقلت بمستند لاحق).';
            }
        }

        foreach ($this->lines->where('line_type', 'weight_pool') as $line) {
            $orig = $line->salesInvoiceLine;
            $balance = $orig ? CategoryWeightBalance::where('product_category_id', $orig->product_category_id)->where('warehouse_id', $orig->warehouse_id)->first() : null;
            if (! $balance || (float) $balance->weight_grams < (float) $line->weight_g_returned - 0.0005) {
                return 'رصيد الوزن الحالي لا يكفي لعكس الوزن المرتجع (استُهلك بمستند لاحق).';
            }
        }

        if ($reopen) {
            $res = $this->salesInvoice?->customerReservation;
            if ($res && ! in_array($res->status, ['active', 'partially_refunded'], true)) {
                return 'الحجز الذي أُعيد فتحه تغيّرت حالته بمستند لاحق ('.$res->status.').';
            }
        }

        if ($this->payment_voucher_id) {
            $voucher = PaymentVoucher::find($this->payment_voucher_id);
            if (! $voucher || $voucher->status !== 'posted' || $voucher->return_receipt_voucher_id) {
                return 'سند رد المبلغ المرتبط تغيّر أو أُرجع بمستند لاحق.';
            }
        }

        return null;
    }

    public function canBeCorrectedOrCanceled(): bool
    {
        return $this->blockingReason() === null;
    }


    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PaymentVoucher::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesReturnLine::class);
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('sales_return', 'SR'), $year);

        // يكمل من آخر تسلسل في المساحة بأي بادئة (راجع DocumentSequence).
        return $prefix.sprintf('%06d', \App\Support\DocumentSequence::last(static::class, 'return_no', $year) + 1);
    }
}
