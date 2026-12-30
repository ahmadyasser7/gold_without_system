<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'company_name',
        'company_name_en',
        'company_logo',
        'company_address',
        'company_address_en',
        'tax_number',
        'commercial_register',
        'gold_price_per_gram',
        'tax_rate',
        'sales_default_tax_mode',
        'cash_transaction_threshold',
        'currency',
        'print_show_logo',
        'print_show_company_address',
        'print_show_tax_number',
        'print_footer_text',
        'store_webhook_url',
        'store_webhook_secret',
        'store_reservation_hold_minutes',
        'anthropic_api_key',
        'openai_api_key',
        'document_number_prefixes',
        'navigation_config',
        'document_edit_features',
        'payroll_expense_account_id',
        'payroll_payable_account_id',
        'gosi_payable_account_id',
        'gosi_company_expense_account_id',
        'employee_advances_account_id',
        'late_penalties_account_id',
        'other_deductions_account_id',
        'card_fees_enabled',
        'default_cash_account_id',
        'default_transfer_account_id',
        'default_card_account_id',
        'zatca_phase_one_enabled',
    ];

    protected function casts(): array
    {
        return [
            'gold_price_per_gram' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'cash_transaction_threshold' => 'decimal:2',
            'print_show_logo' => 'boolean',
            'print_show_company_address' => 'boolean',
            'print_show_tax_number' => 'boolean',
            'store_reservation_hold_minutes' => 'integer',
            'anthropic_api_key' => 'encrypted',
            'openai_api_key' => 'encrypted',
            'document_number_prefixes' => 'array',
            'navigation_config' => 'array',
            'document_edit_features' => 'array',
            'card_fees_enabled' => 'boolean',
            'zatca_phase_one_enabled' => 'boolean',
        ];
    }

    /** المرحلة الأولى من زاتكا (رمز QR بترميز الهيئة) مفعّلة؟ مستقلة عن المرحلة الثانية. null (سجل غير محفوظ) = مفعّلة. */
    public function zatcaPhaseOneEnabled(): bool
    {
        return $this->zatca_phase_one_enabled !== false;
    }

    public static function current(): self
    {
        // محاكاة بحتة (معاينة القيد): لا يُنشأ سجل إعدادات جديد — يُرجَع سجل غير محفوظ بالقيم الافتراضية للقراءة فقط.
        if (\App\Support\DryRun::active()) {
            return static::first() ?? new static;
        }

        return static::firstOrCreate([]);
    }

    public static function documentPrefix(string $key, string $default): string
    {
        return static::current()->document_number_prefixes[$key] ?? $default;
    }

    /**
     * حساب الاستلام الافتراضي لكل طريقة دفع على مستوى مساحة العمل، مقيّد بالصناديق المسموحة للمستخدم.
     *
     * @param  \Illuminate\Support\Collection|null  $allowedIds  null = بدون تقييد
     * @return array{cash:?int, transfer:?int, card:?int}
     */
    public static function paymentDefaults($allowedIds = null): array
    {
        $setting = static::current();
        $pick = fn ($id) => $id && ($allowedIds === null || $allowedIds->contains($id)) ? (int) $id : null;

        return [
            'cash' => $pick($setting->default_cash_account_id),
            'transfer' => $pick($setting->default_transfer_account_id),
            'card' => $pick($setting->default_card_account_id),
        ];
    }

    public function payrollExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payroll_expense_account_id');
    }

    public function payrollPayableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payroll_payable_account_id');
    }

    public function gosiPayableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'gosi_payable_account_id');
    }

    public function gosiCompanyExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'gosi_company_expense_account_id');
    }

    public function employeeAdvancesAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'employee_advances_account_id');
    }

    public function latePenaltiesAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'late_penalties_account_id');
    }

    public function otherDeductionsAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'other_deductions_account_id');
    }
}
