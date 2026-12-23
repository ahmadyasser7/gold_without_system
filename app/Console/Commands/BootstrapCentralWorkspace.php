<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Workspace;
use Illuminate\Console\Command;

/**
 * تحويل قاعدة البيانات الحالية (الشركة الحالية) لأول workspace بالنظام المركزي الجديد —
 * يُشغَّل مرة واحدة فقط بعد ترحيل جداول central. راجع warm-honking-pelican.md.
 */
class BootstrapCentralWorkspace extends Command
{
    protected $signature = 'app:bootstrap-central-workspace {--name=}';

    protected $description = 'ينشئ أول workspace من قاعدة البيانات الحالية، وحساب مركزي (Account) لكل موظف حالي';

    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: config('app.name'));

        // إنشاء الـworkspace نفسه لمرة واحدة فقط (أول workspace بالنظام)، لكن ربط
        // الموظفين الجدد يبقى قابل لإعادة التشغيل بأمان (idempotent) حتى لو موجودة أصلًا.
        $workspace = Workspace::first();

        if (! $workspace) {
            $workspace = Workspace::create([
                'name' => $name,
                'slug' => Workspace::uniqueSlug($name),
                'is_active' => true,
            ]);
            $this->info("تم إنشاء الـworkspace: {$workspace->name} (#{$workspace->id})");
        } else {
            $this->line("الـworkspace موجودة أصلًا: {$workspace->name} (#{$workspace->id}) — تحديث ربط الموظفين فقط.");
        }

        $employees = Employee::whereNull('account_id')->get();

        foreach ($employees as $employee) {
            $account = Account::firstOrCreate(
                ['email' => $employee->email],
                ['name' => $employee->name, 'password' => $employee->password]
            );

            $employee->update(['account_id' => $account->id]);

            $workspace->accounts()->syncWithoutDetaching([
                $account->id => ['is_owner' => (bool) $employee->is_admin],
            ]);

            $this->line("- {$employee->name} <{$employee->email}> → account #{$account->id}");
        }

        $this->info('تم — '.$employees->count().' موظف مربوط الآن بحساب مركزي.');

        return self::SUCCESS;
    }
}
