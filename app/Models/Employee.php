<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\BelongsToWorkspace;

class Employee extends Authenticatable
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, HasApiTokens, Notifiable, BelongsToWorkspace;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'account_id',
        'name',
        'employee_code',
        'email',
        'password',
        'is_active',
        'is_admin',
        'role_id',
        'base_salary',
        'housing_allowance',
        'transport_allowance',
        'meal_allowance',
        'phone_allowance',
        'gosi_enabled',
        'gosi_employee_percent',
        'gosi_company_percent',
        'medical_insurance_enabled',
        'medical_insurance_monthly_cost',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
            'password' => 'hashed',
            'base_salary' => 'decimal:2',
            'housing_allowance' => 'decimal:2',
            'transport_allowance' => 'decimal:2',
            'meal_allowance' => 'decimal:2',
            'phone_allowance' => 'decimal:2',
            'gosi_enabled' => 'boolean',
            'gosi_employee_percent' => 'decimal:2',
            'gosi_company_percent' => 'decimal:2',
            'medical_insurance_enabled' => 'boolean',
            'medical_insurance_monthly_cost' => 'decimal:2',
        ];
    }

    /** النطاق المحجوز للبريد الداخلي المولَّد للموظف الذي يدخل برمزه فقط (بدون بريد حقيقي). */
    public const PLACEHOLDER_EMAIL_DOMAIN = '@employee.invalid';

    public static function placeholderEmail(string $code): string
    {
        return 'emp-'.$code.self::PLACEHOLDER_EMAIL_DOMAIN;
    }

    public function hasPlaceholderEmail(): bool
    {
        return str_ends_with((string) $this->email, self::PLACEHOLDER_EMAIL_DOMAIN);
    }

    /** البريد الحقيقي للعرض فقط — فارغ إذا كان البريد الداخلي المولَّد. */
    public function displayEmail(): string
    {
        return $this->hasPlaceholderEmail() ? '' : (string) $this->email;
    }

    /** الاسم مسبوقًا بالرمز (إن وُجد) — للتمييز بين الموظفين بالقوائم والتقارير. */
    public function label(): string
    {
        return filled($this->employee_code) ? $this->employee_code.' — '.$this->name : (string) $this->name;
    }

    public function commissionSetting(): HasOne
    {
        return $this->hasOne(EmployeeCommissionSetting::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }

    public function pagePermissions(): HasMany
    {
        return $this->hasMany(EmployeePagePermission::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function allowedWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(Warehouse::class, 'employee_warehouse');
    }

    public function allowedCashAccounts(): BelongsToMany
    {
        return $this->belongsToMany(CashAccount::class, 'employee_cash_account');
    }
}
