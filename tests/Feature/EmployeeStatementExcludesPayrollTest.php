<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalEntryLine;
use App\Models\Employee;
use App\Services\PartyLedgerService;
use App\Support\CurrentWorkspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * كشف حساب الموظف: السلف (سند صرف) والقبوضات من الموظف (سند قبض) تظهر، وقيد «مسير الرواتب» (صافي الراتب) لا يظهر.
 */
class EmployeeStatementExcludesPayrollTest extends TestCase
{
    use RefreshDatabase;

    private function entry(string $source, string $no, float $debit, float $credit, int $employeeId, AccountingAccount $account): void
    {
        $year = DB::table('accounting_fiscal_years')->value('id') ?? DB::table('accounting_fiscal_years')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('accounting_periods')->value('id') ?? DB::table('accounting_periods')->insertGetId([
            'workspace_id' => CurrentWorkspace::id(), 'fiscal_year_id' => $year, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $entry = AccountingJournalEntry::forceCreate([
            'entry_no' => $no, 'entry_date' => '2026-11-01', 'description' => $source, 'status' => 'posted', 'source_type' => $source,
            'fiscal_year_id' => $year, 'period_id' => $period, 'posted_at' => now(),
        ]);
        AccountingJournalEntryLine::forceCreate([
            'journal_entry_id' => $entry->id, 'accounting_account_id' => $account->id, 'line_no' => 1,
            'debit' => $debit, 'credit' => $credit, 'party_type' => 'employee', 'party_id' => $employeeId,
        ]);
    }

    public function test_payroll_runs_are_hidden_but_advances_and_receipts_stay(): void
    {
        $employee = Employee::factory()->create();
        $account = AccountingAccount::create(['code' => '1301', 'name_ar' => 'سلف الموظفين', 'account_type' => 'asset', 'normal_balance' => 'debit', 'is_group' => false, 'is_system' => false, 'allow_manual_entries' => true, 'level' => 3, 'sort_order' => 1, 'is_active' => true]);

        $this->entry('payment_voucher', 'PV-1', 1500, 0, $employee->id, $account);   // سلفة
        $this->entry('receipt_voucher', 'RV-1', 0, 500, $employee->id, $account);    // سداد من الموظف
        $this->entry('payroll_run', 'PR-1', 0, 4000, $employee->id, $account);       // صافي راتب

        $ledger = app(PartyLedgerService::class);
        $entries = $ledger->employeeEntries($employee->id);

        $this->assertSame(['PV-1', 'RV-1'], $entries->pluck('ref_no')->all());
        $this->assertEqualsWithDelta(1000.0, $ledger->employeeBalance($employee->id), 0.001, 'رصيد = سلفة 1500 − قبض 500، بلا راتب 4000');
    }
}
