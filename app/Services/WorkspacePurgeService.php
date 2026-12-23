<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Workspace;
use App\Support\TenantTables;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class WorkspacePurgeService
{
    /**
     * يحذف نهائيًا كل بيانات مساحة مؤرشفة حلّ موعد حذفها.
     *
     * حذف البيانات التشغيلية يسبق حذف السجل المركزي عمدًا: لو فشلت الخطوة الأولى
     * تبقى المساحة المؤرشفة قابلة لإعادة المحاولة في التشغيل المجدول التالي.
     *
     * @return array{tables:int, rows:int, files:int}
     */
    public function purge(Workspace $workspace, bool $force = false): array
    {
        $workspace = Workspace::query()->findOrFail($workspace->id);

        if ($force && $workspace->isMain()) {
            throw new RuntimeException('لا يمكن حذف المساحة الرئيسية.');
        }

        if (! $force && ($workspace->is_active || ! $workspace->archived_at || ! $workspace->purge_after?->isPast())) {
            throw new RuntimeException('مساحة العمل غير مؤهلة للحذف النهائي بعد.');
        }

        $workspaceId = (int) $workspace->id;
        $files = $this->workspaceFiles($workspaceId);
        $tablesDeleted = 0;
        $rowsDeleted = 0;

        $employeeIds = Schema::hasTable('employees')
            ? DB::table('employees')->where('workspace_id', $workspaceId)->pluck('id')
            : collect();

        if ($employeeIds->isNotEmpty() && Schema::hasTable('personal_access_tokens')) {
            $rowsDeleted += DB::table('personal_access_tokens')
                ->where('tokenable_type', Employee::class)
                ->whereIn('tokenable_id', $employeeIds)
                ->delete();
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($workspaceId, &$tablesDeleted, &$rowsDeleted) {
                foreach (array_reverse(TenantTables::ALL) as $table) {
                    if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'workspace_id')) {
                        continue;
                    }

                    $deleted = DB::table($table)->where('workspace_id', $workspaceId)->delete();
                    $rowsDeleted += $deleted;
                    $tablesDeleted += $deleted > 0 ? 1 : 0;
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        DB::connection('central')->transaction(function () use ($workspaceId) {
            DB::connection('central')->table('account_workspace')->where('workspace_id', $workspaceId)->delete();
            DB::connection('central')->table('workspaces')->where('id', $workspaceId)->delete();
        });

        $filesDeleted = $this->deleteUnreferencedFiles($files);

        return ['tables' => $tablesDeleted, 'rows' => $rowsDeleted, 'files' => $filesDeleted];
    }

    private function workspaceFiles(int $workspaceId): Collection
    {
        return collect([
            ['table' => 'jewelry_item_images', 'column' => 'path'],
            ['table' => 'line_images', 'column' => 'path'],
            ['table' => 'product_categories', 'column' => 'model_image'],
            ['table' => 'settings', 'column' => 'company_logo'],
            ['table' => 'ai_image_generations', 'column' => 'generated_image_path'],
        ])->flatMap(function (array $source) use ($workspaceId) {
            if (! Schema::hasTable($source['table'])
                || ! Schema::hasColumn($source['table'], 'workspace_id')
                || ! Schema::hasColumn($source['table'], $source['column'])) {
                return [];
            }

            return DB::table($source['table'])
                ->where('workspace_id', $workspaceId)
                ->whereNotNull($source['column'])
                ->pluck($source['column']);
        })->filter()->unique()->values();
    }

    private function deleteUnreferencedFiles(Collection $files): int
    {
        if ($files->isEmpty()) {
            return 0;
        }

        $referenced = collect([
            ['table' => 'jewelry_item_images', 'column' => 'path'],
            ['table' => 'line_images', 'column' => 'path'],
            ['table' => 'product_categories', 'column' => 'model_image'],
            ['table' => 'settings', 'column' => 'company_logo'],
            ['table' => 'ai_image_generations', 'column' => 'generated_image_path'],
        ])->flatMap(function (array $source) use ($files) {
            if (! Schema::hasTable($source['table']) || ! Schema::hasColumn($source['table'], $source['column'])) {
                return [];
            }

            return DB::table($source['table'])
                ->whereIn($source['column'], $files)
                ->pluck($source['column']);
        })->unique();

        $deletable = $files->diff($referenced);

        try {
            return Storage::disk('public')->delete($deletable->all()) ? $deletable->count() : 0;
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }
    }
}
