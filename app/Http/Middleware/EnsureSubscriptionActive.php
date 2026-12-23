<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $expiresAt = config('subscription.expires_at');
        $expired = $expiresAt && Date::now()->greaterThan(Date::parse($expiresAt));

        if (! $expired || $request->routeIs('logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'انتهت صلاحية الاشتراك.'], 402);
        }

        return redirect()->route('subscription.expired');
    }
}
