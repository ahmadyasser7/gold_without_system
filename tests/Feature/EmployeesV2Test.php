<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحات الموظفين والصلاحيات V2 — العرض وعقد حفظ الصلاحيات دون تغيير. */
class EmployeesV2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'e-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        $emp = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return [$account, $emp];
    }

    private function v2(Account $a)
    {
        return $this->actingAs($a)->withUnencryptedCookie('ui_version', 'v2');
    }

    public function test_pages_render_in_v2(): void
    {
        [$a, $me] = $this->admin();
        $other = Employee::factory()->create(['is_admin' => false]);

        $this->v2($a)->get(route('employees.index'))->assertOk()->assertSee('gk-root', false);
        $this->v2($a)->get(route('employees.create'))->assertOk();
        $this->v2($a)->get(route('employees.edit', $other))->assertOk();
        $this->v2($a)->get(route('employees.show', $other))->assertOk();
        $this->v2($a)->get(route('employees.access.edit', $other))->assertOk();
        $this->v2($a)->get(route('settings.activity-log'))->assertOk();
    }

    public function test_v1_show_redirects_to_edit(): void
    {
        [$a] = $this->admin();
        $other = Employee::factory()->create(['is_admin' => false]);
        $this->actingAs($a)->get(route('employees.show', $other))->assertRedirect(route('employees.edit', $other));
    }

    public function test_access_save_contract_unchanged(): void
    {
        [$a] = $this->admin();
        $other = Employee::factory()->create(['is_admin' => false]);

        $this->v2($a)->put(route('employees.access.update', $other), [
            'restrict_enabled' => 1,
            'pages' => ['sales-invoices' => ['view', 'create']],
        ])->assertRedirect();
        $this->assertTrue(EmployeePagePermission::where('employee_id', $other->id)->exists());

        $this->v2($a)->put(route('employees.access.update', $other), ['restrict_enabled' => 0])->assertRedirect();
        $this->assertFalse(EmployeePagePermission::where('employee_id', $other->id)->exists());
        $this->assertFalse((bool) $other->fresh()->is_admin);

        $this->v2($a)->put(route('employees.access.update', $other), ['is_admin' => 1, 'restrict_enabled' => 0])->assertRedirect();
        $this->assertTrue((bool) $other->fresh()->is_admin);
    }

    public function test_last_admin_cannot_demote_self(): void
    {
        [$a, $me] = $this->admin();
        $this->v2($a)->put(route('employees.access.update', $me), ['is_admin' => 0, 'restrict_enabled' => 0]);
        $this->assertTrue((bool) $me->fresh()->is_admin);
    }
}
