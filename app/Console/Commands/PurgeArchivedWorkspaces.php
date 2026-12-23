<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\WorkspacePurgeService;
use Illuminate\Console\Command;
use Throwable;

class PurgeArchivedWorkspaces extends Command
{
    protected $signature = 'workspaces:purge-archived {--dry-run : عرض المساحات المستحقة بدون حذفها}';

    protected $description = 'يحذف نهائيًا المساحات المؤرشفة التي انتهت مهلة الاحتفاظ بها (90 يومًا)';

    public function handle(WorkspacePurgeService $purger): int
    {
        $workspaces = Workspace::query()
            ->where('is_active', false)
            ->whereNotNull('archived_at')
            ->whereNotNull('purge_after')
            ->where('purge_after', '<=', now())
            ->orderBy('id')
            ->get();

        if ($workspaces->isEmpty()) {
            $this->info('لا توجد مساحات عمل مستحقة للحذف النهائي.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($workspaces as $workspace) {
            if ($this->option('dry-run')) {
                $this->line("[معاينة] {$workspace->name} (ID: {$workspace->id}) — موعد الحذف: {$workspace->purge_after}");
                continue;
            }

            try {
                $result = $purger->purge($workspace);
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
