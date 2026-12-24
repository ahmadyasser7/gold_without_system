<?php

namespace App\Support;

/**
 * تسلسل أرقام المستندات (البادئة-السنة-تسلسل): يكمل من آخر تسلسل للسنة في المساحة الحالية بأي بادئة،
 * فتغيير بادئة المساحة (مثل UWS-SI) لا يعيد العدّ من 000001. النطاق على المساحة يطبّقه BelongsToWorkspace.
 */
class DocumentSequence
{
    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    public static function last(string $model, string $column, int $year): int
    {
        return (int) $model::where($column, 'like', '%-'.$year.'-%')
            ->orderByDesc('id')->limit(500)->pluck($column)
            ->map(fn ($no) => preg_match('/-'.$year.'-(\d+)$/', (string) $no, $m) === 1 ? (int) $m[1] : 0)
            ->max();
    }
}
