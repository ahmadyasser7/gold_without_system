<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingJournalEntry;
use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use App\Support\NoStockWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** مساحة «وزن بدون مخزون»: مستودع ثابت، بيع بلا رصيد ولا تكلفة، وصفحات المخزون والمشتريات محجوبة. */
class WeightNoStockWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private Account $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Account::create([
            'name' => 'مدير', 'email' => 'ns-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        Employee::factory()->create(['account_id' => $this->admin->id, 'is_admin' => true]);
        $this->admin->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);

        $this->actingAs($this->admin)
            ->post(route('workspaces.store'), ['name' => 'فرع بلا مخزون', 'sub_kind' => 'weight_no_stock', 'chart_setup' => 'default'])
            ->assertSessionHasNoErrors();

        CurrentWorkspace::set(Workspace::where('name', 'فرع بلا مخزون')->firstOrFail());
    }

    public function test_creating_the_workspace_creates_the_fixed_warehouse_with_revenue_accounts(): void
    {
        $warehouse = NoStockWorkspace::warehouse();

        $this->assertSame(NoStockWorkspace::WAREHOUSE_NAME, $warehouse->name);
        $this->assertNotNull($warehouse->revenue_account_id);
        $this->assertNotNull($warehouse->manufacturing_revenue_account_id);
        $this->assertTrue(current_workspace_is_weight());

        $this->expectException(ValidationException::class);
        $warehouse->delete();
    }

    public function test_selling_with_zero_stock_posts_revenue_only_and_moves_no_weight(): void
    {
        $category = ProductCategory::create([
            'name' => 'عيار 21', 'code_prefix' => 'NS', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21,
        ]);

        $cash = $this->cashAccount();

        $this->post(route('sales-invoices.store'), [
            'payment_method' => 'cash', 'cash_account_id' => $cash->id,
            'customer_type' => 'walk_in', 'walk_in_name' => 'زبون', 'walk_in_phone' => '0500000000',
            'invoice_date' => now()->toDateString(), 'tax_mode' => 'inclusive',
            'lines' => [[
                'line_type' => 'weight_pool', 'product_category_id' => $category->id,
                'weight_g' => 10, 'sale_price' => 5000, 'gold_price_per_gram' => 400,
            ]],
        ])->assertSessionHasNoErrors();

        $invoice = SalesInvoice::with('lines')->latest('id')->firstOrFail();
        $line = $invoice->lines->first();
        $this->assertSame(NoStockWorkspace::warehouse()->id, $line->warehouse_id);
        $this->assertEqualsWithDelta(1000, (float) $line->manufacturing_fee, 0.01);

        app(\App\Services\SalesDocumentPostingService::class)->postSalesInvoice($invoice);

        $invoice->refresh();
        $this->assertSame('posted', $invoice->status);
        $this->assertSame(0, CategoryWeightBalance::count());
        $this->assertSame(0, CategoryWeightMovement::count());

        $entry = AccountingJournalEntry::with('lines.account')->findOrFail($invoice->journal_entry_id);
        $this->assertEqualsWithDelta((float) $entry->lines->sum('debit'), (float) $entry->lines->sum('credit'), 0.001);
        $this->assertFalse($entry->lines->contains(fn ($l) => $l->account->account_type === 'cost_of_sales'));

        // تقرير المبيعات بالوزن يُبنى من أسطر الفواتير، بلا أعمدة تكلفة.
        $report = app(\App\Services\WeightReportsService::class)->build('sales', []);
        $this->assertCount(1, $report['rows']);
        $this->assertEqualsWithDelta(10, $report['totals']['sold_weight'], 0.001);
        $this->assertGreaterThan(0, $report['totals']['revenue']);
        $this->assertArrayNotHasKey('cogs', $report['columns']);
        $this->get(route('reports.weight-sales'))->assertOk()->assertSee('عيار 21');
        $this->get(route('reports.weight-sales.print'))->assertOk();
        $this->get(route('sales-invoices.show', $invoice))->assertOk()->assertDontSee('تكلفة مقفلة');

        // المرتجع: قيد متوازن ولا يدخل أي وزن للمخزون.
        $this->post(route('sales-returns.store'), [
            'source_invoice_id' => $invoice->id, 'return_date' => now()->toDateString(), 'settlement_type' => 'cash_refund',
            'cash_account_id' => $cash->id,
            'weight_lines' => [['sales_invoice_line_id' => $line->id, 'weight_g_returned' => 10]],
        ])->assertSessionHasNoErrors();

        $return = \App\Models\SalesReturn::latest('id')->firstOrFail();
        app(\App\Services\SalesDocumentPostingService::class)->postSalesReturn($return);

        $this->assertSame('posted', $return->refresh()->status);
        $this->assertSame(0, CategoryWeightBalance::count());
        $this->assertSame(0, CategoryWeightMovement::count());
    }

    public function test_opening_sales_pages_creates_no_accounts_and_dashboard_has_no_blocked_links(): void
    {
        $before = \App\Models\AccountingAccount::count();
        \App\Models\AccountingAccount::where('name_ar', 'إيرادات المصنعية')->update(['name_ar' => 'مصنعية معدّلة']);

        $this->get(route('sales-invoices.create'))->assertOk()->assertDontSee('data-open-sales-invoice-import-modal class', false);

        $this->assertSame($before, \App\Models\AccountingAccount::count());

        $this->get(route('dashboard'))->assertOk()
            ->assertDontSee(route('quotations.index'))
            ->assertDontSee(route('exhibitions.index'))
            ->assertDontSee(route('ecommerce.index'))
            ->assertDontSee(route('items.index'));
    }

    public function test_quote_permissions_and_print_types_exist_only_in_this_workspace_type(): void
    {
        $permissions = app(\App\Services\PagePermissionService::class);
        $this->assertArrayHasKey('price_quotes', $permissions->pages());
        $this->assertArrayHasKey('price_quote_returns', $permissions->pages());
        $this->assertArrayHasKey('categories', $permissions->pages());
        foreach (['items', 'purchase_invoices', 'offer_vouchers'] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $permissions->pages());
        }
        $this->get(route('settings.printing'))->assertOk()->assertSee('مرتجع عرض السعر');

        CurrentWorkspace::set(Workspace::where('name', '!=', 'فرع بلا مخزون')->where('type', 'sub')->firstOrFail());

        $this->assertArrayNotHasKey('price_quotes', $permissions->pages());
        $this->assertArrayNotHasKey('price_quote_returns', $permissions->pages());
        $this->withSession(['current_workspace_id' => CurrentWorkspace::id()])
            ->get(route('settings.printing'))->assertOk()->assertDontSee('مرتجع عرض السعر');
    }

    public function test_linking_accounts_skips_sales_returns_and_reuses_the_existing_making_fee_account(): void
    {
        $sales = \App\Models\AccountingAccount::where('code', '41010001')->firstOrFail();
        $sales->update(['name_ar' => 'مردودات المبيعات']);
        $gold = $sales->replicate();
        $gold->fill(['code' => '41010090', 'name_ar' => 'مبيعات الذهب'])->save();
        \App\Models\AccountingAccount::where('name_ar', 'إيرادات المصنعية')->update(['name_ar' => 'ايراد مصنعية']);
        $before = \App\Models\AccountingAccount::count();

        $warehouse = NoStockWorkspace::linkAccounts(NoStockWorkspace::warehouse());

        $this->assertStringContainsString("ذهب", $warehouse->revenueAccount->name_ar);
        $this->assertStringNotContainsString("مردود", $warehouse->revenueAccount->name_ar);
        $this->assertSame('ايراد مصنعية', $warehouse->manufacturingRevenueAccount->name_ar);
        $this->assertSame($before, \App\Models\AccountingAccount::count());
    }

    private function cashAccount(): \App\Models\CashAccount
    {
        return \App\Models\CashAccount::create([
            'name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true,
            'ledger_account_id' => \App\Models\AccountingAccount::where('code', 'like', '1207%')->where('is_group', false)->value('id'),
        ]);
    }

    public function test_stock_and_purchase_pages_are_blocked(): void
    {
        foreach (['items.index', 'purchase-invoices.index', 'offer-vouchers.index', 'quotations.index', 'reports.weight-balances'] as $route) {
            $this->get(route($route))->assertNotFound();
        }

        foreach (['dashboard', 'categories.index', 'warehouses.index', 'sales-invoices.index', 'sales-invoices.create', 'sales-returns.create', 'reports.weight-sales', 'reports.vat'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
