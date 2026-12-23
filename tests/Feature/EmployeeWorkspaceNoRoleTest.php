<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PayrollRunLine;
use App\Models\Workspace;
use App\Services\PayrollRunService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * «بدون دور» عند إضافة موظف لمساحة أخرى: يُضاف للرواتب فقط — صف نشط بلا دور ولا صلاحيات ولا ربط
 * بالمساحة (فلا يدخلها)، فيظهر بقائمة موظفيها وبمسيّر رواتبها.
 */
class EmployeeWorkspaceNoRoleTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $a;
    private Workspace $b;
    private Account $actor;
    private Account $targetAccount;
    private Employee $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = CurrentWorkspace::get();
        $this->b = Workspace::create(['name' => 'فرع ب', 'slug' => 'ws-'.uniqid(), 'type' => 'sub', 'is_active' => true]);

        $this->actor = Account::create(['name' => 'actor', 'email' => 'actor-'.uniqid().'@example.test', 'password' => 'password123']);
        foreach ([$this->a, $this->b] as $ws) {
            $ws->accounts()->attach($this->actor->id, ['is_owner' => false]);
            Employee::factory()->create([
                'workspace_id' => $ws->id, 'account_id' => $this->actor->id, 'name' => 'actor', 'email' => $this->actor->email,
                'is_active' => true, 'is_admin' => true,
            ]);
        }

        $this->targetAccount = Account::create(['name' => 'target', 'email' => 'target-'.uniqid().'@example.test', 'password' => 'password123']);
        $this->a->accounts()->attach($this->targetAccount->id, ['is_owner' => false]);
        $this->source = Employee::factory()->create([
            'workspace_id' => $this->a->id, 'account_id' => $this->targetAccount->id, 'name' => 'target', 'email' => $this->targetAccount->email,
            'employee_code' => '321', 'base_salary' => 5000, 'is_active' => true, 'is_admin' => false,
        ]);
    }

    private function rowInB(): ?Employee
    {
        return Employee::withoutGlobalScopes()->where('workspace_id', $this->b->id)->where('account_id', $this->targetAccount->id)->first();
    }

    private function linkedToB(): bool
    {
        return DB::connection('central')->table('account_workspace')
            ->where('workspace_id', $this->b->id)->where('account_id', $this->targetAccount->id)->exists();
    }

    private function save(array $entry)
    {
        return $this->actingAs($this->actor)
            ->withSession(['current_workspace_id' => $this->a->id])
            ->put(route('employees.update', $this->source), [
                'name' => $this->source->name, 'email' => $this->source->email, 'is_active' => '1', 'base_salary' => '5000',
                'workspace_access' => [$this->b->id => $entry],
            ]);
    }

    private function noRole(array $payroll = ['base_salary' => '1500'], array $extra = []): array
    {
        return array_merge(['enabled' => '1', 'role' => 'none', 'active' => '1', 'payroll' => $payroll], $extra);
    }

    public function test_no_role_adds_an_active_row_without_role_permissions_or_workspace_link(): void
    {
        $this->save($this->noRole())->assertSessionHasNoErrors();

        $row = $this->rowInB();
        $this->assertNotNull($row);
        $this->assertNull($row->role_id);
        $this->assertFalse($row->is_admin);
        $this->assertTrue($row->is_active);
        $this->assertEquals(1500, (float) $row->base_salary);
        $this->assertFalse($this->linkedToB(), 'بلا ربط بالمساحة فلا يدخلها');
        $this->assertEquals(5000, (float) $this->source->fresh()->base_salary);
    }

    public function test_a_role_less_employee_cannot_enter_the_workspace(): void
    {
        $this->save($this->noRole())->assertSessionHasNoErrors();

        $this->actingAs($this->targetAccount)
            ->withSession(['current_workspace_id' => $this->b->id])
            ->get(route('employees.index'))
            ->assertRedirect(route('workspaces.choose'));
    }

    public function test_the_role_less_employee_appears_in_the_workspace_payroll_run_with_its_salary(): void
    {
        $this->save($this->noRole(['base_salary' => '1500', 'housing_allowance' => '300']))->assertSessionHasNoErrors();
        $row = $this->rowInB();

        CurrentWorkspace::set($this->b);
        $this->assertTrue(Employee::where('account_id', $this->targetAccount->id)->exists(), 'يظهر بقائمة موظفي المساحة');

        $run = app(PayrollRunService::class)->generate('2026-12-01', '2026-12-31');
        $line = PayrollRunLine::withoutGlobalScopes()->where('payroll_run_id', $run->id)->where('employee_id', $row->id)->first();
        $this->assertNotNull($line);
        $this->assertEquals(1500, (float) $line->base_salary);
        $this->assertEquals(1800, (float) $line->gross_amount);
    }

    public function test_edit_page_shows_the_option_selected_and_the_chip_marks_payroll_only(): void
    {
        $this->save($this->noRole())->assertSessionHasNoErrors();

        $html = $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.edit', $this->source))->assertOk()->getContent();
        $this->assertStringContainsString('<option value="none" selected>', $html);
        $this->assertStringContainsString('في المساحة للرواتب فقط', $html);

        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.index'))->assertOk()->assertSee('فرع ب — رواتب');
    }

    public function test_switching_between_a_role_and_no_role_adds_and_removes_the_workspace_link(): void
    {
        $this->save(['enabled' => '1', 'role' => 'admin', 'active' => '1', 'payroll' => ['base_salary' => '1500']])->assertSessionHasNoErrors();
        $this->assertTrue($this->linkedToB());
        $this->assertTrue($this->rowInB()->is_admin);

        // من مدير كامل إلى بدون دور: يُفصل الربط ويُجرَّد من الدور، والصف والراتب يبقيان.
        $this->save($this->noRole(['base_salary' => '1500']))->assertSessionHasNoErrors();
        $row = $this->rowInB();
        $this->assertFalse($this->linkedToB());
        $this->assertFalse($row->is_admin);
        $this->assertNull($row->role_id);
        $this->assertTrue($row->is_active);
        $this->assertEquals(1500, (float) $row->base_salary);

        // ومن بدون دور إلى مدير كامل: يُنشأ الربط.
        $this->save(['enabled' => '1', 'role' => 'admin', 'active' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($this->linkedToB());
        $this->assertTrue($this->rowInB()->is_admin);
    }

    public function test_saving_the_same_no_role_state_twice_changes_nothing(): void
    {
        $this->save($this->noRole())->assertSessionHasNoErrors();
        $id = $this->rowInB()->id;
        // نرجع تاريخ التحديث لقيمة قديمة: أي كتابة جديدة بالصف ستغيّره فيُكشف.
        DB::table('employees')->where('id', $id)->update(['updated_at' => '2020-01-01 00:00:00']);

        $this->save($this->noRole())->assertSessionHasNoErrors();

        $this->assertSame('2020-01-01 00:00:00', (string) DB::table('employees')->where('id', $id)->value('updated_at'));
        $this->assertSame(1, Employee::withoutGlobalScopes()->where('workspace_id', $this->b->id)->where('account_id', $this->targetAccount->id)->count());
    }

    public function test_salary_only_change_for_a_payroll_only_employee_is_saved(): void
    {
        $this->save($this->noRole(['base_salary' => '1500']))->assertSessionHasNoErrors();
        $this->save($this->noRole(['base_salary' => '1750']))->assertSessionHasNoErrors();

        $this->assertEquals(1750, (float) $this->rowInB()->base_salary);
    }

    public function test_turning_the_workspace_off_deactivates_the_payroll_only_row(): void
    {
        $this->save($this->noRole())->assertSessionHasNoErrors();
        $this->save(['enabled' => '0'])->assertSessionHasNoErrors();

        $row = $this->rowInB();
        $this->assertFalse($row->is_active);
        $this->assertFalse($this->linkedToB());
        $this->assertEquals(1500, (float) $row->base_salary);
    }

    public function test_active_is_forced_on_for_no_role_even_if_the_flag_is_sent_off(): void
    {
        $this->save($this->noRole(['base_salary' => '900'], ['active' => '0']))->assertSessionHasNoErrors();

        $this->assertTrue($this->rowInB()->is_active);
    }

    public function test_an_empty_role_is_still_rejected_and_names_the_no_role_option(): void
    {
        $this->save(['enabled' => '1', 'role' => '', 'active' => '1'])
            ->assertSessionHasErrors('workspace_access.'.$this->b->id.'.role');

        $this->assertNull($this->rowInB());
    }

    public function test_demoting_the_last_active_admin_to_no_role_is_blocked(): void
    {
        // المستهدف مدير كامل وحيد نشط في ب (نعطّل مدير الفاعل هناك).
        $this->save(['enabled' => '1', 'role' => 'admin', 'active' => '1'])->assertSessionHasNoErrors();
        Employee::withoutGlobalScopes()->where('workspace_id', $this->b->id)->where('account_id', $this->actor->id)->update(['is_active' => false]);
        $this->b->accounts()->detach($this->actor->id);
        $this->b->accounts()->attach($this->actor->id, ['is_owner' => true]);   // الفاعل مالك فيجوز له المنح

        $this->save($this->noRole())->assertSessionHasErrors('workspace_access.'.$this->b->id.'.role');

        $this->assertTrue($this->rowInB()->is_admin);
        $this->assertTrue($this->linkedToB());
    }
}
