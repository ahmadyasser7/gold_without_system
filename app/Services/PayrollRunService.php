<?php

namespace App\Services;

use App\Models\CommissionEntry;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PayrollRunLine;
use App\Models\SalesReturn;
use Illuminate\Support\Facades\DB;

class PayrollRunService
{
    public function generate(string $periodStart, string $periodEnd): PayrollRun
    {
        return DB::transaction(function () use ($periodStart, $periodEnd) {
            $run = PayrollRun::create([
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'status' => 'draft',
                'created_by_employee_id' => current_employee()?->id,
            ]);

            foreach (Employee::where('is_active', true)->get() as $employee) {
                $this->buildLine($run, $employee, $periodStart, $periodEnd);
            }

            return $run;
        });
    }

    public function recalculate(PayrollRunLine $line): void
    {
        $gross = $line->base_salary + $line->housing_allowance + $line->transport_allowance
            + $line->meal_allowance + $line->phone_allowance + $line->commission_amount;

        $line->loadMissing("extraAmounts.column");
        [$extraAdd, $extraDed] = $line->extraTotals();
        $net = round($gross - $line->gosi_employee_amount - $line->advance_deduction
            - $line->late_penalty_deduction - $line->other_deduction + $extraAdd - $extraDed, 2);

        $line->update(['gross_amount' => $gross, 'net_amount' => $net]);
    }

    private function buildLine(PayrollRun $run, Employee $employee, string $periodStart, string $periodEnd): PayrollRunLine
    {
        $earnedCommission = (float) CommissionEntry::where('employee_id', $employee->id)
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', 'posted')
                ->whereDate('posted_at', '>=', $periodStart)
                ->whereDate('posted_at', '<=', $periodEnd))
            ->sum('amount');
        $reversedCommission = (float) SalesReturn::where('status', 'posted')
            ->whereDate('posted_at', '>=', $periodStart)
            ->whereDate('posted_at', '<=', $periodEnd)
            ->whereHas('salesInvoice', fn ($q) => $q->where('seller_id', $employee->id))
            ->sum('commission_reversed');
        $commission = round($earnedCommission - $reversedCommission, 2);

        // نسبة التأمينات الاجتماعية تُطبَّق على الراتب الأساسي بس (مو البدلات) — أبسط قاعدة
        // ومباشرة قابلة للتعديل من نسبة الموظف نفسها لو احتاج المستخدم قاعدة احتساب مختلفة.
        $gosiEmployee = $employee->gosi_enabled
            ? round((float) $employee->base_salary * (float) $employee->gosi_employee_percent / 100, 2)
            : 0;
        $gosiCompany = $employee->gosi_enabled
            ? round((float) $employee->base_salary * (float) $employee->gosi_company_percent / 100, 2)
            : 0;

        $medical = $employee->medical_insurance_enabled ? (float) $employee->medical_insurance_monthly_cost : 0;

        $gross = (float) $employee->base_salary + (float) $employee->housing_allowance
            + (float) $employee->transport_allowance + (float) $employee->meal_allowance
            + (float) $employee->phone_allowance + $commission;

        $net = $gross - $gosiEmployee;

        return $run->lines()->create([
            'employee_id' => $employee->id,
            'base_salary' => $employee->base_salary,
            'housing_allowance' => $employee->housing_allowance,
            'transport_allowance' => $employee->transport_allowance,
            'meal_allowance' => $employee->meal_allowance,
            'phone_allowance' => $employee->phone_allowance,
            'commission_amount' => $commission,
            'advance_deduction' => 0,
            'late_penalty_deduction' => 0,
            'other_deduction' => 0,
            'gosi_employee_amount' => $gosiEmployee,
            'gosi_company_amount' => $gosiCompany,
            'medical_insurance_amount' => $medical,
            'gross_amount' => $gross,
            'net_amount' => $net,
        ]);
    }
}
