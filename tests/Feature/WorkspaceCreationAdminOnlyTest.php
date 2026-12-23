<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * إنشاء مساحة عمل جديدة حصري لمدير النظام: الموظف العادي لا يرى الرابط ولا النموذج،
 * والخادم يرفض الطلب المباشر.
 */
class WorkspaceCreationAdminOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_regular_employee_does_not_see_the_create_workspace_link(): void
    {
        $html = $this->actingAsMember(owner: false)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertFalse(str_contains($html, 'إنشاء مساحة عمل جديدة'), 'create-workspace link must be hidden');
    }

    public function test_an_owner_sees_the_create_workspace_link(): void
    {
        $html = $this->actingAsMember(owner: true)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertTrue(str_contains($html, 'إنشاء مساحة عمل جديدة'), 'owner must see the link');
    }

    public function test_a_regular_employee_cannot_create_a_workspace_directly(): void
    {
        $before = \App\Models\Workspace::count();

        $this->actingAsMember(owner: false)
            ->post(route('workspaces.store'), ['name' => 'مساحة غير مسموحة'])
            ->assertForbidden();

        $this->assertSame($before, \App\Models\Workspace::count());
    }

    public function test_the_choose_page_hides_the_create_form_for_a_regular_employee(): void
    {
        $html = $this->actingAsMember(owner: false)
            ->get(route('workspaces.choose'))
            ->assertOk()
            ->getContent();

        $this->assertFalse(str_contains($html, 'action="'.route('workspaces.store').'"'), 'create form must be hidden');
    }

    public function test_a_brand_new_account_can_still_create_its_first_workspace(): void
    {
        $account = Account::create([
            'name' => 'مالك جديد', 'email' => 'first-'.str()->uuid().'@example.test', 'password' => 'password',
        ]);

        $this->assertTrue($account->canCreateWorkspaces());
    }

    private function actingAsMember(bool $owner): self
    {
        $account = Account::create([
            'name' => 'عضو', 'email' => 'ws-'.str()->uuid().'@example.test', 'password' => 'password',
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $owner]);
        $employee = Employee::factory()->create(['account_id' => $account->id, 'is_admin' => $owner]);
        EmployeePagePermission::create(['employee_id' => $employee->id, 'page_key' => 'customers', 'actions' => ['view']]);

        return $this->actingAs($account);
    }
}
