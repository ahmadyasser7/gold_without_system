<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CategoryWeightBalance;
use App\Models\CategoryWeightMovement;
use App\Models\Employee;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تقارير الأوزان: تظهر في مساحة «وزن» فقط وتحل محل تقارير القطع التي تختفي منها.
 */
class WeightReportsTest extends TestCase
{
    use RefreshDatabase;

    private ProductCategory $category;

    private Warehouse $warehouse;

    private function adminAccount(): Account
    {
        $account = Account::create([
            'name' => 'مدير', 'email' => 'wr-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        return $account;
    }

    private function makeWeightWorkspace(): void
    {
        Workspace::whereKey(CurrentWorkspace::id())->update(['sub_kind' => 'weight']);
        CurrentWorkspace::set(Workspace::find(CurrentWorkspace::id()));
    }

    private function seedWeightData(): void
    {
        $this->warehouse = Warehouse::create(['name' => 'مستودع الذهب', 'code' => 'G1', 'type' => 'inventory']);
        $this->category = ProductCategory::create([
            'name' => 'ذهب عيار 21', 'code_prefix' => 'WG', 'is_active' => true, 'tracking_mode' => 'weight_pool', 'karat' => 21,
        ]);

        CategoryWeightBalance::create([
            'workspace_id' => CurrentWorkspace::id(), 'product_category_id' => $this->category->id,
            'warehouse_id' => $this->warehouse->id, 'weight_grams' => 150.5, 'total_cost' => 12000,
        ]);

        $move = fn (string $type, float $weight, float $cost) => CategoryWeightMovement::create([
            'product_category_id' => $this->category->id, 'warehouse_id' => $this->warehouse->id,
            'movement_type' => $type, 'weight_g' => $weight, 'cost_amount' => $cost, 'moved_at' => now(),
        ]);

        $move('purchase_in', 200, 16000);
        $move('purchase_return_out', 20, 1600);
        $move('offer_in', 50, 4000);
        $move('offer_return_out', 10, 800);
        $move('sale_out', 30, 2400);
        $move('sales_return_in', 5, 400);
    }

    public function test_weight_reports_compute_from_the_weight_pool_and_its_movements(): void
    {
        $this->makeWeightWorkspace();
        $this->seedWeightData();
        $service = app(\App\Services\WeightReportsService::class);

        $balances = $service->build('balances', []);
        $this->assertEqualsWithDelta(150.5, $balances['totals']['weight'], 0.001);
        $this->assertEqualsWithDelta(12000, $balances['totals']['total_cost'], 0.01);

        $purchases = $service->build('purchases', []);
        $this->assertEqualsWithDelta(180, $purchases['totals']['net_weight'], 0.001);
        $this->assertEqualsWithDelta(14400, $purchases['totals']['net_cost'], 0.01);
        $this->assertEqualsWithDelta(80, $purchases['rows'][0]['avg_cost'], 0.01);

        $offers = $service->build('offers', []);
        $this->assertEqualsWithDelta(40, $offers['totals']['remaining_weight'], 0.001);

        $sales = $service->build('sales', []);
        $this->assertEqualsWithDelta(25, $sales['totals']['net_weight'], 0.001);
        $this->assertEqualsWithDelta(2000, $sales['totals']['cogs'], 0.01);
    }

    public function test_the_date_range_limits_the_movements(): void
    {
        $this->makeWeightWorkspace();
        $this->seedWeightData();

        $future = app(\App\Services\WeightReportsService::class)->build('purchases', ['date_from' => now()->addDays(2)->toDateString()]);

        $this->assertTrue($future['rows']->isEmpty());
    }

    public function test_weight_workspace_pages_render_and_export_and_print(): void
    {
        $this->makeWeightWorkspace();
        $this->seedWeightData();
        $admin = $this->adminAccount();

        foreach (['balances', 'purchases', 'sales', 'offers'] as $report) {
            $this->actingAs($admin)->get(route("reports.weight-{$report}"))
                ->assertOk()->assertSee('weight-report-totals', false)->assertSee('ذهب عيار 21');
            $this->actingAs($admin)->get(route("reports.weight-{$report}.print"))->assertOk()->assertSee('ذهب عيار 21');
            $this->actingAs($admin)->get(route("reports.weight-{$report}.export"))->assertOk();
        }
    }

    public function test_balances_print_offers_summary_or_detailed_and_detailed_lists_every_movement_with_opening(): void
    {
        $this->makeWeightWorkspace();
        $this->seedWeightData();
        CategoryWeightMovement::create([
            'product_category_id' => $this->category->id, 'warehouse_id' => $this->warehouse->id,
            'movement_type' => 'opening_in', 'weight_g' => 11624.19, 'cost_amount' => 381581, 'ref_no' => 'OBS-2026-000001',
            'party_name' => 'بربريني', 'moved_at' => now()->subDay(),
        ]);
        $admin = $this->adminAccount();

        // الشاشة: قائمة طباعة منسدلة فيها «إجمالي» و«تفصيلي» لرصيد الأوزان فقط
        $screen = $this->actingAs($admin)->get(route('reports.weight-balances'));
        $screen->assertOk()->assertSee('weight-print-menu', false)->assertSee('mode=summary', false)->assertSee('mode=detailed', false);
        $this->actingAs($admin)->get(route('reports.weight-purchases'))->assertOk()->assertDontSee('weight-print-menu', false);

        // الإجمالي: صف واحد لكل رصيد، بلا حركات
        $this->actingAs($admin)->get(route('reports.weight-balances.print', ['mode' => 'summary']))
            ->assertOk()->assertSee('ذهب عيار 21')->assertDontSee('رصيد افتتاحي — دخول للرصيد');

        // التفصيلي: عنوان المستودع + الحركات (ومنها الافتتاحي) + المرجع والطرف
        $this->actingAs($admin)->get(route('reports.weight-balances.print', ['mode' => 'detailed']))
            ->assertOk()
            ->assertSee('تفصيلي')
            ->assertSee('المستودع: مستودع الذهب')
            ->assertSee('رصيد افتتاحي — دخول للرصيد')
            ->assertSee('OBS-2026-000001')
            ->assertSee('بربريني')
            ->assertSee('شراء — دخول للرصيد')
            ->assertSee('بيع — خروج من الرصيد');

        // الرصيد التراكمي: افتتاحي 11624.19 ثم شراء +200 ثم مرتجع شراء −20 ...
        $groups = app(\App\Services\WeightReportsService::class)->balancesDetailedGroups();
        $this->assertCount(1, $groups);
        $this->assertSame('11,624.190', $groups[0]['rows'][0]['balance']);
        $this->assertSame('11,824.190', $groups[0]['rows'][1]['balance']);
        $this->assertSame('11,804.190', $groups[0]['rows'][2]['balance']);
        $this->assertSame(7, count($groups[0]['rows']));
    }

    public function test_the_weight_movement_report_reads_the_weight_pool_not_only_single_pieces(): void
    {
        $this->makeWeightWorkspace();
        $this->seedWeightData(); // الرصيد 150.5 جم عيار 21 + حركات شراء/بيع/مرتجعات
        CategoryWeightMovement::create([
            'product_category_id' => $this->category->id, 'warehouse_id' => $this->warehouse->id,
            'movement_type' => 'opening_in', 'weight_g' => 999, 'cost_amount' => 1, 'moved_at' => now(),
        ]);

        $data = app(\App\Services\GoldWeightReportService::class)->build([]);

        $row = $data['rows']->firstWhere('karat', 21);
        $this->assertEqualsWithDelta(150.5, $row['stock_weight'], 0.001, 'الرصيد الحالي من رصيد الوزن المجمّع');
        $this->assertEqualsWithDelta(180, $row['purchased_weight'], 0.001, 'شراء 200 − مرتجع 20، والافتتاحي لا يُحسب مشتريات');
        $this->assertEqualsWithDelta(25, $row['sold_weight'], 0.001, 'بيع 30 − مرتجع 5');
        $this->assertEqualsWithDelta(155, $row['net_weight'], 0.001);
        $this->assertEqualsWithDelta(150.5, $data['summary']['stock_weight'], 0.001);

        $admin = $this->adminAccount();
        $this->actingAs($admin)->get(route('reports.gold-weight'))->assertOk()->assertSee('150.500');
    }

    public function test_the_menu_swaps_piece_reports_for_weight_reports_in_a_weight_workspace(): void
    {
        $admin = $this->adminAccount();

        $piecesHtml = $this->actingAs($admin)->get(route('dashboard'))->getContent();
        $this->assertStringContainsString(route('reports.inventory'), $piecesHtml);
        $this->assertStringNotContainsString(route('reports.weight-balances'), $piecesHtml);

        $this->makeWeightWorkspace();
        $weightHtml = $this->actingAs($admin)->get(route('dashboard'))->getContent();
        $this->assertStringContainsString(route('reports.weight-balances'), $weightHtml);
        $this->assertStringContainsString(route('reports.gold-weight'), $weightHtml);
        foreach (['reports.inventory', 'reports.consignment', 'reports.sales-profit', 'reports.purchases', 'reports.offer-vouchers'] as $hidden) {
            $this->assertStringNotContainsString('href="'.route($hidden).'"', $weightHtml, $hidden);
        }
        $this->assertStringContainsString(route('reports.vat'), $weightHtml);
    }

    public function test_piece_report_urls_redirect_in_a_weight_workspace_and_weight_urls_404_elsewhere(): void
    {
        $admin = $this->adminAccount();

        $this->actingAs($admin)->get(route('reports.weight-balances'))->assertNotFound();

        $this->makeWeightWorkspace();
        $this->actingAs($admin)->get(route('reports.inventory'))->assertRedirect(route('reports.weight-balances'));
        $this->actingAs($admin)->get(route('reports.sales-profit.print'))->assertRedirect(route('reports.weight-balances'));
        $this->actingAs($admin)->get(route('reports.vat'))->assertOk();
    }
}
