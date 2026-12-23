<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Support\TenantTables;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeleteEmptyWorkspace extends Command
{
    protected $signature = 'workspaces:delete-empty
        {workspace : رقم مساحة العمل}
        {--execute : تنفيذ الأرشفة فعليًا؛ بدون هذا الخيار تُعرض معاينة فقط}';

    protected $description = 'يؤرشف مساحة عمل فارغة ويجدول حذفها النهائي بعد 90 يومًا';

    public function handle(): int
    {
        $workspaceId = (int) $this->argument('workspace');
        $workspace = Workspace::query()->find($workspaceId);

        if (! $workspace) {
            $this->error("مساحة العمل رقم {$workspaceId} غير موجودة.");

            return self::FAILURE;
        }

        if ($workspace->archived_at) {
            $this->warn("مساحة العمل مؤرشفة بالفعل وموعد حذفها النهائي: {$workspace->purge_after}.");

            return self::SUCCESS;
        }

        $counts = collect(TenantTables::ALL)
            ->filter(fn (string $table) => Schema::hasTable($table) && Schema::hasColumn($table, 'workspace_id'))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('workspace_id', $workspaceId)->count()])
            ->filter();

        $this->info("مساحة العمل: {$workspace->name} (ID: {$workspaceId})");
        $this->table(['الجدول', 'عدد الصفوف'], $counts->map(fn (int $count, string $table) => [$table, $count])->values()->all());

        $allowedInitializationTables = ['employees', 'accounting_accounts', 'activity_logs'];
        $businessData = $counts->except($allowedInitializationTables);

        if ($businessData->isNotEmpty()) {
            $this->error('توقف الحذف: تحتوي المساحة على بيانات تشغيلية وليست مساحة فارغة.');

            return self::FAILURE;
        }

        if (! $this->option('execute')) {
            $this->warn('معاينة فقط — لم تُؤرشف المساحة. أضف --execute بعد التأكد من رقمها.');

            return self::SUCCESS;
        }

        $workspace->update([
            'is_active' => false,
            'archived_at' => now(),
            'purge_after' => now()->addDays(90),
        ]);

        $this->info("تمت أرشفة مساحة العمل رقم {$workspaceId}. ستُحذف نهائيًا بعد 90 يومًا.");

        return self::SUCCESS;
    }
}
