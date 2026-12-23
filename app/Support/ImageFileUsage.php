<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * مسارات صور القطع تُنسخ بنفس الملف (بلا نسخ فعلي) بين صور القطعة وسطور فواتير الشراء وسندات العرض
 * ومنتجات المعارض والقطع المنسوخة منها. فحذف صورة من القطعة (قرار المالك 2026-12-02) يحذفها من كل
 * هذه الأماكن ثم يحذف الملف، والواجهة تنبّه قبل الحذف بالأماكن الأخرى وأعدادها.
 */
class ImageFileUsage
{
    /**
     * كل جدول/عمود يحمل مسار صورة. أي جدول صور جديد يجب أن يُضاف هنا
     * (يحرسه ItemImageRemovalTest: يفشل إن وُجد جدول *_images بعمود path غير مسجّل).
     *
     * @var array<string, string>
     */
    public const PATH_COLUMNS = [
        'jewelry_item_images' => 'path',
        'line_images' => 'path',
        'purchase_voucher_images' => 'path',
        'ai_image_generations' => 'generated_image_path',
    ];

    /**
     * الجداول التي تُحذف صفوفها عند حذف الصورة (نفس المسار بكل المساحات).
     * `purchase_voucher_images` خارجها عمدًا: صور السندات/الهوية على قرص خاص ومسارات مختلفة، فلا تُلمس أبدًا.
     * و`ai_image_generations` خارجها: سجل التوليد يحتفظ بصورته، ويبقى ملفها ما دام مسجَّلًا هناك.
     *
     * @var list<string>
     */
    public const CASCADE_TABLES = ['jewelry_item_images', 'line_images'];

    /** أسماء عرض أنواع الأسطر المرتبطة بصور `line_images`. */
    private const LINE_LABELS = [
        'ExhibitionProduct' => 'منتجات معارض',
        'PurchaseInvoiceLine' => 'أسطر فواتير شراء',
        'OfferVoucherLine' => 'أسطر سندات عرض',
    ];

    /** هل يستخدم أي صف (بأي مساحة عمل) هذا المسار؟ */
    public static function isUsed(string $path): bool
    {
        foreach (self::PATH_COLUMNS as $table => $column) {
            if (DB::table($table)->where($column, $path)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** يحذف الملف من القرص فقط إن لم يبقَ من يستخدمه. يرجع true إذا حُذف فعلًا. */
    public static function deleteIfUnused(string $path): bool
    {
        if ($path === '' || self::isUsed($path)) {
            return false;
        }

        return Storage::disk('public')->delete($path);
    }

    /**
     * يحذف كل صفوف الصور التي تشير لهذا المسار (قطع، أسطر فواتير/سندات، منتجات معارض) بكل المساحات بمعاملة واحدة،
     * ثم الملف إن لم يستخدمه سجل آخر (توليد ذكاء اصطناعي…).
     *
     * @return array{rows: array<string, int>, file_deleted: bool}
     */
    public static function purge(string $path): array
    {
        $rows = [];
        DB::transaction(function () use ($path, &$rows) {
            foreach (self::CASCADE_TABLES as $table) {
                $rows[$table] = DB::table($table)->where('path', $path)->delete();
            }
        });

        return ['rows' => $rows, 'file_deleted' => self::deleteIfUnused($path)];
    }

    /**
     * الأماكن الأخرى التي تستخدم كل صورة (غير صورتها نفسها)، باستعلامين فقط مهما كان عدد الصور.
     *
     * @param  iterable<\App\Models\JewelryItemImage>  $images
     * @return array<int, array{items: int, lines: array<string, int>}>  مفتاحها id الصورة؛ lines مفتاحها اسم الصنف المختصر للسطر
     */
    public static function otherUsages(iterable $images): array
    {
        $images = Collection::make($images);
        if ($images->isEmpty()) {
            return [];
        }

        $paths = $images->pluck('path')->unique()->values()->all();
        $itemRows = DB::table('jewelry_item_images')->whereIn('path', $paths)->get(['id', 'path'])->groupBy('path');
        $lineRows = DB::table('line_images')->whereIn('path', $paths)
            ->select('path', 'lineable_type', DB::raw('COUNT(*) as c'))->groupBy('path', 'lineable_type')->get()->groupBy('path');

        $out = [];
        foreach ($images as $image) {
            $lines = [];
            foreach ($lineRows->get($image->path, collect()) as $row) {
                $lines[class_basename($row->lineable_type)] = (int) $row->c;
            }
            $out[$image->id] = [
                'items' => $itemRows->get($image->path, collect())->where('id', '!=', $image->id)->count(),
                'lines' => $lines,
            ];
        }

        return $out;
    }

    /** إجمالي الأماكن الأخرى من نتيجة otherUsages لصورة واحدة. */
    public static function totalOthers(array $usage): int
    {
        return (int) ($usage['items'] ?? 0) + array_sum($usage['lines'] ?? []);
    }

    /** وصف عربي للأماكن الأخرى (للتنبيه). نص فارغ إن لم يوجد. مثال: «قطع أخرى: 1، منتجات معارض: 2». */
    public static function describe(array $usage): string
    {
        $parts = [];
        if (($usage['items'] ?? 0) > 0) {
            $parts[] = 'قطع أخرى: '.$usage['items'];
        }
        foreach ($usage['lines'] ?? [] as $type => $count) {
            $parts[] = (self::LINE_LABELS[$type] ?? 'أسطر مستندات أخرى').': '.$count;
        }

        return implode('، ', $parts);
    }
}
