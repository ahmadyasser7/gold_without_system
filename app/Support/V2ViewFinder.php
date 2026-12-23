<?php

namespace App\Support;

use Illuminate\View\FileViewFinder;
use InvalidArgumentException;

/**
 * مُحدِّد عروض يفضّل نسخة التصميم الجديد (resources/views/v2/...) لمستخدمي V2 فقط، ويرجع للعرض
 * القديم إن لم توجد نسخة V2. لا يغيّر شيئًا لمستخدم V1 (الافتراضي). يستثني الطباعة/الPDF/البريد/الأخطاء.
 */
class V2ViewFinder extends FileViewFinder
{
    private const SKIP_PREFIXES = ['v2.', 'print.', 'pdf.', 'mail.', 'errors.', 'vendor.'];

    public function find($name)
    {
        if (ui_v2() && ! str_contains($name, '::') && ! $this->isSkipped($name)) {
            try {
                return parent::find('v2.'.$name);
            } catch (InvalidArgumentException) {
                // لا توجد نسخة V2 لهذه الصفحة بعد — نرجع للقديمة
            }
        }

        return parent::find($name);
    }

    private function isSkipped(string $name): bool
    {
        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
