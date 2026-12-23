<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreDatabase extends Command
{
    protected $signature = 'backup:restore {filename}';

    protected $description = 'استرجاع قاعدة البيانات من نسخة احتياطية محددة — إجراء غير قابل للتراجع (تُؤخذ نسخة أمان تلقائية قبل التنفيذ).';

    public function handle(DatabaseBackupService $service): int
    {
        $filename = $this->argument('filename');

        if (! $service->isMysql()) {
            $this->error('الاسترجاع مدعوم فقط على اتصال MySQL.');

            return self::FAILURE;
        }

        if (! $this->confirm("سيتم استبدال كل بيانات قاعدة البيانات الحالية بمحتوى {$filename}. هل أنت متأكد؟")) {
            $this->info('تم الإلغاء.');

            return self::SUCCESS;
        }

        try {
            $safety = $service->restore($filename);
            $this->info("تم الاسترجاع بنجاح. نسخة أمان بالحالة السابقة: {$safety}");
        } catch (Throwable $e) {
            $this->error('فشل الاسترجاع: '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
