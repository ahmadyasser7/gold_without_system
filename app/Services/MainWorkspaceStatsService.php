<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\Workspace;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * إحصائيات تجميعية عبر كل مساحات العمل الفرعية — تُستخدم فقط بلوحة المساحة الرئيسية
 * (نوع 'main'). كل استعلام هنا يتجاوز الـ global scope الخاص بـ BelongsToWorkspace عمدًا
 * (withoutGlobalScopes) لأن الهدف تجميع بيانات كل الفروع سوا، لا فرع واحد. راجع decisions.md.
 */
class MainWorkspaceStatsService
{
    public function build(array $branchIds = []): array
    {
        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        $branches = Workspace::where('type', 'sub')->where('is_active', true)->orderBy('name')->get();
        $selectedBranchIds = MainWorkspaceBranchFilter::validIds($branchIds, $branches);
        $selectedBranchIdSet = array_flip($selectedBranchIds);
        $selectedBranches = MainWorkspaceBranchFilter::selectedBranches($branches, $selectedBranchIds);
        $selectedBranchQuery = MainWorkspaceBranchFilter::query($selectedBranchIds);
        $scopeToBranch = fn (Builder $query) => $selectedBranchIds !== []
            ? $query->whereIn('workspace_id', $selectedBranchIds)
            : $query;

        $inventoryValue = $this->groupSum($scopeToBranch(JewelryItem::withoutGlobalScopes()->where('status', 'in_stock')), 'COALESCE(cost, 0) + COALESCE(additional_cost, 0)'); // قيمة المخزون بالتكلفة لا بسعر البيع
        $inventoryCount = $this->groupCount($scopeToBranch(JewelryItem::withoutGlobalScopes()->where('status', 'in_stock')));

        $salesToday = $this->groupSum($scopeToBranch(SalesInvoice::withoutGlobalScopes()->where('status', 'posted')->whereDate('posted_at', $today)), 'total');
        $salesMonth = $this->groupSum($scopeToBranch(SalesInvoice::withoutGlobalScopes()->where('status', 'posted')->where('posted_at', '>=', $monthStart)), 'total');

        $purchasesMonth = $this->groupSum($scopeToBranch(PurchaseInvoice::withoutGlobalScopes()->where('status', 'posted')->where('posted_at', '>=', $monthStart)), 'total');

        $openingBalances = $this->groupSum($scopeToBranch(CashAccount::withoutGlobalScopes()), 'opening_balance');
        $receipts = $this->groupSum($scopeToBranch(ReceiptVoucher::withoutGlobalScopes()->where('status', 'posted')), 'amount');
        $payments = $this->groupSum($scopeToBranch(PaymentVoucher::withoutGlobalScopes()->where('status', 'posted')), 'amount');

        $customers = $this->groupCount($scopeToBranch(Customer::withoutGlobalScopes()));
        $suppliers = $this->groupCount($scopeToBranch(Supplier::withoutGlobalScopes()));
        $employees = $this->groupCount($scopeToBranch(Employee::withoutGlobalScopes()->where('is_active', true)));

        $rows = $branches
            ->filter(fn (Workspace $branch) => $selectedBranchIds === [] || isset($selectedBranchIdSet[(int) $branch->id]))
            ->values()
            ->map(function (Workspace $branch) use (
            $inventoryValue, $inventoryCount, $salesToday, $salesMonth, $purchasesMonth,
            $openingBalances, $receipts, $payments, $customers, $suppliers, $employees
        ) {
            $cashBalance = (float) ($openingBalances[$branch->id] ?? 0)
                + (float) ($receipts[$branch->id] ?? 0)
                - (float) ($payments[$branch->id] ?? 0);

            return [
                'workspace' => $branch,
                'inventory_value' => (float) ($inventoryValue[$branch->id] ?? 0),
                'inventory_count' => (int) ($inventoryCount[$branch->id] ?? 0),
                'sales_today' => (float) ($salesToday[$branch->id] ?? 0),
                'sales_month' => (float) ($salesMonth[$branch->id] ?? 0),
                'purchases_month' => (float) ($purchasesMonth[$branch->id] ?? 0),
                'cash_balance' => round($cashBalance, 2),
                'customers' => (int) ($customers[$branch->id] ?? 0),
                'suppliers' => (int) ($suppliers[$branch->id] ?? 0),
                'employees' => (int) ($employees[$branch->id] ?? 0),
            ];
        });

        $totals = [
            'branches_count' => $rows->count(),
            'sales_today' => $rows->sum('sales_today'),
            'sales_month' => $rows->sum('sales_month'),
            'purchases_month' => $rows->sum('purchases_month'),
            'inventory_value' => $rows->sum('inventory_value'),
            'inventory_count' => $rows->sum('inventory_count'),
            'cash_balance' => round($rows->sum('cash_balance'), 2),
            'customers' => $rows->sum('customers'),
            'suppliers' => $rows->sum('suppliers'),
            'employees' => $rows->sum('employees'),
        ];

        return compact('branches', 'rows', 'totals', 'selectedBranches', 'selectedBranchIds', 'selectedBranchQuery');
    }

    private function groupSum(Builder $query, string $column): array
    {
        return $query->selectRaw('workspace_id, SUM('.$column.') as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id')
            ->all();
    }

    private function groupCount(Builder $query): array
    {
        return $query->selectRaw('workspace_id, COUNT(*) as total')
            ->groupBy('workspace_id')
            ->pluck('total', 'workspace_id')
            ->all();
    }
}
