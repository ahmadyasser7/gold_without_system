<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyActivityPermissionTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $pages): Account
    {
        $account = Account::create(['name' => 'موظف', 'email' => 'st-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => false]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => false]);
        foreach ($pages as $key => $actions) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => $key, 'actions' => $actions]);
        }

        return $account;
    }

    public function test_daily_report_is_granted_alone_without_the_other_reports(): void
    {
        $user = $this->staff(['reports_daily_activity' => ['view']]);

        $this->actingAs($user)->get(route('reports.daily-activity'))->assertOk();
        $this->actingAs($user)->get(route('reports.vat'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.sales-profit'))->assertForbidden();
    }

    public function test_general_reports_permission_no_longer_opens_the_daily_report(): void
    {
        $user = $this->staff(['reports' => ['view']]);

        $this->actingAs($user)->get(route('reports.vat'))->assertOk();
        $this->actingAs($user)->get(route('reports.daily-activity'))->assertForbidden();
    }

    public function test_migration_copies_reports_view_to_the_daily_report_key_once(): void
    {
        $user = $this->staff(['reports' => ['view', 'export']]);
        $migration = include base_path('database/migrations/2026_12_20_100000_split_daily_activity_report_permission.php');

        $migration->up();
        $migration->up();

        $rows = EmployeePagePermission::where('page_key', 'reports_daily_activity')->get();
        $this->assertCount(1, $rows);
        $this->assertEqualsCanonicalizing(['view', 'export'], $rows->first()->actions);
    }
}
