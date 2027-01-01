<?php

use App\Http\Controllers\AccountingAccountController;
use App\Http\Controllers\AiImageGenerationController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CardDesignController;
use App\Http\Controllers\CardTypeController;
use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\CashTransferController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PartyImportWizardController;
use App\Http\Controllers\CustomerPayoutController;
use App\Http\Controllers\CustomerReservationController;
use App\Http\Controllers\CustomerStatementController;
use App\Http\Controllers\DailyClosingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EcommerceController;
use App\Http\Controllers\EmployeeAccessController;
use App\Http\Controllers\EmployeeAdvanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeReportsController;
use App\Http\Controllers\EmployeeStatementController;
use App\Http\Controllers\ExhibitionClosingController;
use App\Http\Controllers\ExhibitionController;
use App\Http\Controllers\ExhibitionCustomerController;
use App\Http\Controllers\ExhibitionExpenseController;
use App\Http\Controllers\ExhibitionLetterController;
use App\Http\Controllers\ExhibitionPricingController;
use App\Http\Controllers\ExhibitionPrintSnapshotController;
use App\Http\Controllers\ExhibitionProductController;
use App\Http\Controllers\ExhibitionProductReturnGroupController;
use App\Http\Controllers\ExhibitionReturnController;
use App\Http\Controllers\ExhibitionSaleController;
use App\Http\Controllers\ExhibitionSupplierController;
use App\Http\Controllers\ExhibitionTransferVoucherController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\GoldBalanceController;
use App\Http\Controllers\GoldPriceController;
use App\Http\Controllers\JewelryItemController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\MainAccountingController;
use App\Http\Controllers\MainReportsController;
use App\Http\Controllers\VatDetailReportController;
use App\Http\Controllers\OfferReturnController;
use App\Http\Controllers\OfferVoucherController;
use App\Http\Controllers\OpeningBalanceController;
use App\Http\Controllers\PaymentVoucherController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\PrintCardsController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\PrintTemplateController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductVariantDefinitionController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\PurchaseVoucherController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\QuotationReturnController;
use App\Http\Controllers\ReceiptVoucherController;
use App\Http\Controllers\ReleaseNotesController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WeightReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SharedPurchaseVoucherController;
use App\Http\Controllers\StocktakeController;
use App\Http\Controllers\StockReportsController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierStatementController;
use App\Http\Controllers\UnpaidItemController;
use App\Http\Controllers\VariantPriceController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\GoldScrapController;
use App\Http\Controllers\WeightStocktakeController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

