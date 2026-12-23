<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\PaymentVoucher;
use App\Models\ProductCategory;
use App\Models\PurchaseInvoice;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Services\InventoryReportService;
use App\Services\WeightReportsService;
use App\Support\CurrentWorkspace;
use App\Support\V2Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * صفحات V2 للتقارير التشغيلية (المخزون، الأوزان، تقرير اليوم، الموقف اليومي، أنماط النقديين، مقارنة الفروع):
 * تُرسم على الإطار الموحّد وأرقامها تساوي الخدمات التي تغذي صفحات V1 نفسها.
 */
class V2OpsReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Account
    {
        $account = Account::create(['name' => 'مدير', 'email' => 'v2o-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    /** منطقة الجداول فقط (شريط المضيف يحمل سجل العمليات ويذكر أرقام مستندات). */
    private function grid(string $html): string
    {
        $a = strpos($html, 'id="scroll"');
        $b = strpos($html, 'class="lst-foot"');

        return substr($html, $a, $b - $a);
    }

    private function v2(): void
    {
        config(['ui.v2_all' => true]);
    }

    private function seedItems(): array
    {
        $cat = ProductCategory::create(['name' => 'خواتم', 'code_prefix' => 'RG', 'is_active' => true]);
        $wh = Warehouse::create(['name' => 'الرئيسي', 'code' => 'W1', 'type' => 'inventory']);
        $mk = fn (string $code, float $w, float $cost, float $price, string $status = 'in_stock') => JewelryItem::forceCreate([
            'item_code' => $code, 'name' => 'قطعة '.$code, 'category_id' => $cat->id, 'warehouse_id' => $wh->id,
            'weight_g' => $w, 'karat' => 21, 'cost' => $cost, 'sell_price' => $price, 'status' => $status,
        ]);
        $mk('RG-001', 5.5, 1000, 1200);
        $mk('RG-002', 7.25, 2000, 0);        // بلا سعر
        $mk('RG-003', 3.0, 1500, 1000);      // أقل من التكلفة
        $mk('RG-004', 4.0, 500, 700, 'sold');

        return [$cat, $wh];
    }

    public function test_inventory_v2_numbers_equal_the_service_and_all_tabs_render(): void
    {
        $this->v2();
        $this->seedItems();
        $admin = $this->admin();
        $data = app(InventoryReportService::class)->build(['per_page' => null]);

        $html = $this->actingAs($admin)->get(route('reports.inventory'))->assertOk()->getContent();

        $this->assertStringContainsString('rep-page', $html);
        $this->assertStringContainsString('data-g="ov"', $html);
        $this->assertStringContainsString('data-g="it"', $html);
        $this->assertStringContainsString(V2Report::fm($data['summary']['total_cost_value']), $html);
        $this->assertStringContainsString(V2Report::fm($data['summary']['total_weight_g'], 3), $html);
        $this->assertStringContainsString('RG-001', $html);
        $this->assertStringContainsString('RG-004', $html);
        $this->assertSame(4, $data['summary']['total_items']);
        $this->assertSame(1, $data['no_price_issues']->count());
        $this->assertSame(1, $data['below_cost_issues']->count());
    }

    public function test_inventory_v2_filters_by_status_and_search_like_v1(): void
    {
        $this->v2();
        $this->seedItems();
        $admin = $this->admin();

        $html = $this->actingAs($admin)->get(route('reports.inventory', ['status' => 'sold']))->assertOk()->getContent();
        $this->assertStringContainsString('RG-004', $html);
        $this->assertStringNotContainsString('RG-001', $this->grid($html));

        $html = $this->actingAs($admin)->get(route('reports.inventory', ['search' => 'RG-002']))->assertOk()->getContent();
        $this->assertStringContainsString('RG-002', $html);
        $this->assertStringNotContainsString('RG-003', $this->grid($html));
    }

    public function test_inventory_builder_in_a_main_workspace_adds_sell_price_and_pricing_issues(): void
    {
        $this->seedItems();
        Workspace::whereKey(CurrentWorkspace::id())->update(['type' => 'main']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $this->assertFalse(hide_sell_price());
        $f = ['category_id' => null, 'warehouse_id' => null, 'status' => null, 'search' => '', 'per_page' => null, 'allowed_warehouse_ids' => null];
        $data = app(InventoryReportService::class)->build($f);
        $rep = \App\Support\V2OpsReports::inventory($data, $f, ProductCategory::all(), Warehouse::all());

        $this->assertSame(['ov', 'it', 'iss'], array_column($rep['groups'], 'k'));
        $this->assertContains('سعر البيع', array_column($rep['groups'][1]['cols'], 'l'));
        $this->assertCount(2, $rep['groups'][2]['rows']);
        $this->assertSame('قيمة البيع المتوقعة', $rep['kpis'][2]['l']);
        $this->assertSame(V2Report::fm($data['summary']['total_sell_value']), $rep['kpis'][2]['v']);
    }

    public function test_inventory_v1_still_serves_the_old_view_for_v1_users(): void
    {
        config(['ui.v2_all' => false]);
        $this->seedItems();
        $this->actingAs($this->admin())->get(route('reports.inventory'))->assertOk()->assertDontSee('rep-page', false)->assertSee('data-report-tab', false);
    }

    public function test_day_report_v2_matches_v1_totals_and_excludes_canceled_documents(): void
    {
        $this->v2();
        $day = '2026-12-19';
        SalesInvoice::forceCreate(['invoice_no' => 'SI-T-1', 'walk_in_name' => 'عميل اليوم', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 15, 'total' => 115, 'posted_at' => $day.' 10:00:00']);
        SalesInvoice::forceCreate(['invoice_no' => 'SI-T-2', 'walk_in_name' => 'ملغاة', 'status' => 'canceled', 'tax_mode' => 'exclusive', 'subtotal' => 999, 'tax' => 0, 'total' => 999, 'posted_at' => $day.' 11:00:00']);
        PurchaseInvoice::forceCreate(['invoice_no' => 'PI-T-1', 'party_type' => 'customer', 'walk_in_name' => 'بائع', 'invoice_date' => $day, 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 40, 'tax_amount' => 6, 'total' => 46]);
        $cash = CashAccount::forceCreate(['name' => 'الصندوق', 'type' => 'cash', 'opening_balance' => 0, 'is_active' => true]);
        ReceiptVoucher::forceCreate(['voucher_no' => 'RV-T-1', 'cash_account_id' => $cash->id, 'voucher_date' => $day, 'payer_type' => 'other', 'payer_name' => 'دافع', 'amount' => 70, 'method' => 'cash', 'status' => 'posted']);
        PaymentVoucher::forceCreate(['voucher_no' => 'PV-T-1', 'cash_account_id' => $cash->id, 'voucher_date' => $day, 'payee_type' => 'other', 'payee_name' => 'مستفيد', 'amount' => 20, 'method' => 'transfer', 'status' => 'posted']);
        $admin = $this->admin();

        $html = $this->actingAs($admin)->get(route('reports.daily-activity', ['date' => $day]))->assertOk()->getContent();

        $this->assertStringContainsString('rep-page', $html);
        foreach (['SI-T-1', 'PI-T-1', 'RV-T-1', 'PV-T-1', '+50.00', '115.00', '46.00'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertStringNotContainsString('SI-T-2', $this->grid($html));
        // كتلة «ملخص اليوم» (سندات القبض/الصرف حسب الطريقة) من الإطار
        $this->assertStringContainsString('dr-sum__t', $html);
        $this->assertStringContainsString('سندات القبض حسب طريقة الدفع', $html);

        // التصدير والطباعة الحاليان يبقيان على نفس التاريخ
        $this->assertStringContainsString('daily-activity/print?date='.$day, $html);
        $this->actingAs($admin)->get(route('reports.daily-activity.export', ['date' => $day]))->assertOk();
        $this->actingAs($admin)->get(route('reports.daily-activity.print', ['date' => $day]))->assertOk();
    }

    public function test_walk_in_patterns_v2_lists_the_repeated_phone(): void
    {
        $this->v2();
        foreach (range(1, 3) as $i) {
            SalesInvoice::forceCreate(['invoice_no' => 'SI-W-'.$i, 'walk_in_name' => 'مجهول', 'walk_in_phone' => '0555000111', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 15, 'total' => 115, 'posted_at' => now()]);
        }
        SalesInvoice::forceCreate(['invoice_no' => 'SI-W-9', 'walk_in_name' => 'آخر', 'walk_in_phone' => '0555999999', 'status' => 'posted', 'tax_mode' => 'exclusive', 'subtotal' => 100, 'tax' => 15, 'total' => 115, 'posted_at' => now()]);

        $html = $this->actingAs($this->admin())->get(route('reports.walk-in-patterns'))->assertOk()->getContent();

        $this->assertStringContainsString('0555000111', $html);
        $this->assertStringContainsString('SI-W-1، SI-W-2، SI-W-3', $html);
        $this->assertStringNotContainsString('0555999999', $html);
    }

    public function test_weight_v2_page_has_all_tabs_with_totals_equal_to_the_service_and_opens_the_route_tab(): void
    {
        $this->v2();
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $wh = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $cat = ProductCategory::create(['name' => 'ذهب عيار 21', 'code_prefix' => 'WG', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21]);
        CategoryWeightBalance::create(['workspace_id' => CurrentWorkspace::id(), 'product_category_id' => $cat->id, 'warehouse_id' => $wh->id, 'weight_grams' => 150.5, 'total_cost' => 12000]);
        foreach ([['purchase_in', 200, 16000], ['purchase_return_out', 20, 1600], ['offer_in', 50, 4000], ['sale_out', 30, 2400]] as [$t, $w, $c]) {
            CategoryWeightMovement::create(['product_category_id' => $cat->id, 'warehouse_id' => $wh->id, 'movement_type' => $t, 'weight_g' => $w, 'cost_amount' => $c, 'moved_at' => now()]);
        }
        $admin = $this->admin();
        $svc = app(WeightReportsService::class);

        foreach (['balances', 'purchases', 'sales', 'offers'] as $r) {
            $html = $this->actingAs($admin)->get(route("reports.weight-{$r}"))->assertOk()->getContent();
            $this->assertStringContainsString('rep-page', $html);
            $this->assertStringContainsString('ذهب عيار 21', $html);
            $this->assertStringContainsString('var i="'.$r.'"', $html);
            foreach ($svc->build($r, [])['totals'] as $key => $val) {
                $this->assertStringContainsString(V2Report::fm($val, $svc->isWeightKey($key) ? 3 : 2), $html, "{$r}.{$key}");
            }
            $this->actingAs($admin)->get(route("reports.weight-{$r}.export"))->assertOk();
        }
        $html = $this->actingAs($admin)->get(route('reports.gold-weight'))->assertOk()->getContent();
        $this->assertStringContainsString('data-g="mv"', $html);
        $this->assertStringContainsString('var i="mv"', $html);
    }

    public function test_branches_v2_renders_comparison_and_statement_tabs(): void
    {
        $this->v2();
        Workspace::whereKey(CurrentWorkspace::id())->update(['type' => 'main']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
        $mainId = CurrentWorkspace::id();
        $branch = Workspace::create(['name' => 'فرع الدمام', 'slug' => 'dammam-'.uniqid(), 'type' => 'sub', 'is_active' => true]);
        $admin = $this->admin();
        $admin->workspaces()->attach($branch->id, ['is_owner' => true]);

        $html = $this->actingAs($admin)->withSession(['current_workspace_id' => $mainId])->get(route('main.reports.index'))->assertOk()->getContent();

        $this->assertStringContainsString('rep-page', $html);
        $this->assertStringContainsString('فرع الدمام', $html);
        foreach (['data-g="cmp"', 'data-g="tb"', 'data-g="bs"', 'data-g="is"', 'name="period" value="custom"'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->actingAs($admin)->withSession(['current_workspace_id' => $mainId])->get(route('main.reports.index', ['report_type' => 'trial_balance']))->assertOk()->assertSee("'#g-tb'", false);
    }

    public function test_daily_position_v2_renders_roots_and_totals(): void
    {
        $this->v2();
        (new \Database\Seeders\AccountingAccountSeeder)->run();
        $html = $this->actingAs($this->admin())->get(route('reports.daily-position'))->assertOk()->getContent();

        $this->assertStringContainsString('rep-page', $html);
        $this->assertStringContainsString('data-g="d"', $html);
        $this->assertStringContainsString('data-g="c"', $html);
        $this->assertStringContainsString('إجمالي المدينين', $html);
    }

    public function test_daily_position_v2_shows_a_collapsible_tree_with_real_journal_balances(): void
    {
        $this->v2();
        (new \Database\Seeders\AccountingAccountSeeder)->run();
        $fy = \App\Models\AccountingFiscalYear::forceCreate(['name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open']);
        $pr = \App\Models\AccountingPeriod::forceCreate(['fiscal_year_id' => $fy->id, 'name' => 'p', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open']);
        $e = \App\Models\AccountingJournalEntry::forceCreate(['entry_no' => 'JE-T-1', 'entry_date' => now()->toDateString(), 'description' => 't', 'fiscal_year_id' => $fy->id, 'period_id' => $pr->id, 'status' => 'posted', 'posted_at' => now()]);
        $rev = \App\Models\AccountingAccount::where('code', '41010001')->value('id');
        $cash = \App\Models\AccountingAccount::where('code', '11020001')->value('id');
        \App\Models\AccountingJournalEntryLine::forceCreate(['journal_entry_id' => $e->id, 'accounting_account_id' => $cash, 'line_no' => 1, 'description' => 't', 'debit' => 4200, 'credit' => 0]);
        \App\Models\AccountingJournalEntryLine::forceCreate(['journal_entry_id' => $e->id, 'accounting_account_id' => $rev, 'line_no' => 2, 'description' => 't', 'debit' => 0, 'credit' => 4200]);

        $html = $this->actingAs($this->admin())->get(route('reports.daily-position'))->assertOk()->getContent();
        $grid = $this->grid($html);

        $this->assertStringContainsString('4,200.00', $grid);
        $this->assertStringContainsString('data-lv="0"', $grid);
        $this->assertStringContainsString('rp-tg', $grid);
    }

    public function test_unified_print_preview_bar_shows_for_v2_only(): void
    {
        $this->seedItems();
        $admin = $this->admin();

        config(['ui.v2_all' => false]);
        $this->actingAs($admin)->get(route('reports.inventory.print', ['mode' => 'items']))->assertOk()->assertDontSee('rp-bar', false)->assertSee('RG-001');

        $this->v2();
        $this->actingAs($admin)->get(route('reports.inventory.print', ['mode' => 'items']))->assertOk()->assertSee('rp-bar', false)->assertSee('معاينة الطباعة')->assertSee('RG-001');
    }
}
