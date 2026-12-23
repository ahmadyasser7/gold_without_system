<?php

namespace Tests\Feature;

use App\Models\JewelryItem;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\Warehouse;
use App\Services\SalesProfitReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesProfitWarehouseFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_filter_calculates_only_the_selected_warehouse_lines_and_returns(): void
    {
        $category = ProductCategory::create([
            'name' => 'ذهب التقرير',
            'code_prefix' => 'SRW',
            'is_active' => true,
        ]);
        $firstWarehouse = Warehouse::create(['name' => 'مستودع الرياض', 'code' => 'RW1', 'type' => 'inventory']);
        $secondWarehouse = Warehouse::create(['name' => 'مستودع جدة', 'code' => 'JW1', 'type' => 'inventory']);

        $firstItem = $this->item($category, $firstWarehouse, 'SALE-R-1', 60);
        $secondItem = $this->item($category, $secondWarehouse, 'SALE-J-1', 120);

        $invoice = SalesInvoice::create([
            'invoice_no' => 'SI-WAREHOUSE-1',
            'walk_in_name' => 'عميل مختلط',
            'status' => 'posted',
            'tax_mode' => 'exclusive',
            'subtotal' => 300,
            'tax' => 45,
            'total' => 345,
            'posted_at' => now(),
        ]);
        SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id,
            'jewelry_item_id' => $firstItem->id,
            'item_condition' => 'new',
            'unit_price' => 100,
            'line_total' => 100,
            'line_tax' => 15,
        ]);
        $secondLine = SalesInvoiceLine::create([
            'sales_invoice_id' => $invoice->id,
            'jewelry_item_id' => $secondItem->id,
            'item_condition' => 'new',
            'unit_price' => 200,
            'line_total' => 200,
            'line_tax' => 30,
        ]);

        $return = SalesReturn::create([
            'return_no' => 'SR-WAREHOUSE-1',
            'sales_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        SalesReturnLine::create([
            'sales_return_id' => $return->id,
            'sales_invoice_line_id' => $secondLine->id,
            'jewelry_item_id' => $secondItem->id,
        ]);

        $data = app(SalesProfitReportService::class)->build([
            'warehouse_id' => $firstWarehouse->id,
        ]);

        $this->assertSame(1, $data['summary']['invoices_count']);
        $this->assertSame(1, $data['summary']['items_count']);
        $this->assertSame(100.0, $data['summary']['subtotal']);
        $this->assertSame(15.0, $data['summary']['tax']);
        $this->assertSame(115.0, $data['summary']['total']);
        $this->assertSame(60.0, $data['summary']['cost']);
        $this->assertSame(40.0, $data['summary']['gross_profit']);
        $this->assertSame(0.0, $data['summary']['returned_value']);
        $this->assertSame('مستودع الرياض', $data['rows']->first()['warehouse']);
    }

    private function item(ProductCategory $category, Warehouse $warehouse, string $code, float $cost): JewelryItem
    {
        return JewelryItem::create([
            'item_code' => $code,
            'category_id' => $category->id,
            'warehouse_id' => $warehouse->id,
            'name' => 'قطعة '.$code,
            'cost' => $cost,
            'sell_price' => $cost + 50,
            'status' => 'sold',
            'condition' => 'new',
        ]);
    }
}
