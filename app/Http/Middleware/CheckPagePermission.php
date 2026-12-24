<?php

namespace App\Http\Middleware;

use App\Models\PriceQuote;
use App\Services\PagePermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPagePermission
{
    public function __construct(private PagePermissionService $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->permissions->canAccessRoute(current_employee(), $request->route()?->getName()) && ! $this->ownQuoteAfterCreate($request)) {
            abort(403, 'ليس لديك صلاحية للوصول لهذه الصفحة.');
        }

        return $next($request);
    }

    /**
     * موظف عنده «إضافة» لعروض الأسعار بلا «عرض»: يفتح ويطبع العرض الذي أنشأه هو فقط (بعد الحفظ مباشرة)،
     * ولا يرى القائمة ولا عروض غيره.
     */
    private function ownQuoteAfterCreate(Request $request): bool
    {
        if (! in_array($request->route()?->getName(), ['price-quotes.show', 'price-quotes.print'], true)) {
            return false;
        }

        $employee = current_employee();
        if (! $employee || ! $this->permissions->allows($employee, 'price_quotes', 'create')) {
            return false;
        }

        $quote = $request->route('priceQuote');
        $quote = $quote instanceof PriceQuote ? $quote : PriceQuote::find($quote);

        return $quote !== null && (int) $quote->created_by_employee_id === (int) $employee->id;
    }
}
