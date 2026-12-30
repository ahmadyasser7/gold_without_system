<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** مصروف مدفوع من صندوق (وحدة «المصروفات»). راجع ExpensePostingService للقيد. */
class Expense extends Model
{
    use BelongsToWorkspace;

    public const VAT_RATE = 0.15;

    public const TAX_MODES = [
        'none' => 'بلا ضريبة',
        'inclusive' => 'شامل الضريبة 15%',
        'exclusive' => 'غير شامل (+15%)',
    ];

    protected $fillable = [
        'expense_no', 'expense_date', 'cash_account_id', 'expense_account_id', 'journal_entry_id',
        'reversal_entry_id', 'description', 'vendor_name', 'vendor_vat_number', 'reference', 'tax_mode', 'amount', 'vat_amount', 'total',
        'status', 'notes', 'created_by_employee_id', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'expense_account_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    /**
     * يحسب [الصافي، الضريبة، الإجمالي] من المبلغ المُدخل حسب نوع الضريبة.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    public static function split(float $entered, string $taxMode): array
    {
        $entered = round($entered, 2);

        return match ($taxMode) {
            'inclusive' => [round($entered - round($entered * self::VAT_RATE / (1 + self::VAT_RATE), 2), 2), round($entered * self::VAT_RATE / (1 + self::VAT_RATE), 2), $entered],
            'exclusive' => [$entered, round($entered * self::VAT_RATE, 2), round($entered + round($entered * self::VAT_RATE, 2), 2)],
            default => [$entered, 0.0, $entered],
        };
    }

    public static function nextNumber(): string
    {
        $prefix = sprintf('%s-%d-', Setting::documentPrefix('expense', 'EX'), now()->year);
        $max = static::where('expense_no', 'like', $prefix.'%')->max('expense_no');
        $next = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;

        return $prefix.sprintf('%06d', $next);
    }
}
