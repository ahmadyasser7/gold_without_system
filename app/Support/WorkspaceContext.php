<?php

namespace App\Support;

use App\Models\Workspace;

/**
 * تنفيذ كتلة داخل سياق مساحة عمل محددة (للأوامر والطوابير التي لا يمر بها ResolveWorkspace)،
 * مع استعادة السياق السابق بعدها — ضروري في عامل الطوابير الطويل حتى لا يتسرّب سياق مهمة لأخرى.
 */
class WorkspaceContext
{
    public static function run(int $workspaceId, \Closure $callback): mixed
    {
        $previous = CurrentWorkspace::get();
        $workspace = Workspace::find($workspaceId);

        if (! $workspace) {
            throw new \RuntimeException('مساحة العمل غير موجودة.');
        }

        CurrentWorkspace::set($workspace);

        try {
            return $callback($workspace);
        } finally {
            CurrentWorkspace::set($previous);
        }
    }
}
