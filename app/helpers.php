<?php

use App\Models\Employee;
use App\Models\Workspace;
use App\Services\PagePermissionService;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;

if (! function_exists('current_employee')) {
    /**
     * الموظف المطابق للحساب المسجّل دخوله داخل الـworkspace الحالية — بديل عن
     * Auth::user()/Auth::id() بكل كود التطبيق (اللي صار Auth::user() فيه يرجّع
     * Account مركزي، مو Employee). راجع warm-honking-pelican.md.
     */
    function current_employee(): ?Employee
    {
        return CurrentEmployee::get();
    }
}

if (! function_exists('current_workspace')) {
    function current_workspace(): ?Workspace
    {
        return CurrentWorkspace::get();
    }
}

if (! function_exists('current_workspace_is_weight')) {
    function current_workspace_is_weight(): bool
    {
        return current_workspace()?->isWeightKind() ?? false;
    }
}

if (! function_exists('current_workspace_is_no_stock')) {
    function current_workspace_is_no_stock(): bool
    {
        return current_workspace()?->isNoStockKind() ?? false;
    }
}

if (! function_exists('workspace_display_name')) {
    function workspace_display_name(): string
    {
        $workspace = current_workspace();

        if (! $workspace) {
            return current_employee()?->name ?? auth()->user()->name;
        }

        return $workspace->isMain() ? 'الحساب ' . $workspace->name : $workspace->name;
    }
}

if (! function_exists('zatca_settings_allowed')) {
    /** تاب «الربط مع زاتكا» للمطوّر فقط: بريد الحساب الحالي ضمن `config('zatca.settings_emails')`. */
    function zatca_settings_allowed(): bool
    {
        $email = strtolower((string) auth()->user()?->email);

        return $email !== '' && in_array($email, (array) config('zatca.settings_emails', []), true);
    }
}

if (! function_exists('current_employee_can_route')) {
    function current_employee_can_route(?string $routeName): bool
    {
        return app(PagePermissionService::class)->canAccessRoute(current_employee(), $routeName);
    }
}

if (! function_exists('greeting_name')) {
    /**
     * اسم التحية في الرئيسية: الموظف العادي يُحيَّا باسمه، أما المدير فباسم المنشأة كما كان.
     */
    function greeting_name(): string
    {
        $employee = current_employee();

        if ($employee && ! $employee->is_admin && filled($employee->name)) {
            return $employee->name;
        }

        return workspace_display_name();
    }
}

if (! function_exists('greeting_text')) {
    /**
     * نص التحية في الرئيسية لكل المساحات: عبارة عامة بلا اسم الموظف ولا المنشأة (قرار المالك 2026-12-11).
     */
    function greeting_text(): string
    {
        return 'أهلًا بك في النظام';
    }
}

if (! function_exists('can_create_workspaces')) {
    /**
     * هل المستخدم الحالي مدير نظام يحق له إنشاء مساحة عمل؟ (مالك لمساحة، أو مدير داخل مساحته، أو حساب جديد).
     */
    function can_create_workspaces(): bool
    {
        $account = auth()->user();

        if (! $account) {
            return false;
        }

        if (current_employee()?->is_admin) {
            return true;
        }

        return method_exists($account, 'canCreateWorkspaces') ? $account->canCreateWorkspaces() : false;
    }
}

if (! function_exists('hide_sell_price')) {
    /**
     * صفحات وتقارير المخزون تعرض «التكلفة» بدل «سعر البيع» في كل مساحات العمل عدا الرئيسية (قرار المستخدم 2026-11-12).
     */
    function hide_sell_price(): bool
    {
        return ! (current_workspace()?->isMain() ?? false);
    }
}

if (! function_exists('ui_v2')) {
    /**
     * هل يستخدم الطلب الحالي واجهة V2؟ بالترتيب: ثيم المستخدم «الكلاسيكي» (accounts.ui_theme) ← صفحات اختيار
     * المساحة تتبع UI_V2_CHOOSER ← مساحة موسومة (workspaces.ui_v2 أو UI_V2_WORKSPACES). الافتراضي «العصري» (القديم).
     * خارج مساحة عمل (دخول/أخطاء) = قديمة. في بيئة الاختبارات فقط يُقبل كوكي ui_version=v2 لتجهيز اختبارات V2.
     * لا ترمي استثناءً أبدًا.
     */
    function ui_v2(): bool
    {
        try {
            $request = app()->bound('request') ? request() : null;

            if ($request && app()->runningUnitTests() && config('ui.test_cookie') && $request->cookies->get('ui_version') === 'v2') {
                return true;
            }

            if (app()->runningUnitTests() && config('ui.test_force_v2')) {
                return true;
            }

            // ثيم المستخدم: «الكلاسيكي» = التصميم الجديد في كل مساحة يدخلها وفي صفحة اختيار المساحة.
            // يختاره المالك من صفحة اختيار المساحة، والموظف من الإعدادات العامة. بلا اختيار = «العصري» (القديم).
            $account = auth()->user();
            if ($account instanceof \App\Models\Account && $account->usesClassicTheme()) {
                return true;
            }

            if ($request && $request->routeIs('workspaces.*')) {
                return (bool) config('ui.v2_chooser');
            }

            $workspace = \App\Support\CurrentWorkspace::get();
            $workspaceId = $workspace?->id;

            if ($workspace && (bool) ($workspace->getAttributes()['ui_v2'] ?? false)) {
                return true;
            }

            return $workspaceId !== null && in_array((int) $workspaceId, (array) config('ui.v2_workspaces'), true);
        } catch (\Throwable) {
            return false;
        }
    }
}
