<?php

namespace App\Support;

/** أنواع وثيقة العميل — المصدر الوحيد لبطاقة العميل وفاتورة البيع وعرض السعر والطباعة. */
class IdentityTypes
{
    public const LABELS = [
        'national_id' => 'هوية وطنية',
        'iqama' => 'هوية مقيم',
        'gcc_id' => 'هوية خليجية',
        'passport' => 'جواز سفر',
    ];

    /**
     * أنواع مساحة العمل الحالية: «هوية خليجية» لمساحة «وزن بدون مخزون» وحدها،
     * وغيرها على الأنواع الثلاثة السابقة بتسمية «هوية مقيم».
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return current_workspace_is_no_stock()
            ? self::LABELS
            : array_diff_key(self::LABELS, ['gcc_id' => true]);
    }

    public static function rule(): string
    {
        return 'in:'.implode(',', array_keys(self::labels()));
    }

    /** «هوية مقيم — 2123456789»، أو null لو لا يوجد رقم. */
    public static function describe(?string $type, ?string $number): ?string
    {
        if (blank($number)) {
            return null;
        }

        return isset(self::LABELS[$type]) ? self::LABELS[$type].' — '.$number : $number;
    }
}
