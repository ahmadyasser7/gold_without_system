<?php

namespace App\Support;

/**
 * تبويبات نوع السطر في «إنشاء فاتورة شراء» V2: «قطعة» و«ذهب بالوزن».
 *
 * المكان الوحيد الذي يقرّر ظهورها: حاليًا يظهر التبويبان دائمًا. خطة أنواع مساحة العمل
 * (قطع / وزن / وزن بدون مخزون) قيد الاستقصاء — عند اعتمادها يُعدَّل هذا الكلاس فقط
 * (الواجهة والخادم يقرآن منه ولا يفترضان أي شرط آخر).
 */
class PurchaseLineTabs
{
    /** التبويبات الظاهرة بالترتيب: item = قطعة مفردة، pool = ذهب بالوزن. */
    public static function visible(): array
    {
        return ['item', 'pool'];
    }

    /** التبويب الافتراضي للسطر الجديد (مساحة «الوزن» كانت تبدأ بـ«ذهب بالوزن»). */
    public static function default(): string
    {
        $visible = self::visible();
        $preferred = current_workspace_is_weight() ? 'pool' : 'item';

        return in_array($preferred, $visible, true) ? $preferred : ($visible[0] ?? 'item');
    }
}
