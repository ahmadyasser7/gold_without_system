<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use App\Models\Workspace;
use App\Support\CurrentEmployee;
use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $employee = $request->user();

        if (! $employee instanceof Employee || ! $employee->is_active || ! $employee->workspace_id) {
            abort(403, 'API token is not linked to an active employee workspace.');
        }

        $workspace = Workspace::whereKey($employee->workspace_id)
            ->where('is_active', true)
            ->first();

        if (! $workspace) {
            abort(403, 'API token workspace is not active.');
        }

        CurrentWorkspace::set($workspace);
        CurrentEmployee::set($employee);

        $requiredAbility = match (true) {
            $request->routeIs('api.store.catalog') => 'store:catalog',
            $request->routeIs('api.store.reservations.*') => 'store:reservations',
            $request->routeIs('api.store.customers.*') => 'store:customers',
            default => null,
        };

        if ($requiredAbility && ! $employee->tokenCan($requiredAbility)) {
            abort(403, 'API token does not have the required ability.');
        }

        return $next($request);
    }
}
