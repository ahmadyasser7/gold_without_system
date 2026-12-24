<?php

namespace App\Support;

use Illuminate\Contracts\View\View;

/**
 * نوافذ V2: كل نافذة صفحة داخل iframe بمضيف (v2.windows) يحمل الشريط العلوي. المتصفح يرسل Sec-Fetch-Dest: iframe لطلب صفحة الـ iframe،
 * فلا حاجة لبناء بيانات الشريط (تنبيهات/إشعارات/قائمة التنقل/لوحة البحث) لها. يُتجاوز فقط لغلاف V2 نفسه — صفحة قديمة (V1) داخل iframe تحتاج بياناتها كاملة.
 */
class V2Frame
{
    public static function isFrameRequest(): bool
    {
        return config('ui.v2_windows') && request()->header('Sec-Fetch-Dest') === 'iframe';
    }

    public static function skipsShell(View $view): bool
    {
        if (! self::isFrameRequest() || ! ui_v2()) {
            return false;
        }

        return str_contains(str_replace('\\', '/', (string) $view->getPath()), '/views/v2/layouts/');
    }
}
