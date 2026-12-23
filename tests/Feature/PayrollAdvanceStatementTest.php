<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\PartyLedgerService;
use App\Services\PayrollPostingService;
use App\Services\PayrollRunService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * السلفة تُسدَّد بطريقتين: سند قبض من الموظف، أو استقطاع من مسيّر الرواتب. الاستقطاع يظهر في كشف
 * الموظف وينزّل رصيد سلفته، بينما صافي الراتب نفسه يبقى خارج الكشف.
 */
class PayrollAdvanceStatementTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $code, string $name, string $type, string $normal): AccountingAccount
    {
        return AccountingAccount::create([
            'code' => $code, 'name_ar' => $name, 'account_type' => $type, 'normal_balance' => $normal,
            'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true,
            'level' => 4, 'sort_order' => 0, 'is_active' => true,
        ]);
    }

    public function test_advance_deducted_in_payroll_appears_in_statement_and_reduces_balance(): void
    {
        Setting::current()->update([
            'payroll_expense_account_id' => $this->account('52010001', 'مصروف الرواتب', 'expense', 'debit')->id,
            'payroll_payable_account_id' => $this->account('22010001', 'رواتب مستحقة', 'liability', 'credit')->id,
            'gosi_payable_account_id' => $this->account('22010002', 'تأمينات مستحقة', 'liability', 'credit')->id,
            'gosi_company_expense_account_id' => $this->account('52010002', 'مصروف تأمينات', 'expense', 'debit')->id,
            'employee_advances_account_id' => $this->account('12010001', 'سلف الموظفين', 'asset', 'debit')->id,
        ]);

        $employee = Employee::factory()->create(['name' => 'أحمد', 'base_salary' => 5000]);
        $ledger = app(PartyLedgerService::class);

        $run = app(PayrollRunService::class)->generate('2026-11-01', '2026-11-30');
        $run->lines()->where('employee_id', $employee->id)->firstOrFail()->update(['advance_deduction' => 300]);
        app(PayrollRunService::class)->recalculate($run->lines()->where('employee_id', $employee->id)->firstOrFail());

        app(PayrollPostingService::class)->post($run->fresh());

        $entries = $ledger->employeeEntries($employee->id);

        // يظهر سطر الاستقطاع (دائن 300) ولا يظهر صافي الراتب (4700)
        $this->assertCount(1, $entries);
        $this->assertEqualsWithDelta(300.0, (float) $entries->first()['credit'], 0.001);
        $this->assertSame('مسيّر رواتب', $entries->first()['type']);
        $this->assertEqualsWithDelta(-300.0, $ledger->employeeBalance($employee->id), 0.001);
    }
}
