<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\PayrollRunLine;
use App\Models\Role;
use App\Models\Workspace;
use App\Services\PayrollRunService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * الراتب مستقل لكل مساحة: يُضبط من قسم «الوصول لمساحات عمل أخرى» بصفحة تعديل الموظف ويُحفظ بصفه في
 * تلك المساحة، فيقرؤه مسيّر رواتبها. العمولة خارج هذا القسم (تُضبط داخل المساحة).
 */
class EmployeeWorkspacePayrollTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $a;
    private Workspace $b;
    private Workspace $c;
    private Account $actor;
    private Account $targetAccount;
    private Employee $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = CurrentWorkspace::get();
        $this->b = $this->makeWorkspace('فرع ب');
        $this->c = $this->makeWorkspace('فرع ج');

        $this->actor = $this->makeAccount('actor');
        foreach ([$this->a, $this->b, $this->c] as $ws) {
            $ws->accounts()->attach($this->actor->id, ['is_owner' => false]);
            $this->makeEmployee($ws, $this->actor, ['is_admin' => true]);
        }

        $this->targetAccount = $this->makeAccount('target');
        $this->a->accounts()->attach($this->targetAccount->id, ['is_owner' => false]);
        $this->source = $this->makeEmployee($this->a, $this->targetAccount, [
            'employee_code' => '321', 'base_salary' => 5000, 'housing_allowance' => 800,
        ]);
    }

    private function makeWorkspace(string $name): Workspace
    {
        return Workspace::create(['name' => $name, 'slug' => 'ws-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
    }

    private function makeAccount(string $prefix): Account
    {
        return Account::create(['name' => $prefix.' name', 'email' => $prefix.'-'.uniqid().'@example.test', 'password' => 'password123']);
    }

    private function makeEmployee(Workspace $ws, Account $account, array $attrs = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'workspace_id' => $ws->id, 'account_id' => $account->id, 'name' => $account->name,
            'email' => $account->email, 'is_active' => true, 'is_admin' => false,
        ], $attrs));
    }

    private function rowIn(Workspace $ws): ?Employee
    {
        return Employee::withoutGlobalScopes()->where('workspace_id', $ws->id)->where('account_id', $this->targetAccount->id)->first();
    }

    private function linked(Workspace $ws): bool
    {
        return DB::connection('central')->table('account_workspace')
            ->where('workspace_id', $ws->id)->where('account_id', $this->targetAccount->id)->exists();
    }

    private function adminRole(array $payroll = [], array $extra = []): array
    {
        return array_merge(['enabled' => '1', 'role' => 'admin', 'active' => '1'], $payroll === [] ? [] : ['payroll' => $payroll], $extra);
    }

    private function save(array $access, array $extra = [])
    {
        return $this->actingAs($this->actor)
            ->withSession(['current_workspace_id' => $this->a->id])
            ->put(route('employees.update', $this->source), array_merge([
                'name' => $this->source->name,
                'email' => $this->source->email,
                'is_active' => '1',
                // نموذج الموظف الأصلي يرسل حقول راتبه دائمًا (المتصفح)، وغيابها يصفّرها.
                'base_salary' => '5000', 'housing_allowance' => '800',
                'workspace_access' => $access,
            ], $extra));
    }

    public function test_grant_saves_an_independent_salary_per_workspace_and_leaves_the_source_alone(): void
    {
        $this->save([
            $this->b->id => $this->adminRole([
                'base_salary' => '1500', 'housing_allowance' => '300', 'transport_allowance' => '100.5', 'meal_allowance' => '0', 'phone_allowance' => '50',
                'gosi_enabled' => '1', 'gosi_employee_percent' => '9.75', 'gosi_company_percent' => '11.75',
                'medical_insurance_enabled' => '1', 'medical_insurance_monthly_cost' => '200',
            ]),
            $this->c->id => $this->adminRole(['base_salary' => '2200', 'gosi_enabled' => '0', 'medical_insurance_enabled' => '0']),
        ])->assertSessionHasNoErrors();

        $b = $this->rowIn($this->b);
        $this->assertEquals(1500, (float) $b->base_salary);
        $this->assertEquals(300, (float) $b->housing_allowance);
        $this->assertEquals(100.5, (float) $b->transport_allowance);
        $this->assertEquals(50, (float) $b->phone_allowance);
        $this->assertTrue($b->gosi_enabled);
        $this->assertEquals(9.75, (float) $b->gosi_employee_percent);
        $this->assertEquals(11.75, (float) $b->gosi_company_percent);
        $this->assertTrue($b->medical_insurance_enabled);
        $this->assertEquals(200, (float) $b->medical_insurance_monthly_cost);

        $c = $this->rowIn($this->c);
        $this->assertEquals(2200, (float) $c->base_salary);
        $this->assertFalse($c->gosi_enabled);

        $source = $this->source->fresh();
        $this->assertEquals(5000, (float) $source->base_salary, 'راتب المساحة الأصلية لا يتأثر');
        $this->assertEquals(800, (float) $source->housing_allowance);
    }

    public function test_salary_only_change_on_an_already_linked_workspace_is_saved(): void
    {
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500'])])->assertSessionHasNoErrors();
        $this->assertEquals(1500, (float) $this->rowIn($this->b)->base_salary);

        // نفس الدور والنشاط، الراتب وحده تغيّر.
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1800'])])->assertSessionHasNoErrors();
        $this->assertEquals(1800, (float) $this->rowIn($this->b)->base_salary);
    }

    public function test_omitting_payroll_leaves_the_existing_salary_untouched(): void
    {
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500', 'housing_allowance' => '300'])])->assertSessionHasNoErrors();

        // حفظ لاحق بلا مفتاح payroll (مثلًا تغيير نشاط فقط) لا يمس الراتب.
        $this->save([$this->b->id => $this->adminRole([], ['active' => '0'])])->assertSessionHasNoErrors();

        $row = $this->rowIn($this->b);
        $this->assertFalse($row->is_active);
        $this->assertEquals(1500, (float) $row->base_salary);
        $this->assertEquals(300, (float) $row->housing_allowance);
    }

    public function test_grant_without_payroll_keeps_default_zero_salary(): void
    {
        $this->save([$this->b->id => $this->adminRole()])->assertSessionHasNoErrors();

        $this->assertEquals(0, (float) $this->rowIn($this->b)->base_salary);
    }

    public function test_turning_off_gosi_and_medical_clears_their_values(): void
    {
        $this->save([$this->b->id => $this->adminRole([
            'gosi_enabled' => '1', 'gosi_employee_percent' => '9', 'gosi_company_percent' => '12',
            'medical_insurance_enabled' => '1', 'medical_insurance_monthly_cost' => '150',
        ])])->assertSessionHasNoErrors();

        $this->save([$this->b->id => $this->adminRole([
            'gosi_enabled' => '0', 'gosi_employee_percent' => '9', 'gosi_company_percent' => '12',
            'medical_insurance_enabled' => '0', 'medical_insurance_monthly_cost' => '150',
        ])])->assertSessionHasNoErrors();

        $row = $this->rowIn($this->b);
        $this->assertFalse($row->gosi_enabled);
        $this->assertNull($row->gosi_employee_percent);
        $this->assertNull($row->gosi_company_percent);
        $this->assertFalse($row->medical_insurance_enabled);
        $this->assertNull($row->medical_insurance_monthly_cost);
    }

    public function test_invalid_salary_rejects_everything_atomically_with_the_field_error(): void
    {
        $this->save([
            $this->b->id => $this->adminRole(['base_salary' => '-5']),
            $this->c->id => $this->adminRole(['base_salary' => '2000']),
        ], ['name' => 'اسم جديد'])
            ->assertSessionHasErrors(['workspace_access.'.$this->b->id.'.payroll.base_salary']);

        $this->assertFalse($this->linked($this->b));
        $this->assertFalse($this->linked($this->c), 'فشل مساحة واحدة يوقف كل الحفظ');
        $this->assertNull($this->rowIn($this->b));
        $this->assertNull($this->rowIn($this->c));
        $this->assertNotSame('اسم جديد', $this->source->fresh()->name);
    }

    public function test_percent_above_100_is_rejected(): void
    {
        $this->save([$this->b->id => $this->adminRole(['gosi_enabled' => '1', 'gosi_employee_percent' => '150', 'gosi_company_percent' => '10'])])
            ->assertSessionHasErrors(['workspace_access.'.$this->b->id.'.payroll.gosi_employee_percent']);

        $this->assertNull($this->rowIn($this->b));
    }

    public function test_payroll_of_a_disabled_workspace_is_ignored_and_revoke_keeps_the_salary(): void
    {
        // مساحة لم يُفعَّل وصوله لها: لا ربط ولا صف ولو أُرسل راتب.
        $this->save([$this->b->id => ['enabled' => '0', 'payroll' => ['base_salary' => '999']]])->assertSessionHasNoErrors();
        $this->assertNull($this->rowIn($this->b));

        // تفعيل براتب ثم إلغاء الوصول: الصف يتعطل لكن راتبه يبقى محفوظًا.
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500'])])->assertSessionHasNoErrors();
        $this->save([$this->b->id => ['enabled' => '0']])->assertSessionHasNoErrors();

        $row = $this->rowIn($this->b);
        $this->assertFalse($row->is_active);
        $this->assertEquals(1500, (float) $row->base_salary);
    }

    public function test_actor_who_cannot_grant_in_the_workspace_cannot_set_its_salary(): void
    {
        Employee::withoutGlobalScopes()->where('workspace_id', $this->b->id)->where('account_id', $this->actor->id)->update(['is_admin' => false]);

        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500'])])
            ->assertSessionHasErrors('workspace_access');

        $this->assertNull($this->rowIn($this->b));
    }

    public function test_payroll_run_of_each_workspace_uses_that_workspaces_own_salary(): void
    {
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500', 'housing_allowance' => '300'])])->assertSessionHasNoErrors();
        $bRow = $this->rowIn($this->b);

        CurrentWorkspace::set($this->b);
        $runB = app(PayrollRunService::class)->generate('2026-12-01', '2026-12-31');
        $lineB = PayrollRunLine::withoutGlobalScopes()->where('payroll_run_id', $runB->id)->where('employee_id', $bRow->id)->first();
        $this->assertNotNull($lineB);
        $this->assertEquals(1500, (float) $lineB->base_salary);
        $this->assertEquals(1800, (float) $lineB->gross_amount);

        CurrentWorkspace::set($this->a);
        $runA = app(PayrollRunService::class)->generate('2026-12-01', '2026-12-31');
        $lineA = PayrollRunLine::withoutGlobalScopes()->where('payroll_run_id', $runA->id)->where('employee_id', $this->source->id)->first();
        $this->assertNotNull($lineA);
        $this->assertEquals(5000, (float) $lineA->base_salary);
        $this->assertEquals(5800, (float) $lineA->gross_amount);
    }

    public function test_edit_page_prefills_each_workspaces_current_salary(): void
    {
        $role = Role::unguarded(fn () => Role::create(['workspace_id' => $this->c->id, 'name' => 'دور ج']));
        $this->save([$this->b->id => $this->adminRole(['base_salary' => '1500', 'gosi_enabled' => '1', 'gosi_employee_percent' => '9.75', 'gosi_company_percent' => '11.75'])])
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.edit', $this->source))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="workspace_access\['.$this->b->id.'\]\[payroll\]\[base_salary\]"[^>]*value="1500"/', $html);
        $this->assertMatchesRegularExpression('/name="workspace_access\['.$this->b->id.'\]\[payroll\]\[gosi_employee_percent\]"[^>]*value="9.75"/', $html);
        // مساحة لم يُمنح وصولها: حقول الراتب بقيمتها الافتراضية صفر.
        $this->assertMatchesRegularExpression('/name="workspace_access\['.$this->c->id.'\]\[payroll\]\[base_salary\]"[^>]*value="0"/', $html);
        $this->assertStringContainsString('أما العمولة فتُضبط من داخل المساحة نفسها', $html);
        $this->assertNotNull($role);
    }
}
