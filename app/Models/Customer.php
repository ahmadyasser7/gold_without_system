<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    protected $fillable = [
        'number',
        'accounting_account_id',
        'payable_accounting_account_id',
        'name',
        'phone',
        'email',
        'address',
        'commercial_register',
        'tax_number',
        'notes',
        'source',
        'store_external_id',
        // بيانات KYC ومؤشرات المخاطر — طبقة حذر داخلية لمكافحة غسيل الأموال
        // (ليست التزامًا رسميًا). راجع customer_risk_record_design_approved.md.
        'identity_type',
        'identity_number',
        'identity_expiry_date',
        'nationality_country_id',
        'residence_country_id',
        'profession',
        'is_pep',
        'risk_note',
        // حقول نموذج V2: ائتمان (تنبيه فقط) وعنوان وطني مفصّل
        'credit_limit', 'credit_days', 'parent_customer_id',
        'building_no', 'street', 'district', 'city', 'postal_code', 'additional_no', 'short_address', 'country',
    ];

    protected function casts(): array
    {
        return [
            'identity_expiry_date' => 'date',
            'is_pep' => 'boolean',
        ];
    }

    /** قطع مسجلة للعميل مباشرة (قطع قديمة بلا سند عرض). */
    public function legacyItems(): HasMany
    {
        return $this->hasMany(JewelryItem::class, 'customer_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Customer $customer) {
            if (empty($customer->number)) {
                $customer->number = (static::withTrashed()->max('number') ?? 0) + 1;
            }
        });

        static::created(function (Customer $customer) {
            $groupQuery = AccountingAccount::query()->where('code', '2203');
            if ($customer->workspace_id) {
                $groupQuery->withoutGlobalScopes()->where('workspace_id', $customer->workspace_id);
            }

            if (! $groupQuery->exists()) {
                return;
            }

            app(\App\Services\PartyAccountProvisioningService::class)->customerPayableAccountId($customer);
        });

        // قرار المالك (V2): حساب المديونية تحت 1203 يُنشأ مع العميل نفسه بدل أول عملية بيع. إنشاء فقط عبر نفس الدالة
        // الكسولة الموجودة (customerAccountId) — لا تغيير في منطق الترحيل. يُتجاوز إن لم توجد المجموعة 1203 (مساحات بلا شجرة).
        static::created(function (Customer $customer) {
            if ($customer->accounting_account_id) {
                return;
            }

            $groupQuery = AccountingAccount::query()->where('code', '1203');
            if ($customer->workspace_id) {
                $groupQuery->withoutGlobalScopes()->where('workspace_id', $customer->workspace_id);
            }

            if (! $groupQuery->exists()) {
                return;
            }

            app(\App\Services\PartyAccountProvisioningService::class)->customerAccountId($customer);
        });
    }

    public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(DocumentComment::class, 'document', 'document_type', 'document_id')->latest();
    }

    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class);
    }

    public function payableAccountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payable_accounting_account_id');
    }

    public function nationalityCountry(): BelongsTo
    {
        return $this->belongsTo(CountryRiskRating::class, 'nationality_country_id');
    }

    public function residenceCountry(): BelongsTo
    {
        return $this->belongsTo(CountryRiskRating::class, 'residence_country_id');
    }

    /**
     * نتائج فحص قوائم العقوبات (المرحلة 5 من ميزة "سجل مخاطر العميل") — عبر screenable
     * المورفولوجي بـSanctionsScreeningResult. راجع customer_risk_record_design_approved.md.
     */
    public function sanctionsScreeningResults(): MorphMany
    {
        return $this->morphMany(SanctionsScreeningResult::class, 'screenable');
    }
}
