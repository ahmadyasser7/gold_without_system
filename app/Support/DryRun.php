<?php

namespace App\Support;

/**
 * وضع «محاكاة بحتة»: أثناء تشغيل الدالة داخل DryRun::run() تتحوّل نقاط الكتابة الخفيّة التي تستعملها مسارات القراءة
 * (إنشاء سجل إعدادات افتراضي، إنشاء مستودع، إلخ) من «أنشئ إن لم يوجد» إلى «اقرأ فقط». تُستعمل في معاينة القيد
 * (SalesInvoiceController::entryPreview) كي لا يُكتب أي صف في قاعدة البيانات.
 */
class DryRun
{
    private static int $depth = 0;

    public static function active(): bool
    {
        return self::$depth > 0;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    public static function run(\Closure $callback)
    {
        self::$depth++;
        try {
            return $callback();
        } finally {
            self::$depth--;
        }
    }
}
