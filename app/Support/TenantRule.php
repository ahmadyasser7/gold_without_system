<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        $workspaceId = CurrentWorkspace::id();

        return Rule::exists($table, $column)->where(function ($query) use ($workspaceId) {
            if ($workspaceId) {
                $query->where('workspace_id', $workspaceId);
            } else {
                $query->whereRaw('1 = 0');
            }
        });
    }
}
