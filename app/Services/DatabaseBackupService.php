<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use ZipArchive;

class DatabaseBackupService
{
    /**
     * سياسة الحفظ عند إنشاء نسخة جديدة:
     *  - كل نسخ الشهر الحالي تبقى (يومية).
     *  - كل شهر منتهٍ من السنة الحالية لا تبقى منه إلا آخر نسخة فيه.
     *  - عند دخول سنة جديدة تُدمج لقطات السنة المنتهية الشهرية في ملف واحد يُسمّى بسنته
     *    (backup_{السنة}-12-31_235959_yearly.zip) ويُحفظ دائمًا، وتُحذف اللقطات الشهرية المدموجة.
     */
    private const TIMEZONE = 'Asia/Riyadh';

    private const FILENAME_PATTERN = '/^backup_(\d{4}-\d{2}-\d{2})_(\d{6})_(manual|scheduled|pre_restore|yearly)\.(zip|sql)$/';

    public function backupsPath(): string
    {
        return storage_path('app/backups');
    }

    public function uploadedFilesPath(): string
    {
        return storage_path('app/public');
    }

    public function isMysql(): bool
    {
        return DB::connection('workspace')->getDriverName() === 'mysql';
    }

    public function isAvailable(): bool
    {
        return collect($this->databaseConnections())
            ->every(fn (string $connection) => DB::connection($connection)->getDriverName() === 'mysql')
            && class_exists(ZipArchive::class);
    }

    /**
     * @return array<int, array{filename:string,size:int,created_at:Carbon,trigger:string,format:string,includes_files:bool,files_count:int}>
     */
    public function list(): array
    {
        $files = glob($this->backupsPath().'/backup_*.*') ?: [];
        rsort($files);

        return array_values(array_filter(array_map(function (string $path) {
            $filename = basename($path);
            if (! preg_match(self::FILENAME_PATTERN, $filename, $matches)) {
                return null;
            }

            $format = $matches[4];
            $info = $format === 'zip' ? $this->archiveInfo($path) : ['includes_files' => false, 'files_count' => 0];

            return [
                'filename' => $filename,
                'size' => filesize($path) ?: 0,
                'created_at' => Carbon::createFromFormat('Y-m-d_His', $matches[1].'_'.$matches[2], self::TIMEZONE),
                'trigger' => $matches[3],
                'format' => $format,
                'includes_files' => $info['includes_files'],
                'files_count' => $info['files_count'],
            ];
        }, $files)));
    }

    public function validateFilename(string $filename): void
    {
        if (! preg_match(self::FILENAME_PATTERN, $filename)) {
            throw new RuntimeException('اسم ملف النسخة الاحتياطية غير صالح.');
        }
    }

    public function pathFor(string $filename): string
    {
        $this->validateFilename($filename);

        return $this->backupsPath().'/'.$filename;
    }

    public function create(string $trigger = 'manual'): string
    {
        if (! $this->isMysql()) {
            throw new RuntimeException('النسخ الاحتياطي مدعوم فقط على قاعدة بيانات MySQL — الاتصال الحالي "'.DB::connection()->getDriverName().'".');
        }
        if (collect($this->databaseConnections())->contains(fn (string $connection) => DB::connection($connection)->getDriverName() !== 'mysql')) {
            throw new RuntimeException('يجب أن تكون قاعدة التشغيل والقاعدة المركزية من نوع MySQL لإنشاء نسخة كاملة.');
        }
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('إضافة ZIP غير مفعّلة في PHP على السيرفر. فعّل php-zip ثم أعد المحاولة.');
        }
        if (! in_array($trigger, ['manual', 'scheduled', 'pre_restore'], true)) {
            throw new RuntimeException('نوع نسخة احتياطية غير معروف.');
        }

        $this->ensureBackupsDirectory();
        $filename = 'backup_'.now(self::TIMEZONE)->format('Y-m-d_His')."_{$trigger}.zip";
        $path = $this->backupsPath().'/'.$filename;
        $temporarySqlFiles = [];

        try {
            foreach ($this->databaseConnections() as $archiveName => $connection) {
                $temporarySqlFiles[$archiveName] = $this->backupsPath().'/.'.Str::uuid().'.sql';
                $this->writeDatabaseDump($temporarySqlFiles[$archiveName], $connection);
            }
            $this->writeArchive($path, $temporarySqlFiles, $trigger);
            if (! is_file($path) || filesize($path) === 0) {
                throw new RuntimeException('تم إنشاء ملف نسخة احتياطية فارغ.');
            }
            $this->pruneOldBackups();
        } catch (\Throwable $exception) {
            @unlink($path);
            throw new RuntimeException('فشل إنشاء النسخة الاحتياطية: '.$exception->getMessage(), 0, $exception);
        } finally {
            foreach ($temporarySqlFiles as $temporarySql) {
                @unlink($temporarySql);
            }
        }