// اختيار/تبديل/إنشاء الشركة (workspace) — تحتاج تسجيل دخول مركزي فقط، بدون workspace
// محلولة مسبقًا أو صلاحيات صفحات (دورة حياة سابقة لهما). راجع warm-honking-pelican.md.
Route::middleware(['auth'])->group(function () {
    Route::get('/subscription/expired', [SubscriptionController::class, 'expired'])->name('subscription.expired');
    Route::get('/workspaces', [WorkspaceController::class, 'choose'])->name('workspaces.choose');
    Route::post('/workspaces/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');
    Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::patch('/workspaces/{workspace}', [WorkspaceController::class, 'update'])->name('workspaces.update');
    // ثيم الواجهة الشخصي (العصري/الكلاسيكي): من صفحة اختيار المساحة (المالك) ومن الإعدادات العامة (كل مستخدم)
    Route::put('/account/theme', [\App\Http\Controllers\AccountThemeController::class, 'update'])->name('account.theme');
    Route::post('/workspaces/{workspace}/clone-chart', [WorkspaceController::class, 'cloneChart'])->name('workspaces.clone-chart');
    Route::delete('/workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
});

Route::middleware(['auth', 'workspace', 'subscription', 'page-permission', 'no-stock-guard'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/sections/{section}', [\App\Http\Controllers\SectionController::class, 'show'])->name('sections.show');
    // مضيف النوافذ لواجهة V2: الشريط + iframe لكل نافذة (resources/js/v2/shell.js). لمستخدم V1 يرجع للوحة التحكم.
    Route::get('/windows', fn () => ui_v2() ? view('v2.windows') : redirect()->route('dashboard'))->name('windows');
    Route::get('/main/accounting/chart', [MainAccountingController::class, 'chart'])->name('main.accounting.chart');
    Route::get('/main/accounting/chart/print', [MainAccountingController::class, 'print'])->name('main.accounting.chart.print');
    Route::get('/main/reports', [MainReportsController::class, 'index'])->name('main.reports.index');
    Route::get('/main/reports/print', [MainReportsController::class, 'print'])->name('main.reports.print');
    Route::get('/main/employees/reports', [EmployeeReportsController::class, 'index'])->name('main.employees.reports');
    Route::get('/main/employees/reports/print', [EmployeeReportsController::class, 'print'])->name('main.employees.reports.print');
    Route::get('/main/employees/reports/export', [EmployeeReportsController::class, 'export'])->name('main.employees.reports.export');

    // المحلات والأفرع المؤجَّرة — الإدارة العامة، للمالك/الأدمن فقط (يفرضه الكنترولر)
    Route::get('/main/shops', [ShopController::class, 'index'])->name('main.shops.index');
    Route::get('/main/shops/create', [ShopController::class, 'create'])->name('main.shops.create');
    Route::post('/main/shops', [ShopController::class, 'store'])->name('main.shops.store');
    Route::get('/main/shops/{shop}', [ShopController::class, 'show'])->name('main.shops.show');
    Route::get('/main/shops/{shop}/edit', [ShopController::class, 'edit'])->name('main.shops.edit');
    Route::put('/main/shops/{shop}', [ShopController::class, 'update'])->name('main.shops.update');
    Route::delete('/main/shops/{shop}', [ShopController::class, 'destroy'])->name('main.shops.destroy');
    Route::put('/main/shops/{shop}/plan', [ShopController::class, 'savePlan'])->name('main.shops.plan.update');
    Route::get('/main/shops/{shop}/branches/{branch}', [ShopController::class, 'branch'])->name('main.shops.branches.show');
    Route::put('/main/shops/{shop}/branches/{branch}/lease', [ShopController::class, 'saveLease'])->name('main.shops.branches.lease.update');
    Route::delete('/main/shops/{shop}/branches/{branch}/leases/{lease}', [ShopController::class, 'destroyLease'])->name('main.shops.branches.lease.destroy');
    Route::patch('/main/shops/{shop}/branches/{branch}/payments/{payment}/pay', [ShopController::class, 'pay'])->name('main.shops.payments.pay');
    Route::patch('/main/shops/{shop}/branches/{branch}/payments/{payment}/unpay', [ShopController::class, 'unpay'])->name('main.shops.payments.unpay');

    Route::get('/releases', [ReleaseNotesController::class, 'index'])->name('releases');

    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/search', [EmployeeController::class, 'searchOptions'])->name('employees.search');
    Route::get('/employees/workspace-access/{workspace}/roles', [EmployeeController::class, 'workspaceRoles'])->name('employees.workspace-access.roles');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/toggle-active', [EmployeeController::class, 'toggleActive'])->name('employees.toggle-active');
    Route::get('/employees/{employee}/access', [EmployeeAccessController::class, 'edit'])->name('employees.access.edit');
    Route::put('/employees/{employee}/access', [EmployeeAccessController::class, 'update'])->name('employees.access.update');
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/employees-advances', [EmployeeAdvanceController::class, 'index'])->name('employees.advances');
    Route::get('/reports/employees', [EmployeeReportsController::class, 'index'])->name('employees.reports');
    Route::get('/reports/employees/print', [EmployeeReportsController::class, 'print'])->name('employees.reports.print');
    Route::get('/reports/employees/export', [EmployeeReportsController::class, 'export'])->name('employees.reports.export');
    Route::get('/payroll-runs', [PayrollRunController::class, 'index'])->name('payroll-runs.index');
    Route::post('/payroll-runs', [PayrollRunController::class, 'store'])->name('payroll-runs.store');
    Route::get('/payroll-runs/{payrollRun}/print', [PayrollRunController::class, 'print'])->name('payroll-runs.print');
    Route::get('/payroll-runs/{payrollRun}', [PayrollRunController::class, 'show'])->name('payroll-runs.show');
    Route::put('/payroll-runs/{payrollRun}', [PayrollRunController::class, 'update'])->name('payroll-runs.update');
    Route::post('/payroll-runs/{payrollRun}/columns', [PayrollRunController::class, 'storeColumn'])->name('payroll-runs.columns.store');
    Route::delete('/payroll-runs/{payrollRun}/columns/{column}', [PayrollRunController::class, 'destroyColumn'])->name('payroll-runs.columns.destroy');
    Route::patch('/payroll-runs/{payrollRun}/post', [PayrollRunController::class, 'post'])->name('payroll-runs.post');
    Route::delete('/payroll-runs/{payrollRun}', [PayrollRunController::class, 'destroy'])->name('payroll-runs.destroy');

    // العملاء
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/search', [CustomerController::class, 'searchOptions'])->name('customers.search');
    Route::get('/customers/{customer}/summary', [CustomerController::class, 'summary'])->whereNumber('customer')->name('customers.summary');
    Route::get('/customers/import/template', [CustomerController::class, 'importTemplate'])->name('customers.import.template');
    Route::get('/customers/import/wizard', [PartyImportWizardController::class, 'page'])->defaults('kind', 'customer')->name('customers.import.wizard');
    Route::post('/customers/import/analyze', [PartyImportWizardController::class, 'analyze'])->defaults('kind', 'customer')->name('customers.import.analyze');
    Route::post('/customers/import/preview', [PartyImportWizardController::class, 'preview'])->defaults('kind', 'customer')->name('customers.import.preview');
    Route::post('/customers/import/commit', [PartyImportWizardController::class, 'commit'])->defaults('kind', 'customer')->name('customers.import.commit');
    Route::post('/customers/import', [CustomerController::class, 'importUpload'])->name('customers.import.upload');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers/{customer}/comments', [CustomerController::class, 'addComment'])->name('customers.comment');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore');
    Route::delete('/customers/{customer}/force', [CustomerController::class, 'forceDestroy'])->name('customers.force-destroy');
    // المرحلة 5 من ميزة "سجل مخاطر العميل": مراجعة نتيجة فحص قوائم العقوبات (تأكيد/رفض).
    Route::post('/customers/{customer}/sanctions-results/{sanctionsResult}/review', [CustomerController::class, 'reviewSanctionsResult'])->name('customers.sanctions-results.review');

    // الموردون
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/suppliers/search', [SupplierController::class, 'searchOptions'])->name('suppliers.search');
    Route::get('/suppliers/import/template', [SupplierController::class, 'importTemplate'])->name('suppliers.import.template');
    Route::get('/suppliers/import/wizard', [PartyImportWizardController::class, 'page'])->defaults('kind', 'supplier')->name('suppliers.import.wizard');
    Route::post('/suppliers/import/analyze', [PartyImportWizardController::class, 'analyze'])->defaults('kind', 'supplier')->name('suppliers.import.analyze');
    Route::post('/suppliers/import/preview', [PartyImportWizardController::class, 'preview'])->defaults('kind', 'supplier')->name('suppliers.import.preview');
    Route::post('/suppliers/import/commit', [PartyImportWizardController::class, 'commit'])->defaults('kind', 'supplier')->name('suppliers.import.commit');
    Route::post('/suppliers/import', [SupplierController::class, 'importUpload'])->name('suppliers.import.upload');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
    Route::get('/suppliers/{supplier}/summary', [SupplierController::class, 'summary'])->whereNumber('supplier')->name('suppliers.summary');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::post('/suppliers/{supplier}/comments', [SupplierController::class, 'addComment'])->name('suppliers.comment');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
    Route::patch('/suppliers/{supplier}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore');
    Route::delete('/suppliers/{supplier}/force', [SupplierController::class, 'forceDestroy'])->name('suppliers.force-destroy');

    // الرصيد الافتتاحي
    Route::get('/opening-balances', [OpeningBalanceController::class, 'index'])->name('opening-balances.index');
    Route::post('/opening-balances', [OpeningBalanceController::class, 'store'])->name('opening-balances.store');
    Route::patch('/opening-balances/{openingBalance}/post', [OpeningBalanceController::class, 'post'])->name('opening-balances.post');
    Route::patch('/opening-balances/{openingBalance}/cancel', [OpeningBalanceController::class, 'cancel'])->name('opening-balances.cancel');
    Route::get('/opening-balances/import/template/{type}', [OpeningBalanceController::class, 'importTemplate'])->name('opening-balances.import.template');
    Route::post('/opening-balances/import', [OpeningBalanceController::class, 'importUpload'])->name('opening-balances.import.upload');
    Route::get('/opening-balances/import/preview', [OpeningBalanceController::class, 'importPreview'])->name('opening-balances.import-preview');
    Route::post('/opening-balances/import/confirm', [OpeningBalanceController::class, 'importStore'])->name('opening-balances.import.store');

    // كشوفات الحساب
    Route::get('/reports/customer-statement', [CustomerStatementController::class, 'show'])->name('customer-statement');
    Route::get('/reports/customer-statement/items', [CustomerStatementController::class, 'items'])->name('customer-statement.items');
    Route::get('/reports/customer-statement/items/print', [CustomerStatementController::class, 'itemsPrint'])->name('customer-statement.items.print');
    Route::get('/reports/customer-statement/export', [CustomerStatementController::class, 'export'])->name('customer-statement.export');
    Route::get('/reports/customer-statement/print', [CustomerStatementController::class, 'print'])->name('customer-statement.print');
    Route::get('/reports/employee-statement', [EmployeeStatementController::class, 'show'])->name('employee-statement');
    Route::get('/reports/employee-statement/export', [EmployeeStatementController::class, 'export'])->name('employee-statement.export');
    Route::get('/reports/employee-statement/print', [EmployeeStatementController::class, 'print'])->name('employee-statement.print');
    Route::get('/reports/supplier-statement', [SupplierStatementController::class, 'show'])->name('supplier-statement');
    Route::get('/reports/supplier-statement/items', [SupplierStatementController::class, 'items'])->name('supplier-statement.items');
    Route::get('/reports/supplier-statement/items/print', [SupplierStatementController::class, 'itemsPrint'])->name('supplier-statement.items.print');
    Route::get('/reports/supplier-statement/export', [SupplierStatementController::class, 'export'])->name('supplier-statement.export');
    Route::get('/reports/supplier-statement/print', [SupplierStatementController::class, 'print'])->name('supplier-statement.print');

    // التقارير
    Route::get('/reports/consignment', [ReportController::class, 'consignment'])->name('reports.consignment')->middleware('report-kind:pieces');
    Route::get('/reports/consignment/export', [ReportController::class, 'consignmentExport'])->name('reports.consignment.export')->middleware('report-kind:pieces');
    Route::get('/reports/consignment/print', [ReportController::class, 'consignmentPrint'])->name('reports.consignment.print')->middleware('report-kind:pieces');
    Route::get('/reports/sales-profit', [ReportController::class, 'salesProfit'])->name('reports.sales-profit')->middleware('report-kind:pieces');
    Route::get('/reports/sales-profit/export', [ReportController::class, 'salesProfitExport'])->name('reports.sales-profit.export')->middleware('report-kind:pieces');
    Route::get('/reports/sales-profit/print', [ReportController::class, 'salesProfitPrint'])->name('reports.sales-profit.print')->middleware('report-kind:pieces');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory')->middleware('report-kind:pieces');
    Route::get('/reports/stock-balances', [StockReportsController::class, 'balances'])->name('reports.stock-balances')->middleware('report-kind:pieces');
    Route::get('/reports/item-movements', [StockReportsController::class, 'movements'])->name('reports.item-movements')->middleware('report-kind:pieces');
    Route::get('/reports/stock-turnover', [StockReportsController::class, 'turnover'])->name('reports.stock-turnover')->middleware('report-kind:pieces');
    Route::get('/reports/inventory/export', [ReportController::class, 'inventoryExport'])->name('reports.inventory.export')->middleware('report-kind:pieces');
    Route::get('/reports/inventory/print', [ReportController::class, 'inventoryPrint'])->name('reports.inventory.print')->middleware('report-kind:pieces');
    Route::get('/reports/offer-vouchers', [ReportController::class, 'offerVouchers'])->name('reports.offer-vouchers')->middleware('report-kind:pieces');
    Route::get('/reports/offer-vouchers/export', [ReportController::class, 'offerVouchersExport'])->name('reports.offer-vouchers.export')->middleware('report-kind:pieces');
    Route::get('/reports/offer-vouchers/print', [ReportController::class, 'offerVouchersPrint'])->name('reports.offer-vouchers.print')->middleware('report-kind:pieces');

    Route::get('/reports/aging', [ReportController::class, 'agingReport'])->name('reports.aging');
    Route::get('/reports/aging/export', [ReportController::class, 'agingReportExport'])->name('reports.aging.export');
    Route::get('/reports/aging/print', [ReportController::class, 'agingReportPrint'])->name('reports.aging.print');

    Route::get('/reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases')->middleware('report-kind:pieces');
    Route::get('/reports/purchases/export', [ReportController::class, 'purchasesExport'])->name('reports.purchases.export')->middleware('report-kind:pieces');
    Route::get('/reports/purchases/print', [ReportController::class, 'purchasesPrint'])->name('reports.purchases.print')->middleware('report-kind:pieces');

    Route::get('/reports/vat', [ReportController::class, 'vat'])->name('reports.vat');
    Route::get('/reports/vat/export', [ReportController::class, 'vatExport'])->name('reports.vat.export');
    Route::get('/reports/vat/print', [ReportController::class, 'vatPrint'])->name('reports.vat.print');

    // كشفا ضريبة المبيعات والمشتريات التفصيليان (فاتورة بفاتورة) — يعملان في كل أنواع المساحات
    Route::get('/reports/vat-sales-detail', [VatDetailReportController::class, 'sales'])->name('reports.vat-sales-detail');
    Route::get('/reports/vat-sales-detail/export', [VatDetailReportController::class, 'salesExport'])->name('reports.vat-sales-detail.export');
    Route::get('/reports/vat-sales-detail/print', [VatDetailReportController::class, 'salesPrint'])->name('reports.vat-sales-detail.print');
    // تقارير المبيعات: الصفرية / المشغول / نقد وشبكة — وحدة «تقارير المبيعات» (وزن بدون مخزون، تُفعَّل من الإعدادات › الوحدات)
    Route::get('/reports/gold-sales', [\App\Http\Controllers\GoldSalesReportController::class, 'index'])->name('reports.gold-sales');
    Route::get('/reports/gold-sales/export', [\App\Http\Controllers\GoldSalesReportController::class, 'export'])->name('reports.gold-sales.export');
    Route::get('/reports/gold-sales/print', [\App\Http\Controllers\GoldSalesReportController::class, 'print'])->name('reports.gold-sales.print');
    // تقرير الكسر: الذهب المستعمل المشترى من العملاء (سندات الشراء) — وحدة «تقرير الكسر» (وزن بدون مخزون)
    Route::get('/reports/scrap', [\App\Http\Controllers\ScrapReportController::class, 'index'])->name('reports.scrap');
    Route::get('/reports/scrap/export', [\App\Http\Controllers\ScrapReportController::class, 'export'])->name('reports.scrap.export');
    Route::get('/reports/scrap/print', [\App\Http\Controllers\ScrapReportController::class, 'print'])->name('reports.scrap.print');
    // الإقرار الضريبي بخانات نموذج زاتكا — وحدة «الإقرار الضريبي» (وزن بدون مخزون)
    Route::get('/reports/vat-return', [\App\Http\Controllers\VatReturnController::class, 'index'])->name('reports.vat-return');
    Route::get('/reports/vat-return/export', [\App\Http\Controllers\VatReturnController::class, 'export'])->name('reports.vat-return.export');
    Route::get('/reports/vat-return/print', [\App\Http\Controllers\VatReturnController::class, 'print'])->name('reports.vat-return.print');
    Route::get('/reports/vat-purchases-detail', [VatDetailReportController::class, 'purchases'])->name('reports.vat-purchases-detail');
    Route::get('/reports/vat-purchases-detail/export', [VatDetailReportController::class, 'purchasesExport'])->name('reports.vat-purchases-detail.export');
    Route::get('/reports/vat-purchases-detail/print', [VatDetailReportController::class, 'purchasesPrint'])->name('reports.vat-purchases-detail.print');

    Route::get('/reports/exhibitions', [ReportController::class, 'exhibitionsReport'])->name('reports.exhibitions');
    Route::get('/reports/exhibitions/export', [ReportController::class, 'exhibitionsReportExport'])->name('reports.exhibitions.export');
    Route::get('/reports/exhibitions/print', [ReportController::class, 'exhibitionsReportPrint'])->name('reports.exhibitions.print');

    Route::get('/reports/commissions', [ReportController::class, 'commissionsReport'])->name('reports.commissions');
    Route::get('/reports/commissions/export', [ReportController::class, 'commissionsReportExport'])->name('reports.commissions.export');
    Route::get('/reports/commissions/print', [ReportController::class, 'commissionsReportPrint'])->name('reports.commissions.print');

    // تقارير مساحات «وزن» (مبنية على رصيد الوزن المجمّع وحركاته) — تُفتح في مساحة الوزن فقط.
    foreach (['balances', 'purchases', 'sales', 'offers'] as $weightReport) {
        Route::get("/reports/weight/{$weightReport}", [WeightReportController::class, 'show'])->defaults('report', $weightReport)->middleware('report-kind:weight')->name("reports.weight-{$weightReport}");
        Route::get("/reports/weight/{$weightReport}/export", [WeightReportController::class, 'export'])->defaults('report', $weightReport)->middleware('report-kind:weight')->name("reports.weight-{$weightReport}.export");
        Route::get("/reports/weight/{$weightReport}/print", [WeightReportController::class, 'print'])->defaults('report', $weightReport)->middleware('report-kind:weight')->name("reports.weight-{$weightReport}.print");
    }

    Route::get('/reports/gold-weight', [ReportController::class, 'goldWeightReport'])->name('reports.gold-weight');
    Route::get('/reports/gold-weight/export', [ReportController::class, 'goldWeightReportExport'])->name('reports.gold-weight.export');
    Route::get('/reports/gold-weight/print', [ReportController::class, 'goldWeightReportPrint'])->name('reports.gold-weight.print');

    // أنماط الزبائن النقديين المتكررة — المرحلة 4 من ميزة "سجل مخاطر العميل" (كشف تجزئة المعاملات)
    Route::get('/reports/walk-in-patterns', [SalesInvoiceController::class, 'walkInPatterns'])->name('reports.walk-in-patterns');

    Route::get('/reports/daily-position', [ReportController::class, 'dailyPosition'])->name('reports.daily-position');
    Route::get('/reports/daily-position/export', [ReportController::class, 'dailyPositionExport'])->name('reports.daily-position.export');
    Route::get('/reports/daily-position/print', [ReportController::class, 'dailyPositionPrint'])->name('reports.daily-position.print');

    // تقرير اليوم — خلاصة مبيعات ومشتريات وسندات اليوم
    Route::get('/reports/daily-activity', [\App\Http\Controllers\DailyActivityReportController::class, 'index'])->name('reports.daily-activity');
    Route::get('/reports/daily-activity/print', [\App\Http\Controllers\DailyActivityReportController::class, 'print'])->name('reports.daily-activity.print');
    Route::get('/reports/daily-activity/export', [\App\Http\Controllers\DailyActivityReportController::class, 'export'])->name('reports.daily-activity.export');

    // الإقفال اليومي
    Route::get('/reports/daily-closing', [DailyClosingController::class, 'index'])->name('reports.daily-closing.index');
    Route::get('/reports/daily-closing/create', [DailyClosingController::class, 'create'])->name('reports.daily-closing.create');
    Route::post('/reports/daily-closing', [DailyClosingController::class, 'store'])->name('reports.daily-closing.store');
    Route::get('/reports/daily-closing/range/print', [DailyClosingController::class, 'rangePrint'])->name('reports.daily-closing.range-print');
    Route::get('/reports/daily-closing/range/export', [DailyClosingController::class, 'rangeExport'])->name('reports.daily-closing.range-export');
    Route::get('/reports/daily-closing/{dailyClosing}', [DailyClosingController::class, 'show'])->name('reports.daily-closing.show');
    Route::get('/reports/daily-closing/{dailyClosing}/print', [DailyClosingController::class, 'print'])->name('reports.daily-closing.print');
    Route::post('/reports/daily-closing/{dailyClosing}/reopen', [DailyClosingController::class, 'reopen'])->name('reports.daily-closing.reopen');

    // سعر الذهب اليومي (مرحلة 8 — سعر مقترح قابل للتعديل، خدمة GoldPriceService بكاش قصير)
    Route::get('/gold-price/current', [GoldPriceController::class, 'current'])->name('gold-price.current');

    // التصنيفات
    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [ProductCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}', [ProductCategoryController::class, 'show'])->whereNumber('category')->name('categories.show');
    Route::get('/categories/{category}/edit',[ProductCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [ProductCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [ProductCategoryController::class, 'destroy'])->name('categories.destroy');

    // المستودعات
    Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses.index');
    Route::post('/warehouses', [WarehouseController::class, 'store'])->name('warehouses.store');
    Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('warehouses.update');
    Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->name('warehouses.destroy');

    // تعريفات المتغيرات
    Route::get('/variant-definitions', [ProductVariantDefinitionController::class, 'index'])->name('variant-definitions.index');
    Route::post('/variant-definitions', [ProductVariantDefinitionController::class, 'store'])->name('variant-definitions.store');
    Route::put('/variant-definitions/{variantDefinition}', [ProductVariantDefinitionController::class, 'update'])->name('variant-definitions.update');
    Route::delete('/variant-definitions/{variantDefinition}', [ProductVariantDefinitionController::class, 'destroy'])->name('variant-definitions.destroy');

    // القطع (المخزون)
    Route::get('/items', [JewelryItemController::class, 'index'])->name('items.index');
    Route::get('/items/search', [JewelryItemController::class, 'searchOptions'])->name('items.search');
    Route::get('/items/variant-definitions', [JewelryItemController::class, 'variantDefinitionOptions'])->name('items.variant-definitions');
    Route::post('/items/bulk/add-to-store', [JewelryItemController::class, 'bulkAddToStore'])->name('items.bulk.add-to-store');
    Route::post('/items/bulk/change-category', [JewelryItemController::class, 'bulkChangeCategory'])->name('items.bulk.change-category');
    Route::post('/items/bulk/change-sell-price', [JewelryItemController::class, 'bulkChangeSellPrice'])->name('items.bulk.change-sell-price');
    Route::get('/items/print-cards', [PrintCardsController::class, 'index'])->name('print-cards.index');
    Route::get('/items/print-cards/preview', [PrintCardsController::class, 'preview'])->name('print-cards.preview');
    Route::get('/items/print-cards/zpl', [PrintCardsController::class, 'zpl'])->name('print-cards.zpl');
    Route::post('/items/print-cards/preview', [PrintCardsController::class, 'preview'])->name('print-cards.preview.post');
    Route::post('/items/print-cards/zpl', [PrintCardsController::class, 'zpl'])->name('print-cards.zpl.post');
    Route::get('/items/print-cards/documents', [PrintCardsController::class, 'documents'])->name('print-cards.documents');
    Route::post('/items/print-cards/documents/items', [PrintCardsController::class, 'documentItems'])->name('print-cards.documents.items');
    Route::get('/items/{item}/edit', [JewelryItemController::class, 'edit'])->name('items.edit');
    Route::get('/items/{item}', [JewelryItemController::class, 'show'])->name('items.show');
    Route::get('/items/{item}/movements', [JewelryItemController::class, 'movements'])->name('items.movements');
    Route::put('/items/{item}', [JewelryItemController::class, 'update'])->name('items.update');
    Route::patch('/items/{item}/restore-missing', [JewelryItemController::class, 'restoreMissing'])->name('items.restore-missing');
    Route::patch('/items/{item}/toggle-store', [JewelryItemController::class, 'toggleStore'])->name('items.toggle-store');
    Route::post('/items/{item}/images', [JewelryItemController::class, 'addImages'])->name('items.add-images');
    Route::delete('/items/{item}/images/{image}', [JewelryItemController::class, 'removeImage'])->name('items.remove-image');
    Route::get('/ai-images', [AiImageGenerationController::class, 'index'])->name('ai-images.index');
    Route::post('/items/{item}/ai-images', [AiImageGenerationController::class, 'store'])->name('items.ai-images.store');
    Route::get('/items/{item}/ai-images/{generation}', [AiImageGenerationController::class, 'show'])->name('items.ai-images.show');
    Route::post('/items/{item}/ai-images/{generation}/apply', [AiImageGenerationController::class, 'apply'])->name('items.ai-images.apply');

    // الجرد
    Route::get('/stocktakes', [StocktakeController::class, 'index'])->name('stocktakes.index');
    Route::get('/stocktakes/create', [StocktakeController::class, 'create'])->name('stocktakes.create');
    Route::get('/stocktakes/pickable-items', [StocktakeController::class, 'pickableItems'])->name('stocktakes.pickable-items');
    Route::get('/stocktakes/compare', [StocktakeController::class, 'compare'])->name('stocktakes.compare');
    Route::get('/stocktakes/compare/export', [StocktakeController::class, 'compareExport'])->name('stocktakes.compare.export');
    Route::post('/stocktakes', [StocktakeController::class, 'store'])->name('stocktakes.store');
    Route::get('/stocktakes/{stocktake}', [StocktakeController::class, 'show'])->name('stocktakes.show');
    Route::get('/stocktakes/{stocktake}/print', [StocktakeController::class, 'printPreview'])->name('stocktakes.print');
    Route::get('/stocktakes/{stocktake}/export', [StocktakeController::class, 'export'])->name('stocktakes.export');
    Route::post('/stocktakes/{stocktake}/lines', [StocktakeController::class, 'addLines'])->name('stocktakes.add-lines');
    Route::patch('/stocktakes/{stocktake}/post', [StocktakeController::class, 'post'])->name('stocktakes.post');
    Route::patch('/stocktakes/{stocktake}/cancel', [StocktakeController::class, 'cancel'])->name('stocktakes.cancel');

    // الجرد العام لرصيد الذهب بالوزن (مقارنة/عرض فقط — بدون أي قيد محاسبي)
    Route::get('/weight-stocktakes', [WeightStocktakeController::class, 'index'])->name('weight-stocktakes.index');
    Route::post('/weight-stocktakes', [WeightStocktakeController::class, 'store'])->name('weight-stocktakes.store');
    Route::get('/weight-stocktakes/{weightStocktake}', [WeightStocktakeController::class, 'show'])->name('weight-stocktakes.show');

    // إتلاف الذهب (مساحة وزن فقط): تحويل من عيار أقل إلى عيار 24 بحساب فرق العيار تلقائيًا
    Route::middleware('report-kind:weight')->group(function () {
        Route::get('/gold-scraps', [GoldScrapController::class, 'index'])->name('gold-scraps.index');
        Route::get('/gold-scraps/create', [GoldScrapController::class, 'create'])->name('gold-scraps.create');
        Route::post('/gold-scraps', [GoldScrapController::class, 'store'])->name('gold-scraps.store');
        Route::get('/gold-scraps/{goldScrap}', [GoldScrapController::class, 'show'])->name('gold-scraps.show');
    });

    // شاشة عرض أرصدة الذهب بالوزن (قائمة + سجل حركة تفصيلي لكل تصنيف×مستودع) — عرض فقط
    Route::get('/gold-balances', [GoldBalanceController::class, 'index'])->name('gold-balances.index');
    Route::get('/gold-balances/movements', [GoldBalanceController::class, 'movements'])->name('gold-balances.movements');
    Route::get('/gold-balances/{balance}', [GoldBalanceController::class, 'show'])->name('gold-balances.show');

    // شجرة الحسابات
    Route::get('/accounting/accounts', [AccountingAccountController::class, 'index'])->name('accounting.accounts.index');
    Route::get('/accounting/accounts/next-code', [AccountingAccountController::class, 'nextCode'])->name('accounting.accounts.next-code');
    Route::post('/accounting/accounts/initialize', [AccountingAccountController::class, 'initialize'])->name('accounting.accounts.initialize');
    Route::post('/accounting/accounts', [AccountingAccountController::class, 'store'])->name('accounting.accounts.store');
    Route::put('/accounting/accounts/{account}', [AccountingAccountController::class, 'update'])->name('accounting.accounts.update');
    Route::delete('/accounting/accounts/{account}', [AccountingAccountController::class, 'destroy'])->name('accounting.accounts.destroy');

    // القيود اليومية
    Route::get('/accounting/journal-entries', [JournalEntryController::class, 'index'])->name('accounting.journal-entries.index');
    Route::get('/accounting/journal-entries/create', [JournalEntryController::class, 'create'])->name('accounting.journal-entries.create');
    Route::post('/accounting/journal-entries/autosave', [JournalEntryController::class, 'autosave'])->name('accounting.journal-entries.autosave');
    Route::post('/accounting/journal-entries', [JournalEntryController::class, 'store'])->name('accounting.journal-entries.store');
    Route::get('/accounting/journal-entries/import/template', [JournalEntryController::class, 'importTemplate'])->name('accounting.journal-entries.import.template');
    Route::post('/accounting/journal-entries/import', [JournalEntryController::class, 'importUpload'])->name('accounting.journal-entries.import.upload');
    Route::get('/accounting/journal-entries/{journalEntry}/print', [JournalEntryController::class, 'print'])->name('accounting.journal-entries.print');
    Route::get('/accounting/journal-entries/{journalEntry}/edit', [JournalEntryController::class, 'edit'])->name('accounting.journal-entries.edit');
    Route::put('/accounting/journal-entries/{journalEntry}', [JournalEntryController::class, 'update'])->name('accounting.journal-entries.update');
    Route::get('/accounting/journal-entries/{journalEntry}', [JournalEntryController::class, 'show'])->name('accounting.journal-entries.show');
    Route::patch('/accounting/journal-entries/{journalEntry}/post', [JournalEntryController::class, 'post'])->name('accounting.journal-entries.post');
    Route::patch('/accounting/journal-entries/{journalEntry}/approve-imbalance-exception', [JournalEntryController::class, 'approveImbalanceException'])->name('accounting.journal-entries.imbalance-exception.post');
    Route::patch('/accounting/journal-entries/{journalEntry}/reverse', [JournalEntryController::class, 'reverse'])->name('accounting.journal-entries.reverse');
    Route::patch('/accounting/journal-entries/{journalEntry}/cancel', [JournalEntryController::class, 'cancel'])->name('accounting.journal-entries.cancel');

    // التقارير المالية
    Route::get('/accounting/reports/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('accounting.reports.trial-balance');
    Route::get('/accounting/reports/trial-balance/print', [FinancialReportController::class, 'trialBalancePrint'])->name('accounting.reports.trial-balance.print');
    Route::get('/accounting/reports/trial-balance/export', [FinancialReportController::class, 'trialBalanceExport'])->name('accounting.reports.trial-balance.export');
    Route::get('/accounting/reports/balance-sheet', [FinancialReportController::class, 'balanceSheet'])->name('accounting.reports.balance-sheet');
    Route::get('/accounting/reports/balance-sheet/print', [FinancialReportController::class, 'balanceSheetPrint'])->name('accounting.reports.balance-sheet.print');
    Route::get('/accounting/reports/income-statement', [FinancialReportController::class, 'incomeStatement'])->name('accounting.reports.income-statement');
    Route::get('/accounting/reports/income-statement/print', [FinancialReportController::class, 'incomeStatementPrint'])->name('accounting.reports.income-statement.print');
    Route::get('/accounting/reports/cash-flow', [FinancialReportController::class, 'cashFlow'])->name('accounting.reports.cash-flow');
    Route::get('/accounting/reports/cash-flow/print', [FinancialReportController::class, 'cashFlowPrint'])->name('accounting.reports.cash-flow.print');
    Route::get('/accounting/reports/general-ledger', [FinancialReportController::class, 'generalLedger'])->name('accounting.reports.general-ledger');
    Route::get('/accounting/reports/general-ledger/print', [FinancialReportController::class, 'generalLedgerPrint'])->name('accounting.reports.general-ledger.print');
    Route::get('/accounting/reports/party-balances', [FinancialReportController::class, 'partyBalances'])->name('accounting.reports.party-balances');
    Route::get('/accounting/reports/party-balances/print', [FinancialReportController::class, 'partyBalancesPrint'])->name('accounting.reports.party-balances.print');
    Route::get('/accounting/reports/control-report', [FinancialReportController::class, 'controlReport'])->name('accounting.reports.control-report');

    // الصناديق
    Route::get('/accounting/cash-accounts', [CashAccountController::class, 'index'])->name('accounting.cash-accounts.index');
    Route::get('/accounting/cash-accounts/create', [CashAccountController::class, 'create'])->name('accounting.cash-accounts.create');
    Route::post('/accounting/cash-accounts', [CashAccountController::class, 'store'])->name('accounting.cash-accounts.store');
    Route::get('/accounting/cash-accounts/{cashAccount}/edit', [CashAccountController::class, 'edit'])->name('accounting.cash-accounts.edit');
    Route::put('/accounting/cash-accounts/{cashAccount}', [CashAccountController::class, 'update'])->name('accounting.cash-accounts.update');

    // سندات القبض
    Route::get('/accounting/receipt-vouchers', [ReceiptVoucherController::class, 'index'])->name('accounting.receipt-vouchers.index');
    Route::post('/accounting/receipt-vouchers', [ReceiptVoucherController::class, 'store'])->name('accounting.receipt-vouchers.store');
    Route::get('/accounting/receipt-vouchers/import/template', [ReceiptVoucherController::class, 'importTemplate'])->name('accounting.receipt-vouchers.import.template');
    Route::post('/accounting/receipt-vouchers/import', [ReceiptVoucherController::class, 'importUpload'])->name('accounting.receipt-vouchers.import.upload');
    Route::get('/accounting/receipt-vouchers/import/preview', [ReceiptVoucherController::class, 'importPreview'])->name('accounting.receipt-vouchers.import-preview');
    Route::post('/accounting/receipt-vouchers/import/confirm', [ReceiptVoucherController::class, 'importStore'])->name('accounting.receipt-vouchers.import.store');
    Route::get('/accounting/receipt-vouchers/{receiptVoucher}', [ReceiptVoucherController::class, 'show'])->name('accounting.receipt-vouchers.show');
    Route::put('/accounting/receipt-vouchers/{receiptVoucher}', [ReceiptVoucherController::class, 'update'])->name('accounting.receipt-vouchers.update');
    Route::patch('/accounting/receipt-vouchers/{receiptVoucher}/post', [ReceiptVoucherController::class, 'post'])->name('accounting.receipt-vouchers.post');
    Route::patch('/accounting/receipt-vouchers/{receiptVoucher}/reverse', [ReceiptVoucherController::class, 'reverse'])->name('accounting.receipt-vouchers.reverse');
    Route::patch('/accounting/receipt-vouchers/{receiptVoucher}/cancel', [ReceiptVoucherController::class, 'cancel'])->name('accounting.receipt-vouchers.cancel');
    Route::get('/accounting/receipt-vouchers/{receiptVoucher}/print', [ReceiptVoucherController::class, 'print'])->name('accounting.receipt-vouchers.print');

    // سندات الصرف
    Route::get('/accounting/payment-vouchers', [PaymentVoucherController::class, 'index'])->name('accounting.payment-vouchers.index');
    Route::post('/accounting/payment-vouchers', [PaymentVoucherController::class, 'store'])->name('accounting.payment-vouchers.store');
    Route::get('/accounting/payment-vouchers/import/template', [PaymentVoucherController::class, 'importTemplate'])->name('accounting.payment-vouchers.import.template');
    Route::post('/accounting/payment-vouchers/import', [PaymentVoucherController::class, 'importUpload'])->name('accounting.payment-vouchers.import.upload');
    Route::get('/accounting/payment-vouchers/import/preview', [PaymentVoucherController::class, 'importPreview'])->name('accounting.payment-vouchers.import-preview');
    Route::post('/accounting/payment-vouchers/import/confirm', [PaymentVoucherController::class, 'importStore'])->name('accounting.payment-vouchers.import.store');
    Route::get('/accounting/payment-vouchers/due-items', [PaymentVoucherController::class, 'dueItems'])->name('accounting.payment-vouchers.due-items');
    Route::get('/accounting/payment-vouchers/{paymentVoucher}', [PaymentVoucherController::class, 'show'])->name('accounting.payment-vouchers.show');
    Route::put('/accounting/payment-vouchers/{paymentVoucher}', [PaymentVoucherController::class, 'update'])->name('accounting.payment-vouchers.update');
    Route::patch('/accounting/payment-vouchers/{paymentVoucher}/post', [PaymentVoucherController::class, 'post'])->name('accounting.payment-vouchers.post');
    Route::patch('/accounting/payment-vouchers/{paymentVoucher}/return-receipt', [PaymentVoucherController::class, 'returnReceipt'])->name('accounting.payment-vouchers.return-receipt');
    Route::patch('/accounting/payment-vouchers/{paymentVoucher}/cancel', [PaymentVoucherController::class, 'cancel'])->name('accounting.payment-vouchers.cancel');
    Route::get('/accounting/payment-vouchers/{paymentVoucher}/print', [PaymentVoucherController::class, 'print'])->name('accounting.payment-vouchers.print');

    // التحويل بين الصناديق
    Route::get('/accounting/cash-transfers', [CashTransferController::class, 'index'])->name('accounting.cash-transfers.index');
    Route::post('/accounting/cash-transfers', [CashTransferController::class, 'store'])->name('accounting.cash-transfers.store');
    Route::patch('/accounting/cash-transfers/{cashTransfer}/post', [CashTransferController::class, 'post'])->name('accounting.cash-transfers.post');
    Route::patch('/accounting/cash-transfers/{cashTransfer}/cancel', [CashTransferController::class, 'cancel'])->name('accounting.cash-transfers.cancel');
    // المصروفات — وحدة «المصروفات» (وزن بدون مخزون، تُفعَّل من الإعدادات › الوحدات)
    Route::get('/accounting/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('accounting.expenses.index');
    Route::post('/accounting/expenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('accounting.expenses.store');
    Route::patch('/accounting/expenses/{expense}/post', [\App\Http\Controllers\ExpenseController::class, 'post'])->name('accounting.expenses.post');
    Route::patch('/accounting/expenses/{expense}/cancel', [\App\Http\Controllers\ExpenseController::class, 'cancel'])->name('accounting.expenses.cancel');

    // الأصول الثابتة
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::post('/assets/quick-accounts', [AssetController::class, 'quickStoreAccount'])->name('assets.quick-accounts.store');
    Route::post('/assets/quick-cash-accounts', [AssetController::class, 'quickStoreCashAccount'])->name('assets.quick-cash-accounts.store');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
    Route::post('/assets/{asset}/depreciations', [AssetController::class, 'storeDepreciation'])->name('assets.depreciations.store');
    Route::patch('/assets/{asset}/depreciations/{assetDepreciation}/post', [AssetController::class, 'postDepreciation'])->name('assets.depreciations.post');

    // فواتير الشراء
    Route::get('/purchase-invoices', [PurchaseInvoiceController::class, 'index'])->name('purchase-invoices.index');
    Route::get('/purchase-invoices/search', [PurchaseInvoiceController::class, 'searchOptions'])->name('purchase-invoices.search');
    Route::get('/purchase-invoices/create', [PurchaseInvoiceController::class, 'create'])->name('purchase-invoices.create');
    Route::get('/purchase-invoices/import/template', [PurchaseInvoiceController::class, 'importTemplate'])->name('purchase-invoices.import.template');
    Route::post('/purchase-invoices/import', [PurchaseInvoiceController::class, 'importUpload'])->name('purchase-invoices.import.upload');
    Route::post('/purchase-invoices', [PurchaseInvoiceController::class, 'store'])->name('purchase-invoices.store');
    Route::get('/purchase-invoices/{purchaseInvoice}/edit', [PurchaseInvoiceController::class, 'edit'])->name('purchase-invoices.edit');
    Route::put('/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'update'])->name('purchase-invoices.update');
    Route::patch('/purchase-invoices/{purchaseInvoice}/post', [PurchaseInvoiceController::class, 'post'])->name('purchase-invoices.post');
    Route::get('/purchase-invoices/{purchaseInvoice}/post', fn (\App\Models\PurchaseInvoice $purchaseInvoice) => redirect()->route('purchase-invoices.show', $purchaseInvoice));
    Route::patch('/purchase-invoices/{purchaseInvoice}/cancel', [PurchaseInvoiceController::class, 'cancel'])->name('purchase-invoices.cancel');
    Route::get('/purchase-invoices/{purchaseInvoice}', [PurchaseInvoiceController::class, 'show'])->name('purchase-invoices.show');
    Route::get('/purchase-invoices/{purchaseInvoice}/print', [PurchaseInvoiceController::class, 'print'])->name('purchase-invoices.print');
    Route::post('/purchase-invoices/{purchaseInvoice}/payments', [\App\Http\Controllers\PurchaseInvoicePaymentController::class, 'store'])->name('purchase-invoices.payments.store');
    Route::patch('/purchase-invoices/{purchaseInvoice}/payments/{payment}/cancel', [\App\Http\Controllers\PurchaseInvoicePaymentController::class, 'cancel'])->name('purchase-invoices.payments.cancel');
    Route::post('/purchase-invoices/{purchaseInvoice}/comments', [PurchaseInvoiceController::class, 'addComment'])->name('purchase-invoices.comment');
    Route::post('/purchase-invoices/{purchaseInvoice}/attachments', [PurchaseInvoiceController::class, 'addAttachment'])->name('purchase-invoices.attach');
    Route::get('/purchase-invoices/{purchaseInvoice}/attachments/{attachment}', [PurchaseInvoiceController::class, 'downloadAttachment'])->name('purchase-invoices.attachment');
    Route::delete('/purchase-invoices/{purchaseInvoice}/attachments/{attachment}', [PurchaseInvoiceController::class, 'removeAttachment'])->name('purchase-invoices.unattach');

    // مرتجعات الشراء
    Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])->name('purchase-returns.index');
    Route::get('/purchase-returns/search', [PurchaseReturnController::class, 'searchOptions'])->name('purchase-returns.search');
    Route::get('/purchase-returns/returnable-items', [PurchaseReturnController::class, 'returnableItems'])->name('purchase-returns.returnable-items');
    Route::get('/purchase-returns/create', [PurchaseReturnController::class, 'create'])->name('purchase-returns.create');
    Route::post('/purchase-returns', [PurchaseReturnController::class, 'store'])->name('purchase-returns.store');
    Route::get('/purchase-returns/{purchaseReturn}/edit', [PurchaseReturnController::class, 'edit'])->name('purchase-returns.edit');
    Route::put('/purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'update'])->name('purchase-returns.update');
    Route::patch('/purchase-returns/{purchaseReturn}/post', [PurchaseReturnController::class, 'post'])->name('purchase-returns.post');
    Route::get('/purchase-returns/{purchaseReturn}/post', fn (\App\Models\PurchaseReturn $purchaseReturn) => redirect()->route('purchase-returns.show', $purchaseReturn));
    Route::patch('/purchase-returns/{purchaseReturn}/cancel', [PurchaseReturnController::class, 'cancel'])->name('purchase-returns.cancel');
    Route::get('/purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('purchase-returns.show');
    Route::get('/purchase-returns/{purchaseReturn}/print', [PurchaseReturnController::class, 'print'])->name('purchase-returns.print');

    // سندات العرض
    Route::get('/offer-vouchers', [OfferVoucherController::class, 'index'])->name('offer-vouchers.index');
    Route::get('/offer-vouchers/search', [OfferVoucherController::class, 'searchOptions'])->name('offer-vouchers.search');
    Route::get('/offer-vouchers/create', [OfferVoucherController::class, 'create'])->name('offer-vouchers.create');
    Route::get('/offer-vouchers/import/template', [OfferVoucherController::class, 'importTemplate'])->name('offer-vouchers.import.template');
    Route::post('/offer-vouchers/import', [OfferVoucherController::class, 'importUpload'])->name('offer-vouchers.import.upload');
    Route::post('/offer-vouchers', [OfferVoucherController::class, 'store'])->name('offer-vouchers.store');
    Route::get('/offer-vouchers/{offerVoucher}/edit', [OfferVoucherController::class, 'edit'])->name('offer-vouchers.edit');
    Route::put('/offer-vouchers/{offerVoucher}', [OfferVoucherController::class, 'update'])->name('offer-vouchers.update');
    Route::patch('/offer-vouchers/{offerVoucher}/post', [OfferVoucherController::class, 'post'])->name('offer-vouchers.post');
    Route::get('/offer-vouchers/{offerVoucher}/post', fn (\App\Models\OfferVoucher $offerVoucher) => redirect()->route('offer-vouchers.show', $offerVoucher));
    Route::patch('/offer-vouchers/{offerVoucher}/cancel', [OfferVoucherController::class, 'cancel'])->name('offer-vouchers.cancel');
    Route::get('/offer-vouchers/{offerVoucher}', [OfferVoucherController::class, 'show'])->name('offer-vouchers.show');
    Route::get('/offer-vouchers/{offerVoucher}/print', [OfferVoucherController::class, 'print'])->name('offer-vouchers.print');
    Route::post('/offer-vouchers/{offerVoucher}/comments', [OfferVoucherController::class, 'addComment'])->name('offer-vouchers.comment');
    Route::post('/offer-vouchers/{offerVoucher}/attachments', [OfferVoucherController::class, 'addAttachment'])->name('offer-vouchers.attach');
    Route::get('/offer-vouchers/{offerVoucher}/attachments/{attachment}', [OfferVoucherController::class, 'downloadAttachment'])->name('offer-vouchers.attachment');
    Route::delete('/offer-vouchers/{offerVoucher}/attachments/{attachment}', [OfferVoucherController::class, 'removeAttachment'])->name('offer-vouchers.unattach');

    // سندات الشراء (توثيق فقط: بيانات العميل + صور القطع + صور الهوية)
    Route::get('/purchase-vouchers', [PurchaseVoucherController::class, 'index'])->name('purchase-vouchers.index');
    Route::get('/purchase-vouchers/create', [PurchaseVoucherController::class, 'create'])->name('purchase-vouchers.create');
    Route::post('/purchase-vouchers', [PurchaseVoucherController::class, 'store'])->name('purchase-vouchers.store');
    Route::get('/purchase-vouchers/{purchaseVoucher}/edit', [PurchaseVoucherController::class, 'edit'])->name('purchase-vouchers.edit');
    Route::put('/purchase-vouchers/{purchaseVoucher}', [PurchaseVoucherController::class, 'update'])->name('purchase-vouchers.update');
    Route::delete('/purchase-vouchers/{purchaseVoucher}', [PurchaseVoucherController::class, 'destroy'])->name('purchase-vouchers.destroy');
    Route::patch('/purchase-vouchers/{purchaseVoucher}/lock', [PurchaseVoucherController::class, 'lock'])->name('purchase-vouchers.lock');
    Route::patch('/purchase-vouchers/{purchaseVoucher}/regenerate-share', [PurchaseVoucherController::class, 'regenerateShare'])->name('purchase-vouchers.regenerate-share');
    Route::patch('/purchase-vouchers/{purchaseVoucher}/share-blur', [PurchaseVoucherController::class, 'updateShareBlur'])->name('purchase-vouchers.share-blur');
    Route::get('/purchase-vouchers/{purchaseVoucher}', [PurchaseVoucherController::class, 'show'])->name('purchase-vouchers.show');
    Route::get('/purchase-vouchers/{purchaseVoucher}/print', [PurchaseVoucherController::class, 'print'])->name('purchase-vouchers.print');
    Route::get('/purchase-vouchers/{purchaseVoucher}/images/{image}', [PurchaseVoucherController::class, 'image'])->name('purchase-vouchers.image');

    // مرتجعات سندات العرض
    Route::get('/offer-returns', [OfferReturnController::class, 'index'])->name('offer-returns.index');
    Route::get('/offer-returns/search', [OfferReturnController::class, 'searchOptions'])->name('offer-returns.search');
    Route::get('/offer-returns/returnable-items', [OfferReturnController::class, 'returnableItems'])->name('offer-returns.returnable-items');
    Route::get('/offer-returns/create', [OfferReturnController::class, 'create'])->name('offer-returns.create');
    Route::post('/offer-returns', [OfferReturnController::class, 'store'])->name('offer-returns.store');
    Route::get('/offer-returns/{offerReturn}/edit', [OfferReturnController::class, 'edit'])->name('offer-returns.edit');
    Route::put('/offer-returns/{offerReturn}', [OfferReturnController::class, 'update'])->name('offer-returns.update');
    Route::patch('/offer-returns/{offerReturn}/post', [OfferReturnController::class, 'post'])->name('offer-returns.post');
    Route::get('/offer-returns/{offerReturn}/post', fn (\App\Models\OfferReturn $offerReturn) => redirect()->route('offer-returns.show', $offerReturn));
    Route::patch('/offer-returns/{offerReturn}/cancel', [OfferReturnController::class, 'cancel'])->name('offer-returns.cancel');
    Route::get('/offer-returns/{offerReturn}', [OfferReturnController::class, 'show'])->name('offer-returns.show');
    Route::get('/offer-returns/{offerReturn}/print', [OfferReturnController::class, 'print'])->name('offer-returns.print');
    Route::post('/offer-returns/{offerReturn}/comments', [OfferReturnController::class, 'addComment'])->name('offer-returns.comment');
    Route::post('/offer-returns/{offerReturn}/attachments', [OfferReturnController::class, 'addAttachment'])->name('offer-returns.attach');
    Route::get('/offer-returns/{offerReturn}/attachments/{attachment}', [OfferReturnController::class, 'downloadAttachment'])->name('offer-returns.attachment');
    Route::delete('/offer-returns/{offerReturn}/attachments/{attachment}', [OfferReturnController::class, 'removeAttachment'])->name('offer-returns.unattach');

    // قطع مستحقة الدفع + سندات صرف العملاء
    Route::get('/unpaid-items', [UnpaidItemController::class, 'index'])->name('unpaid-items.index');
    Route::get('/customer-payouts', [CustomerPayoutController::class, 'index'])->name('customer-payouts.index');
    Route::get('/customer-payouts/create', [CustomerPayoutController::class, 'create'])->name('customer-payouts.create');
    Route::post('/customer-payouts', [CustomerPayoutController::class, 'store'])->name('customer-payouts.store');
    Route::get('/customer-payouts/{customerPayout}/edit', [CustomerPayoutController::class, 'edit'])->name('customer-payouts.edit');
    Route::put('/customer-payouts/{customerPayout}', [CustomerPayoutController::class, 'update'])->name('customer-payouts.update');
    Route::patch('/customer-payouts/{customerPayout}/post', [CustomerPayoutController::class, 'post'])->name('customer-payouts.post');
    Route::patch('/customer-payouts/{customerPayout}/cancel', [CustomerPayoutController::class, 'cancel'])->name('customer-payouts.cancel');
    Route::post('/customer-payouts/{customerPayout}/payments', [CustomerPayoutController::class, 'addPayment'])->name('customer-payouts.payments.pay');
    Route::get('/customer-payouts/{customerPayout}/payments/{payment}/print', [CustomerPayoutController::class, 'printPayment'])->name('customer-payouts.payments.print');
    Route::get('/customer-payouts/{customerPayout}', [CustomerPayoutController::class, 'show'])->name('customer-payouts.show');
    Route::get('/customer-payouts/{customerPayout}/print', [CustomerPayoutController::class, 'print'])->name('customer-payouts.print');

    // أسعار المتغيرات
    Route::get('/variant-prices', [VariantPriceController::class, 'index'])->name('variant-prices.index');
    Route::put('/variant-prices', [VariantPriceController::class, 'update'])->name('variant-prices.update');

    // سندات الأمانة
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/search', [QuotationController::class, 'searchOptions'])->name('quotations.search');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::get('/quotations/import/template', [QuotationController::class, 'importTemplate'])->name('quotations.import.template');
    Route::post('/quotations/import', [QuotationController::class, 'importUpload'])->name('quotations.import.upload');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
    Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
    Route::get('/quotations/{quotation}/profit', [QuotationController::class, 'profit'])->name('quotations.profit');
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convert'])->name('quotations.convert');
    Route::patch('/quotations/{quotation}/cancel', [QuotationController::class, 'cancel'])->name('quotations.cancel');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
    Route::post('/quotations/{quotation}/comments', [QuotationController::class, 'addComment'])->name('quotations.comment');
    Route::post('/quotations/{quotation}/attachments', [QuotationController::class, 'addAttachment'])->name('quotations.attach');
    Route::get('/quotations/{quotation}/attachments/{attachment}', [QuotationController::class, 'downloadAttachment'])->name('quotations.attachment');
    Route::delete('/quotations/{quotation}/attachments/{attachment}', [QuotationController::class, 'removeAttachment'])->name('quotations.unattach');

    // مرتجعات سند الأمانة
    Route::get('/quotation-returns', [QuotationReturnController::class, 'index'])->name('quotation-returns.index');
    Route::get('/quotation-returns/search', [QuotationReturnController::class, 'searchOptions'])->name('quotation-returns.search');
    Route::get('/quotation-returns/quotation-options', [QuotationReturnController::class, 'quotationOptions'])->name('quotation-returns.quotation-options');
    Route::get('/quotation-returns/returnable-items', [QuotationReturnController::class, 'returnableItems'])->name('quotation-returns.returnable-items');
    Route::get('/quotation-returns/create', [QuotationReturnController::class, 'create'])->name('quotation-returns.create');
    Route::post('/quotation-returns', [QuotationReturnController::class, 'store'])->name('quotation-returns.store');
    Route::get('/quotation-returns/{quotationReturn}/edit', [QuotationReturnController::class, 'edit'])->name('quotation-returns.edit');
    Route::put('/quotation-returns/{quotationReturn}', [QuotationReturnController::class, 'update'])->name('quotation-returns.update');
    Route::patch('/quotation-returns/{quotationReturn}/post', [QuotationReturnController::class, 'post'])->name('quotation-returns.post');
    Route::get('/quotation-returns/{quotationReturn}/post', fn (\App\Models\QuotationReturn $quotationReturn) => redirect()->route('quotation-returns.show', $quotationReturn));
    Route::patch('/quotation-returns/{quotationReturn}/cancel', [QuotationReturnController::class, 'cancel'])->name('quotation-returns.cancel');
    Route::get('/quotation-returns/{quotationReturn}', [QuotationReturnController::class, 'show'])->name('quotation-returns.show');
    Route::get('/quotation-returns/{quotationReturn}/print', [QuotationReturnController::class, 'print'])->name('quotation-returns.print');
    Route::post('/quotation-returns/{quotationReturn}/comments', [QuotationReturnController::class, 'addComment'])->name('quotation-returns.comment');
    Route::post('/quotation-returns/{quotationReturn}/attachments', [QuotationReturnController::class, 'addAttachment'])->name('quotation-returns.attach');
    Route::get('/quotation-returns/{quotationReturn}/attachments/{attachment}', [QuotationReturnController::class, 'downloadAttachment'])->name('quotation-returns.attachment');
    Route::delete('/quotation-returns/{quotationReturn}/attachments/{attachment}', [QuotationReturnController::class, 'removeAttachment'])->name('quotation-returns.unattach');

    // حجوزات العملاء والعربون
    Route::get('/customer-reservations', [CustomerReservationController::class, 'index'])->name('customer-reservations.index');
    Route::get('/customer-reservations/create', [CustomerReservationController::class, 'create'])->name('customer-reservations.create');
    Route::post('/customer-reservations', [CustomerReservationController::class, 'store'])->name('customer-reservations.store');
    Route::patch('/customer-reservations/{customerReservation}/refund', [CustomerReservationController::class, 'refund'])->name('customer-reservations.refund');
    Route::post('/customer-reservations/{customerReservation}/payments', [CustomerReservationController::class, 'addPayment'])->name('customer-reservations.payments.store');
    Route::patch('/customer-reservations/{customerReservation}/extend', [CustomerReservationController::class, 'extend'])->name('customer-reservations.extend');
    Route::get('/customer-reservations/{customerReservation}/print', [CustomerReservationController::class, 'print'])->name('customer-reservations.print');
    Route::get('/customer-reservations/{customerReservation}', [CustomerReservationController::class, 'show'])->name('customer-reservations.show');

    // فواتير البيع
    Route::get('/sales-invoices', [SalesInvoiceController::class, 'index'])->name('sales-invoices.index');
    Route::get('/sales-invoices/search', [SalesInvoiceController::class, 'searchOptions'])->name('sales-invoices.search');
    Route::get('/sales-invoices/create', [SalesInvoiceController::class, 'create'])->name('sales-invoices.create');
    Route::post('/sales-invoices/entry-preview', [SalesInvoiceController::class, 'entryPreview'])->middleware('throttle:12,1')->name('sales-invoices.entry-preview');
    Route::get('/sales-invoices/reservations/{reservation}', [SalesInvoiceController::class, 'reservationData'])->name('sales-invoices.reservation-data');
    Route::get('/sales-invoices/import/template', [SalesInvoiceController::class, 'importTemplate'])->name('sales-invoices.import.template');
    Route::post('/sales-invoices/import', [SalesInvoiceController::class, 'importUpload'])->name('sales-invoices.import.upload');
    Route::post('/sales-invoices', [SalesInvoiceController::class, 'store'])->name('sales-invoices.store');
    Route::get('/sales-invoices/{salesInvoice}/edit', [SalesInvoiceController::class, 'edit'])->name('sales-invoices.edit');
    Route::put('/sales-invoices/{salesInvoice}', [SalesInvoiceController::class, 'update'])->name('sales-invoices.update');
    Route::patch('/sales-invoices/{salesInvoice}/post', [SalesInvoiceController::class, 'post'])->name('sales-invoices.post');
    // إعادة تحميل صفحة فشل فيها الترحيل (PATCH) تطلب الرابط بـ GET فكانت تعطي 405؛ نعيد المستخدم لصفحة الفاتورة
    Route::get('/sales-invoices/{salesInvoice}/post', fn (\App\Models\SalesInvoice $salesInvoice) => redirect()->route('sales-invoices.show', $salesInvoice));
    Route::patch('/sales-invoices/{salesInvoice}/cancel', [SalesInvoiceController::class, 'cancel'])->name('sales-invoices.cancel');
    Route::post('/sales-invoices/{salesInvoice}/convert-to-customer', [SalesInvoiceController::class, 'convertToCustomer'])->name('sales-invoices.convert-to-customer');
    Route::get('/sales-invoices/{salesInvoice}/print', [SalesInvoiceController::class, 'print'])->name('sales-invoices.print');
    Route::get('/sales-invoices/{salesInvoice}', [SalesInvoiceController::class, 'show'])->name('sales-invoices.show');
    Route::post('/sales-invoices/{salesInvoice}/comments', [SalesInvoiceController::class, 'addComment'])->name('sales-invoices.comment');
    Route::post('/sales-invoices/{salesInvoice}/attachments', [SalesInvoiceController::class, 'addAttachment'])->name('sales-invoices.attach');
    Route::get('/sales-invoices/{salesInvoice}/attachments/{attachment}', [SalesInvoiceController::class, 'downloadAttachment'])->name('sales-invoices.attachment');
    Route::delete('/sales-invoices/{salesInvoice}/attachments/{attachment}', [SalesInvoiceController::class, 'removeAttachment'])->name('sales-invoices.unattach');

    // مرتجعات البيع
    // عروض الأسعار ومرتجعاتها — مساحة «وزن بدون مخزون» فقط (no-stock-guard يرد 404 في غيرها).
    Route::controller(\App\Http\Controllers\PriceQuoteController::class)->group(function () {
        Route::get('/price-quotes', 'index')->name('price-quotes.index');
        Route::get('/price-quotes/create', 'create')->name('price-quotes.create');
        Route::post('/price-quotes/pdf', 'exportPdf')->name('price-quotes.pdf.export');
        Route::post('/price-quotes/bulk-delete', 'bulkDestroy')->name('price-quotes.bulk-destroy');
        Route::post('/price-quotes/entry-preview', 'entryPreview')->middleware('throttle:60,1')->name('price-quotes.entry-preview');
        Route::post('/price-quotes/{priceQuote}/comments', 'addComment')->name('price-quotes.comment');
        Route::post('/price-quotes/{priceQuote}/attachments', 'addAttachment')->name('price-quotes.attach');
        Route::get('/price-quotes/{priceQuote}/attachments/{attachment}', 'downloadAttachment')->name('price-quotes.attachment');
        Route::delete('/price-quotes/{priceQuote}/attachments/{attachment}', 'removeAttachment')->name('price-quotes.unattach');
        Route::post('/price-quotes', 'store')->name('price-quotes.store');
        Route::get('/price-quotes/{priceQuote}/edit', 'edit')->name('price-quotes.edit');
        Route::put('/price-quotes/{priceQuote}', 'update')->name('price-quotes.update');
        Route::post('/price-quotes/{priceQuote}/convert', 'convert')->name('price-quotes.convert');
        Route::post('/price-quotes/{priceQuote}/post', 'markPosted')->name('price-quotes.post');
        Route::get('/price-quotes/{priceQuote}', 'show')->name('price-quotes.show');
        Route::delete('/price-quotes/{priceQuote}', 'destroy')->name('price-quotes.destroy');
        Route::get('/price-quotes/{priceQuote}/print', 'print')->name('price-quotes.print');
    });
    Route::controller(\App\Http\Controllers\PriceQuoteReturnController::class)->group(function () {
        Route::get('/price-quote-returns', 'index')->name('price-quote-returns.index');
        Route::get('/price-quote-returns/create', 'create')->name('price-quote-returns.create');
        Route::post('/price-quote-returns/entry-preview', 'entryPreview')->middleware('throttle:60,1')->name('price-quote-returns.entry-preview');
        Route::post('/price-quote-returns', 'store')->name('price-quote-returns.store');
        Route::post('/price-quote-returns/{priceQuoteReturn}/comments', 'addComment')->name('price-quote-returns.comment');
        Route::post('/price-quote-returns/{priceQuoteReturn}/attachments', 'addAttachment')->name('price-quote-returns.attach');
        Route::get('/price-quote-returns/{priceQuoteReturn}/attachments/{attachment}', 'downloadAttachment')->name('price-quote-returns.attachment');
        Route::delete('/price-quote-returns/{priceQuoteReturn}/attachments/{attachment}', 'removeAttachment')->name('price-quote-returns.unattach');
        Route::get('/price-quote-returns/{priceQuoteReturn}/edit', 'edit')->name('price-quote-returns.edit');
        Route::put('/price-quote-returns/{priceQuoteReturn}', 'update')->name('price-quote-returns.update');
        Route::patch('/price-quote-returns/{priceQuoteReturn}/cancel', 'cancel')->name('price-quote-returns.cancel');
        Route::get('/price-quote-returns/{priceQuoteReturn}', 'show')->name('price-quote-returns.show');
        Route::get('/price-quote-returns/{priceQuoteReturn}/print', 'print')->name('price-quote-returns.print');
    });

    Route::get('/sales-returns', [SalesReturnController::class, 'index'])->name('sales-returns.index');
    Route::get('/sales-returns/search', [SalesReturnController::class, 'searchOptions'])->name('sales-returns.search');
    Route::get('/sales-returns/returnable-items', [SalesReturnController::class, 'returnableItems'])->name('sales-returns.returnable-items');
    Route::get('/sales-returns/invoice-options', [SalesReturnController::class, 'invoiceOptions'])->name('sales-returns.invoice-options');
    Route::post('/sales-returns/entry-preview', [SalesReturnController::class, 'entryPreview'])->middleware('throttle:12,1')->name('sales-returns.entry-preview');
    Route::get('/sales-returns/create', [SalesReturnController::class, 'create'])->name('sales-returns.create');
    Route::post('/sales-returns', [SalesReturnController::class, 'store'])->name('sales-returns.store');
    Route::get('/sales-returns/{salesReturn}/edit', [SalesReturnController::class, 'edit'])->name('sales-returns.edit');
    Route::put('/sales-returns/{salesReturn}', [SalesReturnController::class, 'update'])->name('sales-returns.update');
    Route::patch('/sales-returns/{salesReturn}/post', [SalesReturnController::class, 'post'])->name('sales-returns.post');
    Route::get('/sales-returns/{salesReturn}/post', fn (\App\Models\SalesReturn $salesReturn) => redirect()->route('sales-returns.show', $salesReturn));
    Route::patch('/sales-returns/{salesReturn}/cancel', [SalesReturnController::class, 'cancel'])->name('sales-returns.cancel');
    Route::get('/sales-returns/{salesReturn}', [SalesReturnController::class, 'show'])->name('sales-returns.show');
    Route::get('/sales-returns/{salesReturn}/print', [SalesReturnController::class, 'print'])->name('sales-returns.print');
    Route::post('/sales-returns/{salesReturn}/comments', [SalesReturnController::class, 'addComment'])->name('sales-returns.comment');
    Route::post('/sales-returns/{salesReturn}/attachments', [SalesReturnController::class, 'addAttachment'])->name('sales-returns.attach');
    Route::get('/sales-returns/{salesReturn}/attachments/{attachment}', [SalesReturnController::class, 'downloadAttachment'])->name('sales-returns.attachment');
    Route::delete('/sales-returns/{salesReturn}/attachments/{attachment}', [SalesReturnController::class, 'removeAttachment'])->name('sales-returns.unattach');

    // المعارض
    Route::get('/exhibitions', [ExhibitionController::class, 'index'])->name('exhibitions.index');
    Route::get('/exhibitions/search', [ExhibitionController::class, 'searchOptions'])->name('exhibitions.search');
    Route::get('/exhibitions/create', [ExhibitionController::class, 'create'])->name('exhibitions.create');
    Route::post('/exhibitions', [ExhibitionController::class, 'store'])->name('exhibitions.store');
    Route::get('/exhibitions/{exhibition}/edit', [ExhibitionController::class, 'edit'])->name('exhibitions.edit');
    Route::put('/exhibitions/{exhibition}', [ExhibitionController::class, 'update'])->name('exhibitions.update');
    Route::patch('/exhibitions/{exhibition}/activate', [ExhibitionController::class, 'activate'])->name('exhibitions.activate');

    // موردو المعرض (إضافة سريعة)
    Route::post('/exhibitions/{exhibition}/suppliers', [ExhibitionSupplierController::class, 'store'])->name('exhibition-suppliers.store');
    Route::post('/exhibitions/{exhibition}/customers', [ExhibitionCustomerController::class, 'store'])->name('exhibition-customers.store');

    // قطع المعرض
    Route::get('/exhibitions/{exhibition}/products', [ExhibitionProductController::class, 'index'])->name('exhibitions.products.index');
    // سندات نقل القطع للمعرض وإرجاعها للمخزون
    Route::get('/exhibitions/{exhibition}/vouchers', [ExhibitionTransferVoucherController::class, 'index'])->name('exhibitions.vouchers.index');
    Route::get('/exhibitions/{exhibition}/vouchers/transfer/create', [ExhibitionTransferVoucherController::class, 'createTransfer'])->name('exhibitions.vouchers.transfer.create');
    Route::post('/exhibitions/{exhibition}/vouchers/transfer', [ExhibitionTransferVoucherController::class, 'storeTransfer'])->name('exhibitions.vouchers.transfer.store');
    Route::post('/exhibitions/{exhibition}/vouchers/external-import', [ExhibitionTransferVoucherController::class, 'externalImportParse'])->name('exhibitions.vouchers.external-import.parse');
    Route::get('/exhibitions/{exhibition}/vouchers/inventory-import/template', [ExhibitionTransferVoucherController::class, 'inventoryImportTemplate'])->name('exhibitions.vouchers.inventory-import.template');
    Route::post('/exhibitions/{exhibition}/vouchers/inventory-import', [ExhibitionTransferVoucherController::class, 'inventoryImportParse'])->name('exhibitions.vouchers.inventory-import.parse');
    Route::get('/exhibitions/{exhibition}/vouchers/stocktake/create', [ExhibitionTransferVoucherController::class, 'createStocktake'])->name('exhibitions.vouchers.stocktake.create');
    Route::post('/exhibitions/{exhibition}/vouchers/stocktake', [ExhibitionTransferVoucherController::class, 'storeStocktake'])->name('exhibitions.vouchers.stocktake.store');
    Route::get('/exhibitions/{exhibition}/vouchers/return/create', [ExhibitionTransferVoucherController::class, 'createReturn'])->name('exhibitions.vouchers.return.create');
    Route::post('/exhibitions/{exhibition}/vouchers/return', [ExhibitionTransferVoucherController::class, 'storeReturn'])->name('exhibitions.vouchers.return.store');
    Route::get('/exhibitions/{exhibition}/vouchers/print-all', [ExhibitionTransferVoucherController::class, 'printAll'])->name('exhibitions.vouchers.print-all');
    Route::get('/exhibitions/{exhibition}/vouchers/{voucher}/print', [ExhibitionTransferVoucherController::class, 'print'])->name('exhibitions.vouchers.print');
    Route::get('/exhibitions/{exhibition}/vouchers/{voucher}/print-snapshots', [ExhibitionPrintSnapshotController::class, 'index'])->name('exhibitions.vouchers.print-snapshots.index');
    Route::post('/exhibitions/{exhibition}/vouchers/{voucher}/print-snapshots', [ExhibitionPrintSnapshotController::class, 'store'])->name('exhibitions.vouchers.print-snapshots.store');
    Route::get('/exhibitions/{exhibition}/vouchers/{voucher}/print-snapshots/{snapshot}', [ExhibitionPrintSnapshotController::class, 'show'])->name('exhibitions.vouchers.print-snapshots.show');
    Route::get('/exhibitions/{exhibition}/vouchers/{voucher}', [ExhibitionTransferVoucherController::class, 'show'])->name('exhibitions.vouchers.show');
    Route::get('/exhibitions/{exhibition}/products/import/template', [ExhibitionProductController::class, 'importTemplate'])->name('exhibitions.products.import.template');
    Route::patch('/exhibitions/{exhibition}/products/{product}/pull-back', [ExhibitionProductController::class, 'pullBack'])->name('exhibitions.products.pull-back');
    Route::get('/exhibitions/{exhibition}/products/{product}/stones', [ExhibitionProductController::class, 'editStones'])->name('exhibitions.products.edit-stones');
    Route::patch('/exhibitions/{exhibition}/products/{product}/stones', [ExhibitionProductController::class, 'updateStones'])->name('exhibitions.products.update-stones');

    // تسعير جماعي للمعرض
    Route::get('/exhibitions/{exhibition}/pricing', [ExhibitionPricingController::class, 'index'])->name('exhibitions.pricing.index');
    Route::post('/exhibitions/{exhibition}/pricing', [ExhibitionPricingController::class, 'bulkUpdate'])->name('exhibitions.pricing.update');

    // تعديل سعر فردي لقطعة معرض + تراجع + سجل تعديلات
    Route::post('/exhibitions/{exhibition}/products/{product}/price', [ExhibitionPricingController::class, 'updateProductPrice'])->name('exhibitions.products.price.update');
    Route::post('/exhibitions/{exhibition}/products/{product}/price/undo', [ExhibitionPricingController::class, 'undoProductPrice'])->name('exhibitions.products.price.undo');
    Route::get('/exhibitions/{exhibition}/products/{product}/price/logs', [ExhibitionPricingController::class, 'productPriceLog'])->name('exhibitions.products.price.logs');

    // مبيعات المعرض
    Route::get('/exhibitions/{exhibition}/sales', [ExhibitionSaleController::class, 'index'])->name('exhibitions.sales.index');
    Route::get('/exhibitions/{exhibition}/sales/create', [ExhibitionSaleController::class, 'create'])->name('exhibitions.sales.create');
    Route::get('/exhibitions/{exhibition}/sales/sellable-items', [ExhibitionSaleController::class, 'sellableItems'])->name('exhibitions.sales.sellable-items');
    Route::post('/exhibitions/{exhibition}/sales', [ExhibitionSaleController::class, 'store'])->name('exhibitions.sales.store');
    Route::get('/exhibition-sales/{exhibitionSale}', [ExhibitionSaleController::class, 'show'])->name('exhibition-sales.show');
    Route::get('/exhibition-sales/{exhibitionSale}/print', [ExhibitionSaleController::class, 'print'])->name('exhibition-sales.print');
    Route::patch('/exhibition-sales/{exhibitionSale}/cancel', [ExhibitionSaleController::class, 'cancel'])->name('exhibition-sales.cancel');

    // مرتجعات المعرض
    Route::get('/exhibition-sales/{sale}/return/create', [ExhibitionReturnController::class, 'create'])->name('exhibition-returns.create');
    Route::post('/exhibition-sales/{sale}/return', [ExhibitionReturnController::class, 'store'])->name('exhibition-returns.store');
    Route::get('/exhibition-returns/{exhibitionReturn}', [ExhibitionReturnController::class, 'show'])->name('exhibition-returns.show');
    Route::get('/exhibition-returns/{exhibitionReturn}/print', [ExhibitionReturnController::class, 'print'])->name('exhibition-returns.print');

    // إرجاع الفائض جملة حسب المورد
    Route::get('/exhibitions/{exhibition}/bulk-returns', [ExhibitionProductReturnGroupController::class, 'index'])->name('exhibitions.bulk-returns.index');
    Route::get('/exhibitions/{exhibition}/bulk-returns/create', [ExhibitionProductReturnGroupController::class, 'create'])->name('exhibitions.bulk-returns.create');
    Route::get('/exhibitions/{exhibition}/bulk-returns/available-products', [ExhibitionProductReturnGroupController::class, 'availableProducts'])->name('exhibitions.bulk-returns.available-products');
    Route::post('/exhibitions/{exhibition}/bulk-returns', [ExhibitionProductReturnGroupController::class, 'store'])->name('exhibitions.bulk-returns.store');
    Route::get('/exhibitions/{exhibition}/bulk-returns/{bulkReturn}', [ExhibitionProductReturnGroupController::class, 'show'])->name('exhibitions.bulk-returns.show');

    // مصاريف المعرض
    Route::get('/exhibitions/{exhibition}/expenses', [ExhibitionExpenseController::class, 'index'])->name('exhibitions.expenses.index');
    Route::get('/exhibitions/{exhibition}/expenses/create', [ExhibitionExpenseController::class, 'create'])->name('exhibitions.expenses.create');
    Route::post('/exhibitions/{exhibition}/expenses', [ExhibitionExpenseController::class, 'store'])->name('exhibitions.expenses.store');
    Route::get('/exhibitions/{exhibition}/expenses/{expense}/edit', [ExhibitionExpenseController::class, 'edit'])->name('exhibitions.expenses.edit');
    Route::put('/exhibitions/{exhibition}/expenses/{expense}', [ExhibitionExpenseController::class, 'update'])->name('exhibitions.expenses.update');
    Route::get('/exhibitions/{exhibition}/expenses/{expense}', [ExhibitionExpenseController::class, 'show'])->name('exhibitions.expenses.show');
    Route::post('/exhibitions/{exhibition}/expenses/{expense}/payments', [ExhibitionExpenseController::class, 'addPayment'])->name('exhibitions.expenses.add-payment');
    Route::patch('/exhibitions/{exhibition}/expenses/{expense}/cancel', [ExhibitionExpenseController::class, 'cancel'])->name('exhibitions.expenses.cancel');

    // خطابات المعرض (جمارك/مباحث)
    Route::get('/exhibitions/{exhibition}/letters', [ExhibitionLetterController::class, 'index'])->name('exhibitions.letters.index');
    Route::get('/exhibitions/{exhibition}/letters/create', [ExhibitionLetterController::class, 'create'])->name('exhibitions.letters.create');
    Route::post('/exhibitions/{exhibition}/letters', [ExhibitionLetterController::class, 'store'])->name('exhibitions.letters.store');
    Route::get('/exhibition-letters/{letter}', [ExhibitionLetterController::class, 'show'])->name('exhibitions.letters.show');
    Route::get('/exhibition-letters/{letter}/edit', [ExhibitionLetterController::class, 'edit'])->name('exhibitions.letters.edit');
    Route::put('/exhibition-letters/{letter}', [ExhibitionLetterController::class, 'update'])->name('exhibitions.letters.update');
    Route::patch('/exhibition-letters/{letter}/issue', [ExhibitionLetterController::class, 'issue'])->name('exhibitions.letters.issue');
    Route::delete('/exhibition-letters/{letter}', [ExhibitionLetterController::class, 'destroy'])->name('exhibitions.letters.destroy');
    Route::get('/exhibition-letters/{letter}/print', [ExhibitionLetterController::class, 'print'])->name('exhibitions.letters.print');

    // إغلاق المعرض
    Route::get('/exhibitions/{exhibition}/close', [ExhibitionClosingController::class, 'create'])->name('exhibitions.closing.create');
    Route::post('/exhibitions/{exhibition}/close', [ExhibitionClosingController::class, 'store'])->name('exhibitions.closing.store');
    Route::get('/exhibitions/{exhibition}/closing-report', [ExhibitionClosingController::class, 'report'])->name('exhibitions.closing-report');

    // يجب أن يبقى بعد كل مسارات /exhibitions/{exhibition}/... الفرعية الثابتة
    Route::get('/exhibitions/{exhibition}', [ExhibitionController::class, 'show'])->name('exhibitions.show');

    // المتجر الإلكتروني
    Route::get('/ecommerce', [EcommerceController::class, 'index'])->name('ecommerce.index');
    Route::put('/ecommerce/settings', [EcommerceController::class, 'updateSettings'])->name('ecommerce.settings.update');
    Route::post('/ecommerce/tokens', [EcommerceController::class, 'storeToken'])->name('ecommerce.tokens.store');
    Route::delete('/ecommerce/tokens/{token}', [EcommerceController::class, 'destroyToken'])->name('ecommerce.tokens.destroy');
    Route::patch('/ecommerce/reservations/{reservation}/release', [EcommerceController::class, 'releaseReservation'])->name('ecommerce.reservations.release');

    // الإعدادات
    Route::get('/settings/general', [SettingController::class, 'general'])->name('settings.general');
    Route::put('/settings/general', [SettingController::class, 'updateGeneral'])->name('settings.general.update');
    Route::get('/settings/navigation', [SettingController::class, 'navigation'])->name('settings.navigation');
    Route::put('/settings/navigation', [SettingController::class, 'updateNavigation'])->name('settings.navigation.update');
    Route::get('/settings/instructions', [SettingController::class, 'instructions'])->name('settings.instructions');
    Route::get('/settings/printing', [SettingController::class, 'printing'])->name('settings.printing');
    Route::get('/settings/activity-log', [SettingController::class, 'activityLog'])->name('settings.activity-log');
    Route::get('/settings/ai-image-generation', [SettingController::class, 'aiImageGeneration'])->name('settings.ai-image-generation');
    Route::put('/settings/ai-image-generation/keys', [SettingController::class, 'updateAiImageKeys'])->name('settings.ai-image-generation.keys');
    Route::post('/settings/ai-image-generation/categories/{category}/model-image', [SettingController::class, 'updateCategoryModelImage'])->name('settings.ai-image-generation.category-model-image');
    // الربط مع زاتكا (المرحلة الثانية): كل مساحة عمل جهاز EGS مستقل
    Route::get('/settings/zatca', [\App\Http\Controllers\ZatcaSettingsController::class, 'show'])->name('settings.zatca');
    Route::put('/settings/zatca', [\App\Http\Controllers\ZatcaSettingsController::class, 'update'])->name('settings.zatca.update');
    Route::post('/settings/zatca/quick-onboard', [\App\Http\Controllers\ZatcaSettingsController::class, 'quickOnboard'])->name('settings.zatca.quick-onboard');
    Route::post('/settings/zatca/mode', [\App\Http\Controllers\ZatcaSettingsController::class, 'setMode'])->name('settings.zatca.mode');
    Route::post('/settings/zatca/toggle', [\App\Http\Controllers\ZatcaSettingsController::class, 'toggle'])->name('settings.zatca.toggle');
    Route::post('/settings/zatca/phase-one/toggle', [\App\Http\Controllers\ZatcaSettingsController::class, 'togglePhaseOne'])->name('settings.zatca.phase-one.toggle');
    Route::post('/settings/zatca/reset', [\App\Http\Controllers\ZatcaSettingsController::class, 'reset'])->name('settings.zatca.reset');
    Route::get('/reports/zatca', [\App\Http\Controllers\ZatcaReportController::class, 'index'])->name('reports.zatca');
    Route::post('/reports/zatca/retry', [\App\Http\Controllers\ZatcaReportController::class, 'retry'])->name('reports.zatca.retry');
    Route::post('/reports/zatca/bulk-retry', [\App\Http\Controllers\ZatcaReportController::class, 'bulkRetry'])->name('reports.zatca.bulk-retry');
    Route::get('/settings/features', [SettingController::class, 'features'])->name('settings.features');
    Route::put('/settings/features', [SettingController::class, 'updateFeatures'])->name('settings.features.update');
    Route::get('/settings/modules', [SettingController::class, 'modules'])->name('settings.modules');
    Route::post('/settings/modules/{module}', [SettingController::class, 'toggleModule'])->name('settings.modules.toggle');
    Route::get('/settings/numbering', [SettingController::class, 'numbering'])->name('settings.numbering');
    Route::put('/settings/numbering', [SettingController::class, 'updateNumbering'])->name('settings.numbering.update');
    Route::get('/settings/sales-defaults', [WarehouseController::class, 'salesDefaults'])->name('settings.sales-defaults');
    Route::put('/settings/sales-defaults', [WarehouseController::class, 'updateSalesDefaults'])->name('settings.sales-defaults.update');
    Route::put('/settings/payment-defaults', [WarehouseController::class, 'updatePaymentDefaults'])->name('settings.payment-defaults.update');
    Route::get('/settings/payroll-accounts', [SettingController::class, 'payrollAccounts'])->name('settings.payroll-accounts');
    Route::put('/settings/payroll-accounts', [SettingController::class, 'updatePayrollAccounts'])->name('settings.payroll-accounts.update');
    Route::get('/settings/card-types', [CardTypeController::class, 'index'])->name('settings.card-types.index');
    Route::put('/settings/card-types/toggle', [CardTypeController::class, 'toggle'])->name('settings.card-types.toggle');
    Route::post('/settings/card-types', [CardTypeController::class, 'store'])->name('settings.card-types.store');
    Route::put('/settings/card-types/{cardType}', [CardTypeController::class, 'update'])->name('settings.card-types.update');
    Route::delete('/settings/card-types/{cardType}', [CardTypeController::class, 'destroy'])->name('settings.card-types.destroy');

    // الطابعات (دقة/إعدادات الطباعة المباشرة بلغة ZPL)
    Route::get('/settings/printers', [PrinterController::class, 'index'])->name('settings.printers.index');
    Route::post('/settings/printers', [PrinterController::class, 'store'])->name('settings.printers.store');
    Route::put('/settings/printers/{printer}', [PrinterController::class, 'update'])->name('settings.printers.update');
    Route::delete('/settings/printers/{printer}', [PrinterController::class, 'destroy'])->name('settings.printers.destroy');

    // تصميم كروت القطع
    Route::get('/settings/card-designs', [CardDesignController::class, 'index'])->name('settings.card-designs.index');
    Route::post('/settings/card-designs', [CardDesignController::class, 'store'])->name('settings.card-designs.store');
    Route::post('/settings/card-designs/import', [CardDesignController::class, 'import'])->name('settings.card-designs.import');
    Route::get('/settings/card-designs/{cardDesign}/builder', [CardDesignController::class, 'builder'])->name('settings.card-designs.builder');
    Route::put('/settings/card-designs/{cardDesign}', [CardDesignController::class, 'updateSettings'])->name('settings.card-designs.update');
    Route::put('/settings/card-designs/{cardDesign}/layout', [CardDesignController::class, 'saveLayout'])->name('settings.card-designs.layout');
    Route::get('/settings/card-designs/{cardDesign}/preview-item', [CardDesignController::class, 'previewItem'])->name('settings.card-designs.preview-item');
    Route::delete('/settings/card-designs/{cardDesign}', [CardDesignController::class, 'destroy'])->name('settings.card-designs.destroy');

    // النسخ الاحتياطي
    Route::get('/settings/backups', [BackupController::class, 'index'])->name('settings.backups');
    Route::post('/settings/backups', [BackupController::class, 'store'])->name('settings.backups.store');
    Route::get('/settings/backups/{filename}/download', [BackupController::class, 'download'])->name('settings.backups.download')->where('filename', 'backup_.*\.(?:zip|sql)');
    Route::post('/settings/backups/{filename}/restore', [BackupController::class, 'restore'])->name('settings.backups.restore')->where('filename', 'backup_.*\.(?:zip|sql)');
    Route::delete('/settings/backups/{filename}', [BackupController::class, 'destroy'])->name('settings.backups.destroy')->where('filename', 'backup_.*\.(?:zip|sql)');

    // قوالب الطباعة
    Route::get('/settings/printing/templates/create', [PrintTemplateController::class, 'create'])->name('print-templates.create');
    Route::post('/settings/printing/templates/preview', [PrintTemplateController::class, 'preview'])->name('print-templates.preview');
    Route::post('/settings/printing/templates', [PrintTemplateController::class, 'store'])->name('print-templates.store');
    Route::get('/settings/printing/templates/{printTemplate}/edit', [PrintTemplateController::class, 'edit'])->name('print-templates.edit');
    Route::put('/settings/printing/templates/{printTemplate}', [PrintTemplateController::class, 'update'])->name('print-templates.update');
    Route::delete('/settings/printing/templates/{printTemplate}', [PrintTemplateController::class, 'destroy'])->name('print-templates.destroy');

});

// رابط مشاركة سند الشراء العام — بدون تسجيل دخول، محدد بالرمز فقط (راجع SharedPurchaseVoucherController)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/v/{token}', [SharedPurchaseVoucherController::class, 'show'])->name('shared.purchase-vouchers.show');
    Route::post('/v/{token}/unlock', [SharedPurchaseVoucherController::class, 'unlock'])->name('shared.purchase-vouchers.unlock');
});
// حد مستقل وأعلى للصور — فتح سند واحد يطلب كل صوره، فلا تُحسب ضمن حد الصفحة
Route::get('/v/{token}/images/{image}', [SharedPurchaseVoucherController::class, 'image'])
    ->middleware('throttle:600,1')->whereNumber('image')->name('shared.purchase-vouchers.image');
