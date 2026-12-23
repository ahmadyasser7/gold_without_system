<?php

namespace App\Services;

use App\Models\Workspace;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class MainWorkspaceReportsService
{
    /**
     * @param  array{branch_ids?: array<int>, period?: string, date_from?: ?string, date_to?: ?string, activity?: string, only_with_activity?: bool, sort_by?: string, sort_direction?: string, report_type?: string}  $filters
     */
    public function build(array $filters): array
    {
        $branches = Workspace::where('type', 'sub')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $selectedBranchIds = MainWorkspaceBranchFilter::validIds($filters['branch_ids'] ?? [], $branches);
        $selectedBranchIdSet = array_flip($selectedBranchIds);
        $selectedBranches = MainWorkspaceBranchFilter::selectedBranches($branches, $selectedBranchIds);
        $selectedBranchQuery = MainWorkspaceBranchFilter::query($selectedBranchIds);
        $branchIds = $selectedBranchIds === [] ? $branches->pluck('id')->all() : $selectedBranchIds;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $sales = $this->salesTotals($branchIds, $dateFrom, $dateTo);
        $salesCosts = $this->salesCosts($branchIds, $dateFrom, $dateTo);
        $returns = $this->salesReturnTotals($branchIds, $dateFrom, $dateTo);
        $purchase = $this->purchaseTotals($branchIds, $dateFrom, $dateTo);
        $cash = $this->cashTotals($branchIds);
        $inventory = $this->inventoryTotals($branchIds);
        $customers = $this->countByWorkspace('customers', $branchIds);
        $suppliers = $this->countByWorkspace('suppliers', $branchIds);

        $activity = $filters['activity'] ?? 'all';
        $onlyWithActivity = (bool) ($filters['only_with_activity'] ?? false);
        $sortBy = $filters['sort_by'] ?? 'branch';
        $sortDirection = $filters['sort_direction'] ?? 'asc';

        $rows = $branches
            ->filter(fn (Workspace $branch) => $selectedBranchIds === [] || isset($selectedBranchIdSet[(int) $branch->id]))
            ->values()
            ->map(function (Workspace $branch) use ($sales, $salesCosts, $returns, $purchase, $cash, $inventory, $customers, $suppliers) {
                $salesSubtotal = (float) ($sales[$branch->id]->subtotal ?? 0);
                $salesTotal = (float) ($sales[$branch->id]->total ?? 0);
                $salesTax = (float) ($sales[$branch->id]->tax ?? 0);
                $cost = (float) ($salesCosts[$branch->id]->cost ?? 0);
                $returnedValue = (float) ($returns[$branch->id]->returned_value ?? 0);
                $returnedCost = (float) ($returns[$branch->id]->returned_cost ?? 0);
                $grossProfit = round($salesSubtotal - $cost, 2);
                $netProfit = round($grossProfit - ($returnedValue - $returnedCost), 2);

                return [
                    'workspace' => $branch,
                    'sales_count' => (int) ($sales[$branch->id]->count ?? 0),
                    'sales_subtotal' => round($salesSubtotal, 2),
                    'sales_tax' => round($salesTax, 2),
                    'sales_total' => round($salesTotal, 2),
                    'sales_cost' => round($cost, 2),
                    'returns_count' => (int) ($returns[$branch->id]->count ?? 0),
                    'returned_value' => round($returnedValue, 2),
                    'purchases_count' => (int) ($purchase[$branch->id]->count ?? 0),
                    'purchases_total' => round((float) ($purchase[$branch->id]->total ?? 0), 2),
                    'cash_balance' => round((float) ($cash[$branch->id] ?? 0), 2),
                    'inventory_count' => (int) ($inventory[$branch->id]->count ?? 0),
                    'inventory_cost' => round((float) ($inventory[$branch->id]->cost ?? 0), 2),
                    'inventory_sell' => round((float) ($inventory[$branch->id]->sell ?? 0), 2),
                    'customers' => (int) ($customers[$branch->id] ?? 0),
                    'suppliers' => (int) ($suppliers[$branch->id] ?? 0),
                    'gross_profit' => $grossProfit,
                    'net_profit' => $netProfit,
                ];
            })
            ->filter(fn (array $row) => $this->passesActivityFilter($row, $activity, $onlyWithActivity))
            ->sortBy(fn (array $row) => $this->sortValue($row, $sortBy), SORT_REGULAR, $sortDirection === 'desc')
            ->values();

        $summary = [
            'branches' => $rows->count(),
            'sales_total' => round($rows->sum('sales_total'), 2),
            'returned_value' => round($rows->sum('returned_value'), 2),
            'purchases_total' => round($rows->sum('purchases_total'), 2),
            'cash_balance' => round($rows->sum('cash_balance'), 2),
            'inventory_cost' => round($rows->sum('inventory_cost'), 2),
            'inventory_sell' => round($rows->sum('inventory_sell'), 2),
            'gross_profit' => round($rows->sum('gross_profit'), 2),
            'net_profit' => round($rows->sum('net_profit'), 2),
        ];

        $financialStatements = $this->financialStatements($branchIds, $dateFrom, $dateTo, (string) ($filters['account_level_scope'] ?? 'all'));

        return compact('branches', 'rows', 'summary', 'selectedBranches', 'selectedBranchIds', 'selectedBranchQuery', 'financialStatements');
    }

    private function salesTotals(array $branchIds, ?string $dateFrom, ?string $dateTo)
    {
        return $this->dateRange(DB::table('sales_invoices')->where('status', 'posted')->whereIn('workspace_id', $branchIds), 'posted_at', $dateFrom, $dateTo)
            ->selectRaw('workspace_id, COUNT(*) as count, SUM(subtotal) as subtotal, SUM(tax) as tax, SUM(total) as total')
            ->groupBy('workspace_id')
            ->get()
            ->keyBy('workspace_id');
    }

    private function salesCosts(array $branchIds, ?string $dateFrom, ?string $dateTo)
    {
        return $this->dateRange(DB::table('sales_invoice_lines as l')
            ->join('sales_invoices as i', 'i.id', '=', 'l.sales_invoice_id')
            ->leftJoin('jewelry_items as item', 'item.id', '=', 'l.jewelry_item_id')
            ->where('i.status', 'posted')
            ->whereIn('i.workspace_id', $branchIds), 'i.posted_at', $dateFrom, $dateTo)
            ->selectRaw('i.workspace_id, SUM((COALESCE(item.cost, 0) + COALESCE(item.additional_cost, 0)) * l.qty) as cost')
            ->groupBy('i.workspace_id')
            ->get()
            ->keyBy('workspace_id');
    }

    private function salesReturnTotals(array $branchIds, ?string $dateFrom, ?string $dateTo)
    {
        return $this->dateRange(DB::table('sales_return_lines as rl')
            ->join('sales_returns as r', 'r.id', '=', 'rl.sales_return_id')
            ->join('sales_invoice_lines as l', 'l.id', '=', 'rl.sales_invoice_line_id')
            ->leftJoin('jewelry_items as item', 'item.id', '=', 'rl.jewelry_item_id')
            ->where('r.status', 'posted')
            ->whereIn('r.workspace_id', $branchIds), 'r.return_date', $dateFrom, $dateTo)
            ->selectRaw('r.workspace_id, COUNT(DISTINCT r.id) as count, SUM(l.line_total) as returned_value, SUM((COALESCE(item.cost, 0) + COALESCE(item.additional_cost, 0)) * l.qty) as returned_cost')
            ->groupBy('r.workspace_id')
            ->get()
            ->keyBy('workspace_id');
    }

    private function purchaseTotals(array $branchIds, ?string $dateFrom, ?string $dateTo)
    {
        return $this->dateRange(DB::table('purchase_invoices')->where('status', 'posted')->whereIn('workspace_id', $branchIds), 'posted_at', $dateFrom, $dateTo)
            ->selectRaw('workspace_id, COUNT(*) as count, SUM(total) as total')
            ->groupBy('workspace_id')
            ->get()
            ->keyBy('workspace_id');
    }

    private function cashTotals(array $branchIds): array
    {
        $opening = DB::table('cash_accounts')->whereIn('workspace_id', $branchIds)
            ->selectRaw('workspace_id, SUM(opening_balance) as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id');

        $receipts = DB::table('receipt_vouchers')->where('status', 'posted')->whereIn('workspace_id', $branchIds)
            ->selectRaw('workspace_id, SUM(amount) as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id');

        $payments = DB::table('payment_vouchers')->where('status', 'posted')->whereIn('workspace_id', $branchIds)
            ->selectRaw('workspace_id, SUM(amount) as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id');

        return collect($branchIds)
            ->mapWithKeys(fn ($id) => [$id => round((float) ($opening[$id] ?? 0) + (float) ($receipts[$id] ?? 0) - (float) ($payments[$id] ?? 0), 2)])
            ->all();
    }

    private function inventoryTotals(array $branchIds)
    {
        return DB::table('jewelry_items')->where('status', 'in_stock')->whereIn('workspace_id', $branchIds)
            ->selectRaw('workspace_id, COUNT(*) as count, SUM(COALESCE(cost, 0) + COALESCE(additional_cost, 0)) as cost, SUM(sell_price) as sell')
            ->groupBy('workspace_id')
            ->get()
            ->keyBy('workspace_id');
    }

    private function countByWorkspace(string $table, array $branchIds): array
    {
        return DB::table($table)->whereIn('workspace_id', $branchIds)
            ->selectRaw('workspace_id, COUNT(*) as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id')
            ->all();
    }

    private function dateRange(Builder $query, string $column, ?string $dateFrom, ?string $dateTo): Builder
    {
        if ($dateFrom) {
            $query->whereDate($column, '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate($column, '<=', $dateTo);
        }

        return $query;
    }

    private function passesActivityFilter(array $row, string $activity, bool $onlyWithActivity): bool
    {
        $hasAnyActivity = $row['sales_count'] > 0
            || $row['returns_count'] > 0
            || $row['purchases_count'] > 0
            || abs($row['cash_balance']) > 0
            || $row['inventory_count'] > 0;

        if ($onlyWithActivity && ! $hasAnyActivity) {
            return false;
        }

        return match ($activity) {
            'sales' => $row['sales_count'] > 0 || abs($row['sales_total']) > 0,
            'returns' => $row['returns_count'] > 0 || abs($row['returned_value']) > 0,
            'purchases' => $row['purchases_count'] > 0 || abs($row['purchases_total']) > 0,
            'cash' => abs($row['cash_balance']) > 0,
            'inventory' => $row['inventory_count'] > 0 || abs($row['inventory_cost']) > 0 || abs($row['inventory_sell']) > 0,
            'profit' => abs($row['net_profit']) > 0 || abs($row['gross_profit']) > 0,
            default => true,
        };
    }

    private function sortValue(array $row, string $sortBy): mixed
    {
        if ($sortBy === 'branch') {
            return $row['workspace']->name;
        }

        return $row[$sortBy] ?? 0;
    }

    private function financialStatements(array $branchIds, ?string $dateFrom, ?string $dateTo, string $levelScope = 'all'): array
    {
        $query = DB::table('accounting_accounts as a')
            ->leftJoin('accounting_journal_entry_lines as l', 'l.accounting_account_id', '=', 'a.id')
            ->leftJoin('accounting_journal_entries as e', function ($join) use ($dateFrom, $dateTo) {
                $join->on('e.id', '=', 'l.journal_entry_id')
                    ->where('e.status', '=', 'posted');

                if ($dateFrom) {
                    $join->whereDate('e.entry_date', '>=', $dateFrom);
                }

                if ($dateTo) {
                    $join->whereDate('e.entry_date', '<=', $dateTo);
                }
            })
            ->whereIn('a.workspace_id', $branchIds);

        $accounts = $query
            ->selectRaw('
                a.code,
                MIN(a.name_ar) as name_ar,
                a.account_type,
                a.normal_balance,
                a.level,
                a.is_group,
                COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.debit ELSE 0 END), 0) as debit,
                COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.credit ELSE 0 END), 0) as credit
            ')
            ->groupBy('a.code', 'a.account_type', 'a.normal_balance', 'a.level', 'a.is_group')
            ->orderBy('a.code')
            ->get()
            ->map(function ($account) {
                $debit = round((float) $account->debit, 2);
                $credit = round((float) $account->credit, 2);
                $balance = round(
                    $account->normal_balance === 'credit'
                        ? $credit - $debit
                        : $debit - $credit,
                    2
                );

                return [
                    'code' => $account->code,
                    'name_ar' => $account->name_ar,
                    'account_type' => $account->account_type,
                    'normal_balance' => $account->normal_balance,
                    'level' => (int) $account->level,
                    'is_group' => (bool) $account->is_group,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $balance,
                ];
            });

        $accounts = $this->applyFinancialLevelScope($accounts, $levelScope)
            ->filter(fn (array $account) => abs($account['debit']) > 0 || abs($account['credit']) > 0)
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values();

        $balanceSheet = $accounts
            ->filter(fn (array $account) => in_array($account['account_type'], ['asset', 'liability', 'equity'], true))
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values()
            ->groupBy('account_type');

        $incomeRows = $accounts
            ->filter(fn (array $account) => in_array($account['account_type'], ['revenue', 'cost_of_sales', 'expense', 'other_income', 'other_expense'], true))
            ->filter(fn (array $account) => abs($account['balance']) > 0.001)
            ->values()
            ->groupBy('account_type');

        $revenue = round(($incomeRows->get('revenue', collect()))->sum('balance') + ($incomeRows->get('other_income', collect()))->sum('balance'), 2);
        $cost = round(($incomeRows->get('cost_of_sales', collect()))->sum('balance'), 2);
        $expenses = round(($incomeRows->get('expense', collect()))->sum('balance') + ($incomeRows->get('other_expense', collect()))->sum('balance'), 2);

        return [
            'trial_balance' => $accounts->values(),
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

    private function applyFinancialLevelScope($accounts, string $scope)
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
                    $account['balance'] = round(
                        $account['normal_balance'] === 'credit'
                            ? $account['credit'] - $account['debit']
                            : $account['debit'] - $account['credit'],
                        2
                    );
                }

                return $account;
            })
            ->values();
    }
}
