<?php

namespace App\Support;

use App\Models\Employee;

/**
 * الموظف المطابق للحساب المسجّل دخوله داخل الـworkspace الحالية — يُضبط بواسطة
 * ResolveWorkspace middleware بعد ما يبدّل اتصال قاعدة البيانات. راجع warm-honking-pelican.md.
 */
class CurrentEmployee
{
    public static function get(): ?Employee
    {
        return app()->bound('currentEmployee') ? app('currentEmployee') : null;
    }

    public static function set(?Employee $employee): void
    {
        app()->instance('currentEmployee', $employee);
    }
}
