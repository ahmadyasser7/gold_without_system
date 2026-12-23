<?php

namespace App\Support;

use App\Models\LineImage;
use Illuminate\Database\Eloquent\Model;

/**
 * قواعد تحقق مشتركة لأسطر القطع (فاتورة الشراء، سند العرض).
 *
 * - keep_image_ids كانت تُقبل لأي صورة بالمساحة (TenantRule::exists('line_images')) ثم يُعاد ربطها
 *   بالسطر الجديد = سحب صور مستند آخر. keepableImageIds تحصرها في صور أسطر المستند نفسه.
 * - pending_image_path كان يُقبل كأي نص ثم يُنقل من القرص العام ويُحذف مجلده (cleanupTempDirs)،
 *   فمسار مثل purchase-invoice-lines/x.jpg كان يمسح مجلد صور الفواتير كله.
 */
class PurchaseLineRules
{
    /** مسار صورة مؤقتة من استيراد الإكسل فقط: import-tmp/{uuid}/row-{n}.jpg */
    public const PENDING_IMAGE_PATH_REGEX = '/^import-tmp\/[0-9a-fA-F-]{36}\/row-\d+\.jpg$/';

    /**
     * معرّفات صور الأسطر المسموح الإبقاء عليها: صور أسطر هذا المستند فقط (فارغة عند الإنشاء).
     *
     * @return array<int, int>
     */
    public static function keepableImageIds(?Model $document, string $linesRelation = 'lines'): array
    {
        if (! $document) {
            return [];
        }

        $lines = $document->{$linesRelation}()->get(['id']);
        if ($lines->isEmpty()) {
            return [];
        }

        return LineImage::where('lineable_type', $lines->first()->getMorphClass())
            ->whereIn('lineable_id', $lines->pluck('id'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
