<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Console\Command;

/**
 * ينشئ (مرة واحدة فقط) صف المساحة الرئيسية المشتركة لكل النظام، ويمنح حساب مركزي محدد
 * وصولها — بدون إنشاء أي Employee له (المساحة الرئيسية بلا بيانات تشغيلية أو موظفين).
 * قابل لإعادة التشغيل بأمان (idempotent): يحدّث الاسم/كلمة المرور لو الحساب موجود أصلًا،
 * وينشئه لو غير موجود. راجع decisions.md.
 */
class BootstrapMainWorkspace extends Command
{
    protected $signature = 'app:bootstrap-main-workspace
        {--name= : اسم المساحة الرئيسية}
        {--email= : إيميل الحساب اللي يُمنح الوصول}
        {--password= : كلمة مرور الحساب (تُحدَّث لو الحساب موجود أصلًا)}
        {--account-name= : اسم الحساب لو يُنشأ لأول مرة}';

    protected $description = 'ينشئ المساحة الرئيسية المشتركة ويمنح حساب محدد الوصول إليها';

    public function handle(): int
    {
        $workspaceName = (string) ($this->option('name') ?: env('MAIN_WORKSPACE_NAME', 'الإدارة العامة'));
        $email = (string) ($this->option('email') ?: env('MAIN_WORKSPACE_ADMIN_EMAIL'));
        $password = $this->option('password') ?: env('MAIN_WORKSPACE_ADMIN_PASSWORD');
        $accountName = (string) ($this->option('account-name') ?: env('MAIN_WORKSPACE_ADMIN_NAME', 'مدير النظام'));

        if (! $email) {
            $this->error('حدد --email أو MAIN_WORKSPACE_ADMIN_EMAIL بالـ .env.');

            return self::FAILURE;
        }

        $workspace = Workspace::where('type', 'main')->where('is_active', true)->first();
        if (! $workspace) {
            $workspace = Workspace::create([
                'name' => $workspaceName,
                'slug' => Workspace::uniqueSlug($workspaceName),
                'type' => 'main',
                'is_active' => true,
            ]);
        }

        if ($workspace->wasRecentlyCreated) {
            $this->info("تم إنشاء المساحة الرئيسية: {$workspace->name} (#{$workspace->id})");
        } else {
            $this->line("المساحة الرئيسية موجودة أصلًا: {$workspace->name} (#{$workspace->id})");
        }

        $accountData = ['name' => $accountName];
        if ($password) {
            // عمود password على Account مُعلَن 'hashed' بالـcasts — يُشفَّر تلقائيًا هنا،
            // لا تُمرَّر قيمة مُشفَّرة مسبقًا (Hash::make) وإلا تُشفَّر مرتين. راجع lessons-learned.md.
            $accountData['password'] = $password;
        }

        $account = Account::where('email', $email)->first();
        if ($account) {
            $account->fill($accountData)->save();
            $this->line("تحديث الحساب الموجود: {$email} (#{$account->id})");
        } else {
            $accountData['password'] ??= (string) str()->random(20);
            $account = Account::create(array_merge(['email' => $email], $accountData));
            $this->info("تم إنشاء حساب جديد: {$email} (#{$account->id})");
        }

        $workspace->accounts()->syncWithoutDetaching([
            $account->id => ['is_owner' => true],
        ]);

        $this->info("تم منح {$email} وصول المساحة الرئيسية.");

        return self::SUCCESS;
    }
}
