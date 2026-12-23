<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\WorkspacePurgeService;
use App\Support\TenantTables;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PurgeWorkspaceNow extends Command
{
    protected $signature = 'workspaces:purge-now
        {workspaces* : أرقام مساحات العمل}
        {--execute : تنفيذ الحذف النهائي الفوري؛ بدون هذا الخيار تُعرض معاينة فقط}';

    protected $description = 'يحذف مساحات عمل نهائيًا وفورًا بدون أرشفة (لا رجعة فيه)';

    public function handle(WorkspacePurgeService $purger): int
    {
        $workspaces = Workspace::query()->whereIn('id', array_map('intval', $this->argument('workspaces')))->orderBy('id')->get();

        if ($workspaces->count() !== count(array_unique($this->argument('workspaces')))) {
            $this->error('بعض الأرقام غير موجودة كمساحات عمل.');

            return self::FAILURE;
        }

        foreach ($workspaces as $workspace) {
            if ($workspace->isMain()) {
                $this->error("المساحة {$workspace->name} (ID: {$workspace->id}) رئيسية ولا يمكن حذفها.");

                return self::FAILURE;
            }
        }

        foreach ($workspaces as $workspace) {
            $counts = collect(TenantTables::ALL)
                ->filter(fn (string $table) => Schema::hasTable($table) && Schema::hasColumn($table, 'workspace_id'))
                ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->where('workspace_id', $workspace->id)->count()])
                ->filter();

            $this->info("المساحة: {$workspace->name} (ID: {$workspace->id}) — {$counts->sum()} صف");
            $this->table(['الجدول', 'عدد الصفوف'], $counts->map(fn (int $count, string $table) => [$table, $count])->values()->all());
        }

        if (! $this->option('execute')) {
            $this->warn('معاينة فقط — لم يُحذف شيء. أضف --execute للحذف النهائي.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($workspaces as $workspace) {
            try {
                $result = $purger->purge($workspace, force: true);
                $this->info("حُذفت {$workspace->name} (ID: {$workspace->id}): {$result['rows']} صف، {$result['files']} ملف.");
            } catch (Throwable $exception) {
                report($exception);
                $failed = true;
                $this->error("تعذّر حذف {$workspace->name} (ID: {$workspace->id}): {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
