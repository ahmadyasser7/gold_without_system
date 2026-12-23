<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يفصل تقارير القطع المفردة عن تقارير الأوزان حسب نوع مساحة العمل الفرعية:
 * - report-kind:weight — تقارير الأوزان تُفتح في مساحة نوع «وزن» فقط (غيرها 404).
 * - report-kind:pieces — تقارير القطع تختفي في مساحة «وزن»، ومن يفتح رابطها مباشرة يُحوَّل لرصيد الأوزان.
 * المساحة الرئيسية (main) لا تتأثر.
 */
class EnsureWorkspaceReportKind
{
    public function handle(Request $request, Closure $next, string $kind): Response
    {
        $isWeight = current_workspace_is_weight();

        if ($kind === 'weight' && ! $isWeight) {
            abort(404);
        }

        if ($kind === 'pieces' && $isWeight) {
            return redirect()->route('reports.weight-balances');
        }

        return $next($request);
    }
}
