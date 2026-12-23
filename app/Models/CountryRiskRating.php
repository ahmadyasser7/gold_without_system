<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * تصنيف مخاطر الدول — بيانات مرجعية مشتركة بين كل الشركات (بدون
 * BelongsToWorkspace عمدًا). راجع app/Support/TenantTables.php ومذكرة
 * customer_risk_record_design_approved.md.
 */
class CountryRiskRating extends Model
{
    protected $fillable = [
        'country_code',
        'country_name_ar',
        'country_name_en',
        'risk_level',
        'source',
        'notes',
    ];

    public function customersByNationality(): HasMany
    {
        return $this->hasMany(Customer::class, 'nationality_country_id');
    }

    public function customersByResidence(): HasMany
    {
        return $this->hasMany(Customer::class, 'residence_country_id');
    }
}
