<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;
use App\Models\CashAccount;
use App\Models\Customer;
use App\Models\Exhibition;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Models\PurchaseInvoice;
use App\Models\Quotation;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\StoreReservation;
use App\Models\Supplier;
use App\Services\AlertService;
use App\Services\EmployeeScopeService;
use App\Services\MainWorkspaceStatsService;
use App\Services\PagePermissionService;
use App\Support\CurrentWorkspace;
use App\Support\MainWorkspaceBranchFilter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (CurrentWorkspace::get()?->isMain()) {
            $stats = app(MainWorkspaceStatsService::class)->build(
                MainWorkspaceBranchFilter::idsFromRequest($request)
            );

            return view('workspaces.main-dashboard', $stats);
        }

        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        // بطاقات الرئيسية تكشف أرقامًا تخص صفحات لها صلاحياتها (المبيعات، الصناديق، المخزون…)
        // — تُحسب وتُعرض فقط لمن يملك عرض صفحتها، وإلا صارت الرئيسية ثغرة تسريب للأرقام.
        $permissions = app(PagePermissionService::class);
        $employee = current_employee();
        $can = [
            'items' => $permissions->allows($employee, 'items', 'view'),
            'sales' => $permissions->allows($employee, 'sales_invoices', 'view'),
            'purchases' => $permissions->allows($employee, 'purchase_invoices', 'view'),
            'cash' => $permissions->allows($employee, 'accounting_cash_accounts', 'view'),
            'parties' => $permissions->allows($employee, 'customers', 'view'),
            'quotations' => $permissions->allows($employee, 'quotations', 'view'),
            'exhibitions' => $permissions->allows($employee, 'exhibitions', 'view'),
            'ecommerce' => $permissions->allows($employee, 'ecommerce', 'view'),
            'accounting' => $permissions->allows($employee, 'accounting_accounts', 'view'),
            'reports' => $permissions->allows($employee, 'reports', 'view'),
            'employees' => $permissions->allows($employee, 'employees', 'view'),
            'activity' => $permissions->allows($employee, 'settings_activity_log', 'view'),
        ];

        $inventory = $can['items'] ? [
            'in_stock_count' => JewelryItem::where('status', 'in_stock')->count(),
            'in_stock_value' => (float) JewelryItem::where('status', 'in_stock')->sum(DB::raw('COALESCE(cost, 0) + COALESCE(additional_cost, 0)')), // بالتكلفة لا بسعر البيع
            'pricing_issues' => JewelryItem::where('status', 'in_stock')
                ->where(function ($q) {
                    $q->where('sell_price', '<=', 0)->orWhereColumn('sell_price', '<', 'cost');
                })->count(),
        ] : null;

        $sales = $can['sales'] ? [
            'today_total' => (float) SalesInvoice::where('status', 'posted')->whereDate('posted_at', $today)->sum('total'),
            'month_total' => (float) SalesInvoice::where('status', 'posted')->where('posted_at', '>=', $monthStart)->sum('total'),
            'draft_count' => SalesInvoice::where('status', 'draft')->count(),
        ] : null;

        $purchases = $can['purchases'] ? [
            'month_total' => (float) PurchaseInvoice::where('status', 'posted')->where('posted_at', '>=', $monthStart)->sum('total'),
            'draft_count' => PurchaseInvoice::where('status', 'draft')->count(),
        ] : null;

        $cashBalance = $can['cash'] ? round(app(EmployeeScopeService::class)->cashAccounts()->sum(function (CashAccount $account) {
            return (float) $account->opening_balance
                + (float) ReceiptVoucher::where('cash_account_id', $account->id)->where('status', 'posted')->sum('amount')
                - (float) PaymentVoucher::where('cash_account_id', $account->id)->where('status', 'posted')->sum('amount');
        }), 2) : null;

        $parties = $can['parties'] ? [
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
        ] : null;

        $activeQuotations = $can['quotations'] ? Quotation::where('status', 'sent')->count() : null;
        $activeExhibitions = $can['exhibitions'] ? Exhibition::where('status', 'active')->count() : null;
        $activeReservations = $can['ecommerce'] ? StoreReservation::where('status', 'active')->count() : null;

        $recentActivity = $can['activity']
            ? ActivityLog::with('employee')->latest('created_at')->limit(8)->get()
            : collect();

        $alerts = app(AlertService::class)->build();

        return view('dashboard', compact(
            'can', 'inventory', 'sales', 'purchases', 'cashBalance', 'parties',
            'activeQuotations', 'activeExhibitions', 'activeReservations',
            'recentActivity', 'alerts'
        ));
    }
}
