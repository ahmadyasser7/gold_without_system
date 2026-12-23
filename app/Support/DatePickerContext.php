<?php

namespace App\Support;

use App\Models\AccountingFiscalYear;
use Illuminate\Support\Facades\Cache;

/**
 * معطيات يحتاجها منتقي التواريخ (resources/js/date-picker.js) من السيرفر:
 * حدود السنة المالية الحالية لمساحة العمل لاختصار «السنة المالية» في نوافذ اختيار المدى.
 * يُقرأ مرة كل ١٠ دقائق لكل مساحة، وأي فشل (جدول غير موجود/لا مساحة) يعني لا اختصار ولا يكسر الصفحة.
 */
class DatePickerContext
{
    /** «Y-m-d|Y-m-d» للسنة المالية المفتوحة الأحدث، أو null. */
    public static function fiscalRange(): ?string
    {
        $workspaceId = CurrentWorkspace::id();
        if (! $workspaceId) {
            return null;
        }

        try {
            return Cache::remember("dp-fiscal-{$workspaceId}", 600, function () {
                $year = AccountingFiscalYear::query()
                    ->where('status', 'open')
                    ->whereDate('starts_on', '<=', now()->addDay()->toDateString())
                    ->orderByDesc('starts_on')
                    ->first(['starts_on', 'ends_on']);

                return $year ? $year->starts_on->toDateString().'|'.$year->ends_on->toDateString() : '';
            }) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
