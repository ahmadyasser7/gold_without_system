<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class ExhibitionExpense extends Model
{
    use BelongsToWorkspace;

    public const CATEGORY_LABELS = [
        'hotel' => 'فندق وإقامة',
        'flights' => 'تذاكر طيران',
        'customs_clearance' => 'مخلص جمركي',
        'booth_fee' => 'رسوم جناح',
        'participation_fee' => 'رسوم مشاركة',
        'transport_shipping' => 'نقل وشحن',
        'decor_setup' => 'ديكور وتجهيزات',
        'temp_labor' => 'عمالة مؤقتة',
        'marketing' => 'تسويق وإعلانات',
        'hospitality' => 'ضيافة',
        'packaging' => 'تغليف',
        'government_fees' => 'رسوم حكومية',
        'other' => 'أخرى',
    ];

    protected const CATEGORY_ACCOUNT_CODES = [
        'hotel' => '612001',
        'flights' => '612002',
        'customs_clearance' => '612003',
        'booth_fee' => '612004',
        'participation_fee' => '612005',
        'transport_shipping' => '612006',
        'decor_setup' => '612007',
        'temp_labor' => '612008',
        'marketing' => '612009',
        'hospitality' => '612010',
        'packaging' => '612011',
        'government_fees' => '612012',
        'other' => '612013',
    ];

    protected $fillable = [
        'exhibition_id', 'category', 'expense_date', 'amount', 'tax_amount',
        'accounting_account_id', 'cash_account_id', 'paid_now', 'payment_status',
        'status', 'notes', 'created_by_employee_id', 'posted_at', 'journal_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'paid_now' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function exhibition(): BelongsTo
    {
        return $this->belongsTo(Exhibition::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ExhibitionExpensePayment::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }

    public function total(): float
    {
        return round((float) $this->amount + (float) $this->tax_amount, 2);
    }

    public function paidTotal(): float
    {
        return round((float) $this->paid_now + (float) $this->payments->sum('amount'), 2);
    }

    public function remaining(): float
    {
        return max(0, round($this->total() - $this->paidTotal(), 2));
    }

    public static function accountIdForCategory(string $category): int
    {
        $code = self::CATEGORY_ACCOUNT_CODES[$category] ?? self::CATEGORY_ACCOUNT_CODES['other'];

        return AccountingAccount::where('code', $code)->firstOrFail()->id;
    }
}
