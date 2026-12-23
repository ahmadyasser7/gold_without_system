<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Services\PayrollRunService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * مسيّر الرواتب: زر طباعة بالقائمة وبصفحة المسيّر، وصفحة الطباعة تعرض الموظفين والخصومات والإجماليات.
 */
class PayrollRunPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_page_lists_lines_and_totals_and_buttons_exist(): void
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'pp-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);
        Employee::factory()->create(['name' => 'أحمد الاختبار', 'base_salary' => 5000, 'housing_allowance' => 1000]);

        $run = app(PayrollRunService::class)->generate('2026-11-01', '2026-11-30');
        $run->lines()->whereHas('employee', fn ($q) => $q->where('name', 'أحمد الاختبار'))->firstOrFail()->update(['advance_deduction' => 100]);

        $this->actingAs($account)->get(route('payroll-runs.index'))->assertOk()->assertSee(route('payroll-runs.print', $run), false);
        $this->actingAs($account)->get(route('payroll-runs.show', $run))->assertOk()->assertSee(route('payroll-runs.print', $run), false);

        $this->actingAs($account)->get(route('payroll-runs.print', $run))->assertOk()
            ->assertSee('مسيّر رواتب')->assertSee('أحمد الاختبار')->assertSee('2026-11-01')->assertSee('السلفة')->assertSee('صافي الرواتب');
    }
}
