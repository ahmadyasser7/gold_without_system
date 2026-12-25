<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\BelongsToWorkspace;

class PayrollRunLine extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'payroll_run_id', 'employee_id',
        'base_salary', 'housing_allowance', 'transport_allowance', 'meal_allowance', 'phone_allowance',
        'commission_amount', 'advance_deduction', 'late_penalty_deduction', 'other_deduction', 'gosi_employee_amount', 'gosi_company_amount',
        'medical_insurance_amount', 'gross_amount', 'net_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'housing_allowance' => 'decimal:2',
            'transport_allowance' => 'decimal:2',
            'meal_allowance' => 'decimal:2',
            'phone_allowance' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'advance_deduction' => 'decimal:2',
            'late_penalty_deduction' => 'decimal:2',
            'other_deduction' => 'decimal:2',
            'gosi_employee_amount' => 'decimal:2',
            'gosi_company_amount' => 'decimal:2',
            'medical_insurance_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function extraAmounts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PayrollRunLineAmount::class);
    }

    /** مجموع الأعمدة المخصّصة: [إضافات, خصومات] (يتطلب تحميل extraAmounts.column). */
    public function extraTotals(): array
    {
        $add = 0.0; $ded = 0.0;
        foreach ($this->extraAmounts as $a) {
            if ($a->column?->isAddition()) { $add += (float) $a->amount; } else { $ded += (float) $a->amount; }
        }

        return [round($add, 2), round($ded, 2)];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
