<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToWorkspace;

class AccountingAccount extends Model
{
    use BelongsToWorkspace;

    public const TYPES = [
        'asset' => 'أصول',
        'liability' => 'التزامات',
        'equity' => 'حقوق ملكية',
        'revenue' => 'إيرادات',
        'cost_of_sales' => 'تكلفة مبيعات',
        'expense' => 'مصروفات',
        'other_income' => 'إيرادات أخرى',
        'other_expense' => 'مصروفات أخرى',
    ];

    public const DEBIT_TYPES = ['asset', 'cost_of_sales', 'expense', 'other_expense'];

    protected $fillable = [
        'parent_id', 'code', 'name_ar', 'name_en', 'account_type', 'normal_balance',
        'is_group', 'is_system', 'allow_manual_entries', 'level', 'sort_order', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_system' => 'boolean',
            'allow_manual_entries' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AccountingJournalEntryLine::class, 'accounting_account_id');
    }

    public function canAcceptPostings(): bool
    {
        return $this->is_active && ! $this->is_group;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->account_type] ?? $this->account_type;
    }
}
