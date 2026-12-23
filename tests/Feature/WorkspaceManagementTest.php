<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Workspace;
use App\Services\WorkspaceChartCloneService;
use App\Services\WorkspacePurgeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkspaceManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['sqlite', 'central'];

    public function test_owner_can_rename_workspace(): void
    {
        [$account, $workspace] = $this->accountWithOwnedWorkspace('الفرع القديم');

        $this->actingAs($account)
            ->patch(route('workspaces.update', $workspace), ['workspace_name' => 'الفرع الجديد'])
            ->assertRedirect();

        $this->assertSame('الفرع الجديد', $workspace->fresh()->name);
    }

    public function test_rename_errors_do_not_leak_into_create_form(): void
    {
        [$account, $workspace] = $this->accountWithOwnedWorkspace('الفرع القديم');

        $this->actingAs($account)
            ->from(route('workspaces.choose'))
            ->patch(route('workspaces.update', $workspace), ['workspace_name' => '', 'rename_workspace_id' => $workspace->id])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHasErrorsIn('rename', 'workspace_name')
            ->assertSessionDoesntHaveErrors('name');

        $this->assertSame('الفرع القديم', $workspace->fresh()->name);
    }

    public function test_archived_workspace_cannot_be_renamed(): void
    {
        [$account, $workspace] = $this->accountWithOwnedWorkspace('الفرع القديم');
        $workspace->update(['is_active' => false, 'archived_at' => now()]);

        $this->actingAs($account)
            ->patch(route('workspaces.update', $workspace), ['workspace_name' => 'اسم جديد'])
            ->assertForbidden();

        $this->assertSame('الفرع القديم', $workspace->fresh()->name);
    }

    public function test_a_third_workspace_can_be_created_without_any_limit(): void
    {
        $this->prepareEmployeesTable();

        [$account, $first] = $this->accountWithOwnedWorkspace('الفرع الأول');
        $second = Workspace::create(['name' => 'الفرع الثاني', 'slug' => 'second-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $second->accounts()->attach($account->id, ['is_owner' => true]);

        $this->actingAs($account)
            ->get(route('workspaces.choose'))
            ->assertOk()
            ->assertDontSee('0580891057')
            ->assertDontSee('وصلت للحد المسموح');

        $cloner = $this->mock(WorkspaceChartCloneService::class);
        $cloner->shouldReceive('clone')->once()->andReturn(0);

        $this->actingAs($account)
            ->post(route('workspaces.store'), [
                'name' => 'الفرع الثالث',
                'chart_setup' => 'clone',
                'source_workspace_id' => $first->id,
            ])
            ->assertRedirect();

        $this->assertSame(3, $account->workspaces()->where('workspaces.type', 'sub')->count());
    }

    public function test_active_branch_limit_blocks_creating_a_sixth_active_branch(): void
    {
        config(['workspaces.max_active_branches' => 5]);
        $this->prepareEmployeesTable();

        [$account, $first] = $this->accountWithOwnedWorkspace('الفرع 1');

        foreach (range(2, 5) as $number) {
            $workspace = Workspace::create([
                'name' => 'الفرع '.$number,
                'slug' => 'branch-'.$number.'-'.uniqid(),
                'type' => 'sub',
                'is_active' => true,
            ]);
            $workspace->accounts()->attach($account->id, ['is_owner' => true]);
        }

        $this->actingAs($account)
            ->from(route('workspaces.choose'))
            ->post(route('workspaces.store'), [
                'name' => 'الفرع 6',
                'chart_setup' => 'clone',
                'source_workspace_id' => $first->id,
            ])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHasErrors([
                'workspace' => 'لقد تجاوزت الحد المسموح تواصل مع فريق التطوير',
            ]);

        $this->assertSame(
            5,
            $account->workspaces()
                ->where('workspaces.type', 'sub')
                ->where('workspaces.is_active', true)
                ->count()
        );
    }

    public function test_new_workspace_can_clone_chart_during_creation(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('الفرع الأساسي');
        $source->accounts()->updateExistingPivot($account->id, ['is_owner' => false]);
        $this->prepareEmployeesTable();

        $this->actingAs($account)
            ->get(route('workspaces.choose'))
            ->assertOk()
            ->assertSee('كيف تريد إعداد شجرة الحسابات؟')
            ->assertSee('استنساخ الشجرة ثم إنشاء المساحة')
            ->assertSee('إنشاء بالشجرة الافتراضية');

        $this->actingAs($account)
            ->post(route('workspaces.store'), ['name' => 'محاولة تجاوز السؤال'])
            ->assertSessionHasErrors('chart_setup');

        $this->assertSame(1, $account->workspaces()->count());

        $cloner = $this->mock(WorkspaceChartCloneService::class);
        $cloner->shouldReceive('clone')
            ->once()
            ->withArgs(fn (Workspace $actualSource, Workspace $target) => $actualSource->is($source)
                && $target->name === 'الفرع الجديد')
            ->andReturn(205);

        $this->actingAs($account)
            ->post(route('workspaces.store'), [
                'name' => 'الفرع الجديد',
                'chart_setup' => 'clone',
                'source_workspace_id' => $source->id,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'واستنساخ شجرة الحسابات'));

        $this->assertSame(2, $account->workspaces()->count());
        $this->assertNotNull($account->workspaces()->where('workspaces.name', 'الفرع الجديد')->first());
    }

    public function test_owner_can_archive_workspace_after_typing_its_exact_name(): void
    {
        [$account, $workspace] = $this->accountWithOwnedWorkspace('مساحة للحذف');

        $this->actingAs($account)
            ->withSession(['current_workspace_id' => $workspace->id])
            ->delete(route('workspaces.destroy', $workspace), ['confirmation' => 'مساحة للحذف'])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionMissing('current_workspace_id');

        $workspace->refresh();

        $this->assertFalse($workspace->is_active);
        $this->assertNotNull($workspace->archived_at);
        $this->assertTrue($workspace->purge_after->between(now()->addDays(89), now()->addDays(91)));

        $this->actingAs($account)
            ->get(route('workspaces.choose'))
            ->assertOk()
            ->assertDontSee('مساحة للحذف');
    }

    public function test_workspace_is_not_archived_when_confirmation_name_does_not_match(): void
    {
        [$account, $workspace] = $this->accountWithOwnedWorkspace('المساحة الصحيحة');

        $this->actingAs($account)
            ->from(route('workspaces.choose'))
            ->delete(route('workspaces.destroy', $workspace), ['confirmation' => 'اسم مختلف'])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHasErrors('confirmation');

        $this->assertTrue($workspace->fresh()->is_active);
    }

    public function test_non_owner_cannot_archive_workspace(): void
    {
        [, $workspace] = $this->accountWithOwnedWorkspace('مساحة محمية');
        $otherAccount = Account::create([
            'name' => 'عضو عادي',
            'email' => uniqid().'@example.test',
            'password' => 'password',
        ]);
        $workspace->accounts()->attach($otherAccount->id, ['is_owner' => false]);

        $this->actingAs($otherAccount)
            ->delete(route('workspaces.destroy', $workspace), ['confirmation' => 'مساحة محمية'])
            ->assertForbidden();

        $this->assertTrue($workspace->fresh()->is_active);
    }

    public function test_owner_can_clone_chart_into_another_empty_owned_workspace(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $target->accounts()->attach($account->id, ['is_owner' => true]);
        $source->accounts()->updateExistingPivot($account->id, ['is_owner' => false]);
        $this->prepareChartCloneTables($source->id, $target->id);

        $sourceRootId = $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        $this->insertAccount($source->id, '11', 'الأصول المتداولة', $sourceRootId, true, 2);
        $customerAccountId = $this->insertAccount($source->id, '12030001', 'حساب عميل فردي', $sourceRootId, false, 2);
        DB::table('customers')->insert([
            'workspace_id' => $source->id,
            'accounting_account_id' => $customerAccountId,
        ]);
        $this->insertAccount($target->id, '9', 'حساب قديم', null, false, 1);

        $this->actingAs($account)
            ->get(route('workspaces.choose'))
            ->assertOk()
            ->assertSee(route('workspaces.clone-chart', $source));

        $this->actingAs($account)
            ->post(route('workspaces.clone-chart', $source), [
                'target_workspace_id' => $target->id,
                'confirmation' => 'الهدف',
            ])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHas('status');

        $targetRoot = DB::table('accounting_accounts')
            ->where('workspace_id', $target->id)
            ->where('code', '1')
            ->first();
        $targetChild = DB::table('accounting_accounts')
            ->where('workspace_id', $target->id)
            ->where('code', '11')
            ->first();

        $this->assertNotNull($targetRoot);
        $this->assertNotNull($targetChild);
        $this->assertSame($targetRoot->id, $targetChild->parent_id);
        $this->assertDatabaseMissing('accounting_accounts', ['workspace_id' => $target->id, 'code' => '9']);
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '12030001']);
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $source->id, 'code' => '1']);
    }

    public function test_full_chart_clone_keeps_party_accounts_and_inconsistent_levels(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $target->accounts()->attach($account->id, ['is_owner' => true]);
        $source->accounts()->updateExistingPivot($account->id, ['is_owner' => false]);
        $this->prepareChartCloneTables($source->id, $target->id);

        $rootId = $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        // level الابن أقل من أبيه عمدًا — كان يسقط بصمت عند الترتيب بالمستوى فقط.
        $groupId = $this->insertAccount($source->id, '11', 'مجموعة', $rootId, true, 5);
        $this->insertAccount($source->id, '11010001', 'حساب تحت مجموعة', $groupId, false, 2);
        $customerAccountId = $this->insertAccount($source->id, '12030001', 'حساب عميل فردي', $rootId, false, 2);
        DB::table('customers')->insert(['workspace_id' => $source->id, 'accounting_account_id' => $customerAccountId]);

        $this->actingAs($account)
            ->post(route('workspaces.clone-chart', $source), [
                'target_workspace_id' => $target->id,
                'confirmation' => 'الهدف',
            ])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHas('status');

        $this->assertSame(4, DB::table('accounting_accounts')->where('workspace_id', $target->id)->count());

        $targetGroup = DB::table('accounting_accounts')->where('workspace_id', $target->id)->where('code', '11')->first();
        $targetLeaf = DB::table('accounting_accounts')->where('workspace_id', $target->id)->where('code', '11010001')->first();
        $this->assertSame($targetGroup->id, $targetLeaf->parent_id);
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '12030001', 'name_ar' => 'حساب عميل فردي']);
    }

    public function test_sync_chart_preview_lists_missing_accounts_without_writing(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $this->prepareChartCloneTables($source->id, $target->id);

        $sRoot = $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        $this->insertAccount($source->id, '1001', 'حساب جديد', $sRoot, false, 2);
        $partyId = $this->insertAccount($source->id, '1002', 'عميل', $sRoot, false, 2);
        DB::table('customers')->insert(['workspace_id' => $source->id, 'accounting_account_id' => $partyId]);
        $this->insertAccount($target->id, '1', 'الأصول', null, true, 1);

        $this->artisan('workspaces:sync-chart', ['source' => $source->id, 'target' => $target->id])
            ->expectsOutputToContain('معاينة فقط')
            ->assertSuccessful();

        $this->assertDatabaseMissing('accounting_accounts', ['workspace_id' => $target->id, 'code' => '1001']);
        $this->assertDatabaseMissing('accounting_accounts', ['workspace_id' => $target->id, 'code' => '1002']);
    }

    public function test_sync_chart_execute_adds_missing_and_aligns_sort_order_only(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $this->prepareChartCloneTables($source->id, $target->id);

        $backup = $this->mock(\App\Services\DatabaseBackupService::class);
        $backup->shouldReceive('isMysql')->andReturn(true);
        $backup->shouldReceive('create')->once()->andReturn('backup_test.zip');

        $sRoot = $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        $sGroup = $this->insertAccount($source->id, '10', 'مجموعة', $sRoot, true, 2);
        $this->insertAccount($source->id, '1001', 'حساب جديد', $sGroup, false, 3);
        DB::table('accounting_accounts')->where('id', $sGroup)->update(['sort_order' => 40]);

        $tRoot = $this->insertAccount($target->id, '1', 'الأصول', null, true, 1);
        $tGroup = $this->insertAccount($target->id, '10', 'اسم مختلف', $tRoot, true, 2);
        $tOwn = $this->insertAccount($target->id, '1999', 'حساب خاص بالهدف', $tGroup, false, 3);

        $this->artisan('workspaces:sync-chart', [
            'source' => $source->id, 'target' => $target->id, '--execute' => true, '--confirmation' => 'الهدف',
        ])->assertSuccessful();

        $added = DB::table('accounting_accounts')->where('workspace_id', $target->id)->where('code', '1001')->first();
        $this->assertNotNull($added);
        $this->assertSame($tGroup, $added->parent_id);

        $group = DB::table('accounting_accounts')->where('id', $tGroup)->first();
        $this->assertSame(40, (int) $group->sort_order);
        $this->assertSame('اسم مختلف', $group->name_ar);
        $this->assertSame($tRoot, $group->parent_id);
        $this->assertDatabaseHas('accounting_accounts', ['id' => $tOwn, 'code' => '1999']);
        $this->assertSame(4, DB::table('accounting_accounts')->where('workspace_id', $target->id)->count());
    }

    public function test_chart_clone_requires_exact_target_workspace_name(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف الصحيح', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $target->accounts()->attach($account->id, ['is_owner' => true]);
        $this->prepareChartCloneTables($source->id, $target->id);
        $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);

        $this->actingAs($account)
            ->from(route('workspaces.choose'))
            ->post(route('workspaces.clone-chart', $source), [
                'target_workspace_id' => $target->id,
                'confirmation' => 'اسم مختلف',
            ])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseMissing('accounting_accounts', ['workspace_id' => $target->id, 'code' => '1']);
    }

    public function test_chart_clone_is_blocked_when_target_has_operational_data(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'هدف مستخدم', 'slug' => 'target-'.uniqid(), 'is_active' => true]);
        $target->accounts()->attach($account->id, ['is_owner' => true]);
        $this->prepareChartCloneTables($source->id, $target->id);
        $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        $this->insertAccount($target->id, '9', 'حساب الهدف', null, false, 1);
        DB::table('warehouses')->insert([
            'workspace_id' => $target->id,
            'name' => 'مستودع قائم',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($account)
            ->from(route('workspaces.choose'))
            ->post(route('workspaces.clone-chart', $source), [
                'target_workspace_id' => $target->id,
                'confirmation' => 'هدف مستخدم',
            ])
            ->assertRedirect(route('workspaces.choose'))
            ->assertSessionHasErrors('target_workspace_id');

        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '9']);
        $this->assertDatabaseMissing('accounting_accounts', ['workspace_id' => $target->id, 'code' => '1']);
    }

    public function test_target_can_be_reset_then_receive_the_full_chart_accounts(): void
    {
        [$account, $source] = $this->accountWithOwnedWorkspace('المصدر');
        $target = Workspace::create(['name' => 'الهدف', 'slug' => 'reset-target-'.uniqid(), 'is_active' => true]);
        $target->accounts()->attach($account->id, ['is_owner' => true]);
        $this->prepareChartCloneTables($source->id, $target->id);
        $this->prepareEmployeesTable();

        $rootId = $this->insertAccount($source->id, '1', 'الأصول', null, true, 1);
        $this->insertAccount($source->id, '11', 'الأصول المتداولة', $rootId, true, 2);
        $partyAccountId = $this->insertAccount($source->id, '12030001', 'عميل فردي', $rootId, false, 2);
        DB::table('customers')->insert([
            'workspace_id' => $source->id,
            'accounting_account_id' => $partyAccountId,
        ]);

        $this->insertAccount($target->id, '9', 'حساب قديم', null, false, 1);
        DB::table('warehouses')->insert([
            'workspace_id' => $target->id,
            'name' => 'مستودع يجب حذفه',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('employees')->insert([
            'workspace_id' => $target->id,
            'account_id' => $account->id,
            'name' => 'مدير محفوظ',
            'email' => 'preserved-'.uniqid().'@example.com',
            'password' => 'password',
            'is_active' => true,
            'is_admin' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = app(WorkspaceChartCloneService::class)->resetTargetAndClone($source, $target);

        $this->assertSame(3, $result['copied_accounts']);
        $this->assertSame(1, $result['preserved_employees']);
        $this->assertSame(3, DB::table('accounting_accounts')->where('workspace_id', $target->id)->count());
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '1']);
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '11']);
        $this->assertDatabaseHas('accounting_accounts', ['workspace_id' => $target->id, 'code' => '12030001']);
        $this->assertDatabaseMissing('warehouses', ['workspace_id' => $target->id]);
        $this->assertDatabaseHas('employees', ['workspace_id' => $target->id, 'name' => 'مدير محفوظ']);
        $this->assertSame(3, DB::table('accounting_accounts')->where('workspace_id', $source->id)->count());
    }

    public function test_due_archived_workspace_and_its_tenant_data_are_purged(): void
    {
        [, $workspace] = $this->accountWithOwnedWorkspace('مساحة منتهية');
        $workspace->update([
            'is_active' => false,
            'archived_at' => now()->subDays(91),
            'purge_after' => now()->subDay(),
        ]);

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->string('company_logo')->nullable();
            });
        }

        DB::table('settings')->insert(['workspace_id' => $workspace->id]);

        $result = app(WorkspacePurgeService::class)->purge($workspace);

        $this->assertGreaterThanOrEqual(1, $result['rows']);
        $this->assertDatabaseMissing('settings', ['workspace_id' => $workspace->id]);
        $this->assertDatabaseMissing('workspaces', ['id' => $workspace->id], 'central');
    }

    public function test_empty_workspace_can_be_promoted_to_main_and_replaces_the_previous_one(): void
    {
        [$account, $oldMain] = $this->accountWithOwnedWorkspace('الإدارة العامة القديمة');
        $oldMain->update(['type' => 'main']);

        $newMain = Workspace::create(['name' => 'مساحة جديدة فارغة', 'slug' => 'new-main-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $this->prepareChartCloneTables($oldMain->id, $newMain->id);

        $this->artisan('app:promote-workspace-to-main', ['workspace' => (string) $newMain->id])
            ->assertExitCode(0);

        $newMain->refresh();
        $oldMain->refresh();

        $this->assertSame('main', $newMain->type);
        $this->assertTrue((bool) $newMain->is_active);
        $this->assertSame('sub', $oldMain->type);
        $this->assertFalse((bool) $oldMain->is_active);
        $this->assertNotNull($oldMain->archived_at);
        $this->assertSame(1, Workspace::where('type', 'main')->where('is_active', true)->count());
        $this->assertTrue($newMain->accounts()->where('accounts.id', $account->id)->wherePivot('is_owner', true)->exists());
        $this->assertFalse($oldMain->accounts()->where('accounts.id', $account->id)->exists());
    }

    public function test_promotion_is_blocked_when_workspace_has_operational_data(): void
    {
        $target = Workspace::create(['name' => 'مساحة فيها بيانات', 'slug' => 'busy-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $this->prepareChartCloneTables(0, $target->id);
        DB::table('warehouses')->insert([
            'workspace_id' => $target->id,
            'name' => 'مستودع قائم',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('app:promote-workspace-to-main', ['workspace' => (string) $target->id])
            ->assertExitCode(1);

        $this->assertSame('sub', $target->fresh()->type);
    }

    public function test_account_can_be_granted_access_to_multiple_sub_workspaces(): void
    {
        $this->prepareEmployeesTable();

        $account = Account::create(['name' => 'حساب متعدد الفروع', 'email' => uniqid().'@example.test', 'password' => 'password']);
        $first = Workspace::create(['name' => 'فرع أ', 'slug' => 'branch-a-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $second = Workspace::create(['name' => 'فرع ب', 'slug' => 'branch-b-'.uniqid(), 'type' => 'sub', 'is_active' => true]);

        $this->artisan('app:grant-workspace-access', ['email' => $account->email, 'workspaces' => [$first->name, $second->name]])
            ->assertExitCode(0);

        $this->assertSame(2, $account->workspaces()->count());
        $this->assertTrue($account->workspaces()->where('workspaces.id', $first->id)->wherePivot('is_owner', true)->exists());
        $this->assertTrue($account->workspaces()->where('workspaces.id', $second->id)->wherePivot('is_owner', true)->exists());
        $this->assertDatabaseHas('employees', ['workspace_id' => $first->id, 'account_id' => $account->id, 'is_admin' => true]);
        $this->assertDatabaseHas('employees', ['workspace_id' => $second->id, 'account_id' => $account->id, 'is_admin' => true]);

        // إعادة التشغيل idempotent — ما يكرر صف الموظف.
        $this->artisan('app:grant-workspace-access', ['email' => $account->email, 'workspaces' => [$first->name]])
            ->assertExitCode(0);
        $this->assertSame(1, DB::table('employees')->where('workspace_id', $first->id)->where('account_id', $account->id)->count());
    }

    private function accountWithOwnedWorkspace(string $workspaceName): array
    {
        $account = Account::create([
            'name' => 'مالك الاختبار',
            'email' => uniqid().'@example.test',
            'password' => 'password',
        ]);
        $workspace = Workspace::create([
            'name' => $workspaceName,
            'slug' => 'workspace-'.uniqid(),
            'is_active' => true,
        ]);
        $workspace->accounts()->attach($account->id, ['is_owner' => true]);

        return [$account, $workspace];
    }

    private function insertAccount(
        int $workspaceId,
        string $code,
        string $name,
        ?int $parentId,
        bool $isGroup,
        int $level
    ): int {
        return DB::table('accounting_accounts')->insertGetId([
            'workspace_id' => $workspaceId,
            'parent_id' => $parentId,
            'code' => $code,
            'name_ar' => $name,
            'name_en' => null,
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_group' => $isGroup,
            'is_system' => false,
            'allow_manual_entries' => ! $isGroup,
            'level' => $level,
            'sort_order' => 0,
            'is_active' => true,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function prepareChartCloneTables(int $sourceWorkspaceId, int $targetWorkspaceId): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            Schema::create('accounting_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('code', 20);
                $table->string('name_ar', 150);
                $table->string('name_en', 150)->nullable();
                $table->string('account_type');
                $table->string('normal_balance');
                $table->boolean('is_group')->default(false);
                $table->boolean('is_system')->default(false);
                $table->boolean('allow_manual_entries')->default(true);
                $table->unsignedSmallInteger('level')->default(1);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['workspace_id', 'code']);
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('accounting_account_id')->nullable();
            });
        }

        DB::table('customers')->whereIn('workspace_id', [$sourceWorkspaceId, $targetWorkspaceId])->delete();
        DB::table('warehouses')->whereIn('workspace_id', [$sourceWorkspaceId, $targetWorkspaceId])->delete();
        DB::table('accounting_accounts')->whereIn('workspace_id', [$sourceWorkspaceId, $targetWorkspaceId])->delete();
    }

    private function prepareEmployeesTable(): void
    {
        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('account_id')->nullable();
                $table->string('name');
                $table->string('email');
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->boolean('is_admin')->default(false);
                $table->timestamps();
            });
        }

        DB::table('employees')->delete();
    }
}
