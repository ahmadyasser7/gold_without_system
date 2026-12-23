<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeReportsService
{
    /**
     * @param array{status?: string, role_id?: string, q?: string, branch_ids?: array<int>} $filters
     * @return array<string, mixed>
     */
    public function build(array $filters, bool $mainScope = false): array
    {
        $branches = $mainScope
            ? Workspace::where('type', 'sub')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect([CurrentWorkspace::get()])->filter()->values();

        $selectedBranchIds = $mainScope
            ? MainWorkspaceBranchFilter::validIds($filters['branch_ids'] ?? [], $branches)
            : [];

        $branchIds = $mainScope
            ? ($selectedBranchIds === [] ? $branches->pluck('id')->map(fn ($id) => (int) $id)->all() : $selectedBranchIds)
            : [CurrentWorkspace::id()];

        $branchNames = $branches->pluck('name', 'id');
        $employees = $this->employeeRows($filters, $branchIds, $branchNames);
        $allEmployees = $this->employeeRows(['status' => 'all', 'role_id' => '', 'q' => ''], $branchIds, $branchNames);

        $activeEmployees = $allEmployees->where('is_active', true);
        $inactiveEmployees = $allEmployees->where('is_active', false);
        $payrollTotal = $employees->sum(fn ($employee) => $this->monthlyPayrollCost($employee));

        return [
            'employees' => $employees,
            'roles' => $this->roles($branchIds),
            'branches' => $branches,
            'selectedBranchIds' => $selectedBranchIds,
            'selectedBranches' => $mainScope ? MainWorkspaceBranchFilter::selectedBranches($branches, $selectedBranchIds) : collect(),
            'isMainEmployeeReport' => $mainScope,
            'summary' => [
                'total' => $allEmployees->count(),
                'active' => $activeEmployees->count(),
                'inactive' => $inactiveEmployees->count(),
                'filtered' => $employees->count(),
                'payroll_total' => round($payrollTotal, 2),
                'with_roles' => $employees->filter(fn ($employee) => filled($employee->role_id))->count(),
                'branches' => $employees->pluck('workspace_id')->unique()->count(),
            ],
            'roleBreakdown' => $this->roleBreakdown($employees),
            'branchBreakdown' => $this->branchBreakdown($employees),
            'reportSections' => $this->reportSections(),
        ];
    }

    /** @param array{status?: string, role_id?: string, q?: string} $filters */
    private function employeeRows(array $filters, array $branchIds, Collection $branchNames): Collection
    {
        if ($branchIds === [] || blank($branchIds[0] ?? null)) {
            return collect();
        }

        if (! Schema::hasTable('employees')) {
            return collect();
        }

        $employeeColumns = collect(Schema::getColumnListing('employees'))->flip();
        $roleColumns = Schema::hasTable('roles') ? collect(Schema::getColumnListing('roles'))->flip() : collect();
        $select = [
            $this->employeeColumn($employeeColumns, 'id', 'id', 'NULL'),
            $this->employeeColumn($employeeColumns, 'workspace_id', 'workspace_id', 'NULL'),
            $this->employeeColumn($employeeColumns, 'name', 'name', "''"),
            $this->employeeColumn($employeeColumns, 'employee_code', 'employee_code', 'NULL'),
            $this->employeeColumn($employeeColumns, 'email', 'email', "''"),
            $this->employeeColumn($employeeColumns, 'is_active', 'is_active', '1'),
            $this->employeeColumn($employeeColumns, 'role_id', 'role_id', 'NULL'),
            $this->roleColumn($roleColumns, 'name', 'role_name', 'NULL'),
            $this->employeeColumn($employeeColumns, 'base_salary', 'base_salary', '0'),
            $this->employeeColumn($employeeColumns, 'housing_allowance', 'housing_allowance', '0'),
            $this->employeeColumn($employeeColumns, 'transport_allowance', 'transport_allowance', '0'),
            $this->employeeColumn($employeeColumns, 'meal_allowance', 'meal_allowance', '0'),
            $this->employeeColumn($employeeColumns, 'phone_allowance', 'phone_allowance', '0'),
            $this->employeeColumn($employeeColumns, 'gosi_enabled', 'gosi_enabled', '0'),
            $this->employeeColumn($employeeColumns, 'gosi_employee_percent', 'gosi_employee_percent', '0'),
            $this->employeeColumn($employeeColumns, 'gosi_company_percent', 'gosi_company_percent', '0'),
            $this->employeeColumn($employeeColumns, 'medical_insurance_enabled', 'medical_insurance_enabled', '0'),
            $this->employeeColumn($employeeColumns, 'medical_insurance_monthly_cost', 'medical_insurance_monthly_cost', '0'),
            $this->employeeColumn($employeeColumns, 'created_at', 'created_at', 'NULL'),
        ];

        $query = DB::table('employees as e')
            ->when(Schema::hasTable('roles') && $employeeColumns->has('role_id'), fn ($query) => $query->leftJoin('roles as r', 'r.id', '=', 'e.role_id'));

        if ($employeeColumns->has('workspace_id')) {
            $query->whereIn('e.workspace_id', $branchIds);
        } elseif (count($branchIds) > 1) {
            return collect();
        }

        return $query
            ->when($employeeColumns->has('is_active') && ($filters['status'] ?? 'all') === 'active', fn ($query) => $query->where('e.is_active', true))
            ->when($employeeColumns->has('is_active') && ($filters['status'] ?? 'all') === 'inactive', fn ($query) => $query->where('e.is_active', false))
            ->when(($filters['role_id'] ?? '') !== '' && $employeeColumns->has('role_id'), fn ($query) => $query->where('e.role_id', (int) $filters['role_id']))
            ->when(($filters['q'] ?? '') !== '' && ($employeeColumns->has('name') || $employeeColumns->has('email')), function ($query) use ($filters, $employeeColumns) {
                $search = trim((string) $filters['q']);
                $query->where(function ($subQuery) use ($search, $employeeColumns) {
                    if ($employeeColumns->has('name')) {
                        $subQuery->where('e.name', 'like', "%{$search}%");
                    }

                    if ($employeeColumns->has('employee_code')) {
                        $subQuery->orWhere('e.employee_code', 'like', "%{$search}%");
                    }

                    if ($employeeColumns->has('email')) {
                        $method = $employeeColumns->has('name') ? 'orWhere' : 'where';
                        $subQuery->{$method}('e.email', 'like', "%{$search}%");
                    }
                });
            })
            ->select($select)
            ->when($employeeColumns->has('workspace_id'), fn ($query) => $query->orderBy('e.workspace_id'))
            ->when($employeeColumns->has('name'), fn ($query) => $query->orderBy('e.name'))
            ->get()
            ->map(function ($employee) use ($branchNames) {
                $employee->is_active = (bool) $employee->is_active;
                $employee->workspace_name = $branchNames[(int) $employee->workspace_id] ?? 'فرع غير معروف';
                $employee->monthly_cost = $this->monthlyPayrollCost($employee);

                return $employee;
            });
    }

    private function roles(array $branchIds): Collection
    {
        if ($branchIds === [] || blank($branchIds[0] ?? null) || ! Schema::hasTable('roles')) {
            return collect();
        }

        $roleColumns = collect(Schema::getColumnListing('roles'))->flip();
        $query = Role::withoutGlobalScopes();

        if ($roleColumns->has('workspace_id')) {
            $query->whereIn('workspace_id', $branchIds);
        }

        return $query
            ->orderBy('name')
            ->get($roleColumns->has('workspace_id') ? ['id', 'name', 'workspace_id'] : ['id', 'name'])
            ->each(function (Role $role) use ($roleColumns) {
                if (! $roleColumns->has('workspace_id')) {
                    $role->workspace_id = null;
                }
            });
    }

    private function employeeColumn(Collection $columns, string $column, string $alias, string $default)
    {
        return $columns->has($column) ? "e.{$column} as {$alias}" : DB::raw("{$default} as {$alias}");
    }

    private function roleColumn(Collection $columns, string $column, string $alias, string $default)
    {
        return $columns->has($column) ? "r.{$column} as {$alias}" : DB::raw("{$default} as {$alias}");
    }

    private function monthlyPayrollCost(object $employee): float
    {
        return round(
            (float) $employee->base_salary
            + (float) $employee->housing_allowance
            + (float) $employee->transport_allowance
            + (float) $employee->meal_allowance
            + (float) $employee->phone_allowance,
            2
        );
    }

    /** @return Collection<int, array{role: string, total: int, active: int, inactive: int}> */
    private function roleBreakdown(Collection $employees): Collection
    {
        return $employees
            ->groupBy(fn ($employee) => $employee->role_name ?: 'بدون دور')
            ->map(fn (Collection $group, string $role) => [
                'role' => $role,
                'total' => $group->count(),
                'active' => $group->where('is_active', true)->count(),
                'inactive' => $group->where('is_active', false)->count(),
            ])
            ->sortByDesc('total')
            ->values();
    }

    /** @return Collection<int, array{branch: string, total: int, active: int, inactive: int, payroll_total: float}> */
    private function branchBreakdown(Collection $employees): Collection
    {
        return $employees
            ->groupBy(fn ($employee) => $employee->workspace_name ?: 'فرع غير معروف')
            ->map(fn (Collection $group, string $branch) => [
                'branch' => $branch,
                'total' => $group->count(),
                'active' => $group->where('is_active', true)->count(),
                'inactive' => $group->where('is_active', false)->count(),
                'payroll_total' => round($group->sum('monthly_cost'), 2),
            ])
            ->sortBy('branch')
            ->values();
    }

    /** @return array<int, array<string, mixed>> */
    private function reportSections(): array
    {
        return [
            [
                'title' => 'استعلام موظفي الفروع',
                'icon' => 'users-round',
                'items' => ['بحث باسم الموظف أو البريد', 'فلترة حسب الفرع والحالة والدور', 'عرض الفرع المرتبط بكل موظف'],
                'route' => 'employees.reports',
            ],
            [
                'title' => 'الرواتب والعمولات',
                'icon' => 'wallet',
                'items' => ['مسيرات الرواتب', 'تقرير العمولات', 'حسابات الرواتب'],
                'links' => [
                    ['label' => 'مسيرات الرواتب', 'route' => 'payroll-runs.index'],
                    ['label' => 'تقرير العمولات', 'route' => 'reports.commissions'],
                    ['label' => 'حسابات الرواتب', 'route' => 'settings.payroll-accounts'],
                ],
            ],
            [
                'title' => 'العهد والسلف',
                'icon' => 'hand-coins',
                'items' => ['السلف', 'كشف حساب الموظف', 'أرصدة الموظفين'],
                'links' => [
                    ['label' => 'السلف', 'route' => 'employees.advances'],
                    ['label' => 'كشف حساب الموظف', 'route' => 'employee-statement'],
                ],
            ],
            [
                'title' => 'الصلاحيات والتنظيم',
                'icon' => 'shield-check',
                'items' => ['الأدوار والصلاحيات', 'حسابات الموظفين', 'حالة التفعيل'],
                'links' => [
                    ['label' => 'الأدوار والصلاحيات', 'route' => 'roles.index'],
                    ['label' => 'إدارة الموظفين', 'route' => 'employees.index'],
                ],
            ],
        ];
    }
}
