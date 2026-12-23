<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageCompressor
{
    /**
     * يصغّر الصورة للعرض الأقصى المحدد (لو أكبر منه) ويعيد ترميزها JPEG بجودة عالية — نفس الجودة المرئية تقريبًا بحجم ملف أصغر بكثير.
     * يرجع المحتوى الأصلي بدون تعديل لو الملف مو صورة صالحة يقدر GD يقرأها.
     */
    public static function compress(string $binaryContent, int $maxWidth = 1600, int $quality = 82): string
    {
        $src = @imagecreatefromstring($binaryContent);
        if ($src === false) {
            return $binaryContent;
        }

        $width = imagesx($src);
        $height = imagesy($src);

        if ($width > $maxWidth) {
            $newHeight = (int) round($height * ($maxWidth / $width));
            $resized = imagecreatetruecolor($maxWidth, $newHeight);
            // خلفية بيضاء قبل الدمج عشان أي صورة أصلها شفاف (PNG) ما تطلع بخلفية سوداء بعد التحويل لـJPEG.
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
            imagedestroy($src);
            $src = $resized;
        }

        ob_start();
        imagejpeg($src, null, $quality);
        $result = ob_get_clean();
        imagedestroy($src);

        return $result !== false && $result !== '' ? $result : $binaryContent;
    }

    /**
     * يضغط ملف مرفوع فعليًا (UploadedFile) ويحفظه بالديسك، ويرجع المسار النسبي.
     */
    public static function compressAndStoreUpload(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $compressed = self::compress((string) file_get_contents($file->getRealPath()));
        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        Storage::disk($disk)->put($path, $compressed);

        return $path;
    }

    /**
     * يضغط محتوى صورة خام (مثلًا مُستلم من API) ويحفظه بالديسك، ويرجع المسار النسبي.
     */
    public static function compressAndStoreContent(string $binaryContent, string $directory, string $disk = 'public'): string
    {
        $compressed = self::compress($binaryContent);
        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        Storage::disk($disk)->put($path, $compressed);

        return $path;
    }
}
