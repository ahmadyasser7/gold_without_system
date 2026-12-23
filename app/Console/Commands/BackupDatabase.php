<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'backup:run {--trigger=scheduled : manual|scheduled}';

    protected $description = 'إنشاء نسخة احتياطية كاملة لقاعدة البيانات والملفات المرفوعة.';

    public function handle(DatabaseBackupService $service): int
    {
        if (! $service->isMysql()) {
            $this->warn('تم تجاوز النسخ الاحتياطي: الاتصال الحالي ليس MySQL.');

            return self::SUCCESS;
        }

        try {
            $filename = $service->create($this->option('trigger'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("تم إنشاء نسخة احتياطية: {$filename}");

        return self::SUCCESS;
    }
}
