<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * يحوّل صفحة HTML (صفحات الطباعة الحالية) إلى PDF بمتصفح كروم بلا واجهة، فيطابق الـPDF شكل الطباعة تمامًا
 * (فلكس/زوم/خطوط عربية) بدل مكتبة PDF تدعم جزءًا من CSS. المسار من PDF_CHROME_BINARY أو يُكتشف تلقائيًا.
 */
class HtmlToPdfService
{
    /** @return list<string> */
    private function candidates(): array
    {
        return array_values(array_filter([
            config('services.pdf.chrome_binary'),
            '/usr/bin/google-chrome',
            '/usr/bin/chromium-browser',
            '/usr/bin/chromium',
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        ]));
    }

    public function binary(): ?string
    {
        foreach ($this->candidates() as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public function available(): bool
    {
        return $this->binary() !== null;
    }

    /** @throws RuntimeException */
    public function render(string $html): string
    {
        $binary = $this->binary() ?? throw new RuntimeException('لا يوجد متصفح لتوليد PDF على هذا السيرفر.');

        $dir = storage_path('app/pdf-tmp/'.bin2hex(random_bytes(8)));
        if (! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('تعذّر إنشاء مجلد التوليد المؤقت.');
        }

        try {
            $source = $dir.DIRECTORY_SEPARATOR.'page.html';
            $target = $dir.DIRECTORY_SEPARATOR.'page.pdf';
            file_put_contents($source, $html);

            $process = new Process([
                $binary,
                '--headless=new',
                '--no-sandbox',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--no-pdf-header-footer',
                '--virtual-time-budget=8000',
                '--user-data-dir='.$dir.DIRECTORY_SEPARATOR.'profile',
                '--print-to-pdf='.$target,
                'file:///'.ltrim(str_replace('\\', '/', $source), '/'),
            ]);
            $process->setTimeout(90);
            $process->run();

            if (! is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('فشل توليد ملف PDF.');
            }

            return (string) file_get_contents($target);
        } finally {
            $this->deleteDirectory($dir);
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
