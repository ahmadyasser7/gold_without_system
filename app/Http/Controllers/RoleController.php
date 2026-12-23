<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\RolePagePermission;
use App\Services\PagePermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        abort_unless(current_employee()?->is_admin, 403);

        $roles = Role::withCount('employees')->orderBy('name')->get();

        return view('roles.index', compact('roles'));
    }

    public function store(Request $request)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('workspace_id', current_workspace()->id)],
        ]);

        $role = Role::create($validated);

        return redirect()->route('roles.edit', $role)->with('status', 'تم إنشاء الدور. حدّد صلاحياته أدناه.');
    }

    public function edit(Role $role, PagePermissionService $permissions)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $role->load('pagePermissions');

        $pages = $permissions->pages();
        $groups = $permissions->groups();
        $actions = $permissions->actions();

        $currentActions = $role->pagePermissions->pluck('actions', 'page_key');
        $pageActions = collect($pages)->keys()->mapWithKeys(fn ($pageKey) => [$pageKey => $currentActions[$pageKey] ?? []]);

        return view('roles.edit', compact('role', 'pages', 'groups', 'actions', 'pageActions'));
    }

    public function update(Request $request, Role $role, PagePermissionService $permissions)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $validPageKeys = array_keys($permissions->pages());
        $validActions = array_keys($permissions->actions());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)->where('workspace_id', current_workspace()->id)],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['array'],
            'pages.*.*' => [Rule::in($validActions)],
        ]);

        DB::transaction(function () use ($role, $data, $validPageKeys) {
            $role->update(['name' => $data['name']]);

            $submittedPages = $data['pages'] ?? [];
            foreach ($validPageKeys as $pageKey) {
                RolePagePermission::updateOrCreate(
                    ['role_id' => $role->id, 'page_key' => $pageKey],
                    ['actions' => array_values($submittedPages[$pageKey] ?? [])]
                );
            }
        });

        return redirect()->route('roles.edit', $role)->with('status', 'تم تحديث صلاحيات الدور بنجاح.');
    }

    public function destroy(Role $role)
    {
        abort_unless(current_employee()?->is_admin, 403);

        $role->delete();

        return back()->with('status', 'تم حذف الدور — الموظفون المرتبطون به صاروا بدون دور، راجع صلاحياتهم إذا احتجت.');
    }
}
