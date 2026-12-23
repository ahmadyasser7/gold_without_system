<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * يشتغل بعد 'auth' مباشرة — يضبط مساحة العمل الحالية للطلب حسب الشركة المختارة
 * بالجلسة (CurrentWorkspace يفلتر كل الموديلات التشغيلية تلقائيًا عبر BelongsToWorkspace)،
 * ثم يحل صف Employee المطابق للحساب داخلها. راجع warm-honking-pelican.md.
 */
class ResolveWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::user();

        if (! $account) {
            return $next($request);
        }

        if ($request->routeIs('workspaces.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        $workspaceId = $request->session()->get('current_workspace_id');
        // usableWorkspaces: الإدارة العامة مستثناة ما لم يكن للحساب أكثر من فرع نشط.
        $usable = $account->usableWorkspaces();
        $workspace = $workspaceId ? $usable->firstWhere('id', (int) $workspaceId) : null;

        // موظف عنده workspace وحدة بس = تخطّي صفحة الاختيار تلقائيًا (صفر تغيير محسوس
        // بالنسبة له مقارنة بالنظام قبل هذي الميزة).
        if (! $workspace && ! $workspaceId) {
            if ($usable->count() === 1) {
                $workspace = $usable->first();
                $request->session()->put('current_workspace_id', $workspace->id);
            }
        }

        if (! $workspace) {
            if ($workspaceId) {
                $request->session()->forget('current_workspace_id');
            }

            return redirect()->route('workspaces.choose');
        }

        CurrentWorkspace::set($workspace);

        // المساحة الرئيسية بلا بيانات تشغيلية خاصة بها ولا موظف — تُحصر الجلسة بلوحتها
        // التجميعية فقط (راجع DashboardController)، وأي راوت آخر يُعاد توجيهه لها مباشرة
        // بدل السماح بوصول شاشات تفترض سياق موظف/شركة عادية.
        if ($workspace->isMain()) {
            if (! (bool) $workspace->pivot?->is_owner) {
                $request->session()->forget('current_workspace_id');

                return redirect()->route('workspaces.choose')
                    ->with('error', 'مساحة الإدارة العامة متاحة لمالك المساحة فقط.');
            }

            // المحلات والأفرع المؤجَّرة (main.shops.*) استثناء: تُدار من الإدارة العامة بالكتابة، ويفرض الكنترولر ملكية الحساب.
            if ($request->routeIs('main.*') && ! $request->routeIs('main.shops.*') && ! in_array($request->method(), ['GET', 'HEAD'], true)) {
                abort(405, 'مساحة الإدارة العامة للعرض فقط.');
            }

            if (
                ! $request->routeIs('dashboard')
                && ! $request->routeIs('main.*')
                && ! $request->routeIs('workspaces.*')
                && ! $request->routeIs('logout')
                && ! $request->routeIs('settings.printing')
                && ! $request->routeIs('print-templates.*')
            ) {
                return redirect()->route('dashboard');
            }

            return $next($request);
        }

        $employee = Employee::where('account_id', $account->id)->first();

        if (! $employee) {
            $request->session()->forget('current_workspace_id');

            return redirect()->route('workspaces.choose')
                ->with('error', 'حسابك غير مرتبط بأي موظف بهذي مساحة العمل.');
        }

        if (! $employee->is_active) {
            $request->session()->forget('current_workspace_id');

            return redirect()->route('workspaces.choose')
                ->with('error', 'حسابك معطّل بهذي مساحة العمل، تواصل مع الإدارة.');
        }

        CurrentEmployee::set($employee);

        return $next($request);
    }
}
