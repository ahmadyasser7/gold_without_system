<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\DatabaseBackupService;
use App\Services\WorkspaceChartCloneService;
use Illuminate\Console\Command;
use Throwable;

class ResetWorkspaceAndCloneChart extends Command
{
    protected $signature = 'workspaces:reset-clone-chart
        {source : رقم مساحة العمل المصدر}
        {target : رقم مساحة العمل الهدف}
        {--execute : تنفيذ التصفير والاستنساخ فعليًا}
        {--confirmation= : اسم مساحة الهدف مطابقًا تمامًا للتأكيد}';

    protected $description = 'تصفير بيانات مساحة هدف مع إبقاء الموظفين والصلاحيات، ثم نسخ شجرة الحسابات كاملة طبق الأصل';

    public function handle(WorkspaceChartCloneService $cloner, DatabaseBackupService $backup): int
    {
        $source = Workspace::query()->find((int) $this->argument('source'));
        $target = Workspace::query()->find((int) $this->argument('target'));

        if (! $source || ! $target) {
            $this->error('تعذر العثور على مساحة المصدر أو مساحة الهدف.');

            return self::FAILURE;
        }

        if ($source->is($target)) {
            $this->error('يجب أن تكون مساحة المصدر مختلفة عن مساحة الهدف.');

            return self::FAILURE;
        }

        $chart = $cloner->sourceChartSummary($source);
        $targetCounts = $cloner->targetDataCounts($target);

        $this->info("المصدر: {$source->name} (ID: {$source->id})");
        $this->line("إجمالي حسابات المصدر (ستُنسخ كلها طبق الأصل): {$chart['total']}");
        $this->newLine();
        $this->warn("الهدف: {$target->name} (ID: {$target->id})");
        $this->table(
            ['الجدول', 'الصفوف الحالية'],
            collect($targetCounts)->map(fn (int $count, string $table) => [$table, $count])->values()->all()
        );
        $this->line('سيُحفظ الموظفون والأدوار وصلاحيات الصفحات فقط، وستُحذف بقية بيانات مساحة الهدف.');

        if (! $this->option('execute')) {
            $this->warn('معاينة فقط — لم يتم حذف أو نسخ أي بيانات.');
            $this->line("للتنفيذ استخدم --execute --confirmation=\"{$target->name}\"");

            return self::SUCCESS;
        }

        if (! hash_equals($target->name, (string) $this->option('confirmation'))) {
            $this->error('قيمة --confirmation يجب أن تطابق اسم مساحة الهدف تمامًا.');

            return self::FAILURE;
        }

        if (! $backup->isMysql()) {
            $this->error('أوقف التنفيذ: يلزم اتصال MySQL حتى تُنشأ نسخة احتياطية تلقائية قبل التصفير.');

            return self::FAILURE;
        }

        try {
            $backupFilename = $backup->create('manual');
            $this->info("تم إنشاء النسخة الاحتياطية: {$backupFilename}");

            $result = $cloner->resetTargetAndClone($source, $target);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('فشلت العملية ولم تكتمل: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('تم تصفير مساحة الهدف واستنساخ شجرة الحسابات كاملة بنجاح.');
        $this->table(['النتيجة', 'العدد'], [
            ['الصفوف المحذوفة', $result['deleted_rows']],
            ['الحسابات المنسوخة', $result['copied_accounts']],
            ['الموظفون المحفوظون', $result['preserved_employees']],
        ]);

        return self::SUCCESS;
    }
}
