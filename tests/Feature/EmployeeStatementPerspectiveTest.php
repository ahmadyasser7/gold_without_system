<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeStatementController;
use App\Models\Employee;
use App\Services\PartyLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class EmployeeStatementPerspectiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_advance_is_displayed_as_debit_and_repayment_as_credit(): void
    {
        $employee = Employee::factory()->create(['name' => 'موظف اختبار']);

        $ledger = Mockery::mock(PartyLedgerService::class);
        $ledger->shouldReceive('employeeEntries')
            ->once()
            ->with($employee->id, null, null)
            ->andReturn(collect([
                [
                    'date' => '2026-09-01',
                    'ref_no' => 'PV-1',
                    'type' => 'سند صرف',
                    'debit' => 1500,
                    'credit' => 0,
                    'note' => 'سلفة',
                ],
                [
                    'date' => '2026-09-02',
                    'ref_no' => 'RV-1',
                    'type' => 'سند قبض',
                    'debit' => 0,
                    'credit' => 500,
                    'note' => 'سداد سلفة',
                ],
            ]));

        $request = Request::create('/reports/employee-statement/print', 'GET', [
            'employee_id' => [$employee->id],
        ]);

        $view = app(EmployeeStatementController::class)->print($request, $ledger);
        $data = $view->getData();
        $columns = collect($data['columns'])->keyBy('key');
        $group = $data['groups'][0];

        $this->assertSame('مدين', $columns['debit']['label']);
        $this->assertSame('دائن', $columns['credit']['label']);

        // السلفة المصروفة تظهر مدين (كما في الأستاذ العام) والرصيد الموجب = مستحق على الموظف.
        $this->assertSame('1,500.00', $group['rows'][0]['debit']);
        $this->assertSame('', $group['rows'][0]['credit']);
        $this->assertSame('1,500.00', $group['rows'][0]['balance']);

        $this->assertSame('', $group['rows'][1]['debit']);
        $this->assertSame('500.00', $group['rows'][1]['credit']);
        $this->assertSame('1,000.00', $group['rows'][1]['balance']);

        $this->assertSame('1,500.00', $group['subtotal']['debit']);
        $this->assertSame('500.00', $group['subtotal']['credit']);
        $this->assertSame('1,000.00', $group['subtotal']['balance']);
    }
}
