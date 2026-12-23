<?php

namespace App\Http\Middleware;

use App\Services\PagePermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPagePermission
{
    public function __construct(private PagePermissionService $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->permissions->canAccessRoute(current_employee(), $request->route()?->getName())) {
            abort(403, 'ليس لديك صلاحية للوصول لهذه الصفحة.');
        }

        return $next($request);
    }
}
