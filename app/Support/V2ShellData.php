<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Services\AlertService;
use App\Services\PagePermissionService;

/**
 * بيانات غلاف واجهة V2 (الشريط العلوي، قائمة الإعدادات، لوحة البحث الشامل Ctrl+Shift+F، التنبيهات والإشعارات).
 * كل ما يظهر هنا مُفلتر بصلاحيات الموظف الحالي بنفس قرار PagePermissionService::canAccessRoute.
 */
class V2ShellData
{
    /**
     * @param  array<int, array<string, mixed>>  $navigationGroups  ناتج NavigationRegistry::filterForEmployee
     * @return array<string, mixed>
     */
    public static function build(array $navigationGroups, bool $isMain): array
    {
        $employee = current_employee();
        $permissions = app(PagePermissionService::class);

        return [
            'v2Alerts' => app(AlertService::class)->buildForEmployee($employee),
            'v2Notes' => self::notes($employee, $permissions),
            'v2Palette' => self::palette($navigationGroups, $isMain),
            'v2Settings' => self::settings($isMain),
            'v2Role' => $employee?->is_admin ? 'مدير' : ($employee?->role?->name ?? 'موظف'),
        ];
    }

    /** آخر عمليات النظام (نفس سجل العمليات) لمن يملك صلاحية عرضه فقط. */
    private static function notes(?Employee $employee, PagePermissionService $permissions)
    {
        if (! $permissions->allows($employee, 'settings_activity_log', 'view')) {
            return collect();
        }

        return ActivityLog::with('employee')->latest('created_at')->limit(8)->get();
    }

    /** @return array<int, array{label:string, group:string, url:string}> */
    private static function palette(array $navigationGroups, bool $isMain): array
    {
        $out = [];
        $seen = [];
        $push = function (string $label, string $group, ?string $route) use (&$out, &$seen) {
            if (! $route || ! \Illuminate\Support\Facades\Route::has($route) || isset($seen[$route])) {
                return;
            }
            $seen[$route] = true;
            $out[] = ['label' => $label, 'group' => $group, 'url' => route($route)];
        };

        $push('لوحة التحكم', 'الرئيسية', 'dashboard');

        if ($isMain) {
            foreach ([
                ['شجرة الحسابات المجمعة', 'main.accounting.chart'],
                ['تقارير الفروع', 'main.reports.index'],
                ['المحلات والأفرع', 'main.shops.index'],
                ['تقارير الموظفين', 'main.employees.reports'],
            ] as [$label, $route]) {
                if (current_employee_can_route($route)) {
                    $push($label, 'الإدارة العامة', $route);
                }
            }
        }

        foreach ($navigationGroups as $group) {
            if (! ($group['effective_visible'] ?? false)) {
                continue;
            }
            if (! empty($group['route']) && empty($group['items'])) {
                $push($group['label'], 'الأقسام', $group['route']);
            }
            foreach ($group['items'] as $item) {
                if ($item['visible'] ?? false) {
                    $push($item['label'], $group['label'], $item['route']);
                }
            }
        }

        foreach (self::settings($isMain) as $row) {
            if (! empty($row['route'])) {
                $push($row['label'], 'الإعدادات', $row['route']);
            }
        }

        return $out;
    }

    /** @return array<int, array{label:string, route:?string, url:?string, sep?:bool}> */
    public static function settings(bool $isMain): array
    {
        $candidates = $isMain
            ? [
                ['إدارة مساحات العمل', 'workspaces.choose'],
                ['تخصيص الطباعة', 'settings.printing'],
            ]
            : [
                ['الإعدادات العامة', 'settings.general'],
                ['ترتيب شريط التنقل', 'settings.navigation'],
                ['ترقيم المستندات', 'settings.numbering'],
                ['افتراضيات البيع والدفع', 'settings.sales-defaults'],
                ['تخصيص الطباعة', 'settings.printing'],
                ['أنواع البطاقات', 'settings.card-types.index'],
                ['تصميم كروت القطع', 'settings.card-designs.index'],
                ['الطابعات', 'settings.printers.index'],
                ['سجل العمليات', 'settings.activity-log'],
                ['توليد الصور بالذكاء الاصطناعي', 'settings.ai-image-generation'],
                ['المميزات', 'settings.features'],
                ['النسخ الاحتياطي', 'settings.backups'],
            ];

        $rows = [];
        foreach ($candidates as [$label, $route]) {
            if (in_array($route, ['settings.features', 'settings.backups'], true) && ! current_employee()?->is_admin) {
                continue; // للمدير فقط كما بالقائمة القديمة
            }
            if (\Illuminate\Support\Facades\Route::has($route) && current_employee_can_route($route)) {
                $rows[] = ['label' => $label, 'route' => $route, 'url' => route($route)];
            }
        }

        return $rows;
    }
}