        return $filename;
    }

    /**
     * يسترجع قاعدة البيانات والملفات المرفوعة، بعد أخذ نسخة أمان للحالة الحالية.
     */
    public function restore(string $filename): string
    {
        if (str_contains($filename, '_yearly.')) {
            throw new RuntimeException('هذه نسخة سنوية مجمّعة تحوي لقطات الأشهر. نزّلها وفك ضغطها ثم أعد اللقطة الشهرية المطلوبة إلى مجلد النسخ لاسترجاعها.');
        }

        $this->validateFilename($filename);
        if (! $this->isMysql()) {
            throw new RuntimeException('الاسترجاع مدعوم فقط على قاعدة بيانات MySQL.');
        }

        $path = $this->pathFor($filename);
        if (! is_file($path)) {
            throw new RuntimeException('ملف النسخة الاحتياطية غير موجود.');
        }

        $temporaryDirectory = null;
        if (str_ends_with($filename, '.zip')) {
            [$sqlDumps, $temporaryDirectory] = $this->readAndValidateArchive($path);
        } else {
            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException('تعذّر قراءة ملف النسخة الاحتياطية.');
            }
            $sqlDumps = ['database' => $sql];
        }

        foreach (array_keys($sqlDumps) as $archiveName) {
            $connection = $archiveName === 'central' ? 'central' : 'workspace';
            if (DB::connection($connection)->getDriverName() !== 'mysql') {
                throw new RuntimeException("اتصال {$connection} الحالي ليس MySQL ولا يمكن استرجاعه.");
            }
        }

        $safetyFilename = $this->create('pre_restore');

        try {
            foreach ($sqlDumps as $archiveName => $sql) {
                $connection = $archiveName === 'central' ? 'central' : 'workspace';
                $this->restoreDatabaseSql($sql, $connection);
            }
            if ($temporaryDirectory !== null) {
                $this->replaceUploadedFiles($temporaryDirectory.'/files');
            }
        } finally {
            if ($temporaryDirectory !== null) {
                $this->deleteDirectory($temporaryDirectory);
            }
        }

        return $safetyFilename;
    }

    public function delete(string $filename): void
    {
        $path = $this->pathFor($filename);
        if (is_file($path) && ! unlink($path)) {
            throw new RuntimeException('تعذّر حذف ملف النسخة الاحتياطية.');
        }
    }

    private function ensureBackupsDirectory(): void
    {
        if (! is_dir($this->backupsPath()) && ! mkdir($this->backupsPath(), 0755, true) && ! is_dir($this->backupsPath())) {
            throw new RuntimeException('تعذّر إنشاء مجلد النسخ الاحتياطية.');
        }
    }

    /** @return array<string, string> archive filename without extension => Laravel connection */
    private function databaseConnections(): array
    {
        $connections = ['database' => 'workspace'];
        $workspace = config('database.connections.workspace');
        $central = config('database.connections.central');
        $identityKeys = ['driver', 'url', 'host', 'port', 'database', 'username', 'unix_socket'];

        $workspaceIdentity = array_intersect_key($workspace, array_flip($identityKeys));
        $centralIdentity = array_intersect_key($central, array_flip($identityKeys));

        if ($workspaceIdentity !== $centralIdentity) {
            $connections['central'] = 'central';
        }

        return $connections;
    }

    private function writeDatabaseDump(string $path, string $connectionName): void
    {
        $connection = DB::connection($connectionName);
        $pdo = $connection->getPdo();
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('تعذّر إنشاء ملف قاعدة البيانات المؤقت.');
        }

        try {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->beginTransaction();
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = array_map(fn (array $row) => array_values($row)[0], $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_ASSOC));

            foreach ($tables as $table) {
                $escapedTable = str_replace('`', '``', $table);
                $createRow = $pdo->query('SHOW CREATE TABLE `'.$escapedTable.'`')->fetch(PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? null;
                if (! $createSql) {
                    continue;
                }

                fwrite($handle, "DROP TABLE IF EXISTS `{$escapedTable}`;\n{$createSql};\n\n");
                $columns = null;
                foreach ($connection->table($table)->cursor() as $row) {
                    $row = (array) $row;
                    $columns ??= array_keys($row);
                    $values = array_map(fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), array_values($row));
                    fwrite($handle, 'INSERT INTO `'.$escapedTable.'` (`'.implode('`, `', $columns).'`) VALUES ('.implode(', ', $values).");\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        } finally {
            fclose($handle);
        }
    }

    /** @param array<string, string> $sqlPaths */
    private function writeArchive(string $path, array $sqlPaths, string $trigger): void
    {
        $zip = new ZipArchive;
        $result = $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($result !== true) {
            throw new RuntimeException('تعذّر فتح ملف ZIP للكتابة (رمز '.$result.').');
        }

        $filesCount = 0;
        $failed = null;
        try {
            foreach ($sqlPaths as $archiveName => $sqlPath) {
                if (! $zip->addFile($sqlPath, $archiveName.'.sql')) {
                    throw new RuntimeException('تعذّرت إضافة قاعدة البيانات '.$archiveName.' إلى ملف النسخة.');
                }
            }

            $source = $this->uploadedFilesPath();
            if (is_dir($source)) {
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) {
                    if (! $file->isFile() || $file->isLink()) {
                        continue;
                    }
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
                    if (! $zip->addFile($file->getPathname(), 'files/'.$relative)) {
                        throw new RuntimeException('تعذّرت إضافة الملف '.$relative.' إلى النسخة.');
                    }
                    $filesCount++;
                }
            }

            $manifest = json_encode([
                'version' => 1,
                'created_at' => now(self::TIMEZONE)->toIso8601String(),
                'trigger' => $trigger,
                'includes' => ['database', 'uploaded_files'],
                'databases' => array_keys($sqlPaths),
                'files_count' => $filesCount,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $zip->addFromString('manifest.json', $manifest);
        } catch (\Throwable $exception) {
            $failed = $exception;
        }

        if (! $zip->close() && $failed === null) {
            $failed = new RuntimeException('تعذّر إغلاق ملف ZIP بعد الكتابة.');
        }
        if ($failed !== null) {
            throw $failed;
        }
    }

    /** @return array{includes_files:bool,files_count:int} */
    private function archiveInfo(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['includes_files' => true, 'files_count' => 0];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['includes_files' => true, 'files_count' => 0];
        }

        try {
            $manifest = $zip->getFromName('manifest.json');
            $data = $manifest === false ? [] : (json_decode($manifest, true) ?: []);

            return [
                'includes_files' => in_array('uploaded_files', $data['includes'] ?? [], true),
                'files_count' => (int) ($data['files_count'] ?? 0),
            ];
        } finally {
            $zip->close();
        }
    }

    /** @return array{0:array<string, string>,1:string} */
    private function readAndValidateArchive(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('إضافة ZIP غير مفعّلة في PHP على السيرفر.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('تعذّر فتح ملف النسخة الاحتياطية.');
        }

        $temporaryDirectory = storage_path('app/.backup-restore-'.Str::uuid());
        $filesDirectory = $temporaryDirectory.'/files';
        if (! mkdir($filesDirectory, 0755, true) && ! is_dir($filesDirectory)) {
            $zip->close();
            throw new RuntimeException('تعذّر تجهيز مجلد الاسترجاع المؤقت.');
        }

        try {
            $databaseSql = $zip->getFromName('database.sql');
            if ($databaseSql === false || trim($databaseSql) === '') {
                throw new RuntimeException('ملف ZIP لا يحتوي على قاعدة بيانات صالحة.');
            }
            $sqlDumps = ['database' => $databaseSql];
            $centralSql = $zip->getFromName('central.sql');
            if ($centralSql !== false && trim($centralSql) !== '') {
                $sqlDumps['central'] = $centralSql;
            }

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($index));
                if (! str_starts_with($entry, 'files/') || str_ends_with($entry, '/')) {
                    continue;
                }

                $relative = substr($entry, 6);
                if ($relative === '' || str_contains('/'.$relative, '/../') || str_starts_with($relative, '/')) {
                    throw new RuntimeException('ملف النسخة يحتوي على مسار غير آمن.');
                }

                $destination = $filesDirectory.'/'.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (! is_dir(dirname($destination)) && ! mkdir(dirname($destination), 0755, true) && ! is_dir(dirname($destination))) {
                    throw new RuntimeException('تعذّر تجهيز مجلدات الملفات المسترجعة.');
                }

                $input = $zip->getStream($entry);
                $output = fopen($destination, 'wb');
                if ($input === false || $output === false) {
                    throw new RuntimeException('تعذّر استخراج أحد ملفات النسخة.');
                }
                stream_copy_to_stream($input, $output);
                fclose($input);
                fclose($output);
            }

            return [$sqlDumps, $temporaryDirectory];
        } catch (\Throwable $exception) {
            $this->deleteDirectory($temporaryDirectory);
            throw $exception;
        } finally {
            $zip->close();
        }
    }

    private function restoreDatabaseSql(string $sql, string $connectionName): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($this->splitStatements($this->stripComments($sql)) as $statement) {
                $pdo->exec($statement);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function replaceUploadedFiles(string $restoredFilesPath): void
    {
        if (! is_dir($restoredFilesPath)) {
            throw new RuntimeException('ملفات النسخة المسترجعة غير مكتملة.');
        }

        $current = $this->uploadedFilesPath();
        $previous = storage_path('app/.backup-files-previous-'.Str::uuid());
        if (is_dir($current) && ! rename($current, $previous)) {
            throw new RuntimeException('تعذّر حفظ الملفات الحالية مؤقتًا قبل الاسترجاع.');
        }

        try {
            if (! rename($restoredFilesPath, $current)) {
                throw new RuntimeException('تعذّر تثبيت الملفات المسترجعة.');
            }
            $this->deleteDirectory($previous);
        } catch (\Throwable $exception) {
            if (! is_dir($current) && is_dir($previous)) {
                @rename($previous, $current);
            }
            throw $exception;
        }
    }

    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($path);
    }

    private function pruneOldBackups(): void
    {
        $files = array_values(array_filter(glob($this->backupsPath().'/backup_*.*') ?: [], fn (string $path) => preg_match(self::FILENAME_PATTERN, basename($path))));
        // اسم الملف يبدأ بالتاريخ والوقت فالترتيب التنازلي بالاسم = الأحدث أولًا.
        usort($files, fn (string $a, string $b) => strcmp(basename($b), basename($a)));

        $currentMonth = now(self::TIMEZONE)->format('Y-m');
        $currentYear = substr($currentMonth, 0, 4);
        $keep = [];
        $monthly = [];
        foreach ($files as $path) {
            preg_match(self::FILENAME_PATTERN, basename($path), $m);
            if ($m[3] === 'yearly') {
                $keep[] = $path;

                continue;
            }

            $month = substr($m[1], 0, 7);
            if ($month === $currentMonth) {
                $keep[] = $path;
            } elseif (! isset($monthly[$month])) {
                // أول ملف يُصادف في شهر منتهٍ هو الأحدث فيه = آخر نسخة بالشهر.
                $monthly[$month] = $path;
            }
        }

        $keepMonthly = [];
        $previousYears = [];
        foreach ($monthly as $month => $path) {
            if (substr($month, 0, 4) === $currentYear) {
                $keepMonthly[] = $path;
            } else {
                $previousYears[substr($month, 0, 4)][] = $path;
            }
        }

        foreach ($previousYears as $year => $paths) {
            if ($this->bundleYear((string) $year, $paths)) {
                continue;
            }
            // تعذّر الدمج: تبقى اللقطات الشهرية كما هي بدل أن نفقدها.
            array_push($keepMonthly, ...$paths);
        }

        $keep = array_merge($keep, $keepMonthly);
        foreach (array_diff($files, $keep) as $old) {
            @unlink($old);
        }
    }

    /**
     * يدمج اللقطات الشهرية لسنة منتهية في ملف واحد باسم السنة (التخزين دون إعادة ضغط لأن الملفات مضغوطة أصلًا).
     * عند النجاح تُحذف اللقطات المدموجة، وتُرجَع true.
     *
     * @param  array<int, string>  $paths
     */
    private function bundleYear(string $year, array $paths): bool
    {
        $bundle = $this->backupsPath().'/backup_'.$year.'-12-31_235959_yearly.zip';
        $zip = new ZipArchive;
        if ($zip->open($bundle, ZipArchive::CREATE) !== true) {
            return false;
        }

        try {
            foreach ($paths as $path) {
                if (! $zip->addFile($path, basename($path))) {
                    throw new RuntimeException('تعذّرت إضافة '.basename($path));
                }
                $zip->setCompressionName(basename($path), ZipArchive::CM_STORE);
            }
        } catch (\Throwable) {
            $zip->unmodify(0);
            $zip->close();

            return false;
        }

        if (! $zip->close() || ! is_file($bundle) || filesize($bundle) === 0) {
            return false;
        }

        foreach ($paths as $path) {
            @unlink($path);
        }

        return true;
    }

    private function stripComments(string $sql): string
    {
        $lines = array_filter(explode("\n", $sql), fn (string $line) => ! str_starts_with(ltrim($line), '--'));

        return implode("\n", $lines);
    }

    /** @return iterable<string> */
    private function splitStatements(string $sql): iterable
    {
        $length = strlen($sql);
        $buffer = '';
        $inString = false;
        $quoteChar = '';

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $buffer .= $char;
            if ($inString) {
                if ($char === '\\' && $i + 1 < $length) {
                    $buffer .= $sql[++$i];

                    continue;
                }
                if ($char === $quoteChar) {
                    $inString = false;
                }

                continue;
            }
            if ($char === "'" || $char === '"' || $char === '`') {
                $inString = true;
                $quoteChar = $char;

                continue;
            }
            if ($char === ';') {
                $statement = trim(substr($buffer, 0, -1));
                $buffer = '';
                if ($statement !== '') {
                    yield $statement;
                }
            }
        }

        if (($remaining = trim($buffer)) !== '') {
            yield $remaining;
        }
    }
}
