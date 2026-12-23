<?php

namespace Tests;

use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * اتصال central (الحسابات والفروع) كان يشير لملف central.sqlite الحقيقي بالاختبارات فتراكمت
     * مئات الحسابات المالكة للفرع الرئيسي (lessons-learned #36). الآن :memory: من phpunit.xml،
     * ونرفض التشغيل لو رجع يشير لملف حقيقي. الجداول تُبنى هنا — قبل migrate:fresh الخاص بـ
     * RefreshDatabase، لأن بعض migrations القاعدة التشغيلية تقرأ جدول workspaces من central.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        // Storage::fake() يمسح ويكتب تحت storage_path('framework/testing/disks/..') — مسار مشترك بين كل
        // عمليات phpunit، فتشغيلها بالتوازي يمسح ملفات بعضها (فشل متقطع بـ PurchaseLineImageRulesTest).
        // نعزل مسار storage لكل عملية. بعد bootstrap فلا يتغيّر مسار الكاش/اللوغ/الـviews المُكوَّن.
        $isolatedStorage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'roae-phpunit-storage-'.getmypid();
        if (! is_dir($isolatedStorage)) {
            mkdir($isolatedStorage, 0777, true);
            register_shutdown_function(static fn () => (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($isolatedStorage));
        }
        $app->useStoragePath($isolatedStorage);

        if ($app['config']->get('database.connections.central.database') !== ':memory:') {
            throw new \RuntimeException('Tests must not use the real central database — set DB_CENTRAL_DATABASE=:memory: in phpunit.xml.');
        }

        $app->make(\Illuminate\Contracts\Console\Kernel::class)->call('migrate', [
            '--database' => 'central',
            '--path' => 'database/migrations/central',
            '--force' => true,
        ]);

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // اختبارات Feature تنشئ صفوف تشغيلية مباشرة (Employee::factory()، Customer::create()...)
        // بدون المرور بـResolveWorkspace middleware — نحاكي نفس الأثر هنا حتى تُعبّأ
        // workspace_id تلقائيًا عبر BelongsToWorkspace، مطابقة لسلوك طلب حقيقي.
        CurrentWorkspace::set(Workspace::first() ?? Workspace::create([
            'name' => 'Test Workspace',
            'slug' => 'test-workspace-'.uniqid(),
            'is_active' => true,
        ]));
    }

    /**
     * guard الويب يستخدم مزوّد accounts (Account) وليس Employee، والواجهات تستدعي auth()->user()->workspaces().
     * نربط الموظف بحساب مركزي مرتبط بالمساحة الحالية (نفس أثر الدخول الحقيقي) ثم نسجّل دخول الحساب.
     */
    protected function actingAsEmployeeAccount(?\App\Models\Employee $employee = null, bool $isAdmin = true): static
    {
        $employee ??= \App\Models\Employee::factory()->create();

        $account = \App\Models\Account::create([
            'name' => $employee->name, 'email' => 'acct-'.str()->uuid().'@example.test',
            'password' => 'password', 'is_admin' => $isAdmin,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => $isAdmin]);
        $employee->forceFill(['account_id' => $account->id, 'is_admin' => $isAdmin])->save();

        return $this->actingAs($account);
    }
}
