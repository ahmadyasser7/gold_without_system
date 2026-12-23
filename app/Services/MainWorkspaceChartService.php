<?php

namespace App\Services;

use App\Models\Workspace;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MainWorkspaceChartService
{
    /**
     * @param  array{branch_ids?: array<int>, q?: string, type?: string, active?: string, report_type?: string, account_parent_code?: string, account_child_code?: string, account_grandchild_code?: string, account_level_scope?: string}  $filters
     */
    public function build(array $filters = []): array
    {
        $branches = Workspace::where('type', 'sub')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $branchNames = $branches->pluck('name', 'id');
        $selectedBranchIds = MainWorkspaceBranchFilter::validIds($filters['branch_ids'] ?? [], $branches);
        $selectedBranches = MainWorkspaceBranchFilter::selectedBranches($branches, $selectedBranchIds);
        $selectedBranchQuery = MainWorkspaceBranchFilter::query($selectedBranchIds);
        $branchIds = $selectedBranchIds === [] ? $branches->pluck('id')->all() : $selectedBranchIds;
        $accountGroups = $this->accountGroups($branchIds);
        $selectedAccountCode = $this->selectedAccountCode($filters, $accountGroups);

        $accounts = DB::table('accounting_accounts as a')
            ->leftJoin('accounting_journal_entry_lines as l', 'l.accounting_account_id', '=', 'a.id')
            ->leftJoin('accounting_journal_entries as e', function ($join) {
                $join->on('e.id', '=', 'l.journal_entry_id')
                    ->where('e.status', '=', 'posted');
            })
            ->whereIn('a.workspace_id', $branchIds)
            ->when(($filters['q'] ?? '') !== '', function ($q) use ($filters) {
                $search = $filters['q'];
                $q->where(function ($sq) use ($search) {
                    $sq->where('a.code', 'like', "%{$search}%")
                        ->orWhere('a.name_ar', 'like', "%{$search}%");
                });
            })
            ->when(($filters['type'] ?? '') !== '', fn ($q) => $q->where('a.account_type', $filters['type']))
            ->when(($filters['active'] ?? '') !== '', fn ($q) => $q->where('a.is_active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN)))
            ->when($selectedAccountCode !== '', fn ($q) => $q->where('a.code', 'like', $selectedAccountCode.'%'))
            ->selectRaw('
                a.id,
                a.workspace_id,
                a.code,
                a.name_ar,
                a.account_type,
                a.normal_balance,
                a.level,
                a.is_group,
                a.is_active,
                COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.debit ELSE 0 END), 0) as debit,
                COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.credit ELSE 0 END), 0) as credit
            ')
            ->groupBy('a.id', 'a.workspace_id', 'a.code', 'a.name_ar', 'a.account_type', 'a.normal_balance', 'a.level', 'a.is_group', 'a.is_active')
            ->orderBy('a.code')
            ->orderBy('a.workspace_id')
            ->get()
            ->map(function ($account) use ($branchNames) {
                $debit = round((float) $account->debit, 2);
                $credit = round((float) $account->credit, 2);

                return [
                    'id' => (int) $account->id,
                    'workspace_id' => (int) $account->workspace_id,
                    'workspace_name' => $branchNames[(int) $account->workspace_id] ?? 'فرع غير معروف',
                    'code' => $account->code,
                    'name_ar' => $account->name_ar,
                    'account_type' => $account->account_type,
                    'normal_balance' => $account->normal_balance,
                    'level' => (int) $account->level,
                    'is_group' => (bool) $account->is_group,
                    'is_active' => (bool) $account->is_active,
                    'debit' => $debit,
                    'credit' => $credit,
                    'net' => round($debit - $credit, 2),
                ];
            });

        $accounts = $this->applyLevelScope($accounts, (string) ($filters['account_level_scope'] ?? 'all'))
            ->filter(fn (array $account) => abs($account['net']) > 0.001)
            ->values();

        return [
            'branches' => $branches,
            'selectedBranches' => $selectedBranches,
            'selectedBranchIds' => $selectedBranchIds,
            'selectedBranchQuery' => $selectedBranchQuery,
            'accountGroups' => $accountGroups,
            'accounts' => $accounts,
            'summary' => $this->summary($accounts),
            'financialStatements' => $this->financialStatements($accounts),
        ];
    }

    private function summary(Collection $accounts): array
    {
        return [
            'accounts' => $accounts->count(),
            'branches' => $accounts->pluck('workspace_id')->unique()->count(),
            'debit' => round($accounts->sum('debit'), 2),
            'credit' => round($accounts->sum('credit'), 2),
            'net' => round($accounts->sum('net'), 2),
        ];
    }

    private function applyLevelScope(Collection $accounts, string $scope): Collection
    {
        if (! in_array($scope, ['1', '2', '3', '4'], true)) {
            return $accounts;
        }

        $level = (int) $scope;
        $source = $accounts;

        return $source
            ->filter(fn (array $account) => $account['level'] === $level)
            ->map(function (array $account) use ($source) {
                $children = $source->filter(fn (array $candidate) => ! $candidate['is_group'] && str_starts_with($candidate['code'], $account['code']));

                if ($children->isNotEmpty()) {
                    $account['debit'] = round($children->sum('debit'), 2);
                    $account['credit'] = round($children->sum('credit'), 2);
                    $account['net'] = round($account['debit'] - $account['credit'], 2);
                }

                return $account;
            })
            ->values();
    }

    private function accountGroups(array $branchIds): Collection
    {
        return DB::table('accounting_accounts as a')
            ->leftJoin('accounting_accounts as p', 'p.id', '=', 'a.parent_id')
            ->whereIn('a.workspace_id', $branchIds)
            ->where('a.is_group', true)
            ->whereIn('a.level', [1, 2, 3])
            ->selectRaw('
                a.code,
                MIN(a.name_ar) as name_ar,
                a.account_type,
                a.level,
                p.code as parent_code
            ')
            ->groupBy('a.code', 'a.account_type', 'a.level', 'p.code')
            ->orderBy('a.code')
            ->get()
            ->map(fn ($group) => [
                'code' => (string) $group->code,
                'name_ar' => (string) $group->name_ar,
                'account_type' => (string) $group->account_type,
                'level' => (int) $group->level,
                'parent_code' => $group->parent_code ? (string) $group->parent_code : '',
            ]);
    }

    private function selectedAccountCode(array $filters, Collection $accountGroups): string
    {
        foreach (['account_grandchild_code', 'account_child_code', 'account_parent_code'] as $key) {
            $code = trim((string) ($filters[$key] ?? ''));
            if ($code !== '' && $accountGroups->contains('code', $code)) {
                return $code;
            }
        }

        return '';
    }

    private function financialStatements(Collection $accounts): array
    {
        $activeAccounts = $accounts
            ->groupBy('code')
            ->map(function (Collection $group) {
                $first = $group->first();
                $debit = round($group->sum('debit'), 2);
                $credit = round($group->sum('credit'), 2);

                return [
                    'code' => $first['code'],
                    'name_ar' => $first['name_ar'],
                    'account_type' => $first['account_type'],
                    'normal_balance' => $first['normal_balance'],
                    'level' => $first['level'] ?? null,
                    'is_group' => (bool) ($first['is_group'] ?? false),
                    'debit' => $debit,
                    'credit' => $credit,
                    'net' => round($debit - $credit, 2),
                ];
            })
            ->filter(fn (array $account) => abs($account['debit']) > 0 || abs($account['credit']) > 0)
            ->sortBy('code')
            ->values();

        $balanceFor = fn (array $account) => round(
            $account['normal_balance'] === 'credit'
                ? $account['credit'] - $account['debit']
                : $account['debit'] - $account['credit'],
            2
        );

        $trialBalance = $activeAccounts
            ->map(fn (array $account) => $account + ['balance' => $balanceFor($account)])
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values();

        $balanceSheet = $activeAccounts
            ->filter(fn (array $account) => in_array($account['account_type'], ['asset', 'liability', 'equity'], true))
            ->map(fn (array $account) => $account + ['balance' => $balanceFor($account)])
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values()
            ->groupBy('account_type');

        $incomeRows = $activeAccounts
            ->filter(fn (array $account) => in_array($account['account_type'], ['revenue', 'cost_of_sales', 'expense', 'other_income', 'other_expense'], true))
            ->map(fn (array $account) => $account + ['balance' => $balanceFor($account)])
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values()
            ->groupBy('account_type');

        $revenue = round(($incomeRows->get('revenue', collect()))->sum('balance') + ($incomeRows->get('other_income', collect()))->sum('balance'), 2);
        $cost = round(($incomeRows->get('cost_of_sales', collect()))->sum('balance'), 2);
        $expenses = round(($incomeRows->get('expense', collect()))->sum('balance') + ($incomeRows->get('other_expense', collect()))->sum('balance'), 2);

        return [
            'trial_balance' => $trialBalance,
            'balance_sheet' => $balanceSheet,
            'income_statement' => [
                'rows' => $incomeRows,
                'totals' => [
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'gross_profit' => round($revenue - $cost, 2),
                    'expenses' => $expenses,
                    'net_profit' => round($revenue - $cost - $expenses, 2),
                ],
            ],
        ];
    }
}
