<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Role;
use App\Models\Workspace;
use App\Support\NoStockWorkspace;
use Illuminate\Support\Str;

class PagePermissionService
{
    /**
     * صفحات «وزن بدون مخزون» (مفتاح no_stock_only) لا تظهر صلاحياتها في غيرها، والصفحات المحجوبة
     * فيها (مخزون ومشتريات ومعارض…) لا تظهر صلاحياتها داخلها.
     */
    public function pages(?Workspace $workspace = null): array
    {
        $noStock = $workspace ? $workspace->isNoStockKind() : current_workspace_is_no_stock();

        return array_filter(
            config('page_permissions.pages', []),
            fn (array $page) => $noStock
                ? ! collect($page['prefixes'] ?? [])->every(fn (string $prefix) => NoStockWorkspace::isBlockedRoute($prefix))
                : ! ($page['no_stock_only'] ?? false),
        );
    }

    public function groups(): array
    {
        return config('page_permissions.groups', []);
    }

    public function actions(): array
    {
        return config('page_permissions.actions', []);
    }

    /**
     * يحل اسم راوت لصفحة+إجراء بناءً على كتالوج التهيئة. يرجع null لو الراوت خارج الكتالوج
     * (يُترك مسموحًا دائمًا — راجع config/page_permissions.php).
     */
    public function resolve(?string $routeName): ?array
    {
        if (! $routeName) {
            return null;
        }

        $pageKey = null;
        $bestPrefixLength = -1;

        foreach ($this->pages() as $key => $page) {
            foreach ($page['prefixes'] ?? [] as $prefix) {
                if (Str::startsWith($routeName, $prefix) && strlen($prefix) > $bestPrefixLength) {
                    $pageKey = $key;
                    $bestPrefixLength = strlen($prefix);
                }
            }
        }

        if (! $pageKey) {
            return null;
        }

        $lastSegment = Str::afterLast($routeName, '.');
        $action = config('page_permissions.action_suffixes.'.$lastSegment)
            ?? config('page_permissions.default_action', 'view');

        return ['page_key' => $pageKey, 'action' => $action];
    }

    public function alwaysAllowed(?string $routeName): bool
    {
        if (! $routeName) {
            return false;
        }

        foreach (config('page_permissions.always_allowed_routes', []) as $allowed) {
            if ($routeName === $allowed || Str::is($allowed, $routeName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * يتحقق هل لدى الموظف أي منح صلاحيات محفوظ. عدم وجود منح يعني منع الوصول
     * للصفحات المفهرسة، وليس فتحها افتراضيًا.
     */
    public function hasAnyConfigured(Employee $employee): bool
    {
        if ($employee->pagePermissions()->exists()) {
            return true;
        }

        return (bool) $employee->role?->pagePermissions()->exists();
    }

    /**
     * قرار السماح النهائي لموظف (أو لغياب موظف) على صفحة+إجراء — نفس قرار canAccessRoute()
     * الذي يفرضه middleware CheckPagePermission على صفحة مفهرسة: المدير مسموح، والموظف بلا أي
     * صلاحيات مُهيّأة ممنوع، وغيرهما يحتاج الإجراء صراحةً.
     *
     * هذا هو المصدر الوحيد للقرار — الـmiddleware والواجهات (مثل إظهار زر تعديل فاتورة
     * مُرحّلة) يستدعونه معًا حتى لا ينحرف ما تُظهره الواجهة عن ما يسمح به الخادم.
     */
    public function allows(?Employee $employee, string $pageKey, string $action): bool
    {
        if (! $employee || $employee->is_admin) {
            return true;
        }

        return $this->hasAnyConfigured($employee) && $this->can($employee, $pageKey, $action);
    }

    /**
     * صلاحيات الموظف الفعلية = صلاحيات دوره (الأساس) + أي صلاحيات إضافية خاصة به
     * (تُضاف فوق الدور، ما تلغي منه شي) — أي مصدر يمنح الإجراء يكفي.
     */
    public function can(Employee $employee, string $pageKey, string $action): bool
    {
        $employeeRow = $employee->pagePermissions()->where('page_key', $pageKey)->first();
        if ($employeeRow && in_array($action, $employeeRow->actions ?? [], true)) {
            return true;
        }

        $roleRow = $employee->role?->pagePermissions()->where('page_key', $pageKey)->first();

        return (bool) ($roleRow && in_array($action, $roleRow->actions ?? [], true));
    }

    public function canAccessRoute(?Employee $employee, ?string $routeName): bool
    {
        if (! $employee || $employee->is_admin || $this->alwaysAllowed($routeName)) {
            return true;
        }

        $resolved = $this->resolve($routeName);

        if (! $resolved) {
            return ! (bool) config('page_permissions.deny_unmapped_routes', true);
        }

        if (! $this->hasAnyConfigured($employee)) {
            return false;
        }

        return $this->can($employee, $resolved['page_key'], $resolved['action']);
    }

    public function roleHasAnyConfigured(Role $role): bool
    {
        return $role->pagePermissions()->exists();
    }

    public function roleCan(Role $role, string $pageKey, string $action): bool
    {
        $row = $role->pagePermissions()->where('page_key', $pageKey)->first();

        return (bool) ($row && in_array($action, $row->actions ?? [], true));
    }
}
