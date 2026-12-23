<?php

namespace Tests\Unit;

use App\Services\DatabaseBackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use ReflectionMethod;
use Tests\TestCase;
use ZipArchive;

class DatabaseBackupServiceTest extends TestCase
{
    private string $temporaryRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryRoot = storage_path('framework/testing/backup-'.uniqid());
        mkdir($this->temporaryRoot.'/backups', 0755, true);
        mkdir($this->temporaryRoot.'/public/items', 0755, true);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->temporaryRoot);
        parent::tearDown();
    }

    public function test_archive_contains_database_uploaded_files_and_manifest_and_is_listed(): void
    {
        file_put_contents($this->temporaryRoot.'/database.sql', "SELECT 1;\n");
        file_put_contents($this->temporaryRoot.'/central.sql', "SELECT 2;\n");
        file_put_contents($this->temporaryRoot.'/public/items/photo.jpg', 'image-content');

        $service = new class($this->temporaryRoot) extends DatabaseBackupService
        {
            public function __construct(private readonly string $root) {}

            public function backupsPath(): string
            {
                return $this->root.'/backups';
            }

            public function uploadedFilesPath(): string
            {
                return $this->root.'/public';
            }
        };

        $filename = 'backup_2026-09-08_030000_scheduled.zip';
        $archivePath = $service->backupsPath().'/'.$filename;
        $method = new ReflectionMethod(DatabaseBackupService::class, 'writeArchive');
        $method->invoke($service, $archivePath, [
            'database' => $this->temporaryRoot.'/database.sql',
            'central' => $this->temporaryRoot.'/central.sql',
        ], 'scheduled');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archivePath) === true);
        $this->assertSame("SELECT 1;\n", $zip->getFromName('database.sql'));
        $this->assertSame("SELECT 2;\n", $zip->getFromName('central.sql'));
        $this->assertSame('image-content', $zip->getFromName('files/items/photo.jpg'));
        $this->assertNotFalse($zip->getFromName('manifest.json'));
        $zip->close();

        $backups = $service->list();
        $this->assertCount(1, $backups);
        $this->assertSame($filename, $backups[0]['filename']);
        $this->assertSame('zip', $backups[0]['format']);
        $this->assertTrue($backups[0]['includes_files']);
        $this->assertSame(1, $backups[0]['files_count']);
        $this->assertTrue($backups[0]['created_at']->equalTo(Carbon::parse('2026-09-08 03:00:00', 'Asia/Riyadh')));

        file_put_contents($this->temporaryRoot.'/public/items/photo.jpg', 'changed-after-backup');
        file_put_contents($this->temporaryRoot.'/public/current-only.txt', 'not-in-backup');
        $readArchive = new ReflectionMethod(DatabaseBackupService::class, 'readAndValidateArchive');
        [$databaseSql, $restoreDirectory] = $readArchive->invoke($service, $archivePath);
        $this->assertSame("SELECT 1;\n", $databaseSql['database']);
        $this->assertSame("SELECT 2;\n", $databaseSql['central']);

        $replaceFiles = new ReflectionMethod(DatabaseBackupService::class, 'replaceUploadedFiles');
        $replaceFiles->invoke($service, $restoreDirectory.'/files');
        $this->assertSame('image-content', file_get_contents($this->temporaryRoot.'/public/items/photo.jpg'));
        $this->assertFileDoesNotExist($this->temporaryRoot.'/public/current-only.txt');

        $deleteDirectory = new ReflectionMethod(DatabaseBackupService::class, 'deleteDirectory');
        $deleteDirectory->invoke($service, $restoreDirectory);
    }

    public function test_only_the_five_newest_backups_are_kept_and_the_oldest_is_deleted(): void
    {
        $service = new class($this->temporaryRoot) extends DatabaseBackupService
        {
            public function __construct(private readonly string $root) {}

            public function backupsPath(): string
            {
                return $this->root.'/backups';
            }
        };

        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-10-08 12:00:00', 'Asia/Riyadh'));
        // سبع نسخ بأنواع مختلفة (يدوية ومجدولة وقديمة بصيغة sql) كلها في الشهر الحالي، ثم تقليم كما بعد إنشاء نسخة جديدة.
        $names = [
            'backup_2026-10-01_030000_scheduled.zip',
            'backup_2026-10-02_030000_scheduled.zip',
            'backup_2026-10-03_120000_manual.zip',
            'backup_2026-10-04_030000_scheduled.sql',
            'backup_2026-10-05_030000_scheduled.zip',
            'backup_2026-10-06_030000_scheduled.zip',
            'backup_2026-10-07_030000_scheduled.zip',
        ];
        foreach ($names as $name) {
            file_put_contents($service->backupsPath().'/'.$name, 'x');
        }
        // ملف غريب بنمط مختلف لا يُمس أبدًا.
        file_put_contents($service->backupsPath().'/notes.txt', 'keep me');

        $prune = new ReflectionMethod(DatabaseBackupService::class, 'pruneOldBackups');
        $prune->invoke($service);

        $left = array_map(fn ($b) => $b['filename'], $service->list());
        $this->assertSame(array_reverse($names), $left, 'all backups of the current month remain');
        $this->assertFileExists($service->backupsPath().'/notes.txt');
        \Carbon\Carbon::setTestNow();
    }

    public function test_pruning_keeps_the_month_daily_then_one_per_month_then_bundles_a_finished_year_into_one_named_file(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-10-27 12:00:00', 'Asia/Riyadh'));
        $service = new class($this->temporaryRoot) extends DatabaseBackupService
        {
            public function __construct(private readonly string $root) {}

            public function backupsPath(): string
            {
                return $this->root.'/backups';
            }
        };

        // نسخة يومية متتالية لمدة 500 يوم تنتهي في 2026-10-27 (تبدأ في 2025-06-15).
        $end = \Carbon\Carbon::parse('2026-10-27');
        for ($i = 0; $i < 500; $i++) {
            file_put_contents($service->backupsPath().'/backup_'.$end->copy()->subDays($i)->format('Y-m-d').'_030000_scheduled.zip', 'x');
        }

        (new ReflectionMethod(DatabaseBackupService::class, 'pruneOldBackups'))->invoke($service);

        $left = array_map(fn ($b) => $b['filename'], $service->list());
        $this->assertCount(27 + 9 + 1, $left, '27 daily of October + 9 monthly of 2026 + 1 bundled year 2025');
        foreach (range(1, 27) as $day) {
            $this->assertContains(sprintf('backup_2026-10-%02d_030000_scheduled.zip', $day), $left);
        }
        // شهر منتهٍ من السنة الحالية: آخر نسخة فقط.
        $this->assertContains('backup_2026-09-30_030000_scheduled.zip', $left);
        $this->assertNotContains('backup_2026-09-29_030000_scheduled.zip', $left);
        // السنة المنتهية مدمجة بملف واحد باسم سنتها، ولا تبقى لقطاتها منفردة.
        $this->assertContains('backup_2025-12-31_235959_yearly.zip', $left);
        $this->assertNotContains('backup_2025-12-31_030000_scheduled.zip', $left);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($service->backupsPath().'/backup_2025-12-31_235959_yearly.zip') === true);
        $this->assertSame(7, $zip->numFiles, 'June..December 2025 monthly snapshots');
        $this->assertNotFalse($zip->locateName('backup_2025-12-31_030000_scheduled.zip'));
        $zip->close();

        // تشغيل ثانٍ لا يغيّر شيئًا (ثابت).
        (new ReflectionMethod(DatabaseBackupService::class, 'pruneOldBackups'))->invoke($service);
        $this->assertCount(37, $service->list());

        \Carbon\Carbon::setTestNow();
    }

    public function test_yearly_bundles_cannot_be_restored_from_the_panel(): void
    {
        $service = new DatabaseBackupService;

        $this->expectException(\RuntimeException::class);
        $service->restore('backup_2025-12-31_235959_yearly.zip');
    }

    public function test_legacy_sql_backups_remain_visible_and_downloadable(): void
    {
        $service = new class($this->temporaryRoot) extends DatabaseBackupService
        {
            public function __construct(private readonly string $root) {}

            public function backupsPath(): string
            {
                return $this->root.'/backups';
            }
        };
        $filename = 'backup_2026-09-07_030000_scheduled.sql';
        file_put_contents($service->backupsPath().'/'.$filename, 'SELECT 1;');

        $backup = $service->list()[0];
        $this->assertSame('sql', $backup['format']);
        $this->assertFalse($backup['includes_files']);
        $this->assertSame($service->backupsPath().'/'.$filename, $service->pathFor($filename));
    }

    public function test_download_route_accepts_new_zip_and_legacy_sql_filenames(): void
    {
        $routes = app('router')->getRoutes();

        $zipRoute = $routes->match(Request::create('/settings/backups/backup_2026-09-08_030000_scheduled.zip/download'));
        $sqlRoute = $routes->match(Request::create('/settings/backups/backup_2026-09-07_030000_manual.sql/download'));

        $this->assertSame('settings.backups.download', $zipRoute->getName());
        $this->assertSame('settings.backups.download', $sqlRoute->getName());
    }

    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
