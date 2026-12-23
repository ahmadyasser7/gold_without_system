<?php

namespace App\Http\Middleware;

use App\Support\NoStockWorkspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** يحجب صفحات المخزون والمشتريات في مساحة «وزن بدون مخزون» حتى بالرابط المباشر. */
class BlockNoStockPages
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(NoStockWorkspace::blocks($request->route()?->getName()), 404);

        return $next($request);
    }
}
