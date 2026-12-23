<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MainWorkspaceBranchFilter
{
    public static function idsFromRequest(Request $request): array
    {
        $rawIds = $request->input('branch_ids', []);

        if (! is_array($rawIds)) {
            $rawIds = [$rawIds];
        }

        if ($request->filled('branch_id')) {
            $rawIds[] = $request->integer('branch_id');
        }

        return collect($rawIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public static function validIds(array $branchIds, Collection $branches): array
    {
        $allowedIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();

        return collect($branchIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => in_array($id, $allowedIds, true))
            ->unique()
            ->values()
            ->all();
    }

    public static function selectedBranches(Collection $branches, array $branchIds): Collection
    {
        $selected = array_flip($branchIds);

        return $branches
            ->filter(fn ($branch) => isset($selected[(int) $branch->id]))
            ->values();
    }

    public static function query(array $branchIds): array
    {
        return $branchIds === [] ? [] : ['branch_ids' => $branchIds];
    }
}
