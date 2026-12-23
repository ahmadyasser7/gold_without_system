<?php

namespace App\Support;

use App\Models\Workspace;

/**
 * مساحة العمل الحالية للطلب — تُضبط بواسطة ResolveWorkspace middleware. تُقرأ من
 * BelongsToWorkspace (app/Models/Concerns) لتفليتر/تعبئة workspace_id تلقائيًا على كل
 * الموديلات التشغيلية، بدون تبديل اتصال قاعدة بيانات فعلي.
 */
class CurrentWorkspace
{
    public static function get(): ?Workspace
    {
        return app()->bound('currentWorkspace') ? app('currentWorkspace') : null;
    }

    public static function set(?Workspace $workspace): void
    {
        app()->instance('currentWorkspace', $workspace);
    }

    public static function id(): ?int
    {
        return static::get()?->id;
    }
}
