<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Employee;
use App\Models\EmployeePagePermission;
use App\Models\Warehouse;
use App\Services\PagePermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeAccessController extends Controller
{
    /**
     * صفحة الصلاحيات محمية بـ is_admin مباشرة — لا يمكن منحها عبر جدول
     * employee_page_permissions نفسه (منع تصعيد صلاحيات).
     */
    public function edit(Employee $employee, PagePermissionService $permissions)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $employee->load(['pagePermissions', 'allowedWarehouses', 'allowedCashAccounts']);

        $pages = $permissions->pages();
        $groups = $permissions->groups();
        $actions = $permissions->actions();
        $restrictEnabled = $permissions->hasAnyConfigured($employee);

        $currentActions = $employee->pagePermissions->pluck('actions', 'page_key');

        $pageActions = collect($pages)->keys()->mapWithKeys(function ($pageKey) use ($currentActions, $restrictEnabled) {
            $actionsForPage = $restrictEnabled ? ($currentActions[$pageKey] ?? []) : [];

            return [$pageKey => $actionsForPage];
        });

        $warehouses = Warehouse::orderBy('name')->get();
        $cashAccounts = CashAccount::where('is_active', true)->orderBy('name')->get();
        $allowedWarehouseIds = $employee->allowedWarehouses->pluck('id')->all();
        $allowedCashAccountIds = $employee->allowedCashAccounts->pluck('id')->all();

        return view('employees.access', compact(
            'employee', 'pages', 'groups', 'actions', 'restrictEnabled', 'pageActions',
            'warehouses', 'cashAccounts', 'allowedWarehouseIds', 'allowedCashAccountIds'
        ));
    }

    public function update(Request $request, Employee $employee, PagePermissionService $permissions)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $validPageKeys = array_keys($permissions->pages());
        $validActions = array_keys($permissions->actions());

        $data = $request->validate([
            'is_admin' => ['nullable', 'boolean'],
            'restrict_enabled' => ['nullable', 'boolean'],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['array'],
            'pages.*.*' => [Rule::in($validActions)],
            'warehouse_ids' => ['nullable', 'array'],
            'warehouse_ids.*' => ['integer', Rule::exists('warehouses', 'id')->where('workspace_id', current_workspace()->id)],
            'cash_account_ids' => ['nullable', 'array'],
            'cash_account_ids.*' => ['integer', Rule::exists('cash_accounts', 'id')->where('workspace_id', current_workspace()->id)],
        ]);

        $willBeAdmin = (bool) ($data['is_admin'] ?? false);

        if ($employee->id === current_employee()?->id && $employee->is_admin && ! $willBeAdmin) {
            return back()->withErrors(['is_admin' => 'لا يمكنك إلغاء صلاحية "مدير النظام" عن حسابك الخاص.']);
        }

        if ($employee->is_admin && ! $willBeAdmin
            && Employee::where('is_admin', true)->where('id', '!=', $employee->id)->doesntExist()) {
            return back()->withErrors(['is_admin' => 'لازم يبقى مدير نظام واحد على الأقل بالنظام.']);
        }

        DB::transaction(function () use ($employee, $data, $willBeAdmin, $validPageKeys) {
            $employee->update(['is_admin' => $willBeAdmin]);

            if (! ($data['restrict_enabled'] ?? false)) {
                $employee->pagePermissions()->delete();
            } else {
                $submittedPages = $data['pages'] ?? [];
                foreach ($validPageKeys as $pageKey) {
                    EmployeePagePermission::updateOrCreate(
                        ['employee_id' => $employee->id, 'page_key' => $pageKey],
                        ['actions' => array_values($submittedPages[$pageKey] ?? [])]
                    );
                }
            }

            $employee->allowedWarehouses()->syncWithPivotValues(
                $data['warehouse_ids'] ?? [],
                ['workspace_id' => current_workspace()->id]
            );
            $employee->allowedCashAccounts()->syncWithPivotValues(
                $data['cash_account_ids'] ?? [],
                ['workspace_id' => current_workspace()->id]
            );
        });

        return redirect()->route('employees.access.edit', $employee)->with('status', 'تم تحديث صلاحيات الموظف بنجاح.');
    }
}
