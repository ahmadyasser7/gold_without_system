<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AccountingJournalEntry extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'entry_no', 'entry_date', 'description', 'fiscal_year_id', 'period_id',
        'status', 'source_type', 'source_id', 'reversal_of_entry_id',
        'created_by_employee_id', 'posted_by_employee_id', 'posted_at',
        'cancellation_reason', 'canceled_by_employee_id', 'canceled_at',
        'is_imbalance_exception', 'imbalance_exception_reason', 'imbalance_exception_difference',
        'imbalance_exception_approved_by_employee_id', 'imbalance_exception_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'posted_at' => 'datetime',
            'canceled_at' => 'datetime',
            'is_imbalance_exception' => 'boolean',
            'imbalance_exception_difference' => 'decimal:2',
            'imbalance_exception_approved_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AccountingJournalEntryLine::class, 'journal_entry_id')->orderBy('line_no');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class, 'period_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(AccountingFiscalYear::class, 'fiscal_year_id');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_entry_id');
    }

    public function reversedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_entry_id');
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

    public function imbalanceExceptionApprovedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'imbalance_exception_approved_by_employee_id');
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('journal_entry', 'JE'), now()->year);
        $max = static::where('entry_no', 'like', $prefix.'%')->max('entry_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }

    /**
     * رابط لمصدر القيد (اسم عربي مبسّط لعرضه بالواجهة).
     */
    public function sourceLabel(): string
    {
        return match ($this->source_type) {
            'opening_entry' => 'رصيد افتتاحي',
            'receipt_voucher' => 'سند قبض',
            'payment_voucher' => 'سند صرف',
            'cash_transfer' => 'تحويل بين صناديق',
            'expense' => 'مصروف',
            'expense_reversal' => 'إلغاء مصروف',
            'purchase_invoice' => 'فاتورة شراء',
            'purchase_return' => 'مرتجع شراء',
            'sales_invoice' => 'فاتورة بيع',
            'sales_return' => 'مرتجع بيع',
            'offer_voucher' => 'سند عرض',
            'offer_return' => 'مرتجع سند عرض',
            'customer_payout' => 'سند صرف عميل',
            'customer_payout_payment' => 'دفعة سند صرف عميل',
            'payroll_run' => 'مسيّر رواتب',
            'gold_scrap' => 'إتلاف ذهب',
            'asset' => 'شراء أصل ثابت',
            'asset_depreciation' => 'إهلاك أصل ثابت',
            'exhibition_sale' => 'فاتورة بيع معرض',
            'exhibition_return' => 'مرتجع بيع معرض',
            'exhibition_expense' => 'مصروف معرض',
            'exhibition_expense_payment' => 'تسديد مصروف معرض',
            'price_quote' => 'عرض سعر',
            'price_quote_adjust' => 'تسوية عرض سعر',
            default => 'قيد يدوي',
        };
    }

    public function isManualEntry(): bool
    {
        return blank($this->source_type) || $this->source_type === 'manual';
    }
}
