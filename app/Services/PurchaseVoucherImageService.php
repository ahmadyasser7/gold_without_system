<?php

namespace App\Services;

use App\Models\PurchaseVoucher;
use App\Models\PurchaseVoucherImage;
use App\Support\ImageCompressor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * تخزين صور سندات الشراء بالقرص الخاص. صور الهوية يُولَّد لها نسخة مموّهة فعليًا بالخادم
 * (تصغير شديد ثم تكبير + Gaussian blur) — التمويه بـCSS وحده غير كافٍ لأن الأصل يوصل للمتصفح.
 */
class PurchaseVoucherImageService
{
    public function store(PurchaseVoucher $voucher, UploadedFile $file, string $kind, ?int $itemId, int $sortOrder): PurchaseVoucherImage
    {
        $directory = 'purchase-vouchers/'.$voucher->id;
        $path = ImageCompressor::compressAndStoreUpload($file, $directory, PurchaseVoucherImage::DISK);

        $blurredPath = null;
        if ($kind === PurchaseVoucherImage::KIND_ID) {
            $blurredPath = $this->storeBlurredCopy($path, $directory);
        }

        return $voucher->images()->create([
            'purchase_voucher_item_id' => $itemId,
            'kind' => $kind,
            'path' => $path,
            'blurred_path' => $blurredPath,
            'sort_order' => $sortOrder,
        ]);
    }

    public function delete(PurchaseVoucherImage $image): void
    {
        Storage::disk(PurchaseVoucherImage::DISK)->delete(array_filter([$image->path, $image->blurred_path]));
        $image->delete();
    }

    public function deleteAllFor(PurchaseVoucher $voucher): void
    {
        Storage::disk(PurchaseVoucherImage::DISK)->deleteDirectory('purchase-vouchers/'.$voucher->id);
    }

    private function storeBlurredCopy(string $sourcePath, string $directory): ?string
    {
        $binary = Storage::disk(PurchaseVoucherImage::DISK)->get($sourcePath);
        $src = $binary ? @imagecreatefromstring($binary) : false;
        if ($src === false) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $outWidth = min($width, 900);
        $outHeight = max(1, (int) round($height * ($outWidth / $width)));
        $tinyWidth = 18;
        $tinyHeight = max(1, (int) round($height * ($tinyWidth / $width)));

        $tiny = imagecreatetruecolor($tinyWidth, $tinyHeight);
        imagecopyresampled($tiny, $src, 0, 0, 0, 0, $tinyWidth, $tinyHeight, $width, $height);
        imagedestroy($src);

        $out = imagecreatetruecolor($outWidth, $outHeight);
        imagecopyresampled($out, $tiny, 0, 0, 0, 0, $outWidth, $outHeight, $tinyWidth, $tinyHeight);
        imagedestroy($tiny);

        for ($i = 0; $i < 6; $i++) {
            imagefilter($out, IMG_FILTER_GAUSSIAN_BLUR);
        }

        ob_start();
        imagejpeg($out, null, 70);
        $result = ob_get_clean();
        imagedestroy($out);

        if ($result === false || $result === '') {
            return null;
        }

        $path = trim($directory, '/').'/blurred-'.Str::uuid().'.jpg';
        Storage::disk(PurchaseVoucherImage::DISK)->put($path, $result);

        return $path;
    }
}
