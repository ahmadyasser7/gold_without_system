<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use App\Services\SalesProfitReportService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تقرير المبيعات والأرباح: تاب «مرتجع المبيعات» يعرض المرتجعات المُرحّلة بتاريخ المرتجع نفسه.
 */
class SalesProfitReturnsTabTest extends TestCase
{
    use RefreshDatabase;

    private function makeReturn(string $no, string $date, string $status = 'posted'): SalesReturn
    {
        static $n = 0;
        $n++;
        $category = ProductCategory::firstOrCreate(['code_prefix' => 'SRT'], ['name' => 'ذهب', 'is_active' => true]);
        $warehouse = Warehouse::firstOrCreate(['code' => 'RT1'], ['name' => 'مستودع المرتجعات', 'type' => 'inventory']);
        $item = JewelryItem::create([
            'item_code' => 'RT-'.$n, 'category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'name' => 'قطعة', 'cost' => 60, 'sell_price' => 100, 'status' => 'sold', 'condition' => 'new',
        ]);
        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-RT-'.$n, 'walk_in_name' => 'عميل', 'status' => 'posted', 'tax_mode' => 'exclusive',
            'subtotal' => 100, 'tax' => 15, 'total' => 115, 'posted_at' => '2026-01-05',
        ]);
        $line = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id, 'jewelry_item_id' => $item->id, 'item_condition' => 'new',
            'unit_price' => 100, 'line_total' => 100, 'line_tax' => 15,
        ]);
        $return = SalesReturn::create([
            'return_no' => $no, 'sales_invoice_id' => $invoice->id, 'return_date' => $date,
            'settlement_type' => 'cash_refund', 'status' => $status, 'posted_at' => $status === 'posted' ? now() : null,
        ]);
        $return->lines()->create(['sales_invoice_line_id' => $line->id, 'jewelry_item_id' => $item->id, 'reason' => 'عيب']);

        return $return;
    }

    public function test_returns_are_listed_by_return_date_and_only_when_posted(): void
    {
        $this->makeReturn('SR-IN', '2026-03-10');
        $this->makeReturn('SR-OUT', '2026-06-10');
        $this->makeReturn('SR-DRAFT', '2026-03-11', 'draft');

        $data = app(SalesProfitReportService::class)->build(['date_from' => '2026-03-01', 'date_to' => '2026-03-31']);

        $this->assertSame(['SR-IN'], $data['returns']->pluck('return_no')->all());
        $row = $data['returns']->first();
        $this->assertSame(1, $row['items_count']);
        $this->assertSame('رد نقدي / بنكي', $row['settlement']);
        $this->assertSame('عيب', $row['reason']);
        $this->assertSame(100.0, $row['value']);
        $this->assertSame(60.0, $row['cost']);
        $this->assertSame(40.0, $row['profit_reversed']);
        $this->assertSame(1, $data['returns_summary']['returns_count']);
        $this->assertSame(100.0, $data['returns_summary']['value']);
    }

    public function test_page_shows_the_returns_tab(): void
    {
        $this->makeReturn('SR-PAGE', now()->toDateString());
        $account = Account::create(['name' => 'مدير', 'email' => 'rt-'.str()->uuid().'@example.test', 'password' => 'password']);
        $account->workspaces()->attach(CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        $this->actingAs($account)->get(route('reports.sales-profit'))->assertOk()
            ->assertSee('data-report-tab="returns"', false)->assertSee('مرتجع المبيعات')->assertSee('SR-PAGE');
    }
}
