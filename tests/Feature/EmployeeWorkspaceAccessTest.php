<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Role;
use App\Models\RolePagePermission;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * منح الوصول لمساحات عمل أخرى من صفحة تعديل الموظف: عزل الصلاحيات بين المساحات، حدود التفويض،
 * الإلغاء بلا حذف، واسترجاع CurrentWorkspace.
 */
class EmployeeWorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $a;   // المساحة الحالية (المصدر)
    private Workspace $b;   // مساحة هدف صالحة
    private Workspace $c;   // مساحة فرعية ثانية
    private Account $actor;
    private Account $targetAccount;
    private Employee $source;  // صف الموظف الهدف في A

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
        $this->source = $this->makeEmployee($this->a, $this->targetAccount, ['is_admin' => false, 'employee_code' => '321']);
    }

    private function makeWorkspace(string $name, string $type = 'sub', bool $active = true, bool $archived = false): Workspace
    {
        return Workspace::create([
            'name' => $name, 'slug' => 'ws-'.uniqid(), 'type' => $type, 'is_active' => $active,
            'archived_at' => $archived ? now() : null,
        ]);
    }

    private function makeAccount(string $prefix): Account
    {
        return Account::create(['name' => $prefix.' name', 'email' => $prefix.'-'.uniqid().'@example.test', 'password' => 'password123']);
    }

    private function makeEmployee(Workspace $ws, Account $account, array $attrs = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'workspace_id' => $ws->id,
            'account_id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'is_active' => true,
            'is_admin' => false,
        ], $attrs));
    }

    private function makeRole(Workspace $ws, string $name, array $grants = []): Role
    {
        $role = Role::unguarded(fn () => Role::create(['workspace_id' => $ws->id, 'name' => $name]));
        foreach ($grants as $pageKey => $actions) {
            RolePagePermission::unguarded(fn () => RolePagePermission::create([
                'workspace_id' => $ws->id, 'role_id' => $role->id, 'page_key' => $pageKey, 'actions' => $actions,
            ]));
        }

        return $role;
    }

    private function rowIn(Workspace $ws, Account $account): ?Employee
    {
        return Employee::withoutGlobalScopes()->where('workspace_id', $ws->id)->where('account_id', $account->id)->first();
    }

    private function linked(Workspace $ws, Account $account): bool
    {
        return DB::connection('central')->table('account_workspace')
            ->where('workspace_id', $ws->id)->where('account_id', $account->id)->exists();
    }

    /** يرسل نموذج تعديل الموظف المصدر كما يفعل المتصفح، مع مدخلات الوصول. */
    private function save(array $access, ?Account $as = null, array $extra = [])
    {
        return $this->actingAs($as ?? $this->actor)
            ->withSession(['current_workspace_id' => $this->a->id])
            ->put(route('employees.update', $this->source), array_merge([
                'name' => $this->source->name,
                'email' => $this->source->email,
                'is_active' => '1',
                'workspace_access' => $access,
            ], $extra));
    }

    public function test_grant_links_account_and_creates_row_with_target_workspace_role(): void
    {
        $role = $this->makeRole($this->b, 'محاسب ب', ['items' => ['view']]);

        $this->save([$this->b->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('employees.index'));

        $this->assertTrue($this->linked($this->b, $this->targetAccount));
        $this->assertFalse((bool) DB::connection('central')->table('account_workspace')
            ->where('workspace_id', $this->b->id)->where('account_id', $this->targetAccount->id)->value('is_owner'));

        $row = $this->rowIn($this->b, $this->targetAccount);
        $this->assertNotNull($row);
        $this->assertSame($role->id, $row->role_id);
        $this->assertFalse($row->is_admin);
        $this->assertTrue($row->is_active);
        $this->assertSame($this->source->password, $row->password, 'نفس هاش كلمة المرور بلا إعادة تشفير');
        $this->assertNull($row->employee_code, 'الرمز فريد عالميًا فلا يُنسخ');
        $this->assertEquals(0, (float) $row->base_salary, 'بيانات الراتب لا تُنسخ');

        // لم تُلمس المساحة C ولا A
        $this->assertFalse($this->linked($this->c, $this->targetAccount));
        $this->assertSame($this->a->id, CurrentWorkspace::id(), 'CurrentWorkspace لم يتغير');
    }

    public function test_full_admin_option_sets_is_admin_without_role(): void
    {
        $this->save([$this->b->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertSessionHasNoErrors();

        $row = $this->rowIn($this->b, $this->targetAccount);
        $this->assertTrue($row->is_admin);
        $this->assertNull($row->role_id);
    }

    public function test_permissions_are_isolated_per_workspace_after_grant(): void
    {
        $role = $this->makeRole($this->b, 'مخزون فقط', ['items' => ['view']]);
        $this->source->forceFill(['is_admin' => true])->save();

        $this->save([$this->b->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']])->assertSessionHasNoErrors();

        // مدير كامل في A → يفتح العملاء
        $this->actingAs($this->targetAccount)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('customers.index'))->assertOk();

        // دور محدود في B → العملاء ممنوع، المخزون مسموح
        $this->actingAs($this->targetAccount)->withSession(['current_workspace_id' => $this->b->id])
            ->get(route('customers.index'))->assertForbidden();
        $this->actingAs($this->targetAccount)->withSession(['current_workspace_id' => $this->b->id])
            ->get(route('items.index'))->assertOk();

        // يظهر في اختيار المساحات
        $this->actingAs($this->targetAccount)->get(route('workspaces.choose'))
            ->assertOk()->assertSee('فرع ب');
    }

    public function test_role_from_another_workspace_cannot_be_assigned(): void
    {
        $foreign = $this->makeRole($this->c, 'دور ج');
        $own = $this->makeRole($this->a, 'دور أ');

        foreach ([$foreign, $own] as $role) {
            $this->save([$this->b->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']])
                ->assertSessionHasErrors("workspace_access.{$this->b->id}.role");
        }

        $this->assertFalse($this->linked($this->b, $this->targetAccount));
        $this->assertNull($this->rowIn($this->b, $this->targetAccount));
    }

    public function test_revoke_detaches_and_deactivates_without_deleting_and_regrant_reactivates(): void
    {
        $role = $this->makeRole($this->b, 'دور ب', ['items' => ['view']]);
        $this->save([$this->b->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']]);
        $rowId = $this->rowIn($this->b, $this->targetAccount)->id;

        $this->save([$this->b->id => ['enabled' => '0']])->assertSessionHasNoErrors();

        $this->assertFalse($this->linked($this->b, $this->targetAccount));
        $row = $this->rowIn($this->b, $this->targetAccount);
        $this->assertSame($rowId, $row->id, 'الصف باقٍ');
        $this->assertFalse($row->is_active);
        $this->assertSame($role->id, $row->role_id, 'الدور لم يتغير');

        $this->save([$this->b->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']])->assertSessionHasNoErrors();

        $this->assertTrue($this->linked($this->b, $this->targetAccount));
        $again = $this->rowIn($this->b, $this->targetAccount);
        $this->assertSame($rowId, $again->id, 'يعاد استخدام نفس الصف');
        $this->assertTrue($again->is_active);
        $this->assertSame(1, Employee::withoutGlobalScopes()->where('workspace_id', $this->b->id)->where('account_id', $this->targetAccount->id)->count());
    }

    public function test_main_archived_inactive_and_current_workspaces_are_rejected(): void
    {
        $main = $this->makeWorkspace('إدارة-عامة-اختبار', 'main');
        $archived = $this->makeWorkspace('مؤرشف-اختبار', 'sub', false, true);
        $inactive = $this->makeWorkspace('معطلة', 'sub', false);
        foreach ([$main, $archived, $inactive] as $ws) {
            $ws->accounts()->attach($this->actor->id, ['is_owner' => true]);
        }

        foreach ([$main, $archived, $inactive, $this->a] as $ws) {
            $this->save([$ws->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])
                ->assertSessionHasErrors('workspace_access');
            $this->assertFalse($this->linked($ws, $this->targetAccount) && $ws->id !== $this->a->id, "غير مسموح: {$ws->name}");
        }

        $this->assertNull($this->rowIn($main, $this->targetAccount));
        $this->assertNull($this->rowIn($archived, $this->targetAccount));
    }

    public function test_actor_who_is_not_admin_of_target_cannot_grant_there(): void
    {
        $d = $this->makeWorkspace('فرع د');
        $d->accounts()->attach($this->actor->id, ['is_owner' => false]);
        $this->makeEmployee($d, $this->actor, ['is_admin' => false]);

        $this->save([$d->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertSessionHasErrors('workspace_access');
        $this->assertFalse($this->linked($d, $this->targetAccount));

        // غير مرتبط إطلاقًا بالمساحة
        $e = $this->makeWorkspace('فرع هـ');
        $this->save([$e->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertSessionHasErrors('workspace_access');
        $this->assertFalse($this->linked($e, $this->targetAccount));
    }

    public function test_owner_without_employee_row_in_target_can_grant(): void
    {
        $f = $this->makeWorkspace('فرع و');
        $f->accounts()->attach($this->actor->id, ['is_owner' => true]);

        $this->save([$f->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertSessionHasNoErrors();
        $this->assertTrue($this->linked($f, $this->targetAccount));
    }

    public function test_actor_not_admin_in_current_workspace_gets_403(): void
    {
        $this->actor->workspaces()->updateExistingPivot($this->a->id, ['is_owner' => false]);
        $this->rowIn($this->a, $this->actor)->forceFill(['is_admin' => false])->save();
        \App\Models\EmployeePagePermission::unguarded(fn () => \App\Models\EmployeePagePermission::create([
            'workspace_id' => $this->a->id, 'employee_id' => $this->rowIn($this->a, $this->actor)->id,
            'page_key' => 'employees', 'actions' => ['view', 'edit'],
        ]));

        $this->save([$this->b->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertForbidden();
        $this->assertFalse($this->linked($this->b, $this->targetAccount));

        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->getJson(route('employees.workspace-access.roles', $this->b))->assertForbidden();
    }

    public function test_email_conflict_in_target_rejects_everything_atomically(): void
    {
        $other = $this->makeAccount('other');
        $this->b->accounts()->attach($other->id, ['is_owner' => false]);
        $this->makeEmployee($this->b, $other, ['email' => $this->source->email]);

        $this->save(
            [$this->b->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']],
            extra: ['name' => 'اسم جديد لن يحفظ']
        )->assertSessionHasErrors("workspace_access.{$this->b->id}.role");

        $this->assertFalse($this->linked($this->b, $this->targetAccount));
        $this->assertNotSame('اسم جديد لن يحفظ', $this->source->fresh()->name, 'لا يُحفظ شيء عند فشل التحقق');
    }

    public function test_owner_of_target_workspace_is_locked(): void
    {
        $this->b->accounts()->updateExistingPivot($this->actor->id, ['is_owner' => true]);
        $this->b->accounts()->attach($this->targetAccount->id, ['is_owner' => true]);
        $row = $this->makeEmployee($this->b, $this->targetAccount, ['is_admin' => true]);

        $this->save([$this->b->id => ['enabled' => '0']])->assertSessionHasErrors("workspace_access.{$this->b->id}.role");

        $this->assertTrue($this->linked($this->b, $this->targetAccount));
        $this->assertTrue($row->fresh()->is_active);
    }

    public function test_cannot_remove_or_demote_the_last_active_admin_of_target(): void
    {
        // الفاعل مالك بلا صف موظف في B، والهدف هو المدير الوحيد هناك.
        $solo = $this->makeWorkspace('فرع منفرد');
        $solo->accounts()->attach($this->actor->id, ['is_owner' => true]);
        $solo->accounts()->attach($this->targetAccount->id, ['is_owner' => false]);
        $row = $this->makeEmployee($solo, $this->targetAccount, ['is_admin' => true]);
        $role = $this->makeRole($solo, 'دور');

        $this->save([$solo->id => ['enabled' => '0']])->assertSessionHasErrors("workspace_access.{$solo->id}.role");
        $this->save([$solo->id => ['enabled' => '1', 'role' => (string) $role->id, 'active' => '1']])
            ->assertSessionHasErrors("workspace_access.{$solo->id}.role");
        $this->save([$solo->id => ['enabled' => '1', 'role' => 'admin', 'active' => '0']])
            ->assertSessionHasErrors("workspace_access.{$solo->id}.role");

        $fresh = $row->fresh();
        $this->assertTrue($fresh->is_admin && $fresh->is_active);
        $this->assertTrue($this->linked($solo, $this->targetAccount));
    }

    public function test_edit_page_lists_only_valid_workspaces_and_shows_chips(): void
    {
        $main = $this->makeWorkspace('إدارة-عامة-اختبار', 'main');
        $archived = $this->makeWorkspace('مؤرشف-اختبار', 'sub', false, true);
        $main->accounts()->attach($this->actor->id, ['is_owner' => true]);
        $archived->accounts()->attach($this->actor->id, ['is_owner' => true]);
        $this->b->accounts()->attach($this->targetAccount->id, ['is_owner' => false]);

        $html = $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.edit', $this->source))->assertOk()->getContent();

        $this->assertStringContainsString('الوصول لمساحات عمل أخرى', $html);
        $this->assertStringContainsString('name="workspace_access['.$this->b->id.'][enabled]"', $html);
        $this->assertStringContainsString('name="workspace_access['.$this->c->id.'][enabled]"', $html);
        $this->assertStringNotContainsString('workspace_access['.$this->a->id.']', $html);
        $this->assertStringNotContainsString('workspace_access['.$main->id.']', $html);
        $this->assertStringNotContainsString('workspace_access['.$archived->id.']', $html);
        $this->assertStringContainsString('يصل أيضًا إلى', $html);

        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.index'))->assertOk()->assertSee('فرع ب');
    }

    public function test_section_is_hidden_when_editing_own_account_and_save_is_rejected(): void
    {
        $self = $this->rowIn($this->a, $this->actor);

        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->get(route('employees.edit', $self))->assertOk()->assertDontSee('الوصول لمساحات عمل أخرى');

        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->put(route('employees.update', $self), [
                'name' => $self->name, 'email' => $self->email, 'is_active' => '1',
                'workspace_access' => [$this->b->id => ['enabled' => '0']],
            ])->assertSessionHasErrors('workspace_access');
        $this->assertTrue($this->linked($this->b, $this->actor));
    }

    public function test_roles_endpoint_returns_target_workspace_roles_with_preview(): void
    {
        $this->makeRole($this->b, 'دور ب', ['items' => ['view', 'create']]);
        $this->makeRole($this->a, 'دور أ', ['customers' => ['view']]);

        $json = $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->getJson(route('employees.workspace-access.roles', $this->b))->assertOk()->json('roles');

        $this->assertCount(1, $json);
        $this->assertSame('دور ب', $json[0]['name']);
        $this->assertSame(1, $json[0]['pages_count']);
        $this->assertSame(['عرض', 'إضافة'], $json[0]['summary'][0]['pages'][0]['actions']);

        $main = $this->makeWorkspace('إدارة-عامة-اختبار', 'main');
        $main->accounts()->attach($this->actor->id, ['is_owner' => true]);
        $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->getJson(route('employees.workspace-access.roles', $main))->assertForbidden();
    }

    public function test_store_points_to_the_access_section_when_email_belongs_to_a_reachable_account(): void
    {
        $x = $this->makeWorkspace('فرع س');
        $x->accounts()->attach($this->actor->id, ['is_owner' => false]);
        $this->makeEmployee($x, $this->actor, ['is_admin' => true]);

        $existing = $this->makeAccount('exists');
        $x->accounts()->attach($existing->id, ['is_owner' => false]);
        $this->makeEmployee($x, $existing);

        $response = $this->actingAs($this->actor)->withSession(['current_workspace_id' => $this->a->id])
            ->post(route('employees.store'), [
                'name' => 'م', 'email' => $existing->email, 'password' => 'password123', 'password_confirmation' => 'password123',
            ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('الوصول لمساحات عمل أخرى', session('errors')->first('email'));
        $this->assertStringContainsString('فرع س', session('errors')->first('email'));
        $this->assertFalse($this->linked($this->a, $existing), 'لا ربط تلقائي');
    }

    public function test_hash_is_preserved_and_verifiable(): void
    {
        $this->source->forceFill(['password' => Hash::make('secret-pass-1')])->save();
        $this->save([$this->b->id => ['enabled' => '1', 'role' => 'admin', 'active' => '1']])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('secret-pass-1', $this->rowIn($this->b, $this->targetAccount)->password));
    }
}
