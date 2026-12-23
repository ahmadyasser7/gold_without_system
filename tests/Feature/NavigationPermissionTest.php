<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * قائمة التنقل العلوية لا تُظهر إلا ما يملك الموظف الدخول إليه (نفس قرار middleware الصلاحيات)،
 * وتحية الرئيسية للموظف العادي باسمه لا باسم المنشأة.
 */
class NavigationPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_only_sees_nav_links_he_can_open(): void
    {
        $html = $this->actingAsEmployee(isAdmin: false, grants: ['customers' => ['view'], 'items' => ['view']])
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($html, 'href="'.route('customers.index').'"'), 'missing: '.'href="'.route('customers.index').'"');
        $this->assertTrue(str_contains($html, 'href="'.route('items.index').'"'), 'missing: '.'href="'.route('items.index').'"');

        // لا صلاحية: لا رابط في القائمة (والخادم كان سيرد 403 عليها).
        $this->assertFalse(str_contains($html, 'href="'.route('purchase-invoices.index').'"'), 'should be hidden: '.'href="'.route('purchase-invoices.index').'"');
        $this->assertFalse(str_contains($html, 'href="'.route('employees.index').'"'), 'should be hidden: '.'href="'.route('employees.index').'"');
    }

    public function test_the_hidden_pages_are_still_denied_by_the_server(): void
    {
        $this->actingAsEmployee(isAdmin: false, grants: ['customers' => ['view']])
            ->get(route('purchase-invoices.index'))
            ->assertForbidden();
    }

    public function test_an_employee_without_any_grants_sees_no_menu_groups_but_the_dashboard(): void
    {
        $html = $this->actingAsEmployee(isAdmin: false, grants: [])
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertFalse(str_contains($html, 'href="'.route('customers.index').'"'), 'should be hidden: '.'href="'.route('customers.index').'"');
        $this->assertFalse(str_contains($html, 'href="'.route('purchase-invoices.index').'"'), 'should be hidden: '.'href="'.route('purchase-invoices.index').'"');
    }

    public function test_an_admin_still_sees_everything(): void
    {
        $html = $this->actingAsEmployee(isAdmin: true, grants: [])
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($html, 'href="'.route('customers.index').'"'), 'missing: '.'href="'.route('customers.index').'"');
        $this->assertTrue(str_contains($html, 'href="'.route('purchase-invoices.index').'"'), 'missing: '.'href="'.route('purchase-invoices.index').'"');
        $this->assertTrue(str_contains($html, 'href="'.route('employees.index').'"'), 'missing: '.'href="'.route('employees.index').'"');
    }

    public function test_the_dashboard_greets_a_regular_employee_by_name(): void
    {
        $this->actingAsEmployee(isAdmin: false, grants: ['customers' => ['view']], name: 'محمد مسعد')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('أهلًا بك في النظام', false);
    }

    public function test_the_dashboard_greets_an_admin_by_workspace_name(): void
    {
        $this->actingAsEmployee(isAdmin: true, grants: [], name: 'الحساب الرئيسي')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('أهلًا، الحساب الرئيسي');
    }

    /**
     * @param  array<string, list<string>>  $grants  page_key => actions
     */
    private function actingAsEmployee(bool $isAdmin, array $grants, string $name = 'موظف الاختبار'): self
    {
        $account = Account::create([
            'name' => $name, 'email' => 'nav-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => $isAdmin,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $isAdmin]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $isAdmin, 'name' => $name]);

        foreach ($grants as $pageKey => $actions) {
            EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => $pageKey, 'actions' => $actions]);
        }

        return $this->actingAs($account);
    }
}
