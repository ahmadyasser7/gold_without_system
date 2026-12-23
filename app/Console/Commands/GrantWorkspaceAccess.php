<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * يمنح حسابًا مركزيًا موجودًا وصول تنقّل كامل بين عدة مساحات عمل فرعية — بربطه بجدول
 * account_workspace (is_owner) وإنشاء Employee بصلاحية is_admin بكل مساحة هدف لو ما
 * عنده أصلًا. لا يُستخدم لمنح وصول المساحة الرئيسية — تلك عبر app:bootstrap-main-workspace
 * أو app:promote-workspace-to-main فقط. راجع decisions.md.
 */
class GrantWorkspaceAccess extends Command
{
    protected $signature = 'app:grant-workspace-access
        {email : إيميل الحساب}
        {workspaces* : أسماء أو أرقام مساحات العمل الفرعية}';

    protected $description = 'يمنح حسابًا وصول تنقّل بين عدة مساحات عمل فرعية، بموظف مدير بكل واحدة';

    public function handle(): int
    {
        $account = Account::where('email', $this->argument('email'))->first();

        if (! $account) {
            $this->error('ما فيه حساب بهذا الإيميل: '.$this->argument('email'));

            return self::FAILURE;
        }

        foreach ($this->argument('workspaces') as $identifier) {
            $workspace = is_numeric($identifier)
                ? Workspace::find((int) $identifier)
                : Workspace::where('name', $identifier)->first();

            if (! $workspace) {
                $this->warn("تجاوزت \"{$identifier}\" — ما لقيت مساحة عمل بهذا الاسم أو الرقم.");

                continue;
            }

            if ($workspace->isMain()) {
                $this->warn("تجاوزت \"{$workspace->name}\" — استخدم app:bootstrap-main-workspace أو app:promote-workspace-to-main لوصول المساحة الرئيسية.");

                continue;
            }

            DB::connection('central')->transaction(function () use ($account, $workspace) {
                $workspace->accounts()->syncWithoutDetaching([
                    $account->id => ['is_owner' => true],
                ]);
            });

            CurrentWorkspace::set($workspace);

            $employee = Employee::where('account_id', $account->id)->first();

            if ($employee) {
                if (! $employee->is_admin) {
                    $employee->update(['is_admin' => true]);
                }
                $this->line("\"{$workspace->name}\": الحساب عنده موظف أصلًا (#{$employee->id}) — تأكدت إنه مدير.");
            } else {
                // Employee::password غير مستخدم فعليًا لتسجيل الدخول (Account هو الحساب الفعلي
                // منذ ميزة تعدد الشركات) — قيمة عشوائية كافية، بدون أي حاجة لتمرير/نسخ قيمة
                // Account::password المُشفَّرة مسبقًا (يشفَّرها cast 'hashed' مرتين، راجع lessons-learned.md).
                $employee = Employee::create([
                    'account_id' => $account->id,
                    'name' => $account->name,
                    'email' => $account->email,
                    'password' => (string) str()->random(32),
                    'is_active' => true,
                    'is_admin' => true,
                ]);
                $this->info("\"{$workspace->name}\": أُنشئ موظف جديد (#{$employee->id}) وربطه بالحساب.");
            }

            CurrentWorkspace::set(null);
        }

        $this->info("تم — {$account->email} يقدر يتنقّل الآن بين كل المساحات المذكورة أعلاه.");

        return self::SUCCESS;
    }
}
